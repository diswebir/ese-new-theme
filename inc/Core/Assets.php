<?php
/**
 * Script and style registration.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Admin\PanelSchema;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Assets
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFront']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdmin']);
        add_filter('admin_body_class', [$this, 'adminVazirClass']);
    }

    public function adminVazirClass(string $classes): string
    {
        return str_contains($classes, 'esp-admin-vazir') ? $classes : $classes . ' esp-admin-vazir';
    }

    public function enqueueFront(): void
    {
        wp_enqueue_style(
            'erfansanat-pro-style',
            get_stylesheet_uri(),
            [],
            $this->version(ERFAN_SANAT_PRO_DIR . 'style.css')
        );

        wp_enqueue_style(
            'esp-front',
            ERFAN_SANAT_PRO_URI . 'assets/css/front.css',
            ['erfansanat-pro-style'],
            $this->version(ERFAN_SANAT_PRO_DIR . 'assets/css/front.css')
        );

        wp_enqueue_style(
            'esp-wp',
            ERFAN_SANAT_PRO_URI . 'assets/css/wp.css',
            ['esp-front'],
            $this->version(ERFAN_SANAT_PRO_DIR . 'assets/css/wp.css')
        );

        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }

        wp_enqueue_script(
            'esp-ese',
            ERFAN_SANAT_PRO_URI . 'assets/js/ese.js',
            [],
            $this->version(ERFAN_SANAT_PRO_DIR . 'assets/js/ese.js'),
            true
        );

        wp_localize_script('esp-ese', 'eseWp', [
            'img' => ERFAN_SANAT_PRO_URI . 'assets/images/',
        ]);

        wp_enqueue_script(
            'esp-front',
            ERFAN_SANAT_PRO_URI . 'assets/js/front.js',
            ['esp-ese'],
            $this->version(ERFAN_SANAT_PRO_DIR . 'assets/js/front.js'),
            true
        );

        wp_localize_script('esp-front', 'espFront', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'homeUrl' => home_url('/'),
            'cartUrl' => function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/'),
            'woo'     => function_exists('WC'),
            'nonce'   => wp_create_nonce('esp_front'),
            'search'  => [
                'ajax'        => Options::bool('search.ajax', true),
                'placeholder' => Options::string('search.placeholder'),
                'empty'       => Options::string('search.empty_text', __('موردی یافت نشد', 'erfansanat-pro')),
                'min'         => max(1, Options::int('search.min_chars', 2)),
                'delay'       => max(80, min(1200, Options::int('search.delay_ms', 280))),
            ],
            'hero'    => [
                'autoplay' => Options::bool('home.hero_autoplay', true),
                'delay'    => max(2, Options::int('home.hero_delay', 5)) * 1000,
                'loop'     => Options::bool('home.hero_loop', true),
            ],
            'copied'  => __('لینک کپی شد', 'erfansanat-pro'),
            'externalBlank' => Options::bool('ux.external_blank', false),
            'announceDismiss' => Options::bool('announcement.dismiss', false),
            'logoCompress'    => Options::bool('header.logo_compress', false),
            'quickView'       => Options::bool('shop.quick_view', false),
            'chipFilters'     => Options::bool('shop.chip_filters', false) || Options::bool('projects.chip_filters', false),
            'compare'         => Options::bool('shop.compare', false),
            'quoteCatalog'    => Options::bool('shop.catalog_mode', false) && Options::bool('shop.quote_catalog', false),
            'quoteText'       => Options::string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro')),
            'quoteUrl'        => Options::string('shop.inquiry_url') !== '' ? Options::string('shop.inquiry_url') : (Options::string('header.cta_url') !== '' ? Options::string('header.cta_url') : home_url('/contact')),
            'usesCart'        => \ErfanSanatPro\WooCommerce\Commerce::usesCart(),
            'i18n'            => [
                'required'     => __('این فیلد الزامی است.', 'erfansanat-pro'),
                'phone'        => __('شماره تماس معتبر نیست.', 'erfansanat-pro'),
                'email'        => __('ایمیل معتبر نیست.', 'erfansanat-pro'),
                'compareMax'   => __('حداکثر سه محصول برای مقایسه.', 'erfansanat-pro'),
                'compareAdd'   => __('افزودن به مقایسه', 'erfansanat-pro'),
                'quickView'    => __('پیش‌نمایش', 'erfansanat-pro'),
                'formOk'       => Options::string('contact.form_success', __('پیام شما ارسال شد.', 'erfansanat-pro')),
                'addedToCart'  => __('به سبد اضافه شد.', 'erfansanat-pro'),
                'addFailed'    => __('افزودن به سبد انجام نشد.', 'erfansanat-pro'),
            ],
        ]);
    }

    public function enqueueAdmin(string $hook): void
    {
        $css = ERFAN_SANAT_PRO_DIR . 'assets/css/admin.css';
        wp_enqueue_style(
            'esp-admin',
            ERFAN_SANAT_PRO_URI . 'assets/css/admin.css',
            [],
            $this->version($css)
        );

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $isMeta  = $screen instanceof \WP_Screen && $this->isMetaScreen($hook, $screen);
        $isPanel = $this->isPanelScreen();

        if ($isPanel) {
            wp_enqueue_style(
                'esp-panel',
                ERFAN_SANAT_PRO_URI . 'assets/css/panel.css',
                ['esp-admin'],
                $this->version(ERFAN_SANAT_PRO_DIR . 'assets/css/panel.css')
            );
        }

        if (!$isMeta && !$isPanel) {
            return;
        }

        wp_enqueue_media();

        $js = ERFAN_SANAT_PRO_DIR . 'assets/js/admin.js';
        wp_enqueue_script(
            'esp-admin',
            ERFAN_SANAT_PRO_URI . 'assets/js/admin.js',
            [],
            $this->version($js),
            true
        );

        wp_localize_script('esp-admin', 'espAdmin', [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce('esp_admin'),
            'isPanel'     => $isPanel,
            'panelIndex'  => $isPanel ? PanelSchema::searchIndex() : [],
            'panelBase'   => admin_url('admin.php?page='),
            'i18n'        => [
                'selectImage'  => __('انتخاب تصویر', 'erfansanat-pro'),
                'useImage'     => __('استفاده از تصویر', 'erfansanat-pro'),
                'selectFile'   => __('انتخاب فایل', 'erfansanat-pro'),
                'useFile'      => __('استفاده از فایل', 'erfansanat-pro'),
                'selectImages' => __('انتخاب تصاویر گالری', 'erfansanat-pro'),
                'remove'       => __('حذف', 'erfansanat-pro'),
                'dropImage'    => __('برای آپلود کلیک کنید', 'erfansanat-pro'),
                'fromLibrary'  => __('یا از کتابخانه رسانه انتخاب کنید', 'erfansanat-pro'),
                'copied'       => __('کپی شد', 'erfansanat-pro'),
                'images'       => __('تصویر', 'erfansanat-pro'),
                'dropJson'     => __('یا فایل را بکشید و رها کنید', 'erfansanat-pro'),
                'addItem'      => __('افزودن مورد', 'erfansanat-pro'),
                'noResults'    => __('موردی یافت نشد', 'erfansanat-pro'),
                'searching'    => __('در حال جستجو…', 'erfansanat-pro'),
                'item'         => __('مورد', 'erfansanat-pro'),
                'unsaved'      => __('تغییرات ذخیره نشده', 'erfansanat-pro'),
                'savedAll'     => __('همه تغییرات ذخیره شده‌اند', 'erfansanat-pro'),
                'savedToast'   => __('تنظیمات با موفقیت ذخیره شد', 'erfansanat-pro'),
                'resetToast'   => __('این بخش به پیش‌فرض برگشت', 'erfansanat-pro'),
                'otherPages'   => __('در بخش‌های دیگر', 'erfansanat-pro'),
                'leave'        => __('تغییرات ذخیره نشده‌اند. این صفحه را ترک می‌کنید؟', 'erfansanat-pro'),
                'codeConfirm'  => __('اسکریپت Head/Footer روی کل سایت اجرا می‌شود. ذخیره شود؟', 'erfansanat-pro'),
                'saving'       => __('در حال ذخیره…', 'erfansanat-pro'),
                'saveFailed'   => __('ذخیره نشد. دوباره تلاش کنید.', 'erfansanat-pro'),
            ],
        ]);
    }

    private function isMetaScreen(string $hook, \WP_Screen $screen): bool
    {
        if (!in_array($hook, ['post.php', 'post-new.php', 'edit-tags.php', 'term.php'], true)) {
            return false;
        }

        $postTypes  = ['projects', 'product', 'post', 'page'];
        $taxonomies = ['city', 'project_type', 'product_cat', 'product_tag', 'category', 'post_tag'];

        return in_array($screen->post_type ?? '', $postTypes, true)
            || in_array($screen->taxonomy ?? '', $taxonomies, true);
    }

    private function isPanelScreen(): bool
    {
        $page = isset($_GET['page']) ? sanitize_key((string) wp_unslash($_GET['page'])) : '';

        return $page !== '' && str_starts_with($page, 'esp-panel');
    }

    private function version(string $path): string
    {
        if (is_readable($path)) {
            $mtime = filemtime($path);
            if ($mtime) {
                return (string) $mtime;
            }
        }

        return ERFAN_SANAT_PRO_VERSION;
    }
}
