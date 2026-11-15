<?php
/**
 * Dedicated Admin Theme Options Dashboard.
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
    public const NONCE_ACTION = 'erfansanat_save_options';

    /**
     * Menu page slug.
     */
    public const MENU_SLUG = 'erfansanat-dashboard';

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
        add_action('wp_ajax_erfansanat_save_options', [$this, 'handleAjaxSave']);
    }

    /**
     * Register main sidebar menu in WP Admin.
     */
    public function registerAdminMenu(): void {
        add_menu_page(
            __('داشبورد عرفان صنعت', 'erfansanat'),
            __('عرفان صنعت', 'erfansanat'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderDashboardView'],
            'dashicons-lightbulb',
            59
        );
    }

    /**
     * Enqueue media uploader and admin scripts only on theme dashboard page.
     *
     * @param string $hook
     */
    public function enqueueAdminAssets(string $hook): void {
        if (!str_contains($hook, self::MENU_SLUG)) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }

    /**
     * Handle AJAX options saving securely.
     */
    public function handleAjaxSave(): void {
        // Verify capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما دسترسی لازم برای این عملیات را ندارید.', 'erfansanat')], 403);
        }

        // Verify nonce
        check_ajax_referer(self::NONCE_ACTION, 'nonce');

        // Get posted data
        $rawOptions = isset($_POST['options']) ? (array) $_POST['options'] : [];
        $sanitizedOptions = $this->sanitizeOptionsRecursively($rawOptions);

        // Fetch existing options and merge
        $existing = get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $merged = array_merge($existing, $sanitizedOptions);
        $updated = update_option(self::OPTION_NAME, $merged);

        wp_send_json_success([
            'message' => __('تنظیمات با موفقیت ذخیره شدند.', 'erfansanat'),
            'updated' => $updated,
        ]);
    }

    /**
     * Recursively sanitize input array.
     *
     * @param array $input
     * @return array
     */
    protected function sanitizeOptionsRecursively(array $input): array {
        $output = [];
        foreach ($input as $key => $value) {
            $cleanKey = sanitize_key($key);
            if (is_array($value)) {
                $output[$cleanKey] = $this->sanitizeOptionsRecursively($value);
            } elseif (is_string($value)) {
                // If it looks like code or HTML, preserve safe HTML
                $output[$cleanKey] = wp_kses_post(wp_unslash($value));
            } else {
                $output[$cleanKey] = $value;
            }
        }
        return $output;
    }

    /**
     * Render the admin dashboard view.
     */
    public function renderDashboardView(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('شما اجازه دسترسی به این صفحه را ندارید.', 'erfansanat'));
        }

        $options = get_option(self::OPTION_NAME, []);
        if (!is_array($options)) {
            $options = [];
        }

        $viewPath = dirname(__DIR__) . '/Admin/views/options-page.php';
        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo '<div class="wrap"><h1>خطا</h1><p>فایل ویوی داشبورد یافت نشد.</p></div>';
        }
    }
}
