<?php
/**
 * WordPress Appearance -> Menus Custom Mega Menu Fields.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class NavMenuMetaBox {

    public const NONCE_ACTION = 'update-nav_menu';
    public const NONCE_FIELD  = 'update-nav-menu-nonce';

    /**
     * Boot hooks for nav-menus.php.
     */
    public static function init(): void {
        $instance = new self();
        add_action('wp_nav_menu_item_custom_fields', [$instance, 'renderFields'], 10, 5);
        add_action('wp_update_nav_menu_item', [$instance, 'saveFields'], 10, 3);
        add_action('admin_enqueue_scripts', [$instance, 'enqueueMenuAdminAssets']);
    }

    /**
     * Enqueue CSS & JS exclusively on Appearance -> Menus screen.
     */
    public function enqueueMenuAdminAssets(string $hook): void {
        if ($hook !== 'nav-menus.php') {
            return;
        }

        $fallback = function_exists('es_theme_version') ? es_theme_version() : (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '2.7.8');
        $cssAsset = \ErfanSanat\Theme\Admin\ThemeOptions::resolveAdminAsset('assets/css/admin-nav-menus.css', $fallback);
        wp_enqueue_style('es-admin-nav-menus', $cssAsset['uri'], [], $cssAsset['ver']);

        $jsAsset = \ErfanSanat\Theme\Admin\ThemeOptions::resolveAdminAsset('assets/js/admin-nav-menus.js', $fallback);
        wp_enqueue_script('es-admin-nav-menus', $jsAsset['uri'], ['jquery'], $jsAsset['ver'], true);
    }

    /**
     * Render mega-menu fields inside each menu item card in WP Admin.
     *
     * @param int       $itemId Menu item ID.
     * @param \WP_Post|object $menuItem Menu item data object.
     * @param int       $depth  Depth of menu item.
     * @param \stdClass $args   Menu item args.
     * @param int       $id     Nav menu ID.
     */
    public function renderFields(int $itemId, object $menuItem, int $depth, object $args, int $id = 0): void {
        $meta         = MenuRegistry::getItemMeta($itemId);
        $layouts      = MenuRegistry::getLayouts();
        $badgeColors  = MenuRegistry::getBadgeColors();
        $icons        = MenuRegistry::getIcons();
        $widths       = MenuRegistry::getWidths();
        $ratios       = MenuRegistry::getSidebarRatios();
        $autoSources  = MenuRegistry::getAutoSources();

        $hasMegaActive = ($meta['layout'] !== 'auto' && $meta['layout'] !== '') || $meta['badge'] !== '' || $meta['icon'] !== 'none';
        $isFeatured    = ($meta['layout'] === 'featured_cards');
        ?>
        <div class="es-menu-meta-box description-wide" data-es-menu-item="<?php echo esc_attr((string) $itemId); ?>" data-es-depth="<?php echo esc_attr((string) $depth); ?>">
            <button type="button" class="es-menu-meta-toggle" aria-expanded="false">
                <span class="es-menu-meta-toggle__title">
                    <span class="dashicons dashicons-layout"></span>
                    <span><?php esc_html_e('تنظیمات مگامنو و آیکون عرفان صنعت', 'erfansanat'); ?></span>
                    <?php if ($hasMegaActive) : ?>
                        <span class="es-menu-meta-pill"><?php esc_html_e('سفارشی‌شده', 'erfansanat'); ?></span>
                    <?php endif; ?>
                </span>
                <span class="dashicons dashicons-arrow-down-alt2 es-menu-meta-toggle__chevron"></span>
            </button>

            <div class="es-menu-meta-body" style="display:none;">
                <!-- Depth 0 Settings -->
                <div class="es-menu-depth-group es-menu-depth-0">
                    <div class="es-menu-grid">
                        <label class="es-menu-field">
                            <span><?php esc_html_e('نوع مگامنو / چیدمان', 'erfansanat'); ?></span>
                            <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_layout]" class="es-menu-layout-select">
                                <?php foreach ($layouts as $lKey => $lLabel) : ?>
                                    <option value="<?php echo esc_attr($lKey); ?>" <?php selected($meta['layout'], $lKey); ?>><?php echo esc_html($lLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="es-menu-field">
                            <span><?php esc_html_e('عرض پنل مگامنو', 'erfansanat'); ?></span>
                            <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_width]">
                                <?php foreach ($widths as $wKey => $wLabel) : ?>
                                    <option value="<?php echo esc_attr($wKey); ?>" <?php selected($meta['width'], $wKey); ?>><?php echo esc_html($wLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="es-menu-field">
                            <span><?php esc_html_e('نسبت ستون تب / محتوا', 'erfansanat'); ?></span>
                            <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_sidebar_cols]">
                                <?php foreach ($ratios as $rKey => $rLabel) : ?>
                                    <option value="<?php echo esc_attr($rKey); ?>" <?php selected($meta['sidebar_cols'], $rKey); ?>><?php echo esc_html($rLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="es-menu-field">
                            <span><?php esc_html_e('سرتیتر ستون / پنل مگامنو', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_panel_title]" value="<?php echo esc_attr($meta['panel_title']); ?>" placeholder="<?php esc_attr_e('مثلاً: دسته‌بندی تولیدات', 'erfansanat'); ?>" />
                        </label>

                        <label class="es-menu-field">
                            <span><?php esc_html_e('متن تکمیلی هدر پنل (اختیاری)', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_panel_meta]" value="<?php echo esc_attr($meta['panel_meta']); ?>" placeholder="ISO 9001:2015 · GS1" />
                        </label>
                    </div>

                    <div class="es-menu-grid">
                        <label class="es-menu-field">
                            <span><?php esc_html_e('متن دکمه فوتر ۱ (لینک فرعی)', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_cta1_text]" value="<?php echo esc_attr($meta['cta1_text']); ?>" placeholder="<?php esc_attr_e('مثلاً: فروشگاه آنلاین', 'erfansanat'); ?>" />
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('آدرس دکمه فوتر ۱', 'erfansanat'); ?></span>
                            <input type="text" dir="ltr" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_cta1_url]" value="<?php echo esc_attr($meta['cta1_url']); ?>" placeholder="/shop/?purchasable=true" />
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('متن دکمه فوتر ۲ (دکمه اصلی سبز)', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_cta2_text]" value="<?php echo esc_attr($meta['cta2_text']); ?>" placeholder="<?php esc_attr_e('مثلاً: مشاهده همه', 'erfansanat'); ?>" />
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('آدرس دکمه فوتر ۲', 'erfansanat'); ?></span>
                            <input type="text" dir="ltr" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_cta2_url]" value="<?php echo esc_attr($meta['cta2_url']); ?>" placeholder="/shop/" />
                        </label>
                    </div>

                    <!-- Conditional Promo Card fields for featured_cards -->
                    <div class="es-menu-promo-fields" style="<?php echo $isFeatured ? '' : 'display:none;'; ?>">
                        <div class="es-menu-subtitle"><?php esc_html_e('تنظیمات کارت معرفی سازمانی (ستون سمت راست مگامنو)', 'erfansanat'); ?></div>
                        <div class="es-menu-grid">
                            <label class="es-menu-field">
                                <span><?php esc_html_e('برچسب بالای کارت', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_badge]" value="<?php echo esc_attr($meta['promo_badge']); ?>" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('عنوان کارت معرفی', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_title]" value="<?php echo esc_attr($meta['promo_title']); ?>" />
                            </label>
                            <label class="es-menu-field es-menu-field--full">
                                <span><?php esc_html_e('توضیح کوتاه کارت معرفی', 'erfansanat'); ?></span>
                                <textarea rows="2" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_desc]"><?php echo esc_textarea($meta['promo_desc']); ?></textarea>
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('عدد آمار ۱', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_stat1_val]" value="<?php echo esc_attr($meta['promo_stat1_val']); ?>" placeholder="+۸۵۰" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('برچسب آمار ۱', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_stat1_lbl]" value="<?php echo esc_attr($meta['promo_stat1_lbl']); ?>" placeholder="پروژه شهری" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('عدد آمار ۲', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_stat2_val]" value="<?php echo esc_attr($meta['promo_stat2_val']); ?>" placeholder="۲۴ ماه" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('برچسب آمار ۲', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_stat2_lbl]" value="<?php echo esc_attr($meta['promo_stat2_lbl']); ?>" placeholder="گارانتی تعویض" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('متن دکمه کارت معرفی', 'erfansanat'); ?></span>
                                <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_cta_text]" value="<?php echo esc_attr($meta['promo_cta_text']); ?>" />
                            </label>
                            <label class="es-menu-field">
                                <span><?php esc_html_e('لینک دکمه کارت معرفی', 'erfansanat'); ?></span>
                                <input type="text" dir="ltr" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_promo_cta_url]" value="<?php echo esc_attr($meta['promo_cta_url']); ?>" />
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Depth 1 Settings (Tab / Group / Card) -->
                <div class="es-menu-depth-group es-menu-depth-1">
                    <div class="es-menu-grid">
                        <label class="es-menu-field">
                            <span><?php esc_html_e('عنوان کوتاه تب در موبایل', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_mobile_label]" value="<?php echo esc_attr($meta['mobile_label']); ?>" placeholder="<?php esc_attr_e('مثلاً: پیکسل و برد', 'erfansanat'); ?>" />
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('توضیح / زیرعنوان کوتاه (برای کارت‌ها)', 'erfansanat'); ?></span>
                            <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_subtitle]" value="<?php echo esc_attr($meta['subtitle']); ?>" placeholder="<?php esc_attr_e('توضیح تک‌خطی زیر عنوان کارت', 'erfansanat'); ?>" />
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('تعداد ستون لینک‌های این تب', 'erfansanat'); ?></span>
                            <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_grid_cols]">
                                <option value="default" <?php selected($meta['grid_cols'], 'default'); ?>><?php esc_html_e('تبعیت از پیش‌فرض سراسری (از تنظیمات قالب)', 'erfansanat'); ?></option>
                                <option value="2" <?php selected($meta['grid_cols'], '2'); ?>><?php esc_html_e('۲ ستونه (اختصاصی این تب)', 'erfansanat'); ?></option>
                                <option value="3" <?php selected($meta['grid_cols'], '3'); ?>><?php esc_html_e('۳ ستونه (مناسب شهرها و لیست‌های بلند)', 'erfansanat'); ?></option>
                            </select>
                        </label>
                        <label class="es-menu-field">
                            <span><?php esc_html_e('منبع زیرمنوها (دستی یا خودکار)', 'erfansanat'); ?></span>
                            <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_auto_source]">
                                <?php foreach ($autoSources as $sKey => $sLabel) : ?>
                                    <option value="<?php echo esc_attr($sKey); ?>" <?php selected($meta['auto_source'], $sKey); ?>><?php echo esc_html($sLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <!-- Shared Fields (Icon & Badge) -->
                <div class="es-menu-grid es-menu-shared-fields">
                    <label class="es-menu-field es-menu-shared-icon">
                        <span><?php esc_html_e('آیکون (Lucide SVG)', 'erfansanat'); ?></span>
                        <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_icon]">
                            <?php foreach ($icons as $iKey => $iDef) : ?>
                                <option value="<?php echo esc_attr($iKey); ?>" <?php selected($meta['icon'], $iKey); ?>><?php echo esc_html($iDef['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="es-menu-field">
                        <span><?php esc_html_e('متن نشان چشمک‌زن (Badge)', 'erfansanat'); ?></span>
                        <input type="text" name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_badge]" value="<?php echo esc_attr($meta['badge']); ?>" placeholder="<?php esc_attr_e('مثلاً: ویژه یا جدید', 'erfansanat'); ?>" />
                    </label>
                    <label class="es-menu-field">
                        <span><?php esc_html_e('رنگ نشان', 'erfansanat'); ?></span>
                        <select name="es_menu_meta[<?php echo esc_attr((string) $itemId); ?>][_es_menu_badge_color]">
                            <?php foreach ($badgeColors as $cKey => $cLabel) : ?>
                                <option value="<?php echo esc_attr($cKey); ?>" <?php selected($meta['badge_color'], $cKey); ?>><?php echo esc_html($cLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Sanitize submitted mega-menu metadata array for a single menu item.
     *
     * @param array<string, mixed> $raw Raw input map keyed by meta key.
     * @return array<string, string>
     */
    public static function sanitizeMeta(array $raw): array {
        $layouts     = MenuRegistry::getLayouts();
        $badgeColors = MenuRegistry::getBadgeColors();
        $icons       = MenuRegistry::getIcons();
        $widths      = MenuRegistry::getWidths();
        $ratios      = MenuRegistry::getSidebarRatios();
        $autoSources = MenuRegistry::getAutoSources();

        $sanitizeUrl = static function (string $val): string {
            $trimmed = trim($val);
            if ($trimmed === '') {
                return '';
            }
            if (preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
                return '';
            }
            if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#')) {
                return sanitize_text_field($trimmed);
            }
            return esc_url_raw($trimmed);
        };

        $layout = sanitize_key((string) ($raw[MenuRegistry::META_LAYOUT] ?? 'auto'));
        if (!array_key_exists($layout, $layouts)) {
            $layout = 'auto';
        }

        $badgeColor = sanitize_key((string) ($raw[MenuRegistry::META_BADGE_COLOR] ?? 'emerald'));
        if (!array_key_exists($badgeColor, $badgeColors)) {
            $badgeColor = 'emerald';
        }

        $icon = sanitize_key((string) ($raw[MenuRegistry::META_ICON] ?? 'none'));
        if (!array_key_exists($icon, $icons)) {
            $icon = 'none';
        }

        $width = sanitize_key((string) ($raw[MenuRegistry::META_WIDTH] ?? 'default'));
        if (!array_key_exists($width, $widths)) {
            $width = 'default';
        }

        $ratio = sanitize_key((string) ($raw[MenuRegistry::META_SIDEBAR_COLS] ?? '5_7'));
        if (!array_key_exists($ratio, $ratios)) {
            $ratio = '5_7';
        }

        $gridCols = (string) ($raw[MenuRegistry::META_GRID_COLS] ?? 'default');
        if (!in_array($gridCols, ['default', '2', '3'], true)) {
            $gridCols = 'default';
        }

        $autoSource = sanitize_key((string) ($raw[MenuRegistry::META_AUTO_SOURCE] ?? 'manual'));
        if (!array_key_exists($autoSource, $autoSources)) {
            $autoSource = 'manual';
        }

        return [
            MenuRegistry::META_LAYOUT          => $layout,
            MenuRegistry::META_BADGE           => sanitize_text_field((string) ($raw[MenuRegistry::META_BADGE] ?? '')),
            MenuRegistry::META_BADGE_COLOR     => $badgeColor,
            MenuRegistry::META_ICON            => $icon,
            MenuRegistry::META_WIDTH           => $width,
            MenuRegistry::META_SIDEBAR_COLS    => $ratio,
            MenuRegistry::META_PANEL_TITLE     => sanitize_text_field((string) ($raw[MenuRegistry::META_PANEL_TITLE] ?? '')),
            MenuRegistry::META_PANEL_META      => sanitize_text_field((string) ($raw[MenuRegistry::META_PANEL_META] ?? '')),
            MenuRegistry::META_CTA1_TEXT       => sanitize_text_field((string) ($raw[MenuRegistry::META_CTA1_TEXT] ?? '')),
            MenuRegistry::META_CTA1_URL        => $sanitizeUrl((string) ($raw[MenuRegistry::META_CTA1_URL] ?? '')),
            MenuRegistry::META_CTA2_TEXT       => sanitize_text_field((string) ($raw[MenuRegistry::META_CTA2_TEXT] ?? '')),
            MenuRegistry::META_CTA2_URL        => $sanitizeUrl((string) ($raw[MenuRegistry::META_CTA2_URL] ?? '')),
            MenuRegistry::META_PROMO_BADGE     => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_BADGE] ?? '')),
            MenuRegistry::META_PROMO_TITLE     => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_TITLE] ?? '')),
            MenuRegistry::META_PROMO_DESC      => sanitize_textarea_field((string) ($raw[MenuRegistry::META_PROMO_DESC] ?? '')),
            MenuRegistry::META_PROMO_STAT1_VAL => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_STAT1_VAL] ?? '')),
            MenuRegistry::META_PROMO_STAT1_LBL => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_STAT1_LBL] ?? '')),
            MenuRegistry::META_PROMO_STAT2_VAL => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_STAT2_VAL] ?? '')),
            MenuRegistry::META_PROMO_STAT2_LBL => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_STAT2_LBL] ?? '')),
            MenuRegistry::META_PROMO_CTA_TEXT  => sanitize_text_field((string) ($raw[MenuRegistry::META_PROMO_CTA_TEXT] ?? '')),
            MenuRegistry::META_PROMO_CTA_URL   => $sanitizeUrl((string) ($raw[MenuRegistry::META_PROMO_CTA_URL] ?? '')),
            MenuRegistry::META_MOBILE_LABEL    => sanitize_text_field((string) ($raw[MenuRegistry::META_MOBILE_LABEL] ?? '')),
            MenuRegistry::META_SUBTITLE        => sanitize_text_field((string) ($raw[MenuRegistry::META_SUBTITLE] ?? '')),
            MenuRegistry::META_GRID_COLS       => $gridCols,
            MenuRegistry::META_AUTO_SOURCE     => $autoSource,
        ];
    }

    /**
     * Save custom mega-menu fields when WordPress updates a nav menu item.
     * Supports both compact single-field `es_menu_meta_json` (prevents max_input_vars truncation)
     * and standard `es_menu_meta[itemId]` POST arrays.
     */
    public function saveFields(int $menuId, int $menuItemDbId, array $args): void {
        if (!current_user_can('edit_theme_options')) {
            return;
        }
        $nonce = isset($_POST[self::NONCE_FIELD]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }

        $raw = null;
        if (isset($_POST['es_menu_meta_json']) && is_string($_POST['es_menu_meta_json'])) {
            static $decodedJsonMap = null;
            static $lastRawJson    = null;
            $rawJsonStr            = (string) wp_unslash($_POST['es_menu_meta_json']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- menu meta decoded and sanitized field by field below (nonce verified above)
            if ($rawJsonStr !== $lastRawJson) {
                $decoded        = json_decode($rawJsonStr, true);
                $decodedJsonMap = is_array($decoded) ? $decoded : [];
                $lastRawJson    = $rawJsonStr;
            }
            if (isset($decodedJsonMap[$menuItemDbId]) && is_array($decodedJsonMap[$menuItemDbId])) {
                $raw = $decodedJsonMap[$menuItemDbId];
            } elseif (isset($decodedJsonMap[(string) $menuItemDbId]) && is_array($decodedJsonMap[(string) $menuItemDbId])) {
                $raw = $decodedJsonMap[(string) $menuItemDbId];
            }
        }

        if ($raw === null) {
            if (!isset($_POST['es_menu_meta'][$menuItemDbId]) || !is_array($_POST['es_menu_meta'][$menuItemDbId])) {
                return;
            }
            $raw = (array) wp_unslash($_POST['es_menu_meta'][$menuItemDbId]); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- menu meta decoded and sanitized field by field below (nonce verified above)
        }

        $clean = self::sanitizeMeta($raw);

        $existingMeta = function_exists('get_post_meta') ? get_post_meta($menuItemDbId) : [];
        if (!is_array($existingMeta)) {
            $existingMeta = [];
        }

        $defaultValues = [
            MenuRegistry::META_LAYOUT      => 'auto',
            MenuRegistry::META_BADGE_COLOR => 'emerald',
            MenuRegistry::META_ICON        => 'none',
            MenuRegistry::META_WIDTH       => 'default',
            MenuRegistry::META_SIDEBAR_COLS=> '5_7',
            MenuRegistry::META_GRID_COLS   => 'default',
            MenuRegistry::META_AUTO_SOURCE => 'manual',
        ];

        foreach ($clean as $metaKey => $metaVal) {
            $isDefaultOrEmpty = ($metaVal === '' || (isset($defaultValues[$metaKey]) && $metaVal === $defaultValues[$metaKey]));
            $hasExisting      = array_key_exists($metaKey, $existingMeta);

            if ($isDefaultOrEmpty) {
                if ($hasExisting) {
                    delete_post_meta($menuItemDbId, $metaKey);
                }
                continue;
            }

            $currentVal = ($hasExisting && is_array($existingMeta[$metaKey]) && array_key_exists(0, $existingMeta[$metaKey]))
                ? (string) $existingMeta[$metaKey][0]
                : null;

            if ($currentVal !== $metaVal) {
                update_post_meta($menuItemDbId, $metaKey, $metaVal);
            }
        }
    }
}
