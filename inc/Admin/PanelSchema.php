<?php
/**
 * Theme panel tabs, sections and field map.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Admin;

defined('ABSPATH') || exit;

final class PanelSchema
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function tabs(): array
    {
        return [
            'dashboard'  => [
                'slug'  => 'esp-panel',
                'title' => __('داشبورد قالب', 'erfansanat-pro'),
                'menu'  => __('داشبورد', 'erfansanat-pro'),
                'icon'  => 'dashicons-dashboard',
                'group' => null,
            ],
            'brand'      => [
                'slug'  => 'esp-panel-brand',
                'title' => __('هویت برند و تماس', 'erfansanat-pro'),
                'menu'  => __('هویت و تماس', 'erfansanat-pro'),
                'icon'  => 'dashicons-id',
                'group' => 'brand',
            ],
            'chrome'     => [
                'slug'  => 'esp-panel-chrome',
                'title' => __('هدر و فوتر', 'erfansanat-pro'),
                'menu'  => __('هدر و فوتر', 'erfansanat-pro'),
                'icon'  => 'dashicons-table-row-after',
                'group' => 'header',
            ],
            'home'       => [
                'slug'  => 'esp-panel-home',
                'title' => __('صفحه اصلی', 'erfansanat-pro'),
                'menu'  => __('صفحه اصلی', 'erfansanat-pro'),
                'icon'  => 'dashicons-admin-home',
                'group' => 'home',
            ],
            'shop'       => [
                'slug'  => 'esp-panel-shop',
                'title' => __('فروشگاه و محصول', 'erfansanat-pro'),
                'menu'  => __('فروشگاه', 'erfansanat-pro'),
                'icon'  => 'dashicons-cart',
                'group' => 'shop',
            ],
            'projects'   => [
                'slug'  => 'esp-panel-projects',
                'title' => __('آرشیو پروژه‌ها', 'erfansanat-pro'),
                'menu'  => __('پروژه‌ها', 'erfansanat-pro'),
                'icon'  => 'dashicons-lightbulb',
                'group' => 'projects',
            ],
            'seo'        => [
                'slug'  => 'esp-panel-seo',
                'title' => __('سئو، hreflang و بازدید', 'erfansanat-pro'),
                'menu'  => __('سئو و بازدید', 'erfansanat-pro'),
                'icon'  => 'dashicons-admin-site-alt3',
                'group' => 'hreflang',
            ],
            'appearance' => [
                'slug'  => 'esp-panel-appearance',
                'title' => __('ظاهر و رنگ‌ها', 'erfansanat-pro'),
                'menu'  => __('ظاهر', 'erfansanat-pro'),
                'icon'  => 'dashicons-art',
                'group' => 'appearance',
            ],
            'optimizer'  => [
                'slug'  => 'esp-panel-optimizer',
                'title' => __('بهینه‌سازی عملکرد', 'erfansanat-pro'),
                'menu'  => __('بهینه‌سازی', 'erfansanat-pro'),
                'icon'  => 'dashicons-performance',
                'group' => 'optimizer',
            ],
            'scripts'    => [
                'slug'  => 'esp-panel-scripts',
                'title' => __('اسکریپت‌ها و کد سفارشی', 'erfansanat-pro'),
                'menu'  => __('اسکریپت‌ها', 'erfansanat-pro'),
                'icon'  => 'dashicons-editor-code',
                'group' => 'scripts',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function sections(string $tab): array
    {
        return match ($tab) {
            'brand'      => self::brand(),
            'chrome'     => self::chrome(),
            'home'       => self::home(),
            'shop'       => self::shop(),
            'projects'   => self::projects(),
            'seo'        => self::seo(),
            'appearance' => self::appearance(),
            'optimizer'  => self::optimizer(),
            'scripts'    => self::scripts(),
            default      => [],
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function brand(): array
    {
        return [
            [
                'title'       => __('لوگو و نام برند', 'erfansanat-pro'),
                'description' => __('لوگوی هدر، نسخه روشن (فوتر/هدر تیره) و آیکون سایت.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'brand.logo', 'type' => 'media', 'label' => __('لوگوی اصلی', 'erfansanat-pro')],
                    ['key' => 'brand.logo_light', 'type' => 'media', 'label' => __('لوگوی روشن', 'erfansanat-pro'), 'help' => __('برای هدر تیره یا فوتر.', 'erfansanat-pro')],
                    ['key' => 'brand.favicon', 'type' => 'media', 'label' => __('فاوآیکون', 'erfansanat-pro')],
                    ['key' => 'brand.site_name_fa', 'type' => 'text', 'label' => __('نام فارسی', 'erfansanat-pro'), 'placeholder' => 'عرفان صنعت اصفهان'],
                    ['key' => 'brand.site_name_en', 'type' => 'text', 'label' => __('نام انگلیسی', 'erfansanat-pro'), 'placeholder' => 'Erfan Sanat Esfahan'],
                    ['key' => 'brand.tagline', 'type' => 'text', 'label' => __('شعار / توضیح کوتاه', 'erfansanat-pro')],
                    ['key' => 'brand.about_short', 'type' => 'textarea', 'label' => __('معرفی کوتاه برند', 'erfansanat-pro'), 'rows' => 5, 'class' => 'esp-field--full'],
                ],
            ],
            [
                'title'       => __('اطلاعات تماس', 'erfansanat-pro'),
                'description' => __('در هدر، فوتر و صفحه تماس استفاده می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'contact.phone', 'type' => 'text', 'label' => __('تلفن', 'erfansanat-pro'), 'placeholder' => '031-…'],
                    ['key' => 'contact.mobile', 'type' => 'text', 'label' => __('موبایل', 'erfansanat-pro')],
                    ['key' => 'contact.fax', 'type' => 'text', 'label' => __('فکس', 'erfansanat-pro')],
                    ['key' => 'contact.email', 'type' => 'text', 'label' => __('ایمیل', 'erfansanat-pro')],
                    ['key' => 'contact.sales_email', 'type' => 'text', 'label' => __('ایمیل فروش', 'erfansanat-pro')],
                    ['key' => 'contact.work_hours', 'type' => 'text', 'label' => __('ساعات کاری', 'erfansanat-pro')],
                    ['key' => 'contact.address', 'type' => 'textarea', 'label' => __('آدرس', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'contact.map_embed', 'type' => 'code', 'label' => __('کد نقشه (iframe)', 'erfansanat-pro'), 'rows' => 5, 'class' => 'esp-field--full', 'help' => __('فقط iframe مجاز است.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('شبکه‌های اجتماعی', 'erfansanat-pro'),
                'description' => __('آدرس کامل پروفایل‌ها. فیلد خالی نمایش داده نمی‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'contact.whatsapp', 'type' => 'url', 'label' => __('واتساپ', 'erfansanat-pro')],
                    ['key' => 'contact.telegram', 'type' => 'url', 'label' => __('تلگرام', 'erfansanat-pro')],
                    ['key' => 'contact.instagram', 'type' => 'url', 'label' => __('اینستاگرام', 'erfansanat-pro')],
                    ['key' => 'contact.linkedin', 'type' => 'url', 'label' => __('لینکدین', 'erfansanat-pro')],
                    ['key' => 'contact.aparat', 'type' => 'url', 'label' => __('آپارات', 'erfansanat-pro')],
                    ['key' => 'contact.youtube', 'type' => 'url', 'label' => __('یوتیوب', 'erfansanat-pro')],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function chrome(): array
    {
        return [
            [
                'title'       => __('نوار بالا و هدر', 'erfansanat-pro'),
                'description' => __('جایگزین تنظیمات هدر Elementor. موقعیت منوها از «نمایش ← فهرست‌ها».', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'header.show_topbar', 'type' => 'toggle', 'label' => __('نمایش نوار بالا', 'erfansanat-pro')],
                    ['key' => 'header.topbar_text', 'type' => 'text', 'label' => __('متن نوار بالا', 'erfansanat-pro')],
                    ['key' => 'header.sticky', 'type' => 'toggle', 'label' => __('هدر چسبان', 'erfansanat-pro')],
                    ['key' => 'header.mega_menu', 'type' => 'toggle', 'label' => __('مگا‌منوی اصلی', 'erfansanat-pro'), 'help' => __('موقعیت: main-mega-menu', 'erfansanat-pro')],
                    ['key' => 'header.show_search', 'type' => 'toggle', 'label' => __('جستجو در هدر', 'erfansanat-pro'), 'help' => __('جایگزین JetSearch', 'erfansanat-pro')],
                    ['key' => 'header.show_cart', 'type' => 'toggle', 'label' => __('آیکون سبد خرید', 'erfansanat-pro')],
                    ['key' => 'header.show_phone', 'type' => 'toggle', 'label' => __('نمایش تلفن در هدر', 'erfansanat-pro')],
                    ['key' => 'header.cta_text', 'type' => 'text', 'label' => __('متن دکمه CTA', 'erfansanat-pro')],
                    ['key' => 'header.cta_url', 'type' => 'url', 'label' => __('لینک دکمه CTA', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('فوتر', 'erfansanat-pro'),
                'description' => __('ستون معرفی، خبرنامه، اینماد و کپی‌رایت. از {year} برای سال جاری استفاده کنید.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'footer.col1_title', 'type' => 'text', 'label' => __('عنوان ستون معرفی', 'erfansanat-pro')],
                    ['key' => 'footer.col1_text', 'type' => 'textarea', 'label' => __('متن ستون معرفی', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'footer.show_newsletter', 'type' => 'toggle', 'label' => __('فرم خبرنامه', 'erfansanat-pro')],
                    ['key' => 'footer.newsletter_title', 'type' => 'text', 'label' => __('عنوان خبرنامه', 'erfansanat-pro')],
                    ['key' => 'footer.show_social', 'type' => 'toggle', 'label' => __('آیکون شبکه‌های اجتماعی', 'erfansanat-pro')],
                    ['key' => 'footer.enamad', 'type' => 'media', 'label' => __('اینماد / نشان اعتماد', 'erfansanat-pro')],
                    ['key' => 'footer.samandehi', 'type' => 'media', 'label' => __('ساماندهی', 'erfansanat-pro')],
                    ['key' => 'footer.copyright', 'type' => 'text', 'label' => __('کپی‌رایت', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function home(): array
    {
        return [
            [
                'title'       => __('اسلایدر هیرو (Swiper)', 'erfansanat-pro'),
                'description' => __('اسلایدها با تصویر، عنوان و دکمه. خالی بماند اگر هیرو نمی‌خواهید.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'home.hero_enable', 'type' => 'toggle', 'label' => __('نمایش هیرو', 'erfansanat-pro')],
                    [
                        'key'       => 'home.hero',
                        'type'      => 'repeater',
                        'label'     => __('اسلایدها', 'erfansanat-pro'),
                        'add_label' => __('افزودن اسلاید', 'erfansanat-pro'),
                        'class'     => 'esp-field--full',
                        'subfields' => [
                            ['key' => 'image', 'label' => __('تصویر', 'erfansanat-pro'), 'type' => 'media'],
                            ['key' => 'title', 'label' => __('عنوان', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'subtitle', 'label' => __('زیرعنوان', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'button_text', 'label' => __('متن دکمه', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'button_url', 'label' => __('لینک دکمه', 'erfansanat-pro'), 'type' => 'url'],
                        ],
                    ],
                ],
            ],
            [
                'title'  => __('درباره ما', 'erfansanat-pro'),
                'fields' => [
                    ['key' => 'home.about_enable', 'type' => 'toggle', 'label' => __('نمایش بخش درباره', 'erfansanat-pro')],
                    ['key' => 'home.about_title', 'type' => 'text', 'label' => __('عنوان', 'erfansanat-pro')],
                    ['key' => 'home.about_image', 'type' => 'media', 'label' => __('تصویر', 'erfansanat-pro')],
                    ['key' => 'home.about_text', 'type' => 'textarea', 'label' => __('متن', 'erfansanat-pro'), 'rows' => 6, 'class' => 'esp-field--full'],
                ],
            ],
            [
                'title'  => __('محصولات و پروژه‌های صفحه اصلی', 'erfansanat-pro'),
                'fields' => [
                    ['key' => 'home.products_enable', 'type' => 'toggle', 'label' => __('نمایش محصولات منتخب', 'erfansanat-pro')],
                    ['key' => 'home.products_title', 'type' => 'text', 'label' => __('عنوان محصولات', 'erfansanat-pro')],
                    ['key' => 'home.products_count', 'type' => 'number', 'label' => __('تعداد محصولات', 'erfansanat-pro'), 'min' => 2, 'max' => 24],
                    ['key' => 'home.projects_enable', 'type' => 'toggle', 'label' => __('نمایش پروژه‌ها', 'erfansanat-pro')],
                    ['key' => 'home.projects_title', 'type' => 'text', 'label' => __('عنوان پروژه‌ها', 'erfansanat-pro')],
                    ['key' => 'home.projects_count', 'type' => 'number', 'label' => __('تعداد پروژه‌ها', 'erfansanat-pro'), 'min' => 2, 'max' => 24],
                    ['key' => 'home.blog_enable', 'type' => 'toggle', 'label' => __('نمایش مقالات', 'erfansanat-pro')],
                    ['key' => 'home.blog_count', 'type' => 'number', 'label' => __('تعداد مقالات', 'erfansanat-pro'), 'min' => 1, 'max' => 12],
                ],
            ],
            [
                'title'  => __('آمار، فراخوان و برندها', 'erfansanat-pro'),
                'fields' => [
                    ['key' => 'home.stats_enable', 'type' => 'toggle', 'label' => __('نمایش آمار', 'erfansanat-pro')],
                    [
                        'key'       => 'home.stats',
                        'type'      => 'repeater',
                        'label'     => __('آیتم‌های آمار', 'erfansanat-pro'),
                        'add_label' => __('افزودن آمار', 'erfansanat-pro'),
                        'class'     => 'esp-field--full',
                        'subfields' => [
                            ['key' => 'number', 'label' => __('عدد', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'label', 'label' => __('برچسب', 'erfansanat-pro'), 'type' => 'text'],
                        ],
                    ],
                    ['key' => 'home.cta_enable', 'type' => 'toggle', 'label' => __('نمایش بنر CTA', 'erfansanat-pro')],
                    ['key' => 'home.cta_title', 'type' => 'text', 'label' => __('عنوان CTA', 'erfansanat-pro')],
                    ['key' => 'home.cta_text', 'type' => 'textarea', 'label' => __('متن CTA', 'erfansanat-pro')],
                    ['key' => 'home.cta_btn', 'type' => 'text', 'label' => __('متن دکمه', 'erfansanat-pro')],
                    ['key' => 'home.cta_url', 'type' => 'url', 'label' => __('لینک دکمه', 'erfansanat-pro')],
                    ['key' => 'home.brands_enable', 'type' => 'toggle', 'label' => __('نمایش لوگو مشتریان', 'erfansanat-pro')],
                    ['key' => 'home.brands', 'type' => 'gallery', 'label' => __('لوگوی برندها', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function shop(): array
    {
        return [
            [
                'title'       => __('کاتالوگ و حلقه محصولات', 'erfansanat-pro'),
                'description' => __('جایگزین تنظیمات فروش Elementor / ووکامرس برای حلقه فروشگاه.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'shop.catalog_mode', 'type' => 'toggle', 'label' => __('حالت کاتالوگ (بدون خرید)', 'erfansanat-pro'), 'help' => __('دکمه افزودن به سبد مخفی می‌شود.', 'erfansanat-pro')],
                    ['key' => 'shop.products_per_page', 'type' => 'number', 'label' => __('تعداد در هر صفحه', 'erfansanat-pro'), 'min' => 4, 'max' => 48],
                    ['key' => 'shop.related_count', 'type' => 'number', 'label' => __('تعداد محصولات مرتبط', 'erfansanat-pro'), 'min' => 2, 'max' => 12],
                    ['key' => 'shop.sale_badge', 'type' => 'toggle', 'label' => __('نشان فروش ویژه (true_sale)', 'erfansanat-pro')],
                    ['key' => 'shop.swatches_enable', 'type' => 'toggle', 'label' => __('نمونه رنگ متغیرها', 'erfansanat-pro'), 'help' => __('جایگزین Variation Swatches', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('صفحه محصول', 'erfansanat-pro'),
                'description' => __('نمایش فیلدهای بومی محصول و تب‌ها (جایگزین JetTabs).', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'shop.show_sku', 'type' => 'toggle', 'label' => __('نمایش SKU', 'erfansanat-pro')],
                    ['key' => 'shop.show_ids', 'type' => 'toggle', 'label' => __('شناسه‌های GS1 / ملی / HS / ISIC / CPC', 'erfansanat-pro')],
                    ['key' => 'shop.show_catalog_btn', 'type' => 'toggle', 'label' => __('دکمه دانلود کاتالوگ', 'erfansanat-pro')],
                    ['key' => 'shop.show_related_projects', 'type' => 'toggle', 'label' => __('پروژه‌های مرتبط', 'erfansanat-pro')],
                    ['key' => 'shop.show_features', 'type' => 'toggle', 'label' => __('تب ویژگی‌ها', 'erfansanat-pro')],
                    ['key' => 'shop.show_usage', 'type' => 'toggle', 'label' => __('تب موارد مصرف', 'erfansanat-pro')],
                    ['key' => 'shop.show_faq', 'type' => 'toggle', 'label' => __('تب سؤالات متداول', 'erfansanat-pro')],
                    ['key' => 'shop.gallery_zoom', 'type' => 'toggle', 'label' => __('زوم گالری', 'erfansanat-pro')],
                    ['key' => 'shop.gallery_lightbox', 'type' => 'toggle', 'label' => __('لایت‌باکس گالری', 'erfansanat-pro')],
                    ['key' => 'shop.gallery_slider', 'type' => 'toggle', 'label' => __('اسلایدر گالری', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('تعداد سفارش', 'erfansanat-pro'),
                'description' => __('جایگزین WPC Product Quantity.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'shop.qty_min', 'type' => 'number', 'label' => __('حداقل', 'erfansanat-pro'), 'min' => 1],
                    ['key' => 'shop.qty_max', 'type' => 'number', 'label' => __('حداکثر', 'erfansanat-pro'), 'min' => 1],
                    ['key' => 'shop.qty_step', 'type' => 'number', 'label' => __('گام', 'erfansanat-pro'), 'min' => 1],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function projects(): array
    {
        return [
            [
                'title'       => __('آرشیو و فیلتر پروژه‌ها', 'erfansanat-pro'),
                'description' => __('جایگزین JetSmartFilters برای نوع پروژه و شهر.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'projects.per_page', 'type' => 'number', 'label' => __('تعداد در هر صفحه', 'erfansanat-pro'), 'min' => 3, 'max' => 48],
                    [
                        'key'     => 'projects.archive_layout',
                        'type'    => 'select',
                        'label'   => __('چیدمان آرشیو', 'erfansanat-pro'),
                        'choices' => [
                            'grid' => __('شبکه‌ای', 'erfansanat-pro'),
                            'list' => __('فهرستی', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'projects.show_filters', 'type' => 'toggle', 'label' => __('نمایش فیلترها', 'erfansanat-pro')],
                    ['key' => 'projects.filter_type', 'type' => 'toggle', 'label' => __('فیلتر نوع پروژه', 'erfansanat-pro')],
                    ['key' => 'projects.filter_city', 'type' => 'toggle', 'label' => __('فیلتر محل پروژه', 'erfansanat-pro')],
                    ['key' => 'projects.show_related_products', 'type' => 'toggle', 'label' => __('محصولات مرتبط در تک‌پروژه', 'erfansanat-pro')],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function seo(): array
    {
        return [
            [
                'title'       => __('Hreflang', 'erfansanat-pro'),
                'description' => __('جایگزین افزونه hreflang. URL هر صفحه از متای hrefmeta_fa / _en / _ar خوانده می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'hreflang.enable', 'type' => 'toggle', 'label' => __('چاپ تگ‌های hreflang', 'erfansanat-pro')],
                    [
                        'key'     => 'hreflang.x_default',
                        'type'    => 'select',
                        'label'   => __('زبان x-default', 'erfansanat-pro'),
                        'choices' => [
                            'fa' => 'fa — فارسی',
                            'en' => 'en — English',
                            'ar' => 'ar — العربية',
                        ],
                    ],
                    ['key' => 'hreflang.self_reference', 'type' => 'toggle', 'label' => __('اگر hrefmeta_fa خالی بود، URL جاری را به‌عنوان fa بگذار', 'erfansanat-pro')],
                    ['key' => 'hreflang.output_x_default', 'type' => 'toggle', 'label' => __('خروجی hreflang="x-default"', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('شمارنده بازدید', 'erfansanat-pro'),
                'description' => __('کلیدهای number-viewc و number2-viewc. ربات‌ها شمرده نمی‌شوند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'views.enable', 'type' => 'toggle', 'label' => __('فعال بودن شمارنده', 'erfansanat-pro')],
                    ['key' => 'views.count_admins', 'type' => 'toggle', 'label' => __('شمردن بازدید مدیران', 'erfansanat-pro')],
                    ['key' => 'views.count_terms', 'type' => 'toggle', 'label' => __('شمردن آرشیو دسته‌ها و تاکسونومی‌ها', 'erfansanat-pro')],
                    ['key' => 'views.cookie_hours', 'type' => 'number', 'label' => __('فاصله بازدید یکتا (ساعت)', 'erfansanat-pro'), 'min' => 1, 'max' => 168],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function appearance(): array
    {
        return [
            [
                'title'       => __('پالت رنگ صنعتی', 'erfansanat-pro'),
                'description' => __('به‌صورت CSS Variable روی کل سایت اعمال می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'appearance.primary', 'type' => 'color', 'label' => __('طلایی اصلی', 'erfansanat-pro'), 'default' => '#c4a35a'],
                    ['key' => 'appearance.primary_dark', 'type' => 'color', 'label' => __('طلایی تیره', 'erfansanat-pro'), 'default' => '#9a7b32'],
                    ['key' => 'appearance.ink', 'type' => 'color', 'label' => __('رنگ متن', 'erfansanat-pro'), 'default' => '#16181d'],
                    ['key' => 'appearance.muted', 'type' => 'color', 'label' => __('متن ثانویه', 'erfansanat-pro'), 'default' => '#6b7280'],
                    ['key' => 'appearance.bg', 'type' => 'color', 'label' => __('پس‌زمینه', 'erfansanat-pro'), 'default' => '#f7f4ee'],
                    [
                        'key'     => 'appearance.font',
                        'type'    => 'select',
                        'label'   => __('خانواده فونت', 'erfansanat-pro'),
                        'choices' => [
                            'vazirmatn' => 'Vazirmatn',
                            'iransans'  => 'IRANSansX',
                            'system'    => __('سیستم (Tahoma)', 'erfansanat-pro'),
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function optimizer(): array
    {
        return [
            [
                'title'       => __('پاکسازی فرانت', 'erfansanat-pro'),
                'description' => __('هر مورد را می‌توان جداگانه خاموش کرد. پیش‌فرض‌ها برای سایت B2B بهینه شده‌اند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'optimizer.emoji', 'type' => 'toggle', 'label' => __('حذف اسکریپت و استایل ایموجی', 'erfansanat-pro')],
                    ['key' => 'optimizer.embeds', 'type' => 'toggle', 'label' => __('حذف wp-embed', 'erfansanat-pro')],
                    ['key' => 'optimizer.generator', 'type' => 'toggle', 'label' => __('حذف generator وردپرس', 'erfansanat-pro')],
                    ['key' => 'optimizer.xmlrpc_pingback', 'type' => 'toggle', 'label' => __('غیرفعال کردن pingback', 'erfansanat-pro')],
                    ['key' => 'optimizer.jquery_migrate', 'type' => 'toggle', 'label' => __('حذف jQuery Migrate در فرانت', 'erfansanat-pro')],
                    ['key' => 'optimizer.dashicons_guests', 'type' => 'toggle', 'label' => __('حذف Dashicons برای مهمان', 'erfansanat-pro')],
                    ['key' => 'optimizer.block_styles', 'type' => 'toggle', 'label' => __('حذف استایل‌های بلاک گوتنبرگ در فرانت', 'erfansanat-pro')],
                    ['key' => 'optimizer.rsd', 'type' => 'toggle', 'label' => __('حذف RSD / wlwmanifest', 'erfansanat-pro')],
                    ['key' => 'optimizer.rest_head', 'type' => 'toggle', 'label' => __('حذف لینک REST از head', 'erfansanat-pro')],
                    ['key' => 'optimizer.shortlink', 'type' => 'toggle', 'label' => __('حذف shortlink و adjacent posts', 'erfansanat-pro')],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function scripts(): array
    {
        return [
            [
                'title'       => __('رهگیری', 'erfansanat-pro'),
                'description' => __('شناسه GTM به‌صورت استاندارد در head و body تزریق می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'scripts.gtm_id', 'type' => 'text', 'label' => __('شناسه Google Tag Manager', 'erfansanat-pro'), 'placeholder' => 'GTM-XXXXXXX'],
                ],
            ],
            [
                'title'       => __('کد سفارشی', 'erfansanat-pro'),
                'description' => __('فقط مدیران قالب. اسکریپت‌ها بدون فیلتر HTML ذخیره می‌شوند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'scripts.head', 'type' => 'code', 'label' => __('قبل از </head>', 'erfansanat-pro'), 'rows' => 8, 'class' => 'esp-field--full'],
                    ['key' => 'scripts.body', 'type' => 'code', 'label' => __('بعد از <body>', 'erfansanat-pro'), 'rows' => 6, 'class' => 'esp-field--full'],
                    ['key' => 'scripts.footer', 'type' => 'code', 'label' => __('قبل از </body>', 'erfansanat-pro'), 'rows' => 8, 'class' => 'esp-field--full'],
                ],
            ],
        ];
    }
}
