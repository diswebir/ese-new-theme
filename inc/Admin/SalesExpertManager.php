<?php
/**
 * Unified Sales Expert Registry, Per-Customer Assignment & Resolution Service.
 *
 * Merges sales experts from "Contact Us" (contact_sales_team) and dedicated
 * My Account experts (myaccount_sales_experts), exposes them in Theme Options
 * and WP User Profile / Users list, and resolves the effective expert for a customer.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class SalesExpertManager {

    public const USER_META_EXPERT   = '_es_assigned_sales_expert';
    public const USER_META_PHONE    = '_es_assigned_sales_phone';
    public const USER_META_RESPONSE = '_es_assigned_response_time';
    public const NONCE_ACTION       = 'es_save_user_sales_expert';
    public const NONCE_NAME         = 'es_sales_expert_nonce';

    /**
     * Register WordPress user profile and Users list hooks.
     */
    public static function init(): void {
        if (!function_exists('add_action') || !function_exists('add_filter')) {
            return;
        }
        add_action('show_user_profile', [self::class, 'renderUserProfileSection']);
        add_action('edit_user_profile', [self::class, 'renderUserProfileSection']);
        add_action('personal_options_update', [self::class, 'saveUserProfileFields']);
        add_action('edit_user_profile_update', [self::class, 'saveUserProfileFields']);
        add_filter('manage_users_columns', [self::class, 'filterUsersColumns']);
        add_filter('manage_users_custom_column', [self::class, 'renderUsersColumn'], 10, 3);
    }

    /**
     * Canonical default Contact Us sales team rows (matches OptionsSchema defaults without recursion).
     *
     * @return array<int, array<string, string>>
     */
    public static function defaultContactTeam(): array {
        return [
            [
                'name'     => __('آقای مرتضی کامرانی', 'erfansanat'),
                'role'     => __('پشتیبانی فروش', 'erfansanat'),
                'phone'    => '09139330097',
                'avatar'   => 'assets/images/team/kamrani.jpg',
                'whatsapp' => '09139330097',
            ],
            [
                'name'     => __('آقای فرزین داستانیان', 'erfansanat'),
                'role'     => __('کارشناس فروش', 'erfansanat'),
                'phone'    => '09130559025',
                'avatar'   => 'assets/images/team/dastanian.jpg',
                'whatsapp' => '09130559025',
            ],
            [
                'name'     => __('آقای علی حیدری', 'erfansanat'),
                'role'     => __('سرپرست فروش', 'erfansanat'),
                'phone'    => '09130559026',
                'avatar'   => 'assets/images/team/heidari.jpg',
                'whatsapp' => '09130559026',
            ],
            [
                'name'     => __('آقای مصطفی ابراهیم زاده', 'erfansanat'),
                'role'     => __('کارشناس فروش', 'erfansanat'),
                'phone'    => '09137976918',
                'avatar'   => 'assets/images/team/ebrahimzadeh.jpg',
                'whatsapp' => '09137976918',
            ],
            [
                'name'     => __('خانم حبیب الهی', 'erfansanat'),
                'role'     => __('پشتیبانی فروش', 'erfansanat'),
                'phone'    => '09130559024',
                'avatar'   => 'assets/images/team/habibolahi.jpg',
                'whatsapp' => '09130559024',
            ],
            [
                'name'     => __('خانم قربانی', 'erfansanat'),
                'role'     => __('حسابدار فروش', 'erfansanat'),
                'phone'    => '09137976916',
                'avatar'   => 'assets/images/team/ghorbani.jpg',
                'whatsapp' => '09137976916',
            ],
        ];
    }

    /**
     * Generate a clean ASCII/URL-safe identifier key from an arbitrary Unicode seed.
     */
    public static function normalizeExpertSlug(string $explicitId, string $fallbackSeed = ''): string {
        $raw = trim($explicitId);
        if ($raw !== '') {
            $raw = preg_replace('/^(?:custom|contact):/i', '', $raw) ?? $raw;
            $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $raw));
            $slug = trim($slug, '-_');
            if ($slug !== '') {
                return substr($slug, 0, 48);
            }
        }

        $seed = trim($fallbackSeed);
        if ($seed === '') {
            $seed = uniqid('exp_', true);
        }
        return 'exp-' . substr(md5($seed), 0, 10);
    }

    /**
     * Ensure every custom sales expert repeater row persists a stable expert_id across reorders/edits.
     *
     * @param array<int, array<string, mixed>> $rows Sanitized repeater rows.
     * @return array<int, array<string, mixed>>
     */
    public static function ensureExpertIds(array $rows): array {
        $used = [];
        foreach ($rows as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $name  = trim((string) ($row['name'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            $base  = self::normalizeExpertSlug((string) ($row['expert_id'] ?? ''), $name . '|' . $phone . '|custom');
            $id    = $base;
            $n     = 2;
            while (isset($used[$id])) {
                $id = $base . '-' . $n;
                $n++;
            }
            $used[$id] = true;
            $rows[$idx]['expert_id'] = $id;
        }
        return $rows;
    }

    /**
     * Read saved theme options safely without calling OptionsSchema::getSchema() (avoids recursion).
     *
     * @param array<string, mixed>|null $options Optional explicit options array (primarily for tests).
     * @return array<string, mixed>
     */
    protected static function loadOptions(?array $options = null): array {
        if ($options !== null) {
            return $options;
        }
        if (function_exists('es_option')) {
            $raw = es_option('');
            if (is_array($raw)) {
                return $raw;
            }
        }
        if (function_exists('get_option')) {
            $saved = get_option('ese_theme_options', []);
            if (is_array($saved)) {
                return $saved;
            }
        }
        return [];
    }

    /**
     * Request-scoped cache for getAllExperts(null).
     *
     * @var array<int, array<string, string>>|null
     */
    private static ?array $allExpertsCache = null;

    /**
     * Clear request-scoped sales experts cache.
     */
    public static function clearCache(): void {
        self::$allExpertsCache = null;
    }

    /**
     * Return merged, deduplicated list of all selectable sales experts (custom panel + Contact Us team).
     *
     * @param array<string, mixed>|null $options Optional options override.
     * @return array<int, array<string, string>>
     */
    public static function getAllExperts(?array $options = null): array {
        if ($options === null && self::$allExpertsCache !== null) {
            return self::$allExpertsCache;
        }
        $opts   = self::loadOptions($options);
        $list   = [];
        $usedId = [];

        $appendFromRows = static function (array $rows, string $source, ?string $sourceLabel) use (&$list, &$usedId): void {
            foreach ($rows as $idx => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $role         = trim((string) ($row['role'] ?? 'کارشناس فروش'));
                $phone        = trim((string) ($row['phone'] ?? ''));
                $responseTime = trim((string) ($row['response_time'] ?? ''));

                $seed = $name . '|' . $phone;
                $slug = self::normalizeExpertSlug((string) ($row['expert_id'] ?? ''), $seed . '|' . $source);
                $fullId = $source . ':' . $slug;
                $suffix = 2;
                while (isset($usedId[$fullId])) {
                    $fullId = $source . ':' . $slug . '-' . $suffix;
                    $suffix++;
                }
                $usedId[$fullId] = true;

                $list[] = [
                    'id'            => $fullId,
                    'name'          => $name,
                    'role'          => $role,
                    'phone'         => $phone,
                    'response_time' => $responseTime,
                    'source'        => $source,
                    'source_label'  => (string) $sourceLabel,
                ];
            }
        };

        $customRows = isset($opts['myaccount_sales_experts']) && is_array($opts['myaccount_sales_experts'])
            ? $opts['myaccount_sales_experts']
            : [];
        $appendFromRows($customRows, 'custom', __('اختصاصی پنل', 'erfansanat'));

        $contactRows = array_key_exists('contact_sales_team', $opts) && is_array($opts['contact_sales_team'])
            ? $opts['contact_sales_team']
            : self::defaultContactTeam();
        $appendFromRows($contactRows, 'contact', __('تماس با ما', 'erfansanat'));

        if ($options === null) {
            self::$allExpertsCache = $list;
        }

        return $list;
    }

    /**
     * Build key => label choices map for <select> controls in Theme Options and WP User Profile.
     *
     * @return array<string, string>
     */
    public static function getSelectChoices(bool $includeInheritOption = false, string $inheritLabel = '', ?array $options = null): array {
        $choices = [];
        if ($includeInheritOption) {
            $choices[''] = $inheritLabel !== '' ? $inheritLabel : __('پیش‌فرض تنظیمات عمومی قالب', 'erfansanat');
        }

        foreach (self::getAllExperts($options) as $expert) {
            $parts = [$expert['name']];
            if ($expert['phone'] !== '') {
                $parts[] = $expert['phone'];
            }
            $choices[$expert['id']] = implode(' — ', $parts) . ' (' . $expert['source_label'] . ')';
        }

        return $choices;
    }

    /**
     * Find an expert record by unified ID (`contact:...` or `custom:...`).
     *
     * @return array<string, string>|null
     */
    public static function findExpertById(string $expertId, ?array $options = null): ?array {
        $target = trim($expertId);
        if ($target === '') {
            return null;
        }
        foreach (self::getAllExperts($options) as $expert) {
            if ($expert['id'] === $target) {
                return $expert;
            }
        }
        return null;
    }

    /**
     * Resolve effective sales expert details, inquiry banner labels, and clickable phone for a customer.
     *
     * Priority: User Assigned Meta -> Theme Default Expert -> Legacy Theme Options,
     * with optional per-user phone / response SLA overrides applied on top.
     *
     * @return array<string, string>
     */
    public static function resolveForUser(int $userId = 0, ?array $options = null): array {
        $opts = self::loadOptions($options);

        $optString = static function (string $key, string $fallback) use ($opts): string {
            if (array_key_exists($key, $opts) && $opts[$key] !== null) {
                $val = trim((string) $opts[$key]);
                return $val !== '' ? $val : $fallback;
            }
            return $fallback;
        };

        $expertLabel   = $optString('myaccount_inq_expert_label', __('کارشناس فروش مسئول', 'erfansanat'));
        $phoneLabel    = $optString('myaccount_inq_phone_label', __('تلفن مستقیم کارخانه', 'erfansanat'));
        $responseLabel = $optString('myaccount_inq_response_label', __('زمان پاسخگویی و صدور پیش‌فاکتور', 'erfansanat'));
        $responseTime  = $optString('myaccount_inq_response_value', __('حداکثر ۳۰ دقیقه کاری', 'erfansanat'));

        $legacyName  = $optString('sales_manager_name', __('آقای محمدعلی قربانی', 'erfansanat'));
        $legacyPhone = $optString('myaccount_support_phone', '');
        if ($legacyPhone === '') {
            $legacyPhone = $optString('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱');
        }

        $selected = null;
        if ($userId > 0 && function_exists('get_user_meta')) {
            $assignedId = trim((string) get_user_meta($userId, self::USER_META_EXPERT, true));
            if ($assignedId !== '') {
                $selected = self::findExpertById($assignedId, $opts);
            }
        }

        if ($selected === null) {
            $defaultExpertId = trim((string) ($opts['myaccount_default_sales_expert'] ?? ''));
            if ($defaultExpertId !== '') {
                $selected = self::findExpertById($defaultExpertId, $opts);
            }
        }

        $resolvedId     = '';
        $resolvedName   = $legacyName;
        $resolvedRole   = '';
        $resolvedPhone  = $legacyPhone;
        $resolvedSource = 'legacy';

        if ($selected !== null) {
            $resolvedId     = $selected['id'];
            $resolvedName   = $selected['name'];
            $resolvedRole   = $selected['role'];
            if ($selected['phone'] !== '') {
                $resolvedPhone = $selected['phone'];
            }
            if ($selected['response_time'] !== '') {
                $responseTime = $selected['response_time'];
            }
            $resolvedSource = $selected['source'];
        }

        if ($userId > 0 && function_exists('get_user_meta')) {
            $overridePhone = trim((string) get_user_meta($userId, self::USER_META_PHONE, true));
            if ($overridePhone !== '') {
                $resolvedPhone = $overridePhone;
            }
            $overrideResponse = trim((string) get_user_meta($userId, self::USER_META_RESPONSE, true));
            if ($overrideResponse !== '') {
                $responseTime = $overrideResponse;
            }
        }

        $phoneClean = function_exists('es_clean_phone')
            ? (string) es_clean_phone($resolvedPhone)
            : (string) preg_replace('/[^0-9+]/', '', $resolvedPhone);

        return [
            'id'             => $resolvedId,
            'name'           => $resolvedName,
            'role'           => $resolvedRole,
            'phone'          => $resolvedPhone,
            'phone_clean'    => $phoneClean,
            'response_time'  => $responseTime,
            'expert_label'   => $expertLabel,
            'phone_label'    => $phoneLabel,
            'response_label' => $responseLabel,
            'source'         => $resolvedSource,
        ];
    }

    /**
     * Render admin-only sales expert assignment section on WordPress Edit User screen.
     */
    public static function renderUserProfileSection(\WP_User $user): void {
        if (!function_exists('current_user_can') || !current_user_can('edit_users')) {
            return;
        }

        $assignedId   = (string) get_user_meta((int) $user->ID, self::USER_META_EXPERT, true);
        $customPhone  = (string) get_user_meta((int) $user->ID, self::USER_META_PHONE, true);
        $customSla    = (string) get_user_meta((int) $user->ID, self::USER_META_RESPONSE, true);
        $choices      = self::getSelectChoices(true, __('تبعیت از کارشناس پیش‌فرض تنظیمات قالب', 'erfansanat'));
        $effective    = self::resolveForUser((int) $user->ID);
        ?>
        <h2><?php esc_html_e('کارشناس فروش اختصاصی مشتری (پنل کاربری)', 'erfansanat'); ?></h2>
        <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th><label for="es_assigned_sales_expert"><?php esc_html_e('کارشناس فروش مسئول', 'erfansanat'); ?></label></th>
                <td>
                    <select name="<?php echo esc_attr(self::USER_META_EXPERT); ?>" id="es_assigned_sales_expert" class="regular-text">
                        <?php foreach ($choices as $key => $label) : ?>
                            <option value="<?php echo esc_attr((string) $key); ?>" <?php selected($assignedId, (string) $key); ?>>
                                <?php echo esc_html((string) $label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($assignedId !== '' && !isset($choices[$assignedId])) : ?>
                        <p class="description" style="color:#b45309;font-weight:600;">
                            <?php esc_html_e('هشدار: کارشناس اختصاص‌یافته قبلی دیگر در فهرست وجود ندارد و فعلاً کارشناس پیش‌فرض نمایش داده می‌شود.', 'erfansanat'); ?>
                        </p>
                    <?php endif; ?>
                    <p class="description">
                        <?php
                        printf(
                            esc_html__('خروجی فعلی برای این کاربر: %1$s (%2$s)', 'erfansanat'),
                            esc_html($effective['name']),
                            esc_html($effective['phone'])
                        );
                        ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th><label for="es_assigned_sales_phone"><?php esc_html_e('شماره تماس اختصاصی برای این مشتری (اختیاری)', 'erfansanat'); ?></label></th>
                <td>
                    <input type="text" name="<?php echo esc_attr(self::USER_META_PHONE); ?>" id="es_assigned_sales_phone" value="<?php echo esc_attr($customPhone); ?>" dir="ltr" class="regular-text" placeholder="مثال: 09130559025" />
                    <p class="description"><?php esc_html_e('در صورت خالی بودن، شماره مستقیم همان کارشناس انتخاب‌شده نمایش داده می‌شود.', 'erfansanat'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="es_assigned_response_time"><?php esc_html_e('زمان پاسخگویی اختصاصی (اختیاری)', 'erfansanat'); ?></label></th>
                <td>
                    <input type="text" name="<?php echo esc_attr(self::USER_META_RESPONSE); ?>" id="es_assigned_response_time" value="<?php echo esc_attr($customSla); ?>" class="regular-text" placeholder="مثال: حداکثر ۱۵ دقیقه کاری" />
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Save admin-only sales expert user meta on profile update.
     */
    public static function saveUserProfileFields(int $userId): void {
        if (!function_exists('current_user_can') || !current_user_can('edit_users')) {
            return;
        }
        $nonce = isset($_POST[self::NONCE_NAME]) ? (string) wp_unslash($_POST[self::NONCE_NAME]) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce string only passed to wp_verify_nonce()
        if ($nonce === '' || !function_exists('wp_verify_nonce') || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }

        $rawExpert = isset($_POST[self::USER_META_EXPERT]) ? sanitize_text_field((string) wp_unslash($_POST[self::USER_META_EXPERT])) : '';
        if ($rawExpert !== '' && self::findExpertById($rawExpert) !== null) {
            update_user_meta($userId, self::USER_META_EXPERT, $rawExpert);
        } else {
            delete_user_meta($userId, self::USER_META_EXPERT);
        }

        $rawPhone = isset($_POST[self::USER_META_PHONE]) ? sanitize_text_field((string) wp_unslash($_POST[self::USER_META_PHONE])) : '';
        if ($rawPhone !== '') {
            update_user_meta($userId, self::USER_META_PHONE, $rawPhone);
        } else {
            delete_user_meta($userId, self::USER_META_PHONE);
        }

        $rawSla = isset($_POST[self::USER_META_RESPONSE]) ? sanitize_text_field((string) wp_unslash($_POST[self::USER_META_RESPONSE])) : '';
        if ($rawSla !== '') {
            update_user_meta($userId, self::USER_META_RESPONSE, $rawSla);
        } else {
            delete_user_meta($userId, self::USER_META_RESPONSE);
        }
    }

    /**
     * Register "کارشناس فروش" column on WP Users admin table.
     *
     * @param array<string, string> $columns Existing columns.
     * @return array<string, string>
     */
    public static function filterUsersColumns(array $columns): array {
        $columns['es_sales_expert'] = __('کارشناس فروش', 'erfansanat');
        return $columns;
    }

    /**
     * Render effective expert name and phone inside WP Users table column.
     */
    public static function renderUsersColumn(string $output, string $columnName, int $userId): string {
        if ($columnName !== 'es_sales_expert') {
            return $output;
        }
        $resolved   = self::resolveForUser($userId);
        $assignedId = trim((string) get_user_meta($userId, self::USER_META_EXPERT, true));
        $customPh   = trim((string) get_user_meta($userId, self::USER_META_PHONE, true));
        $customSla  = trim((string) get_user_meta($userId, self::USER_META_RESPONSE, true));
        $isCustom   = ($assignedId !== '' || $customPh !== '' || $customSla !== '');
        $badge      = $isCustom ? __('اختصاصی', 'erfansanat') : __('پیش‌فرض', 'erfansanat');
        $phoneHtml  = $resolved['phone'] !== ''
            ? sprintf('<span style="color:#047857;font-family:monospace;direction:ltr;display:inline-block;">%s</span> ', esc_html($resolved['phone']))
            : '';
        return sprintf(
            '<strong>%1$s</strong><br>%2$s<small style="color:#64748b;">(%3$s)</small>',
            esc_html($resolved['name']),
            $phoneHtml,
            esc_html($badge)
        );
    }
}
