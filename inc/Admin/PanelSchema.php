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
                'slug'     => 'esp-panel',
                'title'    => __('داشبورد قالب', 'erfansanat-pro'),
                'menu'     => __('داشبورد', 'erfansanat-pro'),
                'subtitle' => __('وضعیت سایت، کارهای باقی‌مانده و میان‌برهای روزمره.', 'erfansanat-pro'),
                'icon'     => 'dashboard',
                'cluster'  => 'overview',
            ],
            'brand'      => [
                'slug'     => 'esp-panel-brand',
                'title'    => __('هویت برند و تماس', 'erfansanat-pro'),
                'menu'     => __('هویت و تماس', 'erfansanat-pro'),
                'subtitle' => __('لوگو، نام برند، تلفن، آدرس و شبکه‌های اجتماعی — یک‌بار تنظیم کنید، همه‌جا استفاده می‌شود.', 'erfansanat-pro'),
                'icon'     => 'brand',
                'cluster'  => 'general',
            ],
            'company'    => [
                'slug'     => 'esp-panel-company',
                'title'    => __('اطلاعات حقوقی شرکت', 'erfansanat-pro'),
                'menu'     => __('شرکت و کارخانه', 'erfansanat-pro'),
                'subtitle' => __('شناسه ملی، کد اقتصادی، دانش‌بنیان، آدرس کارخانه و صادرات.', 'erfansanat-pro'),
                'icon'     => 'company',
                'cluster'  => 'general',
            ],
            'chrome'     => [
                'slug'     => 'esp-panel-chrome',
                'title'    => __('هدر و فوتر', 'erfansanat-pro'),
                'menu'     => __('هدر و فوتر', 'erfansanat-pro'),
                'subtitle' => __('نوار بالا، مگامنو، جستجو، سبد، دکمه مشاوره، نوار موبایل و فوتر.', 'erfansanat-pro'),
                'icon'     => 'chrome',
                'cluster'  => 'general',
            ],
            'appearance' => [
                'slug'     => 'esp-panel-appearance',
                'title'    => __('ظاهر و رنگ‌ها', 'erfansanat-pro'),
                'menu'     => __('ظاهر', 'erfansanat-pro'),
                'subtitle' => __('پالت زمردی صنعتی. تغییر رنگ بلافاصله در پیش‌نمایش دیده می‌شود.', 'erfansanat-pro'),
                'icon'     => 'appearance',
                'cluster'  => 'general',
            ],
            'home'       => [
                'slug'     => 'esp-panel-home',
                'title'    => __('صفحه اصلی', 'erfansanat-pro'),
                'menu'     => __('صفحه اصلی', 'erfansanat-pro'),
                'subtitle' => __('اسلایدر، درباره، محصولات، پروژه‌ها، آمار و بنرهای صفحه نخست.', 'erfansanat-pro'),
                'icon'     => 'home',
                'cluster'  => 'content',
            ],
            'shop'       => [
                'slug'     => 'esp-panel-shop',
                'title'    => __('فروشگاه و محصول', 'erfansanat-pro'),
                'menu'     => __('فروشگاه', 'erfansanat-pro'),
                'subtitle' => __('حالت فروش، استعلام یا خرید آنلاین، کارت‌ها، تعداد سفارش و گالری.', 'erfansanat-pro'),
                'icon'     => 'shop',
                'cluster'  => 'content',
            ],
            'projects'   => [
                'slug'     => 'esp-panel-projects',
                'title'    => __('آرشیو پروژه‌ها', 'erfansanat-pro'),
                'menu'     => __('پروژه‌ها', 'erfansanat-pro'),
                'subtitle' => __('چیدمان آرشیو و فیلتر نوع پروژه / شهر.', 'erfansanat-pro'),
                'icon'     => 'projects',
                'cluster'  => 'content',
            ],
            'pages'      => [
                'slug'     => 'esp-panel-pages',
                'title'    => __('بلاگ، جستجو و صفحات', 'erfansanat-pro'),
                'menu'     => __('بلاگ و صفحات', 'erfansanat-pro'),
                'subtitle' => __('آرشیو مقالات، جستجوی زنده، صفحه ۴۰۴، تماس و اطلاع کوکی.', 'erfansanat-pro'),
                'icon'     => 'pages',
                'cluster'  => 'content',
            ],
            'seo'        => [
                'slug'     => 'esp-panel-seo',
                'title'    => __('سئو و بازدید', 'erfansanat-pro'),
                'menu'     => __('سئو و بازدید', 'erfansanat-pro'),
                'subtitle' => __('hreflang، تصویر اشتراک، JSON-LD و شمارنده بازدید.', 'erfansanat-pro'),
                'icon'     => 'seo',
                'cluster'  => 'system',
            ],
            'optimizer'  => [
                'slug'     => 'esp-panel-optimizer',
                'title'    => __('بهینه‌سازی عملکرد', 'erfansanat-pro'),
                'menu'     => __('بهینه‌سازی', 'erfansanat-pro'),
                'subtitle' => __('حذف اسکریپت‌های اضافی وردپرس از سایت. اگر چیزی خراب شد همان گزینه را خاموش کنید.', 'erfansanat-pro'),
                'icon'     => 'optimizer',
                'cluster'  => 'system',
            ],
            'scripts'    => [
                'slug'     => 'esp-panel-scripts',
                'title'    => __('اسکریپت‌ها و کد سفارشی', 'erfansanat-pro'),
                'menu'     => __('اسکریپت‌ها', 'erfansanat-pro'),
                'subtitle' => __('گوگل تگ منیجر، آنالیتیکس، پیکسل و CSS سفارشی. فقط برای مدیر سایت.', 'erfansanat-pro'),
                'icon'     => 'scripts',
                'cluster'  => 'system',
            ],
            'tools'      => [
                'slug'     => 'esp-panel-tools',
                'title'    => __('ابزارها و نگهداری', 'erfansanat-pro'),
                'menu'     => __('ابزارها', 'erfansanat-pro'),
                'subtitle' => __('درون‌ریزی برگه‌ها، خروجی تنظیمات، حالت تعمیر و امنیت.', 'erfansanat-pro'),
                'icon'     => 'tools',
                'cluster'  => 'system',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function clusters(): array
    {
        return [
            'overview' => __('نمای کلی', 'erfansanat-pro'),
            'general'  => __('ظاهر و هویت', 'erfansanat-pro'),
            'content'  => __('محتوا و فروش', 'erfansanat-pro'),
            'system'   => __('سئو و سیستم', 'erfansanat-pro'),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function searchIndex(): array
    {
        $index = [];

        foreach (self::tabs() as $tabKey => $tab) {
            $index[] = [
                'tab'     => $tabKey,
                'slug'    => (string) $tab['slug'],
                'title'   => (string) $tab['menu'],
                'section' => '',
                'label'   => (string) $tab['title'],
                'hint'    => (string) ($tab['subtitle'] ?? ''),
            ];

            if ($tabKey === 'dashboard') {
                continue;
            }

            foreach (self::sections($tabKey) as $section) {
                $sec  = (string) ($section['id'] ?? '');
                $href = admin_url('admin.php?page=' . $tab['slug'] . ($sec !== '' ? '&sec=' . rawurlencode($sec) : ''));
                $index[] = [
                    'tab'     => $tabKey,
                    'slug'    => (string) $tab['slug'],
                    'sec'     => $sec,
                    'href'    => $href,
                    'title'   => (string) $tab['menu'],
                    'section' => (string) $section['title'],
                    'label'   => (string) $section['title'],
                    'hint'    => (string) ($section['description'] ?? ''),
                ];

                foreach ($section['fields'] as $field) {
                    $key = (string) ($field['key'] ?? '');
                    $index[] = [
                        'tab'     => $tabKey,
                        'slug'    => (string) $tab['slug'],
                        'sec'     => $sec,
                        'href'    => $href,
                        'title'   => (string) $tab['menu'],
                        'section' => (string) $section['title'],
                        'label'   => (string) $field['label'],
                        'hint'    => (string) ($field['help'] ?? ''),
                        'key'     => $key,
                    ];
                }
            }
        }

        return $index;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function sections(string $tab): array
    {
        $sections = match ($tab) {
            'brand'      => self::brand(),
            'company'    => self::company(),
            'chrome'     => self::chrome(),
            'home'       => self::home(),
            'shop'       => self::shop(),
            'projects'   => self::projects(),
            'pages'      => self::pages(),
            'seo'        => self::seo(),
            'appearance' => self::appearance(),
            'optimizer'  => self::optimizer(),
            'scripts'    => self::scripts(),
            'tools'      => self::tools(),
            default      => [],
        };

        $ids = self::idsFor($tab);
        foreach ($sections as $i => $section) {
            if (!is_array($section)) {
                continue;
            }
            $sections[$i]['id'] = $ids[$i] ?? ('s' . $i);
        }

        return $sections;
    }

    /**
     * @return array<int, string>
     */
    public static function idsFor(string $tab): array
    {
        return match ($tab) {
            'brand'      => ['logo', 'contact', 'social', 'sales'],
            'company'    => ['legal', 'factory'],
            'chrome'     => ['header', 'announcement', 'mobile', 'footer'],
            'home'       => ['hero', 'about', 'listings', 'stats', 'media', 'skin'],
            'shop'       => ['loop', 'single', 'qty', 'card'],
            'projects'   => ['archive'],
            'pages'      => ['blog', 'search', 'contact404', 'corporate', 'legal', 'account', 'commerce', 'landing'],
            'seo'        => ['hreflang', 'social', 'views', 'meta'],
            'appearance' => ['colors', 'layout'],
            'optimizer'  => ['cleanup'],
            'scripts'    => ['tracking', 'custom', 'pixels'],
            'tools'      => ['maintenance', 'backup', 'seed', 'security', 'login', 'mail'],
            default      => [],
        };
    }

    /**
     * Skin-effect / “where it shows” label for a subcategory.
     */
    public static function where(string $tab, string $id): string
    {
        $key = $tab . '.' . $id;

        return match ($key) {
            'brand.logo'            => __('هدر، فوتر و تب مرورگر', 'erfansanat-pro'),
            'brand.contact'         => __('هدر، فوتر و صفحه تماس', 'erfansanat-pro'),
            'brand.social'          => __('فوتر و دکمه‌های شناور', 'erfansanat-pro'),
            'brand.sales'           => __('واتساپ شناور و صفحه تماس', 'erfansanat-pro'),
            'company.legal'         => __('فوتر، فاکتور و JSON-LD', 'erfansanat-pro'),
            'company.factory'       => __('صفحه درباره و نشان‌ها', 'erfansanat-pro'),
            'chrome.header'         => __('نوار بالا و هدر ثابت', 'erfansanat-pro'),
            'chrome.announcement'   => __('نوار باریک بالای کل سایت', 'erfansanat-pro'),
            'chrome.mobile'         => __('موبایل، واتساپ و بازگشت به بالا', 'erfansanat-pro'),
            'chrome.footer'         => __('چهار ستون فوتر', 'erfansanat-pro'),
            'home.hero'             => __('بالای صفحه اصلی', 'erfansanat-pro'),
            'home.about'            => __('سکشن درباره در خانه', 'erfansanat-pro'),
            'home.listings'         => __('لیست محصولات و پروژه‌های خانه', 'erfansanat-pro'),
            'home.stats'            => __('نوار آمار و بنر فراخوان خانه', 'erfansanat-pro'),
            'home.media'            => __('ویدئو و گواهی‌های خانه', 'erfansanat-pro'),
            'home.skin'             => __('بلوک‌های پوسته‌ی رفرنس خانه', 'erfansanat-pro'),
            'shop.loop'             => __('آرشیو فروشگاه و کارت‌ها', 'erfansanat-pro'),
            'shop.single'           => __('صفحه تک‌محصول', 'erfansanat-pro'),
            'shop.qty'              => __('فرم تعداد در سبد و محصول', 'erfansanat-pro'),
            'shop.card'             => __('کارت محصول در آرشیو و جستجو', 'erfansanat-pro'),
            'projects.archive'      => __('آرشیو پروژه‌ها و فیلتر شهر/نوع', 'erfansanat-pro'),
            'pages.blog'            => __('آرشیو مقالات و تک‌مطلب', 'erfansanat-pro'),
            'pages.search'          => __('جستجوی هدر و صفحه نتایج', 'erfansanat-pro'),
            'pages.contact404'      => __('صفحه ۴۰۴ و تماس', 'erfansanat-pro'),
            'pages.corporate'       => __('درباره، خدمات، FAQ، مجوز، استخدام', 'erfansanat-pro'),
            'pages.legal'           => __('نوار کوکی و لینک‌های فوتر', 'erfansanat-pro'),
            'pages.account'         => __('برگه حساب کاربری', 'erfansanat-pro'),
            'pages.commerce'        => __('سبد، تسویه و بازگشت کالا', 'erfansanat-pro'),
            'pages.landing'         => __('قالب برگه لندینگ', 'erfansanat-pro'),
            'seo.hreflang'          => __('تگ‌های head هر صفحه', 'erfansanat-pro'),
            'seo.social'            => __('اشتراک در شبکه‌های اجتماعی', 'erfansanat-pro'),
            'seo.views'             => __('شمارنده بازدید مطالب', 'erfansanat-pro'),
            'seo.meta'              => __('عنوان مرورگر و داده مکانی', 'erfansanat-pro'),
            'appearance.colors'     => __('متغیرهای CSS روی قالب‌های PHP', 'erfansanat-pro'),
            'appearance.layout'     => __('عرض ظرف، شعاع و تایپ', 'erfansanat-pro'),
            'optimizer.cleanup'     => __('head و اسکریپت‌های فرانت', 'erfansanat-pro'),
            'scripts.tracking'      => __('head و ابتدای body', 'erfansanat-pro'),
            'scripts.custom'        => __('head / ابتدای body / قبل از </body>', 'erfansanat-pro'),
            'scripts.pixels'        => __('اسکریپت‌های آنالیتیکس در head', 'erfansanat-pro'),
            'tools.maintenance'     => __('کل سایت برای مهمان', 'erfansanat-pro'),
            'tools.backup'          => __('فقط همین پنل، نه محتوای نوشته‌ها', 'erfansanat-pro'),
            'tools.seed'            => __('برگه‌ها، رسانه، فروشگاه و صفحه نخست', 'erfansanat-pro'),
            'tools.security'        => __('صفحه ورود و REST', 'erfansanat-pro'),
            'tools.login'           => __('wp-login.php', 'erfansanat-pro'),
            'tools.mail'            => __('فرستنده‌ی wp_mail و فرم‌ها', 'erfansanat-pro'),
            default                 => '',
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function section(string $tab, string $id): ?array
    {
        foreach (self::sections($tab) as $section) {
            if (($section['id'] ?? '') === $id) {
                return $section;
            }
        }

        $all = self::sections($tab);

        return $all[0] ?? null;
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
                    ['key' => 'contact.phone', 'type' => 'text', 'label' => __('تلفن ثابت', 'erfansanat-pro'), 'placeholder' => '031-3666xxxx', 'dir' => 'ltr', 'inputmode' => 'tel'],
                    ['key' => 'contact.mobile', 'type' => 'text', 'label' => __('موبایل', 'erfansanat-pro'), 'placeholder' => '0913xxxxxxx', 'dir' => 'ltr', 'inputmode' => 'tel'],
                    ['key' => 'contact.fax', 'type' => 'text', 'label' => __('فکس', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'contact.email', 'type' => 'text', 'label' => __('ایمیل عمومی', 'erfansanat-pro'), 'placeholder' => 'info@erfansanat.com', 'dir' => 'ltr', 'inputmode' => 'email'],
                    ['key' => 'contact.sales_email', 'type' => 'text', 'label' => __('ایمیل فروش', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'email'],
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
                    ['key' => 'contact.x', 'type' => 'url', 'label' => __('X / توییتر', 'erfansanat-pro')],
                    ['key' => 'contact.eitaa', 'type' => 'url', 'label' => __('ایتا', 'erfansanat-pro')],
                    ['key' => 'contact.bale', 'type' => 'url', 'label' => __('بله', 'erfansanat-pro')],
                    ['key' => 'contact.rubika', 'type' => 'url', 'label' => __('روبیکا', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('تماس فروش و پشتیبانی', 'erfansanat-pro'),
                'description' => __('شماره‌های جداگانه فروش، پشتیبانی و کارخانه. پیام پیش‌فرض واتساپ.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'contact.sales_phone', 'type' => 'text', 'label' => __('تلفن فروش', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'tel'],
                    ['key' => 'contact.support_phone', 'type' => 'text', 'label' => __('تلفن پشتیبانی', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'tel'],
                    ['key' => 'contact.factory_phone', 'type' => 'text', 'label' => __('تلفن کارخانه', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'tel'],
                    ['key' => 'contact.support_hours', 'type' => 'text', 'label' => __('ساعات پشتیبانی', 'erfansanat-pro')],
                    ['key' => 'contact.lat', 'type' => 'text', 'label' => __('عرض جغرافیایی', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'contact.lng', 'type' => 'text', 'label' => __('طول جغرافیایی', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'contact.map_link', 'type' => 'url', 'label' => __('لینک گوگل‌مپ', 'erfansanat-pro')],
                    ['key' => 'contact.whatsapp_message', 'type' => 'textarea', 'label' => __('پیام پیش‌فرض واتساپ', 'erfansanat-pro'), 'class' => 'esp-field--full', 'placeholder' => __('سلام، درباره محصولات عرفان صنعت راهنمایی می‌خواهم.', 'erfansanat-pro')],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function company(): array
    {
        return [
            [
                'title'       => __('هویت حقوقی', 'erfansanat-pro'),
                'description' => __('برای فوتر، فاکتور، JSON-LD و صفحه درباره.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'company.legal_name', 'type' => 'text', 'label' => __('نام حقوقی شرکت', 'erfansanat-pro'), 'placeholder' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان'],
                    ['key' => 'company.brand_en_full', 'type' => 'text', 'label' => __('نام کامل انگلیسی', 'erfansanat-pro'), 'placeholder' => 'Erfan Sanat Esfahan Co.'],
                    ['key' => 'company.national_id', 'type' => 'text', 'label' => __('شناسه ملی', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'company.economic_code', 'type' => 'text', 'label' => __('کد اقتصادی', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'company.registration_no', 'type' => 'text', 'label' => __('شماره ثبت', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'company.vat_id', 'type' => 'text', 'label' => __('شناسه مالیات بر ارزش افزوده', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'company.founded_year', 'type' => 'text', 'label' => __('سال تأسیس', 'erfansanat-pro')],
                    ['key' => 'company.ceo', 'type' => 'text', 'label' => __('مدیرعامل', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('دانش‌بنیان و تولید', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'company.knowledge_based', 'type' => 'toggle', 'label' => __('شرکت دانش‌بنیان است', 'erfansanat-pro')],
                    ['key' => 'company.knowledge_based_grade', 'type' => 'text', 'label' => __('سطح دانش‌بنیان', 'erfansanat-pro'), 'depends' => 'company.knowledge_based', 'placeholder' => __('مثلاً تولیدی نوع ۲', 'erfansanat-pro')],
                    ['key' => 'company.iso_text', 'type' => 'text', 'label' => __('استانداردها / ISO', 'erfansanat-pro')],
                    ['key' => 'company.made_in_iran', 'type' => 'toggle', 'label' => __('نشان ساخت ایران', 'erfansanat-pro')],
                    ['key' => 'company.export_enable', 'type' => 'toggle', 'label' => __('فعال در صادرات', 'erfansanat-pro')],
                    ['key' => 'company.factory_address', 'type' => 'textarea', 'label' => __('آدرس کارخانه', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'company.warehouse_address', 'type' => 'textarea', 'label' => __('آدرس انبار', 'erfansanat-pro'), 'class' => 'esp-field--full'],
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
                    ['key' => 'header.show_topbar', 'type' => 'toggle', 'label' => __('نوار بالای هدر', 'erfansanat-pro'), 'help' => __('نوار باریک بالای لوگو برای پیام یا ساعات کاری.', 'erfansanat-pro')],
                    ['key' => 'header.topbar_text', 'type' => 'text', 'label' => __('متن نوار بالا', 'erfansanat-pro'), 'depends' => 'header.show_topbar', 'placeholder' => __('مثلاً ارسال به سراسر کشور', 'erfansanat-pro')],
                    ['key' => 'header.sticky', 'type' => 'toggle', 'label' => __('هدر چسبان هنگام اسکرول', 'erfansanat-pro')],
                    ['key' => 'header.mega_menu', 'type' => 'toggle', 'label' => __('مگامنوی دسته‌بندی‌ها', 'erfansanat-pro'), 'help' => __('پنل‌های مگامنوی اسکین را نشان می‌دهد. برای جایگزینی با فهرست وردپرس، گزینه بعدی را روشن کنید.', 'erfansanat-pro')],
                    ['key' => 'header.wp_nav', 'type' => 'toggle', 'label' => __('جایگزینی منو با فهرست وردپرس', 'erfansanat-pro'), 'help' => __('منوی دسکتاپ و موبایل اسکین با موقعیت‌های «منوی اصلی مگا منو» و «فهرست موبایل» عوض می‌شود. پیش‌فرض خاموش است تا ظاهر آینه حفظ شود.', 'erfansanat-pro')],
                    ['key' => 'header.show_search', 'type' => 'toggle', 'label' => __('جستجو در هدر', 'erfansanat-pro'), 'help' => __('آیکون جستجوی محصولات و مطالب.', 'erfansanat-pro')],
                    ['key' => 'header.show_cart', 'type' => 'toggle', 'label' => __('آیکون سبد خرید', 'erfansanat-pro')],
                    ['key' => 'header.show_phone', 'type' => 'toggle', 'label' => __('نمایش تلفن در هدر', 'erfansanat-pro'), 'help' => __('شماره از بخش «هویت و تماس» خوانده می‌شود.', 'erfansanat-pro')],
                    ['key' => 'header.cta_text', 'type' => 'text', 'label' => __('متن دکمه مشاوره', 'erfansanat-pro')],
                    ['key' => 'header.cta_url', 'type' => 'url', 'label' => __('لینک دکمه مشاوره', 'erfansanat-pro')],
                    ['key' => 'header.language_switcher', 'type' => 'toggle', 'label' => __('تغییر زبان fa / en / ar در هدر', 'erfansanat-pro'), 'help' => __('برای سایت سه‌زبانه. لینک هر صفحه از hreflang همان صفحه می‌آید.', 'erfansanat-pro')],
                    ['key' => 'header.show_account', 'type' => 'toggle', 'label' => __('آیکون حساب کاربری', 'erfansanat-pro')],
                    ['key' => 'header.transparent_home', 'type' => 'toggle', 'label' => __('هدر شفاف روی اسلایدر صفحه اصلی', 'erfansanat-pro')],
                    ['key' => 'header.show_mobile_cta', 'type' => 'toggle', 'label' => __('دکمه مشاوره در موبایل', 'erfansanat-pro')],
                    ['key' => 'header.show_email', 'type' => 'toggle', 'label' => __('نمایش ایمیل در هدر', 'erfansanat-pro')],
                    ['key' => 'header.show_hours', 'type' => 'toggle', 'label' => __('نمایش ساعات کاری در نوار بالا', 'erfansanat-pro')],
                    ['key' => 'header.topbar_link', 'type' => 'url', 'label' => __('لینک نوار بالا', 'erfansanat-pro'), 'depends' => 'header.show_topbar'],
                    ['key' => 'header.topbar_link_text', 'type' => 'text', 'label' => __('متن لینک نوار بالا', 'erfansanat-pro'), 'depends' => 'header.show_topbar'],
                    ['key' => 'header.mega_featured', 'type' => 'toggle', 'label' => __('محصول ویژه در مگامنو', 'erfansanat-pro')],
                    ['key' => 'header.cta_newtab', 'type' => 'toggle', 'label' => __('باز شدن دکمه مشاوره در تب جدید', 'erfansanat-pro')],
                    ['key' => 'header.logo_compress', 'type' => 'toggle', 'label' => __('کوچک شدن لوگو هنگام اسکرول هدر چسبان', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش است تا اسکین رفرنس جابه‌جا نشود.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('نوار اعلان سراسری', 'erfansanat-pro'),
                'description' => __('نوار باریک بالای سایت برای جشنواره، تعطیلی یا اطلاع فوری. پیش‌فرض خاموش است تا اسکین رفرنس به‌هم نخورد.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'announcement.enable', 'type' => 'toggle', 'label' => __('نمایش نوار اعلان', 'erfansanat-pro')],
                    ['key' => 'announcement.text', 'type' => 'text', 'label' => __('متن اعلان', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'announcement.enable'],
                    ['key' => 'announcement.url', 'type' => 'url', 'label' => __('لینک اعلان', 'erfansanat-pro'), 'depends' => 'announcement.enable'],
                    ['key' => 'announcement.button', 'type' => 'text', 'label' => __('متن دکمه اعلان', 'erfansanat-pro'), 'depends' => 'announcement.enable'],
                    ['key' => 'announcement.dismiss', 'type' => 'toggle', 'label' => __('دکمه بستن نوار اعلان (حافظه مرورگر)', 'erfansanat-pro'), 'depends' => 'announcement.enable', 'help' => __('پیش‌فرض خاموش. با بستن، تا تغییر متن اعلان دوباره دیده نمی‌شود.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('موبایل و دکمه‌های شناور', 'erfansanat-pro'),
                'description' => __('نوار پایین موبایل، واتساپ شناور، بازگشت به بالا و پیش‌لودر.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'ux.bottom_nav', 'type' => 'toggle', 'label' => __('نوار پایین موبایل', 'erfansanat-pro'), 'help' => __('خانه، فروشگاه، جستجو، سبد، تماس.', 'erfansanat-pro')],
                    ['key' => 'ux.whatsapp_float', 'type' => 'toggle', 'label' => __('دکمه شناور واتساپ', 'erfansanat-pro'), 'help' => __('شماره از بخش هویت و تماس خوانده می‌شود.', 'erfansanat-pro')],
                    ['key' => 'ux.back_to_top', 'type' => 'toggle', 'label' => __('دکمه بازگشت به بالا', 'erfansanat-pro')],
                    ['key' => 'ux.preloader', 'type' => 'toggle', 'label' => __('پیش‌لودر هنگام ورود', 'erfansanat-pro')],
                    ['key' => 'ux.preloader_text', 'type' => 'text', 'label' => __('متن پیش‌لودر', 'erfansanat-pro'), 'depends' => 'ux.preloader'],
                    [
                        'key'     => 'ux.whatsapp_position',
                        'type'    => 'select',
                        'label'   => __('جایگاه واتساپ شناور', 'erfansanat-pro'),
                        'depends' => 'ux.whatsapp_float',
                        'choices' => [
                            'left'  => __('چپ', 'erfansanat-pro'),
                            'right' => __('راست', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'ux.whatsapp_label', 'type' => 'text', 'label' => __('برچسب دکمه واتساپ', 'erfansanat-pro'), 'depends' => 'ux.whatsapp_float'],
                    [
                        'key'     => 'ux.scroll_top_position',
                        'type'    => 'select',
                        'label'   => __('جایگاه بازگشت به بالا', 'erfansanat-pro'),
                        'depends' => 'ux.back_to_top',
                        'choices' => [
                            'left'  => __('چپ', 'erfansanat-pro'),
                            'right' => __('راست', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'ux.external_blank', 'type' => 'toggle', 'label' => __('لینک‌های خارجی در تب جدید', 'erfansanat-pro')],
                    ['key' => 'ux.reduced_motion', 'type' => 'toggle', 'label' => __('کاهش انیمیشن برای دسترسی‌پذیری', 'erfansanat-pro')],
                    ['key' => 'ux.float_hours', 'type' => 'toggle', 'label' => __('ساعات کاری / SLA کنار دکمه تماس شناور', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. متن از «ساعات کاری» هویت و تماس خوانده می‌شود.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('فوتر', 'erfansanat-pro'),
                'description' => __('ستون معرفی، خبرنامه، اینماد و کپی‌رایت. از {year} برای سال جاری استفاده کنید.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'footer.col1_title', 'type' => 'text', 'label' => __('عنوان ستون معرفی', 'erfansanat-pro')],
                    ['key' => 'footer.col1_text', 'type' => 'textarea', 'label' => __('متن ستون معرفی', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'footer.col2_title', 'type' => 'text', 'label' => __('عنوان ستون ۲ (فهرست)', 'erfansanat-pro')],
                    ['key' => 'footer.col3_title', 'type' => 'text', 'label' => __('عنوان ستون ۳', 'erfansanat-pro')],
                    ['key' => 'footer.show_newsletter', 'type' => 'toggle', 'label' => __('فرم خبرنامه', 'erfansanat-pro')],
                    ['key' => 'footer.newsletter_title', 'type' => 'text', 'label' => __('عنوان خبرنامه', 'erfansanat-pro'), 'depends' => 'footer.show_newsletter'],
                    ['key' => 'footer.newsletter_placeholder', 'type' => 'text', 'label' => __('متن داخل فیلد ایمیل', 'erfansanat-pro'), 'depends' => 'footer.show_newsletter'],
                    ['key' => 'footer.show_social', 'type' => 'toggle', 'label' => __('آیکون شبکه‌های اجتماعی', 'erfansanat-pro')],
                    ['key' => 'footer.enamad', 'type' => 'media', 'label' => __('اینماد / نشان اعتماد', 'erfansanat-pro')],
                    ['key' => 'footer.samandehi', 'type' => 'media', 'label' => __('ساماندهی', 'erfansanat-pro')],
                    ['key' => 'footer.copyright', 'type' => 'text', 'label' => __('کپی‌رایت', 'erfansanat-pro'), 'class' => 'esp-field--full', 'help' => __('از {year} برای سال جاری استفاده کنید.', 'erfansanat-pro')],
                    ['key' => 'footer.col4_title', 'type' => 'text', 'label' => __('عنوان ستون اعتماد', 'erfansanat-pro')],
                    ['key' => 'footer.enamad_url', 'type' => 'url', 'label' => __('لینک اینماد', 'erfansanat-pro')],
                    ['key' => 'footer.samandehi_url', 'type' => 'url', 'label' => __('لینک ساماندهی', 'erfansanat-pro')],
                    ['key' => 'footer.show_vat', 'type' => 'toggle', 'label' => __('نمایش شناسه مالیاتی در فوتر', 'erfansanat-pro')],
                    ['key' => 'footer.show_knowledge_badge', 'type' => 'toggle', 'label' => __('نشان دانش‌بنیان در فوتر', 'erfansanat-pro')],
                    ['key' => 'footer.newsletter_success', 'type' => 'text', 'label' => __('پیام موفقیت خبرنامه', 'erfansanat-pro'), 'depends' => 'footer.show_newsletter'],
                    ['key' => 'footer.newsletter_privacy', 'type' => 'text', 'label' => __('توضیح حریم خصوصی خبرنامه', 'erfansanat-pro'), 'depends' => 'footer.show_newsletter', 'class' => 'esp-field--full'],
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
                    ['key' => 'home.hero_enable', 'type' => 'toggle', 'label' => __('نمایش اسلایدر بالای صفحه', 'erfansanat-pro')],
                    [
                        'key'       => 'home.hero',
                        'type'      => 'repeater',
                        'label'     => __('اسلایدها', 'erfansanat-pro'),
                        'add_label' => __('افزودن اسلاید', 'erfansanat-pro'),
                        'class'     => 'esp-field--full',
                        'depends'   => 'home.hero_enable',
                        'subfields' => [
                            ['key' => 'image', 'label' => __('تصویر', 'erfansanat-pro'), 'type' => 'media'],
                            ['key' => 'title', 'label' => __('عنوان', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'subtitle', 'label' => __('زیرعنوان', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'button_text', 'label' => __('متن دکمه', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'button_url', 'label' => __('لینک دکمه', 'erfansanat-pro'), 'type' => 'url'],
                        ],
                    ],
                    ['key' => 'home.hero_autoplay', 'type' => 'toggle', 'label' => __('پخش خودکار اسلایدر', 'erfansanat-pro'), 'depends' => 'home.hero_enable'],
                    ['key' => 'home.hero_loop', 'type' => 'toggle', 'label' => __('حلقه بی‌نهایت', 'erfansanat-pro'), 'depends' => 'home.hero_enable'],
                    ['key' => 'home.hero_delay', 'type' => 'number', 'label' => __('فاصله اسلایدها', 'erfansanat-pro'), 'min' => 2, 'max' => 15, 'suffix' => __('ثانیه', 'erfansanat-pro'), 'depends' => 'home.hero_enable'],
                ],
            ],
            [
                'title'  => __('درباره ما', 'erfansanat-pro'),
                'fields' => [
                    ['key' => 'home.about_enable', 'type' => 'toggle', 'label' => __('نمایش بخش درباره', 'erfansanat-pro')],
                    ['key' => 'home.about_title', 'type' => 'text', 'label' => __('عنوان', 'erfansanat-pro'), 'depends' => 'home.about_enable'],
                    ['key' => 'home.about_image', 'type' => 'media', 'label' => __('تصویر', 'erfansanat-pro'), 'depends' => 'home.about_enable'],
                    ['key' => 'home.about_text', 'type' => 'textarea', 'label' => __('متن', 'erfansanat-pro'), 'rows' => 6, 'class' => 'esp-field--full', 'depends' => 'home.about_enable'],
                ],
            ],
            [
                'title'  => __('محصولات و پروژه‌های صفحه اصلی', 'erfansanat-pro'),
                'fields' => [
                    ['key' => 'home.products_enable', 'type' => 'toggle', 'label' => __('نمایش محصولات منتخب', 'erfansanat-pro')],
                    ['key' => 'home.products_title', 'type' => 'text', 'label' => __('عنوان محصولات', 'erfansanat-pro'), 'depends' => 'home.products_enable'],
                    ['key' => 'home.products_count', 'type' => 'number', 'label' => __('تعداد محصولات', 'erfansanat-pro'), 'min' => 2, 'max' => 24, 'depends' => 'home.products_enable'],
                    ['key' => 'home.projects_enable', 'type' => 'toggle', 'label' => __('نمایش پروژه‌ها', 'erfansanat-pro')],
                    ['key' => 'home.projects_title', 'type' => 'text', 'label' => __('عنوان پروژه‌ها', 'erfansanat-pro'), 'depends' => 'home.projects_enable'],
                    ['key' => 'home.projects_count', 'type' => 'number', 'label' => __('تعداد پروژه‌ها', 'erfansanat-pro'), 'min' => 2, 'max' => 24, 'depends' => 'home.projects_enable'],
                    ['key' => 'home.blog_enable', 'type' => 'toggle', 'label' => __('نمایش مقالات', 'erfansanat-pro')],
                    ['key' => 'home.blog_title', 'type' => 'text', 'label' => __('عنوان مقالات', 'erfansanat-pro'), 'depends' => 'home.blog_enable'],
                    ['key' => 'home.blog_count', 'type' => 'number', 'label' => __('تعداد مقالات', 'erfansanat-pro'), 'min' => 1, 'max' => 12, 'depends' => 'home.blog_enable'],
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
                        'depends'   => 'home.stats_enable',
                        'subfields' => [
                            ['key' => 'number', 'label' => __('عدد', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'label', 'label' => __('برچسب', 'erfansanat-pro'), 'type' => 'text'],
                        ],
                    ],
                    ['key' => 'home.cta_enable', 'type' => 'toggle', 'label' => __('نمایش بنر فراخوان', 'erfansanat-pro')],
                    ['key' => 'home.cta_title', 'type' => 'text', 'label' => __('عنوان بنر', 'erfansanat-pro'), 'depends' => 'home.cta_enable'],
                    ['key' => 'home.cta_text', 'type' => 'textarea', 'label' => __('متن بنر', 'erfansanat-pro'), 'depends' => 'home.cta_enable'],
                    ['key' => 'home.cta_btn', 'type' => 'text', 'label' => __('متن دکمه', 'erfansanat-pro'), 'depends' => 'home.cta_enable'],
                    ['key' => 'home.cta_url', 'type' => 'url', 'label' => __('لینک دکمه', 'erfansanat-pro'), 'depends' => 'home.cta_enable'],
                    ['key' => 'home.brands_enable', 'type' => 'toggle', 'label' => __('نمایش لوگوی مشتریان', 'erfansanat-pro')],
                    ['key' => 'home.brands', 'type' => 'gallery', 'label' => __('لوگوها', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'home.brands_enable'],
                ],
            ],
            [
                'title'       => __('ویدئو، نظرات و گواهی‌ها', 'erfansanat-pro'),
                'description' => __('بخش‌های تکمیلی صفحه اصلی.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'home.video_enable', 'type' => 'toggle', 'label' => __('نمایش ویدئو معرفی', 'erfansanat-pro')],
                    ['key' => 'home.video_url', 'type' => 'url', 'label' => __('لینک ویدئو (آپارات / یوتیوب)', 'erfansanat-pro'), 'depends' => 'home.video_enable'],
                    ['key' => 'home.video_poster', 'type' => 'media', 'label' => __('کاور ویدئو', 'erfansanat-pro'), 'depends' => 'home.video_enable'],
                    ['key' => 'home.testimonials_enable', 'type' => 'toggle', 'label' => __('نظرات مشتریان', 'erfansanat-pro')],
                    [
                        'key'       => 'home.testimonials',
                        'type'      => 'repeater',
                        'label'     => __('نظرها', 'erfansanat-pro'),
                        'add_label' => __('افزودن نظر', 'erfansanat-pro'),
                        'class'     => 'esp-field--full',
                        'depends'   => 'home.testimonials_enable',
                        'subfields' => [
                            ['key' => 'name', 'label' => __('نام', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'role', 'label' => __('سمت / شرکت', 'erfansanat-pro'), 'type' => 'text'],
                            ['key' => 'text', 'label' => __('متن نظر', 'erfansanat-pro'), 'type' => 'textarea'],
                        ],
                    ],
                    ['key' => 'home.certificates_enable', 'type' => 'toggle', 'label' => __('گواهی‌ها و استانداردها', 'erfansanat-pro')],
                    ['key' => 'home.certificates', 'type' => 'gallery', 'label' => __('تصاویر گواهی', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'home.certificates_enable'],
                ],
            ],
            [
                'title'       => __('سکشن‌های پوسته‌ی رفرنس', 'erfansanat-pro'),
                'description' => __('کنترل نمایش بلوک‌های خانهٔ استاتیک‌میرور: دسته‌ها، خدمات، نقشه، تماس.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'home.categories_enable', 'type' => 'toggle', 'label' => __('نمایش دسته‌بندی محصولات', 'erfansanat-pro')],
                    ['key' => 'home.categories_title', 'type' => 'text', 'label' => __('عنوان دسته‌ها', 'erfansanat-pro'), 'depends' => 'home.categories_enable'],
                    ['key' => 'home.categories_count', 'type' => 'number', 'label' => __('تعداد دسته', 'erfansanat-pro'), 'min' => 2, 'max' => 16, 'depends' => 'home.categories_enable'],
                    ['key' => 'home.services_enable', 'type' => 'toggle', 'label' => __('نمایش خدمات در خانه', 'erfansanat-pro')],
                    ['key' => 'home.services_title', 'type' => 'text', 'label' => __('عنوان خدمات', 'erfansanat-pro'), 'depends' => 'home.services_enable'],
                    ['key' => 'home.map_enable', 'type' => 'toggle', 'label' => __('نمایش نقشه ایران پروژه‌ها', 'erfansanat-pro')],
                    ['key' => 'home.contact_enable', 'type' => 'toggle', 'label' => __('نمایش بلوک تماس خانه', 'erfansanat-pro')],
                    ['key' => 'home.contact_title', 'type' => 'text', 'label' => __('عنوان بلوک تماس', 'erfansanat-pro'), 'depends' => 'home.contact_enable'],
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
                    ['key' => 'shop.catalog_mode', 'type' => 'toggle', 'label' => __('حالت کاتالوگ (فقط نمایش، بدون خرید)', 'erfansanat-pro'), 'help' => __('همه محصولات را استعلام‌فقط می‌کند و سبد را مخفی می‌کند. روی حالت فروش زیر اولویت دارد.', 'erfansanat-pro')],
                    [
                        'key'     => 'shop.commerce_mode',
                        'type'    => 'select',
                        'label'   => __('حالت فروش محصولات', 'erfansanat-pro'),
                        'help'    => __('پیش‌فرض استعلام (پوسته قفل‌شده). خرید آنلاین یا ترکیبی را از اینجا روشن کنید. در حالت ترکیبی، هر محصول در ویرایش محصول جدا تنظیم می‌شود.', 'erfansanat-pro'),
                        'choices' => [
                            'inquiry'  => __('فقط استعلام قیمت', 'erfansanat-pro'),
                            'purchase' => __('خرید آنلاین برای همه', 'erfansanat-pro'),
                            'mixed'    => __('ترکیبی — هر محصول جدا', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'shop.inquiry_enable', 'type' => 'toggle', 'label' => __('دکمه استعلام در حلقه ووکامرس', 'erfansanat-pro'), 'help' => __('روی قالب تک‌محصول زنده همیشه برای محصولات استعلام‌فقط نمایش داده می‌شود.', 'erfansanat-pro')],
                    ['key' => 'shop.inquiry_text', 'type' => 'text', 'label' => __('متن دکمه استعلام', 'erfansanat-pro')],
                    ['key' => 'shop.products_per_page', 'type' => 'number', 'label' => __('تعداد در هر صفحه', 'erfansanat-pro'), 'min' => 4, 'max' => 48],
                    ['key' => 'shop.columns', 'type' => 'number', 'label' => __('تعداد ستون شبکه', 'erfansanat-pro'), 'min' => 2, 'max' => 5],
                    ['key' => 'shop.sidebar', 'type' => 'toggle', 'label' => __('سایدبار فیلتر در فروشگاه', 'erfansanat-pro')],
                    ['key' => 'shop.related_count', 'type' => 'number', 'label' => __('تعداد محصولات مرتبط', 'erfansanat-pro'), 'min' => 2, 'max' => 12],
                    ['key' => 'shop.related_title', 'type' => 'text', 'label' => __('عنوان محصولات مرتبط', 'erfansanat-pro')],
                    ['key' => 'shop.sale_badge_text', 'type' => 'text', 'label' => __('متن نشان فروش ویژه', 'erfansanat-pro')],
                    ['key' => 'shop.sale_badge', 'type' => 'toggle', 'label' => __('نشان «فروش ویژه» روی محصول', 'erfansanat-pro'), 'help' => __('اگر در ویرایش محصول گزینه فروش ویژه روشن باشد.', 'erfansanat-pro')],
                    ['key' => 'shop.swatches_enable', 'type' => 'toggle', 'label' => __('نمونه رنگی متغیرها', 'erfansanat-pro'), 'help' => __('به‌جای دراپ‌داون، رنگ/ویژگی به‌صورت دکمه نمایش داده می‌شود.', 'erfansanat-pro')],
                    ['key' => 'shop.chip_filters', 'type' => 'toggle', 'label' => __('فیلتر چیپ دسته‌ها بدون رفرش کامل', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. آرشیو فروشگاه را با حلقه وردپرس و چیپ دسته جایگزین می‌کند.', 'erfansanat-pro')],
                    ['key' => 'shop.quote_catalog', 'type' => 'toggle', 'label' => __('دکمه استعلام به‌جای سبد در حالت کاتالوگ', 'erfansanat-pro'), 'depends' => 'shop.catalog_mode', 'help' => __('پیش‌فرض خاموش. روی کارت محصول دکمه استعلام می‌گذارد.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('صفحه محصول', 'erfansanat-pro'),
                'description' => __('نمایش فیلدهای بومی محصول و تب‌ها (جایگزین JetTabs).', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'shop.show_sku', 'type' => 'toggle', 'label' => __('نمایش SKU', 'erfansanat-pro')],
                    ['key' => 'shop.show_subtitle', 'type' => 'toggle', 'label' => __('نمایش زیرعنوان محصول', 'erfansanat-pro')],
                    ['key' => 'shop.show_english_title', 'type' => 'toggle', 'label' => __('نمایش عنوان انگلیسی', 'erfansanat-pro')],
                    ['key' => 'shop.show_ids', 'type' => 'toggle', 'label' => __('شناسه‌های GS1 / ملی / HS / ISIC / CPC', 'erfansanat-pro')],
                    ['key' => 'shop.show_specs', 'type' => 'toggle', 'label' => __('جدول مشخصات فنی', 'erfansanat-pro')],
                    ['key' => 'shop.show_catalog_btn', 'type' => 'toggle', 'label' => __('دکمه دانلود کاتالوگ', 'erfansanat-pro')],
                    ['key' => 'shop.show_related_projects', 'type' => 'toggle', 'label' => __('پروژه‌های مرتبط', 'erfansanat-pro')],
                    ['key' => 'shop.show_features', 'type' => 'toggle', 'label' => __('تب ویژگی‌ها', 'erfansanat-pro')],
                    ['key' => 'shop.show_usage', 'type' => 'toggle', 'label' => __('تب موارد مصرف', 'erfansanat-pro')],
                    ['key' => 'shop.show_faq', 'type' => 'toggle', 'label' => __('تب سؤالات متداول', 'erfansanat-pro')],
                    ['key' => 'shop.show_share', 'type' => 'toggle', 'label' => __('دکمه‌های اشتراک‌گذاری', 'erfansanat-pro')],
                    ['key' => 'shop.sticky_cart', 'type' => 'toggle', 'label' => __('نوار خرید چسبان پایین صفحه محصول', 'erfansanat-pro')],
                    [
                        'key'     => 'shop.thumbs_position',
                        'type'    => 'select',
                        'label'   => __('جایگاه تصاویر بندانگشتی', 'erfansanat-pro'),
                        'choices' => [
                            'bottom' => __('پایین', 'erfansanat-pro'),
                            'right'  => __('کنار (سمت راست در RTL)', 'erfansanat-pro'),
                        ],
                    ],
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
                    ['key' => 'shop.qty_buttons', 'type' => 'toggle', 'label' => __('دکمه‌های +/− تعداد', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('کارت محصول، موجودی و متن‌ها', 'erfansanat-pro'),
                'description' => __('نمایش کارت آرشیو، موجودی، استعلام و یادداشت ارسال.', 'erfansanat-pro'),
                'fields'      => [
                    [
                        'key'     => 'shop.card_style',
                        'type'    => 'select',
                        'label'   => __('سبک کارت محصول', 'erfansanat-pro'),
                        'help'    => __('پیش‌فرض «روشن» کارت پوستهٔ رفرنس است. فشرده یا تحریریه آرشیو را با حلقهٔ زنده محصولات نشان می‌دهد.', 'erfansanat-pro'),
                        'choices' => [
                            'light'      => __('روشن (پوسته فعلی)', 'erfansanat-pro'),
                            'compact'    => __('فشرده افقی', 'erfansanat-pro'),
                            'editorial'  => __('تحریریه', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'shop.empty_text', 'type' => 'text', 'label' => __('متن خالی بودن آرشیو', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    [
                        'key'     => 'shop.sort_default',
                        'type'    => 'select',
                        'label'   => __('مرتب‌سازی پیش‌فرض', 'erfansanat-pro'),
                        'choices' => [
                            'menu_order' => __('چیدمان فروشگاه', 'erfansanat-pro'),
                            'date'       => __('جدیدترین', 'erfansanat-pro'),
                            'popularity' => __('پرفروش', 'erfansanat-pro'),
                            'price'      => __('ارزان‌ترین', 'erfansanat-pro'),
                            'price-desc' => __('گران‌ترین', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'shop.show_result_count', 'type' => 'toggle', 'label' => __('نمایش تعداد نتایج', 'erfansanat-pro')],
                    ['key' => 'shop.show_toolbar', 'type' => 'toggle', 'label' => __('نوار ابزار آرشیو (مرتب‌سازی)', 'erfansanat-pro')],
                    ['key' => 'shop.hide_out_of_stock', 'type' => 'toggle', 'label' => __('مخفی کردن ناموجودها', 'erfansanat-pro')],
                    ['key' => 'shop.card_show_sku', 'type' => 'toggle', 'label' => __('SKU روی کارت', 'erfansanat-pro')],
                    ['key' => 'shop.card_show_english', 'type' => 'toggle', 'label' => __('عنوان انگلیسی روی کارت', 'erfansanat-pro')],
                    ['key' => 'shop.sold_out_text', 'type' => 'text', 'label' => __('متن ناموجود', 'erfansanat-pro')],
                    ['key' => 'shop.price_suffix', 'type' => 'text', 'label' => __('پسوند قیمت', 'erfansanat-pro'), 'placeholder' => __('مثلاً + ارزش افزوده', 'erfansanat-pro')],
                    ['key' => 'shop.inquiry_url', 'type' => 'url', 'label' => __('لینک صفحه استعلام', 'erfansanat-pro')],
                    ['key' => 'shop.warranty_text', 'type' => 'text', 'label' => __('متن گارانتی زیر قیمت', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'shop.shipping_note', 'type' => 'text', 'label' => __('یادداشت ارسال', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'shop.related_projects_count', 'type' => 'number', 'label' => __('تعداد پروژه‌های مرتبط محصول', 'erfansanat-pro'), 'min' => 1, 'max' => 12],
                    ['key' => 'shop.show_stock', 'type' => 'toggle', 'label' => __('نمایش وضعیت موجودی', 'erfansanat-pro')],
                    ['key' => 'shop.new_days', 'type' => 'number', 'label' => __('نشان «جدید» تا چند روز پس از انتشار', 'erfansanat-pro'), 'min' => 0, 'max' => 90, 'help' => __('۰ یعنی نشان جدید خاموش است.', 'erfansanat-pro')],
                    ['key' => 'shop.tax_note', 'type' => 'text', 'label' => __('یادداشت مالیات زیر قیمت', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    [
                        'key'     => 'shop.tabs_default',
                        'type'    => 'select',
                        'label'   => __('تب پیش‌فرض صفحه محصول', 'erfansanat-pro'),
                        'choices' => [
                            'description' => __('توضیحات', 'erfansanat-pro'),
                            'specs'       => __('مشخصات', 'erfansanat-pro'),
                            'faq'         => __('سؤالات', 'erfansanat-pro'),
                            'usage'       => __('موارد مصرف', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'shop.quick_view', 'type' => 'toggle', 'label' => __('پیش‌نمایش سریع محصول', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. دکمه روی کارت، مودال خلاصه محصول را باز می‌کند.', 'erfansanat-pro')],
                    ['key' => 'shop.compare', 'type' => 'toggle', 'label' => __('مقایسه حداکثر ۳ محصول', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. انتخاب‌ها در مرورگر ذخیره می‌شوند.', 'erfansanat-pro')],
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
                    ['key' => 'projects.show_filters', 'type' => 'toggle', 'label' => __('نمایش فیلترهای آرشیو', 'erfansanat-pro')],
                    ['key' => 'projects.filter_type', 'type' => 'toggle', 'label' => __('فیلتر نوع پروژه', 'erfansanat-pro'), 'depends' => 'projects.show_filters'],
                    ['key' => 'projects.filter_city', 'type' => 'toggle', 'label' => __('فیلتر محل / شهر', 'erfansanat-pro'), 'depends' => 'projects.show_filters'],
                    ['key' => 'projects.show_related_products', 'type' => 'toggle', 'label' => __('محصولات مرتبط در تک‌پروژه', 'erfansanat-pro')],
                    ['key' => 'projects.related_title', 'type' => 'text', 'label' => __('عنوان محصولات مرتبط', 'erfansanat-pro'), 'depends' => 'projects.show_related_products'],
                    ['key' => 'projects.columns', 'type' => 'number', 'label' => __('تعداد ستون آرشیو', 'erfansanat-pro'), 'min' => 2, 'max' => 4],
                    ['key' => 'projects.show_finish_time', 'type' => 'toggle', 'label' => __('نمایش زمان اتمام', 'erfansanat-pro')],
                    ['key' => 'projects.show_gallery', 'type' => 'toggle', 'label' => __('گالری تصاویر پروژه', 'erfansanat-pro')],
                    ['key' => 'projects.show_share', 'type' => 'toggle', 'label' => __('اشتراک‌گذاری پروژه', 'erfansanat-pro')],
                    ['key' => 'projects.show_views', 'type' => 'toggle', 'label' => __('نمایش تعداد بازدید روی کارت', 'erfansanat-pro')],
                    ['key' => 'projects.hero_title', 'type' => 'text', 'label' => __('عنوان بالای آرشیو', 'erfansanat-pro')],
                    ['key' => 'projects.empty_text', 'type' => 'text', 'label' => __('متن خالی بودن آرشیو', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    [
                        'key'     => 'projects.card_style',
                        'type'    => 'select',
                        'label'   => __('سبک کارت پروژه', 'erfansanat-pro'),
                        'help'    => __('پیش‌فرض «روشن» کارت پوستهٔ رفرنس است. فشرده یا تحریریه آرشیو را با حلقهٔ زنده پروژه‌ها نشان می‌دهد.', 'erfansanat-pro'),
                        'choices' => [
                            'light'      => __('روشن (پوسته فعلی)', 'erfansanat-pro'),
                            'compact'    => __('فشرده افقی', 'erfansanat-pro'),
                            'editorial'  => __('تحریریه', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'projects.show_city', 'type' => 'toggle', 'label' => __('نمایش شهر روی کارت', 'erfansanat-pro')],
                    ['key' => 'projects.show_type', 'type' => 'toggle', 'label' => __('نمایش نوع پروژه روی کارت', 'erfansanat-pro')],
                    ['key' => 'projects.related_count', 'type' => 'number', 'label' => __('تعداد محصولات مرتبط پروژه', 'erfansanat-pro'), 'min' => 1, 'max' => 12],
                    ['key' => 'projects.card_show_year', 'type' => 'toggle', 'label' => __('نمایش سال اجرا روی کارت', 'erfansanat-pro')],
                    ['key' => 'projects.excerpt_length', 'type' => 'number', 'label' => __('طول خلاصه کارت', 'erfansanat-pro'), 'min' => 8, 'max' => 80, 'suffix' => __('کلمه', 'erfansanat-pro')],
                    ['key' => 'projects.filter_search', 'type' => 'toggle', 'label' => __('جستجوی متنی داخل فیلتر آرشیو', 'erfansanat-pro')],
                    ['key' => 'projects.chip_filters', 'type' => 'toggle', 'label' => __('فیلتر چیپ نوع/شهر بدون رفرش کامل', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. آرشیو پروژه‌ها را با حلقه وردپرس جایگزین می‌کند.', 'erfansanat-pro')],
                    ['key' => 'projects.map', 'type' => 'toggle', 'label' => __('نقشه شهرهای پروژه', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. شهرهای تاکسونومی city را روی نقشه ساده ایران نشان می‌دهد.', 'erfansanat-pro')],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function pages(): array
    {
        return [
            [
                'title'       => __('بلاگ', 'erfansanat-pro'),
                'description' => __('آرشیو مقالات و صفحه تک‌مطلب.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'blog.per_page', 'type' => 'number', 'label' => __('تعداد در هر صفحه', 'erfansanat-pro'), 'min' => 3, 'max' => 24],
                    [
                        'key'     => 'blog.layout',
                        'type'    => 'select',
                        'label'   => __('چیدمان', 'erfansanat-pro'),
                        'choices' => [
                            'grid' => __('شبکه‌ای', 'erfansanat-pro'),
                            'list' => __('فهرستی', 'erfansanat-pro'),
                        ],
                    ],
                    ['key' => 'blog.sidebar', 'type' => 'toggle', 'label' => __('سایدبار بلاگ', 'erfansanat-pro')],
                    ['key' => 'blog.live_archive', 'type' => 'toggle', 'label' => __('آرشیو زنده نوشته‌ها', 'erfansanat-pro'), 'help' => __('پیش‌فرض خاموش. به‌جای فرگمنت HTML ثابت، حلقه وردپرس چاپ می‌شود.', 'erfansanat-pro')],
                    ['key' => 'blog.show_date', 'type' => 'toggle', 'label' => __('نمایش تاریخ', 'erfansanat-pro')],
                    ['key' => 'blog.show_author', 'type' => 'toggle', 'label' => __('نمایش نویسنده', 'erfansanat-pro')],
                    ['key' => 'blog.show_views', 'type' => 'toggle', 'label' => __('نمایش بازدید', 'erfansanat-pro')],
                    ['key' => 'blog.related', 'type' => 'toggle', 'label' => __('مطالب مرتبط در تک‌مقاله', 'erfansanat-pro')],
                    ['key' => 'blog.related_count', 'type' => 'number', 'label' => __('تعداد مطالب مرتبط', 'erfansanat-pro'), 'min' => 2, 'max' => 8, 'depends' => 'blog.related'],
                    ['key' => 'blog.excerpt_length', 'type' => 'number', 'label' => __('طول خلاصه', 'erfansanat-pro'), 'min' => 8, 'max' => 80, 'suffix' => __('کلمه', 'erfansanat-pro')],
                    ['key' => 'blog.columns', 'type' => 'number', 'label' => __('تعداد ستون شبکه', 'erfansanat-pro'), 'min' => 2, 'max' => 4],
                    ['key' => 'blog.show_category', 'type' => 'toggle', 'label' => __('نمایش دسته روی کارت', 'erfansanat-pro')],
                    ['key' => 'blog.show_excerpt', 'type' => 'toggle', 'label' => __('نمایش خلاصه', 'erfansanat-pro')],
                    ['key' => 'blog.show_comments', 'type' => 'toggle', 'label' => __('نمایش تعداد دیدگاه', 'erfansanat-pro')],
                    ['key' => 'blog.empty_text', 'type' => 'text', 'label' => __('متن آرشیو خالی', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'blog.reading_time', 'type' => 'toggle', 'label' => __('زمان مطالعه تقریبی', 'erfansanat-pro')],
                    ['key' => 'blog.show_tags', 'type' => 'toggle', 'label' => __('نمایش برچسب‌ها در مطلب', 'erfansanat-pro')],
                    ['key' => 'blog.share', 'type' => 'toggle', 'label' => __('دکمه‌های اشتراک مطلب', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('جستجو', 'erfansanat-pro'),
                'description' => __('جایگزین JetSearch. محدوده و متن جعبه جستجو.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'search.placeholder', 'type' => 'text', 'label' => __('متن راهنمای جستجو', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'search.ajax', 'type' => 'toggle', 'label' => __('جستجوی زنده (بدون رفرش)', 'erfansanat-pro')],
                    ['key' => 'search.in_products', 'type' => 'toggle', 'label' => __('جستجو در محصولات', 'erfansanat-pro')],
                    ['key' => 'search.in_projects', 'type' => 'toggle', 'label' => __('جستجو در پروژه‌ها', 'erfansanat-pro')],
                    ['key' => 'search.in_posts', 'type' => 'toggle', 'label' => __('جستجو در مقالات', 'erfansanat-pro')],
                    ['key' => 'search.in_pages', 'type' => 'toggle', 'label' => __('جستجو در برگه‌ها', 'erfansanat-pro')],
                    ['key' => 'search.min_chars', 'type' => 'number', 'label' => __('حداقل نویسه برای جستجوی زنده', 'erfansanat-pro'), 'min' => 1, 'max' => 6],
                    ['key' => 'search.max_results', 'type' => 'number', 'label' => __('حداکثر نتایج زنده', 'erfansanat-pro'), 'min' => 3, 'max' => 20],
                    ['key' => 'search.empty_text', 'type' => 'text', 'label' => __('متن نتیجه خالی', 'erfansanat-pro')],
                    ['key' => 'search.delay_ms', 'type' => 'number', 'label' => __('تأخیر جستجوی زنده', 'erfansanat-pro'), 'min' => 80, 'max' => 1200, 'suffix' => 'ms'],
                ],
            ],
            [
                'title'       => __('۴۰۴ و تماس', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'pages.404_title', 'type' => 'text', 'label' => __('عنوان صفحه ۴۰۴', 'erfansanat-pro')],
                    ['key' => 'pages.404_text', 'type' => 'textarea', 'label' => __('متن ۴۰۴', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.404_btn', 'type' => 'text', 'label' => __('متن دکمه بازگشت', 'erfansanat-pro')],
                    ['key' => 'pages.contact_title', 'type' => 'text', 'label' => __('عنوان صفحه تماس', 'erfansanat-pro')],
                    ['key' => 'pages.404_image', 'type' => 'media', 'label' => __('تصویر صفحه ۴۰۴', 'erfansanat-pro')],
                    ['key' => 'pages.404_show_search', 'type' => 'toggle', 'label' => __('فرم جستجو در ۴۰۴', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('درباره، خدمات، FAQ، مجوز و استخدام', 'erfansanat-pro'),
                'description' => __('تیتر و مقدمهٔ صفحات سازمانی که در رفرنس استاتیک وجود دارند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'pages.about_title', 'type' => 'text', 'label' => __('عنوان درباره ما', 'erfansanat-pro')],
                    ['key' => 'pages.about_intro', 'type' => 'textarea', 'label' => __('مقدمه درباره ما', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.services_title', 'type' => 'text', 'label' => __('عنوان خدمات', 'erfansanat-pro')],
                    ['key' => 'pages.services_intro', 'type' => 'textarea', 'label' => __('مقدمه خدمات', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.faq_title', 'type' => 'text', 'label' => __('عنوان FAQ', 'erfansanat-pro')],
                    ['key' => 'pages.faq_intro', 'type' => 'textarea', 'label' => __('مقدمه FAQ', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.faq_cta', 'type' => 'text', 'label' => __('فراخوان انتهای FAQ', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.licenses_title', 'type' => 'text', 'label' => __('عنوان مجوزها', 'erfansanat-pro')],
                    ['key' => 'pages.recruitment_title', 'type' => 'text', 'label' => __('عنوان استخدام', 'erfansanat-pro')],
                    ['key' => 'pages.recruitment_email', 'type' => 'text', 'label' => __('ایمیل رزومه', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'email'],
                    ['key' => 'pages.contact_show_form', 'type' => 'toggle', 'label' => __('نمایش فرم تماس', 'erfansanat-pro')],
                    ['key' => 'pages.contact_show_map', 'type' => 'toggle', 'label' => __('نمایش نقشه در تماس', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('اطلاع کوکی و صفحات قانونی', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'legal.cookie_enable', 'type' => 'toggle', 'label' => __('نمایش نوار رضایت کوکی', 'erfansanat-pro')],
                    ['key' => 'legal.cookie_text', 'type' => 'textarea', 'label' => __('متن نوار', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'legal.cookie_enable'],
                    ['key' => 'legal.cookie_btn', 'type' => 'text', 'label' => __('متن دکمه تأیید', 'erfansanat-pro'), 'depends' => 'legal.cookie_enable'],
                    ['key' => 'legal.cookie_url', 'type' => 'url', 'label' => __('لینک سیاست کوکی', 'erfansanat-pro'), 'depends' => 'legal.cookie_enable'],
                    ['key' => 'legal.privacy_url', 'type' => 'url', 'label' => __('لینک حریم خصوصی', 'erfansanat-pro')],
                    ['key' => 'legal.terms_url', 'type' => 'url', 'label' => __('لینک شرایط استفاده', 'erfansanat-pro')],
                    ['key' => 'legal.refund_url', 'type' => 'url', 'label' => __('لینک بازگشت کالا', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('حساب کاربری', 'erfansanat-pro'),
                'description' => __('ورود، ثبت‌نام و داشبورد حساب ووکامرس. روی اسکین رفرنس اثر نمی‌گذارد.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'pages.account_title', 'type' => 'text', 'label' => __('عنوان حساب کاربری', 'erfansanat-pro')],
                    ['key' => 'pages.account_intro', 'type' => 'textarea', 'label' => __('مقدمه حساب کاربری', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'account.enable_register', 'type' => 'toggle', 'label' => __('ثبت‌نام در صفحه حساب', 'erfansanat-pro'), 'help' => __('فرم ثبت‌نام کنار ورود در برگه حساب ووکامرس.', 'erfansanat-pro')],
                    ['key' => 'account.login_title', 'type' => 'text', 'label' => __('عنوان فرم ورود', 'erfansanat-pro')],
                    ['key' => 'account.register_title', 'type' => 'text', 'label' => __('عنوان فرم ثبت‌نام', 'erfansanat-pro'), 'depends' => 'account.enable_register'],
                    ['key' => 'account.register_note', 'type' => 'textarea', 'label' => __('یادداشت زیر ثبت‌نام', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'account.enable_register'],
                    ['key' => 'account.dashboard_stats', 'type' => 'toggle', 'label' => __('آمار سفارش در داشبورد حساب', 'erfansanat-pro')],
                    ['key' => 'account.show_inquiries', 'type' => 'toggle', 'label' => __('منوی استعلام‌ها در حساب', 'erfansanat-pro')],
                    ['key' => 'account.inquiries_intro', 'type' => 'textarea', 'label' => __('مقدمه صفحه استعلام‌ها', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'account.show_inquiries'],
                ],
            ],
            [
                'title'       => __('سبد و تسویه', 'erfansanat-pro'),
                'description' => __('یادداشت بالای سبد و تسویه. روی اسکین رفرنس اثر نمی‌گذارد مگر فیلد پر شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'pages.cart_note', 'type' => 'textarea', 'label' => __('یادداشت سبد خرید', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.checkout_note', 'type' => 'textarea', 'label' => __('یادداشت تسویه حساب', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                    ['key' => 'pages.refund_title', 'type' => 'text', 'label' => __('عنوان بازگشت کالا', 'erfansanat-pro')],
                    ['key' => 'pages.refund_intro', 'type' => 'textarea', 'label' => __('مقدمه بازگشت کالا', 'erfansanat-pro'), 'class' => 'esp-field--full'],
                ],
            ],
            [
                'title'       => __('لندینگ', 'erfansanat-pro'),
                'description' => __('قالب برگه لندینگ (template-landing.php).', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'pages.landing_title', 'type' => 'text', 'label' => __('عنوان لندینگ', 'erfansanat-pro')],
                    ['key' => 'pages.landing_cta', 'type' => 'text', 'label' => __('متن دکمه لندینگ', 'erfansanat-pro')],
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
                    ['key' => 'hreflang.show_switcher', 'type' => 'toggle', 'label' => __('نمایش تعویض زبان در فرانت', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('شبکه‌های اجتماعی و داده ساخت‌یافته', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'seo.og_image', 'type' => 'media', 'label' => __('تصویر پیش‌فرض اشتراک (Open Graph)', 'erfansanat-pro'), 'help' => __('اگر صفحه تصویر شاخص نداشته باشد.', 'erfansanat-pro')],
                    ['key' => 'seo.jsonld', 'type' => 'toggle', 'label' => __('JSON-LD سازمان (نام، لوگو، تلفن، آدرس)', 'erfansanat-pro')],
                    ['key' => 'views.show_on_front', 'type' => 'toggle', 'label' => __('نمایش عدد بازدید در فرانت', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('شمارنده بازدید', 'erfansanat-pro'),
                'description' => __('کلیدهای number-viewc و number2-viewc. ربات‌ها شمرده نمی‌شوند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'views.enable', 'type' => 'toggle', 'label' => __('فعال بودن شمارنده', 'erfansanat-pro')],
                    ['key' => 'views.count_admins', 'type' => 'toggle', 'label' => __('شمردن بازدید مدیران', 'erfansanat-pro')],
                    ['key' => 'views.count_terms', 'type' => 'toggle', 'label' => __('شمردن آرشیو دسته‌ها و تاکسونومی‌ها', 'erfansanat-pro')],
                    ['key' => 'views.cookie_hours', 'type' => 'number', 'label' => __('فاصله بازدید یکتا', 'erfansanat-pro'), 'min' => 1, 'max' => 168, 'suffix' => __('ساعت', 'erfansanat-pro'), 'help' => __('در این بازه، رفرش صفحه دوباره شمرده نمی‌شود.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('عنوان، ایندکس و دادهٔ مکانی', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'seo.title_suffix', 'type' => 'text', 'label' => __('پسوند عنوان مرورگر', 'erfansanat-pro'), 'placeholder' => '| عرفان صنعت'],
                    ['key' => 'seo.og_title', 'type' => 'text', 'label' => __('عنوان پیش‌فرض Open Graph', 'erfansanat-pro')],
                    ['key' => 'seo.twitter_site', 'type' => 'text', 'label' => __('آیدی توییتر / X سایت', 'erfansanat-pro'), 'placeholder' => '@erfansanat', 'dir' => 'ltr'],
                    ['key' => 'seo.noindex_search', 'type' => 'toggle', 'label' => __('noindex نتایج جستجو', 'erfansanat-pro')],
                    ['key' => 'seo.breadcrumbs', 'type' => 'toggle', 'label' => __('نشان‌دادن مسیر صفحه (breadcrumb)', 'erfansanat-pro')],
                    ['key' => 'seo.geo_region', 'type' => 'text', 'label' => __('کد منطقه geo.region', 'erfansanat-pro'), 'placeholder' => 'IR-ES', 'dir' => 'ltr'],
                    ['key' => 'seo.geo_placename', 'type' => 'text', 'label' => __('نام مکان geo.placename', 'erfansanat-pro')],
                    [
                        'key'     => 'seo.schema_type',
                        'type'    => 'select',
                        'label'   => __('نوع JSON-LD سازمان', 'erfansanat-pro'),
                        'choices' => [
                            'organization'  => __('Organization', 'erfansanat-pro'),
                            'localbusiness' => __('LocalBusiness', 'erfansanat-pro'),
                        ],
                    ],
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
                'title'       => __('پالت رنگ زمردی', 'erfansanat-pro'),
                'description' => __('متناسب با اسکین static-mirror. به‌صورت CSS Variable روی قالب‌های PHP اعمال می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'appearance.primary', 'type' => 'color', 'label' => __('زمردی اصلی', 'erfansanat-pro'), 'default' => '#00b140', 'css_var' => '--esp-gold'],
                    ['key' => 'appearance.primary_dark', 'type' => 'color', 'label' => __('زمردی تیره', 'erfansanat-pro'), 'default' => '#007d2d', 'css_var' => '--esp-gold-dark'],
                    ['key' => 'appearance.ink', 'type' => 'color', 'label' => __('رنگ متن', 'erfansanat-pro'), 'default' => '#16181d', 'css_var' => '--esp-ink'],
                    ['key' => 'appearance.muted', 'type' => 'color', 'label' => __('متن ثانویه', 'erfansanat-pro'), 'default' => '#6b7280', 'css_var' => '--esp-muted'],
                    ['key' => 'appearance.bg', 'type' => 'color', 'label' => __('پس‌زمینه', 'erfansanat-pro'), 'default' => '#f7f4ee', 'css_var' => '--esp-bg'],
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
            [
                'title'       => __('چیدمان', 'erfansanat-pro'),
                'description' => __('عرض محتوا، گردی گوشه‌ها و ارتفاع لوگو روی کل فرانت اعمال می‌شود.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'appearance.container', 'type' => 'number', 'label' => __('حداکثر عرض محتوا', 'erfansanat-pro'), 'min' => 960, 'max' => 1600, 'suffix' => 'px'],
                    ['key' => 'appearance.radius', 'type' => 'number', 'label' => __('گردی گوشه دکمه‌ها و کارت‌ها', 'erfansanat-pro'), 'min' => 0, 'max' => 28, 'suffix' => 'px'],
                    ['key' => 'appearance.logo_height', 'type' => 'number', 'label' => __('ارتفاع لوگو در هدر', 'erfansanat-pro'), 'min' => 28, 'max' => 96, 'suffix' => 'px'],
                    ['key' => 'appearance.font_size', 'type' => 'number', 'label' => __('اندازه پایه فونت', 'erfansanat-pro'), 'min' => 14, 'max' => 20, 'suffix' => 'px'],
                    ['key' => 'appearance.heading_weight', 'type' => 'number', 'label' => __('وزن تیترها', 'erfansanat-pro'), 'min' => 500, 'max' => 900],
                    ['key' => 'appearance.button_radius', 'type' => 'number', 'label' => __('گردی دکمه‌ها', 'erfansanat-pro'), 'min' => 0, 'max' => 28, 'suffix' => 'px'],
                    ['key' => 'appearance.card_radius', 'type' => 'number', 'label' => __('گردی کارت‌ها', 'erfansanat-pro'), 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    ['key' => 'appearance.selection', 'type' => 'color', 'label' => __('رنگ انتخاب متن', 'erfansanat-pro'), 'default' => '#00b140'],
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
                    ['key' => 'optimizer.heartbeat', 'type' => 'toggle', 'label' => __('کاهش Heartbeat وردپرس در فرانت', 'erfansanat-pro')],
                    ['key' => 'optimizer.comments_css', 'type' => 'toggle', 'label' => __('حذف استایل دیدگاه‌ها وقتی بسته است', 'erfansanat-pro')],
                    ['key' => 'optimizer.lazy_iframes', 'type' => 'toggle', 'label' => __('lazy روی iframe نقشه/ویدئو', 'erfansanat-pro')],
                    ['key' => 'optimizer.jquery_front', 'type' => 'toggle', 'label' => __('حذف jQuery از فرانت اگر ووکامرس لازم نداشت', 'erfansanat-pro')],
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
                    ['key' => 'scripts.gtm_id', 'type' => 'text', 'label' => __('شناسه Google Tag Manager', 'erfansanat-pro'), 'placeholder' => 'GTM-XXXXXXX', 'dir' => 'ltr', 'help' => __('فقط شناسه؛ قالب اسکریپت استاندارد را خودش تزریق می‌کند.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('کد سفارشی', 'erfansanat-pro'),
                'description' => __('فقط مدیران قالب. اسکریپت‌ها بدون فیلتر HTML ذخیره می‌شوند.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'scripts.head', 'type' => 'code', 'label' => __('قبل از </head>', 'erfansanat-pro'), 'rows' => 8, 'class' => 'esp-field--full'],
                    ['key' => 'scripts.body', 'type' => 'code', 'label' => __('بعد از <body>', 'erfansanat-pro'), 'rows' => 6, 'class' => 'esp-field--full'],
                    ['key' => 'scripts.footer', 'type' => 'code', 'label' => __('قبل از </body>', 'erfansanat-pro'), 'rows' => 8, 'class' => 'esp-field--full'],
                    ['key' => 'scripts.custom_css', 'type' => 'code', 'label' => __('CSS سفارشی فرانت', 'erfansanat-pro'), 'rows' => 10, 'class' => 'esp-field--full', 'help' => __('بدون تگ style؛ مستقیم در head تزریق می‌شود.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('آنالیتیکس و پیکسل', 'erfansanat-pro'),
                'description' => __('اگر GTM پر باشد معمولاً به این‌ها نیاز نیست. خالی بماند اگر از تگ‌منیجر استفاده می‌کنید.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'scripts.ga4_id', 'type' => 'text', 'label' => __('شناسه GA4', 'erfansanat-pro'), 'placeholder' => 'G-XXXXXXXX', 'dir' => 'ltr'],
                    ['key' => 'scripts.meta_pixel', 'type' => 'text', 'label' => __('Meta Pixel ID', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'scripts.clarity_id', 'type' => 'text', 'label' => __('Microsoft Clarity ID', 'erfansanat-pro'), 'dir' => 'ltr'],
                    ['key' => 'scripts.hotjar_id', 'type' => 'text', 'label' => __('Hotjar Site ID', 'erfansanat-pro'), 'dir' => 'ltr'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function tools(): array
    {
        return [
            [
                'title'       => __('حالت تعمیر', 'erfansanat-pro'),
                'description' => __('بازدیدکنندگان سایت را نمی‌بینند؛ مدیران با دسترسی قالب وارد می‌شوند. پیش‌فرض خاموش.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'maintenance.enable', 'type' => 'toggle', 'label' => __('فعال بودن حالت تعمیر', 'erfansanat-pro')],
                    ['key' => 'maintenance.title', 'type' => 'text', 'label' => __('عنوان', 'erfansanat-pro'), 'depends' => 'maintenance.enable'],
                    ['key' => 'maintenance.text', 'type' => 'textarea', 'label' => __('متن', 'erfansanat-pro'), 'class' => 'esp-field--full', 'depends' => 'maintenance.enable'],
                    ['key' => 'maintenance.button', 'type' => 'text', 'label' => __('متن دکمه تماس', 'erfansanat-pro'), 'depends' => 'maintenance.enable'],
                ],
            ],
            [
                'title'       => __('خروجی و ورود تنظیمات', 'erfansanat-pro'),
                'description' => __('فایل JSON برای پشتیبان یا انتقال بین محیط‌ها.', 'erfansanat-pro'),
                'fields'      => [],
            ],
            [
                'title'       => __('درون‌ریزی محتوای خام', 'erfansanat-pro'),
                'description' => __('برگه‌های اصلی، عکس‌ها، برگه‌های ووکامرس و صفحه نخست را از پوسته می‌سازد.', 'erfansanat-pro'),
                'fields'      => [],
            ],
            [
                'title'       => __('امنیت فرانت', 'erfansanat-pro'),
                'description' => __('کاهش افشای اطلاعات ورود و فهرست کاربران. پیش‌فرض خاموش.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'security.generic_login', 'type' => 'toggle', 'label' => __('پیام خطای ورود عمومی', 'erfansanat-pro'), 'help' => __('به‌جای «نام کاربری اشتباه» یک متن خنثی نشان می‌دهد.', 'erfansanat-pro')],
                    ['key' => 'security.block_author_enum', 'type' => 'toggle', 'label' => __('مسدود کردن ?author= برای فهرست نویسنده‌ها', 'erfansanat-pro')],
                    ['key' => 'security.disable_rest_users', 'type' => 'toggle', 'label' => __('بستن REST کاربران برای مهمان', 'erfansanat-pro')],
                    ['key' => 'ux.redirect_404', 'type' => 'toggle', 'label' => __('ریدایرکت ۴۰۴ به خانه', 'erfansanat-pro'), 'help' => __('اگر صفحه ۴۰۴ سفارشی می‌خواهید خاموش بماند.', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('صفحه ورود وردپرس', 'erfansanat-pro'),
                'description' => __('برندینگ wp-login.php بدون افزونه.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'login.logo', 'type' => 'media', 'label' => __('لوگوی صفحه ورود', 'erfansanat-pro')],
                    ['key' => 'login.bg', 'type' => 'media', 'label' => __('پس‌زمینه صفحه ورود', 'erfansanat-pro')],
                ],
            ],
            [
                'title'       => __('فرستنده ایمیل', 'erfansanat-pro'),
                'description' => __('نام و آدرس From برای wp_mail. خالی = پیش‌فرض وردپرس.', 'erfansanat-pro'),
                'fields'      => [
                    ['key' => 'mail.from_name', 'type' => 'text', 'label' => __('نام فرستنده', 'erfansanat-pro')],
                    ['key' => 'mail.from_email', 'type' => 'text', 'label' => __('ایمیل فرستنده', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'email'],
                    ['key' => 'contact.form_to', 'type' => 'text', 'label' => __('گیرنده فرم‌ها / خبرنامه', 'erfansanat-pro'), 'dir' => 'ltr', 'inputmode' => 'email', 'help' => __('اگر خالی باشد از ایمیل تماس یا مدیر استفاده می‌شود.', 'erfansanat-pro')],
                    ['key' => 'contact.form_success', 'type' => 'text', 'label' => __('پیام موفقیت فرم تماس', 'erfansanat-pro')],
                ],
            ],
        ];
    }
}
