<?php
/**
 * Comprehensive Options Schema for Erfan Sanat Theme.
 * Defines all 11 admin tabs, panels, and hundreds of granular customization fields.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class OptionsSchema {

    /**
     * Cache for full schema.
     */
    protected static ?array $schemaCache = null;

    /**
     * Cache for defaults.
     */
    protected static ?array $defaultsCache = null;

    /**
     * Get the full options schema.
     *
     * @return array<string, array>
     */
    public static function getSchema(): array {
        if (self::$schemaCache !== null) {
            return self::$schemaCache;
        }

        self::$schemaCache = [
            /* ------------------------------------------------------------- 1. عمومی و برندینگ */
            'general' => [
                'label' => 'عمومی و برندینگ',
                'icon'  => 'dashicons-admin-home',
                'panels' => [
                    [
                        'title' => 'هویت برند و لوگو',
                        'desc'  => 'تنظیمات نام، نشان، لوگوی تصویری و فاوآیکون وب‌سایت عرفان صنعت اصفهان.',
                        'fields' => [
                            'site_title'        => ['type' => 'text', 'label' => 'نام رسمی شرکت', 'default' => 'عرفان صنعت اصفهان', 'width' => 'half'],
                            'site_tagline'      => ['type' => 'text', 'label' => 'شعار سازمانی', 'default' => 'شرکت دانش‌بنیان نورپردازی شهری و صنعتی', 'width' => 'half'],
                            'logo_text'         => ['type' => 'text', 'label' => 'مخفف متنی برند', 'default' => 'ESE', 'width' => 'half'],
                            'logo_image'        => ['type' => 'image', 'label' => 'لوگوی اصلی دسکتاپ', 'default' => ''],
                            'logo_image_mobile' => ['type' => 'image', 'label' => 'لوگوی نسخه موبایل', 'default' => ''],
                            'logo_width'        => ['type' => 'range', 'label' => 'عرض لوگو در هدر (پیکسل)', 'default' => 140, 'min' => 60, 'max' => 280, 'step' => 5, 'unit' => 'px'],
                            'favicon'           => ['type' => 'image', 'label' => 'فاوآیکون مرورگر', 'desc' => 'تصویر با ابعاد ۵۱۲×۵۱۲ پیکسل پیشنهاد می‌شود.', 'default' => ''],
                        ],
                    ],
                    [
                        'title' => 'رفتار عمومی صفحات',
                        'fields' => [
                            'back_to_top'    => ['type' => 'toggle', 'label' => 'دکمه بازگشت به بالا', 'default' => 1],
                            'smooth_scroll'  => ['type' => 'toggle', 'label' => 'اسکرول نرم در کل سایت', 'default' => 1],
                            'grid_overlay'   => ['type' => 'toggle', 'label' => 'نمایش بافت شبکه‌ای پس‌زمینه (Grid Glow)', 'default' => 1],
                            'ambient_blobs'  => ['type' => 'toggle', 'label' => 'نمایش هاله‌های نوری شناور (Ambient Glow Blobs)', 'default' => 1],
                            'img_fallback'   => ['type' => 'image', 'label' => 'تصویر پیش‌فرض مطالب و پروژه‌ها بدون عکس', 'default' => ''],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 2. رنگ‌ها و پالت سازمانی */
            'colors' => [
                'label' => 'رنگ‌ها و ظاهر',
                'icon'  => 'dashicons-art',
                'panels' => [
                    [
                        'title' => 'پالت رنگ‌های سازمانی برند',
                        'desc'  => 'تغییر رنگ‌های اصلی، هاورها و گرادینت‌های سراسر وب‌سایت.',
                        'fields' => [
                            'color_primary'      => ['type' => 'color', 'label' => 'رنگ سبز اصلی برند (Emerald Main)', 'default' => '#047857', 'width' => 'half'],
                            'color_primary_dark' => ['type' => 'color', 'label' => 'رنگ سبز تیره (Emerald Dark)', 'default' => '#065f46', 'width' => 'half'],
                            'color_primary_light'=> ['type' => 'color', 'label' => 'رنگ سبز روشن (Emerald Light)', 'default' => '#10b981', 'width' => 'half'],
                            'color_accent_gold'  => ['type' => 'color', 'label' => 'رنگ تاکیدی طلایی (نشان‌ها و رتبه‌ها)', 'default' => '#f59e0b', 'width' => 'half'],
                            'color_body_bg'      => ['type' => 'color', 'label' => 'پس‌زمینه اصلی سایت', 'default' => '#f6f8f7', 'width' => 'half'],
                            'color_card_bg'      => ['type' => 'color', 'label' => 'پس‌زمینه کارت‌ها و باکس‌ها', 'default' => '#ffffff', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 3. تایپوگرافی */
            'typography' => [
                'label' => 'تایپوگرافی',
                'icon'  => 'dashicons-editor-textcolor',
                'panels' => [
                    [
                        'title' => 'تنظیمات قلم و اندازه‌ها',
                        'fields' => [
                            'font_family' => [
                                'type'    => 'select',
                                'label'   => 'فونت پیش‌فرض وب‌سایت',
                                'default' => 'Vazirmatn',
                                'choices' => [
                                    'Vazirmatn' => 'وزیرمتن (Vazirmatn - بارگذاری محلی سریع)',
                                    'system'    => 'فونت پیش‌فرض سیستم عامل',
                                ],
                            ],
                            'base_font_size' => ['type' => 'range', 'label' => 'اندازه پایه متون (پیکسل)', 'default' => 14, 'min' => 12, 'max' => 18, 'step' => 1, 'unit' => 'px'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 4. هدر و ناوبری */
            'header' => [
                'label' => 'هدر و ناوبری',
                'icon'  => 'dashicons-menu-alt3',
                'panels' => [
                    [
                        'title' => 'نوار اعلان بالایی (Top Bar Announcement)',
                        'fields' => [
                            'topbar_enable'   => ['type' => 'toggle', 'label' => 'نمایش نوار اعلان بالای سایت', 'default' => 1],
                            'topbar_badge'    => ['type' => 'text', 'label' => 'برچسب اعلان', 'default' => 'تولید ملی', 'width' => 'half'],
                            'topbar_text'     => ['type' => 'text', 'label' => 'متن پیام اعلان', 'default' => 'طراحی و تولید انواع المان‌های نوری شهری، درخت نوری هوشمند و پروژکتورهای صنعتی با ۲۴ ماه گارانتی طلایی تعویض'],
                            'topbar_link_text'=> ['type' => 'text', 'label' => 'متن دکمه اقدام', 'default' => 'استعلام آنلاین', 'width' => 'half'],
                            'topbar_link_url' => ['type' => 'text', 'label' => 'لینک دکمه اقدام', 'default' => '#inquiry', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'تلفن‌های ارتباط سریع هدر',
                        'fields' => [
                            'phone_sales'     => ['type' => 'text', 'label' => 'شماره همراه مدیر فروش (آقای قربانی)', 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half'],
                            'phone_factory'   => ['type' => 'text', 'label' => 'تلفن ثابت کارخانه (۱۰ خط)', 'default' => '۰۳۱ - ۹۱۰۹۱۰۱۱', 'width' => 'half'],
                            'header_cta_text' => ['type' => 'text', 'label' => 'متن دکمه مشاوره مهندسی', 'default' => 'مشاوره و استعلام پروژه', 'width' => 'half'],
                            'header_cta_url'  => ['type' => 'text', 'label' => 'لینک دکمه مشاوره مهندسی', 'default' => '/contact-us/', 'width' => 'half'],
                            'search_placeholder' => ['type' => 'text', 'label' => 'متن راهنمای فیلد جستجو (Placeholder)', 'default' => 'جستجوی محصول، پروژه شهری، کاتالوگ...'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 5. مدیریت و چیدمان سکشن‌ها */
            'sections_order' => [
                'label' => 'چیدمان سکشن‌ها',
                'icon'  => 'dashicons-sort',
                'panels' => [
                    [
                        'title' => 'ترتیب نمایش و فعال/غیرفعال‌سازی ۱۵ سکشن صفحه اصلی',
                        'desc'  => 'با درگ‌ان‌دراپ ردیف‌ها ترتیب سکشن‌های صفحه اصلی را تغییر دهید یا با سوئیچ هر کدام را خاموش کنید.',
                        'fields' => [
                            'home_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان و اولویت سکشن‌های صفحه اصلی',
                                'default' => 'hero,projects-filter,projects-grid,about-intro,features,timeline,products-featured,products-catalog,services,standards,warranty-support,clients,blog-preview,contact-cta,branches-info',
                                'choices' => [
                                    'hero'              => '۱. اسلایدر و بنر هیرو اصلی معرفی برند',
                                    'projects-filter'   => '۲. تب‌های فیلتر پروژه‌های نوری',
                                    'projects-grid'     => '۳. گرید پروژه‌های شاخص اجراشده در کلان‌شهرها',
                                    'about-intro'       => '۴. معرفی ۲۵ سال سابقه و کارخانه عرفان صنعت',
                                    'features'          => '۵. ویژگی‌های متمایز و استانداردهای بومی‌سازی',
                                    'timeline'          => '۶. تایم‌لاین دستاوردها و تاریخچه صنعتی',
                                    'products-featured' => '۷. ویترین منتخب محصولات پرچمدار',
                                    'products-catalog'  => '۸. کاتالوگ جامع محصولات و دسته‌بندی‌ها',
                                    'services'          => '۹. خدمات تخصصی نورپردازی معابر و میادین',
                                    'standards'         => '۱۰. استانداردهای کیفیت و آب‌بندی IP68',
                                    'warranty-support'  => '۱۱. پشتیبانی فنی و گارانتی تعویض ۲۴ ماهه',
                                    'clients'           => '۱۲. مشتریان، شهرداری‌ها و سازمان‌های همکار',
                                    'blog-preview'      => '۱۳. مقالات تخصصی و اخبار نورپردازی',
                                    'contact-cta'       => '۱۴. بنر فراخوان اقدام و فرم استعلام سریع',
                                    'branches-info'     => '۱۵. نشانی کارخانه، دفتر مرکزی و اطلاعات تماس',
                                ],
                                'toggles' => [
                                    'hero'              => 'section_hero_enabled',
                                    'projects-filter'   => 'section_projects_filter_enabled',
                                    'projects-grid'     => 'section_projects_grid_enabled',
                                    'about-intro'       => 'section_about_intro_enabled',
                                    'features'          => 'section_features_enabled',
                                    'timeline'          => 'section_timeline_enabled',
                                    'products-featured' => 'section_products_featured_enabled',
                                    'products-catalog'  => 'section_products_catalog_enabled',
                                    'services'          => 'section_services_enabled',
                                    'standards'         => 'section_standards_enabled',
                                    'warranty-support'  => 'section_warranty_support_enabled',
                                    'clients'           => 'section_clients_enabled',
                                    'blog-preview'      => 'section_blog_preview_enabled',
                                    'contact-cta'       => 'section_contact_cta_enabled',
                                    'branches-info'     => 'section_branches_info_enabled',
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 6. محتوای تک‌تک ۱۵ سکشن صفحه اصلی */
            'home_content' => [
                'label' => 'محتوای سکشن‌های خانه',
                'icon'  => 'dashicons-format-aside',
                'panels' => [
                    [
                        'title' => '۱. محتوای سکشن هیرو (Hero)',
                        'fields' => [
                            'hero_kicker'     => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان'],
                            'hero_title_l1'   => ['type' => 'text', 'label' => 'تیتر بزرگ - سطر اول', 'default' => 'تولیدکننده پیشرفته‌ترین تجهیزات'],
                            'hero_title_l2'   => ['type' => 'text', 'label' => 'تیتر بزرگ - سطر دوم (سبز)', 'default' => 'نورپردازی شهری و صنعتی در ایران'],
                            'hero_desc'       => ['type' => 'textarea', 'label' => 'متن توضیحی هیرو', 'default' => 'طراحی و ساخت انواع ریسه ال‌ای‌دی، پوینت لایت پیکسل، درختان نوری هوشمند و المان‌های شهری منطبق با استاندارد بین‌المللی IP68، دارای ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.'],
                            'hero_btn1_text'  => ['type' => 'text', 'label' => 'متن دکمه اول (خرید آنلاین)', 'default' => 'مشاهده فروشگاه و خرید', 'width' => 'half'],
                            'hero_btn1_url'   => ['type' => 'text', 'label' => 'لینک دکمه اول', 'default' => '/shop/', 'width' => 'half'],
                            'hero_btn2_text'  => ['type' => 'text', 'label' => 'متن دکمه دوم (پروژه‌ها)', 'default' => 'مشاهده پروژه‌های شهری', 'width' => 'half'],
                            'hero_btn2_url'   => ['type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/projects/', 'width' => 'half'],
                            'hero_stat1_num'  => ['type' => 'text', 'label' => 'عدد آمار اول', 'default' => '۵۰۰+', 'width' => 'half'],
                            'hero_stat1_txt'  => ['type' => 'text', 'label' => 'عنوان آمار اول', 'default' => 'پروژه موفق شهری و نمادین', 'width' => 'half'],
                            'hero_stat2_num'  => ['type' => 'text', 'label' => 'عدد آمار دوم', 'default' => '۲۴', 'width' => 'half'],
                            'hero_stat2_txt'  => ['type' => 'text', 'label' => 'عنوان آمار دوم', 'default' => 'ماه گارانتی تعویض طلایی', 'width' => 'half'],
                            'hero_stat3_num'  => ['type' => 'text', 'label' => 'عدد آمار سوم', 'default' => '۱۰۰٪', 'width' => 'half'],
                            'hero_stat3_txt'  => ['type' => 'text', 'label' => 'عنوان آمار سوم', 'default' => 'استاندارد IP68 ضدآب صنعتی', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۲. محتوای داستان برند (Brand Story)',
                        'fields' => [
                            'story_kicker'    => ['type' => 'text', 'label' => 'برچسب داستان', 'default' => 'بیش از دو دهه تجربه تخصصی'],
                            'story_title'     => ['type' => 'text', 'label' => 'تیتر داستان برند', 'default' => 'عرفان صنعت؛ پیشگام در مهندسی روشنایی و زیبایی شب‌های ایران'],
                            'story_desc_p1'   => ['type' => 'textarea', 'label' => 'پاراگراف اول داستان', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان از سال ۱۳۸۲ فعالیت خود را در زمینه الکترونیک، سیستم‌های کنترل دیجیتال و ادوات نورپردازی مدرن آغاز نمود.'],
                            'story_desc_p2'   => ['type' => 'textarea', 'label' => 'پاراگراف دوم داستان', 'default' => 'امروز با تکیه بر تخصص مهندسان جوان و خطوط تولید تمام‌اتوماتیک، بیش از ۵۰ قلم محصول روشنایی مدرن را به شهرداری‌ها و سازمان‌های کشور عرضه می‌نماید.'],
                            'story_image'     => ['type' => 'image', 'label' => 'تصویر بخش داستان برند', 'default' => ''],
                        ],
                    ],
                    [
                        'title' => '۳. محتوای ویترین دسته‌بندی‌ها (Product Showcase)',
                        'fields' => [
                            'showcase_kicker' => ['type' => 'text', 'label' => 'برچسب ویترین', 'default' => 'سبد جامع محصولات'],
                            'showcase_title'  => ['type' => 'text', 'label' => 'تیتر ویترین دسته‌ها', 'default' => 'تجهیزات تخصصی نورپردازی شهری، تزئینی و معماری'],
                            'showcase_desc'   => ['type' => 'textarea', 'label' => 'شرح ویترین', 'default' => 'طراحی و تولید انواع پوینت‌لایت‌های پیکسل دیجیتال، ریسه‌های بلوطی و سوزنی IP68، درختان نوری و خورشیدنماهای شهری.'],
                        ],
                    ],
                    [
                        'title' => '۴. محتوای ویژگی‌ها و مزایای رقابتی (Features)',
                        'fields' => [
                            'features_kicker' => ['type' => 'text', 'label' => 'برچسب مزایا', 'default' => 'چرا عرفان صنعت اصفهان؟'],
                            'features_title'  => ['type' => 'text', 'label' => 'تیتر بخش مزایا', 'default' => 'استانداردهای مهندسی و ارزش‌آفرینی در خط تولید'],
                        ],
                    ],
                    [
                        'title' => '۵. محتوای المان‌های شهری و خورشیدنما (Urban Elements)',
                        'fields' => [
                            'urban_kicker'    => ['type' => 'text', 'label' => 'برچسب بخش المان‌ها', 'default' => 'المان‌های نمادین میادین'],
                            'urban_title'     => ['type' => 'text', 'label' => 'تیتر بخش المان‌های شهری', 'default' => 'طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند'],
                            'urban_desc'      => ['type' => 'textarea', 'label' => 'توضیحات المان‌ها', 'default' => 'المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.'],
                        ],
                    ],
                    [
                        'title' => '۶. محتوای پروژه‌های اجرا شده (Projects)',
                        'fields' => [
                            'projects_kicker' => ['type' => 'text', 'label' => 'برچسب بخش پروژه‌ها', 'default' => 'کارنامه درخشان مهندسی'],
                            'projects_title'  => ['type' => 'text', 'label' => 'تیتر پروژه‌ها', 'default' => 'پروژه‌های شاخص نورپردازی شهری در سراسر کشور'],
                            'projects_desc'   => ['type' => 'textarea', 'label' => 'توضیحات پروژه‌ها', 'default' => 'اجرای نورپردازی پل‌ها، میادین، بوستان‌ها و معابر در بیش از ۶۰ شهر ایران با تجهیزات تولیدی عرفان صنعت.'],
                            'projects_count'  => ['type' => 'number', 'label' => 'تعداد پروژه‌های نمایشی در صفحه اصلی', 'default' => 6],
                        ],
                    ],
                    [
                        'title' => '۷. محتوای معرفی کارخانه و ویدیو (Factory Video)',
                        'fields' => [
                            'video_kicker'    => ['type' => 'text', 'label' => 'برچسب ویدیو', 'default' => 'بازدید از خط تولید'],
                            'video_title'     => ['type' => 'text', 'label' => 'تیتر ویدیو کارخانه', 'default' => 'مشاهده توانمندی‌های کارخانه، خط مونتاژ و آزمایشگاه تست کیفیت'],
                            'video_desc'      => ['type' => 'textarea', 'label' => 'متن معرفی کارخانه', 'default' => 'کارخانه عرفان صنعت واقع در شهرک صنعتی الکترونیک اصفهان مجهز به خطوط تزریق اتوماتیک، خطوط SMT و آزمایشگاه تست درجه حفاظت IP68 می‌باشد.'],
                            'video_poster'    => ['type' => 'image', 'label' => 'تصویر پوستر ویدیو', 'default' => ''],
                            'video_url'       => ['type' => 'text', 'label' => 'آدرس ویدیو (لینک مستقیم MP4 یا آپارات)', 'default' => ''],
                        ],
                    ],
                    [
                        'title' => '۸. محتوای پروموشن درب‌بازکن آریا (Arya Landing)',
                        'fields' => [
                            'arya_kicker'     => ['type' => 'text', 'label' => 'برچسب درب‌بازکن', 'default' => 'محصول جدید و دانش‌بنیان'],
                            'arya_title'      => ['type' => 'text', 'label' => 'تیتر پروموشن آریا', 'default' => 'درب‌بازکن هوشمند سیم‌کارتی و ریموتی آریا'],
                            'arya_desc'       => ['type' => 'textarea', 'label' => 'توضیحات درب‌بازکن آریا', 'default' => 'کنترل تردد هوشمند با قابلیت باز کردن درب از طریق تک‌زنگ، پیامک، ریموت و نرم‌افزار موبایل با امنیت فوق‌العاده بالا.'],
                            'arya_btn_text'   => ['type' => 'text', 'label' => 'متن دکمه صفحه آریا', 'default' => 'مشاهده کاتالوگ و مشخصات کامل آریا', 'width' => 'half'],
                            'arya_btn_url'    => ['type' => 'text', 'label' => 'لینک برگه اختصاصی آریا', 'default' => '/arya-opener/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۹. محتوای سوالات متداول (FAQ)',
                        'fields' => [
                            'faq_kicker'      => ['type' => 'text', 'label' => 'برچسب بخش سوالات', 'default' => 'پاسخ به سوالات متداول'],
                            'faq_title'       => ['type' => 'text', 'label' => 'تیتر سوالات متداول', 'default' => 'پرسش‌های متداول مشتریان و کارفرمایان نورپردازی'],
                            'faq_desc'        => ['type' => 'textarea', 'label' => 'توضیحات سوالات', 'default' => 'پاسخ به مهم‌ترین دغدغه‌های مربوط به گارانتی، خرید در سامانه ستاد، شرایط اقساط و ارسال.'],
                        ],
                    ],
                    [
                        'title' => '۱۰. محتوای جعبه مشاوره مهندسی (Consultation)',
                        'fields' => [
                            'consult_kicker'  => ['type' => 'text', 'label' => 'برچسب مشاوره', 'default' => 'مشاوره تخصصی رایگان'],
                            'consult_title'   => ['type' => 'text', 'label' => 'تیتر جعبه مشاوره', 'default' => 'نیاز به طراحی نورپردازی یا برآورد متراژ و هزینه دارید؟'],
                            'consult_desc'    => ['type' => 'textarea', 'label' => 'توضیحات مشاوره', 'default' => 'مهندسان فنی عرفان صنعت با بررسی ابعاد پروژه، شبیه‌سازی سه‌بعدی و برآورد تجهیزات بهترین راهکار را ارائه می‌دهند.'],
                            'consult_phone'   => ['type' => 'text', 'label' => 'شماره تماس کارشناس مشاوره', 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half'],
                            'consult_btn_text'=> ['type' => 'text', 'label' => 'متن دکمه ثبت درخواست', 'default' => 'درخواست تماس کارشناس', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 7. فروشگاه و ووکامرس */
            'woocommerce' => [
                'label' => 'فروشگاه و محصولات',
                'icon'  => 'dashicons-cart',
                'panels' => [
                    [
                        'title' => 'برچسب‌ها و دکمه‌های فروشگاهی',
                        'fields' => [
                            'shop_archive_title' => ['type' => 'text', 'label' => 'تیتر بنر فروشگاه', 'default' => 'فروشگاه تجهیزات نورپردازی شهری و صنعتی'],
                            'shop_archive_desc'  => ['type' => 'textarea', 'label' => 'توضیحات بنر فروشگاه', 'default' => 'خرید آنلاین انواع ریسه ال‌ای‌دی، پوینت لایت، درختان نوری و کنترلرهای صنعتی با ارسال به سراسر کشور.'],
                            'btn_buy_text'       => ['type' => 'text', 'label' => 'متن دکمه خرید آنلاین', 'default' => 'خرید آنلاین', 'width' => 'half'],
                            'btn_inquiry_text'   => ['type' => 'text', 'label' => 'متن دکمه استعلام قیمت و پیش‌فاکتور', 'default' => 'استعلام قیمت و مشاوره رسمی', 'width' => 'half'],
                            'badge_ip68_text'    => ['type' => 'text', 'label' => 'متن برچسب استاندارد ضدآب', 'default' => 'استاندارد عایق IP68', 'width' => 'half'],
                            'badge_warranty_text'=> ['type' => 'text', 'label' => 'متن برچسب گارانتی', 'default' => '۲۴ ماه گارانتی تعویض', 'width' => 'half'],
                            'pdf_catalog_text'   => ['type' => 'text', 'label' => 'متن دکمه دانلود کاتالوگ محصول', 'default' => 'دانلود کاتالوگ و مشخصات فنی (PDF)', 'width' => 'half'],
                            'specs_tab_title'    => ['type' => 'text', 'label' => 'عنوان تب مشخصات فنی', 'default' => 'مشخصات فنی و استانداردهای محصول', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 8. پروژه‌ها و نمونه‌کارها */
            'projects' => [
                'label' => 'پروژه‌ها و کارنامه',
                'icon'  => 'dashicons-portfolio',
                'panels' => [
                    [
                        'title' => 'تنظیمات آرشیو و صفحات تک‌پروژه',
                        'fields' => [
                            'projects_archive_title' => ['type' => 'text', 'label' => 'تیتر صفحه آرشیو پروژه‌ها', 'default' => 'کارنامه پروژه‌های اجرا شده عرفان صنعت در کشور'],
                            'projects_archive_desc'  => ['type' => 'textarea', 'label' => 'توضیحات آرشیو پروژه‌ها', 'default' => 'مجموعه تصاویر و مشخصات فنی پروژه‌های نورپردازی شهری، میادین و پل‌ها.'],
                            'used_products_title'    => ['type' => 'text', 'label' => 'عنوان بخش محصولات استفاده شده در تک‌پروژه', 'default' => 'تجهیزات و محصولات استفاده شده در این پروژه'],
                            'project_inquiry_cta'    => ['type' => 'text', 'label' => 'متن دکمه استعلام پروژه مشابه', 'default' => 'استعلام هزینه و سفارش پروژه مشابه'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9. برگه‌های داخلی */
            'pages' => [
                'label' => 'برگه‌های داخلی',
                'icon'  => 'dashicons-admin-page',
                'panels' => [
                    [
                        'title' => 'برگه تماس با ما (Contact Us)',
                        'fields' => [
                            'contact_hero_title'  => ['type' => 'text', 'label' => 'تیتر بالای صفحه تماس', 'default' => 'ارتباط مستقیم با کارخانه و دفاتر مهندسی عرفان صنعت'],
                            'contact_hero_desc'   => ['type' => 'textarea', 'label' => 'شرح صفحه تماس', 'default' => 'جهت سفارش عمده، استعلام پروژه‌های شهری و دریافت عاملیت با ما در تماس باشید.'],
                            'address_office'      => ['type' => 'textarea', 'label' => 'نشانی دفتر مرکزی و بازرگانی', 'default' => 'اصفهان، خیابان فردوسی، ساختمان اداری عرفان صنعت'],
                            'address_factory'     => ['type' => 'textarea', 'label' => 'نشانی کارخانه و خط تولید', 'default' => 'اصفهان، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹'],
                            'email_contact'       => ['type' => 'text', 'label' => 'پست الکترونیکی سازمانی', 'default' => 'info@erfansanat.com'],
                        ],
                    ],
                    [
                        'title' => 'برگه فرصت‌های شغلی و استخدام (Recruitment)',
                        'fields' => [
                            'recruit_title'       => ['type' => 'text', 'label' => 'تیتر برگه استخدام', 'default' => 'پیوستن به تیم مهندسی و بازرگانی عرفان صنعت'],
                            'recruit_desc'        => ['type' => 'textarea', 'label' => 'توضیحات استخدام', 'default' => 'ما مشتاق همکاری با متخصصان خلاق در زمینه الکترونیک، فروش و کنترل کیفیت هستیم.'],
                            'recruit_perk1'       => ['type' => 'text', 'label' => 'مزیت شغلی ۱', 'default' => 'بیمه تامین اجتماعی، بیمه تکمیلی و مزایای رفاهی'],
                            'recruit_perk2'       => ['type' => 'text', 'label' => 'مزیت شغلی ۲', 'default' => 'محیط پویا، دانش‌بنیان و امکان ارتقای شغلی'],
                            'recruit_perk3'       => ['type' => 'text', 'label' => 'مزیت شغلی ۳', 'default' => 'حقوق منظم و پاداش مبتنی بر عملکرد'],
                        ],
                    ],
                    [
                        'title' => 'برگه گارانتی و خدمات پس از فروش (Warranty)',
                        'fields' => [
                            'warranty_title'      => ['type' => 'text', 'label' => 'تیتر برگه شرایط گارانتی', 'default' => 'شرایط گارانتی طلایی تعویض و خدمات پس از فروش'],
                            'warranty_terms'      => ['type' => 'textarea', 'label' => 'متن ضوابط تعویض قطعات', 'default' => 'کلیه محصولات تولیدی عرفان صنعت دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار و سوختگی ال‌ای‌دی می‌باشند.'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 10. فوتر سازمانی */
            'footer' => [
                'label' => 'فوتر سازمانی',
                'icon'  => 'dashicons-feedback',
                'panels' => [
                    [
                        'title' => 'اطلاعات و متون فوتر',
                        'fields' => [
                            'footer_about'      => ['type' => 'textarea', 'label' => 'متن معرفی شرکت در فوتر', 'default' => 'طراح و تولیدکننده تجهیزات نورپردازی پیشرفته، المان‌های نوری تزئینی، درختان نوری هوشمند، خورشیدنماها، ریسه‌های LED (بلوطی، فندقی، سوزنی IP68) و پوینت لایت پیکسل با ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.'],
                            'footer_copyright'  => ['type' => 'text', 'label' => 'متن کپی‌رایت انتهای فوتر', 'default' => '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.'],
                            'working_hours'     => ['type' => 'text', 'label' => 'ساعات کاری کارخانه و دفتر', 'default' => 'شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر'],
                            'social_telegram'   => ['type' => 'text', 'label' => 'لینک کانال تلگرام', 'default' => 'https://t.me/erfansanat'],
                            'social_instagram'  => ['type' => 'text', 'label' => 'لینک پیج اینستاگرام', 'default' => 'https://instagram.com/erfansanat'],
                            'social_aparat'     => ['type' => 'text', 'label' => 'لینک کانال آپارات', 'default' => 'https://aparat.com/erfansanat'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 11. سئو، اسکیما و اسکریپت‌ها */
            'seo_scripts' => [
                'label' => 'سئو و کدهای سفارشی',
                'icon'  => 'dashicons-admin-site-alt3',
                'panels' => [
                    [
                        'title' => 'داده‌های ساختاریافته Google Schema',
                        'fields' => [
                            'schema_enable'     => ['type' => 'toggle', 'label' => 'تزریق اتوماتیک اسکیماهای JSON-LD', 'default' => 1],
                            'schema_org_name'   => ['type' => 'text', 'label' => 'نام سازمان در اسکیما', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان'],
                            'schema_price_curr' => ['type' => 'text', 'label' => 'واحد پول محصولات در اسکیما', 'default' => 'IRR', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'کدهای سفارشی CSS و جاوااسکریپت',
                        'desc'  => 'کدهای مورد نیاز برای گوگل آنالیتیکس، تگ منیجر یا استایل‌های اختصاصی.',
                        'fields' => [
                            'custom_css'        => ['type' => 'code', 'label' => 'استایل‌های سفارشی (Custom CSS)'],
                            'header_scripts'    => ['type' => 'code', 'label' => 'اسکریپت‌های هدر (<head>)'],
                            'footer_scripts'    => ['type' => 'code', 'label' => 'اسکریپت‌های فوتر (قبل از </body>)'],
                        ],
                    ],
                ],
            ],
        ];

        return self::$schemaCache;
    }

    /**
     * Get compiled defaults for all defined schema fields.
     *
     * @return array<string, mixed>
     */
    public static function getDefaults(): array {
        if (self::$defaultsCache !== null) {
            return self::$defaultsCache;
        }

        $defaults = [];
        $schema = self::getSchema();

        foreach ($schema as $tab) {
            if (isset($tab['panels']) && is_array($tab['panels'])) {
                foreach ($tab['panels'] as $panel) {
                    if (isset($panel['fields']) && is_array($panel['fields'])) {
                        foreach ($panel['fields'] as $key => $field) {
                            $defaults[$key] = $field['default'] ?? '';
                        }
                    }
                }
            }
        }

        self::$defaultsCache = $defaults;
        return self::$defaultsCache;
    }
}
