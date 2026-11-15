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
            'contact' => [
                'phone'       => '',
                'mobile'      => '',
                'fax'         => '',
                'email'       => '',
                'sales_email' => '',
                'address'     => '',
                'work_hours'  => '',
                'map_embed'   => '',
                'whatsapp'    => '',
                'telegram'    => '',
                'instagram'   => '',
                'linkedin'    => '',
                'aparat'      => '',
                'youtube'     => '',
                'x'           => '',
            ],
            'header' => [
                'show_topbar'        => true,
                'topbar_text'        => '',
                'sticky'             => true,
                'show_search'        => true,
                'show_cart'          => true,
                'show_phone'         => true,
                'cta_text'           => 'درخواست مشاوره',
                'cta_url'            => '',
                'mega_menu'          => true,
                'language_switcher'  => true,
                'show_account'       => false,
                'transparent_home'   => true,
                'show_mobile_cta'    => true,
            ],
            'footer' => [
                'col1_title'              => '',
                'col1_text'               => '',
                'col2_title'              => 'دسترسی سریع',
                'col3_title'              => 'محصولات',
                'show_newsletter'         => true,
                'newsletter_title'        => 'عضویت در خبرنامه',
                'newsletter_placeholder'  => 'ایمیل شما',
                'show_social'             => true,
                'enamad'                  => 0,
                'samandehi'               => 0,
                'copyright'               => '© {year} عرفان صنعت اصفهان. همه حقوق محفوظ است.',
            ],
            'ux' => [
                'preloader'      => false,
                'back_to_top'    => true,
                'whatsapp_float' => true,
                'bottom_nav'     => true,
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
            ],
            'shop' => [
                'catalog_mode'          => false,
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
                'sticky_cart'           => true,
                'inquiry_enable'        => false,
                'inquiry_text'          => 'استعلام قیمت',
                'related_title'         => 'محصولات مرتبط',
                'sale_badge_text'       => 'فروش ویژه',
                'thumbs_position'       => 'bottom',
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
            ],
            'blog' => [
                'per_page'      => 9,
                'layout'        => 'grid',
                'sidebar'       => true,
                'related'       => true,
                'related_count' => 3,
                'show_date'     => true,
                'show_author'   => false,
                'show_views'    => false,
            ],
            'search' => [
                'placeholder'  => 'جستجوی محصول، پروژه یا مقاله…',
                'in_products'  => true,
                'in_projects'  => true,
                'in_posts'     => true,
                'ajax'         => true,
            ],
            'pages' => [
                '404_title'      => 'صفحه پیدا نشد',
                '404_text'       => 'ممکن است آدرس تغییر کرده باشد یا صفحه حذف شده باشد.',
                '404_btn'        => 'بازگشت به خانه',
                'contact_title'  => 'تماس با ما',
            ],
            'legal' => [
                'cookie_enable' => false,
                'cookie_text'   => 'این سایت برای بهبود تجربه کاربری از کوکی استفاده می‌کند.',
                'cookie_btn'    => 'متوجه شدم',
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
                'og_image' => 0,
                'jsonld'   => true,
            ],
            'appearance' => [
                'primary'      => '#00b140',
                'primary_dark' => '#007d2d',
                'ink'          => '#1e293b',
                'muted'        => '#64748b',
                'bg'           => '#f6f8f7',
                'font'         => 'vazirmatn',
                'container'    => 1300,
                'radius'       => 16,
                'logo_height'  => 48,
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
            ],
            'scripts' => [
                'gtm_id' => '',
                'head'   => '',
                'body'   => '',
                'footer' => '',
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
