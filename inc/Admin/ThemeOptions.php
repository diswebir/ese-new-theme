<?php
/**
 * Professional Admin Theme Options Dashboard for Erfan Sanat.
 * Integrates OptionsSchema, FieldRenderer, Vazirmatn typography, and AJAX save.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ThemeOptions {

    /**
     * Option database key.
     */
    public const OPTION_NAME = 'ese_theme_options';

    /**
     * Nonce action name.
     */
    public const NONCE_ACTION = 'es_save_options_nonce';

    /**
     * Menu page slug.
     */
    public const MENU_SLUG = 'es-options';

    /**
     * Initialize Admin Theme Options.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress admin hooks.
     */
    public function registerHooks(): void {
        add_action('admin_menu', [$this, 'registerAdminMenu']);
        add_action('admin_init', [$this, 'handleLegacyDashboardRedirect']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('wp_ajax_es_save_theme_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_erfansanat_save_options', [$this, 'handleAjaxSave']);
        add_action('wp_head', [$this, 'outputHeadScriptsAndCss'], 99);
        add_action('wp_footer', [$this, 'outputFooterScripts'], 99);
    }

    /**
     * Seamless 301 canonical redirect from legacy 'erfansanat-dashboard' slug to 'es-options'.
     * Preserves active tab and other query parameters.
     *
     * @param bool $doExit Whether to terminate script execution after redirect (default true).
     */
    public function handleLegacyDashboardRedirect(bool $doExit = true): void {
        global $pagenow;
        if ($pagenow === 'admin.php' && isset($_GET['page']) && $_GET['page'] === 'erfansanat-dashboard') {
            $params = $_GET;
            $params['page'] = self::MENU_SLUG;
            $redirectUrl = add_query_arg($params, admin_url('admin.php'));
            wp_safe_redirect($redirectUrl, 301);
            if ($doExit) {
                exit;
            }
        }
    }

    /**
     * Output custom CSS and header scripts in wp_head.
     */
    public function outputHeadScriptsAndCss(): void {
        $customCss = function_exists('es_opt') ? es_opt('custom_css', '') : '';
        if (!empty($customCss)) {
            // Remove closing/opening style tags to prevent style tag breakouts and XSS
            $sanitizedCss = preg_replace('#</?\s*style[^>]*>#i', '', $customCss);
            echo "\n<style id=\"ese-custom-css\">\n" . $sanitizedCss . "\n</style>\n";
        }

        $headerScripts = function_exists('es_opt') ? es_opt('header_scripts', '') : '';
        if (!empty($headerScripts)) {
            echo "\n<!-- ESE Custom Header Scripts -->\n" . $headerScripts . "\n";
        }
    }

    /**
     * Output custom footer scripts in wp_footer.
     */
    public function outputFooterScripts(): void {
        $footerScripts = function_exists('es_opt') ? es_opt('footer_scripts', '') : '';
        if (!empty($footerScripts)) {
            echo "\n<!-- ESE Custom Footer Scripts -->\n" . $footerScripts . "\n";
        }
    }

    /**
     * SVG icon for theme menu.
     */
    protected function getMenuIcon(): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Register main sidebar menu and submenus in WP Admin.
     */
    public function registerAdminMenu(): void {
        add_menu_page(
            __('تنظیمات قالب عرفان صنعت', 'erfansanat'),
            __('عرفان صنعت', 'erfansanat'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderDashboardView'],
            $this->getMenuIcon(),
            59
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('پیشخوان تنظیمات پوسته', 'erfansanat'),
            __('تنظیمات پوسته', 'erfansanat'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderDashboardView']
        );

        // Alias for backwards compatibility - registered with parent null so it is hidden from the sidebar menu
        add_submenu_page(
            null,
            __('تنظیمات قالب عرفان صنعت', 'erfansanat'),
            '',
            'manage_options',
            'erfansanat-dashboard',
            [$this, 'renderDashboardView']
        );
    }

    /**
     * Enqueue media uploader, sortable, and custom Vazirmatn admin assets.
     *
     * @param string $hook
     */
    public function enqueueAdminAssets(string $hook): void {
        // Enqueue Dashicons and Vazirmatn Admin CSS across entire WP Admin for pure Persian typography (Fix BUG-FONT-21 & BUG-UI-30)
        wp_enqueue_style('dashicons');

        $cssFile = ERFAN_SANAT_DIR . '/assets/css/admin-options.css';
        $cssVer  = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_style(
            'es-admin-options',
            ERFAN_SANAT_ASSETS . '/css/admin-options.css',
            ['dashicons'],
            $cssVer
        );

        if (!str_contains($hook, self::MENU_SLUG) && !str_contains($hook, 'erfansanat-dashboard')) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        // Enqueue Admin Options JS
        $jsFile = ERFAN_SANAT_DIR . '/assets/js/admin-options.js';
        $jsVer  = file_exists($jsFile) ? (string) filemtime($jsFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_script(
            'es-admin-options',
            ERFAN_SANAT_ASSETS . '/js/admin-options.js',
            ['jquery', 'jquery-ui-sortable'],
            $jsVer,
            true
        );
    }

    /**
     * Handle AJAX options saving securely.
     */
    public function handleAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = $_POST['es_nonce'] ?? $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION) && !check_ajax_referer(self::NONCE_ACTION, 'es_nonce', false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است. لطفاً صفحه را رفرش فرمایید.', 'erfansanat')], 403);
            return;
        }

        // Fix BUG-SEC-01: Use wp_unslash to prevent escaping slashes accumulation
        $rawOptions = isset($_POST['es_options']) ? (array) wp_unslash($_POST['es_options']) : (isset($_POST['options']) ? (array) wp_unslash($_POST['options']) : []);
        $cleanOptions = $this->sanitizeOptionsRecursively($rawOptions);

        // Fix BUG-DATA-03: Ensure repeaters with 0 rows are saved as empty arrays []
        $schema = OptionsSchema::getSchema();
        foreach ($schema as $tab) {
            foreach ($tab['panels'] ?? [] as $panel) {
                foreach ($panel['fields'] ?? [] as $fKey => $fDef) {
                    if (($fDef['type'] ?? '') === 'repeater') {
                        if (array_key_exists($fKey, $cleanOptions)) {
                            if (!is_array($cleanOptions[$fKey])) {
                                $cleanOptions[$fKey] = [];
                            }
                        }
                    }
                }
            }
        }

        $existing = get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $merged = array_merge($existing, $cleanOptions);
        update_option(self::OPTION_NAME, $merged);

        // Fix BUG-CACHE-22: Invalidate in-memory cache immediately
        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }

        wp_send_json_success([
            'message' => __('تنظیمات پوسته عرفان صنعت اصفهان با موفقیت ذخیره شد.', 'erfansanat'),
        ]);
    }

    /**
     * Recursively sanitize all option inputs.
     *
     * @param array $options
     * @return array
     */
    protected function sanitizeOptionsRecursively(array $options): array {
        $clean = [];

        foreach ($options as $key => $val) {
            // Fix BUG-UI-04: Strip template ghost row __INDEX__
            if ($key === '__INDEX__') {
                continue;
            }

            $key = sanitize_key($key);

            if (is_array($val)) {
                $clean[$key] = $this->sanitizeOptionsRecursively($val);
            } elseif ($key === '__INDEX__') {
                continue;
            } elseif (is_numeric($val) && (str_ends_with($key, '_width') || str_ends_with($key, '_height') || str_ends_with($key, '_count') || str_ends_with($key, '_cols') || str_ends_with($key, '_size') || in_array($key, ['logo_width', 'base_font_size', 'blog_count', 'sms_otp_digits', 'sms_otp_expiry', 'sms_otp_max_tries', 'sms_cooldown', 'sms_daily_limit', 'sms_lockout_duration', 'sms_style1_show_guarantee'], true))) {
                // Fix BUG-OPT-42: Prevent numeric and range options (like logo_width) from being corrupted by esc_url_raw
                $clean[$key] = absint($val);
            } elseif (in_array($key, ['sms_api_key', 'sms_line_number', 'sms_pattern_code', 'sms_test_mobile', 'sms_emergency_key', 'sms_login_style', 'sms_redirect_destination'], true)) {
                $clean[$key] = sanitize_text_field((string) $val);
            } elseif (str_ends_with($key, '_text') || str_ends_with($key, '_title') || str_ends_with($key, '_alt') || str_ends_with($key, '_label') || str_ends_with($key, '_name') || str_ends_with($key, '_eyebrow') || str_ends_with($key, '_heading') || in_array($key, ['title', 'text', 'label', 'eyebrow', 'badge', 'cta_text'], true)) {
                // Fix BUG-DATA-02: Sanitize text and labels as text even if substring has 'link' or 'image'
                $clean[$key] = sanitize_text_field((string) $val);
            } elseif (in_array($key, ['custom_css', 'header_scripts', 'footer_scripts'], true)) {
                if ($key === 'custom_css') {
                    $clean[$key] = is_string($val) ? preg_replace('#</?\s*style[^>]*>#i', '', trim($val)) : '';
                } else {
                    $clean[$key] = is_string($val) ? trim($val) : '';
                }
            } elseif (str_contains($key, 'desc') || str_contains($key, 'message') || str_contains($key, 'terms') || str_contains($key, 'about') || str_contains($key, 'content') || str_contains($key, 'bio')) {
                $clean[$key] = sanitize_textarea_field((string) $val);
            } elseif (str_ends_with($key, '_url') || str_ends_with($key, '_link') || in_array($key, ['link', 'url', 'target_url', 'action_url', 'catalog_file'], true)) {
                $clean[$key] = esc_url_raw(trim((string) $val));
            } elseif (str_contains($key, 'image') || str_contains($key, 'logo') || str_contains($key, 'icon') || str_contains($key, 'banner')) {
                $clean[$key] = esc_url_raw(trim((string) $val));
            } else {
                $clean[$key] = sanitize_text_field((string) $val);
            }
        }

        return $clean;
    }

    /**
     * Render the main dashboard view.
     */
    public function renderDashboardView(): void {
        $schema = OptionsSchema::getSchema();
        $storedOptions = get_option(self::OPTION_NAME, []);
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }

        $nonce = wp_create_nonce(self::NONCE_ACTION);
        $activeTab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : array_key_first($schema);
        if (!isset($schema[$activeTab])) {
            $activeTab = array_key_first($schema);
        }
        ?>
        <div class="wrap" id="es-theme-options-wrap">
            <form id="es-theme-options-form" method="post" action="">
                <input type="hidden" name="action" value="es_save_theme_options" />
                <input type="hidden" name="es_nonce" value="<?php echo esc_attr($nonce); ?>" />

                <!-- Header -->
                <div class="es-options-header">
                    <div class="es-options-header__title">
                        <div class="es-options-header__icon">
                            <span class="dashicons dashicons-lightbulb"></span>
                        </div>
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <h1><?php esc_html_e('پیشخوان مدیریت و تنظیمات قالب عرفان صنعت', 'erfansanat'); ?></h1>
                                <span class="es-options-header__badge"><?php esc_html_e('نسخه ۲.۵ | ESE Core', 'erfansanat'); ?></span>
                            </div>
                            <div class="es-options-header__tagline"><?php esc_html_e('سیستم جامع کنترل و ویرایش داینامیک تمامی تیتراژها، سکشن‌ها و عناصر وب‌سایت', 'erfansanat'); ?></div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div class="es-options-header__search">
                            <span class="dashicons dashicons-search"></span>
                            <input type="search" id="es-options-search-input" placeholder="<?php esc_attr_e('جستجوی سریع بین گزینه‌ها و تیتراژها...', 'erfansanat'); ?>" autocomplete="off" />
                        </div>
                        <button type="submit" class="button es-save-btn es-save-btn--header">
                            <span class="dashicons dashicons-saved" style="vertical-align: middle; margin-left: 4px;"></span>
                            <?php esc_html_e('ذخیره تغییرات', 'erfansanat'); ?>
                        </button>
                    </div>
                </div>

                <!-- Body -->
                <div class="es-options-body">
                    <!-- Sidebar Tabs -->
                    <div class="es-options-sidebar">
                        <ul class="es-options-tabs">
                            <?php foreach ($schema as $tabKey => $tab):
                                $isActive = ($tabKey === $activeTab);
                                $icon = $tab['icon'] ?? 'dashicons-admin-generic';
                            ?>
                                <li>
                                    <a class="es-options-tab-link <?php echo $isActive ? 'is-active' : ''; ?>" data-tab="<?php echo esc_attr($tabKey); ?>">
                                        <span class="dashicons <?php echo esc_attr($icon); ?>"></span>
                                        <span><?php echo esc_html($tab['label']); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Main Tab Panes -->
                    <div class="es-options-main">
                        <?php foreach ($schema as $tabKey => $tab):
                            $isActive = ($tabKey === $activeTab);
                            $panels   = $tab['panels'] ?? [];
                            $panelCount = count($panels);
                        ?>
                            <div class="es-tab-pane <?php echo $isActive ? 'is-active' : ''; ?>" id="es-tab-<?php echo esc_attr($tabKey); ?>">
                                <?php if ($panelCount > 1): ?>
                                    <!-- Sticky Segmented Sub-Tabs Bar (Option 1) -->
                                    <div class="es-segmented-bar" role="tablist">
                                        <?php foreach ($panels as $pIndex => $panel):
                                            $pId = $panel['id'] ?? ('panel-' . $pIndex);
                                            $pTitle = $panel['title'] ?? ('بخش ' . ($pIndex + 1));
                                            $pIcon = $panel['icon'] ?? 'dashicons-admin-generic';
                                            $isPillActive = ($pIndex === 0);
                                        ?>
                                            <button type="button" class="es-pill-btn <?php echo $isPillActive ? 'is-active' : ''; ?>" data-subpanel="<?php echo esc_attr($pId); ?>" role="tab" aria-selected="<?php echo $isPillActive ? 'true' : 'false'; ?>">
                                                <span class="dashicons <?php echo esc_attr($pIcon); ?>"></span>
                                                <span><?php echo esc_html($pTitle); ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php foreach ($panels as $pIndex => $panel):
                                    $pId = $panel['id'] ?? ('panel-' . $pIndex);
                                    $isSubActive = ($panelCount <= 1 || $pIndex === 0);
                                ?>
                                    <div class="es-panel es-subpanel <?php echo $isSubActive ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="<?php echo esc_attr($pId); ?>">
                                        <div class="es-panel__header">
                                            <h3 class="es-panel__title"><?php echo esc_html($panel['title']); ?></h3>
                                            <?php if (!empty($panel['desc'])): ?>
                                                <p class="es-panel__desc"><?php echo esc_html($panel['desc']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="es-panel__body">
                                            <?php
                                            $fields = $panel['fields'] ?? [];
                                            foreach ($fields as $fieldKey => $fieldDef) {
                                                $fieldVal = $storedOptions[$fieldKey] ?? ($fieldDef['default'] ?? '');
                                                FieldRenderer::renderField($fieldKey, $fieldDef, $fieldVal, 'es_options');
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <?php if ($tabKey === 'sms_auth'): ?>
                                    <div class="es-panel" style="border: 1px solid #10b981; background: #f8fafc;">
                                        <div class="es-panel__header" style="border-bottom: 1px solid #e2e8f0; background: #f0fdf4;">
                                            <h3 class="es-panel__title" style="color: #065f46; display: flex; align-items: center; justify-content: space-between;">
                                                <span><?php esc_html_e('مرکز مانیتورینگ زنده، استعلام اعتبار و لاگ‌های پیامک', 'erfansanat'); ?></span>
                                                <span id="ese-sms-gateway-status" style="font-size: 11px; padding: 3px 8px; border-radius: 6px; background: #dcfce7; color: #166534; font-weight: bold;">
                                                    ● وب‌سرویس فعال
                                                </span>
                                            </h3>
                                            <p class="es-panel__desc" style="color: #047857;"><?php esc_html_e('بررسی بلادرنگ موجودی حساب، ارسال پیامک آزمایشی و مدیریت وقایع احراز هویت.', 'erfansanat'); ?></p>
                                        </div>
                                        <div class="es-panel__body">
                                            <!-- Action Buttons & Credit Widget -->
                                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <button type="button" id="ese-btn-check-credit" class="button button-primary" style="height: 38px; padding: 0 16px; font-weight: bold; background: #047857; border-color: #047857;">
                                                        <span class="dashicons dashicons-money-alt" style="vertical-align: middle; margin-left: 4px;"></span>
                                                        <?php esc_html_e('استعلام موجودی شارژ حساب', 'erfansanat'); ?>
                                                    </button>
                                                    <button type="button" id="ese-btn-test-sms" class="button button-secondary" style="height: 38px; padding: 0 16px; font-weight: bold; border-color: #047857; color: #047857; background: #fff;">
                                                        <span class="dashicons dashicons-email-alt" style="vertical-align: middle; margin-left: 4px;"></span>
                                                        <?php esc_html_e('ارسال پیامک تستی به شماره تست', 'erfansanat'); ?>
                                                    </button>
                                                    <button type="button" id="ese-btn-clear-sms-logs" class="button button-link-delete" style="height: 38px; padding: 0 12px; font-weight: bold; color: #dc2626;">
                                                        <span class="dashicons dashicons-trash" style="vertical-align: middle;"></span>
                                                        <?php esc_html_e('پاکسازی تاریخچه لاگ‌ها', 'erfansanat'); ?>
                                                    </button>
                                                </div>
                                                <div id="ese-credit-badge-container" style="font-size: 13px; font-weight: 800; color: #065f46; background: #ecfdf5; padding: 8px 14px; border-radius: 8px; border: 1px solid #a7f3d0;">
                                                    موجودی: <span id="ese-live-credit-val">--</span>
                                                </div>
                                            </div>

                                            <div id="ese-test-sms-result" style="display: none; padding: 12px 16px; border-radius: 8px; font-size: 13px; font-weight: bold; line-height: 1.6; margin-bottom: 16px;"></div>

                                            <!-- Audit Logs Table -->
                                            <div>
                                                <h4 style="font-size: 13px; font-weight: 800; color: #1e293b; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between;">
                                                    <span><?php esc_html_e('گزارش رویدادهای اخیر پیامکی (Audit Logs):', 'erfansanat'); ?></span>
                                                    <span style="font-size: 11px; font-weight: normal; color: #64748b;"><?php esc_html_e('حداکثر ۲۰۰ رویداد اخیر با رعایت حریم خصوصی', 'erfansanat'); ?></span>
                                                </h4>
                                                <?php
                                                $recentLogs = class_exists('\ErfanSanat\Theme\SMS\SMSLogger') ? \ErfanSanat\Theme\SMS\SMSLogger::getRecent(15) : [];
                                                if (!empty($recentLogs)):
                                                ?>
                                                    <table class="widefat striped" id="ese-sms-logs-table" style="font-size: 12px; border-radius: 8px; overflow: hidden; background: #fff;">
                                                        <thead>
                                                            <tr>
                                                                <th><?php esc_html_e('زمان', 'erfansanat'); ?></th>
                                                                <th><?php esc_html_e('شماره همراه', 'erfansanat'); ?></th>
                                                                <th><?php esc_html_e('نوع رویداد', 'erfansanat'); ?></th>
                                                                <th><?php esc_html_e('توضیحات و پاسخ وب‌سرویس', 'erfansanat'); ?></th>
                                                                <th><?php esc_html_e('آدرس IP', 'erfansanat'); ?></th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($recentLogs as $log): ?>
                                                                <tr>
                                                                    <td><?php echo esc_html($log['time']); ?></td>
                                                                    <td dir="ltr" style="text-align: right;"><?php echo esc_html($log['mobile']); ?></td>
                                                                    <td>
                                                                        <?php if ($log['event'] === 'send'): ?>
                                                                            <span style="color: #047857; font-weight: bold;">ارسال OTP</span>
                                                                        <?php elseif ($log['event'] === 'verify_ok'): ?>
                                                                            <span style="color: #0284c7; font-weight: bold;">ورود موفق</span>
                                                                        <?php elseif ($log['event'] === 'verify_fail'): ?>
                                                                            <span style="color: #e11d48; font-weight: bold;">کد اشتباه</span>
                                                                        <?php elseif ($log['event'] === 'rate_limited'): ?>
                                                                            <span style="color: #d97706; font-weight: bold;">محدودیت نرخ / سقف روزانه</span>
                                                                        <?php elseif ($log['event'] === 'locked_out'): ?>
                                                                            <span style="color: #b91c1c; font-weight: bold;">مسدود موقت</span>
                                                                        <?php else: ?>
                                                                            <span style="color: #64748b;"><?php echo esc_html($log['event']); ?></span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td><?php echo esc_html($log['detail']); ?></td>
                                                                    <td><code><?php echo esc_html($log['ip']); ?></code></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                <?php else: ?>
                                                    <p id="ese-no-sms-logs" style="font-size: 12px; color: #64748b;"><?php esc_html_e('هنوز هیچ رویداد پیامکی ثبت نشده است.', 'erfansanat'); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sticky Save Bar -->
                <div class="es-save-bar">
                    <div class="es-save-bar__status">
                        <span class="es-save-bar__dot"></span>
                        <span class="dashicons dashicons-yes" style="color: #047857;"></span>
                        <span class="es-save-bar__status-text"><?php esc_html_e('تمامی تغییرات با دیتابیس همگام است.', 'erfansanat'); ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span class="es-save-bar__shortcut" title="<?php esc_attr_e('کلید میانبر ذخیره', 'erfansanat'); ?>">
                            <kbd>Ctrl</kbd> + <kbd>S</kbd>
                        </span>
                        <button type="submit" class="button es-save-btn es-save-btn--footer">
                            <span class="dashicons dashicons-saved" style="vertical-align: middle; margin-left: 4px;"></span>
                            <?php esc_html_e('ذخیره تغییرات', 'erfansanat'); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
}
