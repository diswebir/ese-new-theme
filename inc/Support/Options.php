<?php
/**
 * Theme options repository (single wp_option, nested groups).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Support;

defined('ABSPATH') || exit;

final class Options
{
    public const KEY = 'esp_theme_options';

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $cache = null;

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand' => [
                'logo'         => 0,
                'logo_light'   => 0,
                'favicon'      => 0,
                'site_name_fa' => '',
                'site_name_en' => '',
                'tagline'      => '',
                'about_short'  => '',
            ],
            'company' => [
                'legal_name'             => '',
                'brand_en_full'          => '',
                'national_id'            => '',
                'economic_code'          => '',
                'registration_no'        => '',
                'vat_id'                 => '',
                'knowledge_based'        => true,
                'knowledge_based_grade'  => '',
                'iso_text'               => '',
                'founded_year'           => '',
                'ceo'                    => '',
                'factory_address'        => '',
                'warehouse_address'      => '',
                'export_enable'          => true,
                'made_in_iran'           => true,
            ],
            'contact' => [
                'phone'            => '',
                'mobile'           => '',
                'fax'              => '',
                'email'            => '',
                'sales_email'      => '',
                'address'          => '',
                'work_hours'       => '',
                'map_embed'        => '',
                'whatsapp'         => '',
                'telegram'         => '',
                'instagram'        => '',
                'linkedin'         => '',
                'aparat'           => '',
                'youtube'          => '',
                'x'                => '',
                'sales_phone'      => '',
                'support_phone'    => '',
                'support_hours'    => '',
                'factory_phone'    => '',
                'lat'              => '',
                'lng'              => '',
                'whatsapp_message' => '',
                'eitaa'            => '',
                'bale'             => '',
                'rubika'           => '',
                'map_link'         => '',
                'form_to'          => '',
                'form_success'     => '',
            ],
            'header' => [
                'show_topbar'        => true,
                'topbar_text'        => '',
                'sticky'             => true,
                'show_search'        => true,
                'show_cart'          => true,
                'show_phone'         => true,
                'cta_text'           => 'استعلام قیمت',
                'cta_url'            => '',
                'mega_menu'          => true,
                'wp_nav'             => false,
                'language_switcher'  => false,
                'show_account'       => true,
                'transparent_home'   => true,
                'show_mobile_cta'    => true,
                'show_email'         => false,
                'show_hours'         => true,
                'topbar_link'        => '',
                'topbar_link_text'   => '',
                'mega_featured'      => true,
                'cta_newtab'         => false,
                'logo_compress'      => false,
            ],
            'announcement' => [
                'enable'  => false,
                'text'    => '',
                'url'     => '',
                'button'  => 'مشاهده',
                'dismiss' => false,
            ],
            'footer' => [
                'col1_title'              => '',
                'col1_text'               => '',
                'col2_title'              => 'دسترسی سریع',
                'col3_title'              => 'محصولات',
                'show_newsletter'         => false,
                'newsletter_title'        => 'عضویت در خبرنامه',
                'newsletter_placeholder'  => 'ایمیل شما',
                'show_social'             => true,
                'enamad'                  => 0,
                'samandehi'               => 0,
                'copyright'               => '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.',
                'col4_title'              => 'اعتماد',
                'enamad_url'              => '',
                'samandehi_url'           => '',
                'show_vat'                => false,
                'newsletter_success'      => 'ایمیل شما در خبرنامه ثبت شد.',
                'newsletter_privacy'      => '',
                'show_knowledge_badge'    => true,
            ],
            'ux' => [
                'preloader'            => false,
                'back_to_top'          => true,
                'whatsapp_float'       => false,
                'bottom_nav'           => false,
                'preloader_text'       => 'در حال بارگذاری',
                'whatsapp_position'    => 'left',
                'whatsapp_label'       => 'واتساپ',
                'scroll_top_position'  => 'left',
                'external_blank'       => false,
                'reduced_motion'       => false,
                'redirect_404'         => false,
                'float_hours'          => false,
            ],
            'home' => [
                'hero_enable'     => true,
                'hero'            => [],
                'about_enable'    => true,
                'about_title'     => '',
                'about_text'      => '',
                'about_image'     => 0,
                'products_enable' => true,
                'products_title'  => 'محصولات منتخب',
                'products_count'  => 8,
                'projects_enable' => true,
                'projects_title'  => 'پروژه‌های اجراشده',
                'projects_count'  => 6,
                'stats_enable'    => true,
                'stats'           => [],
                'cta_enable'      => true,
                'cta_title'       => '',
                'cta_text'        => '',
                'cta_btn'         => 'تماس با ما',
                'cta_url'         => '',
                'blog_enable'          => true,
                'blog_title'           => 'آخرین مقالات',
                'blog_count'           => 3,
                'brands_enable'        => true,
                'brands'               => '',
                'hero_autoplay'        => true,
                'hero_delay'           => 5,
                'hero_loop'            => true,
                'video_enable'         => false,
                'video_url'            => '',
                'video_poster'         => 0,
                'testimonials_enable'  => false,
                'testimonials'         => [],
                'certificates_enable'  => false,
                'certificates'         => '',
                'categories_enable'    => true,
                'categories_title'     => 'دسته‌بندی محصولات',
                'categories_count'     => 8,
                'map_enable'           => true,
                'services_enable'      => true,
                'services_title'       => 'خدمات مهندسی',
                'contact_enable'       => true,
                'contact_title'        => 'تماس با ما',
            ],
            'shop' => [
                'catalog_mode'          => false,
                'commerce_mode'         => 'inquiry',
                'card_style'            => 'light',
                'products_per_page'     => 12,
                'related_count'         => 4,
                'show_sku'              => true,
                'show_ids'              => true,
                'show_catalog_btn'      => true,
                'show_related_projects' => true,
                'show_features'         => true,
                'show_usage'            => true,
                'show_faq'              => true,
                'qty_min'               => 1,
                'qty_max'               => 999,
                'qty_step'              => 1,
                'swatches_enable'       => true,
                'sale_badge'            => true,
                'gallery_zoom'          => true,
                'gallery_lightbox'      => true,
                'gallery_slider'        => true,
                'columns'               => 4,
                'sidebar'               => false,
                'show_subtitle'         => true,
                'show_english_title'    => true,
                'show_specs'            => true,
                'show_share'            => true,
                'sticky_cart'           => false,
                'inquiry_enable'        => false,
                'inquiry_text'          => 'استعلام قیمت',
                'related_title'         => 'محصولات مرتبط',
                'sale_badge_text'         => 'فروش ویژه',
                'thumbs_position'         => 'bottom',
                'empty_text'              => 'محصولی در این دسته پیدا نشد.',
                'sort_default'            => 'menu_order',
                'show_result_count'       => true,
                'show_toolbar'            => true,
                'hide_out_of_stock'       => false,
                'card_show_sku'           => false,
                'card_show_english'       => true,
                'sold_out_text'           => 'ناموجود',
                'price_suffix'            => '',
                'inquiry_url'             => '',
                'warranty_text'           => '',
                'shipping_note'           => '',
                'related_projects_count'  => 4,
                'show_stock'              => false,
                'qty_buttons'             => true,
                'tabs_default'            => 'description',
                'new_days'                => 0,
                'tax_note'                => '',
                'quick_view'              => false,
                'chip_filters'            => false,
                'compare'                 => false,
                'quote_catalog'           => false,
            ],
            'projects' => [
                'per_page'              => 9,
                'archive_layout'        => 'grid',
                'show_filters'          => true,
                'filter_type'           => true,
                'filter_city'           => true,
                'show_related_products' => true,
                'columns'               => 3,
                'show_finish_time'      => true,
                'show_gallery'          => true,
                'show_share'            => true,
                'show_views'            => false,
                'related_title'         => 'محصولات این پروژه',
                'hero_title'            => 'پروژه‌های اجراشده',
                'empty_text'            => 'پروژه‌ای با این فیلتر پیدا نشد.',
                'show_city'             => true,
                'show_type'             => true,
                'related_count'         => 4,
                'card_show_year'        => false,
                'excerpt_length'        => 22,
                'filter_search'         => true,
                'chip_filters'          => false,
                'map'                   => false,
                'card_style'            => 'light',
            ],
            'blog' => [
                'per_page'        => 9,
                'layout'          => 'grid',
                'sidebar'         => true,
                'related'         => true,
                'related_count'   => 3,
                'show_date'       => true,
                'show_author'     => false,
                'show_views'      => false,
                'excerpt_length'  => 28,
                'columns'         => 3,
                'show_category'   => true,
                'show_excerpt'    => true,
                'show_comments'   => false,
                'empty_text'      => 'مقاله‌ای منتشر نشده است.',
                'reading_time'    => false,
                'show_tags'       => false,
                'share'           => false,
                'live_archive'    => false,
            ],
            'search' => [
                'placeholder'  => 'جستجوی محصول، پروژه یا مقاله…',
                'in_products'  => true,
                'in_projects'  => true,
                'in_posts'     => true,
                'ajax'         => true,
                'min_chars'    => 2,
                'max_results'  => 8,
                'empty_text'   => 'موردی یافت نشد',
                'in_pages'     => false,
                'delay_ms'     => 280,
            ],
            'pages' => [
                '404_title'           => 'صفحه پیدا نشد',
                '404_text'            => 'ممکن است آدرس تغییر کرده باشد یا صفحه حذف شده باشد.',
                '404_btn'             => 'بازگشت به خانه',
                'contact_title'       => 'تماس با ما',
                'about_title'         => 'درباره عرفان صنعت',
                'about_intro'         => '',
                'services_title'      => 'خدمات مهندسی و اجرایی',
                'services_intro'      => '',
                'faq_title'           => 'سؤالات متداول',
                'faq_intro'           => '',
                'faq_cta'             => 'هنوز پاسخ نگرفتید؟ با ما تماس بگیرید',
                'licenses_title'      => 'مجوزها و افتخارات',
                'recruitment_title'   => 'همکاری با ما',
                'recruitment_email'   => '',
                'contact_show_form'   => true,
                'contact_show_map'    => true,
                '404_image'           => 0,
                '404_show_search'     => true,
                'account_title'       => 'حساب کاربری',
                'account_intro'       => '',
                'cart_note'           => '',
                'checkout_note'       => '',
                'refund_title'        => 'بازگشت کالا',
                'refund_intro'        => '',
                'landing_title'       => '',
                'landing_cta'         => 'درخواست مشاوره',
            ],
            'legal' => [
                'cookie_enable' => false,
                'cookie_text'   => 'این سایت برای بهبود تجربه کاربری از کوکی استفاده می‌کند.',
                'cookie_btn'    => 'متوجه شدم',
                'privacy_url'   => '',
                'terms_url'     => '',
                'cookie_url'    => '',
                'refund_url'    => '',
            ],
            'maintenance' => [
                'enable' => false,
                'title'  => 'سایت به‌زودی برمی‌گردد',
                'text'   => 'در حال به‌روزرسانی هستیم. لطفاً کمی بعد سر بزنید.',
                'button' => 'تماس با ما',
            ],
            'hreflang' => [
                'enable'           => true,
                'x_default'        => 'fa',
                'self_reference'   => true,
                'output_x_default' => true,
                'show_switcher'    => true,
            ],
            'views' => [
                'enable'           => true,
                'count_admins'     => false,
                'count_terms'      => true,
                'cookie_hours'     => 6,
                'show_on_front'    => false,
            ],
            'seo' => [
                'og_image'       => 0,
                'jsonld'         => true,
                'title_suffix'   => '',
                'twitter_site'   => '',
                'og_title'       => '',
                'noindex_search' => true,
                'breadcrumbs'    => true,
                'geo_region'     => 'IR-ES',
                'geo_placename'  => 'اصفهان',
                'schema_type'    => 'organization',
            ],
            'appearance' => [
                'primary'        => '#00b140',
                'primary_dark'   => '#007d2d',
                'ink'            => '#1e293b',
                'muted'          => '#64748b',
                'bg'             => '#f6f8f7',
                'font'           => 'vazirmatn',
                'container'      => 1300,
                'radius'         => 16,
                'logo_height'    => 48,
                'font_size'      => 16,
                'heading_weight' => 800,
                'button_radius'  => 16,
                'card_radius'    => 24,
                'selection'      => '#00b140',
            ],
            'optimizer' => [
                'emoji'            => true,
                'embeds'           => true,
                'generator'        => true,
                'xmlrpc_pingback'  => true,
                'jquery_migrate'   => true,
                'dashicons_guests' => true,
                'block_styles'     => true,
                'rsd'              => true,
                'rest_head'        => true,
                'shortlink'        => true,
                'heartbeat'        => true,
                'comments_css'     => true,
                'lazy_iframes'     => true,
                'jquery_front'     => false,
            ],
            'account' => [
                'enable_register'  => true,
                'show_inquiries'   => true,
                'dashboard_stats'  => true,
                'inquiries_intro'  => 'درخواست‌های استعلام ثبت‌شده با حساب شما.',
                'login_title'      => 'ورود به حساب',
                'register_title'   => 'ثبت‌نام',
                'register_note'    => '',
            ],
            'login' => [
                'logo' => 0,
                'bg'   => 0,
            ],
            'mail' => [
                'from_name'  => '',
                'from_email' => '',
            ],
            'security' => [
                'generic_login'       => false,
                'block_author_enum'   => false,
                'disable_rest_users'  => false,
            ],
            'scripts' => [
                'gtm_id'      => '',
                'head'        => '',
                'body'        => '',
                'footer'      => '',
                'ga4_id'      => '',
                'meta_pixel'  => '',
                'clarity_id'  => '',
                'custom_css'  => '',
                'hotjar_id'   => '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $saved = get_option(self::KEY, []);
        if (!is_array($saved)) {
            $saved = [];
        }

        self::$cache = self::merge(self::defaults(), $saved);

        return self::$cache;
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        $cur = self::all();
        foreach (explode('.', $path) as $part) {
            if (!is_array($cur) || !array_key_exists($part, $cur)) {
                return $default;
            }
            $cur = $cur[$part];
        }

        return $cur;
    }

    public static function bool(string $path, bool $default = false): bool
    {
        $value = self::get($path, $default);
        if (is_bool($value)) {
            return $value;
        }

        return in_array((string) $value, ['true', '1', 'yes', 'on'], true);
    }

    public static function int(string $path, int $default = 0): int
    {
        return (int) self::get($path, $default);
    }

    public static function string(string $path, string $default = ''): string
    {
        $value = self::get($path, $default);

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @param array<string, mixed> $all
     */
    public static function save(array $all): void
    {
        update_option(self::KEY, $all, false);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    public static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !self::isList($value)) {
                $base[$key] = self::merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    /**
     * @param array<mixed> $array
     */
    private static function isList(array $array): bool
    {
        if ($array === []) {
            return true;
        }

        return array_is_list($array);
    }
}
