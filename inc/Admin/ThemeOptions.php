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
    public const OPTION_NAME = 'erfansanat_theme_options';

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
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('wp_ajax_es_save_theme_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_erfansanat_save_options', [$this, 'handleAjaxSave']);
        add_action('wp_head', [$this, 'outputHeadScriptsAndCss'], 99);
        add_action('wp_footer', [$this, 'outputFooterScripts'], 99);
    }

    /**
     * Output custom CSS and header scripts in wp_head.
     */
    public function outputHeadScriptsAndCss(): void {
        $customCss = function_exists('es_opt') ? es_opt('custom_css', '') : '';
        if (!empty($customCss)) {
            echo "\n<style id=\"ese-custom-css\">\n" . wp_strip_all_tags($customCss) . "\n</style>\n";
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

        // Alias for backwards compatibility
        add_submenu_page(
            self::MENU_SLUG,
            __('تنظیمات قدیمی', 'erfansanat'),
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
        if (!str_contains($hook, self::MENU_SLUG) && !str_contains($hook, 'erfansanat-dashboard')) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        // Enqueue Vazirmatn Admin CSS
        $cssFile = ERFAN_SANAT_DIR . '/assets/css/admin-options.css';
        $cssVer  = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_style(
            'es-admin-options',
            ERFAN_SANAT_ASSETS . '/css/admin-options.css',
            [],
            $cssVer
        );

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

        $rawOptions = isset($_POST['es_options']) ? (array) $_POST['es_options'] : (isset($_POST['options']) ? (array) $_POST['options'] : []);
        $cleanOptions = $this->sanitizeOptionsRecursively($rawOptions);

        $existing = get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $merged = array_merge($existing, $cleanOptions);
        update_option(self::OPTION_NAME, $merged);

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
            $key = sanitize_key($key);

            if (is_array($val)) {
                $clean[$key] = $this->sanitizeOptionsRecursively($val);
            } elseif (in_array($key, ['custom_css', 'header_scripts', 'footer_scripts'], true)) {
                $clean[$key] = is_string($val) ? trim($val) : '';
            } elseif (str_contains($key, 'desc') || str_contains($key, 'message') || str_contains($key, 'terms') || str_contains($key, 'about')) {
                $clean[$key] = sanitize_textarea_field((string) $val);
            } elseif (str_contains($key, 'url') || str_contains($key, 'link') || str_contains($key, 'image')) {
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
                        <span class="dashicons dashicons-lightbulb" style="font-size: 28px; width: 28px; height: 28px;"></span>
                        <div>
                            <h1><?php esc_html_e('پیشخوان مدیریت و تنظیمات قالب عرفان صنعت', 'erfansanat'); ?></h1>
                            <div class="es-options-header__tagline"><?php esc_html_e('سیستم جامع کنترل و ویرایش داینامیک تمامی تیتراژها، سکشن‌ها و عناصر وب‌سایت', 'erfansanat'); ?></div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div class="es-options-header__search">
                            <span class="dashicons dashicons-search"></span>
                            <input type="search" id="es-options-search-input" placeholder="<?php esc_attr_e('جستجوی سریع بین گزینه‌ها و تیتراژها...', 'erfansanat'); ?>" autocomplete="off" />
                        </div>
                        <button type="submit" class="button es-save-btn">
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
                        ?>
                            <div class="es-tab-pane <?php echo $isActive ? 'is-active' : ''; ?>" id="es-tab-<?php echo esc_attr($tabKey); ?>">
                                <?php foreach ($panels as $panel): ?>
                                    <div class="es-panel">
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
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sticky Save Bar -->
                <div class="es-save-bar">
                    <div class="es-save-bar__status">
                        <span class="dashicons dashicons-yes" style="color: #047857;"></span>
                        <?php esc_html_e('تمامی تغییرات با دیتابیس همگام است.', 'erfansanat'); ?>
                    </div>
                    <button type="submit" class="button es-save-btn">
                        <span class="dashicons dashicons-saved" style="vertical-align: middle; margin-left: 4px;"></span>
                        <?php esc_html_e('ذخیره تغییرات', 'erfansanat'); ?>
                    </button>
                </div>
            </form>
        </div>
        <?php
    }
}
