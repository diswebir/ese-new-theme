<?php
/**
 * Main Theme Core Class.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class Theme {

    /**
     * Theme singleton instance.
     *
     * @var Theme|null
     */
    protected static ?Theme $instance = null;

    /**
     * Get theme instance.
     */
    public static function instance(): Theme {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize theme.
     */
    public static function init(): void {
        self::instance()->boot();
    }

    /**
     * Boot theme services.
     */
    public function boot(): void {
        $this->defineConstants();
        $this->initHooks();
        DeBloat::init();
        AssetManager::init();
        \ErfanSanat\Theme\Admin\SectionManager::init();

        // Boot custom post types & taxonomies
        \ErfanSanat\Theme\PostTypes\Projects::init();
        \ErfanSanat\Theme\Taxonomies\ProjectTaxonomies::init();

        // Boot AJAX Search, Filters & Cart Handler
        \ErfanSanat\Theme\Ajax\SearchHandler::init();
        \ErfanSanat\Theme\Ajax\FilterHandler::init();
        \ErfanSanat\Theme\Ajax\CartHandler::init();

        // Boot Forms Engine
        \ErfanSanat\Theme\Forms\FormHandler::init();

        // Boot SEO & Schemas
        \ErfanSanat\Theme\SEO\SchemaManager::init();
        \ErfanSanat\Theme\SEO\MetaManager::init();

        // Boot Theme Options frontend CSS tokens, custom CSS, and scripts unconditionally
        \ErfanSanat\Theme\Admin\ThemeOptions::registerFrontendHooks();

        // Boot admin modules if in WP Admin
        if (is_admin()) {
            \ErfanSanat\Theme\Admin\ThemeOptions::init();
            \ErfanSanat\Theme\Admin\SubmissionsManager::init();
            \ErfanSanat\Theme\Admin\ProductMetaboxes::init();
            \ErfanSanat\Theme\Admin\ProjectMetaboxes::init();
            \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::init();
        }
    }

    /**
     * Define core theme constants.
     */
    protected function defineConstants(): void {
        if (!defined('ERFAN_SANAT_VERSION')) {
            define('ERFAN_SANAT_VERSION', '2.5.0');
        }
        if (!defined('ERFAN_SANAT_DIR')) {
            define('ERFAN_SANAT_DIR', get_template_directory());
        }
        if (!defined('ERFAN_SANAT_URI')) {
            define('ERFAN_SANAT_URI', get_template_directory_uri());
        }
        if (!defined('ERFAN_SANAT_ASSETS')) {
            define('ERFAN_SANAT_ASSETS', ERFAN_SANAT_URI . '/assets');
        }
    }

    /**
     * Register core WordPress hooks.
     */
    protected function initHooks(): void {
        add_action('after_setup_theme', [$this, 'setupTheme']);
        add_action('after_switch_theme', [$this, 'handleThemeSwitch']);
        add_action('init', [$this, 'runDeferredMigrations'], 5);
        add_filter('navigation_markup_template', [$this, 'filterPaginationMarkup'], 10, 2);

        // WooCommerce account localization & Persian fallback filters (only under Persian locales)
        $isPersianLocale = str_starts_with(function_exists('determine_locale') ? determine_locale() : get_locale(), 'fa');
        if ($isPersianLocale) {
            add_filter('woocommerce_account_orders_columns', [$this, 'filterAccountOrdersColumns'], 20);
            add_filter('woocommerce_my_account_my_orders_actions', [$this, 'filterAccountOrdersActions'], 20, 2);
            add_filter('gettext', [$this, 'translateWooCommerceStrings'], 20, 3);
            add_filter('gettext_with_context', [$this, 'translateWooCommerceContextStrings'], 20, 4);
            add_filter('woocommerce_product_single_add_to_cart_text', [$this, 'filterSingleAddToCartText']);
            add_filter('woocommerce_reset_variations_link', [$this, 'filterResetVariationsLink']);
        }

        // Single Product Page: remove default WooCommerce summary hooks that our
        // custom template (template-parts/product/summary.php) renders manually.
        add_action('wp', [$this, 'unhookSingleProductSummary']);

        // Save custom product review meta (organization/city & rating)
        add_action('comment_post', [$this, 'saveCommentCustomMeta']);
    }

    /**
     * Run idempotent theme options migrations on init.
     */
    public function runDeferredMigrations(): void {
        if (function_exists('es_maybe_migrate_options')) {
            es_maybe_migrate_options();
        }
    }

    /**
     * Flush rewrite rules cleanly on theme switch and ensure migrations run.
     */
    public function handleThemeSwitch(): void {
        if (function_exists('es_maybe_migrate_options')) {
            es_maybe_migrate_options();
        }
        flush_rewrite_rules(false);
    }

    /**
     * Filter single product Add to Cart button label.
     *
     * @return string
     */
    public function filterSingleAddToCartText(): string {
        return function_exists('es_opt')
            ? (es_opt('spd_btn', '') ?: es_opt('btn_buy_text', 'افزودن به سبد خرید و پیش‌فاکتور'))
            : 'افزودن به سبد خرید و پیش‌فاکتور';
    }

    /**
     * Filter reset variations link text to Persian.
     *
     * @param string $link
     * @return string
     */
    public function filterResetVariationsLink(string $link): string {
        return str_replace(['>Clear<', '>پاک کردن<'], '>پاک کردن گزینه‌ها<', $link);
    }

    /**
     * Save custom product review meta fields.
     *
     * @param int $commentId
     */
    public function saveCommentCustomMeta(int $commentId): void {
        $comment = get_comment($commentId);
        if (!$comment || get_post_type((int) $comment->comment_post_ID) !== 'product') {
            return;
        }
        if (isset($_POST['comment_org']) && is_string($_POST['comment_org'])) {
            $org = sanitize_text_field(wp_unslash($_POST['comment_org']));
            if (!empty($org)) {
                update_comment_meta($commentId, 'comment_org', $org);
            }
        }
        if (isset($_POST['rating']) && is_numeric($_POST['rating'])) {
            $rating = (int) $_POST['rating'];
            if ($rating >= 1 && $rating <= 5) {
                update_comment_meta($commentId, 'rating', $rating);
            }
        }
    }

    /**
     * Remove duplicate WooCommerce single-product default hooks.
     * Must run on 'wp' so is_product() is available.
     * We keep hook entry points intact so third-party plugins (analytics, schema, marketing)
     * continue to function, while eliminating duplicate core visual outputs.
     */
    public function unhookSingleProductSummary(): void {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        // 1. Before Single Product Summary: remove default sale flash and core gallery
        // (Template uses bespoke template-parts/product/gallery.php)
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);

        // 2. Single Product Summary: remove duplicate title, rating, price, excerpt, add-to-cart, meta & sharing
        // (Rendered custom in hero banner & template-parts/product/summary.php)
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50);

        // 3. After Single Product Summary: remove default WC tabs, upsells & related products
        // (Rendered in custom Section 3 tabs, Section 4 projects, Section 5 FAQ, and Section 6 related)
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
    }

    /**
     * Translate WooCommerce account orders columns to Persian.
     *
     * @param array $columns Default columns.
     * @return array
     */
    public function filterAccountOrdersColumns(array $columns = []): array {
        return [
            'order-number'  => 'شماره سفارش',
            'order-date'    => 'تاریخ ثبت',
            'order-status'  => 'وضعیت',
            'order-total'   => 'مبلغ کل',
            'order-actions' => 'عملیات',
        ];
    }

    /**
     * Translate WooCommerce account orders actions to Persian.
     *
     * @param array      $actions Default actions.
     * @param mixed|null $order   Order object.
     * @return array
     */
    public function filterAccountOrdersActions(array $actions, $order = null): array {
        $labels = [
            'view'   => 'مشاهده فاکتور',
            'pay'    => 'پرداخت سفارش',
            'cancel' => 'لغو سفارش',
        ];
        foreach ($actions as $key => &$action) {
            if (isset($labels[$key])) {
                $action['name'] = $labels[$key];
            }
        }
        return $actions;
    }

    /**
     * Fallback translation map for WooCommerce core strings when woocommerce-fa_IR.mo is missing.
     *
     * @param string $translation Translated text.
     * @param string $text        Original text.
     * @param string $domain      Text domain.
     * @return string
     */
    public function translateWooCommerceStrings(string $translation, string $text, string $domain): string {
        if ('woocommerce' !== $domain) {
            return $translation;
        }

        static $wcTranslations = [
            'Order' => 'شماره سفارش',
            'Date' => 'تاریخ ثبت',
            'Status' => 'وضعیت',
            'Total' => 'مبلغ کل',
            'Actions' => 'عملیات',
            'View' => 'مشاهده فاکتور',
            'Pay' => 'پرداخت سفارش',
            'Cancel' => 'لغو سفارش',
            'Previous' => 'صفحه قبلی',
            'Next' => 'صفحه بعدی',
            'Order details' => 'جزئیات فاکتور و اقلام سفارش',
            'Product' => 'محصول / تجهیزات نوری',
            'Subtotal:' => 'جمع جزء:',
            'Shipping:' => 'روش ارسال باربری:',
            'Payment method:' => 'نحوه تسویه حساب:',
            'Username or email address' => 'نام کاربری یا نشانی ایمیل',
            'Password' => 'کلمه عبور',
            'Lost your password?' => 'رمز عبور خود را فراموش کرده‌اید؟',
            'Remember me' => 'مرا به خاطر بسپار',
            'Log in' => 'ورود به حساب کاربری',
            'Register' => 'ثبت‌نام در سامانه',
            'Username' => 'نام کاربری',
            'Email address' => 'نشانی ایمیل',
            'Save address' => 'ذخیره آدرس',
            'Save changes' => 'ذخیره تغییرات حساب',
            'Billing address' => 'نشانی صورت‌حساب',
            'Shipping address' => 'نشانی تحویل کالا / کارگاه',
            'Edit' => 'ویرایش',
            'Add' => 'افزودن',
            'Downloads' => 'اسناد و کاتالوگ‌ها',
            'Addresses' => 'نشانی‌ها',
            'Account details' => 'مشخصات حساب',
            'Logout' => 'خروج از حساب',
            'Dashboard' => 'پیشخوان کاربری',
            'Orders' => 'سفارش‌های من',
            'Note:' => 'یادداشت:',
            'Order again' => 'سفارش مجدد',
            'Reset password' => 'بازنشانی کلمه عبور',
            'Add to cart' => 'افزودن به سبد خرید و پیش‌فاکتور',
            'Clear' => 'پاک کردن گزینه‌ها',
            'Choose an option' => 'انتخاب گزینه...',
            'A password reset email has been sent.' => 'لینک بازنشانی کلمه عبور به ایمیل شما ارسال گردید.',
            'A link to set a new password will be sent to your email address.' => 'لینک تنظیم کلمه عبور جدید به آدرس ایمیل شما ارسال خواهد شد.',
        ];

        return $wcTranslations[$text] ?? $translation;
    }

    /**
     * Fallback translation map for WooCommerce context-based strings.
     *
     * @param string $translation Translated text.
     * @param string $text        Original text.
     * @param string $context     Context string.
     * @param string $domain      Text domain.
     * @return string
     */
    public function translateWooCommerceContextStrings(string $translation, string $text, string $context, string $domain): string {
        if ('woocommerce' === $domain) {
            if ('hash before order number' === $context && '#' === $text) {
                return ''; // Prevent duplicate ## when template already prepends #
            }
        }
        return $translation;
    }

    /**
     * Filter the pagination markup template to ensure screen reader text is visually hidden with sr-only.
     *
     * @param string $template Default navigation markup.
     * @param string $class    Navigation class.
     * @return string
     */
    public function filterPaginationMarkup(string $template, string $class = ''): string {
        return '<nav class="navigation %1$s" aria-label="%4$s">' .
               '<h2 class="screen-reader-text sr-only">%2$s</h2>' .
               '<div class="nav-links">%3$s</div>' .
               '</nav>';
    }

    /**
     * Configure theme supports and navigation.
     */
    public function setupTheme(): void {
        // Load text domain for translations
        load_theme_textdomain('erfansanat', ERFAN_SANAT_DIR . '/languages');

        // Let WordPress manage document title tag
        add_theme_support('title-tag');

        // Enable feature images / post thumbnails
        add_theme_support('post-thumbnails');

        // Enable HTML5 markup support
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        ]);

        // Enable full WooCommerce support
        add_theme_support('woocommerce');
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');

        // Enable RSS feeds
        add_theme_support('automatic-feed-links');

        // Register core navigation menu locations
        register_nav_menus([
            'main-mega-menu'       => esc_html__('مگامنوی اصلی دسکتاپ', 'erfansanat'),
            'mobile-menu'          => esc_html__('فهرست موبایل چندسطحی', 'erfansanat'),
            'footer-products-menu' => esc_html__('منوی تولیدات شرکت (فوتر)', 'erfansanat'),
            'landing-menu'         => esc_html__('منوی اسکرول لندینگ‌ها', 'erfansanat'),
            'tolidat-sherkat'      => esc_html__('منوی تولیدات شرکت (کلید سنتی)', 'erfansanat'),
            'landing'              => esc_html__('منوی اسکرول لندینگ‌ها (کلید سنتی)', 'erfansanat'),
        ]);
    }
}
