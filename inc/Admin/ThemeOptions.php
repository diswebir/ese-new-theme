<?php
/**
 * Professional Admin Theme Options Dashboard for Erfan Sanat.
 * Integrates OptionsSchema, FieldRenderer, Frontend Design Tokens, Export/Import/Reset, and AJAX/POST save.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ThemeOptions {

    public const OPTION_NAME  = 'ese_theme_options';
    public const NONCE_ACTION = 'es_save_options_nonce';
    public const MENU_SLUG    = 'es-options';

    /**
     * Register frontend hooks unconditionally (outside is_admin()).
     */
    public static function registerFrontendHooks(): void {
        $instance = new self();
        add_action('wp_head', [$instance, 'outputFavicon'], 5);
        add_action('wp_head', [$instance, 'outputFrontendThemeVars'], 25);
        add_action('wp_head', [$instance, 'outputHeadScriptsAndCss'], 99);
        add_action('wp_footer', [$instance, 'outputFooterScripts'], 99);
    }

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

        add_action('admin_post_es_save_options', [$this, 'handleNonAjaxSave']);
        add_action('wp_ajax_es_save_theme_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_erfansanat_save_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_es_reset_options', [$this, 'handleAjaxReset']);
        add_action('wp_ajax_es_export_options', [$this, 'handleAjaxExport']);
        add_action('wp_ajax_es_import_options', [$this, 'handleAjaxImport']);
    }

    /**
     * Strip opening/closing <style> tags iteratively to prevent nested breakout payloads.
     */
    public static function stripStyleTags(string $css): string {
        $prev = null;
        do {
            $prev = $css;
            $css  = (string) preg_replace('#<\s*/?\s*style\b[^>]*>?#i', '', $css);
        } while ($css !== $prev);
        return trim($css);
    }

    /**
     * Sanitize media/asset path or full URL while preserving safe relative theme paths.
     */
    public static function sanitizeMediaValue(string $val): string {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return '';
        }
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }
        if (!preg_match('#^(https?:)?//#i', $trimmed) && !str_starts_with($trimmed, '/')) {
            if (!str_contains($trimmed, '..') && preg_match('#^[a-zA-Z0-9_./-]+$#', $trimmed)) {
                return ltrim($trimmed, '/');
            }
        }
        return esc_url_raw($trimmed);
    }

    /**
     * Output configured favicon if WP Core Site Icon is absent.
     */
    public function outputFavicon(): void {
        if (function_exists('has_site_icon') && has_site_icon()) {
            return;
        }
        $favicon = function_exists('es_opt') ? (string) es_opt('favicon', '') : '';
        if ($favicon === '') {
            return;
        }
        $resolved = function_exists('es_resolve_url') ? es_resolve_url($favicon, '') : self::sanitizeMediaValue($favicon);
        if ($resolved !== '') {
            printf("<link rel=\"icon\" href=\"%s\" />\n", esc_url($resolved));
        }
    }

    /**
     * Output dynamic CSS design tokens, typography, and smooth scroll rules in frontend <head>.
     */
    public function outputFrontendThemeVars(): void {
        $primary      = sanitize_hex_color((string) es_opt('color_primary', '#047857')) ?: '#047857';
        $primaryDark  = sanitize_hex_color((string) es_opt('color_primary_dark', '#065f46')) ?: '#065f46';
        $primaryLight = sanitize_hex_color((string) es_opt('color_primary_light', '#10b981')) ?: '#10b981';
        $accentGold   = sanitize_hex_color((string) es_opt('color_accent_gold', '#f59e0b')) ?: '#f59e0b';
        $bodyBg       = sanitize_hex_color((string) es_opt('color_body_bg', '#f6f8f7')) ?: '#f6f8f7';
        $cardBg       = sanitize_hex_color((string) es_opt('color_card_bg', '#ffffff')) ?: '#ffffff';

        $fontFamilyOpt = (string) es_opt('font_family', 'Vazirmatn');
        $fontStack     = $fontFamilyOpt === 'system'
            ? '-apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif'
            : '"Vazirmatn", "Segoe UI", Tahoma, sans-serif';

        $fontSize = absint(es_opt('base_font_size', 14));
        if ($fontSize < 12 || $fontSize > 18) {
            $fontSize = 14;
        }

        $smoothScroll = function_exists('es_is_on') ? es_is_on('smooth_scroll', true) : true;

        $css  = ":root {\n";
        $css .= "  --es-primary: {$primary};\n";
        $css .= "  --es-primary-dark: {$primaryDark};\n";
        $css .= "  --es-primary-light: {$primaryLight};\n";
        $css .= "  --es-gold: {$accentGold};\n";
        $css .= "  --es-body-bg: {$bodyBg};\n";
        $css .= "  --es-card-bg: {$cardBg};\n";
        $css .= "  --es-base-font-size: {$fontSize}px;\n";
        $css .= "  --font-sans: {$fontStack};\n";
        if (strcasecmp($primary, '#047857') !== 0) {
            $css .= "  --color-emerald-700: {$primary};\n";
        }
        if (strcasecmp($primaryDark, '#065f46') !== 0) {
            $css .= "  --color-emerald-800: {$primaryDark};\n";
        }
        if (strcasecmp($primaryLight, '#10b981') !== 0) {
            $css .= "  --color-emerald-500: {$primaryLight};\n";
        }
        if (strcasecmp($accentGold, '#f59e0b') !== 0) {
            $css .= "  --color-amber-500: {$accentGold};\n";
        }
        $css .= "}\n";

        if ($smoothScroll) {
            $css .= "html { scroll-behavior: smooth; }\n";
        }

        $css .= "body { font-family: {$fontStack}; font-size: {$fontSize}px; background-color: {$bodyBg}; }\n";

        echo "\n<style id=\"ese-theme-tokens\">\n" . $css . "</style>\n";
    }

    /**
     * Output custom CSS and header scripts in wp_head.
     */
    public function outputHeadScriptsAndCss(): void {
        $customCss = function_exists('es_opt') ? (string) es_opt('custom_css', '') : '';
        if ($customCss !== '') {
            $sanitizedCss = self::stripStyleTags($customCss);
            if ($sanitizedCss !== '') {
                echo "\n<style id=\"ese-custom-css\">\n" . $sanitizedCss . "\n</style>\n";
            }
        }

        $headerScripts = function_exists('es_opt') ? (string) es_opt('header_scripts', '') : '';
        if ($headerScripts !== '') {
            echo "\n<!-- ESE Custom Header Scripts -->\n" . $headerScripts . "\n";
        }
    }

    /**
     * Output custom footer scripts in wp_footer.
     */
    public function outputFooterScripts(): void {
        $footerScripts = function_exists('es_opt') ? (string) es_opt('footer_scripts', '') : '';
        if ($footerScripts !== '') {
            echo "\n<!-- ESE Custom Footer Scripts -->\n" . $footerScripts . "\n";
        }
    }

    /**
     * Seamless 301 canonical redirect from legacy 'erfansanat-dashboard' slug to 'es-options'.
     */
    public function handleLegacyDashboardRedirect(bool $doExit = true): void {
        global $pagenow;
        if ($pagenow === 'admin.php' && isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'erfansanat-dashboard') {
            $params = [];
            foreach ($_GET as $k => $v) {
                if (is_scalar($v)) {
                    $params[sanitize_key((string) $k)] = sanitize_text_field(wp_unslash((string) $v));
                }
            }
            $params['page'] = self::MENU_SLUG;
            wp_safe_redirect(add_query_arg($params, admin_url('admin.php')), 301);
            if ($doExit) {
                exit;
            }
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
     */
    public function enqueueAdminAssets(string $hook): void {
        wp_enqueue_style('dashicons');

        $cssRel  = 'assets/css/admin-options.css';
        $cssFile = get_theme_file_path($cssRel);
        $cssVer  = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_style(
            'es-admin-options',
            get_theme_file_uri($cssRel),
            ['dashicons'],
            $cssVer
        );

        if (!str_contains($hook, self::MENU_SLUG) && !str_contains($hook, 'erfansanat-dashboard')) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        $jsRel  = 'assets/js/admin-options.js';
        $jsFile = get_theme_file_path($jsRel);
        $jsVer  = file_exists($jsFile) ? (string) filemtime($jsFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_script(
            'es-admin-options',
            get_theme_file_uri($jsRel),
            ['jquery', 'jquery-ui-sortable'],
            $jsVer,
            true
        );
    }

    /**
     * Sanitize a single field strictly according to its OptionsSchema definition.
     *
     * @param string $key      Field key.
     * @param mixed  $val      Raw submitted value.
     * @param array  $field    Field schema definition.
     * @param array  $existing Existing saved options (used to protect script fields for non-unfiltered_html).
     * @return mixed
     */
    protected function sanitizeFieldBySchema(string $key, mixed $val, array $field, array $existing = []): mixed {
        $type = $field['type'] ?? 'text';

        switch ($type) {
            case 'toggle':
            case 'checkbox':
                $norm = is_bool($val) ? ($val ? '1' : '0') : strtolower(trim((string) $val));
                return in_array($norm, ['1', 'true', 'on', 'yes'], true) ? '1' : '0';

            case 'number':
            case 'range':
                $num = (int) $val;
                if (isset($field['min'])) {
                    $num = max((int) $field['min'], $num);
                }
                if (isset($field['max'])) {
                    $num = min((int) $field['max'], $num);
                }
                return $num;

            case 'color':
                $trimmed = trim((string) $val);
                if ($trimmed === '') {
                    return '';
                }
                $hex = sanitize_hex_color($trimmed);
                return $hex ?: ($field['default'] ?? '');

            case 'select':
                $str     = (string) $val;
                $choices = isset($field['choices']) && is_array($field['choices']) ? $field['choices'] : [];
                if (!empty($choices) && !array_key_exists($str, $choices)) {
                    return $field['default'] ?? (string) array_key_first($choices);
                }
                return $str;

            case 'textarea':
                return sanitize_textarea_field((string) $val);

            case 'image':
            case 'video':
                return self::sanitizeMediaValue((string) $val);

            case 'code':
                if ($key === 'custom_css') {
                    return is_string($val) ? self::stripStyleTags($val) : '';
                }
                if (in_array($key, ['header_scripts', 'footer_scripts'], true)) {
                    if (!current_user_can('unfiltered_html')) {
                        return isset($existing[$key]) ? (string) $existing[$key] : '';
                    }
                    return is_string($val) ? trim($val) : '';
                }
                return sanitize_textarea_field((string) $val);

            case 'sortable':
                $choices = isset($field['choices']) && is_array($field['choices']) ? array_keys($field['choices']) : [];
                $parts   = array_values(array_filter(array_map('sanitize_key', explode(',', (string) $val))));
                if (!empty($choices)) {
                    $parts = array_values(array_intersect($parts, $choices));
                    foreach ($choices as $slug) {
                        if (!in_array($slug, $parts, true)) {
                            $parts[] = $slug;
                        }
                    }
                }
                return implode(',', $parts);

            case 'repeater':
                if ($val === '' || !is_array($val)) {
                    return [];
                }
                $subFields = isset($field['fields']) && is_array($field['fields']) ? $field['fields'] : [];
                $rows      = [];
                foreach ($val as $rowIdx => $row) {
                    if ((string) $rowIdx === '__INDEX__' || !is_array($row)) {
                        continue;
                    }
                    $cleanRow   = [];
                    $hasContent = false;
                    foreach ($subFields as $subKey => $subDef) {
                        $rawSub = array_key_exists($subKey, $row) ? $row[$subKey] : ($subDef['default'] ?? '');
                        $cleanSub = $this->sanitizeFieldBySchema((string) $subKey, $rawSub, $subDef, []);
                        if ($cleanSub !== '' && $cleanSub !== []) {
                            $hasContent = true;
                        }
                        $cleanRow[$subKey] = $cleanSub;
                    }
                    if ($hasContent) {
                        $rows[] = $cleanRow;
                    }
                }
                return array_values($rows);

            default:
                return sanitize_text_field((string) $val);
        }
    }

    /**
     * Sanitize submitted options strictly against OptionsSchema::getFieldMap().
     */
    public function sanitizeOptionsBySchema(array $rawOptions, array $existingOptions = []): array {
        $fieldMap = OptionsSchema::getFieldMap();
        $clean    = [];

        foreach ($rawOptions as $key => $val) {
            if ((string) $key === '__INDEX__') {
                continue;
            }
            $cleanKey = sanitize_key((string) $key);
            if (!isset($fieldMap[$cleanKey])) {
                continue;
            }
            $clean[$cleanKey] = $this->sanitizeFieldBySchema($cleanKey, $val, $fieldMap[$cleanKey], $existingOptions);
        }

        return $clean;
    }

    /**
     * Shared persistence logic for AJAX and standard POST saves.
     */
    protected function processSavePayload(array $rawOptions): array {
        $existing = get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $cleanOptions = $this->sanitizeOptionsBySchema($rawOptions, $existing);
        $merged       = array_merge($existing, $cleanOptions);
        update_option(self::OPTION_NAME, $merged);

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }

        return $merged;
    }

    /**
     * Handle AJAX options saving securely.
     */
    public function handleAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است. لطفاً صفحه را رفرش فرمایید.', 'erfansanat')], 403);
            return;
        }

        $rawOptions = isset($_POST['es_options'])
            ? (array) wp_unslash($_POST['es_options'])
            : (isset($_POST['options']) ? (array) wp_unslash($_POST['options']) : []);

        $this->processSavePayload($rawOptions);

        wp_send_json_success([
            'message' => __('تنظیمات پوسته عرفان صنعت اصفهان با موفقیت ذخیره شد.', 'erfansanat'),
        ]);
    }

    /**
     * Handle non-AJAX POST form submission fallback.
     */
    public function handleNonAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        $rawOptions = isset($_POST['es_options']) ? (array) wp_unslash($_POST['es_options']) : [];
        $this->processSavePayload($rawOptions);

        $tab = isset($_POST['es_active_tab']) ? sanitize_key(wp_unslash($_POST['es_active_tab'])) : '';
        $url = admin_url('admin.php?page=' . self::MENU_SLUG . '&saved=1' . ($tab !== '' ? '&tab=' . $tab : ''));
        wp_safe_redirect($url);
        exit;
    }

    /**
     * Reset all theme options back to OptionsSchema defaults via AJAX.
     */
    public function handleAjaxReset(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $defaults = OptionsSchema::getDefaults();
        update_option(self::OPTION_NAME, $defaults);

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }

        wp_send_json_success([
            'message' => __('تمام تنظیمات به مقادیر پیش‌فرض کارخانه بازنشانی شد.', 'erfansanat'),
        ]);
    }

    /**
     * Export current theme options as validated JSON via AJAX.
     */
    public function handleAjaxExport(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $stored = get_option(self::OPTION_NAME, []);
        if (!is_array($stored)) {
            $stored = [];
        }

        wp_send_json_success([
            'filename' => 'ese-theme-options-' . wp_date('Y-m-d-His') . '.json',
            'payload'  => [
                'theme'          => 'ese-new-theme',
                'schema_version' => defined('ES_OPTIONS_SCHEMA_VERSION') ? ES_OPTIONS_SCHEMA_VERSION : '2.0.0',
                'exported_at'    => wp_date('c'),
                'options'        => $stored,
            ],
        ]);
    }

    /**
     * Import theme options from JSON payload securely via AJAX.
     */
    public function handleAjaxImport(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $rawJson = isset($_POST['import_json']) ? (string) wp_unslash($_POST['import_json']) : '';
        $decoded = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            wp_send_json_error(['message' => __('فایل JSON نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        $candidate = isset($decoded['options']) && is_array($decoded['options']) ? $decoded['options'] : $decoded;
        if (!is_array($candidate) || empty($candidate)) {
            wp_send_json_error(['message' => __('هیچ تنظیم معتبری در فایل یافت نشد.', 'erfansanat')], 400);
            return;
        }

        $existing = get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $sanitized = $this->sanitizeOptionsBySchema($candidate, $existing);
        if (empty($sanitized)) {
            wp_send_json_error(['message' => __('کلیدهای فایل با اسکیماى قالب مطابقت ندارند.', 'erfansanat')], 400);
            return;
        }

        $merged = array_merge($existing, $sanitized);
        update_option(self::OPTION_NAME, $merged);

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }

        wp_send_json_success([
            'message' => sprintf(__('%d تنظیم با موفقیت درون‌ریزی و ذخیره شد.', 'erfansanat'), count($sanitized)),
            'count'   => count($sanitized),
        ]);
    }

    /**
     * Render the main dashboard view.
     */
    public function renderDashboardView(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $schema        = OptionsSchema::getSchema();
        $storedOptions = get_option(self::OPTION_NAME, []);
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }

        $nonce     = wp_create_nonce(self::NONCE_ACTION);
        $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : array_key_first($schema);
        if (!isset($schema[$activeTab])) {
            $activeTab = array_key_first($schema);
        }
        ?>
        <div class="wrap" id="es-theme-options-wrap">
            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('تنظیمات با موفقیت ذخیره شد.', 'erfansanat'); ?></p></div>
            <?php endif; ?>

            <form id="es-theme-options-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="es_save_options" />
                <input type="hidden" name="es_nonce" value="<?php echo esc_attr($nonce); ?>" />
                <input type="hidden" name="es_active_tab" id="es-active-tab-input" value="<?php echo esc_attr((string) $activeTab); ?>" />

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
                            <div class="es-options-header__tagline"><?php esc_html_e('سیستم جامع کنترل و ویرایش داینامیک تمامی تنظیمات، سکشن‌ها و عناصر وب‌سایت', 'erfansanat'); ?></div>
                        </div>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                        <div class="es-options-header__search">
                            <input type="search" id="es-options-search-input" placeholder="<?php esc_attr_e('جستجوی سریع بین گزینه‌ها و تنظیمات...', 'erfansanat'); ?>" autocomplete="off" />
                            <span class="dashicons dashicons-search"></span>
                        </div>
                        <button type="button" id="es-btn-export-options" class="button button-secondary" title="<?php esc_attr_e('دریافت خروجی JSON از تنظیمات فعلی', 'erfansanat'); ?>">
                            <span class="dashicons dashicons-download" style="vertical-align: middle;"></span>
                            <?php esc_html_e('برون‌ریزی', 'erfansanat'); ?>
                        </button>
                        <button type="button" id="es-btn-import-options" class="button button-secondary" title="<?php esc_attr_e('بارگذاری تنظیمات از فایل JSON', 'erfansanat'); ?>">
                            <span class="dashicons dashicons-upload" style="vertical-align: middle;"></span>
                            <?php esc_html_e('درون‌ریزی', 'erfansanat'); ?>
                        </button>
                        <input type="file" id="es-import-file-input" accept=".json,application/json" style="display:none;" />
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
                        <ul class="es-options-tabs" role="tablist" aria-label="<?php esc_attr_e('بخش‌های تنظیمات قالب', 'erfansanat'); ?>">
                            <?php foreach ($schema as $tabKey => $tab):
                                $isActive = ($tabKey === $activeTab);
                                $icon     = $tab['icon'] ?? 'dashicons-admin-generic';
                            ?>
                                <li role="presentation">
                                    <a
                                        href="#es-tab-<?php echo esc_attr($tabKey); ?>"
                                        id="es-tab-link-<?php echo esc_attr($tabKey); ?>"
                                        role="tab"
                                        aria-selected="<?php echo $isActive ? 'true' : 'false'; ?>"
                                        aria-controls="es-tab-<?php echo esc_attr($tabKey); ?>"
                                        class="es-options-tab-link <?php echo $isActive ? 'is-active' : ''; ?>"
                                        data-tab="<?php echo esc_attr($tabKey); ?>"
                                    >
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
                            $isActive   = ($tabKey === $activeTab);
                            $panels     = $tab['panels'] ?? [];
                            $panelCount = count($panels);
                        ?>
                            <div
                                class="es-tab-pane <?php echo $isActive ? 'is-active' : ''; ?>"
                                id="es-tab-<?php echo esc_attr($tabKey); ?>"
                                role="tabpanel"
                                aria-labelledby="es-tab-link-<?php echo esc_attr($tabKey); ?>"
                            >
                                <?php if ($panelCount > 1): ?>
                                    <div class="es-segmented-bar" role="tablist">
                                        <?php foreach ($panels as $pIndex => $panel):
                                            $pId          = $panel['id'] ?? ('panel-' . $pIndex);
                                            $pTitle       = $panel['title'] ?? ('بخش ' . ($pIndex + 1));
                                            $pIcon        = $panel['icon'] ?? 'dashicons-admin-generic';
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
                                    $pId         = $panel['id'] ?? ('panel-' . $pIndex);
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
                                                $fieldVal = array_key_exists($fieldKey, $storedOptions)
                                                    ? $storedOptions[$fieldKey]
                                                    : ($fieldDef['default'] ?? '');
                                                FieldRenderer::renderField($fieldKey, $fieldDef, $fieldVal, 'es_options');
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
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
                        <button type="button" id="es-btn-reset-options" class="button link-delete" style="color: #dc2626; font-weight: bold;">
                            <span class="dashicons dashicons-image-rotate" style="vertical-align: middle;"></span>
                            <?php esc_html_e('بازنشانی پیش‌فرض‌ها', 'erfansanat'); ?>
                        </button>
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
