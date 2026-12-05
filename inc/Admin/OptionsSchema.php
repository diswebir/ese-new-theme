<?php
/**
 * Comprehensive Options Schema for Erfan Sanat Theme.
 * Defines all 9 admin tabs, panels, and granular customization fields.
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
     * Cache for flat field map.
     */
    protected static ?array $fieldMapCache = null;

    /**
     * Clear cached schema, defaults, and field map.
     */
    public static function clearCache(): void {
        self::$schemaCache   = null;
        self::$defaultsCache = null;
        self::$fieldMapCache = null;
    }

    /**
     * Shared card style choices for Product, Project, and Post cards.
     *
     * @return array<string, string>
     */
    private static function getCardStyleChoices(string $type = 'project', bool $includeInherit = false): array {
        $choices = [];
        if ($includeInherit) {
            $choices['inherit'] = 'ارث‌بری از سبک پیش‌فرض';
        }
        if ($type === 'post') {
            $choices['classic'] = 'سبک کلاسیک وبلاگ (کارت سفید استاندارد)';
        }
        $choices['card-1']  = 'سبک ۱: کلاسیکِ معماری روشن (Architectural Clean)';
        $choices['card-2']  = 'سبک ۲: گلس‌مورفیسم کریستالی تمام‌صفحه (Full-Bleed Crystal Glass)';
        $choices['card-3']  = 'سبک ۳: نوتچ معماری S-شکل (Architectural S-Curve Notch)';
        $choices['card-6']  = 'سبک ۴: مشخصات فنی مهندسی B2B (Technical Spec Blueprint)';
        $choices['card-9']  = 'سبک ۵: بنتوی نرم قرصی (Soft Organic Bento)';
        $choices['card-10'] = 'سبک ۶: پرده تعاملی هاور (Interactive Curtain Reveal)';

        if ($type === 'product') {
            $choices['shop']    = 'سبک کلاسیک فروشگاه (کارت سفید استاندارد)';
            $choices['style-1'] = 'سبک صنعتی تیره (کلاسیک ۱)';
            $choices['style-2'] = 'سبک شیشه‌ای جمع‌وجور (کلاسیک ۲)';
        }

        return $choices;
    }

    /**
     * Build category choices for Blog Preview filtering.
     *
     * @return array<string, string>
     */
    private static function getBlogCategoryChoices(): array {
        $choices = ['0' => 'همه دسته‌بندی‌ها (بدون فیلتر)'];
        if (function_exists('get_categories')) {
            $cats = get_categories(['hide_empty' => false]);
            if (is_array($cats)) {
                foreach ($cats as $cat) {
                    if (isset($cat->term_id, $cat->name)) {
                        $choices[(string) $cat->term_id] = (string) $cat->name;
                    }
                }
            }
        }
        return $choices;
    }

    /**
     * Default 20 real FAQ items across 4 categories for the FAQ page and Schema.
     *
     * @return array<int, array{category: string, question: string, answer: string}>
     */
    public static function getDefaultFaqItems(): array {
        return [
            [
                'category' => 'راهنمای ثبت سفارش برای مشتریان',
                'question' => 'چگونه می‌توانم محصولات شرکت عرفان صنعت را خریداری کنم؟',
                'answer'   => 'برای ثبت سفارش، کافی است با تیم فروش شرکت با تلفن ۰۳۱-۹۱۰۹۱۰۱۱ تماس بگیرید یا از طریق واتساپ، ایمیل یا فرم تماس موجود در سایت، اطلاعات مورد نیاز را ارسال کنید. پس از بررسی نیاز شما، کارشناسان ما با شما تماس می‌گیرند. راحت‌ترین و سریع‌ترین راه برای خرید محصولات و ثبت سفارش، تماس با تلفن شرکت است.',
            ],
            [
                'category' => 'راهنمای ثبت سفارش برای مشتریان',
                'question' => 'آیا امکان ثبت سفارش آنلاین از طریق سایت وجود دارد؟',
                'answer'   => 'در حال حاضر ثبت سفارش مستقیم از سایت به صورت فروشگاهی برای همه اقلام سفارشی فعال نیست، اما می‌توانید از طریق فرم تماس با ما در برگه تماس با ما یا گفت‌وگوی واتساپ، سفارش خود را ثبت و پیگیری کنید. تیم پشتیبانی عرفان صنعت اصفهان در سریع‌ترین زمان با شما تماس خواهد گرفت.',
            ],
            [
                'category' => 'راهنمای ثبت سفارش برای مشتریان',
                'question' => 'برای ثبت سفارش چه اطلاعاتی باید ارائه دهم؟',
                'answer'   => 'برای پردازش دقیق سفارش، اطلاعاتی مانند نوع محصول، تعداد، محل نصب، زمان تحویل مورد نظر و اطلاعات تماس کافی است. در پروژه‌های بزرگ، نقشه یا عکس محل نصب نیز دریافت می‌شود تا تیم طراحی بتواند قبل از شروع پروژه یک پیش‌طرح کلی از طرح مد نظر ارائه دهد و بتوانید بهتر سفارش خود را ثبت کنید.',
            ],
            [
                'category' => 'راهنمای ثبت سفارش برای مشتریان',
                'question' => 'آیا امکان ثبت سفارش برای پروژه‌های سفارشی وجود دارد؟',
                'answer'   => 'بله، شرکت عرفان صنعت آمادگی دارد تجهیزات روشنایی را دقیقاً مطابق با نیازهای ویژه هر پروژه طراحی و تولید کند. تنها کافی است جزئیات مدنظر خود را با مشاوران ما در میان بگذارید تا بهترین راه‌حل متناسب با پروژه‌تان ارائه شود.',
            ],
            [
                'category' => 'راهنمای ثبت سفارش برای مشتریان',
                'question' => 'پس از ثبت سفارش، چه مراحلی طی می‌شود؟',
                'answer'   => 'پس از دریافت اطلاعات و ثبت سفارش اولیه، پیش‌فاکتور برای شما صادر می‌شود. پس از تأیید و پرداخت، فرآیند آماده‌سازی، تست فنی، بسته‌بندی و ارسال کالا آغاز می‌گردد. در طول این مراحل، از طریق پیام یا تماس در جریان وضعیت سفارش قرار می‌گیرید.',
            ],
            [
                'category' => 'محصولات و تولیدات شرکت',
                'question' => 'چه محصولاتی توسط شرکت عرفان صنعت تولید می‌شود؟',
                'answer'   => 'شرکت عرفان صنعت اصفهان مجموعه‌ای متنوع از تجهیزات نورپردازی شهری تولید می‌کند. از جمله این محصولات می‌توان به انواع پوینت‌لایت پیکسل، ریسه‌های LED، چراغ‌های خطی (Linear)، وال‌واشرها، لامپ‌های مناسبتی و المان‌های نوری حجمی اشاره کرد. این محصولات برای نورپردازی پل‌ها، نماهای ساختمانی، خیابان‌ها، پارک‌ها و مراسم‌های مناسبتی طراحی شده‌اند.',
            ],
            [
                'category' => 'محصولات و تولیدات شرکت',
                'question' => 'آیا محصولات عرفان صنعت در برابر شرایط آب‌وهوایی مقاوم هستند؟',
                'answer'   => 'بله، اغلب محصولات دارای درجه حفاظت IP68 یا بالاتر هستند که آن‌ها را در برابر گردوغبار، رطوبت، بارش باران و تابش مستقیم خورشید مقاوم می‌سازد. همچنین از مواد مقاوم در برابر UV، گرما و سرما در ساخت آن‌ها استفاده شده است تا در فضای باز دچار فرسایش نشوند.',
            ],
            [
                'category' => 'محصولات و تولیدات شرکت',
                'question' => 'آیا محصولات قابلیت کنترل و برنامه‌ریزی دارند؟',
                'answer'   => 'بله، بسیاری از محصولات مانند پوینت‌لایت‌ها و ریسه‌های دیجیتال قابلیت آدرس‌پذیری و برنامه‌ریزی دارند. این ویژگی امکان اجرای افکت‌های نوری متنوع، هماهنگی با صدا یا مناسبت‌ها و کنترل هوشمند را فراهم می‌سازد. کنترل‌ها به‌صورت نرم‌افزاری یا از طریق کنترلر سخت‌افزاری قابل تنظیم هستند.',
            ],
            [
                'category' => 'محصولات و تولیدات شرکت',
                'question' => 'آیا امکان تولید سفارشی بر اساس نیاز پروژه وجود دارد؟',
                'answer'   => 'بله، شرکت عرفان صنعت توانایی تولید تجهیزات نوری به‌صورت کاملاً سفارشی، مطابق با نیاز خاص هر پروژه را دارد. کافی است ویژگی‌های مورد نظر خود مانند ابعاد، رنگ نور، قدرت روشنایی یا نحوه نصب را با تیم مشاوره در میان بگذارید تا محصولی دقیقاً مطابق با مشخصات شما طراحی و تولید گردد.',
            ],
            [
                'category' => 'محصولات و تولیدات شرکت',
                'question' => 'آیا محصولات شرکت دارای تاییدیه یا استانداردهای خاصی هستند؟',
                'answer'   => 'بله، تمامی محصولات شرکت عرفان صنعت بر اساس استانداردهای روز و اصول مهندسی طراحی و تولید می‌شوند. این شرکت دارای گواهی‌نامه ISO 9001:2015 در حوزه مدیریت کیفیت است و محصولات پیش از عرضه، تحت آزمون‌های کنترل کیفی دقیق قرار می‌گیرند. این موضوع تضمین‌کننده عملکرد پایدار، ایمنی بالا و طول عمر محصولات در پروژه‌های شهری و صنعتی است.',
            ],
            [
                'category' => 'خدمات فنی و پشتیبانی محصولات',
                'question' => 'در صورت بروز مشکل، چگونه پشتیبانی دریافت کنم؟',
                'answer'   => 'در صورت مواجه با هرگونه ایراد فنی یا اختلال در عملکرد تجهیزات، کافی است از طریق تماس تلفنی، واتساپ یا فرم تماس در سایت با تیم پشتیبانی عرفان صنعت در ارتباط باشید. کارشناسان فنی پس از بررسی اولیه، راهنمایی‌های لازم را ارائه داده و در صورت نیاز، تکنسین متخصص به محل اعزام خواهد شد.',
            ],
            [
                'category' => 'خدمات فنی و پشتیبانی محصولات',
                'question' => 'آیا گارانتی شامل تعمیر و تعویض قطعات هم می‌شود؟',
                'answer'   => 'بله، در بازه گارانتی، در صورت اثبات ایراد فنی ناشی از تولید، قطعات معیوب به صورت رایگان تعمیر یا تعویض می‌شوند. حتی پس از پایان دوره گارانتی نیز امکان تعمیر با دریافت هزینه مصوب وجود دارد. هدف ما حفظ عملکرد بهینه تجهیزات در بلندمدت است.',
            ],
            [
                'category' => 'خدمات فنی و پشتیبانی محصولات',
                'question' => 'چه خدمات فنی پیش از نصب ارائه می‌شود؟',
                'answer'   => 'پیش از نصب، تیم فنی شرکت می‌تواند خدماتی مانند بازدید از محل پروژه، بررسی زیرساخت‌ها، ارائه پیشنهاد فنی و پیش‌طرح را ارائه دهد. این خدمات موجب اجرای دقیق‌تر و حرفه‌ای‌تر پروژه خواهد شد.',
            ],
            [
                'category' => 'خدمات فنی و پشتیبانی محصولات',
                'question' => 'آیا خدمات پشتیبانی شامل آموزش کار با تجهیزات نیز می‌شود؟',
                'answer'   => 'بله، پس از نصب محصولات، تیم فنی شرکت آموزش‌های لازم درباره نحوه کار با تجهیزات، نگهداری و نکات ایمنی را به کاربران ارائه می‌دهد. این آموزش‌ها به‌صورت حضوری یا راهنمای مکتوب ارائه می‌شود تا اطمینان حاصل شود که مشتریان بتوانند به‌درستی از تجهیزات استفاده کنند و عمر مفید آن‌ها را افزایش دهند.',
            ],
            [
                'category' => 'خدمات فنی و پشتیبانی محصولات',
                'question' => 'شرکت عرفان صنعت چه سابقه‌ای در صنعت روشنایی دارد؟',
                'answer'   => 'شرکت عرفان صنعت اصفهان با بیش از دو دهه تجربه در زمینه طراحی و تولید تجهیزات نورپردازی شهری و صنعتی فعالیت می‌کند. این شرکت با تکیه بر دانش مهندسی، تیم متخصص و استفاده از فناوری‌های روز، موفق شده پروژه‌های متعددی در سطح کشور اجرا کند و به‌عنوان یکی از برندهای معتبر در این حوزه شناخته شود.',
            ],
            [
                'category' => 'درباره شرکت و پروژه‌های اجرایی',
                'question' => 'چه نوع پروژه‌هایی توسط عرفان صنعت اجرا شده است؟',
                'answer'   => 'عرفان صنعت تاکنون در پروژه‌های مختلفی از جمله نورپردازی پل‌ها، نمای ساختمان‌های شهری، پارک‌ها، المان‌های مناسبتی و جشنواره‌های نور شرکت داشته است. این پروژه‌ها عمدتاً با همکاری شهرداری‌ها، سازمان‌های عمرانی و شرکت‌های ساختمانی در شهرهای مختلف کشور انجام شده‌اند.',
            ],
            [
                'category' => 'درباره شرکت و پروژه‌های اجرایی',
                'question' => 'آیا نمونه پروژه‌های اجراشده شرکت قابل مشاهده است؟',
                'answer'   => 'بله، در وب‌سایت رسمی شرکت بخشی به نام «پروژه‌ها» وجود دارد که در آن تصاویر، توضیحات و مشخصات فنی تعدادی از پروژه‌های انجام‌شده قرار داده شده است. مشتریان می‌توانند با مراجعه به این بخش، با سطح کیفیت اجرا و تنوع پروژه‌های عرفان صنعت آشنا شوند.',
            ],
            [
                'category' => 'درباره شرکت و پروژه‌های اجرایی',
                'question' => 'آیا امکان همکاری با شرکت در پروژه‌های جدید وجود دارد؟',
                'answer'   => 'قطعاً، شرکت عرفان صنعت آماده همکاری با نهادهای دولتی، شهرداری‌ها، دفاتر معماری و شرکت‌های پیمانکار در پروژه‌های نورپردازی است. برای شروع همکاری، کافی است از طریق راه‌های ارتباطی وب‌سایت با ما تماس بگیرید تا جلسه مشاوره و بررسی فنی برگزار شود.',
            ],
            [
                'category' => 'درباره شرکت و پروژه‌های اجرایی',
                'question' => 'چه عواملی باعث تمایز عرفان صنعت از سایر تولیدکنندگان تجهیزات نورپردازی شده است؟',
                'answer'   => 'یکی از مهم‌ترین عوامل تمایز عرفان صنعت، استفاده از مواد اولیه با کیفیت، توان تولید داخلی، ارائه پیش‌طرح تخصصی برای هر پروژه و پشتیبانی کامل از مشتری است. همچنین شرکت با ارائه خدمات مشاوره، طراحی، اجرا و خدمات پس از فروش یکپارچه، توانسته اعتماد کارفرمایان و شهرداری‌های معتبر را جلب کند.',
            ],
            [
                'category' => 'درباره شرکت و پروژه‌های اجرایی',
                'question' => 'آیا شرکت در نمایشگاه‌ها یا رویدادهای تخصصی حضور دارد؟',
                'answer'   => 'بله، شرکت عرفان صنعت به‌صورت منظم در نمایشگاه‌های تخصصی نور، برق و شهرسازی شرکت می‌کند تا محصولات جدید را معرفی کرده و ارتباط نزدیک‌تری با مشتریان و متخصصان برقرار نماید. این حضور، فرصتی برای نمایش توانمندی‌ها و دریافت بازخورد مستقیم از فعالان حوزه نورپردازی است.',
            ],
        ];
    }

    /**
     * Default standard badges rendered in the footer company column.
     *
     * @return array<int, array{enabled: int, label: string}>
     */
    public static function getDefaultFooterBadges(): array {
        return [
            ['enabled' => 1, 'label' => 'ISO 9001:2015'],
            ['enabled' => 1, 'label' => 'IP67 / IP68'],
            ['enabled' => 1, 'label' => 'کد بین‌المللی GS1'],
            ['enabled' => 1, 'label' => 'عرضه در سامانه ستاد'],
        ];
    }

    /**
     * Default quick access links rendered in the footer quick links column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    public static function getDefaultFooterQuickLinks(): array {
        return [
            ['enabled' => 1, 'title' => 'فروشگاه محصولات', 'url' => 'shop', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'پروژه‌های اجراشده', 'url' => 'projects', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'خدمات نورپردازی', 'url' => 'services', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'مجوزها و افتخارات', 'url' => 'licenses', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'سوالات متداول', 'url' => 'faq', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'شرایط گارانتی محصولات', 'url' => 'warranty', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'فرصت‌های شغلی و استخدام', 'url' => 'recruitment', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'اخبار و مقالات', 'url' => 'blog', 'new_tab' => 0],
        ];
    }

    /**
     * Default product category links rendered in the footer categories column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    public static function getDefaultFooterCategories(): array {
        return [
            ['enabled' => 1, 'title' => 'پوینت لایت پیکسل LED (IP68)', 'url' => 'point-light', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'ریسه و تزئینات نورپردازی شهری', 'url' => 'strings-and-lighting-decorations', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'ریسه بلوطی LED هفت‌رنگ', 'url' => 'acorn-thread', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'ریسه سوزنی شهری ضدآب (IP68)', 'url' => 'needle-thread', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'درخت نوری هوشمند (دلسا و آرتام)', 'url' => 'light-tree', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'المان‌های نورپردازی و خورشیدنما', 'url' => 'urban-lighting-elements', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'لینیرلایت و والواشر نما', 'url' => 'wall-washer', 'new_tab' => 0],
            ['enabled' => 1, 'title' => 'باکس کنترل هوشمند نورپردازی', 'url' => 'control-box', 'new_tab' => 0],
        ];
    }

    /**
     * Build section typography fields with dynamic font choices.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function buildSectionTypographyFields(): array {
        $baseChoices = class_exists('\ErfanSanat\Theme\Core\FontManager')
            ? \ErfanSanat\Theme\Core\FontManager::getFontChoices(false)
            : [
                'Vazirmatn' => 'وزیرمتن (Vazirmatn - بارگذاری محلی سریع)',
                'system'    => 'فونت پیش‌فرض سیستم عامل',
            ];

        $inheritChoices = class_exists('\ErfanSanat\Theme\Core\FontManager')
            ? \ErfanSanat\Theme\Core\FontManager::getFontChoices(true)
            : array_merge(['inherit' => 'ارث‌بری از فونت پایه سایت'], $baseChoices);

        $weightChoices = [
            'inherit' => 'پیش‌فرض (ارث‌بری)',
            '300'     => '300 — سبک (Light)',
            '400'     => '400 — معمولی (Regular)',
            '500'     => '500 — متوسط (Medium)',
            '600'     => '600 — نیمه‌ضخیم (SemiBold)',
            '700'     => '700 — ضخیم (Bold)',
            '800'     => '800 — فوق‌ضخیم (ExtraBold)',
            '900'     => '900 — سیاه (Black)',
        ];

        return [
            'font_family' => [
                'type'    => 'select',
                'label'   => 'فونت پیش‌فرض و پایه کل سایت (Body)',
                'default' => 'Vazirmatn',
                'choices' => $baseChoices,
                'width'   => 'half',
            ],
            'base_font_size' => [
                'type'    => 'range',
                'label'   => 'اندازه پایه متون (پیکسل)',
                'default' => 14,
                'min'     => 12,
                'max'     => 20,
                'step'    => 1,
                'unit'    => 'px',
                'width'   => 'half',
            ],
            'body_font_weight' => [
                'type'    => 'select',
                'label'   => 'وزن پیش‌فرض متن بدنه',
                'default' => '400',
                'choices' => [
                    '300' => '300 — سبک',
                    '400' => '400 — معمولی (پیشنهادی)',
                    '500' => '500 — متوسط',
                    '600' => '600 — نیمه‌ضخیم',
                    '700' => '700 — ضخیم',
                ],
                'width'   => 'half',
            ],
            'body_line_height' => [
                'type'        => 'text',
                'label'       => 'فاصله خطوط متن بدنه (Line Height)',
                'default'     => '1.75',
                'dir'         => 'ltr',
                'placeholder' => '1.75',
                'width'       => 'half',
            ],
            'heading_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت تیترها و عناوین (H1 تا H6)',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'third',
            ],
            'heading_font_weight' => [
                'type'    => 'select',
                'label'   => 'وزن تیترها',
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'third',
            ],
            'heading_line_height' => [
                'type'        => 'text',
                'label'       => 'فاصله خطوط تیترها (اختیاری)',
                'default'     => '',
                'dir'         => 'ltr',
                'placeholder' => '1.35',
                'width'       => 'third',
            ],
            'nav_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت هدر، نوار بالا و مگامنو',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'nav_font_weight' => [
                'type'    => 'select',
                'label'   => 'وزن منوی ناوبری',
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'half',
            ],
            'button_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت دکمه‌ها و فراخوان‌ها (Buttons & CTA)',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'button_font_weight' => [
                'type'    => 'select',
                'label'   => 'وزن متن دکمه‌ها',
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'half',
            ],
            'shop_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت فروشگاه و کارت‌های محصول',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'price_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت قیمت‌ها و مبالغ مالی',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'prose_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت متن مقالات و برگه‌ها (.ese-prose)',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'third',
            ],
            'prose_font_size' => [
                'type'    => 'range',
                'label'   => 'اندازه متن مقالات (پیکسل)',
                'default' => 15,
                'min'     => 13,
                'max'     => 22,
                'step'    => 1,
                'unit'    => 'px',
                'width'   => 'third',
            ],
            'prose_line_height' => [
                'type'        => 'text',
                'label'       => 'فاصله خطوط مقالات',
                'default'     => '2.25',
                'dir'         => 'ltr',
                'placeholder' => '2.25',
                'width'       => 'third',
            ],
            'footer_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت فوتر سازمانی',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'mono_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت کدهای فنی و شناسه‌ها (Mono / Code)',
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'admin_font_family' => [
                'type'    => 'select',
                'label'   => 'فونت پیشخوان مدیریت وردپرس',
                'default' => 'Vazirmatn',
                'choices' => $baseChoices,
                'width'   => 'half',
            ],
            'admin_font_scope' => [
                'type'    => 'select',
                'label'   => 'دامنه اعمال فونت در پیشخوان',
                'default' => 'all_admin',
                'choices' => [
                    'all_admin'  => 'کل پیشخوان وردپرس (منوها، نوار بالا و تنظیمات)',
                    'theme_only' => 'فقط پنل تنظیمات قالب عرفان صنعت',
                    'none'       => 'غیرفعال (استفاده از فونت پیش‌فرض وردپرس)',
                ],
                'width'   => 'half',
            ],
        ];
    }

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
                        'id'    => 'brand',
                        'title' => 'هویت برند و لوگو',
                        'icon'  => 'dashicons-admin-site',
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
                        'id'    => 'behavior',
                        'title' => 'رفتار عمومی صفحات',
                        'icon'  => 'dashicons-admin-settings',
                        'desc'  => 'تنظیمات اسکرول، بافت‌های شبکه‌ای، هاله‌های نوری و تصاویر پیش‌فرض.',
                        'fields' => [
                            'back_to_top'    => ['type' => 'toggle', 'label' => 'دکمه بازگشت به بالا', 'default' => 1],
                            'smooth_scroll'  => ['type' => 'toggle', 'label' => 'اسکرول نرم در کل سایت', 'default' => 1],
                            'grid_overlay'   => ['type' => 'toggle', 'label' => 'نمایش بافت شبکه‌ای پس‌زمینه (Grid Glow)', 'default' => 1],
                            'ambient_blobs'  => ['type' => 'toggle', 'label' => 'نمایش هاله‌های نوری شناور (Ambient Glow Blobs)', 'default' => 1],
                            'img_fallback'   => ['type' => 'image', 'label' => 'تصویر پیش‌فرض مطالب و پروژه‌ها بدون عکس', 'default' => ''],
                        ],
                    ],
                    [
                        'id'    => 'colors',
                        'title' => 'رنگ‌ها و پالت هویت برند',
                        'icon'  => 'dashicons-art',
                        'desc'  => 'انتخاب پالت آماده یا سفارشی‌سازی کامل رنگ‌های اصلی سازمانی، هاورها، کارت‌ها و کنتراست متن سراسر وب‌سایت.',
                        'fields' => [
                            'color_preset'       => [
                                'type'    => 'select',
                                'label'   => 'پالت رنگی آماده هویت برند',
                                'desc'    => 'برای استفاده از رنگ‌های اختصاصی زیر، گزینه «پالت دلخواه» را انتخاب کنید.',
                                'default' => 'erfan-emerald',
                                'choices' => [
                                    'erfan-emerald'   => 'پالت رسمی عرفان صنعت (سبز زمردی + طلایی)',
                                    'industrial-navy' => 'پالت مهندسی سرمه‌ای صنعتی (Navy + طلایی)',
                                    'royal-teal'      => 'پالت فیروزه‌ای دانش‌بنیان (Teal + کهربایی)',
                                    'custom'          => 'پالت دلخواه (اعمال رنگ‌های انتخابی زیر)',
                                ],
                            ],
                            'color_primary'      => ['type' => 'color', 'label' => 'رنگ اصلی برند (Primary)', 'default' => '#047857', 'width' => 'half'],
                            'color_primary_dark' => ['type' => 'color', 'label' => 'رنگ تیره برند / هاور (Primary Dark)', 'default' => '#065f46', 'width' => 'half'],
                            'color_primary_light'=> ['type' => 'color', 'label' => 'رنگ روشن برند / تاکید (Primary Light)', 'default' => '#10b981', 'width' => 'half'],
                            'color_accent_gold'  => ['type' => 'color', 'label' => 'رنگ تاکیدی طلایی (نشان‌ها و رتبه‌ها)', 'default' => '#f59e0b', 'width' => 'half'],
                            'color_body_bg'      => ['type' => 'color', 'label' => 'پس‌زمینه اصلی سایت (Surface)', 'default' => '#f6f8f7', 'width' => 'half'],
                            'color_card_bg'      => ['type' => 'color', 'label' => 'پس‌زمینه کارت‌ها و باکس‌ها', 'default' => '#ffffff', 'width' => 'half'],
                            'color_text_primary' => ['type' => 'color', 'label' => 'رنگ متن اصلی (کنتراست بالا)', 'default' => '#0f172a', 'width' => 'half'],
                            'color_text_muted'   => ['type' => 'color', 'label' => 'رنگ متن ثانویه و توضیحات', 'default' => '#475569', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 2. تایپوگرافی و فونت‌ها */
            'typography' => [
                'label' => 'تایپوگرافی و فونت‌ها',
                'icon'  => 'dashicons-editor-textcolor',
                'panels' => [
                    [
                        'id'    => 'font_library',
                        'title' => 'کتابخانه و آپلود فونت‌ها',
                        'icon'  => 'dashicons-upload',
                        'desc'  => 'آپلود فونت‌های سفارشی (متغیر تک‌فایلی یا چندوزنی مجزا با فرمت‌های WOFF2 / WOFF / TTF) و ذخیره مستقیم در پوشه قالب با مسیر ۱۰۰٪ قابل‌حمل.',
                        'fields' => [
                            'custom_fonts' => [
                                'type'    => 'custom_fonts',
                                'label'   => 'فونت‌های سفارشی',
                                'default' => [],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'section_typography',
                        'title' => 'فونت بخش‌های مختلف سایت',
                        'icon'  => 'dashicons-admin-appearance',
                        'desc'  => 'تنظیم دقیق فونت، وزن و فاصله خطوط برای کل بدنه سایت، تیترها، منو، دکمه‌ها، فروشگاه، مقالات، فوتر و پیشخوان مدیریت.',
                        'fields' => self::buildSectionTypographyFields(),
                    ],
                    [
                        'id'    => 'custom_selectors',
                        'title' => 'فونت کلاس‌ها و سلکتورهای خاص CSS',
                        'icon'  => 'dashicons-editor-code',
                        'desc'  => 'اختصاص فونت، وزن و اندازه دلخواه به کلاس‌ها یا شناسه‌های خاص CSS (مانند .hero-title یا #custom-banner h2) بدون نیاز به کدنویسی دستی.',
                        'fields' => [
                            'custom_font_rules' => [
                                'type'         => 'repeater',
                                'label'        => 'قوانین فونت برای کلاس‌ها و سلکتورهای سفارشی',
                                'button_label' => 'افزودن قانون فونت برای کلاس / سلکتور جدید',
                                'default'      => [],
                                'fields'       => [
                                    'enabled'     => ['type' => 'toggle', 'label' => 'فعال‌سازی قانون', 'default' => 1, 'width' => 'half'],
                                    'important'   => ['type' => 'toggle', 'label' => 'اعمال اولویت (!important)', 'default' => 0, 'width' => 'half'],
                                    'label'       => ['type' => 'text', 'label' => 'عنوان راهنما (مثلاً تیتر بنر کمپین)', 'default' => '', 'width' => 'half'],
                                    'selector'    => ['type' => 'text', 'label' => 'کلاس یا سلکتور CSS (مثلاً .my-title, #box h2)', 'default' => '', 'dir' => 'ltr', 'placeholder' => '.my-custom-class, .hero-title', 'width' => 'half'],
                                    'font_family' => [
                                        'type'    => 'select',
                                        'label'   => 'فونت اختصاصی',
                                        'default' => 'Vazirmatn',
                                        'choices' => class_exists('\ErfanSanat\Theme\Core\FontManager')
                                            ? \ErfanSanat\Theme\Core\FontManager::getFontChoices(false)
                                            : ['Vazirmatn' => 'وزیرمتن (Vazirmatn)'],
                                        'width'   => 'half',
                                    ],
                                    'font_weight' => [
                                        'type'    => 'select',
                                        'label'   => 'وزن قلم (Weight)',
                                        'default' => 'inherit',
                                        'choices' => [
                                            'inherit' => 'ارث‌بری (پیش‌فرض)',
                                            '100'     => '100 — نازک (Thin)',
                                            '200'     => '200 — فوق‌سبک (ExtraLight)',
                                            '300'     => '300 — سبک (Light)',
                                            '400'     => '400 — معمولی (Regular)',
                                            '500'     => '500 — متوسط (Medium)',
                                            '600'     => '600 — نیمه‌ضخیم (SemiBold)',
                                            '700'     => '700 — ضخیم (Bold)',
                                            '800'     => '800 — فوق‌ضخیم (ExtraBold)',
                                            '900'     => '900 — سیاه (Black)',
                                        ],
                                        'width'   => 'half',
                                    ],
                                    'font_size'   => ['type' => 'text', 'label' => 'اندازه فونت (اختیاری)', 'default' => '', 'dir' => 'ltr', 'placeholder' => '18px یا 1.25rem', 'width' => 'half'],
                                    'line_height' => ['type' => 'text', 'label' => 'فاصله خطوط (اختیاری)', 'default' => '', 'dir' => 'ltr', 'placeholder' => '1.6', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'font_performance',
                        'title' => 'بهینه‌سازی، ارقام و پیش‌بارگذاری',
                        'icon'  => 'dashicons-performance',
                        'desc'  => 'کنترل نحوه نمایش حروف هنگام لود صفحه (FOUT/FOIT)، هم‌عرض‌سازی اعداد و پیش‌بارگذاری هوشمند فونت‌های فعال.',
                        'fields' => [
                            'font_display_mode' => [
                                'type'    => 'select',
                                'label'   => 'استراتژی نمایش فونت (font-display)',
                                'default' => 'swap',
                                'width'   => 'half',
                                'choices' => [
                                    'swap'     => 'swap — نمایش فوری متن و جایگزینی فونت (پیشنهادی)',
                                    'optional' => 'optional — اولویت سرعت حداکثری در شبکه‌های کند',
                                    'fallback' => 'fallback — تعادل بین swap و جلوگیری از پرش',
                                    'block'    => 'block — انتظار کوتاه برای لود کامل فونت',
                                ],
                            ],
                            'font_tabular_nums' => [
                                'type'    => 'toggle',
                                'label'   => 'هم‌عرض‌سازی اعداد در قیمت‌ها، جداول و آمارها (tabular-nums)',
                                'default' => 1,
                            ],
                            'perf_preload_latin_subset' => [
                                'type'    => 'toggle',
                                'label'   => 'پیش‌بارگذاری هم‌زمان زیرمجموعه لاتین و اعداد (در صورت فعال بودن Preload)',
                                'default' => 1,
                            ],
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
                        'id'    => 'topbar',
                        'title' => 'نوار اعلان بالایی (Top Bar)',
                        'icon'  => 'dashicons-megaphone',
                        'desc'  => 'کنترل کامل نوار اطلاع‌رسانی بالای هدر، بج برجسته، پیوندهای اقدام و سازمانی.',
                        'fields' => [
                            'topbar_enable'        => ['type' => 'toggle', 'label' => 'نمایش نوار اعلان بالای سایت', 'default' => 1],
                            'topbar_theme'         => [
                                'type'    => 'select',
                                'label'   => 'پالت رنگی نوار اعلان',
                                'default' => 'emerald_soft',
                                'width'   => 'half',
                                'choices' => [
                                    'emerald_soft'   => 'زمردی ملایم (پیش‌فرض برند)',
                                    'emerald_dark'   => 'سبز تیره صنعتی',
                                    'slate_dark'     => 'متالیک تیره مدرن',
                                    'white_bordered' => 'سفید با خط مرزی',
                                ],
                            ],
                            'topbar_badge'         => ['type' => 'text', 'label' => 'برچسب / نشان اعلان', 'default' => 'تولید ملی • دانش‌بنیان', 'width' => 'half'],
                            'topbar_text'          => ['type' => 'text', 'label' => 'متن پیام اعلان', 'default' => 'طراحی و تولید انواع المان‌های نوری شهری، درخت نوری هوشمند و پروژکتورهای صنعتی با ۲۴ ماه گارانتی طلایی تعویض'],
                            'topbar_cta_enable'    => ['type' => 'toggle', 'label' => 'نمایش دکمه اقدام در نوار بالایی', 'default' => 1, 'width' => 'half'],
                            'topbar_mobile_enable' => ['type' => 'toggle', 'label' => 'نمایش نوار اعلان در صفحات کوچک موبایل', 'default' => 0, 'width' => 'half'],
                            'topbar_link_text'     => ['type' => 'text', 'label' => 'متن دکمه اقدام', 'default' => 'استعلام آنلاین', 'width' => 'half'],
                            'topbar_link_url'      => ['type' => 'text', 'label' => 'لینک دکمه اقدام', 'default' => '#inquiry', 'width' => 'half'],
                            'topbar_links_enable'  => ['type' => 'toggle', 'label' => 'نمایش لینک‌های سریع سمت چپ (دسکتاپ)', 'default' => 1, 'width' => 'half'],
                            'topbar_links_source'  => [
                                'type'    => 'select',
                                'label'   => 'منبع لینک‌های سریع نوار بالایی',
                                'default' => 'custom',
                                'width'   => 'half',
                                'choices' => [
                                    'custom'  => 'لینک‌های سفارشی همین پنل',
                                    'wp_menu' => 'فهرست وردپرس (جایگاه Top Bar)',
                                ],
                            ],
                            'topbar_custom_links'  => [
                                'type'         => 'repeater',
                                'label'        => 'مدیریت لینک‌های سریع نوار بالایی',
                                'button_label' => 'افزودن لینک جدید به نوار بالایی',
                                'default'      => [
                                    ['enabled' => 1, 'title' => 'مجوزها و افتخارات', 'url' => 'licenses', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => 'گارانتی ۲۴ ماهه', 'url' => 'warranty', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => 'استخدام', 'url' => 'recruitment', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => 'پنل کاربری و سفارشات', 'url' => 'myaccount', 'highlight' => 1, 'new_tab' => 0],
                                ],
                                'fields'       => [
                                    'enabled'   => ['type' => 'toggle', 'label' => 'فعال', 'default' => 1, 'width' => 'half'],
                                    'highlight' => ['type' => 'toggle', 'label' => 'سبک برجسته (پررنگ)', 'default' => 0, 'width' => 'half'],
                                    'title'     => ['type' => 'text', 'label' => 'عنوان لینک', 'default' => '', 'width' => 'half'],
                                    'url'       => ['type' => 'text', 'label' => 'آدرس لینک یا کلید برگه (مثل licenses, warranty, myaccount, /blog/)', 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'new_tab'   => ['type' => 'toggle', 'label' => 'باز شدن در تب جدید', 'default' => 0, 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'layout',
                        'title' => 'ابعاد، رفتار و ظاهر هدر (Layout & Behavior)',
                        'icon'  => 'dashicons-layout',
                        'desc'  => 'تنظیمات چسبان بودن هدر هنگام اسکرول، افکت شیشه‌ای بلور، تراکم ارتفاع و عرض کانتینر.',
                        'fields' => [
                            'header_sticky_mode'     => [
                                'type'    => 'select',
                                'label'   => 'رفتار اسکرول هدر (Sticky Mode)',
                                'default' => 'fixed',
                                'width'   => 'half',
                                'choices' => [
                                    'fixed'      => 'چسبان دائمی در بالای صفحه (Fixed)',
                                    'smart_hide' => 'چسبان هوشمند (پنهان با اسکرول پایین، ظاهر با اسکرول بالا)',
                                    'static'     => 'ثابت غیرچسبان (Static)',
                                ],
                            ],
                            'header_container_width' => [
                                'type'    => 'select',
                                'label'   => 'عرض کانتینر هدر',
                                'default' => '1300',
                                'width'   => 'half',
                                'choices' => [
                                    '1300' => 'استاندارد (۱۳۰۰ پیکسل)',
                                    '1440' => 'عریض (۱۴۴۰ پیکسل)',
                                    'full' => 'تمام‌عرض با حاشیه جانبی (Full-width Boxed)',
                                ],
                            ],
                            'header_density'         => [
                                'type'    => 'select',
                                'label'   => 'تراکم و پدینگ هدر (Density)',
                                'default' => 'normal',
                                'width'   => 'half',
                                'choices' => [
                                    'normal'   => 'استاندارد و متعادل',
                                    'compact'  => 'کامپکت و فشرده (ارتفاع کمتر)',
                                    'spacious' => 'جادار و باز (ارتفاع بیشتر)',
                                ],
                            ],
                            'header_bg_style'        => [
                                'type'    => 'select',
                                'label'   => 'جلوه پس‌زمینه هدر (Backdrop Surface)',
                                'default' => 'glass',
                                'width'   => 'half',
                                'choices' => [
                                    'glass'            => 'شیشه‌ای نیمه‌شفاف با بلور (Glassmorphism)',
                                    'solid_white'      => 'سفید خالص ۱۰۰٪ مات',
                                    'transparent_home' => 'شفاف بدون پس‌زمینه روی بنر صفحه اصلی',
                                ],
                            ],
                            'header_border_shadow'   => [
                                'type'    => 'select',
                                'label'   => 'حاشیه و سایه پایینی هدر',
                                'default' => 'border_bottom',
                                'width'   => 'half',
                                'choices' => [
                                    'border_bottom' => 'خط تفکیک مرزی باریک (Border-bottom)',
                                    'drop_shadow'   => 'سایه شناور ملایم بدون خط (Drop Shadow)',
                                    'none'          => 'کاملاً بدون خط و بدون سایه',
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'actions',
                        'title' => 'چیدمان و دکمه‌های اکشن هدر (Actions & Buttons)',
                        'icon'  => 'dashicons-sort',
                        'desc'  => 'امکان جابه‌جایی و درگ‌ان‌دراپ دکمه‌های سمت چپ هدر (مانند تغییر جای حساب کاربری با جستجو یا سبد خرید) و تنظیمات هر دکمه.',
                        'fields' => [
                            'header_actions_order'     => [
                                'type'    => 'sortable',
                                'label'   => 'ترتیب و چیدمان دکمه‌های تعاملی هدر',
                                'desc'    => 'با جابه‌جایی ردیف‌ها، ترتیب قرارگیری دکمه‌های سمت چپ هدر را تغییر دهید.',
                                'default' => 'search,account,cart,cta,phone',
                                'toggles' => [
                                    'search'  => 'header_show_search_button',
                                    'account' => 'header_show_account_button',
                                    'cart'    => 'header_show_cart_button',
                                    'cta'     => 'header_show_cta_button',
                                ],
                                'choices' => [
                                    'search'  => '🔍 کادر یا دکمه جستجوی زنده',
                                    'account' => '👤 دکمه ورود و حساب کاربری',
                                    'cart'    => '🛒 آیکون سبد خرید و نشانگر اقلام',
                                    'cta'     => '📞 دکمه مشاوره مهندسی و استعلام',
                                    'phone'   => '☎ دکمه تماس مستقیم تلفنی',
                                ],
                            ],
                            'header_account_style'     => [
                                'type'    => 'select',
                                'label'   => 'استایل دکمه ورود / حساب کاربری',
                                'default' => 'icon_text',
                                'width'   => 'half',
                                'choices' => [
                                    'icon_text' => 'آیکون + متن «ورود / ثبت‌نام»',
                                    'icon_only' => 'فقط آیکون کاربر',
                                    'capsule'   => 'دکمه کپسولی برجسته',
                                ],
                            ],
                            'header_account_action'    => [
                                'type'    => 'select',
                                'label'   => 'رفتار کلیک روی حساب کاربری',
                                'default' => 'direct_link',
                                'width'   => 'half',
                                'choices' => [
                                    'direct_link' => 'هدایت به برگه حساب کاربری (/my-account/)',
                                    'modal_login' => 'باز شدن مودال ورود سریع',
                                ],
                            ],
                            'header_cart_hide_empty'   => [
                                'type'    => 'toggle',
                                'label'   => 'مخفی‌سازی خودکار سبد خرید در صورت خالی بودن',
                                'default' => 0,
                            ],
                            'header_cta_text'          => ['type' => 'text', 'label' => 'متن دکمه مشاوره مهندسی (CTA)', 'default' => 'مشاوره و استعلام پروژه', 'width' => 'half'],
                            'header_cta_url'           => ['type' => 'text', 'label' => 'لینک دکمه مشاوره مهندسی', 'default' => '/contact/', 'width' => 'half'],
                            'header_cta_style'         => [
                                'type'    => 'select',
                                'label'   => 'استایل دکمه مشاوره مهندسی',
                                'default' => 'emerald_pill',
                                'width'   => 'half',
                                'choices' => [
                                    'emerald_pill'     => 'سبز مینیمال نرم (هماهنگ با هدر)',
                                    'emerald_gradient' => 'گرادیانت سبز زمردی برجسته',
                                    'dark'             => 'تیره متالیک مدرن',
                                    'outline'          => 'خط‌دور زمردی با پس‌زمینه شفاف',
                                    'custom'           => 'رنگ سفارشی دلخواه (تنظیم پالت رنگ زیر)',
                                ],
                            ],
                            'header_cta_bg_color'      => [
                                'type'    => 'color',
                                'label'   => 'پالت: رنگ پس‌زمینه دکمه CTA',
                                'default' => '#007337',
                                'width'   => 'third',
                            ],
                            'header_cta_text_color'    => [
                                'type'    => 'color',
                                'label'   => 'پالت: رنگ متن دکمه CTA',
                                'default' => '#ffffff',
                                'width'   => 'third',
                            ],
                            'header_cta_icon_color'    => [
                                'type'    => 'color',
                                'label'   => 'پالت: رنگ آیکن تلفن دکمه CTA',
                                'default' => '#ffffff',
                                'width'   => 'third',
                            ],
                            'header_show_phone_button' => ['type' => 'toggle', 'label' => 'نمایش دکمه تماس سریع تلفنی در هدر', 'default' => 1],
                            'header_phone_source'      => [
                                'type'    => 'select',
                                'label'   => 'شماره تماس سریع متصل به دکمه',
                                'default' => 'sales',
                                'width'   => 'half',
                                'choices' => [
                                    'sales'   => 'شماره همراه مدیر فروش',
                                    'factory' => 'تلفن ثابت کارخانه (۱۰ خط)',
                                ],
                            ],
                            'phone_sales'              => ['type' => 'text', 'label' => 'شماره همراه مدیر فروش', 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half'],
                            'phone_factory'            => ['type' => 'text', 'label' => 'تلفن ثابت کارخانه (۱۰ خط)', 'default' => '۰۳۱ - ۹۱۰۹۱۰۱۱', 'width' => 'half'],
                        ],
                    ],
                    [
                        'id'    => 'search',
                        'title' => 'موتور جستجوی پیشرفته هدر (Live Search)',
                        'icon'  => 'dashicons-search',
                        'desc'  => 'مدیریت نحوه نمایش، عبارت‌های پیشنهادی پرطرفدار و دامنه جستجوی زنده هدر.',
                        'fields' => [
                            'header_search_mode'         => [
                                'type'    => 'select',
                                'label'   => 'نحوه نمایش فیلد جستجو در هدر',
                                'default' => 'inline',
                                'width'   => 'half',
                                'choices' => [
                                    'inline' => 'کادر باز درون هدر (Inline Expandable Input)',
                                    'modal'  => 'دکمه آیکونی با باز شدن مودال تمام‌صفحه شیشه‌ای',
                                ],
                            ],
                            'search_placeholder'         => ['type' => 'text', 'label' => 'متن راهنمای فیلد جستجو (Placeholder)', 'default' => 'جستجوی محصول، پروژه شهری، کاتالوگ...', 'width' => 'half'],
                            'header_search_scope'        => [
                                'type'    => 'select',
                                'label'   => 'دامنه پیش‌فرض جستجوی زنده',
                                'default' => 'all',
                                'width'   => 'half',
                                'choices' => [
                                    'all'      => 'کل وب‌سایت (محصولات + پروژه‌ها + مقالات)',
                                    'products' => 'فقط محصولات ووکامرس',
                                    'projects' => 'فقط پروژه‌های شهری',
                                ],
                            ],
                            'search_popular_tags_enable' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش بخش جستجوهای پرطرفدار',
                                'desc'    => 'فعال یا غیرفعال‌سازی نمایش عبارت‌های پیشنهادی پیش از شروع تایپ کاربر',
                                'default' => 1,
                            ],
                            'search_popular_title'       => [
                                'type'    => 'text',
                                'label'   => 'عنوان بخش جستجوهای پرطرفدار',
                                'default' => 'جستجوهای پرطرفدار:',
                                'width'   => 'half',
                            ],
                            'search_popular_tags'        => [
                                'type'    => 'textarea',
                                'label'   => 'کلمات کلیدی جستجوهای پرطرفدار',
                                'desc'    => 'کلمات را در هر سطر جداگانه یا با کاما (، یا ,) وارد کنید. با کلیک کاربر روی هر کلمه، جستجوی آن به صورت زنده انجام می‌شود.',
                                'default' => "درخت نوری آرتام\nچراغ خیابانی\nوالواشر\nپوینت لایت\nریسه نوری",
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mega',
                        'title' => 'ناوبری، منوی اصلی و مگامنو (Navigation & Mega)',
                        'icon'  => 'dashicons-category',
                        'desc'  => 'کنترل مگامنوی کاتالوگ محصولات، مگامنوی تفکیک پروژه‌ها و نشان‌های متحرک منو.',
                        'fields' => [
                            'header_nav_source'    => [
                                'type'    => 'select',
                                'label'   => 'منبع نوار ناوبری اصلی',
                                'default' => 'mega_catalog',
                                'width'   => 'half',
                                'choices' => [
                                    'mega_catalog' => 'مگامنوی هوشمند کاتالوگ و پروژه‌ها (پیش‌فرض تم)',
                                    'wp_menu'      => 'فهرست سفارشی وردپرس (فهرست اولیه Primary)',
                                ],
                            ],
                            'nav_badge_text'       => [
                                'type'    => 'text',
                                'label'   => 'متن نشان متحرک روی منو (Badge)',
                                'default' => 'ویژه',
                                'desc'    => 'برچسب نوری چشمک‌زن روی لینک‌های خاص منو (در صورت عدم تمایل خالی بگذارید)',
                                'width'   => 'half',
                            ],
                            'mega_products_enable' => [
                                'type'    => 'toggle',
                                'label'   => 'فعال‌سازی مگامنوی اختصاصی محصولات (۱۵ گروه تولیدات)',
                                'default' => 1,
                            ],
                            'mega_projects_enable' => [
                                'type'    => 'toggle',
                                'label'   => 'فعال‌سازی مگامنوی اختصاصی پروژه‌های شهری و سازه‌ها',
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mobile',
                        'title' => 'منوی کشویی موبایل (Mobile Drawer)',
                        'icon'  => 'dashicons-smartphone',
                        'desc'  => 'سفارشی‌سازی کامل محتوای سایدبار ریسپانسیو در گوشی و تبلت.',
                        'fields' => [
                            'mobile_drawer_header_type'  => [
                                'type'    => 'select',
                                'label'   => 'طراحی هدر بالای منوی کشویی موبایل',
                                'default' => 'logo_title',
                                'width'   => 'half',
                                'choices' => [
                                    'logo_title' => 'لوگوی تصویری و نام رسمی شرکت',
                                    'compact'    => 'فقط دکمه بستن و عنوان کوتاه',
                                ],
                            ],
                            'mobile_drawer_side'         => [
                                'type'    => 'select',
                                'label'   => 'جهت باز شدن کشوی موبایل',
                                'default' => 'right',
                                'width'   => 'half',
                                'choices' => [
                                    'right' => 'باز شدن از سمت راست (استاندارد RTL)',
                                    'left'  => 'باز شدن از سمت چپ (LTR)',
                                ],
                            ],
                            'mobile_menu_show_search'    => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش کادر جستجو در بالای کشوی موبایل',
                                'default' => 1,
                            ],
                            'mobile_menu_show_call_btns' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش دکمه‌های مستقیم تماس تلفنی در انتهای منوی موبایل',
                                'default' => 1,
                            ],
                            'mobile_menu_show_socials'   => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش آیکون‌های شبکه‌های اجتماعی در پایین منوی موبایل',
                                'default' => 1,
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 4.5. منوها و مگامنو */
            'menus_mega' => [
                'label' => 'منوها و مگامنو',
                'icon'  => 'dashicons-list-view',
                'panels' => [
                    [
                        'id'    => 'menu_locations',
                        'title' => 'منبع و جایگاه فهرست‌ها',
                        'icon'  => 'dashicons-menu-alt',
                        'desc'  => 'مدیریت اتصال فهرست‌های وردپرس به دسکتاپ و موبایل، نحوه باز شدن مگامنو و رفتار کلیک روی سرمنوها.',
                        'fields' => [
                            'menu_mobile_source' => [
                                'type'    => 'select',
                                'label'   => 'منبع منوی کشویی موبایل',
                                'desc'    => 'در حالت همگام‌سازی، هر تغییری که در فهرست دسکتاپ بدهید بلافاصله در موبایل هم با همان مگامنوها اعمال می‌شود.',
                                'default' => 'sync_desktop',
                                'width'   => 'half',
                                'choices' => [
                                    'sync_desktop'    => 'همگام‌سازی خودکار با منوی اصلی دسکتاپ (پیشنهادی)',
                                    'separate_mobile' => 'استفاده از جایگاه مجزای فهرست موبایل (mobile-menu)',
                                ],
                            ],
                            'menu_desktop_trigger' => [
                                'type'    => 'select',
                                'label'   => 'نحوه باز شدن پنل مگامنو در دسکتاپ',
                                'default' => 'hover_click',
                                'width'   => 'half',
                                'choices' => [
                                    'hover_click' => 'هاور موس + کلیک (پیش‌فرض)',
                                    'click_only'  => 'فقط با کلیک کاربر',
                                ],
                            ],
                            'menu_parent_click_behavior' => [
                                'type'    => 'select',
                                'label'   => 'رفتار کلیک روی آیتم والد دارای مگامنو',
                                'default' => 'toggle',
                                'width'   => 'half',
                                'choices' => [
                                    'toggle'   => 'باز و بسته کردن پنل مگامنو',
                                    'navigate' => 'هدایت به لینک صفحه والد (مگامنو با هاور باز شود)',
                                ],
                            ],
                            'menu_auto_fallback' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش منوی پیش‌فرض قالب در صورت خالی بودن فهرست وردپرس',
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mega_appearance',
                        'title' => 'ظاهر و رفتار مگامنو',
                        'icon'  => 'dashicons-layout',
                        'desc'  => 'تنظیمات ابعاد پیش‌فرض پنل‌های مگامنو، انیمیشن باز شدن، پس‌زمینه محو و نمایش آیکون‌ها و توضیحات.',
                        'fields' => [
                            'mega_default_width' => [
                                'type'    => 'select',
                                'label'   => 'عرض پیش‌فرض پنل مگامنو',
                                'default' => '780',
                                'width'   => 'half',
                                'choices' => [
                                    '740' => 'متوسط (۷۴۰ پیکسل)',
                                    '780' => 'استاندارد (۷۸۰ پیکسل)',
                                    '860' => 'عریض (۸۶۰ پیکسل)',
                                    '960' => 'بسیار عریض (۹۶۰ پیکسل)',
                                ],
                            ],
                            'mega_default_cols' => [
                                'type'    => 'select',
                                'label'   => 'تعداد ستون پیش‌فرض لینک‌های مگامنو',
                                'default' => '2',
                                'width'   => 'half',
                                'choices' => [
                                    '2' => '۲ ستونه (استاندارد)',
                                    '3' => '۳ ستونه (متراکم)',
                                ],
                            ],
                            'mega_animation' => [
                                'type'    => 'select',
                                'label'   => 'افکت باز شدن پنل مگامنو',
                                'default' => 'slide_fade',
                                'width'   => 'half',
                                'choices' => [
                                    'slide_fade' => 'اسلاید نرم + محو شدن (پیش‌فرض)',
                                    'scale_fade' => 'بزرگنمایی لطیف (Scale)',
                                    'instant'    => 'بدون انیمیشن (فوری)',
                                ],
                            ],
                            'mega_backdrop_enable' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش پس‌زمینه تیره نیمه‌شفاف پشت مگامنو هنگام باز شدن',
                                'default' => 0,
                            ],
                            'mega_show_icons' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش آیکون‌های Lucide در تب‌ها و کارت‌های مگامنو',
                                'default' => 1,
                            ],
                            'mega_show_descriptions' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش زیرعنوان و توضیحات کوتاه کارت‌های مگامنو',
                                'default' => 1,
                            ],
                            'mega_show_tab_counts' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش تعداد زیرآیتم‌ها در کنار عنوان هر تب',
                                'default' => 0,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'menu_mobile_topbar',
                        'title' => 'منوی موبایل و نوار بالایی',
                        'icon'  => 'dashicons-smartphone',
                        'desc'  => 'رفتار آکاردئون‌ها و تب‌های مگامنو در کشوی موبایل و کنترل لینک‌های سریع نوار اعلان بالایی.',
                        'fields' => [
                            'menu_mobile_accordion_mode' => [
                                'type'    => 'select',
                                'label'   => 'حالت باز شدن آکاردئون‌های منوی موبایل',
                                'default' => 'single',
                                'width'   => 'half',
                                'choices' => [
                                    'single'   => 'تک‌بازشونده (بستن خودکار آکاردئون‌های دیگر)',
                                    'multiple' => 'چندبازشونده همزمان',
                                ],
                            ],
                            'menu_mobile_show_tabs' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش تب‌های داخلی مگامنو در منوی موبایل (مشابه محصولات و پروژه‌ها)',
                                'default' => 1,
                            ],
                            'menu_mobile_show_parent_cta' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش دکمه «مشاهده همه» در پایین هر آکاردئون موبایل',
                                'default' => 1,
                            ],
                            'menu_topbar_enable' => [
                                'type'    => 'toggle',
                                'label'   => 'استفاده از فهرست وردپرس (جایگاه Top Bar) برای لینک‌های سریع نوار بالایی',
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'menu_seeder_tools',
                        'title' => 'ساخت و همگام‌سازی خودکار',
                        'icon'  => 'dashicons-update',
                        'desc'  => 'ساخت یک‌کلیکی فهرست مگامنوی پیش‌فرض در بخش فهرست‌های وردپرس و بررسی وضعیت جایگاه‌ها.',
                        'fields' => [],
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
                            'hero_kicker'     => ['type' => 'text', 'label' => 'برچسب بالای تیتر (نوتچ گوشه هیرو)', 'default' => 'شرکت دانش‌بنیان', 'width' => 'half'],
                            'hero_title_l1'   => ['type' => 'text', 'label' => 'تیتر اول نوتچ (نام برند)', 'default' => 'عرفان صنعت اصفهان', 'width' => 'half'],
                            'hero_title_l2'   => ['type' => 'text', 'label' => 'تیتر دوم نوتچ (زمینه فعالیت)', 'default' => 'تولیدکننده تجهیزات نورپردازی شهری'],

                            'hero_quick_tags' => [
                                'type'         => 'repeater',
                                'label'        => 'برچسب‌های سریع و لینک‌های بالای هیرو (سمت چپ)',
                                'desc'         => 'برچسب‌های میانبر دسته‌بندی‌ها و پروژه‌ها در گوشه بالا سمت چپ فریم هیرو.',
                                'button_label' => 'افزودن برچسب جدید',
                                'fields'       => [
                                    'label' => ['type' => 'text', 'label' => 'عنوان برچسب', 'default' => 'نورپردازی شهری', 'width' => 'half'],
                                    'url'   => ['type' => 'text', 'label' => 'آدرس لینک برچسب', 'default' => '/projects/', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['label' => 'نورپردازی شهری', 'url' => '/projects/'],
                                    ['label' => 'تونل نوری', 'url' => '/project_type/light-tunnel/'],
                                    ['label' => 'درخت نوری', 'url' => '/product_cat/light-tree/'],
                                    ['label' => 'المان میادین', 'url' => '/product_cat/urban-lighting-elements/'],
                                    ['label' => 'ریسه ضدآب IP68', 'url' => '/product_cat/needle-thread/'],
                                    ['label' => 'پوینت لایت پیکسل', 'url' => '/product_cat/point-light/'],
                                    ['label' => 'والواشر خطی', 'url' => '/product_cat/wall-washer/'],
                                    ['label' => 'فول‌کالر هوشمند', 'url' => '/product_cat/hazelnut-thread/'],
                                ],
                            ],

                            'hero_video_url'      => [
                                'type'    => 'video',
                                'label'   => 'ویدیو تیزر اصلی هیرو (MP4 / WebM)',
                                'desc'    => 'ویدیوی اصلی پس‌زمینه هیرو را از کتابخانه رسانه انتخاب کنید یا آدرس مستقیم وارد نمایید.',
                                'default' => '',
                                'width'   => 'half',
                            ],
                            'hero_video_poster'   => ['type' => 'image', 'label' => 'تصویر پوستر ویدیو (Poster)', 'desc' => 'تصویر اولیه پیش از بارگذاری کامل ویدیو.', 'default' => 'images/hero.jpg', 'width' => 'half'],
                            'hero_teaser_title'   => ['type' => 'text', 'label' => 'عنوان نوار تیزر کارخانه', 'default' => 'تیزر رسمی خط تولید و پروژه‌های عرفان صنعت اصفهان'],
                            'hero_teaser_btn_text'=> ['type' => 'text', 'label' => 'متن لینک تیزر کارخانه', 'default' => 'درباره کارخانه', 'width' => 'half'],
                            'hero_teaser_btn_url' => ['type' => 'text', 'label' => 'آدرس لینک تیزر کارخانه', 'default' => '/about/', 'width' => 'half'],

                            'hero_scenes' => [
                                'type'         => 'repeater',
                                'label'        => 'اسلایدها و تب‌های پروژه‌های استانی هیرو (سوئیچ صحنه)',
                                'desc'         => 'دکمه‌های انتخاب پروژه‌ها و استان‌ها در پایین سمت چپ هیرو همراه با تصویر، ویدیو و اطلاعات هر پروژه.',
                                'button_label' => 'افزودن اسلاید / استان جدید',
                                'fields'       => [
                                    'tab_label' => ['type' => 'text', 'label' => 'عنوان تب دکمه (مثلاً البرز)', 'default' => 'البرز', 'width' => 'half'],
                                    'title'     => ['type' => 'text', 'label' => 'عنوان کامل پروژه', 'default' => 'تونل نوری نیم‌آرک پارک جهان‌نما', 'width' => 'half'],
                                    'cta_text'  => ['type' => 'text', 'label' => 'متن دکمه مشاهده', 'default' => 'مشاهده پروژه', 'width' => 'half'],
                                    'url'       => ['type' => 'text', 'label' => 'آدرس لینک پروژه', 'default' => '/projects/half-arch-tunnel-alborz/', 'width' => 'half'],
                                    'image'     => ['type' => 'image', 'label' => 'تصویر پس‌زمینه / پوستر اسلاید', 'default' => 'images/light-tunnel.jpg'],
                                    'video'     => ['type' => 'video', 'label' => 'ویدیوی اختصاصی این صحنه (اختیاری - MP4/WebM)', 'desc' => 'در صورت تنظیم، هنگام انتخاب این تب به‌جای تصویر ثابت پخش می‌شود.', 'default' => ''],
                                ],
                                'default'      => [
                                    [
                                        'tab_label' => 'البرز',
                                        'title'     => 'تونل نوری نیم‌آرک پارک جهان‌نما',
                                        'cta_text'  => 'مشاهده پروژه',
                                        'url'       => '/projects/half-arch-tunnel-alborz/',
                                        'image'     => 'images/light-tunnel.jpg',
                                    ],
                                    [
                                        'tab_label' => 'اصفهان',
                                        'title'     => 'آذین‌بندی نوری میدان و بلوار شهدا اصفهان',
                                        'cta_text'  => 'مشاهده پروژه',
                                        'url'       => '/projects/esfahan-shohada-square/',
                                        'image'     => 'images/sun-light.jpg',
                                    ],
                                    [
                                        'tab_label' => 'خراسان رضوی',
                                        'title'     => 'درختان نوری هوشمند آرتام مشهد',
                                        'cta_text'  => 'مشاهده پروژه',
                                        'url'       => '/projects/artam-tree-midan/',
                                        'image'     => 'images/light-tree.jpg',
                                    ],
                                    [
                                        'tab_label' => 'خوزستان',
                                        'title'     => 'المان حجمی و نیم‌هرم نوری اهواز',
                                        'cta_text'  => 'مشاهده پروژه',
                                        'url'       => '/projects/ahvaz-semi-pyramid-light/',
                                        'image'     => 'images/light-sphere.jpg',
                                    ],
                                ],
                            ],

                            'showcase_title' => ['type' => 'text', 'label' => 'عنوان تب پیوند دسته‌بندی‌ها در پایین هیرو', 'default' => 'محصولات نورپردازی شهری'],

                            'hero_category_cards' => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های دسته‌بندی محصولات زیر هیرو (ویترین ۷‌گانه)',
                                'desc'         => 'کارت‌های میانبر دسته‌بندی‌های شاخص محصولات در زیر اسلایدر هیرو.',
                                'button_label' => 'افزودن کارت دسته‌بندی جدید',
                                'fields'       => [
                                    'icon'     => [
                                        'type'    => 'select',
                                        'label'   => 'آیکون نمادین کارت',
                                        'default' => 'cpu',
                                        'width'   => 'half',
                                        'choices' => [
                                            'cpu'       => 'پوینت لایت و پردازنده (CPU)',
                                            'sparkles'  => 'ستاره و جرقه / ریسه سوزنی (Sparkles)',
                                            'trees'     => 'درختان نوری هوشمند (Trees)',
                                            'lightbulb' => 'لامپ / ریسه بلوطی و فندقی (Lightbulb)',
                                            'waves'     => 'موج / والواشر و لاینرلایت (Waves)',
                                            'sun'       => 'خورشید / المان خورشیدنما (Sun)',
                                            'flame'     => 'لوستر و مشعل نوری شهری (Flame)',
                                            'landmark'  => 'بنا و المان معماری (Landmark)',
                                            'zap'       => 'صاعقه و تجهیزات برقی (Zap)',
                                            'shield'    => 'ضدآب و حفاظتی IP68 (Shield)',
                                        ],
                                    ],
                                    'title'    => ['type' => 'text', 'label' => 'عنوان دسته‌بندی', 'default' => 'پوینت لایت پیکسل', 'width' => 'half'],
                                    'subtitle' => ['type' => 'text', 'label' => 'زیرعنوان / مشخصه فنی', 'default' => '۴ و ۶ سانتی پلی‌کربنات', 'width' => 'half'],
                                    'badge'    => ['type' => 'text', 'label' => 'شمارنده / تنوع مدل‌ها', 'default' => '۱۲ مدل', 'width' => 'half'],
                                    'url'      => ['type' => 'text', 'label' => 'آدرس لینک دسته‌بندی', 'default' => '/product_cat/point-light/'],
                                ],
                                'default'      => [
                                    [
                                        'icon'     => 'cpu',
                                        'title'    => 'پوینت لایت پیکسل',
                                        'subtitle' => '۴ و ۶ سانتی پلی‌کربنات',
                                        'badge'    => '۱۲ مدل',
                                        'url'      => '/product_cat/point-light/',
                                    ],
                                    [
                                        'icon'     => 'sparkles',
                                        'title'    => 'ریسه سوزنی IP68',
                                        'subtitle' => 'تزریق مستقیم ضدآب',
                                        'badge'    => '۸ رنگ',
                                        'url'      => '/product_cat/needle-thread/',
                                    ],
                                    [
                                        'icon'     => 'trees',
                                        'title'    => 'درخت نوری هوشمند',
                                        'subtitle' => 'مدل‌های دلسا و آرتام',
                                        'badge'    => '۱۰ مدل',
                                        'url'      => '/product_cat/light-tree/',
                                    ],
                                    [
                                        'icon'     => 'lightbulb',
                                        'title'    => 'ریسه بلوطی و فندقی',
                                        'subtitle' => 'هفت‌رنگ و فول‌کالر',
                                        'badge'    => '۱۴ مدل',
                                        'url'      => '/product_cat/acorn-thread/',
                                    ],
                                    [
                                        'icon'     => 'waves',
                                        'title'    => 'والواشر و لینیرلایت',
                                        'subtitle' => 'نورپردازی نمای ساختمان و پل',
                                        'badge'    => '۱۸ مدل',
                                        'url'      => '/product_cat/wall-washer/',
                                    ],
                                    [
                                        'icon'     => 'sun',
                                        'title'    => 'المان خورشیدنما',
                                        'subtitle' => '۳۲ و ۴۸ پره فول‌کالر',
                                        'badge'    => '۶ مدل',
                                        'url'      => '/product_cat/sun-light-elements/',
                                    ],
                                    [
                                        'icon'     => 'flame',
                                        'title'    => 'لوستر و المان شهری',
                                        'subtitle' => 'آذین‌بندی بلوار و میادین',
                                        'badge'    => '۱۵ مدل',
                                        'url'      => '/product_cat/light-chandelier/',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۲. محتوای فیلتر و گالری پروژه‌ها (Projects Filter)',
                        'fields' => [
                            'projects_filter_kicker' => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'کارنامه اجرایی در سراسر ایران'],
                            'projects_filter_title'  => ['type' => 'text', 'label' => 'تیتر گالری پروژه‌ها', 'default' => 'پروژه‌های شاخص نورپردازی شهری و المان‌های نوری'],
                            'projects_filter_desc'   => ['type' => 'textarea', 'label' => 'توضیحات فیلتر پروژه‌ها', 'default' => 'اجرای بیش از ۵۰۰ پروژه شاخص نورپردازی پل‌ها، میادین، بوستان‌ها و معابر در کلان‌شهرهای کشور.'],
                        ],
                    ],
                    [
                        'title' => '۳. محتوای المان‌های شهری و خورشیدنما (Projects Grid)',
                        'fields' => [
                            'urban_kicker'    => ['type' => 'text', 'label' => 'برچسب بخش المان‌ها', 'default' => 'المان‌های نمادین میادین'],
                            'urban_title'     => ['type' => 'text', 'label' => 'تیتر بخش المان‌های شهری', 'default' => 'طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند'],
                            'urban_desc'      => ['type' => 'textarea', 'label' => 'توضیحات المان‌ها', 'default' => 'المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.'],
                            'home_projects_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت پروژه‌های صفحه اصلی',
                                'desc'    => 'انتخاب سبک نمایش کارت پروژه‌ها در بخش گالری پروژه‌های صفحه اصلی.',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'full',
                            ],
                        ],
                    ],
                    [
                        'title' => '۴. محتوای داستان برند و کارخانه (About Intro)',
                        'fields' => [
                            'story_kicker'    => ['type' => 'text', 'label' => 'برچسب داستان', 'default' => 'بیش از دو دهه تجربه تخصصی'],
                            'story_title'     => ['type' => 'text', 'label' => 'تیتر داستان برند', 'default' => 'عرفان صنعت؛ پیشگام در مهندسی روشنایی و زیبایی شب‌های ایران'],
                            'story_desc_p1'   => ['type' => 'textarea', 'label' => 'پاراگراف اول داستان', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان از سال ۱۳۸۲ فعالیت خود را در زمینه الکترونیک، سیستم‌های کنترل دیجیتال و ادوات نورپردازی مدرن آغاز نمود.'],
                            'story_desc_p2'   => ['type' => 'textarea', 'label' => 'پاراگراف دوم داستان', 'default' => 'امروز با تکیه بر تخصص مهندسان جوان و خطوط تولید تمام‌اتوماتیک، بیش از ۵۰ قلم محصول روشنایی مدرن را به شهرداری‌ها و سازمان‌های کشور عرضه می‌نماید.'],
                            'story_image'     => ['type' => 'image', 'label' => 'تصویر بخش داستان برند', 'default' => ''],
                        ],
                    ],
                    [
                        'title' => '۵. محتوای ویژگی‌ها و مزایای رقابتی (Features)',
                        'fields' => [
                            'features_kicker' => ['type' => 'text', 'label' => 'برچسب مزایا', 'default' => 'چرا عرفان صنعت اصفهان؟'],
                            'features_title'  => ['type' => 'text', 'label' => 'تیتر بخش مزایا', 'default' => 'استانداردهای مهندسی و ارزش‌آفرینی در خط تولید'],
                            'features_desc'   => ['type' => 'textarea', 'label' => 'شرح مزایا', 'default' => 'کیفیت قطعات صنعتی، ایزولاسیون کامل ضدآب و خدمات متعهدانه وجه تمایز عرفان صنعت است.'],
                        ],
                    ],
                    [
                        'title' => '۶. محتوای تاریخچه و تایم‌لاین دستاوردها (Timeline)',
                        'fields' => [
                            'timeline_kicker' => ['type' => 'text', 'label' => 'برچسب تایم‌لاین', 'default' => 'مسیر رشد و بالندگی'],
                            'timeline_title'  => ['type' => 'text', 'label' => 'تیتر تایم‌لاین افتخارات', 'default' => 'دو دهه افتخار و پیشگامی در روشنایی شهری'],
                            'timeline_desc'   => ['type' => 'textarea', 'label' => 'توضیحات تایم‌لاین', 'default' => 'مروری بر مهم‌ترین ایستگاه‌های رشد، توسعه کارخانه و بومی‌سازی تجهیزات در کشور.'],
                        ],
                    ],
                    [
                        'title' => '۷. محتوای ویترین محصولات پرچمدار (Featured Products)',
                        'fields' => [
                            'featured_kicker' => ['type' => 'text', 'label' => 'برچسب محصولات پرچمدار', 'default' => 'تولیدات برتر کارخانه'],
                            'featured_title'  => ['type' => 'text', 'label' => 'تیتر محصولات پرچمدار', 'default' => 'تجهیزات نوری ممتاز با گارانتی طلایی ۲۴ ماهه'],
                            'featured_desc'   => ['type' => 'textarea', 'label' => 'شرح محصولات پرچمدار', 'default' => 'محصولاتی که بالاترین تیراژ نصب و بیشترین رضایت کارفرمایان را به همراه داشته‌اند.'],
                            'featured_btn_text'=> ['type' => 'text', 'label' => 'متن دکمه ویترین', 'default' => 'مشاهده تمامی محصولات', 'width' => 'half'],
                            'featured_btn_url' => ['type' => 'text', 'label' => 'لینک دکمه ویترین', 'default' => '/shop/', 'width' => 'half'],
                            'home_products_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت محصولات صفحه اصلی',
                                'desc'    => 'انتخاب سبک نمایش کارت محصولات در ویترین محصولات صفحه اصلی.',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'full',
                            ],
                        ],
                    ],
                    [
                        'title' => '۸. محتوای کاتالوگ جامع محصولات (Products Catalog)',
                        'fields' => [
                            'catalog_kicker'          => ['type' => 'text', 'label' => 'برچسب کاتالوگ', 'default' => 'دانلود مستندات فنی · کدهای سامانه ستاد و GS1', 'width' => 'half'],
                            'catalog_title'           => ['type' => 'text', 'label' => 'تیتر بخش کاتالوگ', 'default' => 'کاتالوگ جامع محصولات و تجهیزات نورپردازی', 'width' => 'half'],
                            'catalog_desc'            => ['type' => 'textarea', 'label' => 'توضیحات کاتالوگ', 'default' => 'شامل جدول مشخصات فنی، نقشه‌های شبیه‌سازی فوتومتریک و کد سفارش کلیه ادوات نوری برای پیمانکاران و پروژه‌های کلان شهری.'],
                            'catalog_btn_text'        => ['type' => 'text', 'label' => 'متن دکمه دریافت کاتالوگ', 'default' => 'دانلود فایل کاتالوگ جامع (PDF)', 'width' => 'half'],
                            'catalog_file_url'        => ['type' => 'text', 'label' => 'لینک دانلود فایل کاتالوگ (PDF)', 'default' => '', 'dir' => 'ltr', 'placeholder' => 'https://example.com/catalog.pdf', 'width' => 'half'],
                            'catalog_note_text'       => ['type' => 'text', 'label' => 'متن توضیحی کنار دکمه دانلود', 'default' => 'شامل +۱۲۵ محصول تخصصی · آماده ارائه به شهرداری‌ها', 'width' => 'half'],
                            'catalog_card_image'      => ['type' => 'image', 'label' => 'تصویر جلد کارت کاتالوگ', 'default' => '', 'width' => 'half'],
                            'catalog_card_notch_text' => ['type' => 'text', 'label' => 'متن ناچ خم‌دار روی تصویر کاتالوگ', 'default' => 'نسخه ۱۴۰۴ · ESE', 'width' => 'half'],
                            'catalog_card_title'      => ['type' => 'text', 'label' => 'عنوان کارت کاتالوگ', 'default' => 'کاتالوگ فنی و اجرایی', 'width' => 'half'],
                            'catalog_card_subtitle'   => ['type' => 'text', 'label' => 'زیرعنوان کارت کاتالوگ', 'default' => 'محصولات نورپردازی شهری', 'width' => 'half'],
                            'catalog_card_url'        => ['type' => 'text', 'label' => 'لینک کارت کاتالوگ (در صورت خالی ماندن، صفحه فروشگاه)', 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۹. محتوای خدمات تخصصی نورپردازی (Services)',
                        'fields' => [
                            'services_kicker' => ['type' => 'text', 'label' => 'برچسب خدمات', 'default' => 'زنجیره ارزش کامل'],
                            'services_title'  => ['type' => 'text', 'label' => 'تیتر خدمات نورپردازی', 'default' => 'خدمات مهندسی، مشاوره، طراحی و اجرای پروژه‌ها'],
                            'services_desc'   => ['type' => 'textarea', 'label' => 'توضیحات خدمات', 'default' => 'از طراحی اولیه و محاسبات لوکس نوری تا تامین اقلام، نصب در محل و گارانتی بلندمدت.'],
                            'services_autoplay'       => ['type' => 'toggle', 'label' => 'اسلاید خودکار سکشن خدمات', 'default' => '1', 'width' => 'half'],
                            'services_autoplay_speed' => ['type' => 'range', 'label' => 'سرعت اسلاید خودکار', 'unit' => 'ms', 'default' => 5000, 'min' => 3000, 'max' => 12000, 'step' => 500, 'width' => 'half'],
                            'services_items'          => [
                                'type'         => 'repeater',
                                'label'        => 'فهرست خدمات (عنوان، آیکون، توضیح و تصویر اسلاید)',
                                'button_label' => 'افزودن خدمت جدید',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان خدمت', 'default' => 'نورپردازی میادین شهری', 'width' => 'half'],
                                    'icon'  => [
                                        'type'    => 'select',
                                        'label'   => 'آیکون خدمت',
                                        'default' => 'landmark',
                                        'width'   => 'half',
                                        'choices' => [
                                            'landmark'  => 'بنای تاریخی — مناسب میادین',
                                            'milestone' => 'نشان راه — مناسب خیابان و بلوار',
                                            'waypoints' => 'گره‌های شبکه — مناسب پل و تقاطع',
                                            'sparkles'  => 'جرقه نور — مناسب المان‌های شهری',
                                            'building'  => 'ساختمان — مناسب نورپردازی نما',
                                            'sun'       => 'خورشید — مناسب نور طبیعی و پایدار',
                                            'zap'       => 'برق و انرژی',
                                        ],
                                    ],
                                    'desc'  => ['type' => 'textarea', 'label' => 'توضیحات خدمت', 'default' => 'خلق نقطه کانونی بصری در قلب شهر با المان‌های حجمی و سازه‌های نوری شاخص'],
                                    'image' => ['type' => 'image', 'label' => 'تصویر خدمت (اسلاید پیش‌نمایش)', 'default' => 'images/light-sphere.jpg'],
                                ],
                                'default'      => [
                                    ['title' => 'نورپردازی میادین شهری', 'icon' => 'landmark', 'desc' => 'خلق نقطه کانونی بصری در قلب شهر با المان‌های حجمی و سازه‌های نوری شاخص', 'image' => 'images/light-sphere.jpg'],
                                    ['title' => 'نورپردازی خیابان و بلوار', 'icon' => 'milestone', 'desc' => 'آذین‌بندی و روشنایی یکنواخت مسیرهای شهری با لوسترهای ستون و ریسه‌های IP68', 'image' => 'images/hero.jpg'],
                                    ['title' => 'نورپردازی پل و تقاطع‌ها', 'icon' => 'waypoints', 'desc' => 'نمای نورانی پل‌های سواره و پیاده با پوینت‌لایت‌های پیکسلی و والواشرهای خطی', 'image' => 'images/string-lights.jpg'],
                                    ['title' => 'طراحی و ساخت المان‌های شهری', 'icon' => 'sparkles', 'desc' => 'ساخت تونل‌های نوری و درختان هوشمند با هویت بصری اختصاصی برای هر شهر', 'image' => 'images/light-element.jpg'],
                                    ['title' => 'نورپردازی نمای ابنیه و ساختمان', 'icon' => 'building', 'desc' => 'روشنایی معماری نمای ساختمان‌های اداری، تاریخی و مراکز عمومی شهر', 'image' => 'images/chandelier.jpg'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۱۰. محتوای استانداردهای کیفیت و آب‌بندی (Standards)',
                        'fields' => [
                            'standards_kicker'=> ['type' => 'text', 'label' => 'برچسب استانداردها', 'default' => 'کنترل کیفیت تضمین‌شده'],
                            'standards_title' => ['type' => 'text', 'label' => 'تیتر بخش استانداردها', 'default' => 'گواهینامه‌های ملی و استانداردهای بین‌المللی IP68'],
                            'standards_desc'  => ['type' => 'textarea', 'label' => 'توضیحات استانداردها', 'default' => 'تمام تجهیزات تولیدی در آزمایشگاه مجهز کارخانه تحت تست نفوذ آب، گرد و غبار و شوک حرارتی قرار می‌گیرند.'],
                        ],
                    ],
                    [
                        'title' => '۱۱. محتوای گارانتی و شبکه خدمات سراسری (Warranty & Support)',
                        'fields' => [
                            'warranty_kicker' => ['type' => 'text', 'label' => 'برچسب گارانتی', 'default' => 'شبکه خدمات پس از فروش ESE'],
                            'warranty_title'  => ['type' => 'text', 'label' => 'تیتر گارانتی و پشتیبانی', 'default' => 'پشتیبانی فنی و گارانتی تعویض در سراسر ایران'],
                            'warranty_desc'   => ['type' => 'textarea', 'label' => 'توضیحات گارانتی', 'default' => 'همراهی عرفان صنعت با شهرداری‌ها و پیمانکاران پس از تحویل کالا آغاز می‌شود. ارائه نقشه‌های اجرایی، اعزام تیم نصب و ۲۴ ماه گارانتی تعویض سریع.'],
                            'phone_support'   => ['type' => 'text', 'label' => 'شماره تماس پشتیبانی گارانتی', 'default' => '۰۳۱-۹۱۰۹۱۰۱۱'],
                        ],
                    ],
                    [
                        'title' => '۱۲. محتوای مشتریان و کارفرمایان (Clients)',
                        'fields' => [
                            'clients_kicker'  => ['type' => 'text', 'label' => 'برچسب مشتریان', 'default' => 'مورد اعتماد مدیران شهری'],
                            'clients_title'   => ['type' => 'text', 'label' => 'تیتر مشتریان و سازمان‌ها', 'default' => 'همکاری افتخارآمیز با بیش از ۶۰ شهرداری و سازمان دولتی'],
                            'clients_desc'    => ['type' => 'textarea', 'label' => 'توضیحات مشتریان', 'default' => 'عرفان صنعت اصفهان افتخار تجهیز نورپردازی شاخص‌ترین میادین و پل‌های میهن عزیزمان را در کارنامه دارد.'],
                        ],
                    ],
                    [
                        'title' => '۱۳. محتوای پیش‌نمایش وبلاگ (Blog Preview)',
                        'fields' => [
                            'blog_kicker'                 => ['type' => 'text', 'label' => 'برچسب وبلاگ', 'default' => 'دانش مهندسی روشنایی'],
                            'blog_title'                  => ['type' => 'text', 'label' => 'تیتر وبلاگ', 'default' => 'جدیدترین مقالات و راهنماهای نورپردازی شهری'],
                            'blog_desc'                   => ['type' => 'textarea', 'label' => 'توضیحات وبلاگ', 'default' => 'اصول طراحی نورپردازی، استانداردهای لوکس و بررسی تازه‌ترین فناوری‌های LED در جهان.'],
                            'blog_count'                  => ['type' => 'number', 'label' => 'تعداد مقالات نمایشی در صفحه اصلی', 'default' => 4, 'min' => 1, 'max' => 12, 'width' => 'half'],
                            'home_blog_layout'            => [
                                'type'    => 'select',
                                'label'   => 'سبک چیدمان بخش وبلاگ در صفحه اصلی',
                                'default' => 'grid',
                                'choices' => [
                                    'grid'     => 'گرید کارت‌ها (استاندارد)',
                                    'carousel' => 'اسکرول افقی / کاروسل',
                                    'masonry'  => 'ماسونری (Masonry)',
                                    'magazine' => 'مجله‌ای (مقاله اول شاخص + بقیه)',
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_columns'           => [
                                'type'    => 'select',
                                'label'   => 'تعداد ستون در دسکتاپ',
                                'default' => '4',
                                'choices' => [
                                    '2' => '۲ ستون',
                                    '3' => '۳ ستون',
                                    '4' => '۴ ستون',
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_card_style'        => [
                                'type'    => 'select',
                                'label'   => 'سبک طراحی کارت مقالات در صفحه اصلی',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                            'home_blog_orderby'           => [
                                'type'    => 'select',
                                'label'   => 'ترتیب نمایش مقالات',
                                'default' => 'date',
                                'choices' => [
                                    'date'          => 'جدیدترین مقالات',
                                    'modified'      => 'آخرین بروزرسانی',
                                    'comment_count' => 'پربحث‌ترین مقالات',
                                    'rand'          => 'نمایش تصادفی',
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_category'          => [
                                'type'    => 'select',
                                'label'   => 'فیلتر دسته‌بندی مقالات',
                                'default' => '0',
                                'choices' => self::getBlogCategoryChoices(),
                                'width'   => 'half',
                            ],
                            'home_blog_carousel_autoplay' => [
                                'type'    => 'toggle',
                                'label'   => 'پخش خودکار در حالت اسکرول افقی / کاروسل',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'blog_btn_enabled'            => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش دکمه مشاهده آرشیو مقالات',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'blog_btn_text'               => ['type' => 'text', 'label' => 'متن دکمه آرشیو مقالات', 'default' => 'مشاهده آرشیو مقالات', 'width' => 'half'],
                            'blog_btn_url'                => ['type' => 'text', 'label' => 'لینک دلخواه دکمه آرشیو مقالات', 'desc' => 'در صورت خالی بودن، لینک صفحه وبلاگ به‌صورت خودکار استفاده می‌شود.', 'default' => '', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۱۴. محتوای فراخوان اقدام و استعلام سریع (Contact CTA)',
                        'fields' => [
                            'consult_kicker'  => ['type' => 'text', 'label' => 'برچسب مشاوره', 'default' => 'مشاوره تخصصی رایگان'],
                            'consult_title'   => ['type' => 'text', 'label' => 'تیتر جعبه مشاوره', 'default' => 'نیاز به طراحی نورپردازی یا برآورد متراژ و هزینه دارید؟'],
                            'consult_desc'    => ['type' => 'textarea', 'label' => 'توضیحات مشاوره', 'default' => 'مهندسان فنی عرفان صنعت با بررسی ابعاد پروژه، شبیه‌سازی سه‌بعدی و برآورد تجهیزات بهترین راهکار را ارائه می‌دهند.'],
                            'consult_phone'   => ['type' => 'text', 'label' => 'شماره تماس کارشناس مشاوره', 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half'],
                            'consult_btn_text'=> ['type' => 'text', 'label' => 'متن دکمه ثبت درخواست', 'default' => 'درخواست تماس کارشناس', 'width' => 'half'],
                            'consult_btn_url' => ['type' => 'text', 'label' => 'لینک دکمه استعلام', 'default' => '/contact/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۱۵. محتوای اطلاعات تماس و شعب (Branches Info)',
                        'fields' => [
                            'branches_kicker'     => ['type' => 'text', 'label' => 'برچسب شعب', 'default' => 'مراجعه حضوری و بازدید از خط تولید'],
                            'branches_title'      => ['type' => 'text', 'label' => 'تیتر شعب و کارخانه‌ها', 'default' => 'نشانی کارخانه و دفتر مرکزی اصفهان'],
                            'branches_desc'       => ['type' => 'textarea', 'label' => 'توضیحات شعب', 'default' => 'محل استقرار کارخانه، خطوط مونتاژ و دفتر مرکزی فروش شرکت عرفان صنعت اصفهان.'],
                            'branches_address'    => ['type' => 'textarea', 'label' => 'نشانی کارخانه در سکشن صفحه اصلی', 'desc' => 'در صورت خالی بودن، از نشانی رسمی کارخانه (برگه تماس) استفاده می‌شود.', 'default' => ''],
                            'postal_code_factory' => ['type' => 'text', 'label' => 'کد پستی کارخانه', 'default' => '8418148678', 'width' => 'half'],
                            'factory_map_url'     => ['type' => 'text', 'label' => 'لینک نقشه و مسیریابی کارخانه', 'default' => '/contact/', 'width' => 'half'],
                            'branches'            => [
                                'type'         => 'repeater',
                                'label'        => 'فهرست شعب و مراکز استقرار',
                                'button_label' => 'افزودن شعبه / مرکز جدید',
                                'fields'       => [
                                    'name'    => ['type' => 'text', 'label' => 'نام مرکز / شعبه', 'default' => 'کارخانه دانش‌بنیان عرفان صنعت اصفهان (ESE)'],
                                    'city'    => ['type' => 'text', 'label' => 'شهر و منطقه صنعتی', 'default' => 'اصفهان · شهرک صنعتی برق و الکترونیک', 'width' => 'half'],
                                    'phone'   => ['type' => 'text', 'label' => 'تلفن تماس', 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                                    'address' => ['type' => 'textarea', 'label' => 'آدرس کامل', 'default' => 'شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹'],
                                    'map_url' => ['type' => 'text', 'label' => 'لینک نقشه و مسیریابی', 'default' => '/contact/'],
                                ],
                                'default'      => [
                                    [
                                        'name'    => 'کارخانه دانش‌بنیان عرفان صنعت اصفهان (ESE)',
                                        'city'    => 'اصفهان · شهرک صنعتی برق و الکترونیک',
                                        'phone'   => '۰۳۱-۹۱۰۹۱۰۱۱',
                                        'address' => 'شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹',
                                        'map_url' => '/contact/',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 7. صفحات تکی و برچسب‌ها (Singles) */
            'singles' => [
                'label' => 'صفحات تکی و برچسب‌ها',
                'icon'  => 'dashicons-media-text',
                'panels' => [
                    [
                        'title' => 'تنظیمات صفحه تک‌محصول (Single Product)',
                        'fields' => [
                            'spd_btn'                      => ['type' => 'text', 'label' => 'متن دکمه خرید و استعلام محصول', 'default' => 'استعلام قیمت و خرید رسمی', 'width' => 'half'],
                            'spd_specs'                    => ['type' => 'text', 'label' => 'عنوان تب مشخصات فنی', 'default' => 'مشخصات فنی و استانداردها', 'width' => 'half'],
                            'spd_content'                  => ['type' => 'toggle', 'label' => 'نمایش تب توضیحات تکمیلی محصول', 'default' => 1, 'width' => 'half'],
                            'spd_content_title'            => ['type' => 'text', 'label' => 'عنوان بخش توضیحات محصول', 'default' => 'توضیحات و کاربردهای محصول', 'width' => 'half'],
                            'spd_features'                 => ['type' => 'text', 'label' => 'عنوان ویژگی‌های محصول', 'default' => 'ویژگی‌های کلیدی محصول', 'width' => 'half'],
                            'sp_related_title'             => ['type' => 'text', 'label' => 'عنوان بخش محصولات مرتبط و مشابه', 'default' => 'محصولات مرتبط و مشابه', 'width' => 'half'],
                            'spd_specs_tab_enabled'        => ['type' => 'toggle', 'label' => 'نمایش تب مشخصات فنی محصول', 'default' => 1, 'width' => 'half'],
                            'spd_install_tab_enabled'      => ['type' => 'toggle', 'label' => 'نمایش تب نصب و نگهداری', 'default' => 1, 'width' => 'half'],
                            'spd_docs_tab_enabled'         => ['type' => 'toggle', 'label' => 'نمایش تب فایل‌ها و کاتالوگ', 'default' => 1, 'width' => 'half'],
                            'spd_reviews_tab_enabled'      => ['type' => 'toggle', 'label' => 'نمایش تب دیدگاه‌ها و نظرات', 'default' => 1, 'width' => 'half'],
                            'spd_related_projects_enabled' => ['type' => 'toggle', 'label' => 'نمایش بخش پروژه‌های مرتبط در تک‌محصول', 'default' => 1, 'width' => 'half'],
                            'spd_faq_enabled'              => ['type' => 'toggle', 'label' => 'نمایش بخش سوالات متداول در تک‌محصول', 'default' => 1, 'width' => 'half'],
                            'spd_related_products_enabled' => ['type' => 'toggle', 'label' => 'نمایش بخش محصولات مشابه در تک‌محصول', 'default' => 1, 'width' => 'half'],
                            'spd_bento_dock_enabled'       => ['type' => 'toggle', 'label' => 'نمایش کارت تضمین‌ها (Bento Dock) در سایدبار محصول', 'default' => 1, 'width' => 'half'],
                            'sp_related_products_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت محصولات مشابه در صفحه محصول',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'sp_projects_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت پروژه‌های مرتبط در صفحه محصول',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => 'تنظیمات صفحه تک‌پروژه (Single Project)',
                        'fields' => [
                            'spr_btn'                  => ['type' => 'text', 'label' => 'متن دکمه استعلام پروژه', 'default' => 'استعلام اجرای پروژه مشابه', 'width' => 'half'],
                            'spr_specs'                => ['type' => 'text', 'label' => 'عنوان جدول مشخصات پروژه', 'default' => 'مشخصات فنی و اجرایی پروژه', 'width' => 'half'],
                            'spr_lightbox_on'          => ['type' => 'toggle', 'label' => 'فعال بودن مدال لایت‌باکس بزرگنمایی تصاویر', 'default' => 1, 'width' => 'half'],
                            'spr_video_on'             => ['type' => 'toggle', 'label' => 'نمایش ویدیوی مستند پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_stats_enabled'        => ['type' => 'toggle', 'label' => 'نمایش نوار آمار ۴ ستونه پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_gallery_enabled'      => ['type' => 'toggle', 'label' => 'نمایش گالری تصاویر پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_specs_enabled'        => ['type' => 'toggle', 'label' => 'نمایش جدول مشخصات فنی پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_highlights_enabled'   => ['type' => 'toggle', 'label' => 'نمایش باکس دستاوردها و ویژگی‌های پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_used_products_enabled'=> ['type' => 'toggle', 'label' => 'نمایش بخش محصولات استفاده‌شده در پروژه', 'default' => 1, 'width' => 'half'],
                            'spr_related_enabled'      => ['type' => 'toggle', 'label' => 'نمایش بخش پروژه‌های مرتبط', 'default' => 1, 'width' => 'half'],
                            'spr_video_title'          => ['type' => 'text', 'label' => 'عنوان بخش ویدیوی پروژه', 'default' => 'مستند ویدیویی اجرای پروژه در شب', 'width' => 'half'],
                            'used_products_title'      => ['type' => 'text', 'label' => 'عنوان بخش محصولات استفاده شده', 'default' => 'تجهیزات و محصولات استفاده شده در این پروژه', 'width' => 'half'],
                            'spr_used_products_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت محصولات استفاده‌شده در صفحه پروژه',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'spr_related_projects_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت پروژه‌های مرتبط در صفحه پروژه',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => 'تنظیمات صفحه آرشیو پروژه‌ها (Projects Archive)',
                        'fields' => [
                            'arc_prj_hero_enabled'    => ['type' => 'toggle', 'label' => 'نمایش بنر هیرو آرشیو پروژه‌ها', 'default' => 1, 'width' => 'half'],
                            'arc_prj_filters_enabled' => ['type' => 'toggle', 'label' => 'نمایش نوار فیلترها و جستجوی پروژه‌ها', 'default' => 1, 'width' => 'half'],
                            'arc_prj_eyebrow'         => ['type' => 'text', 'label' => 'برچسب بالای هدر آرشیو پروژه‌ها', 'default' => 'کارنامه اجرایی عرفان صنعت', 'width' => 'half'],
                            'arc_prj_title'           => ['type' => 'text', 'label' => 'عنوان اصلی صفحه آرشیو پروژه‌ها', 'default' => 'پروژه‌های نورپردازی شهری و صنعتی در سراسر کشور', 'width' => 'half'],
                            'arc_prj_desc'            => ['type' => 'textarea', 'label' => 'متن توضیحی سربرگ آرشیو پروژه‌ها', 'default' => 'گزیده‌ای از شاخص‌ترین المان‌های نوری، خورشیدنماها و نورپردازی ابنیه شهری اجرا شده برای شهرداری‌ها و سازمان‌های کشور.'],
                            'arc_prj_image'           => ['type' => 'image', 'label' => 'تصویر پس‌زمینه هدر آرشیو پروژه‌ها', 'default' => ''],
                            'arc_prj_cols'            => ['type' => 'select', 'label' => 'تعداد ستون‌های گرید پروژه‌ها در دسکتاپ', 'default' => '3', 'choices' => ['2' => 'دو ستونه (بزرگ)', '3' => 'سه ستونه (استاندارد)', '4' => 'چهار ستونه (متراکم)'], 'width' => 'half'],
                            'arc_prj_cta'             => ['type' => 'toggle', 'label' => 'نمایش سکشن فراخوان اقدام (CTA) در انتهای آرشیو پروژه‌ها', 'default' => 1, 'width' => 'half'],
                            'projects_archive_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت پروژه‌ها در آرشیو پروژه‌ها',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'full',
                            ],
                        ],
                    ],
                    [
                        'title' => 'تنظیمات برگه حساب کاربری (My Account)',
                        'desc'  => 'مدیریت تیتراژ، توضیحات پروفایل، دسترسی‌های سریع و پشتیبانی در میز کار مشتریان.',
                        'fields' => [
                            'myaccount_title'         => ['type' => 'text', 'label' => 'تیتر سربرگ خوش‌آمدگویی', 'default' => 'میز کار مهندسی و مدیریت سفارشات', 'width' => 'half'],
                            'myaccount_desc'          => ['type' => 'text', 'label' => 'توضیحات زیر سربرگ حساب کاربری', 'default' => 'پیگیری برخط سفارشات، پیش‌فاکتورها، استعلام‌های فنی و اسناد مهندسی', 'width' => 'half'],
                            'myaccount_support_phone' => ['type' => 'text', 'label' => 'شماره پشتیبانی سفارشات حساب کاربری', 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                            'myaccount_support_desc'  => ['type' => 'textarea', 'label' => 'متن راهنمای پشتیبانی در سایدبار', 'default' => 'برای پیگیری سفارشات یا دریافت پیش‌فاکتور، با واحد فروش تماس بگیرید.'],
                            'myaccount_inquiry_url'   => ['type' => 'text', 'label' => 'لینک دکمه ثبت استعلام جدید', 'default' => '/contact/', 'width' => 'half'],
                            'myaccount_catalog_url'   => ['type' => 'text', 'label' => 'لینک دانلود کاتالوگ جامع در پنل', 'default' => '/shop/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'تنظیمات برگه وبلاگ و آرشیو مقالات (Blog Archive)',
                        'fields' => [
                            'blog_archive_hero_enabled' => ['type' => 'toggle', 'label' => 'نمایش بنر هیرو و اسلایدر وبلاگ', 'default' => 1, 'width' => 'half'],
                            'blog_archive_cats_enabled' => ['type' => 'toggle', 'label' => 'نمایش نوار دسته‌بندی‌های وبلاگ', 'default' => 1, 'width' => 'half'],
                            'blog_archive_kicker'       => ['type' => 'text', 'label' => 'برچسب بالای هیرو وبلاگ', 'default' => 'مجله تخصصی روشنایی و نورپردازی شهری', 'width' => 'half'],
                            'blog_archive_title'        => ['type' => 'text', 'label' => 'عنوان اصلی صفحه وبلاگ', 'default' => 'وبلاگ و مقالات تخصصی عرفان صنعت', 'width' => 'half'],
                            'blog_archive_desc'         => ['type' => 'textarea', 'label' => 'توضیح زیر عنوان وبلاگ', 'default' => 'تازه‌ترین راهنماهای فنی، استانداردهای نورپردازی شهری و مقالات تخصصی مهندسی روشنایی.'],
                            'post_card_style'           => [
                                'type'    => 'select',
                                'label'   => 'سبک پیش‌فرض کارت مقاله (سراسری)',
                                'desc'    => 'سبک پایه کارت‌های مقاله در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.',
                                'default' => 'classic',
                                'choices' => self::getCardStyleChoices('post', false),
                                'width'   => 'half',
                            ],
                            'blog_archive_card_style'   => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت مقاله در آرشیو وبلاگ و دسته‌بندی‌ها',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                            'blog_archive_layout'       => [
                                'type'    => 'select',
                                'label'   => 'چیدمان نمایش مقالات در آرشیو وبلاگ و دسته‌بندی‌ها',
                                'default' => 'grid',
                                'choices' => [
                                    'grid'     => 'گرید کارت‌ها (استاندارد)',
                                    'masonry'  => 'ماسونری (Masonry)',
                                    'magazine' => 'مجله‌ای (مقاله اول شاخص + بقیه)',
                                ],
                                'width'   => 'half',
                            ],
                            'blog_archive_columns'      => [
                                'type'    => 'select',
                                'label'   => 'تعداد ستون‌های دسکتاپ در آرشیو وبلاگ',
                                'default' => '3',
                                'choices' => [
                                    '2' => '۲ ستون',
                                    '3' => '۳ ستون',
                                    '4' => '۴ ستون',
                                ],
                                'width'   => 'half',
                            ],
                            'post_card_show_category'   => ['type' => 'toggle', 'label' => 'نمایش برچسب دسته‌بندی روی کارت مقاله', 'default' => 1, 'width' => 'third'],
                            'post_card_show_date'       => ['type' => 'toggle', 'label' => 'نمایش تاریخ انتشار روی کارت مقاله', 'default' => 1, 'width' => 'third'],
                            'post_card_show_read_time'  => ['type' => 'toggle', 'label' => 'نمایش مدت زمان مطالعه روی کارت مقاله', 'default' => 1, 'width' => 'third'],
                            'post_card_show_excerpt'    => ['type' => 'toggle', 'label' => 'نمایش خلاصه متن روی کارت مقاله', 'default' => 1, 'width' => 'half'],
                            'post_card_show_author'     => ['type' => 'toggle', 'label' => 'نمایش نام نویسنده روی کارت مقاله', 'default' => 1, 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'تنظیمات بخش‌های مقالات تکی (Single Post Sections)',
                        'fields' => [
                            'single_toc_enabled'            => ['type' => 'toggle', 'label' => 'نمایش فهرست سرفصل‌های مقاله (TOC)', 'default' => 1, 'width' => 'third'],
                            'single_share_enabled'          => ['type' => 'toggle', 'label' => 'نمایش دکمه‌های اشتراک‌گذاری مقاله', 'default' => 1, 'width' => 'third'],
                            'single_related_enabled'        => ['type' => 'toggle', 'label' => 'نمایش بخش مقالات مرتبط و پیشنهادی', 'default' => 1, 'width' => 'third'],
                            'single_related_title'          => ['type' => 'text', 'label' => 'عنوان بخش مقالات مرتبط', 'default' => 'مقالات مرتبط و پیشنهادی'],
                            'single_related_post_card_style'=> [
                                'type'    => 'select',
                                'label'   => 'سبک کارت مقالات مرتبط در صفحه تک‌نوشته',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'full',
                            ],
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
                            'btn_buy_text'       => ['type' => 'text', 'label' => 'متن دکمه خرید آنلاین', 'default' => 'افزودن به سبد خرید و پیش‌فاکتور', 'width' => 'half'],
                            'btn_inquiry_text'   => ['type' => 'text', 'label' => 'متن دکمه استعلام قیمت و پیش‌فاکتور', 'default' => 'استعلام قیمت و مشاوره رسمی', 'width' => 'half'],
                            'badge_ip68_text'    => ['type' => 'text', 'label' => 'متن برچسب استاندارد ضدآب', 'default' => 'استاندارد عایق IP68', 'width' => 'half'],
                            'badge_warranty_text'=> ['type' => 'text', 'label' => 'متن برچسب گارانتی', 'default' => '۲۴ ماه گارانتی تعویض', 'width' => 'half'],
                            'pdf_catalog_text'   => ['type' => 'text', 'label' => 'متن دکمه دانلود کاتالوگ محصول', 'default' => 'دانلود کاتالوگ و مشخصات فنی (PDF)', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'طراحی و استایل کارت‌های محصول و پروژه (Product & Project Cards)',
                        'desc'  => 'انتخاب سبک پیش‌فرض و سبک اختصاصی کارت‌های محصول و پروژه در فروشگاه، صفحه اصلی، آرشیوها و جستجو.',
                        'fields' => [
                            'product_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک پیش‌فرض کارت محصول (سراسری)',
                                'desc'    => 'سبک پایه کارت‌های محصول در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.',
                                'default' => 'style-1',
                                'choices' => self::getCardStyleChoices('product', false),
                                'width'   => 'half',
                            ],
                            'project_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک پیش‌فرض کارت پروژه (سراسری)',
                                'desc'    => 'سبک پایه کارت‌های پروژه در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.',
                                'default' => 'card-1',
                                'choices' => self::getCardStyleChoices('project', false),
                                'width'   => 'half',
                            ],
                            'shop_archive_product_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت محصول در آرشیو فروشگاه و دسته‌بندی‌ها',
                                'default' => 'shop',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'archive_search_product_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت محصول در آرشیو عمومی و نتایج جستجو',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'archive_search_project_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت پروژه در آرشیو عمومی و نتایج جستجو',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'half',
                            ],
                            'archive_search_post_card_style' => [
                                'type'    => 'select',
                                'label'   => 'سبک کارت مقاله در آرشیو عمومی و نتایج جستجو',
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => 'هدر و بنر بالای دسته‌بندی محصولات (Category Header)',
                        'desc'  => 'تنظیمات نمایش نوار زیردسته‌ها و دکمه‌های هدر بالای صفحه دسته‌بندی.',
                        'fields' => [
                            'shop_show_subcategories' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش نوار زیردسته‌ها',
                                'desc'    => 'در صورتی که دسته‌بندی دارای زیرشاخه باشد، نوار زیردسته‌ها با تعداد کالاها نمایش داده شود.',
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_show_inquiry_btn' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش دکمه استعلام قیمت پروژه',
                                'desc'    => 'نمایش دکمه تماس و استعلام سریع قیمت پروژه‌ای در کارت هدر.',
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_inquiry_btn_text' => [
                                'type'    => 'text',
                                'label'   => 'متن دکمه استعلام قیمت',
                                'default' => 'استعلام قیمت',
                                'width'   => 'half',
                            ],
                            'shop_hero_enabled' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش بخش هیرو و بنر بالای فروشگاه',
                                'desc'    => 'در صورت غیرفعال کردن، بنر هدر بالای صفحه دسته‌بندی و فروشگاه نمایش داده نمی‌شود.',
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_hero_show_status' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش نشان «محصول موجود و آماده تحویل» در هیرو فروشگاه',
                                'desc'    => 'نمایش یا عدم نمایش برچسب تعداد محصولات موجود و آماده تحویل در بالای بخش هیرو فروشگاه و دسته‌بندی‌ها.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_hero_image' => [
                                'type'    => 'image',
                                'label'   => 'تصویر پیش‌فرض بنر هدر فروشگاه',
                                'desc'    => 'در صورتی که دسته‌بندی تصویر اختصاصی نداشته باشد، این تصویر نمایش داده می‌شود.',
                                'default' => '',
                                'width'   => 'half',
                            ],
                            'shop_show_catalog_btn' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش دکمه دانلود کاتالوگ در کارت هیرو فروشگاه',
                                'desc'    => 'نمایش دکمه دریافت فایل PDF کاتالوگ در پایین اسلایدر هدر فروشگاه.',
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_hero_slider_speed' => [
                                'type'    => 'range',
                                'label'   => 'زمان تغییر خودکار اسلایدر هیرو فروشگاه',
                                'desc'    => 'مدت زمان مکث روی هر اسلاید بر حسب میلی‌ثانیه (مثلاً ۴۰۰۰ یعنی ۴ ثانیه).',
                                'unit'    => 'ms',
                                'default' => 4000,
                                'min'     => 1500,
                                'max'     => 15000,
                                'step'    => 500,
                                'width'   => 'half',
                            ],
                            'shop_catalog_btn_text' => [
                                'type'    => 'text',
                                'label'   => 'متن دکمه دانلود کاتالوگ فروشگاه',
                                'default' => 'دانلود کاتالوگ',
                                'width'   => 'half',
                            ],
                            'shop_catalog_file_url' => [
                                'type'        => 'text',
                                'label'       => 'لینک دانلود فایل کاتالوگ فروشگاه (PDF)',
                                'desc'        => 'لینک مستقیم فایل PDF کاتالوگ. در صورت خالی ماندن، لینک کاتالوگ صفحه اصلی استفاده می‌شود.',
                                'default'     => '',
                                'dir'         => 'ltr',
                                'placeholder' => 'https://example.com/catalog.pdf',
                                'width'       => 'full',
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_pricing',
                        'title' => 'قیمت‌گذاری، تخفیف و حالت کاتالوگ',
                        'icon'  => 'dashicons-tag',
                        'desc'  => 'مدیریت نمایش قیمت محصولات متغیر، حالت کاتالوگ (بدون خرید آنلاین)، مخفی‌سازی قیمت و نشان تخفیف.',
                        'fields' => [
                            'shop_short_variable_price' => [
                                'type'    => 'toggle',
                                'label'   => 'کوتاه کردن قیمت بازه‌ای محصولات متغیر',
                                'desc'    => 'به جای نمایش بازه «کمترین تا بیشترین» قیمت، فقط کمترین قیمت محصول متغیر نمایش داده شود.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_variable_price_prefix' => [
                                'type'    => 'text',
                                'label'   => 'پیشوند قیمت کوتاه‌شده محصولات متغیر',
                                'desc'    => 'مثلاً «از » یا «شروع قیمت از » (فقط هنگام فعال بودن گزینه کوتاه کردن قیمت استفاده می‌شود).',
                                'default' => 'از ',
                                'width'   => 'half',
                            ],
                            'shop_catalog_mode' => [
                                'type'    => 'toggle',
                                'label'   => 'حالت کاتالوگ (غیرفعال‌سازی خرید آنلاین)',
                                'desc'    => 'دکمه‌های خرید و افزودن به سبد خرید در کل فروشگاه غیرفعال شده و همه محصولات به حالت استعلام پروژه تبدیل می‌شوند.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_hide_prices' => [
                                'type'    => 'toggle',
                                'label'   => 'مخفی کردن قیمت همه محصولات',
                                'desc'    => 'قیمت تمام کالاها مخفی شده و متن جایگزین زیر نمایش داده می‌شود.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_hide_price_text' => [
                                'type'    => 'text',
                                'label'   => 'متن جایگزین هنگام مخفی بودن قیمت',
                                'default' => 'تماس برای قیمت',
                                'width'   => 'half',
                            ],
                            'shop_show_discount_badge' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش برچسب درصد تخفیف روی کارت محصول',
                                'desc'    => 'درصد تخفیف واقعی محصولات ساده و متغیر به‌صورت خودکار محاسبه و روی کارت نمایش داده می‌شود.',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_query',
                        'title' => 'موجودی، کوئری و مرتب‌سازی فروشگاه',
                        'icon'  => 'dashicons-sort',
                        'desc'  => 'تنظیمات تعداد کالا در هر صفحه، مرتب‌سازی پیش‌فرض و مدیریت نمایش کالاهای ناموجود.',
                        'fields' => [
                            'shop_per_page' => [
                                'type'    => 'select',
                                'label'   => 'تعداد محصولات در هر صفحه فروشگاه',
                                'default' => '9',
                                'choices' => [
                                    '6'  => '۶ محصول',
                                    '9'  => '۹ محصول (پیشنهادی)',
                                    '12' => '۱۲ محصول',
                                    '15' => '۱۵ محصول',
                                    '18' => '۱۸ محصول',
                                    '24' => '۲۴ محصول',
                                ],
                                'width'   => 'half',
                            ],
                            'shop_default_orderby' => [
                                'type'    => 'select',
                                'label'   => 'مرتب‌سازی پیش‌فرض محصولات فروشگاه',
                                'default' => 'menu_order',
                                'choices' => [
                                    'menu_order' => 'پیش‌فرض کارخانه',
                                    'date'       => 'جدیدترین محصولات',
                                    'price'      => 'ارزان‌ترین',
                                    'price-desc' => 'گران‌ترین',
                                    'popularity' => 'پرفروش‌ترین',
                                ],
                                'width'   => 'half',
                            ],
                            'shop_hide_out_of_stock' => [
                                'type'    => 'toggle',
                                'label'   => 'مخفی کردن محصولات ناموجود',
                                'desc'    => 'کالاهای ناموجود به‌طور خودکار از لیست صفحه فروشگاه و دسته‌بندی‌ها حذف می‌شوند.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_out_of_stock_last' => [
                                'type'    => 'toggle',
                                'label'   => 'انتقال خودکار محصولات ناموجود به انتهای لیست',
                                'desc'    => 'کالاهای موجود همیشه بالاتر از محصولات ناموجود نمایش داده می‌شوند.',
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_out_of_stock_badge' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش نشان «ناموجود» و کمرنگ کردن کارت',
                                'desc'    => 'روی کالاهای بدون موجودی نشان «ناموجود» نمایش داده شده و تصویر کارت کمی کمرنگ می‌شود.',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_layout_cards',
                        'title' => 'چیدمان آرشیو، سایدبار و اجزای کارت محصول',
                        'icon'  => 'dashicons-layout',
                        'desc'  => 'کنترل تعداد ستون‌ها، موقعیت سایدبار، نمایش اجزای کارت محصول و بخش‌های پایینی فروشگاه.',
                        'fields' => [
                            'shop_grid_cols' => [
                                'type'    => 'select',
                                'label'   => 'تعداد ستون‌های گرید محصولات در دسکتاپ',
                                'default' => '3',
                                'choices' => [
                                    '2' => '۲ ستونه (بزرگ)',
                                    '3' => '۳ ستونه (استاندارد)',
                                    '4' => '۴ ستونه (متراکم)',
                                ],
                                'width'   => 'half',
                            ],
                            'shop_sidebar_mode' => [
                                'type'    => 'select',
                                'label'   => 'موقعیت و نمایش سایدبار فیلترها',
                                'default' => 'right',
                                'choices' => [
                                    'right'  => 'نمایش در سمت راست (پیش‌فرض)',
                                    'left'   => 'نمایش در سمت چپ',
                                    'hidden' => 'مخفی (تمام عرض بدون سایدبار)',
                                ],
                                'width'   => 'half',
                            ],
                            'shop_hide_empty_cats' => [
                                'type'    => 'toggle',
                                'label'   => 'مخفی کردن دسته‌بندی‌های خالی در سایدبار',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_show_seo_guide' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش مقاله راهنمای خرید و سوالات متداول پایین فروشگاه',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_show_contact_cta' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش باکس مشاوره و تماس مستقیم کارخانه در انتهای فروشگاه',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_sku' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش کد محصول (SKU) روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_rating' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش امتیاز ستاره‌ای روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_views' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش تعداد بازدید روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_excerpt' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش توضیحات کوتاه روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_ip' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش نشان درجه حفاظت (IP) روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_moq' => [
                                'type'    => 'toggle',
                                'label'   => 'نمایش برچسب حداقل سفارش (MOQ) روی کارت',
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 8. برگه‌های داخلی */
            'pages' => [
                'label' => 'برگه‌های داخلی',
                'icon'  => 'dashicons-admin-page',
                'panels' => [
                    [
                        'id'    => 'page_urls',
                        'title' => 'تنظیم آدرس صفحات داخلی',
                        'icon'  => 'dashicons-admin-links',
                        'desc'  => 'تنظیم و سفارشی‌سازی آدرس (نامک یا پیوند یکتا) تمامی صفحات اصلی، برگه‌های الگو و آرشیوهای سایت. وضعیت اتصال قالب و انتشار هر برگه به صورت خودکار بررسی و اعتبارسنجی می‌شود.',
                        'fields' => [
                            'page_url_contact' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه تماس با ما (Contact Us)',
                                'desc'              => 'الگوی اختصاصی: Contact Page (page-templates/contact.php)',
                                'default'           => '/contact/',
                                'placeholder'       => '/contact/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/contact.php',
                                'target_title'      => 'تماس با ما',
                                'target_page_title' => 'تماس با ما',
                                'fallback_slugs'    => ['contact', 'contact-us', 'تماس-با-ما'],
                                'width'             => 'half',
                            ],
                            'page_url_about' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه درباره ما (About Us)',
                                'desc'              => 'الگوی اختصاصی: برگه درباره ما (page-templates/page-about.php)',
                                'default'           => '/about/',
                                'placeholder'       => '/about/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-about.php',
                                'target_title'      => 'درباره شرکت عرفان صنعت',
                                'target_page_title' => 'درباره شرکت عرفان صنعت',
                                'fallback_slugs'    => ['about', 'about-us', 'درباره-ما'],
                                'width'             => 'half',
                            ],
                            'page_url_projects' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس آرشیو پروژه‌ها (Projects Archive)',
                                'desc'              => 'آرشیو پست‌تایپ پروژه‌های نورپردازی شهری و صنعتی (projects)',
                                'default'           => '/projects/',
                                'placeholder'       => '/projects/',
                                'target_type'       => 'archive',
                                'target_post_type'  => 'projects',
                                'target_title'      => 'پروژه‌ها',
                                'target_page_title' => 'پروژه‌ها',
                                'fallback_slugs'    => ['projects'],
                                'width'             => 'half',
                            ],
                            'page_url_shop' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس فروشگاه و محصولات (Shop)',
                                'desc'              => 'برگه اصلی فروشگاه ووکامرس (محصولات و تجهیزات روشنایی)',
                                'default'           => '/shop/',
                                'placeholder'       => '/shop/',
                                'target_type'       => 'shop',
                                'target_title'      => 'فروشگاه',
                                'target_page_title' => 'فروشگاه',
                                'fallback_slugs'    => ['shop', 'products'],
                                'width'             => 'half',
                            ],
                            'page_url_blog' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس وبلاگ و مقالات (Blog)',
                                'desc'              => 'برگه مقالات و نوشته‌های وردپرس (page_for_posts)',
                                'default'           => '/blog/',
                                'placeholder'       => '/blog/',
                                'target_type'       => 'blog',
                                'target_title'      => 'وبلاگ',
                                'target_page_title' => 'وبلاگ',
                                'fallback_slugs'    => ['blog', 'articles', 'news'],
                                'width'             => 'half',
                            ],
                            'page_url_services' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه خدمات و راهکارها (Services)',
                                'desc'              => 'الگوی اختصاصی: برگه خدمات و راهکارها (page-templates/page-services.php)',
                                'default'           => '/services/',
                                'placeholder'       => '/services/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-services.php',
                                'target_title'      => 'خدمات و راهکارهای روشنایی',
                                'target_page_title' => 'خدمات و راهکارهای روشنایی',
                                'fallback_slugs'    => ['services', 'our-services', 'خدمات'],
                                'width'             => 'half',
                            ],
                            'page_url_warranty' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه شرایط گارانتی (Warranty)',
                                'desc'              => 'الگوی اختصاصی: برگه شرایط گارانتی (page-templates/page-warranty.php)',
                                'default'           => '/warranty/',
                                'placeholder'       => '/warranty/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-warranty.php',
                                'target_title'      => 'شرایط گارانتی و خدمات پس از فروش',
                                'target_page_title' => 'شرایط گارانتی و خدمات پس از فروش',
                                'fallback_slugs'    => ['warranty', 'refund_returns', 'guarantee', 'گارانتی'],
                                'width'             => 'half',
                            ],
                            'page_url_recruitment' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه فرصت‌های شغلی و استخدام (Recruitment)',
                                'desc'              => 'الگوی اختصاصی: برگه فرصت‌های شغلی و استخدام (page-templates/page-recruitment.php)',
                                'default'           => '/recruitment/',
                                'placeholder'       => '/recruitment/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-recruitment.php',
                                'target_title'      => 'فرصت‌های شغلی و استخدام',
                                'target_page_title' => 'فرصت‌های شغلی و استخدام',
                                'fallback_slugs'    => ['recruitment', 'careers', 'jobs', 'استخدام'],
                                'width'             => 'half',
                            ],
                            'page_url_faq' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه سوالات متداول (FAQ)',
                                'desc'              => 'الگوی اختصاصی: برگه سوالات متداول (page-templates/page-faq.php)',
                                'default'           => '/faq/',
                                'placeholder'       => '/faq/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-faq.php',
                                'target_title'      => 'سوالات متداول',
                                'target_page_title' => 'سوالات متداول',
                                'fallback_slugs'    => ['faq', 'questions', 'سوالات-متداول'],
                                'width'             => 'half',
                            ],
                            'page_url_licenses' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس برگه مجوزها و افتخارات (Licenses & Honors)',
                                'desc'              => 'الگوی اختصاصی: برگه مجوزها و افتخارات (page-templates/page-licenses.php)',
                                'default'           => '/licenses/',
                                'placeholder'       => '/licenses/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-licenses.php',
                                'target_title'      => 'مجوزها و افتخارات',
                                'target_page_title' => 'مجوزها و افتخارات',
                                'fallback_slugs'    => ['licenses', 'licenses-and-honors', 'honors', 'مجوزها-و-افتخارات'],
                                'width'             => 'half',
                            ],
                            'page_url_arya' => [
                                'type'              => 'page_url',
                                'label'             => 'آدرس لندینگ درب‌بازکن آریا (Arya Landing)',
                                'desc'              => 'الگوی اختصاصی: لندینگ درب‌بازکن آریا (page-templates/page-landing-arya.php)',
                                'default'           => '/arya/',
                                'placeholder'       => '/arya/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-landing-arya.php',
                                'target_title'      => 'درب‌بازکن کارتی و ریموتی آریا',
                                'target_page_title' => 'درب‌بازکن کارتی و ریموتی آریا',
                                'fallback_slugs'    => ['arya', 'landing-arya', 'arya-opener', 'آریا'],
                                'width'             => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => 'برگه تماس با ما (Contact Us)',
                        'fields' => [
                            'contact_sections_order'      => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه تماس با ما',
                                'default' => 'hero,features,channels,form-info,sales-team,map',
                                'choices' => [
                                    'hero'       => '۱. بخش هیرو، دکمه‌های تماس و نوار آمار',
                                    'features'   => '۲. کارت‌های مزایا و تضمین‌های بالای صفحه تماس',
                                    'channels'   => '۳. ۴ کارت راه‌های ارتباطی (تلفن، ایمیل، ساعات کاری، آدرس)',
                                    'form-info'  => '۴. فرم مشاوره رایگان، تصویر کارخانه و باکس طراحی روشنایی',
                                    'sales-team' => '۵. کارشناسان و تیم مهندسی فروش (کارت‌های پرسنلی)',
                                    'map'        => '۶. نقشه تعاملی موقعیت کارخانه',
                                ],
                                'toggles' => [
                                    'hero'       => 'contact_hero_enabled',
                                    'features'   => 'contact_features_enabled',
                                    'channels'   => 'contact_channels_enabled',
                                    'form-info'  => 'contact_form_info_enabled',
                                    'sales-team' => 'contact_sales_team_enabled',
                                    'map'        => 'contact_map_enabled',
                                ],
                            ],
                            'contact_hero_badge'          => ['type' => 'text', 'label' => 'نشان بالای تیتر هیرو', 'default' => 'مشاوره و استعلام قیمت رایگان', 'width' => 'half'],
                            'contact_hero_title'          => ['type' => 'text', 'label' => 'تیتر بالای صفحه تماس', 'default' => 'تماس با ما؛ پاسخگوی شما هستیم', 'width' => 'half'],
                            'contact_hero_desc'           => ['type' => 'textarea', 'label' => 'شرح صفحه تماس', 'default' => 'راه‌های ارتباط و ثبت سفارش در شرکت دانش‌بنیان عرفان صنعت اصفهان؛ مشاوره رایگان، استعلام قیمت روز و راهنمایی کامل نصب و اجرا'],
                            'contact_hero_image'          => ['type' => 'image', 'label' => 'تصویر شاخص هیرو تماس', 'default' => 'images/light-sphere.jpg', 'width' => 'half'],
                            'contact_factory_image'       => ['type' => 'image', 'label' => 'تصویر کارت کارخانه', 'default' => 'images/factory.jpg', 'width' => 'half'],
                            'contact_channels_title'      => ['type' => 'text', 'label' => 'عنوان بخش راه‌های ارتباطی (۴ کارت)', 'default' => 'راه‌های ارتباطی سریع و مستقیم', 'width' => 'half'],
                            'contact_channels_desc'       => ['type' => 'text', 'label' => 'توضیح کوتاه بخش راه‌های ارتباطی', 'default' => 'پاسخگویی مستقیم کارشناسان فروش، پشتیبانی فنی و هماهنگی بازدید از کارخانه', 'width' => 'half'],
                            'contact_stats'               => [
                                'type'         => 'repeater',
                                'label'        => 'نوار آمار پایین هیرو (۴ ستون)',
                                'button_label' => 'افزودن آمار جدید',
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => 'مقدار / عدد', 'default' => '۱۰', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => 'عنوان زیر عدد', 'default' => 'خط ویژه پاسخگویی', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۱۰', 'label' => 'خط ویژه پاسخگویی'],
                                    ['value' => '۲۸۹+', 'label' => 'مشتری فعال'],
                                    ['value' => '۲۴', 'label' => 'ماه گارانتی'],
                                    ['value' => 'رایگان', 'label' => 'مشاوره تخصصی'],
                                ],
                            ],
                            'contact_features'            => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های مزایا و تضمین‌های بالای صفحه تماس',
                                'button_label' => 'افزودن کارت مزیت جدید',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان مزیت', 'default' => 'گارانتی ۲۴ ماهه طلایی', 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => 'توضیحات کوتاه', 'default' => 'ضمانت تعویض و خدمات رسمی کارخانه', 'width' => 'half'],
                                    'icon'  => ['type' => 'text', 'label' => 'نام یا کلاس آیکون', 'default' => 'shield-check', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['title' => 'گارانتی ۲۴ ماهه طلایی', 'desc' => 'ضمانت تعویض و خدمات رسمی کارخانه', 'icon' => 'shield-check'],
                                    ['title' => 'ارسال سریع به سراسر کشور', 'desc' => 'تحویل باربری و اکسپرس پروژه‌ای', 'icon' => 'truck'],
                                    ['title' => 'پشتیبانی فنی و مهندسی', 'desc' => 'مشاوره تخصصی روشنایی و طراحی', 'icon' => 'headset'],
                                    ['title' => 'مشاوره رایگان پیش از خرید', 'desc' => 'محاسبه لوکس نوری و بهینه‌سازی بودجه', 'icon' => 'calculator'],
                                ],
                            ],
                            'contact_sales_team_title'    => ['type' => 'text', 'label' => 'تیتر بخش کارشناسان فروش', 'default' => 'کارشناسان و تیم مهندسی فروش', 'width' => 'half'],
                            'contact_sales_team_desc'     => ['type' => 'textarea', 'label' => 'توضیحات بخش کارشناسان فروش', 'default' => 'ارتباط مستقیم با کارشناسان فروش جهت استعلام قیمت، مشاوره فنی و پیگیری پروژه‌ها'],
                            'contact_sales_team'          => [
                                'type'         => 'repeater',
                                'label'        => 'فهرست کارشناسان و نیروهای فروش (کارت‌های پرسنلی)',
                                'button_label' => 'افزودن کارشناس فروش جدید',
                                'fields'       => [
                                    'name'     => ['type' => 'text', 'label' => 'نام و نام خانوادگی', 'default' => 'آقای مرتضی کامرانی', 'width' => 'half'],
                                    'role'     => ['type' => 'text', 'label' => 'سمت شغلی / سازمانی', 'default' => 'پشتیبانی فروش', 'width' => 'half'],
                                    'phone'    => ['type' => 'text', 'label' => 'شماره تماس مستقیم (موبایل)', 'default' => '09139330097', 'width' => 'half'],
                                    'avatar'   => ['type' => 'image', 'label' => 'تصویر پرسنلی / آواتار', 'default' => 'assets/images/team/kamrani.jpg', 'width' => 'half'],
                                    'whatsapp' => ['type' => 'text', 'label' => 'شماره یا لینک پیام‌رسان (اختیاری)', 'default' => '09139330097', 'width' => 'half'],
                                ],
                                'default'      => [
                                    [
                                        'name'     => 'آقای مرتضی کامرانی',
                                        'role'     => 'پشتیبانی فروش',
                                        'phone'    => '09139330097',
                                        'avatar'   => 'assets/images/team/kamrani.jpg',
                                        'whatsapp' => '09139330097',
                                    ],
                                    [
                                        'name'     => 'آقای فرزین داستانیان',
                                        'role'     => 'کارشناس فروش',
                                        'phone'    => '09130559025',
                                        'avatar'   => 'assets/images/team/dastanian.jpg',
                                        'whatsapp' => '09130559025',
                                    ],
                                    [
                                        'name'     => 'آقای علی حیدری',
                                        'role'     => 'سرپرست فروش',
                                        'phone'    => '09130559026',
                                        'avatar'   => 'assets/images/team/heidari.jpg',
                                        'whatsapp' => '09130559026',
                                    ],
                                    [
                                        'name'     => 'آقای مصطفی ابراهیم زاده',
                                        'role'     => 'کارشناس فروش',
                                        'phone'    => '09137976918',
                                        'avatar'   => 'assets/images/team/ebrahimzadeh.jpg',
                                        'whatsapp' => '09137976918',
                                    ],
                                    [
                                        'name'     => 'خانم حبیب الهی',
                                        'role'     => 'پشتیبانی فروش',
                                        'phone'    => '09130559024',
                                        'avatar'   => 'assets/images/team/habibolahi.jpg',
                                        'whatsapp' => '09130559024',
                                    ],
                                    [
                                        'name'     => 'خانم قربانی',
                                        'role'     => 'حسابدار فروش',
                                        'phone'    => '09137976916',
                                        'avatar'   => 'assets/images/team/ghorbani.jpg',
                                        'whatsapp' => '09137976916',
                                    ],
                                ],
                            ],
                            'contact_form_badge'          => ['type' => 'text', 'label' => 'نشان بالای فرم', 'default' => 'فرم درخواست مشاوره رایگان', 'width' => 'half'],
                            'contact_form_title'          => ['type' => 'text', 'label' => 'تیتر فرم مشاوره و استعلام', 'default' => 'فرم درخواست مشاوره رایگان', 'width' => 'half'],
                            'contact_form_desc'           => ['type' => 'textarea', 'label' => 'توضیحات فرم', 'default' => 'اطلاعات پروژه خود را ثبت کنید؛ کارشناسان ما در سریع‌ترین زمان با شما تماس می‌گیرند. اگر طرح خاص و موردنظر خودتان را دارید، می‌توانیم آن را به صورت کامل پیاده‌سازی کنیم.'],
                            'contact_faq_title'           => ['type' => 'text', 'label' => 'عنوان باکس راهنمای طراحی روشنایی', 'default' => 'آیا خدمات طراحی روشنایی هم ارائه می‌دهید؟'],
                            'contact_faq_desc'            => ['type' => 'textarea', 'label' => 'متن باکس راهنمای طراحی روشنایی', 'default' => 'بله، تیم متخصص ما خدمات طراحی روشنایی را برای پروژه‌های مختلف شهری، تجاری و صنعتی ارائه می‌دهد. ما با در نظر گرفتن نیازهای شما و اصول طراحی روشنایی، بهترین راهکارها را پیشنهاد می‌دهیم. البته اگر شما خود نیز طرحی خاص و موردنظرتان را دارید، می‌توانیم به صورت کامل آن طرح را پیاده‌سازی کنیم.'],
                            'contact_phone_sales'         => ['type' => 'text', 'label' => 'تلفن دفتر فروش (۱۰ خط ویژه)', 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                            'contact_phone_factory'       => ['type' => 'text', 'label' => 'تلفن ثابت کارخانه و دفتر', 'default' => '۰۳۱-۳۳۸۰۱۰۰۰', 'width' => 'half'],
                            'contact_phone_support'       => ['type' => 'text', 'label' => 'شماره پشتیبانی گارانتی', 'default' => '۰۹۱۳۰۵۵۹۰۲۶', 'width' => 'half'],
                            'email_contact'               => ['type' => 'text', 'label' => 'پست الکترونیکی سازمانی', 'default' => 'info@erfansanat.com', 'width' => 'half'],
                            'contact_address_office'      => ['type' => 'textarea', 'label' => 'نشانی دفتر مرکزی و بازرگانی', 'default' => 'اصفهان، خیابان فردوسی، ساختمان اداری عرفان صنعت، طبقه دوم'],
                            'address_office'              => ['type' => 'textarea', 'label' => 'نشانی دفتر مرکزی (سازگاری)', 'default' => 'اصفهان، خیابان فردوسی، ساختمان اداری عرفان صنعت'],
                            'contact_address_factory'     => ['type' => 'textarea', 'label' => 'نشانی کارخانه و خط تولید', 'default' => 'خمینی‌شهر، شهرک صنعتی برق و الکترونیک'],
                            'address_factory'             => ['type' => 'textarea', 'label' => 'نشانی کارخانه (سازگاری)', 'default' => 'اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹'],
                            'contact_working_hours'       => ['type' => 'text', 'label' => 'ساعات کاری رسمی', 'default' => '۷ صبح تا ۴:۳۰ بعدازظهر', 'width' => 'half'],
                            'contact_working_hours_shift' => ['type' => 'text', 'label' => 'روزهای کاری و پشتیبانی', 'default' => 'شنبه تا پنجشنبه', 'width' => 'half'],
                            'contact_map_iframe'          => [
                                'type'    => 'code',
                                'label'   => 'کد آی‌فریم نقشه تعاملی (گوگل مپ / نشان / بلد)',
                                'default' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d107474.34752538965!2d51.58319688461775!3d32.66228308477023!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3fbc35fe8c326799%3A0x729729d71c16fb38!2sIsfahan%2C%20Isfahan%20Province%2C%20Iran!5e0!3m2!1sen!2s!4v1700000000000!5m2!1sen!2s" width="100%" height="320" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>',
                            ],
                        ],
                    ],
                    [
                        'title' => 'برگه فرصت‌های شغلی و استخدام (Recruitment)',
                        'fields' => [
                            'recruit_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه استخدام',
                                'default' => 'hero,jobs,form',
                                'choices' => [
                                    'hero' => '۱. هدر و مزایای همکاری',
                                    'jobs' => '۲. فهرست موقعیت‌های شغلی باز',
                                    'form' => '۳. فرم ارسال رزومه و درخواست همکاری',
                                ],
                                'toggles' => [
                                    'hero' => 'recruit_hero_enabled',
                                    'jobs' => 'recruit_jobs_enabled',
                                    'form' => 'recruit_form_enabled',
                                ],
                            ],
                            'recruit_title'       => ['type' => 'text', 'label' => 'تیتر برگه استخدام', 'default' => 'پیوستن به تیم مهندسی و بازرگانی عرفان صنعت'],
                            'recruit_desc'        => ['type' => 'textarea', 'label' => 'توضیحات استخدام', 'default' => 'ما مشتاق همکاری با متخصصان خلاق در زمینه الکترونیک، فروش و کنترل کیفیت هستیم.'],
                            'recruit_perk1'       => ['type' => 'text', 'label' => 'مزیت شغلی ۱', 'default' => 'بیمه تامین اجتماعی، بیمه تکمیلی و مزایای رفاهی'],
                            'recruit_perk2'       => ['type' => 'text', 'label' => 'مزیت شغلی ۲', 'default' => 'محیط پویا، دانش‌بنیان و امکان ارتقای شغلی'],
                            'recruit_perk3'       => ['type' => 'text', 'label' => 'مزیت شغلی ۳', 'default' => 'حقوق منظم و پاداش مبتنی بر عملکرد'],
                            'recruit_jobs'        => [
                                'type'         => 'repeater',
                                'label'        => 'موقعیت‌های شغلی باز',
                                'button_label' => 'افزودن موقعیت شغلی',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان شغل', 'default' => 'کارشناس فنی و مونتاژ الکترونیک', 'width' => 'half'],
                                    'dept'  => ['type' => 'text', 'label' => 'واحد سازمانی', 'default' => 'خط تولید و فنی', 'width' => 'half'],
                                    'type'  => ['type' => 'text', 'label' => 'نوع همکاری', 'default' => 'تمام وقت', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => 'شرح وظایف و شرایط', 'default' => 'آشنایی با لحیم‌کاری قطعات الکترونیکی، تست و عایق‌کاری ریسه‌ها و باکس‌های کنترل LED.'],
                                ],
                                'default'      => [
                                    ['title' => 'کارشناس فنی و مونتاژ الکترونیک', 'dept' => 'خط تولید و فنی', 'type' => 'تمام وقت', 'desc' => 'آشنایی با لحیم‌کاری قطعات الکترونیکی، تست و عایق‌کاری ریسه‌ها و باکس‌های کنترل LED.'],
                                    ['title' => 'کارشناس فروش و ارتباط با شهرداری‌ها', 'dept' => 'واحد بازرگانی', 'type' => 'تمام وقت', 'desc' => 'دارای روابط عمومی بالا، تجربه پیگیری مناقصات سامانه ستاد و پاسخگویی به مشتریان پروژه‌ای.'],
                                    ['title' => 'اپراتور تولید و قالب‌سازی', 'dept' => 'واحد تولید', 'type' => 'تمام وقت', 'desc' => 'مسلط به کار با دستگاه‌های تزریق پلاستیک و مونتاژ سازه‌های فلزی المان‌های شهری.'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'برگه گارانتی و خدمات پس از فروش (Warranty)',
                        'fields' => [
                            'warranty_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه گارانتی',
                                'default' => 'hero,terms,cards,cta',
                                'choices' => [
                                    'hero'  => '۱. هدر و عنوان شرایط گارانتی',
                                    'terms' => '۲. باکس ضوابط رسمی گارانتی',
                                    'cards' => '۳. کارت‌های شرایط تعویض و پشتیبانی',
                                    'cta'   => '۴. باکس فراخوان و تماس واحد گارانتی',
                                ],
                                'toggles' => [
                                    'hero'  => 'warranty_page_hero_enabled',
                                    'terms' => 'warranty_page_terms_enabled',
                                    'cards' => 'warranty_page_cards_enabled',
                                    'cta'   => 'warranty_page_cta_enabled',
                                ],
                            ],
                            'warranty_hero_title' => ['type' => 'text', 'label' => 'تیتر برگه شرایط گارانتی', 'default' => 'شرایط گارانتی طلایی تعویض و خدمات پس از فروش'],
                            'warranty_hero_desc'  => ['type' => 'textarea', 'label' => 'توضیح بالای برگه گارانتی', 'default' => 'آرامش خاطر مدیران شهری، پیمانکاران و خریداران با تعهد رسمی کارخانه عرفان صنعت اصفهان.'],
                            'warranty_terms'      => ['type' => 'textarea', 'label' => 'متن ضوابط تعویض قطعات', 'default' => 'کلیه محصولات تولیدی عرفان صنعت دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار و سوختگی ال‌ای‌دی می‌باشند.'],
                            'warranty_page_cards' => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های راهنمای گارانتی و خدمات',
                                'button_label' => 'افزودن کارت راهنما',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان کارت', 'default' => '۲۴ ماه گارانتی تعویض طلایی', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => 'توضیح کارت', 'default' => 'تضمین تعویض قطعات معیوب ناشی از نقص تولید یا نفوذ رطوبت در تمامی محصولات دارای استاندارد IP68.'],
                                ],
                                'default'      => [
                                    ['title' => '۲۴ ماه گارانتی تعویض طلایی', 'desc' => 'تضمین تعویض قطعات معیوب ناشی از نقص تولید یا نفوذ رطوبت در تمامی محصولات دارای استاندارد IP68.'],
                                    ['title' => '۵ سال خدمات پس از فروش', 'desc' => 'تامین قطعات یدکی، پاورها و کنترلرهای اصلی برای پروژه‌های شهرداری‌ها و سازمان‌ها.'],
                                    ['title' => 'استعلام و ثبت درخواست سریع', 'desc' => 'پیگیری فوری و صدور مجوز تعویض با ارائه شماره فاکتور رسمی یا کد رهگیری کالا.'],
                                ],
                            ],
                            'warranty_page_cta_title' => ['type' => 'text', 'label' => 'تیتر باکس تماس گارانتی', 'default' => 'نیاز به ثبت درخواست گارانتی یا راهنمایی نصب دارید؟', 'width' => 'half'],
                            'warranty_page_cta_desc'  => ['type' => 'text', 'label' => 'توضیح باکس تماس گارانتی', 'default' => 'کارشناسان پشتیبانی فنی کارخانه آماده پاسخگویی و پیگیری سریع پرونده گارانتی شما هستند.', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'لندینگ درب‌بازکن آریا (Arya Landing)',
                        'fields' => [
                            'arya_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های لندینگ آریا',
                                'default' => 'hero,features',
                                'choices' => [
                                    'hero'     => '۱. بخش هیرو، تصویر محصول و دکمه‌های سفارش',
                                    'features' => '۲. کارت‌های ویژگی‌های فنی درب‌بازکن آریا',
                                ],
                                'toggles' => [
                                    'hero'     => 'arya_hero_enabled',
                                    'features' => 'arya_features_enabled',
                                ],
                            ],
                            'arya_kicker'         => ['type' => 'text', 'label' => 'برچسب بالای لندینگ آریا', 'default' => 'نسل جدید درب‌بازکن‌های کارتی و ریموتی ESE'],
                            'arya_title'          => ['type' => 'text', 'label' => 'تیتر لندینگ آریا', 'default' => 'درب‌بازکن کارتی و ریموتی <span class="text-emerald-700">آریا</span>؛ نهایت امنیت و سهولت'],
                            'arya_desc'           => ['type' => 'textarea', 'label' => 'توضیحات لندینگ آریا', 'default' => 'بدون نیاز به تعویض قفل یا سیم‌کشی مجدد! درب ساختمان، مجتمع مسکونی یا دفتر کار خود را با کارت RFID، تگ جاسوئیچی یا ریموت کنترل باز کنید.'],
                            'arya_image'          => ['type' => 'image', 'label' => 'تصویر شاخص محصول آریا', 'default' => 'images/light-sphere.jpg', 'width' => 'half'],
                            'arya_model_badge'    => ['type' => 'text', 'label' => 'برچسب مدل روی تصویر', 'default' => 'ARYA-RFID-PRO', 'width' => 'half'],
                            'arya_btn_primary'    => ['type' => 'text', 'label' => 'متن دکمه استعلام قیمت', 'default' => 'استعلام قیمت و خرید محصول', 'width' => 'half'],
                            'arya_btn_secondary'  => ['type' => 'text', 'label' => 'متن دکمه کاتالوگ', 'default' => 'مشاهده کاتالوگ فنی', 'width' => 'half'],
                            'arya_features'       => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های ویژگی‌های فنی آریا',
                                'button_label' => 'افزودن ویژگی جدید',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان ویژگی', 'default' => 'کارت RFID و ریموت کدینگ', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => 'توضیح ویژگی', 'default' => 'ظرفیت ثبت بیش از ۱۰۰۰ کارت و تگ با قابلیت حذف و اضافه آسان بدون نیاز به نصاب.'],
                                ],
                                'default'      => [
                                    ['title' => 'کارت RFID و ریموت کدینگ', 'desc' => 'ظرفیت ثبت بیش از ۱۰۰۰ کارت و تگ با قابلیت حذف و اضافه آسان بدون نیاز به نصاب.'],
                                    ['title' => 'نصب سریع روی انواع قفل‌ها', 'desc' => 'سازگار با تمامی قفل‌های برقی و زنجیری موجود در بازار بدون نیاز به تغییر سیم‌کشی.'],
                                    ['title' => '۲۴ ماه گارانتی تعویض طلایی', 'desc' => 'تضمین کیفیت برد الکترونیکی و آنتن‌دهی بالا با خدمات مستقیم کارخانه عرفان صنعت.'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'برگه خدمات نورپردازی و مهندسی (Services)',
                        'fields' => [
                            'services_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه خدمات',
                                'default' => 'hero,grid,cta',
                                'choices' => [
                                    'hero' => '۱. هدر و معرفی خدمات',
                                    'grid' => '۲. کارت‌های خدمات مهندسی و اجرایی',
                                    'cta'  => '۳. باکس فراخوان مشاوره مهندسی',
                                ],
                                'toggles' => [
                                    'hero' => 'services_page_hero_enabled',
                                    'grid' => 'services_page_grid_enabled',
                                    'cta'  => 'services_page_cta_enabled',
                                ],
                            ],
                            'services_page_kicker'    => ['type' => 'text', 'label' => 'برچسب بالای هدر خدمات', 'default' => 'خدمات تخصصی و مهندسی نورپردازی', 'width' => 'half'],
                            'services_page_title'     => ['type' => 'text', 'label' => 'تیتر اصلی برگه خدمات', 'default' => 'توانمندی‌ها و خدمات فنی <span class="text-emerald-700">عرفان صنعت اصفهان</span>', 'width' => 'half'],
                            'services_page_desc'      => ['type' => 'textarea', 'label' => 'توضیحات بالای برگه خدمات', 'default' => 'از طراحی سه‌بعدی و محاسبات نوری تا تولید صنعتی، اجرای میدانی و پشتیبانی بلندمدت پروژه‌های شهری و تجاری.'],
                            'services_page_items'     => [
                                'type'         => 'repeater',
                                'label'        => 'فهرست کارت‌های خدمات',
                                'button_label' => 'افزودن خدمت جدید',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان خدمت', 'default' => 'طراحی و شبیه‌سازی سه‌بعدی پروژه‌ها', 'width' => 'half'],
                                    'url'   => ['type' => 'text', 'label' => 'لینک دکمه', 'default' => '/contact/', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => 'توضیحات خدمت', 'default' => 'پیش‌نمایش دقیق نورپردازی ساختمان‌ها، بلوارها و میادین پیش از اجرا با نرم‌افزارهای تخصصی مهندسی نور.'],
                                ],
                                'default'      => [
                                    ['title' => 'طراحی و شبیه‌سازی سه‌بعدی پروژه‌ها', 'url' => '/projects/', 'desc' => 'پیش‌نمایش دقیق نورپردازی ساختمان‌ها، بلوارها و میادین پیش از اجرا با نرم‌افزارهای تخصصی مهندسی نور.'],
                                    ['title' => 'تولید انبوه و استاندارد تجهیزات نوری', 'url' => '/shop/', 'desc' => 'ساخت ریسه‌های LED ضدآب IP68، درختان نوری و المان‌های نوری شهری با ماشین‌آلات پیشرفته.'],
                                    ['title' => 'اجرا، نصب و پشتیبانی سراسری', 'url' => '/contact/', 'desc' => 'تیم‌های اجرایی مجرب برای نصب ایمن در سراسر کشور به همراه ۵ سال پشتیبانی فنی کارخانه.'],
                                ],
                            ],
                            'services_page_cta_title' => ['type' => 'text', 'label' => 'تیتر باکس فراخوان خدمات', 'default' => 'آماده اجرای پروژه نورپردازی در شهر شما هستیم', 'width' => 'half'],
                            'services_page_cta_desc'  => ['type' => 'text', 'label' => 'توضیح باکس فراخوان خدمات', 'default' => 'برای دریافت مشاوره فنی و پیش‌فاکتور رسمی با واحد مهندسی فروش تماس بگیرید.', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'برگه خطای ۴۰۴ (404 Not Found)',
                        'fields' => [
                            'p404_badge_enabled'       => ['type' => 'toggle', 'label' => 'نمایش نشان وضعیت خطای ۴۰۴', 'default' => 1, 'width' => 'half'],
                            'p404_graphic_enabled'     => ['type' => 'toggle', 'label' => 'نمایش گرافیک و عدد ۴۰۴', 'default' => 1, 'width' => 'half'],
                            'p404_actions_enabled'     => ['type' => 'toggle', 'label' => 'نمایش دکمه‌های بازگشت و جستجو', 'default' => 1, 'width' => 'half'],
                            'p404_quick_links_enabled' => ['type' => 'toggle', 'label' => 'نمایش لینک‌های دسترسی سریع', 'default' => 1, 'width' => 'half'],
                            'p404_badge_text'          => ['type' => 'text', 'label' => 'متن نشان بالای صفحه ۴۰۴', 'default' => 'خطای ۴۰۴ · مسیر پیدا نشد', 'width' => 'half'],
                            'p404_title'               => ['type' => 'text', 'label' => 'تیتر اصلی صفحه ۴۰۴', 'default' => 'به نظر می‌رسد این مدار قطع شده است!', 'width' => 'half'],
                            'p404_desc'                => ['type' => 'textarea', 'label' => 'توضیحات صفحه ۴۰۴', 'default' => 'صفحه‌ای که به دنبال آن بودید حذف شده، تغییر نام داده یا موقتاً در دسترس نیست. می‌توانید از مسیرهای سریع زیر به بخش‌های اصلی سایت برگردید.'],
                        ],
                    ],
                    [
                        'title' => 'باکس مشاوره سایدبار مقالات تکی (Single Post CTA)',
                        'fields' => [
                            'single_cta_enabled'     => ['type' => 'toggle', 'label' => 'نمایش باکس مشاوره در سایدبار مقالات', 'default' => true],
                            'single_cta_badge'       => ['type' => 'text', 'label' => 'برچسب بالای باکس', 'default' => 'پشتیبانی مهندسی و فروش', 'width' => 'half'],
                            'single_cta_title'       => ['type' => 'text', 'label' => 'تیتر اصلی باکس مشاوره', 'default' => 'نیاز به مشاوره تخصصی نورپردازی دارید؟', 'width' => 'half'],
                            'single_cta_desc'        => ['type' => 'textarea', 'label' => 'توضیحات باکس مشاوره', 'default' => 'کارشناسان فنی عرفان صنعت آماده محاسبه لوکس نوری، انتخاب تجهیزات مناسب و ارائه پیش‌فاکتور رسمی برای پروژه شما هستند.'],
                            'single_cta_highlights'  => ['type' => 'textarea', 'label' => 'مزایا و نکات کلیدی داخل باکس (هر خط یک مورد)', 'default' => "طراحی و مشاوره فنی رایگان پیش از خرید\nضمانت ۲۴ ماهه تعویض و خدمات پس از فروش\nارسال مستقیم از کارخانه به سراسر کشور"],
                            'single_cta_phone'       => ['type' => 'text', 'label' => 'شماره تماس مستقیم (خالی = تلفن پیش‌فرض کارخانه)', 'default' => '', 'width' => 'half'],
                            'single_cta_phone_label' => ['type' => 'text', 'label' => 'عنوان کنار شماره تماس', 'default' => 'تماس مستقیم:', 'width' => 'half'],
                            'single_cta_btn_text'    => ['type' => 'text', 'label' => 'متن دکمه دوم (فرم مشاوره / استعلام)', 'default' => 'ثبت درخواست مشاوره رایگان', 'width' => 'half'],
                            'single_cta_btn_url'     => ['type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/contact/', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.5 برگه درباره ما (About Us) */
            'about_page' => [
                'label' => 'برگه درباره ما',
                'icon'  => 'dashicons-building',
                'panels' => [
                    [
                        'title' => 'چینش، ترتیب و نمایش سکشن‌های درباره ما',
                        'fields' => [
                            'about_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'ترتیب و نمایش سکشن‌های برگه درباره ما',
                                'desc'    => 'سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را با کلید کنار آن فعال یا غیرفعال نمایید.',
                                'default' => 'hero,overview,iso,principles,cta',
                                'choices' => [
                                    'hero'       => '۱. بنر هیرو، تصویر کارخانه و آمارهای کلیدی',
                                    'overview'   => '۲. معرفی، تاریخچه و کارت‌های آمار کارخانه',
                                    'iso'        => '۳. گواهینامه بین‌المللی ISO 9001:2015',
                                    'principles' => '۴. اصول بنیادین عرفان صنعت و بنر پروژه‌ها',
                                    'cta'        => '۵. فراخوان مشاوره، استعلام و اطلاعات تماس',
                                ],
                                'toggles' => [
                                    'hero'       => 'about_section_hero_enabled',
                                    'overview'   => 'about_section_overview_enabled',
                                    'iso'        => 'about_section_iso_enabled',
                                    'principles' => 'about_section_principles_enabled',
                                    'cta'        => 'about_section_cta_enabled',
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۱. سکشن هیرو و آمارهای کلیدی (Hero)',
                        'fields' => [
                            'about_hero_watermark'     => ['type' => 'text', 'label' => 'متن واترمارک پس‌زمینه', 'default' => 'عرفان صنعت', 'width' => 'half'],
                            'about_hero_badge'         => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'شرکت دانش‌بنیان — تأسیس ۱۳۷۸', 'width' => 'half'],
                            'about_hero_title_prefix'  => ['type' => 'text', 'label' => 'سطر اول تیتر اصلی', 'default' => 'درباره شرکت', 'width' => 'half'],
                            'about_hero_title'         => ['type' => 'text', 'label' => 'سطر دوم تیتر اصلی (رنگی)', 'default' => 'عرفان صنعت اصفهان', 'width' => 'half'],
                            'about_hero_desc'          => ['type' => 'textarea', 'label' => 'توضیح زیر تیتر هیرو', 'default' => '«درخشان‌تر از همیشه، آینده‌ای روشن را برای ایران می‌سازیم» — پیشگام طراحی، تولید و اجرای پروژه‌های نورپردازی شهری و صنعتی در ایران'],
                            'about_hero_image'         => ['type' => 'media', 'label' => 'تصویر اصلی کارخانه در هیرو', 'default' => ''],
                            'about_hero_image_caption' => ['type' => 'text', 'label' => 'متن کادر پایین تصویر', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان', 'width' => 'half'],
                            'about_hero_image_year'    => ['type' => 'text', 'label' => 'برچسب سال روی تصویر', 'default' => 'از ۱۳۷۸', 'width' => 'half'],
                            'about_hero_float1_title'  => ['type' => 'text', 'label' => 'تیتر کارت شناور اول (راست)', 'default' => 'ISO 9001:2015', 'width' => 'half'],
                            'about_hero_float1_sub'    => ['type' => 'text', 'label' => 'زیرتیتر کارت شناور اول', 'default' => 'مدیریت کیفیت بین‌المللی', 'width' => 'half'],
                            'about_hero_float2_title'  => ['type' => 'text', 'label' => 'تیتر کارت شناور دوم (چپ)', 'default' => '۱۴۰+ نیروی متخصص', 'width' => 'half'],
                            'about_hero_float2_sub'    => ['type' => 'text', 'label' => 'زیرتیتر کارت شناور دوم', 'default' => 'تیم مهندسی و اجرایی', 'width' => 'half'],
                            'about_hero_stats'         => [
                                'type'         => 'repeater',
                                'label'        => 'آمارهای نوار پایین هیرو',
                                'button_label' => 'افزودن آمار جدید',
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => 'عدد/مقدار', 'default' => '۲۵+', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => 'عنوان آمار', 'default' => 'سال تجربه درخشان', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۲۵+', 'label' => 'سال تجربه درخشان'],
                                    ['value' => '۸۵۰+', 'label' => 'پروژه تکمیل‌شده'],
                                    ['value' => '۲۸۹+', 'label' => 'مشتری فعال'],
                                    ['value' => '۹۰+', 'label' => 'محصول متنوع'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۲. سکشن معرفی، تاریخچه و آمار کارخانه (Overview)',
                        'fields' => [
                            'about_overview_image'       => ['type' => 'media', 'label' => 'تصویر بخش معرفی کارخانه', 'default' => ''],
                            'about_overview_badge_title' => ['type' => 'text', 'label' => 'تیتر کارت پایین تصویر', 'default' => 'تأسیس ۱۳۷۸', 'width' => 'half'],
                            'about_overview_badge_sub'   => ['type' => 'text', 'label' => 'توضیح کارت پایین تصویر', 'default' => 'اولین تولیدکننده ریسه و تزئینات شهری در ایران', 'width' => 'half'],
                            'about_overview_kicker'      => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'شرکت دانش‌بنیان', 'width' => 'half'],
                            'about_overview_title'       => ['type' => 'text', 'label' => 'تیتر بخش معرفی (HTML مجاز)', 'default' => 'بیش از دو دهه پیشگامی در <span class="text-emerald-700">صنعت روشنایی ایران</span>', 'width' => 'half'],
                            'about_overview_p1'          => ['type' => 'textarea', 'label' => 'پاراگراف اول معرفی (HTML مجاز)', 'default' => '<strong class="text-slate-900">شرکت دانش‌بنیان عرفان صنعت اصفهان</strong> با بیش از دو دهه سابقه فعالیت، یکی از شرکت‌های پیشرو در حوزه طراحی، تولید و اجرای پروژه‌های نورپردازی شهری و المان‌های نوری در کشور به‌شمار می‌رود. ما با تکیه بر دانش فنی نیروهای متخصص، بهره‌گیری از فناوری‌های نوین و استفاده از متریال باکیفیت، در مسیر ارتقاء کیفیت بصری فضاهای شهری و ایجاد محیط‌هایی جذاب، ایمن و ماندگار گام برداشته‌ایم.'],
                            'about_overview_p2'          => ['type' => 'textarea', 'label' => 'پاراگراف دوم معرفی', 'default' => 'حوزه فعالیت عرفان صنعت شامل طراحی و ساخت المان‌های نوری تزئینی، اجرای پروژه‌های نورپردازی محوطه‌ای، پارکی، خیابانی و میدانی، تولید تجهیزات تعاملی نوری و ارائه راهکارهای خلاقانه برای زیباسازی محیط‌های عمومی است.'],
                            'about_overview_stats'       => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های آمار زیر بخش معرفی',
                                'button_label' => 'افزودن کارت آمار',
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => 'عدد/مقدار', 'default' => '۲۵+', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => 'عنوان', 'default' => 'سال تجربه درخشان', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۲۵+', 'label' => 'سال تجربه درخشان'],
                                    ['value' => '۸۵۰+', 'label' => 'پروژه تکمیل‌شده'],
                                    ['value' => '۲۸۹+', 'label' => 'مشتری فعال'],
                                    ['value' => '۱۴۰+', 'label' => 'نیروی متخصص'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۳. سکشن گواهینامه ISO 9001:2015 (ISO)',
                        'fields' => [
                            'about_iso_kicker'      => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'گواهینامه بین‌المللی', 'width' => 'half'],
                            'about_iso_title'       => ['type' => 'text', 'label' => 'تیتر بخش گواهینامه (HTML مجاز)', 'default' => 'گواهینامه ISO 9001:2015؛ <span class="text-emerald-700">نشانه تعهد ما به کیفیت</span>', 'width' => 'half'],
                            'about_iso_desc'        => ['type' => 'textarea', 'label' => 'توضیحات گواهینامه', 'default' => 'شرکت ما با افتخار موفق به اخذ گواهینامه ISO 9001:2015 شده است. این گواهینامه بین‌المللی، مهر تأییدی است بر سیستم مدیریت کیفیت پیاده‌سازی‌شده در تمامی فرآیندهای سازمان ما؛ از طراحی و تولید تا ارائه خدمات پس از فروش، با رویکردی مشتری‌مدار و تمرکز بر بهبود مستمر.'],
                            'about_iso_bullets'     => [
                                'type'         => 'repeater',
                                'label'        => 'موارد کلیدی گواهینامه',
                                'button_label' => 'افزودن مورد جدید',
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => 'متن مورد', 'default' => 'سیستم مدیریت کیفیت در تمامی فرآیندها'],
                                ],
                                'default'      => [
                                    ['text' => 'سیستم مدیریت کیفیت در تمامی فرآیندها'],
                                    ['text' => 'رویکرد مشتری‌مدار و بهبود مستمر'],
                                    ['text' => 'انطباق با الزامات و استانداردهای جهانی'],
                                ],
                            ],
                            'about_iso_card_code'   => ['type' => 'text', 'label' => 'عنوان کارت گواهینامه', 'default' => 'ISO 9001:2015', 'width' => 'half'],
                            'about_iso_card_badge'  => ['type' => 'text', 'label' => 'برچسب پایین کارت', 'default' => 'دارای اعتبار رسمی', 'width' => 'half'],
                            'about_iso_card_sub_fa' => ['type' => 'text', 'label' => 'زیرتیتر فارسی کارت', 'default' => 'سیستم مدیریت کیفیت بین‌المللی', 'width' => 'half'],
                            'about_iso_card_sub_en' => ['type' => 'text', 'label' => 'زیرتیتر انگلیسی کارت', 'default' => 'Quality Management System', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۴. سکشن اصول بنیادین و بنر پروژه‌ها (Principles)',
                        'fields' => [
                            'about_principles_title' => ['type' => 'text', 'label' => 'تیتر بخش اصول بنیادین (HTML مجاز)', 'default' => 'اصول بنیادین <span class="text-emerald-700">عرفان صنعت</span>'],
                            'about_principles_items' => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های اصول بنیادین',
                                'button_label' => 'افزودن اصل جدید',
                                'fields'       => [
                                    'icon'  => ['type' => 'text', 'label' => 'آیکون (badge-check | target | leaf | heart-handshake)', 'default' => 'badge-check', 'width' => 'half'],
                                    'title' => ['type' => 'text', 'label' => 'عنوان کارت', 'default' => 'تعهد به کیفیت', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => 'توضیح کارت', 'default' => 'رعایت سخت‌گیرانه استانداردهای فنی در تمام مراحل تولید'],
                                ],
                                'default'      => [
                                    ['icon' => 'badge-check', 'title' => 'تعهد به کیفیت', 'desc' => 'رعایت سخت‌گیرانه استانداردهای فنی در تمام مراحل تولید'],
                                    ['icon' => 'target', 'title' => 'نوآوری در طراحی', 'desc' => 'خلق المان‌های نوری منحصربه‌فرد با فناوری‌های نوین'],
                                    ['icon' => 'leaf', 'title' => 'استانداردهای زیست‌محیطی', 'desc' => 'چیپ‌های LED پربازده و مصرف انرژی بهینه'],
                                    ['icon' => 'heart-handshake', 'title' => 'مشتری‌مداری', 'desc' => 'از مشاوره رایگان تا ۵ سال خدمات پس از فروش'],
                                ],
                            ],
                            'about_banner_title'    => ['type' => 'text', 'label' => 'تیتر بنر پایین اصول بنیادین', 'default' => 'درخشش در جای‌جای ایران و فراتر از مرزها'],
                            'about_banner_desc'     => ['type' => 'textarea', 'label' => 'متن بنر پایین اصول بنیادین', 'default' => 'درخشش محصولات عرفان صنعت در سراسر ایران، گواهی بر تعهد بی‌چون و چرای ما به کیفیت، نوآوری و زیبایی است. از کلان‌شهرهای پویا تا شهرهای کوچک و صمیمی، نور عرفان صنعت نمادی از پیشرفت، توسعه پایدار و تعهد به آینده‌ای روشن‌تر است. اعتماد شما بزرگ‌ترین سرمایه ماست و تمامی محصولات ما با ۲۴ ماه گارانتی و ۵ سال خدمات پس از فروش ارائه می‌شوند.'],
                            'about_banner_btn_text' => ['type' => 'text', 'label' => 'متن دکمه بنر', 'default' => 'مشاهده پروژه‌ها', 'width' => 'half'],
                            'about_banner_btn_url'  => ['type' => 'text', 'label' => 'لینک دکمه بنر', 'default' => '/projects/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۵. سکشن فراخوان مشاوره و تماس (CTA)',
                        'fields' => [
                            'about_cta_kicker'         => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'مشاوره مهندسی و استعلام قیمت مستقیم از کارخانه'],
                            'about_cta_title'          => ['type' => 'text', 'label' => 'تیتر فراخوان (HTML مجاز)', 'default' => 'روشنایی و هویت بصری متمایز را به <span class="text-emerald-700">شهر خود</span> دعوت کنید'],
                            'about_cta_desc'           => ['type' => 'textarea', 'label' => 'توضیحات فراخوان', 'default' => 'واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.'],
                            'about_cta_primary_text'   => ['type' => 'text', 'label' => 'متن دکمه اصلی (تماس)', 'default' => 'تماس مستقیم با کارشناسان فروش', 'width' => 'half'],
                            'about_cta_secondary_text' => ['type' => 'text', 'label' => 'متن دکمه دوم', 'default' => 'درخواست پیش‌فاکتور رسمی ستاد', 'width' => 'half'],
                            'about_cta_secondary_url'  => ['type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/contact/', 'width' => 'half'],
                            'about_cta_phone_sub'      => ['type' => 'text', 'label' => 'زیرنویس کارت تماس', 'default' => '۱۰ خط ویژه', 'width' => 'half'],
                            'about_cta_email_sub'      => ['type' => 'text', 'label' => 'زیرنویس کارت ایمیل', 'default' => 'دریافت استعلام فنی و پیش‌فاکتور رسمی', 'width' => 'half'],
                            'about_cta_hours_sub'      => ['type' => 'text', 'label' => 'زیرنویس کارت ساعات کاری', 'default' => 'پشتیبانی تلفنی پروژه‌ها در تمام ایام هفته', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.6 برگه مجوزها و افتخارات (Licenses & Honors) */
            'licenses_page' => [
                'label' => 'مجوزها و افتخارات',
                'icon'  => 'dashicons-awards',
                'panels' => [
                    [
                        'title' => 'چینش، ترتیب و نمایش سکشن‌های مجوزها و افتخارات',
                        'fields' => [
                            'licenses_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'ترتیب و نمایش سکشن‌های برگه مجوزها و افتخارات',
                                'desc'    => 'سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را فعال یا غیرفعال نمایید.',
                                'default' => 'hero,highlights,grid,tenders,cta',
                                'choices' => [
                                    'hero'       => '۱. بنر هیرو و تیتر صفحه',
                                    'highlights' => '۲. نوار ۴ تاییدیه کلیدی',
                                    'grid'       => '۳. گرید کارت‌ها و تصاویر مجوزها و افتخارات',
                                    'tenders'    => '۴. باکس ویژه مناقصات و سامانه ستاد',
                                    'cta'        => '۵. فراخوان مشاوره و اطلاعات تماس',
                                ],
                                'toggles' => [
                                    'hero'       => 'licenses_section_hero_enabled',
                                    'highlights' => 'licenses_section_highlights_enabled',
                                    'grid'       => 'licenses_section_grid_enabled',
                                    'tenders'    => 'licenses_section_tenders_enabled',
                                    'cta'        => 'licenses_section_cta_enabled',
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۱. سکشن هیرو صفحه مجوزها (Hero)',
                        'fields' => [
                            'licenses_hero_badge' => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'گواهینامه‌ها، استانداردها و تاییدیه‌های رسمی'],
                            'licenses_hero_title' => ['type' => 'text', 'label' => 'تیتر اصلی (HTML مجاز)', 'default' => 'مجوزها و افتخارات <span class="text-emerald-700">شرکت دانش‌بنیان عرفان صنعت اصفهان</span>'],
                            'licenses_hero_desc'  => ['type' => 'textarea', 'label' => 'توضیح زیر تیتر', 'default' => 'پشتوانه بیش از دو دهه تولید صنعتی؛ از گواهی دانش‌بنیان معاونت علمی ریاست جمهوری و استاندارد مدیریت کیفیت ISO 9001:2015 تا گواهی‌های آزمایشگاهی IP67 / IP68 و کدهای بین‌المللی GS1'],
                        ],
                    ],
                    [
                        'title' => '۲. نوار ۴ تاییدیه کلیدی (Highlights)',
                        'fields' => [
                            'licenses_highlights_items' => [
                                'type'         => 'repeater',
                                'label'        => 'آیتم‌های نوار تاییدیه کلیدی',
                                'button_label' => 'افزودن تاییدیه جدید',
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => 'عنوان', 'default' => 'شرکت دانش‌بنیان', 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => 'توضیح کوتاه', 'default' => 'مورد تایید معاونت علمی ریاست جمهوری', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['title' => 'شرکت دانش‌بنیان', 'desc' => 'مورد تایید معاونت علمی ریاست جمهوری'],
                                    ['title' => 'ISO 9001:2015', 'desc' => 'گواهینامه بین‌المللی مدیریت کیفیت تولید'],
                                    ['title' => 'تست آزمایشگاهی IP68', 'desc' => 'گواهی مقاومت کامل در برابر آب و گردوغبار'],
                                    ['title' => 'شناسه رسمی GS1 / ستاد', 'desc' => 'کدگذاری بین‌المللی GTIN و ایران‌کد'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۳. کارت‌ها و تصاویر مجوزها و افتخارات (Grid)',
                        'fields' => [
                            'licenses_items' => [
                                'type'         => 'repeater',
                                'label'        => 'لیست مجوزها، گواهینامه‌ها و افتخارات (همراه با تصویر)',
                                'desc'         => 'برای هر مجوز می‌توانید تصویر اسکن‌شده گواهینامه یا لوح را انتخاب کنید تا در کارت نمایش داده شود و با کلیک بزرگ‌نمایی شود.',
                                'button_label' => 'افزودن مجوز / افتخار جدید',
                                'fields'       => [
                                    'image'    => ['type' => 'media', 'label' => 'تصویر گواهینامه / مجوز', 'default' => ''],
                                    'category' => ['type' => 'text', 'label' => 'دسته‌بندی / برچسب', 'default' => 'دانش‌بنیان و فناوری', 'width' => 'half'],
                                    'code'     => ['type' => 'text', 'label' => 'کد / شماره گواهی', 'default' => 'KB-9904182', 'width' => 'half'],
                                    'title'    => ['type' => 'text', 'label' => 'عنوان مجوز یا افتخار', 'default' => 'گواهی شرکت دانش‌بنیان'],
                                    'desc'     => ['type' => 'textarea', 'label' => 'توضیحات'],
                                    'issuer'   => ['type' => 'text', 'label' => 'مرجع صادرکننده', 'default' => 'معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری', 'width' => 'half'],
                                    'year'     => ['type' => 'text', 'label' => 'سال / وضعیت اعتبار', 'default' => '۱۴۰۰ — تمدید تاکنون', 'width' => 'half'],
                                ],
                                'default'      => [
                                    [
                                        'image'    => '',
                                        'category' => 'دانش‌بنیان و فناوری',
                                        'code'     => 'KB-9904182',
                                        'title'    => 'گواهی شرکت دانش‌بنیان (معاونت علمی و فناوری ریاست جمهوری)',
                                        'desc'     => 'احراز صلاحیت دانش‌بنیان در زمینه طراحی و تولید سیستم‌های کنترل هوشمند نورپردازی شهری، پوینت لایت‌های پیکسلی قابل آدرس‌دهی و المان‌های نوری مالتی‌مدیا.',
                                        'issuer'   => 'معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری',
                                        'year'     => '۱۴۰۰ — تمدید تاکنون',
                                    ],
                                    [
                                        'image'    => '',
                                        'category' => 'استاندارد بین‌المللی',
                                        'code'     => 'QMS-2015-88412',
                                        'title'    => 'گواهینامه بین‌المللی سیستم مدیریت کیفیت ISO 9001:2015',
                                        'desc'     => 'استقرار کامل استانداردهای کنترل کیفیت در خطوط تولید ریسه‌های LED، تزریق رزین، جوش التراسونیک و مونتاژ تابلوهای فرمان صنعتی.',
                                        'issuer'   => 'مؤسسه استاندارد و صدور گواهینامه‌های بین‌المللی',
                                        'year'     => '۱۳۹۸ — معتبر',
                                    ],
                                    [
                                        'image'    => '',
                                        'category' => 'آزمون فنی آزمایشگاهی',
                                        'code'     => 'LAB-IP68-4019',
                                        'title'    => 'گواهی آزمون درجه حفاظت نفوذپذیری IP67 و IP68',
                                        'desc'     => 'تأییدیه مقاومت کامل پوینت لایت‌های پیکسلی و ریسه‌های سوزنی و بلوطی عرفان صنعت در برابر غوطه‌وری در آب، نفوذ ریزگردها و شوک حرارتی.',
                                        'issuer'   => 'آزمایشگاه همکار سازمان ملی استاندارد ایران',
                                        'year'     => '۱۴۰۱',
                                    ],
                                    [
                                        'image'    => '',
                                        'category' => 'شناسه رسمی و صادرات',
                                        'code'     => 'GS1-62604918',
                                        'title'    => 'گواهی عضویت و کدگذاری بین‌المللی کالا (GS1 / ایران‌کد)',
                                        'desc'     => 'ثبت رسمی تمامی محصولات تولیدی با کدهای بین‌المللی GTIN، کد ملی کالا، HS و ISIC جهت عرضه در سامانه تدارکات الکترونیکی دولت (ستاد) و صادرات.',
                                        'issuer'   => 'مرکز ملی شماره‌گذاری کالا و خدمات ایران',
                                        'year'     => '۱۳۹۹',
                                    ],
                                    [
                                        'image'    => '',
                                        'category' => 'افتخارات اجرایی',
                                        'code'     => 'HON-1403-ESF',
                                        'title'    => 'لوح تقدیر مجری برتر پروژه‌های زیباسازی و نورپردازی شهری',
                                        'desc'     => 'تقدیر به‌پاس طراحی، ساخت و اجرای به موقع بیش از ۸۵۰ پروژه شاخص میدانگاهی، تونل نوری و نورپردازی پل در استان‌های اصفهان، البرز، خوزستان، خراسان و قم.',
                                        'issuer'   => 'سازمان‌های زیباسازی شهرداری‌های کشور',
                                        'year'     => '۱۴۰۲ و ۱۴۰۳',
                                    ],
                                    [
                                        'image'    => '',
                                        'category' => 'ثبت اختراع و طرح صنعتی',
                                        'code'     => 'PAT-1400-39104',
                                        'title'    => 'گواهی ثبت طرح صنعتی قاب نگهدارنده ضدسرقت پیکسل (PLT)',
                                        'desc'     => 'طراحی انحصاری ریل و قاب نگهدارنده PLT جهت نصب سریع، منظم و ضدسرقت پوینت لایت‌های پیکسلی در تونل‌های نوری و نماهای شهری.',
                                        'issuer'   => 'مرکز مالکیت معنوی قوه قضائیه',
                                        'year'     => '۱۴۰۰',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۴. باکس ویژه مناقصات و سامانه ستاد (Tenders)',
                        'fields' => [
                            'licenses_tender_badge'     => ['type' => 'text', 'label' => 'برچسب بالای باکس', 'default' => 'ویژه شهرداری‌ها، دهیاری‌ها و دستگاه‌های اجرایی'],
                            'licenses_tender_title'     => ['type' => 'text', 'label' => 'تیتر باکس مناقصات', 'default' => 'آمادگی کامل جهت عقد قراردادهای رسمی و عرضه در سامانه تدارکات الکترونیکی دولت (ستاد)'],
                            'licenses_tender_desc'      => ['type' => 'textarea', 'label' => 'توضیحات باکس مناقصات', 'default' => 'تمامی محصولات تولیدی شرکت دانش‌بنیان عرفان صنعت اصفهان دارای کد ملی کالا، کد بین‌المللی GS1 (GTIN)، کد HS گمرکی و کد ISIC صنعتی بوده و مستندات آزمایشگاهی آن‌ها جهت پیوست در اسناد مناقصه و خریدهای دولتی آماده ارائه به کارفرمایان محترم است.'],
                            'licenses_tender_bullets'   => [
                                'type'         => 'repeater',
                                'label'        => 'مزایای قراردادهای رسمی',
                                'button_label' => 'افزودن مزیت جدید',
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => 'متن مزیت', 'default' => 'ارائه پیش‌فاکتور رسمی ممهور در کمتر از ۲ ساعت کاری'],
                                ],
                                'default'      => [
                                    ['text' => 'ارائه پیش‌فاکتور رسمی ممهور در کمتر از ۲ ساعت کاری'],
                                    ['text' => 'پیوست برگه‌های آنالیز فنی و گواهی‌های آزمایشگاهی IP67 / IP68'],
                                    ['text' => 'امکان بازدید حضوری هیئت‌های کارشناسی از خطوط تولید کارخانه'],
                                    ['text' => 'ضمانت‌نامه معتبر ۲۴ ماهه تعویض و ۵ سال خدمات پس از فروش'],
                                ],
                            ],
                            'licenses_tender_box_title' => ['type' => 'text', 'label' => 'تیتر کارت دریافت مستندات', 'default' => 'دریافت مستندات و کاتالوگ رسمی', 'width' => 'half'],
                            'licenses_tender_box_desc'  => ['type' => 'text', 'label' => 'توضیح کارت دریافت مستندات', 'default' => 'جهت دریافت فایل PDF گواهینامه‌ها و استعلام بهای محصولات با واحد فروش کارخانه تماس بگیرید:', 'width' => 'half'],
                            'licenses_tender_btn_text'  => ['type' => 'text', 'label' => 'متن دکمه فروشگاه', 'default' => 'مشاهده محصولات دارای شناسه رسمی', 'width' => 'half'],
                            'licenses_tender_btn_url'   => ['type' => 'text', 'label' => 'لینک دکمه فروشگاه', 'default' => '/shop/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => '۵. سکشن فراخوان مشاوره و تماس (CTA)',
                        'fields' => [
                            'licenses_cta_kicker'         => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'مشاوره مهندسی و استعلام قیمت مستقیم از کارخانه'],
                            'licenses_cta_title'          => ['type' => 'text', 'label' => 'تیتر فراخوان (HTML مجاز)', 'default' => 'روشنایی و هویت بصری متمایز را به <span class="text-emerald-700">شهر خود</span> دعوت کنید'],
                            'licenses_cta_desc'           => ['type' => 'textarea', 'label' => 'توضیحات فراخوان', 'default' => 'واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.'],
                            'licenses_cta_primary_text'   => ['type' => 'text', 'label' => 'متن دکمه اصلی (تماس)', 'default' => 'تماس مستقیم با کارشناسان فروش', 'width' => 'half'],
                            'licenses_cta_secondary_text' => ['type' => 'text', 'label' => 'متن دکمه دوم', 'default' => 'درخواست پیش‌فاکتور رسمی ستاد', 'width' => 'half'],
                            'licenses_cta_secondary_url'  => ['type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/contact/', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.7 برگه سوالات متداول (FAQ) */
            'faq_page' => [
                'label' => 'برگه سوالات متداول',
                'icon'  => 'dashicons-editor-help',
                'panels' => [
                    [
                        'title' => 'چینش، ترتیب و نمایش سکشن‌های سوالات متداول',
                        'fields' => [
                            'faq_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => 'چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه سوالات متداول',
                                'desc'    => 'سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را با کلید کنار آن فعال یا غیرفعال نمایید.',
                                'default' => 'hero,highlights,accordions,cta',
                                'choices' => [
                                    'hero'       => '۱. بنر هیرو، آمار و جستجوی زنده',
                                    'highlights' => '۲. نوار کارت‌های موضوعی و دسترسی سریع',
                                    'accordions' => '۳. فهرست پرسش و پاسخ‌ها و فیلتر دسته‌بندی',
                                    'cta'        => '۴. باکس فراخوان مشاوره و اطلاعات تماس',
                                ],
                                'toggles' => [
                                    'hero'       => 'faq_page_hero_enabled',
                                    'highlights' => 'faq_page_highlights_enabled',
                                    'accordions' => 'faq_page_accordions_enabled',
                                    'cta'        => 'faq_page_cta_enabled',
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۱. سکشن هیرو و جستجوی زنده (Hero)',
                        'fields' => [
                            'faq_page_kicker'             => ['type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'راهنما و پاسخ به پرسش‌های شما', 'width' => 'half'],
                            'faq_page_hero_badge_hours'   => ['type' => 'text', 'label' => 'نشان وضعیت پاسخگویی در نوار آمار', 'default' => 'پاسخگویی سریع کارشناسان کارخانه', 'width' => 'half'],
                            'faq_page_title'              => ['type' => 'text', 'label' => 'تیتر اصلی برگه سوالات متداول', 'default' => 'سوالات متداول', 'width' => 'half'],
                            'faq_page_title_highlight'    => ['type' => 'text', 'label' => 'بخش رنگی تیتر (اختیاری)', 'default' => 'مشتریان و کارفرمایان عرفان صنعت', 'width' => 'half'],
                            'faq_page_desc'               => ['type' => 'textarea', 'label' => 'توضیحات زیر تیتر هیرو', 'default' => 'در این بخش، تمامی سوالات پرتکرار مشتریان عرفان صنعت درباره محصولات، خدمات، استانداردهای کیفیت، نحوه خرید و پروژه‌های شهری و صنعتی را پیدا خواهید کرد.'],
                            'faq_page_search_enabled'     => ['type' => 'toggle', 'label' => 'نمایش باکس جستجوی زنده فوری در هیرو', 'default' => 1, 'width' => 'half'],
                            'faq_page_hero_stats_enabled' => ['type' => 'toggle', 'label' => 'نمایش نوار آمار (تعداد سوالات و دسته‌ها)', 'default' => 1, 'width' => 'half'],
                            'faq_page_search_placeholder' => ['type' => 'text', 'label' => 'متن راهنمای داخل کادر جستجو (Placeholder)', 'default' => 'عبارت یا موضوع مورد نظر خود را جستجو کنید... (مثلاً: گارانتی، IP68، سفارش)'],
                        ],
                    ],
                    [
                        'title' => '۲. نوار کارت‌های موضوعی و دسترسی سریع (Highlights)',
                        'fields' => [
                            'faq_page_highlights_mode' => [
                                'type'    => 'select',
                                'label'   => 'حالت ساخت کارت‌های موضوعی',
                                'default' => 'auto',
                                'choices' => [
                                    'auto'   => 'ساخت خودکار از دسته‌بندی‌های سوالات متداول (پیشنهادی)',
                                    'custom' => 'کارت‌های سفارشی زیر',
                                ],
                            ],
                            'faq_page_highlights_items' => [
                                'type'         => 'repeater',
                                'label'        => 'کارت‌های موضوعی دسترسی سریع',
                                'desc'         => 'در حالت «خودکار»، عنوان هر دسته از لیست سوالات خوانده می‌شود و توضیح متناظر از این بخش (بر اساس نام دسته‌بندی هدف یا ترتیب) نمایش داده می‌شود.',
                                'button_label' => 'افزودن کارت موضوعی',
                                'fields'       => [
                                    'title'           => ['type' => 'text', 'label' => 'عنوان کارت', 'default' => 'راهنمای ثبت سفارش برای مشتریان', 'width' => 'half'],
                                    'category_target' => ['type' => 'text', 'label' => 'نام دسته‌بندی هدف برای فیلتر', 'default' => 'راهنمای ثبت سفارش برای مشتریان', 'width' => 'half'],
                                    'desc'            => ['type' => 'text', 'label' => 'توضیح کوتاه کارت', 'default' => 'روش‌های خرید، صدور پیش‌فاکتور و ثبت سفارش پروژه‌های سفارشی'],
                                ],
                                'default' => [
                                    [
                                        'title'           => 'راهنمای ثبت سفارش برای مشتریان',
                                        'category_target' => 'راهنمای ثبت سفارش برای مشتریان',
                                        'desc'            => 'روش‌های خرید، اطلاعات مورد نیاز سفارش، صدور پیش‌فاکتور و پیگیری',
                                    ],
                                    [
                                        'title'           => 'محصولات و تولیدات شرکت',
                                        'category_target' => 'محصولات و تولیدات شرکت',
                                        'desc'            => 'معرفی تجهیزات نورپردازی شهری، استاندارد IP68 و کنترل هوشمند',
                                    ],
                                    [
                                        'title'           => 'خدمات فنی و پشتیبانی محصولات',
                                        'category_target' => 'خدمات فنی و پشتیبانی محصولات',
                                        'desc'            => 'گارانتی تعمیر و تعویض، مشاوره پیش از نصب و آموزش کاربری',
                                    ],
                                    [
                                        'title'           => 'درباره شرکت و پروژه‌های اجرایی',
                                        'category_target' => 'درباره شرکت و پروژه‌های اجرایی',
                                        'desc'            => 'سوابق پروژه‌های شهری، همکاری با شهرداری‌ها و حضور در نمایشگاه‌ها',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => '۳. فهرست پرسش و پاسخ‌ها و فیلترها (Accordions)',
                        'fields' => [
                            'faq_page_layout' => [
                                'type'    => 'select',
                                'label'   => 'چیدمان بخش پرسش و پاسخ‌ها',
                                'default' => 'sidebar',
                                'width'   => 'half',
                                'choices' => [
                                    'sidebar' => 'سایدبار دسته‌بندی چسبان + لیست سوالات (دو ستونه)',
                                    'tabs'    => 'تب‌های افقی دسته‌بندی بالای لیست (متمرکز)',
                                ],
                            ],
                            'faq_page_category_filter_enabled' => ['type' => 'toggle', 'label' => 'نمایش فیلتر دسته‌بندی‌ها', 'default' => 1, 'width' => 'half'],
                            'faq_page_expand_all_enabled'       => ['type' => 'toggle', 'label' => 'نمایش دکمه «باز / بستن همه»', 'default' => 1, 'width' => 'half'],
                            'faq_page_first_open'               => ['type' => 'toggle', 'label' => 'باز بودن اولین سوال به‌صورت پیش‌فرض', 'default' => 1, 'width' => 'half'],
                            'faq_page_single_open'              => ['type' => 'toggle', 'label' => 'حالت تک‌آکاردئون (با باز شدن هر سوال، بقیه بسته شوند)', 'default' => 0, 'width' => 'half'],
                            'faq_page_copy_link_enabled'        => ['type' => 'toggle', 'label' => 'نمایش دکمه «کپی لینک مستقیم» برای هر سوال', 'default' => 1, 'width' => 'half'],
                            'faq_page_empty_title'              => ['type' => 'text', 'label' => 'تیتر پیام نبود نتیجه در جستجو', 'default' => 'نتیجه‌ای برای جستجوی شما یافت نشد', 'width' => 'half'],
                            'faq_page_empty_desc'               => ['type' => 'text', 'label' => 'توضیح پیام نبود نتیجه در جستجو', 'default' => 'واژه دیگری را امتحان کنید یا مستقیماً با کارشناسان فنی عرفان صنعت تماس بگیرید.', 'width' => 'half'],
                            'faq_page_items' => [
                                'type'         => 'repeater',
                                'label'        => 'لیست پرسش و پاسخ‌ها',
                                'button_label' => 'افزودن سوال جدید',
                                'fields'       => [
                                    'category' => ['type' => 'text', 'label' => 'دسته‌بندی', 'default' => 'راهنمای ثبت سفارش برای مشتریان', 'width' => 'half'],
                                    'question' => ['type' => 'text', 'label' => 'متن سوال', 'default' => 'چگونه می‌توانم محصولات شرکت عرفان صنعت را خریداری کنم؟', 'width' => 'half'],
                                    'answer'   => ['type' => 'textarea', 'label' => 'پاسخ کامل', 'default' => 'برای ثبت سفارش با تیم فروش شرکت تماس بگیرید یا از طریق فرم تماس اقدام کنید.'],
                                ],
                                'default' => self::getDefaultFaqItems(),
                            ],
                        ],
                    ],
                    [
                        'title' => '۴. باکس فراخوان مشاوره و تماس (CTA)',
                        'fields' => [
                            'faq_page_cta_kicker'          => ['type' => 'text', 'label' => 'برچسب بالای تیتر فراخوان', 'default' => 'پشتیبانی مهندسی و مشاوره فروش کارخانه', 'width' => 'half'],
                            'faq_page_cta_show_info_cards' => ['type' => 'toggle', 'label' => 'نمایش ۳ کارت اطلاعات تماس (تلفن، ایمیل، ساعات کاری)', 'default' => 1, 'width' => 'half'],
                            'faq_page_cta_title'           => ['type' => 'text', 'label' => 'تیتر باکس تماس سوالات متداول', 'default' => 'پاسخ سوال خود را نیافتید؟', 'width' => 'half'],
                            'faq_page_cta_phone'           => ['type' => 'text', 'label' => 'شماره تماس اختصاصی (خالی = تلفن پیش‌فرض قالب)', 'default' => '', 'width' => 'half'],
                            'faq_page_cta_desc'            => ['type' => 'textarea', 'label' => 'توضیح باکس تماس سوالات متداول', 'default' => 'کارشناسان فنی و فروش عرفان صنعت اصفهان آماده پاسخگویی به پرسش‌های تخصصی، ارائه پیش‌طرح نورپردازی و صدور پیش‌فاکتور رسمی هستند.'],
                            'faq_page_cta_primary_text'    => ['type' => 'text', 'label' => 'متن دکمه اصلی (تماس)', 'default' => 'تماس مستقیم با کارشناسان فروش', 'width' => 'half'],
                            'faq_page_cta_secondary_text'  => ['type' => 'text', 'label' => 'متن دکمه دوم', 'default' => 'ارسال پیام و درخواست مشاوره', 'width' => 'half'],
                            'faq_page_cta_secondary_url'   => ['type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/contact/', 'width' => 'half'],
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
                        'title' => 'نمایش و چیدمان بخش‌های فوتر',
                        'fields' => [
                            'footer_badges_enabled'      => ['type' => 'toggle', 'label' => 'نمایش نشان‌های استاندارد (ISO/GS1/ستاد)', 'default' => 1, 'width' => 'half'],
                            'footer_quick_links_enabled' => ['type' => 'toggle', 'label' => 'نمایش ستون دسترسی سریع', 'default' => 1, 'width' => 'half'],
                            'footer_cats_enabled'        => ['type' => 'toggle', 'label' => 'نمایش ستون دسته‌بندی محصولات', 'default' => 1, 'width' => 'half'],
                            'footer_contact_enabled'     => ['type' => 'toggle', 'label' => 'نمایش ستون اطلاعات تماس کارخانه', 'default' => 1, 'width' => 'half'],
                            'footer_back_to_top_enabled' => ['type' => 'toggle', 'label' => 'نمایش دکمه بازگشت به بالا در فوتر', 'default' => 1, 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => 'هویت برند، معرفی و نشان‌های فوتر',
                        'fields' => [
                            'footer_logo_image'    => ['type' => 'image', 'label' => 'لوگوی تصویری اختصاصی فوتر (اختیاری)', 'desc' => 'در صورت انتخاب تصویر، به‌جای باکس متنی لوگو در فوتر نمایش داده می‌شود.', 'default' => ''],
                            'footer_logo_text'     => ['type' => 'text', 'label' => 'مخفف متنی لوگو در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از مخفف برند در تب عمومی استفاده می‌شود.', 'default' => '', 'placeholder' => 'ESE', 'width' => 'third'],
                            'footer_brand_title'   => ['type' => 'text', 'label' => 'نام برند در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از نام رسمی شرکت در تب عمومی استفاده می‌شود.', 'default' => '', 'placeholder' => 'عرفان صنعت اصفهان', 'width' => 'third'],
                            'footer_brand_tagline' => ['type' => 'text', 'label' => 'شعار برند در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از شعار سازمانی در تب عمومی استفاده می‌شود.', 'default' => '', 'placeholder' => 'شرکت دانش‌بنیان نورپردازی شهری و صنعتی', 'width' => 'third'],
                            'footer_about'         => ['type' => 'textarea', 'label' => 'متن معرفی شرکت در فوتر', 'default' => 'طراح و تولیدکننده تجهیزات نورپردازی پیشرفته، المان‌های نوری تزئینی، درختان نوری هوشمند، خورشیدنماها، ریسه‌های LED (بلوطی، فندقی، سوزنی IP68) و پوینت لایت پیکسل با ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.'],
                            'footer_badges'        => [
                                'type'         => 'repeater',
                                'label'        => 'نشان‌ها و برچسب‌های استاندارد فوتر',
                                'button_label' => 'افزودن نشان جدید',
                                'default'      => self::getDefaultFooterBadges(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => 'نمایش', 'default' => 1, 'width' => 'half'],
                                    'label'   => ['type' => 'text', 'label' => 'متن نشان', 'default' => '', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'ستون دسترسی سریع فوتر',
                        'fields' => [
                            'footer_quick_links_title' => ['type' => 'text', 'label' => 'عنوان ستون دسترسی سریع', 'default' => 'دسترسی سریع'],
                            'footer_quick_links'       => [
                                'type'         => 'repeater',
                                'label'        => 'آیتم‌های ستون دسترسی سریع',
                                'desc'         => 'در فیلد آدرس می‌توانید کلید برگه (مانند shop, projects, services, licenses, faq, warranty, recruitment, blog) یا آدرس دلخواه (/page/ یا https://...) وارد کنید.',
                                'button_label' => 'افزودن لینک دسترسی سریع',
                                'default'      => self::getDefaultFooterQuickLinks(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => 'فعال', 'default' => 1, 'width' => 'half'],
                                    'new_tab' => ['type' => 'toggle', 'label' => 'باز شدن در تب جدید', 'default' => 0, 'width' => 'half'],
                                    'title'   => ['type' => 'text', 'label' => 'عنوان لینک', 'default' => '', 'width' => 'half'],
                                    'url'     => ['type' => 'text', 'label' => 'آدرس لینک یا کلید برگه', 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'ستون دسته‌بندی محصولات فوتر',
                        'fields' => [
                            'footer_cats_title' => ['type' => 'text', 'label' => 'عنوان ستون دسته‌بندی محصولات', 'default' => 'دسته‌بندی محصولات'],
                            'footer_cats_links' => [
                                'type'         => 'repeater',
                                'label'        => 'آیتم‌های ستون دسته‌بندی محصولات',
                                'desc'         => 'در فیلد لینک می‌توانید اسلاگ دسته‌بندی محصول (مانند point-light, light-tree) برای پیوند خودکار یا آدرس سفارشی وارد کنید.',
                                'button_label' => 'افزودن دسته‌بندی به فوتر',
                                'default'      => self::getDefaultFooterCategories(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => 'فعال', 'default' => 1, 'width' => 'half'],
                                    'new_tab' => ['type' => 'toggle', 'label' => 'باز شدن در تب جدید', 'default' => 0, 'width' => 'half'],
                                    'title'   => ['type' => 'text', 'label' => 'عنوان نمایشی دسته‌بندی', 'default' => '', 'width' => 'half'],
                                    'url'     => ['type' => 'text', 'label' => 'اسلاگ دسته‌بندی یا آدرس دلخواه', 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'اطلاعات تماس، کپی‌رایت و شبکه‌های اجتماعی',
                        'fields' => [
                            'footer_contact_title'    => ['type' => 'text', 'label' => 'عنوان ستون اطلاعات تماس', 'default' => 'اطلاعات تماس کارخانه'],
                            'footer_address'          => ['type' => 'textarea', 'label' => 'نشانی در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از نشانی کارخانه در برگه تماس با ما استفاده می‌شود.', 'default' => ''],
                            'footer_phone_factory'    => ['type' => 'text', 'label' => 'تلفن ثابت کارخانه در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از شماره کارخانه در تب هدر استفاده می‌شود.', 'default' => '', 'width' => 'half'],
                            'footer_email'            => ['type' => 'text', 'label' => 'ایمیل سازمانی در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از ایمیل تماس در برگه تماس با ما استفاده می‌شود.', 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                            'footer_sales_label'      => ['type' => 'text', 'label' => 'عنوان سمت خط فروش در فوتر', 'default' => 'مدیر فروش', 'width' => 'third'],
                            'sales_manager_name'      => ['type' => 'text', 'label' => 'نام مدیر فروش در فوتر', 'default' => 'آقای محمدعلی قربانی', 'width' => 'third'],
                            'footer_phone_sales'      => ['type' => 'text', 'label' => 'شماره همراه فروش در فوتر (اختیاری)', 'desc' => 'در صورت خالی بودن، از شماره فروش در تب هدر استفاده می‌شود.', 'default' => '', 'width' => 'third'],
                            'working_hours'           => ['type' => 'text', 'label' => 'ساعات کاری کارخانه و دفتر', 'default' => 'شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر', 'width' => 'half'],
                            'footer_back_to_top_text' => ['type' => 'text', 'label' => 'متن دکمه بازگشت به بالا', 'default' => 'بازگشت به بالا', 'width' => 'half'],
                            'footer_copyright'        => ['type' => 'text', 'label' => 'متن کپی‌رایت انتهای فوتر', 'default' => '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.'],
                            'social_telegram'         => ['type' => 'text', 'label' => 'لینک کانال تلگرام', 'default' => 'https://t.me/erfansanat'],
                            'social_instagram'        => ['type' => 'text', 'label' => 'لینک پیج اینستاگرام', 'default' => 'https://instagram.com/erfansanat'],
                            'social_aparat'           => ['type' => 'text', 'label' => 'لینک کانال آپارات', 'default' => 'https://aparat.com/erfansanat'],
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
                            'schema_faq_enable' => ['type' => 'toggle', 'label' => 'تزریق اسکیمای سوالات متداول (FAQPage)', 'default' => 1],
                            'schema_org_name'   => ['type' => 'text', 'label' => 'نام سازمان در اسکیما', 'default' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان'],
                            // Prices are always converted to IRR before output (SEO-15);
                            // a free-text currency label only produced unit errors.
                        ],
                    ],
                    [
                        'title' => 'متادیتا، شبکه‌های اجتماعی و زبان‌ها',
                        'fields' => [
                            'meta_og_enable'       => ['type' => 'toggle', 'label' => 'تولید متاتگ‌های OpenGraph و Twitter Cards', 'default' => 1],
                            'hreflang_enable'      => ['type' => 'toggle', 'label' => 'تولید اتوماتیک تگ‌های زبان (Hreflang)', 'default' => 1],
                            'seo_default_og_image' => ['type' => 'image', 'label' => 'تصویر پیش‌فرض اشتراک‌گذاری شبکه‌های اجتماعی (OG Image)', 'default' => ''],
                        ],
                    ],
                    [
                        'title' => 'بهینه‌سازی، سرعت و بارگذاری (Performance & DeBloat)',
                        'desc'  => 'مدیریت و غیرفعال‌سازی اسکریپت‌ها، استایل‌ها و درخواست‌های غیرضروری برای افزایش سرعت بارگذاری.',
                        'fields' => [
                            'perf_clean_head'      => ['type' => 'toggle', 'label' => 'پاکسازی تگ‌های غیرضروری هدر (Clean Head)', 'default' => 1],
                            'perf_no_emoji'        => ['type' => 'toggle', 'label' => 'غیرفعال‌سازی ایموجی‌های وردپرس (Disable Emojis)', 'default' => 1],
                            'perf_debloat_blocks'  => ['type' => 'toggle', 'label' => 'حذف استایل‌های بلوک در صفحات غیربلوکی (Block Styles DeBloat)', 'default' => 1],
                            'perf_debloat_wc'      => ['type' => 'toggle', 'label' => 'حذف استایل و اسکریپت ووکامرس در صفحات غیرفروشگاهی (WC Asset Trimming)', 'default' => 1],
                            'perf_no_embeds'       => ['type' => 'toggle', 'label' => 'غیرفعال‌سازی اسکریپت‌های توکار وردپرس (Disable WP Embed)', 'default' => 1],
                            'perf_disable_xmlrpc'  => ['type' => 'toggle', 'label' => 'غیرفعال‌سازی کامل پروتکل XML-RPC و پینگ‌بک', 'default' => 1],
                            'perf_preload_fonts'   => ['type' => 'toggle', 'label' => 'پیش‌بارگذاری فونت‌های اصلی وزیرمتن (Preload WOFF2)', 'default' => 1],
                            'perf_preload_lcp'     => ['type' => 'toggle', 'label' => 'پیش‌بارگذاری تصویر بنر صفحه اصلی (Preload LCP Hero)', 'default' => 1],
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
            'more_settings' => [
                'label' => 'تنظیمات بیشتر',
                'icon'  => 'dashicons-admin-tools',
                'panels' => [
                    [
                        'id'    => 'panel-backup-restore',
                        'title' => 'پشتیبان‌گیری و انتقال تنظیمات',
                        'icon'  => 'dashicons-database-export',
                        'desc'  => 'دریافت نسخه پشتیبان (JSON)، بازگردانی تنظیمات و انتقال امن داده‌ها بین سایت‌ها.',
                        'fields' => [],
                    ],
                    [
                        'id'    => 'panel-reset-maintenance',
                        'title' => 'بازنشانی و نگهداری سیستم',
                        'icon'  => 'dashicons-image-rotate',
                        'desc'  => 'بازنشانی مقادیر به پیش‌فرض‌های اولیه کارخانه و مشخصات فنی سرور و هاستینگ.',
                        'fields' => [],
                    ],
                ],
            ],
        ];

        self::bindSectionPanelDependencies(self::$schemaCache);

        return self::$schemaCache;
    }

    /**
     * Link modular section content panels (home_content, about_page, licenses_page)
     * with their corresponding sortable toggle keys so disabled sections hide automatically.
     *
     * @param array<string, array<string, mixed>> $schema
     */
    private static function bindSectionPanelDependencies(array &$schema): void {
        // 1. Homepage sections (sections_order -> home_content panels 0..14)
        $homeToggles = $schema['sections_order']['panels'][0]['fields']['home_sections_order']['toggles'] ?? [];
        if (!empty($homeToggles) && isset($schema['home_content']['panels']) && is_array($schema['home_content']['panels'])) {
            $slugs = array_keys($homeToggles);
            foreach ($schema['home_content']['panels'] as $idx => &$panel) {
                if (isset($slugs[$idx])) {
                    $slug = $slugs[$idx];
                    $panel['id']                = $slug;
                    $panel['depends_on_toggle'] = $homeToggles[$slug];
                }
            }
            unset($panel);
        }

        // 2. About Us, Licenses, and FAQ modular page tabs (panel 0 = order, panels 1..N = sections)
        $pageBindings = [
            'about_page'    => ['field' => 'about_sections_order', 'order_id' => 'about_order'],
            'licenses_page' => ['field' => 'licenses_sections_order', 'order_id' => 'licenses_order'],
            'faq_page'      => ['field' => 'faq_page_sections_order', 'order_id' => 'faq_order'],
        ];
        foreach ($pageBindings as $tabKey => $cfg) {
            $toggles = $schema[$tabKey]['panels'][0]['fields'][$cfg['field']]['toggles'] ?? [];
            if (empty($toggles) || !isset($schema[$tabKey]['panels']) || !is_array($schema[$tabKey]['panels'])) {
                continue;
            }
            $schema[$tabKey]['panels'][0]['id'] = $cfg['order_id'];
            $slugs = array_keys($toggles);
            foreach ($slugs as $sIdx => $slug) {
                $pIdx = $sIdx + 1;
                if (isset($schema[$tabKey]['panels'][$pIdx])) {
                    $schema[$tabKey]['panels'][$pIdx]['id']                = $slug;
                    $schema[$tabKey]['panels'][$pIdx]['depends_on_toggle'] = $toggles[$slug];
                }
            }
        }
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
                            if (($field['type'] ?? '') === 'sortable' && !empty($field['toggles']) && is_array($field['toggles'])) {
                                foreach ($field['toggles'] as $toggleKey) {
                                    $defaults[$toggleKey] = 1;
                                }
                            }
                        }
                    }
                }
            }
        }

        self::$defaultsCache = $defaults;
        return self::$defaultsCache;
    }

    /**
     * Get flat map of all field definitions keyed by option key.
     * Includes embedded sortable toggles as boolean toggles and repeaters with nested subfields.
     *
     * @return array<string, array>
     */
    public static function getFieldMap(): array {
        if (self::$fieldMapCache !== null) {
            return self::$fieldMapCache;
        }

        $map    = [];
        $schema = self::getSchema();

        foreach ($schema as $tab) {
            if (!isset($tab['panels']) || !is_array($tab['panels'])) {
                continue;
            }
            foreach ($tab['panels'] as $panel) {
                if (!isset($panel['fields']) || !is_array($panel['fields'])) {
                    continue;
                }
                foreach ($panel['fields'] as $key => $field) {
                    $map[$key] = $field;
                    if (($field['type'] ?? '') === 'sortable' && !empty($field['toggles']) && is_array($field['toggles'])) {
                        foreach ($field['toggles'] as $toggleKey) {
                            $map[$toggleKey] = [
                                'type'    => 'toggle',
                                'default' => 1,
                            ];
                        }
                    }
                }
            }
        }

        self::$fieldMapCache = $map;
        return self::$fieldMapCache;
    }
}
