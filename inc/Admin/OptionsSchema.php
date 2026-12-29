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
        if (function_exists('es_get_schema_defaults')) {
            es_get_schema_defaults(true);
        }
        if (function_exists('delete_transient') && function_exists('es_defaults_transient_key')) {
            delete_transient(es_defaults_transient_key());
        }
    }

    /**
     * Shared card style choices for Product, Project, and Post cards.
     *
     * @return array<string, string>
     */
    private static function getCardStyleChoices(string $type = 'project', bool $includeInherit = false): array {
        $choices = [];
        if ($includeInherit) {
            $choices['inherit'] = self::t('ارث‌بری از سبک پیش‌فرض');
        }
        if ($type === 'post') {
            $choices['classic'] = self::t('سبک کلاسیک وبلاگ (کارت سفید استاندارد)');
        }
        $choices['card-1']  = self::t('سبک ۱: کلاسیکِ معماری روشن (Architectural Clean)');
        $choices['card-2']  = self::t('سبک ۲: گلس‌مورفیسم کریستالی تمام‌صفحه (Full-Bleed Crystal Glass)');
        $choices['card-3']  = self::t('سبک ۳: نوتچ معماری S-شکل (Architectural S-Curve Notch)');
        $choices['card-6']  = self::t('سبک ۴: مشخصات فنی مهندسی B2B (Technical Spec Blueprint)');
        $choices['card-9']  = self::t('سبک ۵: بنتوی نرم قرصی (Soft Organic Bento)');
        $choices['card-10'] = self::t('سبک ۶: پرده تعاملی هاور (Interactive Curtain Reveal)');

        if ($type === 'product') {
            $choices['shop']    = self::t('سبک کلاسیک فروشگاه (کارت سفید استاندارد)');
            $choices['style-1'] = self::t('سبک صنعتی تیره (کلاسیک ۱)');
            $choices['style-2'] = self::t('سبک شیشه‌ای جمع‌وجور (کلاسیک ۲)');
        }

        return $choices;
    }

    /**
     * Build unified sales expert choices (Contact Us team + custom panel experts) for Theme Options.
     *
     * @return array<string, string>
     */
    private static function getSalesExpertChoices(): array {
        if (class_exists(SalesExpertManager::class)) {
            return SalesExpertManager::getSelectChoices(true, self::t('پیش‌فرض عمومی (تنظیمات بخش تماس و پشتیبانی)'));
        }
        return ['' => self::t('پیش‌فرض عمومی (تنظیمات بخش تماس و پشتیبانی)')];
    }

    /**
     * Build category choices for Blog Preview filtering.
     *
     * @return array<string, string>
     */
    private static function getBlogCategoryChoices(): array {
        $choices = ['0' => self::t('همه دسته‌بندی‌ها (بدون فیلتر)')];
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
     * Build project_type taxonomy choices for homepage Projects Grid tab configuration.
     *
     * @return array<string, string>
     */
    public static function getProjectTypeChoices(): array {
        $choices = ['0' => self::t('— انتخاب با اسلاگ / شناسه دستی —')];
        if (function_exists('get_terms')) {
            $terms = get_terms([
                'taxonomy'   => 'project_type',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ]);
            if (is_array($terms) && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    if (isset($term->term_id, $term->name)) {
                        $countLabel = isset($term->count) ? ' (' . (int) $term->count . ')' : '';
                        $choices[(string) $term->term_id] = (string) $term->name . $countLabel;
                    }
                }
            }
        }
        return $choices;
    }

    /**
     * Build WooCommerce product_cat choices for homepage Featured Products selection.
     *
     * @return array<string, string>
     */
    public static function getProductCategoryChoices(): array {
        $choices = ['0' => self::t('— همه دسته‌بندی‌های محصولات —')];
        if (function_exists('get_terms')) {
            $terms = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ]);
            if (is_array($terms) && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    if (isset($term->term_id, $term->name)) {
                        $countLabel = isset($term->count) ? ' (' . (int) $term->count . ')' : '';
                        $choices[(string) $term->term_id] = (string) $term->name . $countLabel;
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
                'category' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                'question' => self::t('چگونه می‌توانم محصولات شرکت عرفان صنعت را خریداری کنم؟'),
                'answer'   => self::t('برای ثبت سفارش، کافی است با تیم فروش شرکت با تلفن ۰۳۱-۹۱۰۹۱۰۱۱ تماس بگیرید یا از طریق واتساپ، ایمیل یا فرم تماس موجود در سایت، اطلاعات مورد نیاز را ارسال کنید. پس از بررسی نیاز شما، کارشناسان ما با شما تماس می‌گیرند. راحت‌ترین و سریع‌ترین راه برای خرید محصولات و ثبت سفارش، تماس با تلفن شرکت است.'),
            ],
            [
                'category' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                'question' => self::t('آیا امکان ثبت سفارش آنلاین از طریق سایت وجود دارد؟'),
                'answer'   => self::t('در حال حاضر ثبت سفارش مستقیم از سایت به صورت فروشگاهی برای همه اقلام سفارشی فعال نیست، اما می‌توانید از طریق فرم تماس با ما در برگه تماس با ما یا گفت‌وگوی واتساپ، سفارش خود را ثبت و پیگیری کنید. تیم پشتیبانی عرفان صنعت اصفهان در سریع‌ترین زمان با شما تماس خواهد گرفت.'),
            ],
            [
                'category' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                'question' => self::t('برای ثبت سفارش چه اطلاعاتی باید ارائه دهم؟'),
                'answer'   => self::t('برای پردازش دقیق سفارش، اطلاعاتی مانند نوع محصول، تعداد، محل نصب، زمان تحویل مورد نظر و اطلاعات تماس کافی است. در پروژه‌های بزرگ، نقشه یا عکس محل نصب نیز دریافت می‌شود تا تیم طراحی بتواند قبل از شروع پروژه یک پیش‌طرح کلی از طرح مد نظر ارائه دهد و بتوانید بهتر سفارش خود را ثبت کنید.'),
            ],
            [
                'category' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                'question' => self::t('آیا امکان ثبت سفارش برای پروژه‌های سفارشی وجود دارد؟'),
                'answer'   => self::t('بله، شرکت عرفان صنعت آمادگی دارد تجهیزات روشنایی را دقیقاً مطابق با نیازهای ویژه هر پروژه طراحی و تولید کند. تنها کافی است جزئیات مدنظر خود را با مشاوران ما در میان بگذارید تا بهترین راه‌حل متناسب با پروژه‌تان ارائه شود.'),
            ],
            [
                'category' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                'question' => self::t('پس از ثبت سفارش، چه مراحلی طی می‌شود؟'),
                'answer'   => self::t('پس از دریافت اطلاعات و ثبت سفارش اولیه، پیش‌فاکتور برای شما صادر می‌شود. پس از تأیید و پرداخت، فرآیند آماده‌سازی، تست فنی، بسته‌بندی و ارسال کالا آغاز می‌گردد. در طول این مراحل، از طریق پیام یا تماس در جریان وضعیت سفارش قرار می‌گیرید.'),
            ],
            [
                'category' => self::t('محصولات و تولیدات شرکت'),
                'question' => self::t('چه محصولاتی توسط شرکت عرفان صنعت تولید می‌شود؟'),
                'answer'   => self::t('شرکت عرفان صنعت اصفهان مجموعه‌ای متنوع از تجهیزات نورپردازی شهری تولید می‌کند. از جمله این محصولات می‌توان به انواع پوینت‌لایت پیکسل، ریسه‌های LED، چراغ‌های خطی (Linear)، وال‌واشرها، لامپ‌های مناسبتی و المان‌های نوری حجمی اشاره کرد. این محصولات برای نورپردازی پل‌ها، نماهای ساختمانی، خیابان‌ها، پارک‌ها و مراسم‌های مناسبتی طراحی شده‌اند.'),
            ],
            [
                'category' => self::t('محصولات و تولیدات شرکت'),
                'question' => self::t('آیا محصولات عرفان صنعت در برابر شرایط آب‌وهوایی مقاوم هستند؟'),
                'answer'   => self::t('بله، اغلب محصولات دارای درجه حفاظت IP68 یا بالاتر هستند که آن‌ها را در برابر گردوغبار، رطوبت، بارش باران و تابش مستقیم خورشید مقاوم می‌سازد. همچنین از مواد مقاوم در برابر UV، گرما و سرما در ساخت آن‌ها استفاده شده است تا در فضای باز دچار فرسایش نشوند.'),
            ],
            [
                'category' => self::t('محصولات و تولیدات شرکت'),
                'question' => self::t('آیا محصولات قابلیت کنترل و برنامه‌ریزی دارند؟'),
                'answer'   => self::t('بله، بسیاری از محصولات مانند پوینت‌لایت‌ها و ریسه‌های دیجیتال قابلیت آدرس‌پذیری و برنامه‌ریزی دارند. این ویژگی امکان اجرای افکت‌های نوری متنوع، هماهنگی با صدا یا مناسبت‌ها و کنترل هوشمند را فراهم می‌سازد. کنترل‌ها به‌صورت نرم‌افزاری یا از طریق کنترلر سخت‌افزاری قابل تنظیم هستند.'),
            ],
            [
                'category' => self::t('محصولات و تولیدات شرکت'),
                'question' => self::t('آیا امکان تولید سفارشی بر اساس نیاز پروژه وجود دارد؟'),
                'answer'   => self::t('بله، شرکت عرفان صنعت توانایی تولید تجهیزات نوری به‌صورت کاملاً سفارشی، مطابق با نیاز خاص هر پروژه را دارد. کافی است ویژگی‌های مورد نظر خود مانند ابعاد، رنگ نور، قدرت روشنایی یا نحوه نصب را با تیم مشاوره در میان بگذارید تا محصولی دقیقاً مطابق با مشخصات شما طراحی و تولید گردد.'),
            ],
            [
                'category' => self::t('محصولات و تولیدات شرکت'),
                'question' => self::t('آیا محصولات شرکت دارای تاییدیه یا استانداردهای خاصی هستند؟'),
                'answer'   => self::t('بله، تمامی محصولات شرکت عرفان صنعت بر اساس استانداردهای روز و اصول مهندسی طراحی و تولید می‌شوند. این شرکت دارای گواهی‌نامه ISO 9001:2015 در حوزه مدیریت کیفیت است و محصولات پیش از عرضه، تحت آزمون‌های کنترل کیفی دقیق قرار می‌گیرند. این موضوع تضمین‌کننده عملکرد پایدار، ایمنی بالا و طول عمر محصولات در پروژه‌های شهری و صنعتی است.'),
            ],
            [
                'category' => self::t('خدمات فنی و پشتیبانی محصولات'),
                'question' => self::t('در صورت بروز مشکل، چگونه پشتیبانی دریافت کنم؟'),
                'answer'   => self::t('در صورت مواجه با هرگونه ایراد فنی یا اختلال در عملکرد تجهیزات، کافی است از طریق تماس تلفنی، واتساپ یا فرم تماس در سایت با تیم پشتیبانی عرفان صنعت در ارتباط باشید. کارشناسان فنی پس از بررسی اولیه، راهنمایی‌های لازم را ارائه داده و در صورت نیاز، تکنسین متخصص به محل اعزام خواهد شد.'),
            ],
            [
                'category' => self::t('خدمات فنی و پشتیبانی محصولات'),
                'question' => self::t('آیا گارانتی شامل تعمیر و تعویض قطعات هم می‌شود؟'),
                'answer'   => self::t('بله، در بازه گارانتی، در صورت اثبات ایراد فنی ناشی از تولید، قطعات معیوب به صورت رایگان تعمیر یا تعویض می‌شوند. حتی پس از پایان دوره گارانتی نیز امکان تعمیر با دریافت هزینه مصوب وجود دارد. هدف ما حفظ عملکرد بهینه تجهیزات در بلندمدت است.'),
            ],
            [
                'category' => self::t('خدمات فنی و پشتیبانی محصولات'),
                'question' => self::t('چه خدمات فنی پیش از نصب ارائه می‌شود؟'),
                'answer'   => self::t('پیش از نصب، تیم فنی شرکت می‌تواند خدماتی مانند بازدید از محل پروژه، بررسی زیرساخت‌ها، ارائه پیشنهاد فنی و پیش‌طرح را ارائه دهد. این خدمات موجب اجرای دقیق‌تر و حرفه‌ای‌تر پروژه خواهد شد.'),
            ],
            [
                'category' => self::t('خدمات فنی و پشتیبانی محصولات'),
                'question' => self::t('آیا خدمات پشتیبانی شامل آموزش کار با تجهیزات نیز می‌شود؟'),
                'answer'   => self::t('بله، پس از نصب محصولات، تیم فنی شرکت آموزش‌های لازم درباره نحوه کار با تجهیزات، نگهداری و نکات ایمنی را به کاربران ارائه می‌دهد. این آموزش‌ها به‌صورت حضوری یا راهنمای مکتوب ارائه می‌شود تا اطمینان حاصل شود که مشتریان بتوانند به‌درستی از تجهیزات استفاده کنند و عمر مفید آن‌ها را افزایش دهند.'),
            ],
            [
                'category' => self::t('خدمات فنی و پشتیبانی محصولات'),
                'question' => self::t('شرکت عرفان صنعت چه سابقه‌ای در صنعت روشنایی دارد؟'),
                'answer'   => self::t('شرکت عرفان صنعت اصفهان با بیش از دو دهه تجربه در زمینه طراحی و تولید تجهیزات نورپردازی شهری و صنعتی فعالیت می‌کند. این شرکت با تکیه بر دانش مهندسی، تیم متخصص و استفاده از فناوری‌های روز، موفق شده پروژه‌های متعددی در سطح کشور اجرا کند و به‌عنوان یکی از برندهای معتبر در این حوزه شناخته شود.'),
            ],
            [
                'category' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                'question' => self::t('چه نوع پروژه‌هایی توسط عرفان صنعت اجرا شده است؟'),
                'answer'   => self::t('عرفان صنعت تاکنون در پروژه‌های مختلفی از جمله نورپردازی پل‌ها، نمای ساختمان‌های شهری، پارک‌ها، المان‌های مناسبتی و جشنواره‌های نور شرکت داشته است. این پروژه‌ها عمدتاً با همکاری شهرداری‌ها، سازمان‌های عمرانی و شرکت‌های ساختمانی در شهرهای مختلف کشور انجام شده‌اند.'),
            ],
            [
                'category' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                'question' => self::t('آیا نمونه پروژه‌های اجراشده شرکت قابل مشاهده است؟'),
                'answer'   => self::t('بله، در وب‌سایت رسمی شرکت بخشی به نام «پروژه‌ها» وجود دارد که در آن تصاویر، توضیحات و مشخصات فنی تعدادی از پروژه‌های انجام‌شده قرار داده شده است. مشتریان می‌توانند با مراجعه به این بخش، با سطح کیفیت اجرا و تنوع پروژه‌های عرفان صنعت آشنا شوند.'),
            ],
            [
                'category' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                'question' => self::t('آیا امکان همکاری با شرکت در پروژه‌های جدید وجود دارد؟'),
                'answer'   => self::t('قطعاً، شرکت عرفان صنعت آماده همکاری با نهادهای دولتی، شهرداری‌ها، دفاتر معماری و شرکت‌های پیمانکار در پروژه‌های نورپردازی است. برای شروع همکاری، کافی است از طریق راه‌های ارتباطی وب‌سایت با ما تماس بگیرید تا جلسه مشاوره و بررسی فنی برگزار شود.'),
            ],
            [
                'category' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                'question' => self::t('چه عواملی باعث تمایز عرفان صنعت از سایر تولیدکنندگان تجهیزات نورپردازی شده است؟'),
                'answer'   => self::t('یکی از مهم‌ترین عوامل تمایز عرفان صنعت، استفاده از مواد اولیه با کیفیت، توان تولید داخلی، ارائه پیش‌طرح تخصصی برای هر پروژه و پشتیبانی کامل از مشتری است. همچنین شرکت با ارائه خدمات مشاوره، طراحی، اجرا و خدمات پس از فروش یکپارچه، توانسته اعتماد کارفرمایان و شهرداری‌های معتبر را جلب کند.'),
            ],
            [
                'category' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                'question' => self::t('آیا شرکت در نمایشگاه‌ها یا رویدادهای تخصصی حضور دارد؟'),
                'answer'   => self::t('بله، شرکت عرفان صنعت به‌صورت منظم در نمایشگاه‌های تخصصی نور، برق و شهرسازی شرکت می‌کند تا محصولات جدید را معرفی کرده و ارتباط نزدیک‌تری با مشتریان و متخصصان برقرار نماید. این حضور، فرصتی برای نمایش توانمندی‌ها و دریافت بازخورد مستقیم از فعالان حوزه نورپردازی است.'),
            ],
        ];
    }

    /**
     * Default standard badges rendered in the footer company column.
     *
     * @return array<int, array{enabled: int, label: string}>
     */
    public static function getDefaultFooterBadges(): array {
        if (function_exists('es_default_footer_badges')) {
            return es_default_footer_badges();
        }
        return [
            ['enabled' => 1, 'label' => 'ISO 9001:2015'],
            ['enabled' => 1, 'label' => 'IP67 / IP68'],
            ['enabled' => 1, 'label' => self::t('کد بین‌المللی GS1')],
            ['enabled' => 1, 'label' => self::t('عرضه در سامانه ستاد')],
        ];
    }

    /**
     * Default quick access links rendered in the footer quick links column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    public static function getDefaultFooterQuickLinks(): array {
        if (function_exists('es_default_footer_quick_links')) {
            return es_default_footer_quick_links();
        }
        return [
            ['enabled' => 1, 'title' => self::t('فروشگاه محصولات'), 'url' => 'shop', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('پروژه‌های اجراشده'), 'url' => 'projects', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('خدمات نورپردازی'), 'url' => 'services', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('مجوزها و افتخارات'), 'url' => 'licenses', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('سوالات متداول'), 'url' => 'faq', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('شرایط گارانتی محصولات'), 'url' => 'warranty', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('فرصت‌های شغلی و استخدام'), 'url' => 'recruitment', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('اخبار و مقالات'), 'url' => 'blog', 'new_tab' => 0],
        ];
    }

    /**
     * Default product category links rendered in the footer categories column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    public static function getDefaultFooterCategories(): array {
        if (function_exists('es_default_footer_categories')) {
            return es_default_footer_categories();
        }
        return [
            ['enabled' => 1, 'title' => self::t('پوینت لایت پیکسل LED (IP68)'), 'url' => 'point-light', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('ریسه و تزئینات نورپردازی شهری'), 'url' => 'strings-and-lighting-decorations', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('ریسه بلوطی LED هفت‌رنگ'), 'url' => 'ریسه-بلوطی', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('ریسه سوزنی شهری ضدآب (IP68)'), 'url' => 'needle-thread', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('درخت نوری هوشمند (دلسا و آرتام)'), 'url' => 'light-tree', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('المان‌های نورپردازی و خورشیدنما'), 'url' => 'urban-lighting-elements', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('لینیرلایت و والواشر نما'), 'url' => 'wall-washer-inear-light', 'new_tab' => 0],
            ['enabled' => 1, 'title' => self::t('باکس کنترل هوشمند نورپردازی'), 'url' => 'control-box', 'new_tab' => 0],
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
                'Vazirmatn' => self::t('وزیرمتن (Vazirmatn - بارگذاری محلی سریع)'),
                'system'    => self::t('فونت پیش‌فرض سیستم عامل'),
            ];

        $inheritChoices = class_exists('\ErfanSanat\Theme\Core\FontManager')
            ? \ErfanSanat\Theme\Core\FontManager::getFontChoices(true)
            : array_merge(['inherit' => self::t('ارث‌بری از فونت پایه سایت')], $baseChoices);

        $weightChoices = [
            'inherit' => self::t('پیش‌فرض (ارث‌بری)'),
            '300'     => self::t('300 — سبک (Light)'),
            '400'     => self::t('400 — معمولی (Regular)'),
            '500'     => self::t('500 — متوسط (Medium)'),
            '600'     => self::t('600 — نیمه‌ضخیم (SemiBold)'),
            '700'     => self::t('700 — ضخیم (Bold)'),
            '800'     => self::t('800 — فوق‌ضخیم (ExtraBold)'),
            '900'     => self::t('900 — سیاه (Black)'),
        ];

        return [
            'font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت پیش‌فرض و پایه کل سایت (Body)'),
                'default' => 'Vazirmatn',
                'choices' => $baseChoices,
                'width'   => 'half',
            ],
            'base_font_size' => [
                'type'    => 'range',
                'label'   => self::t('اندازه پایه متون (پیکسل)'),
                'default' => 14,
                'min'     => 12,
                'max'     => 20,
                'step'    => 1,
                'unit'    => 'px',
                'width'   => 'half',
            ],
            'body_font_weight' => [
                'type'    => 'select',
                'label'   => self::t('وزن پیش‌فرض متن بدنه'),
                'default' => '400',
                'choices' => [
                    '300' => self::t('300 — سبک'),
                    '400' => self::t('400 — معمولی (پیشنهادی)'),
                    '500' => self::t('500 — متوسط'),
                    '600' => self::t('600 — نیمه‌ضخیم'),
                    '700' => self::t('700 — ضخیم'),
                ],
                'width'   => 'half',
            ],
            'body_line_height' => [
                'type'        => 'text',
                'label'       => self::t('فاصله خطوط متن بدنه (Line Height)'),
                'default'     => '1.75',
                'dir'         => 'ltr',
                'placeholder' => '1.75',
                'width'       => 'half',
            ],
            'heading_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت تیترها و عناوین (H1 تا H6)'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'third',
            ],
            'heading_font_weight' => [
                'type'    => 'select',
                'label'   => self::t('وزن تیترها'),
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'third',
            ],
            'heading_line_height' => [
                'type'        => 'text',
                'label'       => self::t('فاصله خطوط تیترها (اختیاری)'),
                'default'     => '',
                'dir'         => 'ltr',
                'placeholder' => '1.35',
                'width'       => 'third',
            ],
            'nav_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت هدر، نوار بالا و مگامنو'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'nav_font_weight' => [
                'type'    => 'select',
                'label'   => self::t('وزن منوی ناوبری'),
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'half',
            ],
            'button_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت دکمه‌ها و فراخوان‌ها (Buttons & CTA)'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'button_font_weight' => [
                'type'    => 'select',
                'label'   => self::t('وزن متن دکمه‌ها'),
                'default' => 'inherit',
                'choices' => $weightChoices,
                'width'   => 'half',
            ],
            'shop_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت فروشگاه و کارت‌های محصول'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'price_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت قیمت‌ها و مبالغ مالی'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'prose_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت متن مقالات و برگه‌ها (.ese-prose)'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'third',
            ],
            'prose_font_size' => [
                'type'    => 'range',
                'label'   => self::t('اندازه متن مقالات (پیکسل)'),
                'default' => 15,
                'min'     => 13,
                'max'     => 22,
                'step'    => 1,
                'unit'    => 'px',
                'width'   => 'third',
            ],
            'prose_line_height' => [
                'type'        => 'text',
                'label'       => self::t('فاصله خطوط مقالات'),
                'default'     => '2.25',
                'dir'         => 'ltr',
                'placeholder' => '2.25',
                'width'       => 'third',
            ],
            'footer_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت فوتر سازمانی'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'mono_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت کدهای فنی و شناسه‌ها (Mono / Code)'),
                'default' => 'inherit',
                'choices' => $inheritChoices,
                'width'   => 'half',
            ],
            'admin_font_family' => [
                'type'    => 'select',
                'label'   => self::t('فونت پیشخوان مدیریت وردپرس'),
                'default' => 'Vazirmatn',
                'choices' => $baseChoices,
                'width'   => 'half',
            ],
            'admin_font_scope' => [
                'type'    => 'select',
                'label'   => self::t('دامنه اعمال فونت در پیشخوان'),
                'default' => 'all_admin',
                'choices' => [
                    'all_admin'  => self::t('کل پیشخوان وردپرس (منوها، نوار بالا و تنظیمات)'),
                    'theme_only' => self::t('فقط پنل تنظیمات قالب عرفان صنعت'),
                    'none'       => self::t('غیرفعال (استفاده از فونت پیش‌فرض وردپرس)'),
                ],
                'width'   => 'half',
            ],
        ];
    }

    /**
     * Translate an admin string when the i18n layer is available.
     *
     * Calling __() directly broke CLI harnesses that stub the admin instead of
     * WordPress; t() keeps the textdomain while staying loadable in tests.
     */
    protected static function t(string $text): string {
        return function_exists('__') && (!function_exists('doing_action') || doing_action('after_setup_theme') || did_action('after_setup_theme'))
            ? __($text, 'erfansanat')
            : $text;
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
                'label' => self::t('عمومی و برندینگ'),
                'icon'  => 'dashicons-admin-home',
                'panels' => [
                    [
                        'id'    => 'brand',
                        'title' => self::t('هویت برند و لوگو'),
                        'icon'  => 'dashicons-admin-site',
                        'desc'  => self::t('تنظیمات نام، نشان، لوگوی تصویری و فاوآیکون وب‌سایت عرفان صنعت اصفهان.'),
                        'fields' => [
                            'site_title'        => ['type' => 'text', 'label' => self::t('نام رسمی شرکت'), 'default' => self::t('عرفان صنعت اصفهان'), 'width' => 'half'],
                            'site_tagline'      => ['type' => 'text', 'label' => self::t('شعار سازمانی'), 'default' => self::t('شرکت دانش‌بنیان نورپردازی شهری و صنعتی'), 'width' => 'half'],
                            'logo_text'         => ['type' => 'text', 'label' => self::t('مخفف متنی برند'), 'default' => 'ESE', 'width' => 'half'],
                            'logo_image'        => ['type' => 'image', 'label' => self::t('لوگوی اصلی دسکتاپ'), 'default' => ''],
                            'logo_image_mobile' => ['type' => 'image', 'label' => self::t('لوگوی نسخه موبایل'), 'default' => ''],
                            'logo_width'        => ['type' => 'range', 'label' => self::t('عرض لوگو در هدر دسکتاپ (پیکسل)'), 'default' => 140, 'min' => 60, 'max' => 280, 'step' => 5, 'unit' => 'px', 'width' => 'half'],
                            'logo_width_mobile' => ['type' => 'range', 'label' => self::t('عرض لوگو در هدر موبایل (پیکسل)'), 'desc' => self::t('تنظیم عرض لوگوی نمایشی در نمای موبایل و تبلت (کوچک‌تر از ۱۰۲۴ پیکسل).'), 'default' => 56, 'min' => 28, 'max' => 220, 'step' => 2, 'unit' => 'px', 'width' => 'half'],
                            'logo_align_mobile' => [
                                'type'    => 'select',
                                'label'   => self::t('جایگاه و تراز لوگو در موبایل'),
                                'desc'    => self::t('تعیین محل قرارگیری لوگو و عنوان شرکت در نوار هدر موبایل.'),
                                'default' => 'right',
                                'width'   => 'half',
                                'choices' => [
                                    'right'  => self::t('سمت راست (پیش‌فرض RTL)'),
                                    'center' => self::t('وسط‌چین (Center)'),
                                    'left'   => self::t('سمت چپ (Left)'),
                                ],
                            ],
                            'logo_show_text'    => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش نام شرکت و شعار در کنار لوگوی عکسی'),
                                'desc'    => self::t('با فعال بودن این گزینه، پس از انتخاب لوگوی تصویری نیز نام رسمی شرکت و شعار سازمانی در هدر نمایش داده می‌شود.'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'favicon'           => ['type' => 'image', 'label' => self::t('فاوآیکون مرورگر'), 'desc' => self::t('تصویر با ابعاد ۵۱۲×۵۱۲ پیکسل پیشنهاد می‌شود.'), 'default' => ''],
                        ],
                    ],
                    [
                        'id'    => 'behavior',
                        'title' => self::t('رفتار عمومی صفحات'),
                        'icon'  => 'dashicons-admin-settings',
                        'desc'  => self::t('تنظیمات اسکرول، بافت‌های شبکه‌ای، هاله‌های نوری و تصاویر پیش‌فرض.'),
                        'fields' => [
                            'back_to_top'    => ['type' => 'toggle', 'label' => self::t('دکمه بازگشت به بالا'), 'default' => 1],
                            'smooth_scroll'  => ['type' => 'toggle', 'label' => self::t('اسکرول نرم در کل سایت'), 'default' => 1],
                            'grid_overlay'   => ['type' => 'toggle', 'label' => self::t('نمایش بافت شبکه‌ای پس‌زمینه (Grid Glow)'), 'default' => 1],
                            'ambient_blobs'  => ['type' => 'toggle', 'label' => self::t('نمایش هاله‌های نوری شناور (Ambient Glow Blobs)'), 'default' => 1],
                            'img_fallback'   => ['type' => 'image', 'label' => self::t('تصویر پیش‌فرض مطالب و پروژه‌ها بدون عکس'), 'default' => ''],
                        ],
                    ],
                    [
                        'id'    => 'colors',
                        'title' => self::t('رنگ‌ها و پالت هویت برند'),
                        'icon'  => 'dashicons-art',
                        'desc'  => self::t('انتخاب پالت آماده یا سفارشی‌سازی کامل رنگ‌های اصلی سازمانی، هاورها، کارت‌ها و کنتراست متن سراسر وب‌سایت.'),
                        'fields' => [
                            'color_preset'       => [
                                'type'    => 'select',
                                'label'   => self::t('پالت رنگی آماده هویت برند'),
                                'desc'    => self::t('برای استفاده از رنگ‌های اختصاصی زیر، گزینه «پالت دلخواه» را انتخاب کنید.'),
                                'default' => 'erfan-emerald',
                                'choices' => [
                                    'erfan-emerald'   => self::t('پالت رسمی عرفان صنعت (سبز زمردی + طلایی)'),
                                    'industrial-navy' => self::t('پالت مهندسی سرمه‌ای صنعتی (Navy + طلایی)'),
                                    'royal-teal'      => self::t('پالت فیروزه‌ای دانش‌بنیان (Teal + کهربایی)'),
                                    'custom'          => self::t('پالت دلخواه (اعمال رنگ‌های انتخابی زیر)'),
                                ],
                            ],
                            'color_primary'      => ['type' => 'color', 'label' => self::t('رنگ اصلی برند (Primary)'), 'default' => '#047857', 'width' => 'half'],
                            'color_primary_dark' => ['type' => 'color', 'label' => self::t('رنگ تیره برند / هاور (Primary Dark)'), 'default' => '#065f46', 'width' => 'half'],
                            'color_primary_light'=> ['type' => 'color', 'label' => self::t('رنگ روشن برند / تاکید (Primary Light)'), 'default' => '#10b981', 'width' => 'half'],
                            'color_accent_gold'  => ['type' => 'color', 'label' => self::t('رنگ تاکیدی طلایی (نشان‌ها و رتبه‌ها)'), 'default' => '#f59e0b', 'width' => 'half'],
                            'color_body_bg'      => ['type' => 'color', 'label' => self::t('پس‌زمینه اصلی سایت (Surface)'), 'default' => '#f6f8f7', 'width' => 'half'],
                            'color_card_bg'      => ['type' => 'color', 'label' => self::t('پس‌زمینه کارت‌ها و باکس‌ها'), 'default' => '#ffffff', 'width' => 'half'],
                            'color_text_primary' => ['type' => 'color', 'label' => self::t('رنگ متن اصلی (کنتراست بالا)'), 'default' => '#0f172a', 'width' => 'half'],
                            'color_text_muted'   => ['type' => 'color', 'label' => self::t('رنگ متن ثانویه و توضیحات'), 'default' => '#475569', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 2. تایپوگرافی و فونت‌ها */
            'typography' => [
                'label' => self::t('تایپوگرافی و فونت‌ها'),
                'icon'  => 'dashicons-editor-textcolor',
                'panels' => [
                    [
                        'id'    => 'font_library',
                        'title' => self::t('کتابخانه و آپلود فونت‌ها'),
                        'icon'  => 'dashicons-upload',
                        'desc'  => self::t('آپلود فونت‌های سفارشی (متغیر تک‌فایلی یا چندوزنی مجزا با فرمت‌های WOFF2 / WOFF / TTF) و ذخیره مستقیم در پوشه قالب با مسیر ۱۰۰٪ قابل‌حمل.'),
                        'fields' => [
                            'custom_fonts' => [
                                'type'    => 'custom_fonts',
                                'label'   => self::t('فونت‌های سفارشی'),
                                'default' => [],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'section_typography',
                        'title' => self::t('فونت بخش‌های مختلف سایت'),
                        'icon'  => 'dashicons-admin-appearance',
                        'desc'  => self::t('تنظیم دقیق فونت، وزن و فاصله خطوط برای کل بدنه سایت، تیترها، منو، دکمه‌ها، فروشگاه، مقالات، فوتر و پیشخوان مدیریت.'),
                        'fields' => self::buildSectionTypographyFields(),
                    ],
                    [
                        'id'    => 'custom_selectors',
                        'title' => self::t('فونت کلاس‌ها و سلکتورهای خاص CSS'),
                        'icon'  => 'dashicons-editor-code',
                        'desc'  => self::t('اختصاص فونت، وزن و اندازه دلخواه به کلاس‌ها یا شناسه‌های خاص CSS (مانند .hero-title یا #custom-banner h2) بدون نیاز به کدنویسی دستی.'),
                        'fields' => [
                            'custom_font_rules' => [
                                'type'         => 'repeater',
                                'label'        => self::t('قوانین فونت برای کلاس‌ها و سلکتورهای سفارشی'),
                                'button_label' => self::t('افزودن قانون فونت برای کلاس / سلکتور جدید'),
                                'default'      => [],
                                'fields'       => [
                                    'enabled'     => ['type' => 'toggle', 'label' => self::t('فعال‌سازی قانون'), 'default' => 1, 'width' => 'half'],
                                    'important'   => ['type' => 'toggle', 'label' => self::t('اعمال اولویت (!important)'), 'default' => 0, 'width' => 'half'],
                                    'label'       => ['type' => 'text', 'label' => self::t('عنوان راهنما (مثلاً تیتر بنر کمپین)'), 'default' => '', 'width' => 'half'],
                                    'selector'    => ['type' => 'text', 'label' => self::t('کلاس یا سلکتور CSS (مثلاً .my-title, #box h2)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => '.my-custom-class, .hero-title', 'width' => 'half'],
                                    'font_family' => [
                                        'type'    => 'select',
                                        'label'   => self::t('فونت اختصاصی'),
                                        'default' => 'Vazirmatn',
                                        'choices' => class_exists('\ErfanSanat\Theme\Core\FontManager')
                                            ? \ErfanSanat\Theme\Core\FontManager::getFontChoices(false)
                                            : ['Vazirmatn' => self::t('وزیرمتن (Vazirmatn)')],
                                        'width'   => 'half',
                                    ],
                                    'font_weight' => [
                                        'type'    => 'select',
                                        'label'   => self::t('وزن قلم (Weight)'),
                                        'default' => 'inherit',
                                        'choices' => [
                                            'inherit' => self::t('ارث‌بری (پیش‌فرض)'),
                                            '100'     => self::t('100 — نازک (Thin)'),
                                            '200'     => self::t('200 — فوق‌سبک (ExtraLight)'),
                                            '300'     => self::t('300 — سبک (Light)'),
                                            '400'     => self::t('400 — معمولی (Regular)'),
                                            '500'     => self::t('500 — متوسط (Medium)'),
                                            '600'     => self::t('600 — نیمه‌ضخیم (SemiBold)'),
                                            '700'     => self::t('700 — ضخیم (Bold)'),
                                            '800'     => self::t('800 — فوق‌ضخیم (ExtraBold)'),
                                            '900'     => self::t('900 — سیاه (Black)'),
                                        ],
                                        'width'   => 'half',
                                    ],
                                    'font_size'   => ['type' => 'text', 'label' => self::t('اندازه فونت (اختیاری)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => self::t('18px یا 1.25rem'), 'width' => 'half'],
                                    'line_height' => ['type' => 'text', 'label' => self::t('فاصله خطوط (اختیاری)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => '1.6', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'font_performance',
                        'title' => self::t('بهینه‌سازی، ارقام و پیش‌بارگذاری'),
                        'icon'  => 'dashicons-performance',
                        'desc'  => self::t('کنترل نحوه نمایش حروف هنگام لود صفحه (FOUT/FOIT)، هم‌عرض‌سازی اعداد و پیش‌بارگذاری هوشمند فونت‌های فعال.'),
                        'fields' => [
                            'font_display_mode' => [
                                'type'    => 'select',
                                'label'   => self::t('استراتژی نمایش فونت (font-display)'),
                                'default' => 'swap',
                                'width'   => 'half',
                                'choices' => [
                                    'swap'     => self::t('swap — نمایش فوری متن و جایگزینی فونت (پیشنهادی)'),
                                    'optional' => self::t('optional — اولویت سرعت حداکثری در شبکه‌های کند'),
                                    'fallback' => self::t('fallback — تعادل بین swap و جلوگیری از پرش'),
                                    'block'    => self::t('block — انتظار کوتاه برای لود کامل فونت'),
                                ],
                            ],
                            'font_tabular_nums' => [
                                'type'    => 'toggle',
                                'label'   => self::t('هم‌عرض‌سازی اعداد در قیمت‌ها، جداول و آمارها (tabular-nums)'),
                                'default' => 1,
                            ],
                            'perf_preload_latin_subset' => [
                                'type'       => 'toggle',
                                'label'      => self::t('پیش‌بارگذاری هم‌زمان زیرمجموعه لاتین و اعداد (در صورت فعال بودن Preload)'),
                                'default'    => 1,
                                'depends_on' => 'perf_preload_fonts',
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 4. هدر و ناوبری */
            'header' => [
                'label' => self::t('هدر و ناوبری'),
                'icon'  => 'dashicons-menu-alt3',
                'panels' => [
                    [
                        'id'    => 'topbar',
                        'title' => self::t('نوار اعلان بالایی (Top Bar)'),
                        'icon'  => 'dashicons-megaphone',
                        'desc'  => self::t('کنترل کامل نوار اطلاع‌رسانی بالای هدر، بج برجسته، پیوندهای اقدام و سازمانی.'),
                        'fields' => [
                            'topbar_enable'        => ['type' => 'toggle', 'label' => self::t('نمایش نوار اعلان بالای سایت'), 'default' => 1],
                            'topbar_theme'         => [
                                'type'       => 'select',
                                'label'      => self::t('پالت رنگی نوار اعلان'),
                                'default'    => 'emerald_soft',
                                'width'      => 'half',
                                'depends_on' => 'topbar_enable',
                                'choices'    => [
                                    'emerald_soft'   => self::t('زمردی ملایم (پیش‌فرض برند)'),
                                    'emerald_dark'   => self::t('سبز تیره صنعتی'),
                                    'slate_dark'     => self::t('متالیک تیره مدرن'),
                                    'white_bordered' => self::t('سفید با خط مرزی'),
                                ],
                            ],
                            'topbar_badge'         => ['type' => 'text', 'label' => self::t('برچسب / نشان اعلان'), 'default' => self::t('تولید ملی • دانش‌بنیان'), 'width' => 'half', 'depends_on' => 'topbar_enable'],
                            'topbar_text'          => ['type' => 'text', 'label' => self::t('متن پیام اعلان'), 'default' => self::t('طراحی و تولید انواع المان‌های نوری شهری، درخت نوری هوشمند و پروژکتورهای صنعتی با ۲۴ ماه گارانتی طلایی تعویض'), 'depends_on' => 'topbar_enable'],
                            'topbar_cta_enable'    => ['type' => 'toggle', 'label' => self::t('نمایش دکمه اقدام در نوار بالایی'), 'default' => 1, 'width' => 'half', 'depends_on' => 'topbar_enable'],
                            'topbar_mobile_enable' => ['type' => 'toggle', 'label' => self::t('نمایش نوار اعلان در صفحات کوچک موبایل'), 'default' => 0, 'width' => 'half', 'depends_on' => 'topbar_enable'],
                            'topbar_link_text'     => ['type' => 'text', 'label' => self::t('متن دکمه اقدام'), 'default' => self::t('استعلام آنلاین'), 'width' => 'half', 'depends_on' => ['topbar_enable', 'topbar_cta_enable']],
                            'topbar_link_url'      => ['type' => 'text', 'label' => self::t('لینک دکمه اقدام'), 'default' => '#inquiry', 'width' => 'half', 'depends_on' => ['topbar_enable', 'topbar_cta_enable']],
                            'topbar_links_enable'  => ['type' => 'toggle', 'label' => self::t('نمایش لینک‌های سریع سمت چپ (دسکتاپ)'), 'default' => 1, 'width' => 'half', 'depends_on' => 'topbar_enable'],
                            'topbar_links_source'  => [
                                'type'       => 'select',
                                'label'      => self::t('منبع لینک‌های سریع نوار بالایی'),
                                'desc'       => self::t('با انتخاب «فهرست وردپرس»، بخش لینک‌های دستی زیر مخفی شده و محتوا به‌طور خودکار از جایگاه «منوی لینک‌های سریع نوار بالایی (Top Bar)» در نمایش ← فهرست‌ها بارگذاری می‌شود.'),
                                'default'    => 'custom',
                                'width'      => 'half',
                                'depends_on' => ['topbar_enable', 'topbar_links_enable'],
                                'choices'    => [
                                    'custom'  => self::t('لینک‌های سفارشی همین پنل'),
                                    'wp_menu' => self::t('فهرست وردپرس (جایگاه Top Bar)'),
                                ],
                            ],
                            'topbar_custom_links'  => [
                                'type'              => 'repeater',
                                'label'             => self::t('مدیریت لینک‌های سریع نوار بالایی'),
                                'button_label'      => self::t('افزودن لینک جدید به نوار بالایی'),
                                'depends_on'        => ['topbar_enable', 'topbar_links_enable'],
                                'depends_on_values' => ['topbar_links_source' => 'custom'],
                                'default'      => [
                                    ['enabled' => 1, 'title' => self::t('مجوزها و افتخارات'), 'url' => 'licenses', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => self::t('گارانتی ۲۴ ماهه'), 'url' => 'warranty', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => self::t('استخدام'), 'url' => 'recruitment', 'highlight' => 0, 'new_tab' => 0],
                                    ['enabled' => 1, 'title' => self::t('پنل کاربری و سفارشات'), 'url' => 'myaccount', 'highlight' => 1, 'new_tab' => 0],
                                ],
                                'fields'       => [
                                    'enabled'   => ['type' => 'toggle', 'label' => self::t('فعال'), 'default' => 1, 'width' => 'half'],
                                    'highlight' => ['type' => 'toggle', 'label' => self::t('سبک برجسته (پررنگ)'), 'default' => 0, 'width' => 'half'],
                                    'title'     => ['type' => 'text', 'label' => self::t('عنوان لینک'), 'default' => '', 'width' => 'half'],
                                    'url'       => ['type' => 'text', 'label' => self::t('آدرس لینک یا کلید برگه (مثل licenses, warranty, myaccount, /blog/)'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'new_tab'   => ['type' => 'toggle', 'label' => self::t('باز شدن در تب جدید'), 'default' => 0, 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'layout',
                        'title' => self::t('ابعاد، رفتار و ظاهر هدر (Layout & Behavior)'),
                        'icon'  => 'dashicons-layout',
                        'desc'  => self::t('تنظیمات چسبان بودن هدر هنگام اسکرول، افکت شیشه‌ای بلور، تراکم ارتفاع و عرض کانتینر.'),
                        'fields' => [
                            'header_sticky_mode'     => [
                                'type'    => 'select',
                                'label'   => self::t('رفتار اسکرول هدر (Sticky Mode)'),
                                'default' => 'fixed',
                                'width'   => 'half',
                                'choices' => [
                                    'fixed'      => self::t('چسبان دائمی در بالای صفحه (Fixed)'),
                                    'smart_hide' => self::t('چسبان هوشمند (پنهان با اسکرول پایین، ظاهر با اسکرول بالا)'),
                                    'static'     => self::t('ثابت غیرچسبان (Static)'),
                                ],
                            ],
                            'header_container_width' => [
                                'type'    => 'select',
                                'label'   => self::t('عرض کانتینر هدر'),
                                'default' => '1300',
                                'width'   => 'half',
                                'choices' => [
                                    '1300' => self::t('استاندارد (۱۳۰۰ پیکسل)'),
                                    '1440' => self::t('عریض (۱۴۴۰ پیکسل)'),
                                    'full' => self::t('تمام‌عرض با حاشیه جانبی (Full-width Boxed)'),
                                ],
                            ],
                            'header_density'         => [
                                'type'    => 'select',
                                'label'   => self::t('تراکم و پدینگ هدر (Density)'),
                                'default' => 'normal',
                                'width'   => 'half',
                                'choices' => [
                                    'normal'   => self::t('استاندارد و متعادل'),
                                    'compact'  => self::t('کامپکت و فشرده (ارتفاع کمتر)'),
                                    'spacious' => self::t('جادار و باز (ارتفاع بیشتر)'),
                                ],
                            ],
                            'header_bg_style'        => [
                                'type'    => 'select',
                                'label'   => self::t('جلوه پس‌زمینه هدر (Backdrop Surface)'),
                                'default' => 'glass',
                                'width'   => 'half',
                                'choices' => [
                                    'glass'            => self::t('شیشه‌ای نیمه‌شفاف با بلور (Glassmorphism)'),
                                    'solid_white'      => self::t('سفید خالص ۱۰۰٪ مات'),
                                    'transparent_home' => self::t('شفاف بدون پس‌زمینه روی بنر صفحه اصلی'),
                                ],
                            ],
                            'header_border_shadow'   => [
                                'type'    => 'select',
                                'label'   => self::t('حاشیه و سایه پایینی هدر'),
                                'default' => 'border_bottom',
                                'width'   => 'half',
                                'choices' => [
                                    'border_bottom' => self::t('خط تفکیک مرزی باریک (Border-bottom)'),
                                    'drop_shadow'   => self::t('سایه شناور ملایم بدون خط (Drop Shadow)'),
                                    'none'          => self::t('کاملاً بدون خط و بدون سایه'),
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'actions',
                        'title' => self::t('چیدمان و دکمه‌های اکشن هدر (Actions & Buttons)'),
                        'icon'  => 'dashicons-sort',
                        'desc'  => self::t('امکان جابه‌جایی و درگ‌ان‌دراپ دکمه‌های سمت چپ هدر (مانند تغییر جای حساب کاربری با جستجو یا سبد خرید) و تنظیمات هر دکمه.'),
                        'fields' => [
                            'header_actions_order'     => [
                                'type'    => 'sortable',
                                'label'   => self::t('ترتیب و نمایش دکمه‌های تعاملی هدر (دسکتاپ)'),
                                'desc'    => self::t('با جابه‌جایی ردیف‌ها و کلیدهای کنار آن، ترتیب و نمایش دکمه‌های هدر را در نمای دسکتاپ تنظیم کنید.'),
                                'default' => 'search,account,cart,cta,phone',
                                'toggles' => [
                                    'search'  => 'header_show_search_button',
                                    'account' => 'header_show_account_button',
                                    'cart'    => 'header_show_cart_button',
                                    'cta'     => 'header_show_cta_button',
                                ],
                                'choices' => [
                                    'search'  => self::t('🔍 کادر یا دکمه جستجوی زنده'),
                                    'account' => self::t('👤 دکمه ورود و حساب کاربری'),
                                    'cart'    => self::t('🛒 آیکون سبد خرید و نشانگر اقلام'),
                                    'cta'     => self::t('📞 دکمه مشاوره مهندسی و استعلام'),
                                    'phone'   => self::t('☎ دکمه تماس مستقیم تلفنی'),
                                ],
                            ],
                            'header_mobile_actions_order' => [
                                'type'            => 'sortable',
                                'label'           => self::t('ترتیب و نمایش آیکون‌ها و دکمه‌های هدر در نمای موبایل'),
                                'desc'            => self::t('به‌صورت کاملاً مستقل از دسکتاپ مشخص کنید کدام آیکون‌ها در نوار بالای هدر گوشی و تبلت نمایش داده شوند (مثلاً حذف آیکون حساب کاربری از هدر موبایل).'),
                                'default'         => 'search,account,cart,cta,phone',
                                'toggles'         => [
                                    'search'  => 'header_mobile_show_search',
                                    'account' => 'header_mobile_show_account',
                                    'cart'    => 'header_mobile_show_cart',
                                    'cta'     => 'header_mobile_show_cta',
                                    'phone'   => 'header_mobile_show_phone',
                                ],
                                'toggle_defaults' => [
                                    'cta'   => 0,
                                    'phone' => 0,
                                ],
                                'choices'         => [
                                    'search'  => self::t('🔍 آیکون جستجو در هدر موبایل'),
                                    'account' => self::t('👤 آیکون ورود و حساب کاربری در هدر موبایل'),
                                    'cart'    => self::t('🛒 آیکون سبد خرید در هدر موبایل'),
                                    'cta'     => self::t('📞 دکمه استعلام و مشاوره در هدر موبایل'),
                                    'phone'   => self::t('☎ آیکون تماس سریع تلفنی در هدر موبایل'),
                                ],
                            ],
                            'header_account_style'     => [
                                'type'    => 'select',
                                'label'   => self::t('استایل دکمه ورود / حساب کاربری'),
                                'default' => 'icon_text',
                                'width'   => 'half',
                                'choices' => [
                                    'icon_text' => self::t('آیکون + متن «ورود / ثبت‌نام»'),
                                    'icon_only' => self::t('فقط آیکون کاربر'),
                                    'capsule'   => self::t('دکمه کپسولی برجسته'),
                                ],
                            ],
                            'header_account_action'    => [
                                'type'    => 'select',
                                'label'   => self::t('رفتار کلیک روی حساب کاربری'),
                                'default' => 'direct_link',
                                'width'   => 'half',
                                'choices' => [
                                    'direct_link' => self::t('هدایت به برگه حساب کاربری (/my-account/)'),
                                    'modal_login' => self::t('باز شدن مودال ورود سریع'),
                                ],
                            ],
                            'header_cart_hide_empty'   => [
                                'type'    => 'toggle',
                                'label'   => self::t('مخفی‌سازی خودکار سبد خرید در صورت خالی بودن'),
                                'default' => 0,
                            ],
                            'header_cta_text'          => ['type' => 'text', 'label' => self::t('متن دکمه مشاوره مهندسی (CTA)'), 'default' => self::t('مشاوره و استعلام پروژه'), 'width' => 'half'],
                            'header_cta_url'           => ['type' => 'text', 'label' => self::t('لینک دکمه مشاوره مهندسی'), 'default' => '/contact/', 'width' => 'half'],
                            'header_cta_style'         => [
                                'type'    => 'select',
                                'label'   => self::t('استایل دکمه مشاوره مهندسی'),
                                'default' => 'emerald_pill',
                                'width'   => 'half',
                                'choices' => [
                                    'emerald_pill'     => self::t('سبز مینیمال نرم (هماهنگ با هدر)'),
                                    'emerald_gradient' => self::t('گرادیانت سبز زمردی برجسته'),
                                    'dark'             => self::t('تیره متالیک مدرن'),
                                    'outline'          => self::t('خط‌دور زمردی با پس‌زمینه شفاف'),
                                    'custom'           => self::t('رنگ سفارشی دلخواه (تنظیم پالت رنگ زیر)'),
                                ],
                            ],
                            'header_cta_bg_color'      => [
                                'type'    => 'color',
                                'label'   => self::t('پالت: رنگ پس‌زمینه دکمه CTA'),
                                'default' => '#007337',
                                'width'   => 'third',
                            ],
                            'header_cta_text_color'    => [
                                'type'    => 'color',
                                'label'   => self::t('پالت: رنگ متن دکمه CTA'),
                                'default' => '#ffffff',
                                'width'   => 'third',
                            ],
                            'header_cta_icon_color'    => [
                                'type'    => 'color',
                                'label'   => self::t('پالت: رنگ آیکن تلفن دکمه CTA'),
                                'default' => '#ffffff',
                                'width'   => 'third',
                            ],
                            'header_show_phone_button' => ['type' => 'toggle', 'label' => self::t('نمایش دکمه تماس سریع تلفنی در هدر'), 'default' => 1],
                            'header_phone_source'      => [
                                'type'       => 'select',
                                'label'      => self::t('شماره تماس سریع متصل به دکمه'),
                                'default'    => 'sales',
                                'width'      => 'half',
                                'depends_on' => 'header_show_phone_button',
                                'choices'    => [
                                    'sales'   => self::t('شماره همراه مدیر فروش'),
                                    'factory' => self::t('تلفن ثابت کارخانه (۱۰ خط)'),
                                ],
                            ],
                            'phone_sales'              => ['type' => 'text', 'label' => self::t('شماره همراه مدیر فروش'), 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half', 'depends_on' => 'header_show_phone_button'],
                            'phone_factory'            => ['type' => 'text', 'label' => self::t('تلفن ثابت کارخانه (۱۰ خط)'), 'default' => '۰۳۱ - ۹۱۰۹۱۰۱۱', 'width' => 'half', 'depends_on' => 'header_show_phone_button'],
                            // #33 language switcher (model 2 «flag pill»); needs the language map flag in SEO settings.
                            'lang_switcher_enable'     => ['type' => 'toggle', 'label' => self::t('سوییچر زبان (فارسی / English / العربية) در هدر'), 'desc' => self::t('لینک‌ها از «عرفان صنعت › نقشه زبان‌ها» خوانده می‌شوند و فقط وقتی «نقشه زبان‌ها» در تنظیمات سئو روشن باشد نمایش داده می‌شود. صفحه بدون ترجمه به صفحه اصلی آن زبان می‌رود.'), 'default' => 0],
                            'lang_switcher_position'   => [
                                'type'       => 'select',
                                'label'      => self::t('جای سوییچر زبان در هدر دسکتاپ'),
                                'default'    => 'actions_end',
                                'width'      => 'half',
                                'depends_on' => 'lang_switcher_enable',
                                'choices'    => [
                                    'actions_end'   => self::t('بعد از دکمه‌های هدر'),
                                    'actions_start' => self::t('قبل از دکمه‌های هدر'),
                                ],
                            ],
                            'lang_switcher_mobile'     => ['type' => 'toggle', 'label' => self::t('نمایش سوییچر زبان در موبایل (کنار دکمه منو)'), 'default' => 1, 'width' => 'half', 'depends_on' => 'lang_switcher_enable'],
                            'lang_switcher_flag_fa'    => [
                                'type'       => 'select',
                                'label'      => self::t('پرچم فارسی'),
                                'default'    => 'ir',
                                'width'      => 'half',
                                'depends_on' => 'lang_switcher_enable',
                                'choices'    => ['ir' => self::t('ایران'), 'none' => self::t('بدون پرچم (کد FA)')],
                            ],
                            'lang_switcher_flag_en'    => [
                                'type'       => 'select',
                                'label'      => self::t('پرچم English'),
                                'default'    => 'gb',
                                'width'      => 'half',
                                'depends_on' => 'lang_switcher_enable',
                                'choices'    => ['gb' => self::t('بریتانیا'), 'us' => self::t('آمریکا'), 'globe' => self::t('کره زمین (خنثی)'), 'none' => self::t('بدون پرچم (کد EN)')],
                            ],
                            'lang_switcher_flag_ar'    => [
                                'type'       => 'select',
                                'label'      => self::t('پرچم العربية'),
                                'default'    => 'sa',
                                'width'      => 'half',
                                'depends_on' => 'lang_switcher_enable',
                                'choices'    => ['sa' => self::t('عربستان'), 'ae' => self::t('امارات'), 'globe' => self::t('کره زمین (خنثی)'), 'none' => self::t('بدون پرچم (کد AR)')],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'search',
                        'title' => self::t('موتور جستجوی پیشرفته هدر (Live Search)'),
                        'icon'  => 'dashicons-search',
                        'desc'  => self::t('مدیریت نحوه نمایش، عبارت‌های پیشنهادی پرطرفدار و دامنه جستجوی زنده هدر.'),
                        'fields' => [
                            'header_search_mode'         => [
                                'type'    => 'select',
                                'label'   => self::t('نحوه نمایش فیلد جستجو در هدر'),
                                'desc'    => self::t('در حالت «کادر باز درون هدر»، فیلد جستجو مستقیماً در نوار هدر قرار می‌گیرد و بدون مودال شیشه‌ای و AJAX، به صفحه استاندارد نتایج جستجو ارسال می‌شود.'),
                                'default' => 'inline',
                                'width'   => 'half',
                                'choices' => [
                                    'inline' => self::t('کادر باز درون هدر (Inline Expandable Input)'),
                                    'modal'  => self::t('دکمه آیکونی با باز شدن مودال تمام‌صفحه شیشه‌ای'),
                                ],
                            ],
                            'search_placeholder'         => ['type' => 'text', 'label' => self::t('متن راهنمای فیلد جستجو (Placeholder)'), 'default' => self::t('جستجوی محصول، پروژه شهری، کاتالوگ...'), 'width' => 'half'],
                            'header_search_scope'        => [
                                'type'    => 'select',
                                'label'   => self::t('دامنه پیش‌فرض جستجوی هدر'),
                                'default' => 'all',
                                'width'   => 'half',
                                'choices' => [
                                    'all'      => self::t('کل وب‌سایت (محصولات + پروژه‌ها + مقالات)'),
                                    'products' => self::t('فقط محصولات ووکامرس'),
                                    'projects' => self::t('فقط پروژه‌های شهری'),
                                ],
                            ],
                            'search_popular_tags_enable' => [
                                'type'              => 'toggle',
                                'label'             => self::t('نمایش بخش جستجوهای پرطرفدار'),
                                'desc'              => self::t('فعال یا غیرفعال‌سازی نمایش عبارت‌های پیشنهادی پیش از شروع تایپ کاربر در مودال جستجوی زنده'),
                                'default'           => 1,
                                'depends_on_values' => ['header_search_mode' => 'modal'],
                            ],
                            'search_popular_title'       => [
                                'type'              => 'text',
                                'label'             => self::t('عنوان بخش جستجوهای پرطرفدار'),
                                'default'           => self::t('جستجوهای پرطرفدار:'),
                                'width'             => 'half',
                                'depends_on'        => 'search_popular_tags_enable',
                                'depends_on_values' => ['header_search_mode' => 'modal'],
                            ],
                            'search_popular_tags'        => [
                                'type'              => 'textarea',
                                'label'             => self::t('کلمات کلیدی جستجوهای پرطرفدار'),
                                'desc'              => self::t('کلمات را در هر سطر جداگانه یا با کاما (، یا ,) وارد کنید. با کلیک کاربر روی هر کلمه، جستجوی آن به صورت زنده انجام می‌شود.'),
                                'default'           => self::t("درخت نوری آرتام\nچراغ خیابانی\nوالواشر\nپوینت لایت\nریسه نوری"),
                                'depends_on'        => 'search_popular_tags_enable',
                                'depends_on_values' => ['header_search_mode' => 'modal'],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mega',
                        'title' => self::t('ناوبری، منوی اصلی و مگامنو (Navigation & Mega)'),
                        'icon'  => 'dashicons-category',
                        'desc'  => self::t('کنترل منبع ناوبری و فعال/غیرفعال‌سازی مگامنوی محصولات و پروژه‌ها؛ متن و رنگ نشان متحرک (Badge) هر آیتم منو به‌صورت مستقیم در بخش «نمایش ← فهرست‌ها» تنظیم می‌شود.'),
                        'fields' => [
                            'header_nav_source'    => [
                                'type'    => 'select',
                                'label'   => self::t('منبع نوار ناوبری اصلی'),
                                'default' => 'mega_catalog',
                                'choices' => [
                                    'mega_catalog' => self::t('مگامنوی هوشمند کاتالوگ و پروژه‌ها (پیش‌فرض تم)'),
                                    'wp_menu'      => self::t('فهرست سفارشی وردپرس (فهرست اولیه Primary)'),
                                ],
                            ],
                            'mega_products_enable' => [
                                'type'    => 'toggle',
                                'label'   => self::t('فعال‌سازی مگامنوی اختصاصی محصولات (۱۵ گروه تولیدات)'),
                                'default' => 1,
                            ],
                            'mega_projects_enable' => [
                                'type'    => 'toggle',
                                'label'   => self::t('فعال‌سازی مگامنوی اختصاصی پروژه‌های شهری و سازه‌ها'),
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mobile',
                        'title' => self::t('منوی کشویی موبایل (Mobile Drawer)'),
                        'icon'  => 'dashicons-smartphone',
                        'desc'  => self::t('سفارشی‌سازی کامل هدر، دکمه‌ها، لینک‌های سفارشی و المان‌های منوی سایدباری موبایل.'),
                        'fields' => [
                            'mobile_drawer_header_type'     => [
                                'type'    => 'select',
                                'label'   => self::t('طراحی هدر بالای منوی کشویی موبایل'),
                                'default' => 'logo_title',
                                'width'   => 'half',
                                'choices' => [
                                    'logo_title' => self::t('لوگوی تصویری و نام رسمی شرکت'),
                                    'compact'    => self::t('فقط دکمه بستن و عنوان کوتاه'),
                                ],
                            ],
                            'mobile_drawer_side'            => [
                                'type'    => 'select',
                                'label'   => self::t('جهت باز شدن کشوی موبایل'),
                                'default' => 'right',
                                'width'   => 'half',
                                'choices' => [
                                    'right' => self::t('باز شدن از سمت راست (استاندارد RTL)'),
                                    'left'  => self::t('باز شدن از سمت چپ (LTR)'),
                                ],
                            ],
                            'mobile_drawer_compact_title'   => [
                                'type'              => 'text',
                                'label'             => self::t('عنوان نوار بالایی در حالت فشرده'),
                                'default'           => self::t('منوی ناوبری و دسترسی'),
                                'depends_on_values' => ['mobile_drawer_header_type' => 'compact'],
                            ],
                            'mobile_menu_show_search'       => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش کادر جستجو در بالای کشوی موبایل'),
                                'default' => 1,
                            ],
                            'mobile_menu_search_placeholder' => [
                                'type'       => 'text',
                                'label'      => self::t('متن راهنمای کادر جستجو در کشوی موبایل'),
                                'default'    => self::t('جستجو در محصولات و پروژه‌ها...'),
                                'depends_on' => 'mobile_menu_show_search',
                            ],
                            'mobile_menu_show_cart_btn'     => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه سبد خرید در پایین منوی موبایل'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'mobile_menu_cart_btn_text'     => [
                                'type'       => 'text',
                                'label'      => self::t('متن دکمه سبد خرید در منوی موبایل'),
                                'default'    => self::t('سبد خرید'),
                                'width'      => 'half',
                                'depends_on' => 'mobile_menu_show_cart_btn',
                            ],
                            'mobile_menu_show_account_btn'  => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه حساب کاربری / پنل در پایین منوی موبایل'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'mobile_menu_account_btn_text'  => [
                                'type'       => 'text',
                                'label'      => self::t('متن دکمه پنل کاربری در منوی موبایل'),
                                'default'    => self::t('پنل کاربری'),
                                'width'      => 'half',
                                'depends_on' => 'mobile_menu_show_account_btn',
                            ],
                            'mobile_menu_show_call_btns'    => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه اصلی تماس / اقدام در انتهای منوی موبایل'),
                                'default' => 1,
                            ],
                            'mobile_menu_call_source'       => [
                                'type'       => 'select',
                                'label'      => self::t('منبع شماره یا لینک دکمه اصلی پایین منوی موبایل'),
                                'default'    => 'factory',
                                'width'      => 'half',
                                'depends_on' => 'mobile_menu_show_call_btns',
                                'choices'    => [
                                    'factory'     => self::t('تلفن ثابت کارخانه'),
                                    'sales'       => self::t('شماره همراه مدیر فروش'),
                                    'custom_link' => self::t('لینک اختصاصی دلخواه'),
                                ],
                            ],
                            'mobile_menu_call_label'        => [
                                'type'       => 'text',
                                'label'      => self::t('متن دکمه تماس / اقدام در پایین منوی موبایل'),
                                'default'    => self::t('تماس با کارخانه:'),
                                'width'      => 'half',
                                'depends_on' => 'mobile_menu_show_call_btns',
                            ],
                            'mobile_menu_call_custom_url'   => [
                                'type'              => 'page_url',
                                'label'             => self::t('لینک اختصاصی دکمه پایین منوی موبایل'),
                                'default'           => '/contact/',
                                'depends_on'        => 'mobile_menu_show_call_btns',
                                'depends_on_values' => ['mobile_menu_call_source' => 'custom_link'],
                            ],
                            'mobile_menu_custom_buttons'    => [
                                'type'         => 'repeater',
                                'label'        => self::t('دکمه‌ها و لینک‌های سفارشی منوی کشویی موبایل'),
                                'desc'         => self::t('دکمه‌های دلخواه اضافی (مانند کاتالوگ، استعلام پروژه یا پیگیری سفارش) را به فوتر سایدبار موبایل اضافه و ویرایش کنید.'),
                                'button_label' => self::t('افزودن دکمه جدید به منوی موبایل'),
                                'default'      => [],
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => self::t('نمایش'), 'default' => 1, 'width' => 'half'],
                                    'new_tab' => ['type' => 'toggle', 'label' => self::t('باز شدن در تب جدید'), 'default' => 0, 'width' => 'half'],
                                    'title'   => ['type' => 'text', 'label' => self::t('عنوان دکمه / لینک'), 'default' => '', 'width' => 'half'],
                                    'url'     => ['type' => 'page_url', 'label' => self::t('لینک مقصد (اسلاگ برگه یا URL)'), 'default' => '', 'width' => 'half'],
                                    'style'   => [
                                        'type'    => 'select',
                                        'label'   => self::t('استایل ظاهری دکمه'),
                                        'default' => 'outline',
                                        'choices' => [
                                            'outline'       => self::t('سفید با حاشیه ظریف'),
                                            'emerald_soft'  => self::t('سبز ملایم (Soft Emerald)'),
                                            'emerald_solid' => self::t('سبز زمردی برجسته'),
                                        ],
                                    ],
                                ],
                            ],
                            'mobile_menu_show_socials'      => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش آیکون‌های شبکه‌های اجتماعی در پایین منوی موبایل'),
                                'default' => 1,
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 4.5. منوها و مگامنو */
            'menus_mega' => [
                'label' => self::t('منوها و مگامنو'),
                'icon'  => 'dashicons-list-view',
                'panels' => [
                    [
                        'id'    => 'menu_locations',
                        'title' => self::t('منبع و جایگاه فهرست‌ها'),
                        'icon'  => 'dashicons-menu-alt',
                        'desc'  => self::t('مدیریت اتصال فهرست‌های وردپرس به دسکتاپ و موبایل، نحوه باز شدن مگامنو و رفتار کلیک روی سرمنوها.'),
                        'fields' => [
                            'menu_mobile_source' => [
                                'type'    => 'select',
                                'label'   => self::t('منبع منوی کشویی موبایل'),
                                'desc'    => self::t('در حالت همگام‌سازی، هر تغییری که در فهرست دسکتاپ بدهید بلافاصله در موبایل هم با همان مگامنوها اعمال می‌شود.'),
                                'default' => 'sync_desktop',
                                'width'   => 'half',
                                'choices' => [
                                    'sync_desktop'    => self::t('همگام‌سازی خودکار با منوی اصلی دسکتاپ (پیشنهادی)'),
                                    'separate_mobile' => self::t('استفاده از جایگاه مجزای فهرست موبایل (mobile-menu)'),
                                ],
                            ],
                            'menu_desktop_trigger' => [
                                'type'    => 'select',
                                'label'   => self::t('نحوه باز شدن پنل مگامنو در دسکتاپ'),
                                'default' => 'hover_click',
                                'width'   => 'half',
                                'choices' => [
                                    'hover_click' => self::t('هاور موس + کلیک (پیش‌فرض)'),
                                    'click_only'  => self::t('فقط با کلیک کاربر'),
                                ],
                            ],
                            'menu_parent_click_behavior' => [
                                'type'    => 'select',
                                'label'   => self::t('رفتار کلیک روی آیتم والد دارای مگامنو'),
                                'default' => 'toggle',
                                'width'   => 'half',
                                'choices' => [
                                    'toggle'   => self::t('باز و بسته کردن پنل مگامنو'),
                                    'navigate' => self::t('هدایت به لینک صفحه والد (مگامنو با هاور باز شود)'),
                                ],
                            ],
                            'menu_auto_fallback' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش منوی پیش‌فرض قالب در صورت خالی بودن فهرست وردپرس'),
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'mega_appearance',
                        'title' => self::t('ظاهر و رفتار مگامنو'),
                        'icon'  => 'dashicons-layout',
                        'desc'  => self::t('تنظیمات ابعاد پیش‌فرض پنل‌های مگامنو، انیمیشن باز شدن، پس‌زمینه محو و نمایش آیکون‌ها و توضیحات.'),
                        'fields' => [
                            'mega_default_width' => [
                                'type'    => 'select',
                                'label'   => self::t('عرض پیش‌فرض پنل مگامنو'),
                                'default' => '780',
                                'width'   => 'half',
                                'choices' => [
                                    '740' => self::t('متوسط (۷۴۰ پیکسل)'),
                                    '780' => self::t('استاندارد (۷۸۰ پیکسل)'),
                                    '860' => self::t('عریض (۸۶۰ پیکسل)'),
                                    '960' => self::t('بسیار عریض (۹۶۰ پیکسل)'),
                                ],
                            ],
                            'mega_default_cols' => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد ستون پیش‌فرض لینک‌های مگامنو'),
                                'default' => '2',
                                'width'   => 'half',
                                'choices' => [
                                    '2' => self::t('۲ ستونه (استاندارد)'),
                                    '3' => self::t('۳ ستونه (متراکم)'),
                                ],
                            ],
                            'mega_animation' => [
                                'type'    => 'select',
                                'label'   => self::t('افکت باز شدن پنل مگامنو'),
                                'default' => 'slide_fade',
                                'width'   => 'half',
                                'choices' => [
                                    'slide_fade' => self::t('اسلاید نرم + محو شدن (پیش‌فرض)'),
                                    'scale_fade' => self::t('بزرگنمایی لطیف (Scale)'),
                                    'instant'    => self::t('بدون انیمیشن (فوری)'),
                                ],
                            ],
                            'mega_backdrop_enable' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش پس‌زمینه تیره نیمه‌شفاف پشت مگامنو هنگام باز شدن'),
                                'default' => 0,
                            ],
                            'mega_show_icons' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش آیکون‌های Lucide در تب‌ها و کارت‌های مگامنو'),
                                'default' => 1,
                            ],
                            'mega_show_descriptions' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش زیرعنوان و توضیحات کوتاه کارت‌های مگامنو'),
                                'default' => 1,
                            ],
                            'mega_show_tab_counts' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش تعداد زیرآیتم‌ها در کنار عنوان هر تب'),
                                'default' => 0,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'menu_mobile_topbar',
                        'title' => self::t('منوی موبایل و نوار بالایی'),
                        'icon'  => 'dashicons-smartphone',
                        'desc'  => self::t('رفتار آکاردئون‌ها و تب‌های مگامنو در کشوی موبایل و کنترل لینک‌های سریع نوار اعلان بالایی.'),
                        'fields' => [
                            'menu_mobile_accordion_mode' => [
                                'type'    => 'select',
                                'label'   => self::t('حالت باز شدن آکاردئون‌های منوی موبایل'),
                                'default' => 'single',
                                'width'   => 'half',
                                'choices' => [
                                    'single'   => self::t('تک‌بازشونده (بستن خودکار آکاردئون‌های دیگر)'),
                                    'multiple' => self::t('چندبازشونده همزمان'),
                                ],
                            ],
                            'menu_mobile_show_tabs' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش تب‌های داخلی مگامنو در منوی موبایل (مشابه محصولات و پروژه‌ها)'),
                                'default' => 1,
                            ],
                            'menu_mobile_show_parent_cta' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه «مشاهده همه» در پایین هر آکاردئون موبایل'),
                                'default' => 1,
                            ],
                            'menu_topbar_enable' => [
                                'type'    => 'toggle',
                                'label'   => self::t('استفاده از فهرست وردپرس (جایگاه Top Bar) برای لینک‌های سریع نوار بالایی'),
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'id'    => 'menu_seeder_tools',
                        'title' => self::t('ساخت و همگام‌سازی خودکار'),
                        'icon'  => 'dashicons-update',
                        'desc'  => self::t('ساخت یک‌کلیکی فهرست مگامنوی پیش‌فرض در بخش فهرست‌های وردپرس و بررسی وضعیت جایگاه‌ها.'),
                        'fields' => [],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 5. مدیریت و چیدمان سکشن‌ها */
            'sections_order' => [
                'label' => self::t('چیدمان سکشن‌ها'),
                'icon'  => 'dashicons-sort',
                'panels' => [
                    [
                        'title' => self::t('ترتیب نمایش و فعال/غیرفعال‌سازی ۱۵ سکشن صفحه اصلی'),
                        'desc'  => self::t('با درگ‌ان‌دراپ ردیف‌ها ترتیب سکشن‌های صفحه اصلی را تغییر دهید یا با سوئیچ هر کدام را خاموش کنید.'),
                        'fields' => [
                            'home_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان و اولویت سکشن‌های صفحه اصلی'),
                                'default' => 'hero,projects-filter,projects-grid,about-intro,features,timeline,products-featured,products-catalog,services,standards,warranty-support,clients,blog-preview,contact-cta,branches-info',
                                'choices' => [
                                    'hero'              => self::t('۱. اسلایدر و بنر هیرو اصلی معرفی برند'),
                                    'projects-filter'   => self::t('۲. تب‌های فیلتر پروژه‌های نوری'),
                                    'projects-grid'     => self::t('۳. گرید پروژه‌های شاخص اجراشده در کلان‌شهرها'),
                                    'about-intro'       => self::t('۴. معرفی ۲۵ سال سابقه و کارخانه عرفان صنعت'),
                                    'features'          => self::t('۵. ویژگی‌های متمایز و استانداردهای بومی‌سازی'),
                                    'timeline'          => self::t('۶. تایم‌لاین دستاوردها و تاریخچه صنعتی'),
                                    'products-featured' => self::t('۷. ویترین منتخب محصولات پرچمدار'),
                                    'products-catalog'  => self::t('۸. کاتالوگ جامع محصولات و دسته‌بندی‌ها'),
                                    'services'          => self::t('۹. خدمات تخصصی نورپردازی معابر و میادین'),
                                    'standards'         => self::t('۱۰. استانداردهای کیفیت و آب‌بندی IP68'),
                                    'warranty-support'  => self::t('۱۱. پشتیبانی فنی و گارانتی تعویض ۲۴ ماهه'),
                                    'clients'           => self::t('۱۲. مشتریان، شهرداری‌ها و سازمان‌های همکار'),
                                    'blog-preview'      => self::t('۱۳. مقالات تخصصی و اخبار نورپردازی'),
                                    'contact-cta'       => self::t('۱۴. بنر فراخوان اقدام و فرم استعلام سریع'),
                                    'branches-info'     => self::t('۱۵. نشانی کارخانه، دفتر مرکزی و اطلاعات تماس'),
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
                    [
                        'id'    => 'home-sections-spacing',
                        'title' => self::t('فاصله از بالا و پایین ۱۵ سکشن صفحه اصلی'),
                        'desc'  => self::t('فاصله عمودی هر سکشن را بر حسب پیکسل تنظیم کنید بدون اینکه پس‌زمینه سایت برش بخورد. مقدار ۰ = پیش‌فرض قالب، عدد مثبت = افزایش فاصله (پدینگ شفاف)، عدد منفی = نزدیک‌تر کردن بخش‌ها به هم.'),
                        'fields' => [
                            'home_spacing_hero_top'                 => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱. هیرو (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_hero_bottom'              => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱. هیرو (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_projects_filter_top'      => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۲. فیلتر پروژه‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_projects_filter_bottom'   => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۲. فیلتر پروژه‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_projects_grid_top'        => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۳. گالری پروژه‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_projects_grid_bottom'     => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۳. گالری پروژه‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_about_intro_top'          => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۴. معرفی شرکت و کارخانه (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_about_intro_bottom'       => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۴. معرفی شرکت و کارخانه (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_features_top'             => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۵. ویژگی‌ها و استانداردها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_features_bottom'          => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۵. ویژگی‌ها و استانداردها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_timeline_top'             => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۶. تایم‌لاین تاریخچه (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_timeline_bottom'          => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۶. تایم‌لاین تاریخچه (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_products_featured_top'    => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۷. ویترین محصولات (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_products_featured_bottom' => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۷. ویترین محصولات (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_products_catalog_top'     => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۸. کاتالوگ محصولات (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_products_catalog_bottom'  => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۸. کاتالوگ محصولات (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_services_top'             => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۹. خدمات تخصصی (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_services_bottom'          => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۹. خدمات تخصصی (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_standards_top'            => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۰. استانداردها و IP68 (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_standards_bottom'         => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۰. استانداردها و IP68 (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_warranty_support_top'     => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۱. گارانتی و پشتیبانی (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_warranty_support_bottom'  => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۱. گارانتی و پشتیبانی (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_clients_top'              => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۲. مشتریان و سازمان‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_clients_bottom'           => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۲. مشتریان و سازمان‌ها (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_blog_preview_top'         => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۳. مقالات وبلاگ (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_blog_preview_bottom'      => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۳. مقالات وبلاگ (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_contact_cta_top'          => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۴. بنر تماس و استعلام (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_contact_cta_bottom'       => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۴. بنر تماس و استعلام (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_branches_info_top'        => ['type' => 'number', 'label' => self::t('فاصله از بالا — ۱۵. نشانی و اطلاعات تماس (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                            'home_spacing_branches_info_bottom'     => ['type' => 'number', 'label' => self::t('فاصله از پایین — ۱۵. نشانی و اطلاعات تماس (px)'), 'default' => 0, 'min' => -120, 'max' => 240, 'width' => 'half'],
                        ],
                    ],
                    [
                        'id'    => 'home-sections-dot-pattern',
                        'title' => self::t('بافت نقطه‌ای پس‌زمینه هر سکشن (Dot Pattern)'),
                        'desc'  => self::t('بافت نقطه‌نقطه‌ای پس‌زمینه (light-dot-grid) را به‌صورت جداگانه برای هر یک از ۱۵ سکشن صفحه اصلی فعال یا غیرفعال کنید. در صورت خاموش بودن گزینه سراسری «بافت شبکه‌ای پس‌زمینه» در تب تنظیمات عمومی، بافت نقطه‌ای در تمام سکشن‌ها غیرفعال می‌شود.'),
                        'fields' => [
                            'home_dot_pattern_hero'              => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱. هیرو (Hero)'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_projects_filter'   => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۲. فیلتر پروژه‌ها'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_projects_grid'     => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۳. گالری پروژه‌ها'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_about_intro'       => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۴. معرفی شرکت و کارخانه'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_features'          => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۵. ویژگی‌ها و استانداردها'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_timeline'          => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۶. تایم‌لاین تاریخچه'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_products_featured' => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۷. ویترین محصولات'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_products_catalog'  => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۸. کاتالوگ محصولات'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_services'          => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۹. خدمات تخصصی'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_standards'         => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۰. استانداردها و IP68'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_warranty_support'  => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۱. گارانتی و پشتیبانی'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_clients'           => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۲. مشتریان و سازمان‌ها'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_blog_preview'      => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۳. مقالات وبلاگ'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_contact_cta'       => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۴. بنر تماس و استعلام'), 'default' => 1, 'width' => 'half'],
                            'home_dot_pattern_branches_info'     => ['type' => 'toggle', 'label' => self::t('بافت نقطه‌ای — ۱۵. نشانی و اطلاعات تماس'), 'default' => 1, 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 6. محتوای تک‌تک ۱۵ سکشن صفحه اصلی */
            'home_content' => [
                'label' => self::t('محتوای سکشن‌های خانه'),
                'icon'  => 'dashicons-format-aside',
                'panels' => [
                    [
                        'title' => self::t('۱. محتوای سکشن هیرو (Hero)'),
                        'fields' => [
                            'hero_style'      => [
                                'type'    => 'select',
                                'label'   => self::t('سبک ظاهری هیرو و نوتچ S-Curve'),
                                'desc'    => self::t('انتخاب میان طرح فعلی (نوتچ شیشه‌ای روشن و دکمه چرخان) یا طرح شیشه مایع (Liquid Glass) با دنباله‌دار نور و دکمه موجی.'),
                                'default' => 'classic',
                                'width'   => 'half',
                                'choices' => [
                                    'classic'      => self::t('طرح فعلی: نوتچ شیشه‌ای روشن و دکمه چرخان (کلاسیک)'),
                                    'liquid_glass' => self::t('طرح شیشه مایع + دنباله‌دار نور و دکمه موجی (طرح ۱)'),
                                ],
                            ],
                            'hero_ese_style'  => [
                                'type'    => 'select',
                                'label'   => self::t('استایل لوگو / تایپوگرافی وسط هیرو'),
                                'desc'    => self::t('نمای مرکزی بالای دکمه پخش ویدیو در هیرو؛ می‌توانید بین لوگوی پیکسلی LED شرکت، کلمه پیکسلی ESE، تایپوگرافی ساده و سفید ESE یا حذف کامل آن انتخاب کنید.'),
                                'default' => 'led_matrix',
                                'width'   => 'half',
                                'choices' => [
                                    'led_matrix' => self::t('لوگوی پیکسلی LED شرکت (ماتریس پیکسلی — ۵ افکت منتخب)'),
                                    'led_ese'    => self::t('کلمه ESE با ماتریس نقطه‌ای LED (۹ افکت قبلی)'),
                                    'classic'    => self::t('تایپوگرافی سفید ساده ESE (کلاسیک)'),
                                    'none'       => self::t('عدم نمایش (مخفی کردن لوگو و ESE وسط هیرو)'),
                                ],
                            ],
                            'hero_kicker'     => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر (نوتچ گوشه هیرو)'), 'default' => self::t('شرکت دانش‌بنیان'), 'width' => 'half'],
                            'hero_title_l1'   => ['type' => 'text', 'label' => self::t('تیتر اول نوتچ (نام برند)'), 'default' => self::t('عرفان صنعت اصفهان'), 'width' => 'half'],
                            'hero_title_l2'   => ['type' => 'text', 'label' => self::t('تیتر دوم نوتچ (زمینه فعالیت)'), 'default' => self::t('تولیدکننده تجهیزات نورپردازی شهری')],

                            'hero_quick_tags' => [
                                'type'         => 'repeater',
                                'label'        => self::t('برچسب‌های سریع و لینک‌های بالای هیرو (سمت چپ)'),
                                'desc'         => self::t('برچسب‌های میانبر دسته‌بندی‌ها و پروژه‌ها در گوشه بالا سمت چپ فریم هیرو.'),
                                'button_label' => self::t('افزودن برچسب جدید'),
                                'fields'       => [
                                    'label' => ['type' => 'text', 'label' => self::t('عنوان برچسب'), 'default' => self::t('نورپردازی شهری'), 'width' => 'half'],
                                    'url'   => ['type' => 'text', 'label' => self::t('آدرس لینک برچسب'), 'default' => '/projects/', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['label' => self::t('نورپردازی شهری'), 'url' => '/projects/'],
                                    ['label' => self::t('تونل نوری'), 'url' => '/project_type/light-tunnel/'],
                                    ['label' => self::t('درخت نوری'), 'url' => '/product_cat/light-tree/'],
                                    ['label' => self::t('المان میادین'), 'url' => '/product_cat/urban-lighting-elements/'],
                                    ['label' => self::t('ریسه ضدآب IP68'), 'url' => '/product_cat/needle-thread/'],
                                    ['label' => self::t('پوینت لایت پیکسل'), 'url' => '/product_cat/point-light/'],
                                    ['label' => self::t('والواشر خطی'), 'url' => '/product_cat/wall-washer/'],
                                    ['label' => self::t('فول‌کالر هوشمند'), 'url' => '/product_cat/hazelnut-thread/'],
                                ],
                            ],

                            'hero_video_url'      => [
                                'type'    => 'video',
                                'label'   => self::t('ویدیو تیزر اصلی هیرو (MP4 / WebM)'),
                                'desc'    => self::t('ویدیوی اصلی پس‌زمینه هیرو را از کتابخانه رسانه انتخاب کنید یا آدرس مستقیم وارد نمایید.'),
                                'default' => '',
                                'width'   => 'half',
                            ],
                            'hero_video_poster'   => ['type' => 'image', 'label' => self::t('تصویر پوستر ویدیو (Poster)'), 'desc' => self::t('تصویر اولیه پیش از بارگذاری کامل ویدیو.'), 'default' => 'images/hero.jpg', 'width' => 'half'],
                            'hero_teaser_title'   => ['type' => 'text', 'label' => self::t('عنوان نوار تیزر کارخانه'), 'default' => self::t('تیزر رسمی خط تولید و پروژه‌های عرفان صنعت اصفهان')],
                            'hero_teaser_btn_text'=> ['type' => 'text', 'label' => self::t('متن لینک تیزر کارخانه'), 'default' => self::t('درباره کارخانه'), 'width' => 'half'],
                            'hero_teaser_btn_url' => ['type' => 'text', 'label' => self::t('آدرس لینک تیزر کارخانه'), 'default' => '/about/', 'width' => 'half'],

                            'hero_scenes' => [
                                'type'         => 'repeater',
                                'label'        => self::t('اسلایدها و تب‌های پروژه‌های استانی هیرو (سوئیچ صحنه)'),
                                'desc'         => self::t('دکمه‌های انتخاب پروژه‌ها و استان‌ها در پایین سمت چپ هیرو همراه با تصویر، ویدیو و اطلاعات هر پروژه.'),
                                'button_label' => self::t('افزودن اسلاید / استان جدید'),
                                'fields'       => [
                                    'tab_label' => ['type' => 'text', 'label' => self::t('عنوان تب دکمه (مثلاً البرز)'), 'default' => self::t('البرز'), 'width' => 'half'],
                                    'title'     => ['type' => 'text', 'label' => self::t('عنوان کامل پروژه'), 'default' => self::t('تونل نوری نیم‌آرک پارک جهان‌نما'), 'width' => 'half'],
                                    'cta_text'  => ['type' => 'text', 'label' => self::t('متن دکمه مشاهده'), 'default' => self::t('مشاهده پروژه'), 'width' => 'half'],
                                    'url'       => ['type' => 'text', 'label' => self::t('آدرس لینک پروژه'), 'default' => '/projects/half-arch-tunnel-alborz/', 'width' => 'half'],
                                    'image'     => ['type' => 'image', 'label' => self::t('تصویر پس‌زمینه / پوستر اسلاید'), 'default' => 'images/light-tunnel.jpg'],
                                    'video'     => ['type' => 'video', 'label' => self::t('ویدیوی اختصاصی این صحنه (اختیاری - MP4/WebM)'), 'desc' => self::t('در صورت تنظیم، هنگام انتخاب این تب به‌جای تصویر ثابت پخش می‌شود.'), 'default' => ''],
                                ],
                                'default'      => [
                                    [
                                        'tab_label' => self::t('البرز'),
                                        'title'     => self::t('تونل نوری نیم‌آرک پارک جهان‌نما'),
                                        'cta_text'  => self::t('مشاهده پروژه'),
                                        'url'       => '/projects/half-arch-tunnel-alborz/',
                                        'image'     => 'images/light-tunnel.jpg',
                                    ],
                                    [
                                        'tab_label' => self::t('اصفهان'),
                                        'title'     => self::t('آذین‌بندی نوری میدان و بلوار شهدا اصفهان'),
                                        'cta_text'  => self::t('مشاهده پروژه'),
                                        'url'       => '/projects/esfahan-shohada-square/',
                                        'image'     => 'images/sun-light.jpg',
                                    ],
                                    [
                                        'tab_label' => self::t('خراسان رضوی'),
                                        'title'     => self::t('درختان نوری هوشمند آرتام مشهد'),
                                        'cta_text'  => self::t('مشاهده پروژه'),
                                        'url'       => '/projects/artam-tree-midan/',
                                        'image'     => 'images/light-tree.jpg',
                                    ],
                                    [
                                        'tab_label' => self::t('خوزستان'),
                                        'title'     => self::t('المان حجمی و نیم‌هرم نوری اهواز'),
                                        'cta_text'  => self::t('مشاهده پروژه'),
                                        'url'       => '/projects/ahvaz-semi-pyramid-light/',
                                        'image'     => 'images/light-sphere.jpg',
                                    ],
                                ],
                            ],

                            'showcase_title' => ['type' => 'text', 'label' => self::t('عنوان تب پیوند دسته‌بندی‌ها در پایین هیرو'), 'default' => self::t('محصولات نورپردازی شهری')],

                            'hero_category_cards' => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های دسته‌بندی محصولات زیر هیرو (ویترین ۷‌گانه)'),
                                'desc'         => self::t('کارت‌های میانبر دسته‌بندی‌های شاخص محصولات در زیر اسلایدر هیرو.'),
                                'button_label' => self::t('افزودن کارت دسته‌بندی جدید'),
                                'fields'       => [
                                    'icon'     => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون نمادین کارت'),
                                        'default' => 'cpu',
                                        'width'   => 'half',
                                        'choices' => [
                                            'cpu'       => self::t('پوینت لایت و پردازنده (CPU)'),
                                            'sparkles'  => self::t('ستاره و جرقه / ریسه سوزنی (Sparkles)'),
                                            'trees'     => self::t('درختان نوری هوشمند (Trees)'),
                                            'lightbulb' => self::t('لامپ / ریسه بلوطی و فندقی (Lightbulb)'),
                                            'waves'     => self::t('موج / والواشر و لاینرلایت (Waves)'),
                                            'sun'       => self::t('خورشید / المان خورشیدنما (Sun)'),
                                            'flame'     => self::t('لوستر و مشعل نوری شهری (Flame)'),
                                            'landmark'  => self::t('بنا و المان معماری (Landmark)'),
                                            'zap'       => self::t('صاعقه و تجهیزات برقی (Zap)'),
                                            'shield'    => self::t('ضدآب و حفاظتی IP68 (Shield)'),
                                        ],
                                    ],
                                    'title'    => ['type' => 'text', 'label' => self::t('عنوان دسته‌بندی'), 'default' => self::t('پوینت لایت پیکسل'), 'width' => 'half'],
                                    'subtitle' => ['type' => 'text', 'label' => self::t('زیرعنوان / مشخصه فنی'), 'default' => self::t('۴ و ۶ سانتی پلی‌کربنات'), 'width' => 'half'],
                                    'badge'    => ['type' => 'text', 'label' => self::t('شمارنده / تنوع مدل‌ها'), 'default' => self::t('۱۲ مدل'), 'width' => 'half'],
                                    'url'      => ['type' => 'text', 'label' => self::t('آدرس لینک دسته‌بندی'), 'default' => '/product_cat/point-light/'],
                                ],
                                'default'      => [
                                    [
                                        'icon'     => 'cpu',
                                        'title'    => self::t('پوینت لایت پیکسل'),
                                        'subtitle' => self::t('۴ و ۶ سانتی پلی‌کربنات'),
                                        'badge'    => self::t('۱۲ مدل'),
                                        'url'      => '/product_cat/point-light/',
                                    ],
                                    [
                                        'icon'     => 'sparkles',
                                        'title'    => self::t('ریسه سوزنی IP68'),
                                        'subtitle' => self::t('تزریق مستقیم ضدآب'),
                                        'badge'    => self::t('۸ رنگ'),
                                        'url'      => '/product_cat/needle-thread/',
                                    ],
                                    [
                                        'icon'     => 'trees',
                                        'title'    => self::t('درخت نوری هوشمند'),
                                        'subtitle' => self::t('مدل‌های دلسا و آرتام'),
                                        'badge'    => self::t('۱۰ مدل'),
                                        'url'      => '/product_cat/light-tree/',
                                    ],
                                    [
                                        'icon'     => 'lightbulb',
                                        'title'    => self::t('ریسه بلوطی و فندقی'),
                                        'subtitle' => self::t('هفت‌رنگ و فول‌کالر'),
                                        'badge'    => self::t('۱۴ مدل'),
                                        'url'      => '/product_cat/strings-and-lighting-decorations/ریسه-بلوطی/',
                                    ],
                                    [
                                        'icon'     => 'waves',
                                        'title'    => self::t('والواشر و لینیرلایت'),
                                        'subtitle' => self::t('نورپردازی نمای ساختمان و پل'),
                                        'badge'    => self::t('۱۸ مدل'),
                                        'url'      => '/product_cat/wall-washer-inear-light/',
                                    ],
                                    [
                                        'icon'     => 'sun',
                                        'title'    => self::t('المان خورشیدنما'),
                                        'subtitle' => self::t('۳۲ و ۴۸ پره فول‌کالر'),
                                        'badge'    => self::t('۶ مدل'),
                                        'url'      => '/product_cat/urban-lighting-elements/volumetric-elements/',
                                    ],
                                    [
                                        'icon'     => 'flame',
                                        'title'    => self::t('لوستر و المان شهری'),
                                        'subtitle' => self::t('آذین‌بندی بلوار و میادین'),
                                        'badge'    => self::t('۱۵ مدل'),
                                        'url'      => '/product_cat/light-chandelier/',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'projects-filter',
                        'title' => self::t('۲. محتوای فیلتر و گالری پروژه‌ها (Projects Filter)'),
                        'fields' => [
                            'projects_filter_kicker' => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('کارنامه اجرایی در سراسر ایران')],
                            'projects_filter_title'  => ['type' => 'text', 'label' => self::t('تیتر گالری پروژه‌ها'), 'default' => self::t('پروژه‌های شاخص نورپردازی شهری و المان‌های نوری')],
                            'projects_filter_desc'   => ['type' => 'textarea', 'label' => self::t('توضیحات فیلتر پروژه‌ها'), 'default' => self::t('اجرای بیش از ۵۰۰ پروژه شاخص نورپردازی پل‌ها، میادین، بوستان‌ها و معابر در کلان‌شهرهای کشور.')],
                            'projects_filter_cards'  => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های ویترین پروژه‌های شاخص (چیدمان هوشمند)'),
                                'desc'         => self::t('چیدمان گالری متناسب با تعداد کارت‌ها (۱ تا ۳ تایی بنتو، ۴ تایی ۱+۳، ۵ تایی ۲+۳، ۶ تایی ۳ ستونه و...) به‌صورت خودکار تغییر می‌کند. امکان ویرایش عنوان، برچسب، توضیحات، شماره، تصویر و لینک مقصد هر کارت وجود دارد.'),
                                'button_label' => self::t('افزودن کارت پروژه جدید'),
                                'fields'       => [
                                    'num'   => ['type' => 'text', 'label' => self::t('شماره نمایشی کارت (اختیاری - مثلاً ۰۱)'), 'default' => '', 'width' => 'half'],
                                    'badge' => ['type' => 'text', 'label' => self::t('برچسب رنگی بالای عنوان'), 'default' => self::t('کمانی · نیم‌آرک · ۹۰ درجه · مربعی'), 'width' => 'half'],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان کارت پروژه'), 'default' => self::t('تونل نوری شهری'), 'width' => 'half'],
                                    'url'   => ['type' => 'text', 'label' => self::t('آدرس لینک مقصد کارت'), 'default' => '/projects/half-arch-tunnel-alborz/', 'dir' => 'ltr', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیحات کوتاه کارت'), 'default' => self::t('مسیرهای عبوری با جلوه‌ای چشم‌نواز؛ از ورودی بوستان‌ها تا جشنواره‌های شهری با سازه‌های فولادی و پلی‌کربنات ضدضربه')],
                                    'image' => ['type' => 'image', 'label' => self::t('تصویر پس‌زمینه کارت'), 'default' => 'images/light-tunnel.jpg'],
                                ],
                                'default'      => [
                                    [
                                        'num'   => '۰۱',
                                        'badge' => self::t('کمانی · نیم‌آرک · ۹۰ درجه · مربعی'),
                                        'title' => self::t('تونل نوری شهری'),
                                        'desc'  => self::t('مسیرهای عبوری با جلوه‌ای چشم‌نواز؛ از ورودی بوستان‌ها تا جشنواره‌های شهری با سازه‌های فولادی و پلی‌کربنات ضدضربه'),
                                        'url'   => '/projects/half-arch-tunnel-alborz/',
                                        'image' => 'images/light-tunnel.jpg',
                                    ],
                                    [
                                        'num'   => '۰۲',
                                        'badge' => self::t('المان حجمی سه‌بعدی · فول‌کالر'),
                                        'title' => self::t('گوی و المان حجمی نورانی'),
                                        'desc'  => self::t('کره‌ها و حجم‌های نوری درخشان در نقطه کانونی میادین و فضاهای باز شهری'),
                                        'url'   => '/projects/esfahan-shohada-square/',
                                        'image' => 'images/light-sphere.jpg',
                                    ],
                                    [
                                        'num'   => '۰۳',
                                        'badge' => self::t('سازه‌های نوری اختصاصی · استاندارد IP68'),
                                        'title' => self::t('درخت و المان نوری هوشمند'),
                                        'desc'  => self::t('طراحی و ساخت المان‌های نوری منحصربه‌فرد با هویت بصری ماندگار برای شهرداری‌ها'),
                                        'url'   => '/projects/artam-tree-midan/',
                                        'image' => 'images/light-element.jpg',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'projects-grid',
                        'title' => self::t('۳. محتوای المان‌های شهری و خورشیدنما (Projects Grid)'),
                        'fields' => [
                            'urban_kicker'             => ['type' => 'text', 'label' => self::t('برچسب بخش المان‌ها'), 'default' => self::t('المان‌های نمادین میادین')],
                            'urban_title'              => ['type' => 'text', 'label' => self::t('تیتر بخش المان‌های شهری'), 'default' => self::t('طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند')],
                            'urban_desc'               => ['type' => 'textarea', 'label' => self::t('توضیحات المان‌ها'), 'default' => self::t('المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.')],
                            'home_projects_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت پروژه‌های صفحه اصلی'),
                                'desc'    => self::t('انتخاب سبک نمایش کارت پروژه‌ها در بخش گالری پروژه‌های صفحه اصلی.'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'half',
                            ],
                            'urban_orderby'            => [
                                'type'    => 'select',
                                'label'   => self::t('ترتیب پیش‌فرض نمایش پروژه‌ها'),
                                'default' => 'date',
                                'width'   => 'half',
                                'choices' => [
                                    'date'       => self::t('جدیدترین پروژه‌ها'),
                                    'date_asc'   => self::t('قدیمی‌ترین پروژه‌ها'),
                                    'title'      => self::t('بر اساس عنوان (الفبا)'),
                                    'menu_order' => self::t('ترتیب دستی (Menu Order)'),
                                    'rand'       => self::t('نمایش تصادفی'),
                                ],
                            ],
                            'urban_show_all_tab'       => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش تب «همه» در ابتدای فیلتر گالری'),
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'urban_all_tab_label'      => [
                                'type'       => 'text',
                                'label'      => self::t('عنوان تب «همه»'),
                                'default'    => self::t('همه سازه‌های نوری'),
                                'width'      => 'half',
                                'depends_on' => 'urban_show_all_tab',
                            ],
                            'urban_projects_limit'     => [
                                'type'       => 'number',
                                'label'      => self::t('تعداد پروژه در نمای «همه» (شمارش خودکار)'),
                                'desc'       => self::t('این عدد به‌صورت خودکار از مجموع پروژه‌های یکتای دسته‌بندی‌ها، اسلاگ‌ها و موارد دستی تمام تب‌ها محاسبه می‌شود. اگر بیش از ۵ عدد باشد، اسلایدر فعال می‌شود.'),
                                'default'    => 0,
                                'min'        => 0,
                                'max'        => 1000,
                                'width'      => 'half',
                                'readonly'   => true,
                                'auto_count' => 'urban_all',
                            ],
                            'urban_slider_style'       => [
                                'type'    => 'select',
                                'label'   => self::t('سبک اسلایدر پروژه‌ها (وقتی بیشتر از ۵ عدد باشند)'),
                                'desc'    => self::t('اگر پروژه‌های یک تب بیشتر از ۵ عدد باشند، یکی از دو مدل زیر به‌صورت خودکار فعال می‌شود.'),
                                'default' => 'glass_dock',
                                'width'   => 'half',
                                'choices' => [
                                    'glass_dock'  => self::t('مدل ۶ — کپسول شیشه‌ای شناور در پایین (۵ کارت)'),
                                    'matrix_2row' => self::t('مدل ۹ — دو ردیفه افقی فشرده (۶ کارت همزمان)'),
                                ],
                            ],
                            'urban_slider_loop'        => [
                                'type'    => 'toggle',
                                'label'   => self::t('چرخش حلقه‌ای اسلایدر (Loop)'),
                                'desc'    => self::t('در صورت فعال بودن، با رسیدن به آخرین پروژه دوباره از ابتدای لیست می‌چرخد.'),
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'urban_slider_autoplay'    => [
                                'type'    => 'toggle',
                                'label'   => self::t('پخش خودکار اسلایدر (Autoplay)'),
                                'desc'    => self::t('جابه‌جایی خودکار اسلایدها (روی هاور، لمس یا فوکوس به‌صورت هوشمند متوقف می‌شود).'),
                                'default' => '0',
                                'width'   => 'half',
                            ],
                            'urban_slider_interval'    => [
                                'type'       => 'number',
                                'label'      => self::t('فاصله زمانی پخش خودکار (ثانیه)'),
                                'desc'       => self::t('مدت مکث روی هر اسلاید پیش از حرکت خودکار (بین ۲ تا ۱۵ ثانیه).'),
                                'default'    => 4,
                                'min'        => 2,
                                'max'        => 15,
                                'width'      => 'half',
                                'depends_on' => 'urban_slider_autoplay',
                            ],
                            'urban_tabs'               => [
                                'type'         => 'repeater',
                                'label'        => self::t('تب‌های دسته‌بندی و محتوای هر دسته در گالری پروژه‌ها'),
                                'desc'         => self::t('برای هر تب، مجموع پروژه‌های یکتای دسته‌بندی اصلی (project_type) + اسلاگ دسته‌های تکمیلی + شناسه‌های دستی به‌صورت خودکار شمارش و نمایش داده می‌شود.'),
                                'button_label' => self::t('افزودن تب دسته‌بندی جدید'),
                                'fields'       => [
                                    'label'       => ['type' => 'text', 'label' => self::t('عنوان تب (مثلاً: تونل و درخت نوری)'), 'default' => self::t('دسته‌بندی جدید'), 'width' => 'half'],
                                    'term_id'     => [
                                        'type'    => 'select',
                                        'label'   => self::t('انتخاب دسته‌بندی پروژه (project_type)'),
                                        'default' => '0',
                                        'width'   => 'half',
                                        'choices' => self::getProjectTypeChoices(),
                                    ],
                                    'term_slugs'  => ['type' => 'text', 'label' => self::t('اسلاگ یا نام دسته‌های بیشتر (با کاما جدا شود)'), 'desc' => self::t('اختیاری؛ مثلاً: تونل-نوری,درخت-نوری یا ceiling-light'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'project_ids' => ['type' => 'text', 'label' => self::t('شناسه پروژه‌های اختصاصی این تب (ID با کاما)'), 'desc' => self::t('اختیاری؛ در صورت وارد کردن (مثلاً 19482, 18600)، دقیقاً همین پروژه‌ها در این تب نمایش داده می‌شوند.'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'orderby'     => [
                                        'type'    => 'select',
                                        'label'   => self::t('ترتیب نمایش پروژه‌های این تب'),
                                        'default' => 'inherit',
                                        'width'   => 'half',
                                        'choices' => [
                                            'inherit'    => self::t('ارث‌بری از ترتیب پیش‌فرض بخش'),
                                            'date'       => self::t('جدیدترین پروژه‌ها'),
                                            'date_asc'   => self::t('قدیمی‌ترین پروژه‌ها'),
                                            'title'      => self::t('بر اساس عنوان (الفبا)'),
                                            'menu_order' => self::t('ترتیب دستی (Menu Order)'),
                                            'rand'       => self::t('نمایش تصادفی'),
                                        ],
                                    ],
                                    'limit'       => [
                                        'type'       => 'number',
                                        'label'      => self::t('تعداد پروژه‌های این تب (شمارش خودکار)'),
                                        'desc'       => self::t('شمارش خودکار از دسته‌بندی + اسلاگ‌ها + شناسه‌های دستی این تب.'),
                                        'default'    => 0,
                                        'min'        => 0,
                                        'max'        => 1000,
                                        'width'      => 'half',
                                        'readonly'   => true,
                                        'auto_count' => 'urban_tab',
                                    ],
                                    'empty_hide'  => ['type' => 'toggle', 'label' => self::t('پنهان‌سازی تب در صورت نبود پروژه'), 'default' => '0', 'width' => 'half'],
                                ],
                                'default'      => [
                                    [
                                        'label'       => self::t('تونل و درخت نوری'),
                                        'term_id'     => '0',
                                        'term_slugs'  => self::t('light-tunnel,تونل-نوری,تونل-کمانی,تونل-نوری-قلبی,تونل-نیم-ارک,light-tree,درخت-نوری'),
                                        'project_ids' => '',
                                        'orderby'     => 'inherit',
                                        'limit'       => 0,
                                        'empty_hide'  => '0',
                                    ],
                                    [
                                        'label'       => self::t('میادین و بلوار'),
                                        'term_id'     => '0',
                                        'term_slugs'  => self::t('square-lighting,field-lighting,urban-lighting,luminous-elements,street-lighting,bridge-lighting,illuminated-ceiling,pole-lighting,sun-facing,نورپردازی-المان-شهری,نورپردازی-پارک,نورپردازی-معابر'),
                                        'project_ids' => '',
                                        'orderby'     => 'inherit',
                                        'limit'       => 0,
                                        'empty_hide'  => '0',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'about-intro',
                        'title' => self::t('۴. محتوای داستان برند و کارخانه (About Intro)'),
                        'fields' => [
                            'story_kicker'         => ['type' => 'text', 'label' => self::t('برچسب داستان'), 'default' => self::t('بیش از دو دهه تجربه تخصصی'), 'width' => 'half'],
                            'story_title'          => ['type' => 'text', 'label' => self::t('تیتر داستان برند'), 'default' => self::t('عرفان صنعت؛ پیشگام در مهندسی روشنایی و زیبایی شب‌های ایران'), 'width' => 'half'],
                            'story_desc_p1'        => ['type' => 'textarea', 'label' => self::t('پاراگراف اول داستان'), 'default' => self::t('شرکت دانش‌بنیان عرفان صنعت اصفهان از سال ۱۳۸۲ فعالیت خود را در زمینه الکترونیک، سیستم‌های کنترل دیجیتال و ادوات نورپردازی مدرن آغاز نمود.')],
                            'story_desc_p2'        => ['type' => 'textarea', 'label' => self::t('پاراگراف دوم داستان'), 'default' => self::t('امروز با تکیه بر تخصص مهندسان جوان و خطوط تولید تمام‌اتوماتیک، بیش از ۵۰ قلم محصول روشنایی مدرن را به شهرداری‌ها و سازمان‌های کشور عرضه می‌نماید.')],
                            'story_highlights'     => [
                                'type'         => 'repeater',
                                'label'        => self::t('نکات و مزیت‌های کلیدی فهرست تیک‌دار'),
                                'desc'         => self::t('ردیف‌های زیر توضیحات داستان برند با آیکون تیک سبز نمایش داده می‌شوند.'),
                                'button_label' => self::t('افزودن نکته جدید'),
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => self::t('متن نکته'), 'default' => self::t('طراحی، تولید و اجرای صفر تا صد پروژه‌های روشنایی شهری و میادین')],
                                ],
                                'default'      => [
                                    ['text' => self::t('طراحی، تولید و اجرای صفر تا صد پروژه‌های روشنایی شهری و میادین')],
                                    ['text' => self::t('دارای گواهینامه بین‌المللی ISO 9001:2015 و ثبت رسمی در سامانه ستاد')],
                                    ['text' => self::t('۲۴ ماه گارانتی تعویض بی‌قیدوشرط کارخانه + ۵ سال خدمات پس از فروش')],
                                ],
                            ],
                            'story_btn_text'       => ['type' => 'text', 'label' => self::t('متن دکمه معرفی کارخانه'), 'default' => self::t('آشنایی با خط تولید کارخانه'), 'width' => 'half'],
                            'story_btn_url'        => ['type' => 'text', 'label' => self::t('آدرس لینک دکمه معرفی کارخانه'), 'default' => '/about/', 'dir' => 'ltr', 'width' => 'half'],
                            'story_badge_title'    => ['type' => 'text', 'label' => self::t('تیتر نشان اعتماد کنار دکمه'), 'default' => 'ISO 9001:2015', 'width' => 'half'],
                            'story_badge_subtitle' => ['type' => 'text', 'label' => self::t('زیرعنوان نشان اعتماد کنار دکمه'), 'default' => self::t('تضمین کیفیت بین‌المللی'), 'width' => 'half'],
                            'story_image'          => ['type' => 'image', 'label' => self::t('تصویر بخش داستان برند'), 'default' => ''],
                            'story_image_alt'      => ['type' => 'text', 'label' => self::t('متن جایگزین (Alt) تصویر داستان برند'), 'default' => self::t('تولیدات تخصصی و المان‌های نوری عرفان صنعت اصفهان'), 'width' => 'half'],
                            'story_image_tag'      => ['type' => 'text', 'label' => self::t('برچسب انگلیسی گوشه تصویر'), 'default' => 'ESE ENGINEERING', 'dir' => 'ltr', 'width' => 'half'],
                            'story_image_kicker'   => ['type' => 'text', 'label' => self::t('زیرنویس رنگی روی تصویر'), 'default' => self::t('طراحی مهندسی و تولید صنعتی · شهرک صنعتی اصفهان'), 'width' => 'half'],
                            'story_image_title'    => ['type' => 'text', 'label' => self::t('تیتر سفید روی تصویر'), 'default' => self::t('سازه‌های نوری مدرن و المان‌های شهری سفارشی'), 'width' => 'half'],
                            'story_stats'          => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های آمار و دستاوردها (شمارنده اعداد)'),
                                'desc'         => self::t('کارت‌های آماری زیر تصویر داستان برند (به همراه شمارشگر انیمیشنی).'),
                                'button_label' => self::t('افزودن کارت آمار جدید'),
                                'fields'       => [
                                    'value'    => ['type' => 'text', 'label' => self::t('مقدار عددی (مثلاً ۸۵۰ یا 850)'), 'default' => '850', 'width' => 'half'],
                                    'suffix'   => ['type' => 'text', 'label' => self::t('پسوند کنار عدد (مثلاً +)'), 'default' => '+', 'dir' => 'ltr', 'width' => 'half'],
                                    'label'    => ['type' => 'text', 'label' => self::t('عنوان شاخص'), 'default' => self::t('پروژه تکمیل‌شده'), 'width' => 'half'],
                                    'sublabel' => ['type' => 'text', 'label' => self::t('توضیح کوتاه زیر شاخص'), 'default' => self::t('در کلان‌شهرهای ایران و عراق'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۸۵۰', 'suffix' => '+', 'label' => self::t('پروژه تکمیل‌شده'), 'sublabel' => self::t('در کلان‌شهرهای ایران و عراق')],
                                    ['value' => '۱۴۰', 'suffix' => '+', 'label' => self::t('نیروی متخصص'), 'sublabel' => self::t('واحد طراحی، قالب‌سازی و مونتاژ')],
                                    ['value' => '۲۸۹', 'suffix' => '+', 'label' => self::t('کارفرمای سازمانی'), 'sublabel' => self::t('شهرداری‌ها و سازمان‌های عمرانی')],
                                    ['value' => '۹۰', 'suffix' => '+', 'label' => self::t('محصول تخصصی'), 'sublabel' => self::t('دارای کد ملی کالا GS1')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'features',
                        'title' => self::t('۵. محتوای ویژگی‌ها و مزایای رقابتی (Features)'),
                        'fields' => [
                            'features_kicker'          => ['type' => 'text', 'label' => self::t('برچسب ناچ بالای کارت (مزایا)'), 'default' => self::t('چرا عرفان صنعت اصفهان؟'), 'width' => 'half'],
                            'features_brand_code'      => ['type' => 'text', 'label' => self::t('کد برند داخل کپسول بالا'), 'default' => 'ESE', 'dir' => 'ltr', 'width' => 'half'],
                            'features_brand_note'      => ['type' => 'text', 'label' => self::t('متن کنار کد برند (مثلاً سال تاسیس)'), 'default' => self::t('تاسیس کارخانه از سال ۱۳۷۸ خورشیدی'), 'width' => 'half'],
                            'features_title'           => ['type' => 'text', 'label' => self::t('تیتر بخش مزایا'), 'default' => self::t('استانداردهای مهندسی و ارزش‌آفرینی در خط تولید'), 'width' => 'half'],
                            'features_desc'            => ['type' => 'textarea', 'label' => self::t('شرح مزایا'), 'default' => self::t('کیفیت قطعات صنعتی، ایزولاسیون کامل ضدآب و خدمات متعهدانه وجه تمایز عرفان صنعت است.')],
                            'features_bg_image'        => ['type' => 'image', 'label' => self::t('تصویر پس‌زمینه محو (واترمارک کارخانه)'), 'default' => 'images/hero.webp'],
                            'features_specs'           => [
                                'type'         => 'repeater',
                                'label'        => self::t('جعبه‌های شاخص استاندارد و ویژگی‌ها'),
                                'desc'         => self::t('کارت‌های شفاف داخل بخش سبز ویژگی‌ها همراه با نشان وضعیت و آیکون.'),
                                'button_label' => self::t('افزودن شاخص جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان شاخص'), 'default' => 'ISO 9001:2015', 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => self::t('توضیح زیر عنوان'), 'default' => self::t('سیستم بین‌المللی مدیریت کیفیت و تضمین استاندارد'), 'width' => 'half'],
                                    'badge' => ['type' => 'text', 'label' => self::t('متن نشان وضعیت (چپ کارت)'), 'default' => self::t('تایید شده'), 'width' => 'half'],
                                    'icon'  => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون نشان وضعیت'),
                                        'default' => 'shield-check',
                                        'width'   => 'half',
                                        'choices' => [
                                            'shield-check' => self::t('سپر تایید (ISO / استاندارد)'),
                                            'droplets'     => self::t('قطره آب (ضدآب IP68)'),
                                            'file-badge'   => self::t('سند رسمی (سامانه ستاد / GS1)'),
                                            'award'        => self::t('مدال افتخار'),
                                            'zap'          => self::t('انرژی و برق'),
                                            'check-circle' => self::t('تیک تایید'),
                                        ],
                                    ],
                                ],
                                'default'      => [
                                    [
                                        'title' => self::t('ISO 9001:2015'),
                                        'desc'  => self::t('سیستم بین‌المللی مدیریت کیفیت و تضمین استاندارد'),
                                        'badge' => self::t('تایید شده'),
                                        'icon'  => 'shield-check',
                                    ],
                                    [
                                        'title' => self::t('درجه حفاظت IP68'),
                                        'desc'  => self::t('تزریق مستقیم رزین پلیمری و آب‌بندی مادام‌العمر'),
                                        'badge' => self::t('ضدآب کامل'),
                                        'icon'  => 'droplets',
                                    ],
                                    [
                                        'title' => self::t('ایران‌کد GS1'),
                                        'desc'  => self::t('ثبت رسمی در سامانه تدارکات الکترونیکی دولت (ستاد)'),
                                        'badge' => self::t('سامانه ستاد'),
                                        'icon'  => 'file-badge',
                                    ],
                                ],
                            ],
                            'features_gallery_cards'   => [
                                'type'         => 'repeater',
                                'label'        => self::t('تصویر شاخص سمت چپ بخش ویژگی‌ها'),
                                'desc'         => self::t('یک تصویر بزرگ در ستون سمت چپ بخش ویژگی‌ها نمایش داده می‌شود (در صورت وجود بیش از یک ردیف، تنها تصویر نخست نمایش داده می‌شود).'),
                                'button_label' => self::t('افزودن / جایگزینی تصویر'),
                                'fields'       => [
                                    'kicker' => ['type' => 'text', 'label' => self::t('برچسب رنگی بالای عنوان'), 'default' => self::t('سازه و المان شهری'), 'width' => 'half'],
                                    'title'  => ['type' => 'text', 'label' => self::t('عنوان روی تصویر'), 'default' => self::t('تونل‌های نوری پیکسلی و کمانی'), 'width' => 'half'],
                                    'alt'    => ['type' => 'text', 'label' => self::t('متن جایگزین (Alt) تصویر'), 'default' => self::t('پروژه‌های تونل نوری عرفان صنعت'), 'width' => 'half'],
                                    'url'    => ['type' => 'text', 'label' => self::t('لینک اختیاری هنگام کلیک روی تصویر'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'image'  => ['type' => 'image', 'label' => self::t('تصویر کارت'), 'default' => 'images/light-tunnel.webp'],
                                ],
                                'default'      => [
                                    [
                                        'kicker' => self::t('سازه و المان شهری'),
                                        'title'  => self::t('تونل‌های نوری پیکسلی و کمانی'),
                                        'alt'    => self::t('پروژه‌های تونل نوری عرفان صنعت'),
                                        'url'    => '',
                                        'image'  => 'images/light-tunnel.webp',
                                    ],
                                ],
                            ],
                            'features_cta_text'        => ['type' => 'text', 'label' => self::t('متن دکمه ناچ پایین (دسکتاپ)'), 'default' => self::t('ارتباط مستقیم با کارخانه'), 'width' => 'half'],
                            'features_cta_mobile_text' => ['type' => 'text', 'label' => self::t('متن دکمه تمام‌عرض (موبایل)'), 'default' => self::t('ارتباط مستقیم با کارخانه مرکزی'), 'width' => 'half'],
                            'features_cta_url'         => ['type' => 'text', 'label' => self::t('لینک دکمه ارتباط با کارخانه'), 'desc' => self::t('در صورت خالی ماندن، به برگه تماس با ما لینک می‌شود.'), 'default' => '/contact/', 'dir' => 'ltr', 'width' => 'full'],
                        ],
                    ],
                    [
                        'id'    => 'timeline',
                        'title' => self::t('۶. محتوای تاریخچه و تایم‌لاین دستاوردها (Timeline)'),
                        'fields' => [
                            'timeline_kicker'          => ['type' => 'text', 'label' => self::t('برچسب تایم‌لاین'), 'default' => self::t('مسیر رشد و بالندگی'), 'width' => 'half'],
                            'timeline_title'           => ['type' => 'text', 'label' => self::t('تیتر تایم‌لاین افتخارات'), 'default' => self::t('دو دهه افتخار و پیشگامی در روشنایی شهری'), 'width' => 'half'],
                            'timeline_desc'            => ['type' => 'textarea', 'label' => self::t('توضیحات تایم‌لاین'), 'default' => self::t('مروری بر مهم‌ترین ایستگاه‌های رشد، توسعه کارخانه و بومی‌سازی تجهیزات در کشور.')],
                            'timeline_nav_heading'     => ['type' => 'text', 'label' => self::t('عنوان نوار راهبری سال‌ها'), 'default' => self::t('مسیر تکامل صنعتی شرکت'), 'width' => 'half'],
                            'timeline_nav_hint'        => ['type' => 'text', 'label' => self::t('متن راهنمای سمت چپ نوار پیشرفت'), 'default' => self::t('با اسکرول یا کلیک بین سال‌ها حرکت کنید'), 'width' => 'half'],
                            'timeline_prev_text'       => ['type' => 'text', 'label' => self::t('متن دکمه قبلی'), 'default' => self::t('قبلی'), 'width' => 'half'],
                            'timeline_next_text'       => ['type' => 'text', 'label' => self::t('متن دکمه بعدی'), 'default' => self::t('بعدی'), 'width' => 'half'],
                            'timeline_scroll_cue_text' => ['type' => 'text', 'label' => self::t('متن راهنمای اسکرول پایین تایم‌لاین'), 'default' => self::t('برای مشاهده سال بعدی اسکرول کنید'), 'width' => 'full'],
                            'timeline_milestones'      => [
                                'type'         => 'repeater',
                                'label'        => self::t('مراحل و سال‌های تاریخچه شرکت (اسلایدهای تایم‌لاین)'),
                                'desc'         => self::t('هر ردیف یک تب سال و پنل دستاوردها را همراه با شاخص‌ها و ۱ تا ۳ تصویر گالری (با چیدمان خودکار بر اساس تعداد تصاویر پرشده) می‌سازد.'),
                                'button_label' => self::t('افزودن مرحله / سال جدید'),
                                'fields'       => [
                                    'year'       => ['type' => 'text', 'label' => self::t('سال (مثلاً: ۱۳۷۸)'), 'default' => '۱۴۰۵', 'width' => 'half'],
                                    'step'       => ['type' => 'text', 'label' => self::t('شماره گام (اختیاری - مثلاً: ۱)'), 'default' => '', 'width' => 'half'],
                                    'badge'      => ['type' => 'text', 'label' => self::t('عنوان کوتاه فاز / تب'), 'default' => self::t('دستاورد جدید'), 'width' => 'half'],
                                    'theme'      => [
                                        'type'    => 'select',
                                        'label'   => self::t('تم رنگی مرحله'),
                                        'default' => 'emerald',
                                        'width'   => 'half',
                                        'choices' => [
                                            'emerald' => self::t('سبز صنعتی (استاندارد)'),
                                            'solar'   => self::t('طلایی خورشیدی (Solar / سانیرما)'),
                                        ],
                                    ],
                                    'icon'       => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون نشان سال'),
                                        'default' => 'award',
                                        'width'   => 'half',
                                        'choices' => [
                                            'award' => self::t('نشان و مدال (Award)'),
                                            'sun'   => self::t('خورشید (Sun)'),
                                        ],
                                    ],
                                    'title'      => ['type' => 'text', 'label' => self::t('تیتر اصلی دستاورد'), 'default' => self::t('توسعه خط تولید'), 'width' => 'half'],
                                    'subtitle'   => ['type' => 'text', 'label' => self::t('زیرتیتر رنگی دستاورد'), 'default' => self::t('گام جدید مهندسی در روشنایی شهری')],
                                    'desc'       => ['type' => 'textarea', 'label' => self::t('توضیحات کامل مرحله'), 'default' => ''],
                                    'kpi1_label' => ['type' => 'text', 'label' => self::t('عنوان شاخص اول'), 'default' => self::t('ظرفیت خط تولید'), 'width' => 'half'],
                                    'kpi1_value' => ['type' => 'text', 'label' => self::t('مقدار شاخص اول'), 'default' => self::t('فاز صنعتی'), 'width' => 'half'],
                                    'kpi2_label' => ['type' => 'text', 'label' => self::t('عنوان شاخص دوم'), 'default' => self::t('حوزه تخصصی'), 'width' => 'half'],
                                    'kpi2_value' => ['type' => 'text', 'label' => self::t('مقدار شاخص دوم'), 'default' => self::t('المان‌های نوری شهری'), 'width' => 'half'],
                                    'footer'     => ['type' => 'text', 'label' => self::t('متن فوتر راهنمای مرحله'), 'default' => self::t('با اسکرول به پایین سال بعد را ببینید'), 'width' => 'half'],
                                    'caption'    => ['type' => 'text', 'label' => self::t('کپشن روی تصویر بزرگ'), 'default' => self::t('دستاوردهای اجرایی'), 'width' => 'half'],
                                    'img_main'   => ['type' => 'image', 'label' => self::t('تصویر بزرگ اصلی'), 'default' => 'images/hero.jpg'],
                                    'img_top'    => ['type' => 'image', 'label' => self::t('تصویر کوچک بالا'), 'default' => 'images/light-tunnel.jpg'],
                                    'img_bottom' => ['type' => 'image', 'label' => self::t('تصویر کوچک پایین'), 'default' => 'images/light-tree.jpg'],
                                ],
                                'default'      => [
                                    [
                                        'year'       => '۱۳۷۸',
                                        'step'       => '۱',
                                        'badge'      => self::t('فاز تاسیس صنعتی'),
                                        'theme'      => 'emerald',
                                        'icon'       => 'award',
                                        'title'      => self::t('تاسیس مجموعه و آغاز تولید صنعتی'),
                                        'subtitle'   => self::t('شروع یک حرکت مهندسی هدفمند در صنعت روشنایی اصفهان'),
                                        'desc'       => self::t('شرکت عرفان صنعت اصفهان فعالیت تخصصی خود را با هدف بومی‌سازی تجهیزات روشنایی و سازه‌های نوری شهری آغاز کرد. تمرکز بر کیفیت عایق‌بندی و طول عمر بالا از همان روز نخست، پایه‌گذار اعتماد شهرداری‌های سراسر کشور به محصولات ESE شد.'),
                                        'kpi1_label' => self::t('ظرفیت خط تولید'),
                                        'kpi1_value' => self::t('فاز نخست صنعتی'),
                                        'kpi2_label' => self::t('حوزه تخصصی'),
                                        'kpi2_value' => self::t('المان‌های نوری شهری'),
                                        'footer'     => self::t('با اسکرول به پایین سال بعد را ببینید'),
                                        'caption'    => self::t('دستاوردهای اجرایی سال ۱۳۷۸'),
                                        'img_main'   => 'images/hero.jpg',
                                        'img_top'    => 'images/light-tunnel.jpg',
                                        'img_bottom' => 'images/light-tree.jpg',
                                    ],
                                    [
                                        'year'       => '۱۳۹۲',
                                        'step'       => '۲',
                                        'badge'      => self::t('استاندارد IP68'),
                                        'theme'      => 'emerald',
                                        'icon'       => 'award',
                                        'title'      => self::t('راه‌اندازی خط تزریق مستقیم ریسه‌های IP68'),
                                        'subtitle'   => self::t('تولید انبوه ریسه‌های سوزنی، بلوطی و فندقی ضدآب'),
                                        'desc'       => self::t('با تجهیز کارخانه به ماشین‌آلات تمام‌اتوماتیک تزریق PVC و پلی‌کربنات، تولید ریسه‌های ال‌ای‌دی با استاندارد واقعی IP68 آغاز گردید تا مشکل نفوذ آب و سوختن لامپ‌ها در فضای باز شهری برای همیشه برطرف شود.'),
                                        'kpi1_label' => self::t('درجه حفاظت'),
                                        'kpi1_value' => self::t('استاندارد واقعی IP68'),
                                        'kpi2_label' => self::t('تکنولوژی ساخت'),
                                        'kpi2_value' => self::t('تزریق مستقیم پلیمری'),
                                        'footer'     => self::t('با اسکرول به پایین سال بعد را ببینید'),
                                        'caption'    => self::t('دستاوردهای اجرایی سال ۱۳۹۲'),
                                        'img_main'   => 'images/light-tunnel.jpg',
                                        'img_top'    => 'images/hero.jpg',
                                        'img_bottom' => 'images/light-sphere.jpg',
                                    ],
                                    [
                                        'year'       => '۱۳۹۷',
                                        'step'       => '۳',
                                        'badge'      => self::t('هوشمندسازی NRF'),
                                        'theme'      => 'emerald',
                                        'icon'       => 'award',
                                        'title'      => self::t('تولید درختان نوری هوشمند و پوینت‌لایت پیکسلی'),
                                        'subtitle'   => self::t('ورود به عرصه نورپردازی هوشمند فول‌کالر (RGB / DMX)'),
                                        'desc'       => self::t('طراحی و ساخت درختان نوری هوشمند مدل دلسا و آرتام با تنه کامپوزیت نشکن و بردهای کنترل مرکزی بی‌سیم (NRF)، تحولی بزرگ در زیباسازی میادین و پارک‌های شهری ایجاد نمود.'),
                                        'kpi1_label' => self::t('کنترلر مرکزی'),
                                        'kpi1_value' => self::t('همگام‌سازی بی‌سیم NRF'),
                                        'kpi2_label' => self::t('طول عمر مفید'),
                                        'kpi2_value' => self::t('بیش از ۵۰,۰۰۰ ساعت'),
                                        'footer'     => self::t('با اسکرول به پایین سال بعد را ببینید'),
                                        'caption'    => self::t('دستاوردهای اجرایی سال ۱۳۹۷'),
                                        'img_main'   => 'images/light-tree.jpg',
                                        'img_top'    => 'images/light-sphere.jpg',
                                        'img_bottom' => 'images/light-tunnel.jpg',
                                    ],
                                    [
                                        'year'       => '۱۴۰۱',
                                        'step'       => '۴',
                                        'badge'      => self::t('گواهینامه‌های رسمی'),
                                        'theme'      => 'emerald',
                                        'icon'       => 'award',
                                        'title'      => self::t('اخذ گواهینامه ISO 9001:2015 و کدهای GS1'),
                                        'subtitle'   => self::t('تثبیت جایگاه دانش‌بنیان و تامین‌کننده رسمی سامانه ستاد'),
                                        'desc'       => self::t('دریافت گواهینامه‌های بین‌المللی مدیریت کیفیت، ثبت ملی کالاها در سامانه ایران‌کد (GS1) و حضور فعال در سامانه تدارکات الکترونیکی دولت (ستاد) جهت تسهیل خریدهای سازمانی شهرداری‌ها.'),
                                        'kpi1_label' => self::t('استاندارد کیفیت'),
                                        'kpi1_value' => 'ISO 9001:2015',
                                        'kpi2_label' => self::t('شناسه کالا'),
                                        'kpi2_value' => self::t('ثبت رسمی ایران‌کد GS1'),
                                        'footer'     => self::t('با اسکرول به پایین سال بعد را ببینید'),
                                        'caption'    => self::t('دستاوردهای اجرایی سال ۱۴۰۱'),
                                        'img_main'   => 'images/light-sphere.jpg',
                                        'img_top'    => 'images/light-tree.jpg',
                                        'img_bottom' => 'images/hero.jpg',
                                    ],
                                    [
                                        'year'       => '۱۴۰۴',
                                        'step'       => '۵',
                                        'badge'      => self::t('+۸۵۰ پروژه شهری'),
                                        'theme'      => 'emerald',
                                        'icon'       => 'award',
                                        'title'      => self::t('عبور از مرز ۸۵۰ پروژه موفق در ایران و عراق'),
                                        'subtitle'   => self::t('توسعه سبد محصولات به بیش از ۹۰ تجهیز تخصصی نوری'),
                                        'desc'       => self::t('عرفان صنعت اصفهان به عنوان مرجع نخست طراحی و تولید المان‌های نوری شهری، علاوه بر پوشش کامل کلان‌شهرهای ایران، اجرای پروژه‌های شاخص نورپردازی در شهرهای مذهبی و تجاری عراق را نیز در کارنامه خود ثبت کرد.'),
                                        'kpi1_label' => self::t('پروژه‌های اجرا شده'),
                                        'kpi1_value' => self::t('+۸۵۰ پروژه شهری'),
                                        'kpi2_label' => self::t('تنوع محصولات'),
                                        'kpi2_value' => self::t('+۹۰ محصول تخصصی'),
                                        'footer'     => self::t('با اسکرول به پایین سال بعد را ببینید'),
                                        'caption'    => self::t('دستاوردهای اجرایی سال ۱۴۰۴'),
                                        'img_main'   => 'images/light-tunnel.jpg',
                                        'img_top'    => 'images/light-tree.jpg',
                                        'img_bottom' => 'images/hero.jpg',
                                    ],
                                    [
                                        'year'       => '۱۴۰۵',
                                        'step'       => '۶',
                                        'badge'      => self::t('برند سانیرما (Sunirma)'),
                                        'theme'      => 'solar',
                                        'icon'       => 'sun',
                                        'title'      => self::t('ورود به حوزه تولید نیروگاه‌های خورشیدی با برند سانیرما'),
                                        'subtitle'   => self::t('توسعه زیرساخت‌های انرژی پاک و سامانه‌های فتوولتائیک صنعتی'),
                                        'desc'       => self::t('در سال ۱۴۰۵، شرکت دانش‌بنیان عرفان صنعت اصفهان با راه‌اندازی برند تخصصی «سانیرما» (Sunirma) وارد عرصه طراحی، تولید سازه‌ها و احداث نیروگاه‌های خورشیدی و سامانه‌های روشنایی سولار شد تا تجربه دو دهه مهندسی برق و سازه را در خدمت تولید انرژی تجدیدپذیر قرار دهد.'),
                                        'kpi1_label' => self::t('برند تخصصی انرژی خورشیدی'),
                                        'kpi1_value' => self::t('سانیرما (Sunirma)'),
                                        'kpi2_label' => self::t('حوزه فعالیت جدید'),
                                        'kpi2_value' => self::t('تولید و احداث نیروگاه خورشیدی'),
                                        'footer'     => self::t('آخرین دستاورد (۱۴۰۵ — برند سانیرما)'),
                                        'caption'    => self::t('نیروگاه‌های خورشیدی برند سانیرما — ۱۴۰۵'),
                                        'img_main'   => 'images/sun-light.jpg',
                                        'img_top'    => 'images/factory.jpg',
                                        'img_bottom' => 'images/hero.jpg',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۷. محتوای ویترین محصولات پرچمدار (Featured Products)'),
                        'fields' => [
                            'featured_kicker' => ['type' => 'text', 'label' => self::t('برچسب محصولات پرچمدار'), 'default' => self::t('تولیدات برتر کارخانه')],
                            'featured_title'  => ['type' => 'text', 'label' => self::t('تیتر محصولات پرچمدار'), 'default' => self::t('تجهیزات نوری ممتاز با گارانتی طلایی ۲۴ ماهه')],
                            'featured_desc'   => ['type' => 'textarea', 'label' => self::t('شرح محصولات پرچمدار'), 'default' => self::t('محصولاتی که بالاترین تیراژ نصب و بیشترین رضایت کارفرمایان را به همراه داشته‌اند.')],
                            'featured_btn_text'=> ['type' => 'text', 'label' => self::t('متن دکمه ویترین'), 'default' => self::t('مشاهده تمامی محصولات'), 'width' => 'half'],
                            'featured_btn_url' => ['type' => 'text', 'label' => self::t('لینک دکمه ویترین'), 'default' => '/shop/', 'width' => 'half'],
                            'featured_source' => [
                                'type'    => 'select',
                                'label'   => self::t('منبع انتخاب محصولات ویترین'),
                                'desc'    => self::t('مشخص کنید کدام محصولات در ویترین صفحه اصلی نمایش داده شوند.'),
                                'default' => 'latest',
                                'width'   => 'half',
                                'choices' => [
                                    'latest'   => self::t('جدیدترین محصولات منتشرشده (پیش‌فرض)'),
                                    'featured' => self::t('محصولات ویژه ووکامرس (ستاره‌دار)'),
                                    'on_sale'  => self::t('محصولات تخفیف‌دار'),
                                    'category' => self::t('محصولات یک دسته‌بندی مشخص'),
                                    'manual'   => self::t('انتخاب دستی با شناسه محصول (ID)'),
                                ],
                            ],
                            'featured_limit' => [
                                'type'    => 'number',
                                'label'   => self::t('تعداد محصولات نمایشی'),
                                'desc'    => self::t('حالت پیشنهادی برای تقارن شبکه‌ ۴ستونه در کنار کارت سفارش اختصاصی: ۶ محصول.'),
                                'default' => 6,
                                'min'     => 1,
                                'max'     => 24,
                                'width'   => 'half',
                            ],
                            'featured_orderby' => [
                                'type'    => 'select',
                                'label'   => self::t('ترتیب نمایش محصولات'),
                                'default' => 'date',
                                'width'   => 'half',
                                'choices' => [
                                    'date'       => self::t('جدیدترین‌ها'),
                                    'date_asc'   => self::t('قدیمی‌ترین‌ها'),
                                    'title'      => self::t('حروف الفبا (عنوان)'),
                                    'menu_order' => self::t('ترتیب دلخواه ووکامرس (Menu Order)'),
                                    'popular'    => self::t('پرفروش‌ترین‌ها'),
                                    'price_asc'  => self::t('ارزان‌ترین به گران‌ترین'),
                                    'price_desc' => self::t('گران‌ترین به ارزان‌ترین'),
                                    'rand'       => self::t('تصادفی'),
                                    'manual'     => self::t('دقیقاً مطابق ترتیب شناسه‌های دستی'),
                                ],
                            ],
                            'featured_cat_id' => [
                                'type'    => 'select',
                                'label'   => self::t('دسته‌بندی محصولات'),
                                'desc'    => self::t('زمانی که منبع روی «محصولات یک دسته‌بندی مشخص» است اعمال می‌شود.'),
                                'default' => '0',
                                'width'   => 'half',
                                'choices' => self::getProductCategoryChoices(),
                            ],
                            'featured_exclude_cats' => [
                                'type'    => 'text',
                                'label'   => self::t('اسلاگ دسته‌های مستثنی (با کاما)'),
                                'desc'    => self::t('محصولات این دسته‌ها در حالت خودکار مخفی می‌شوند (پیش‌فرض: control-box).'),
                                'default' => 'control-box',
                                'dir'     => 'ltr',
                                'width'   => 'half',
                            ],
                            'featured_product_ids' => [
                                'type'        => 'text',
                                'label'       => self::t('شناسه‌های دستی محصولات (ID با کاما)'),
                                'desc'        => self::t('در حالت «انتخاب دستی» تنها همین محصولات نمایش داده می‌شوند؛ در سایر حالت‌ها این شناسه‌ها در ابتدای فهرست سنجاق می‌شوند.'),
                                'default'     => '',
                                'dir'         => 'ltr',
                                'placeholder' => '142, 85, 203',
                                'width'       => 'full',
                            ],
                            'home_products_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت محصولات صفحه اصلی'),
                                'desc'    => self::t('انتخاب سبک نمایش کارت محصولات در ویترین محصولات صفحه اصلی.'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'full',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۸. محتوای کاتالوگ جامع محصولات (Products Catalog)'),
                        'fields' => [
                            'catalog_kicker'          => ['type' => 'text', 'label' => self::t('برچسب کاتالوگ'), 'default' => self::t('دانلود مستندات فنی · کدهای سامانه ستاد و GS1'), 'width' => 'half'],
                            'catalog_title'           => ['type' => 'text', 'label' => self::t('تیتر بخش کاتالوگ'), 'default' => self::t('کاتالوگ جامع محصولات و تجهیزات نورپردازی'), 'width' => 'half'],
                            'catalog_desc'            => ['type' => 'textarea', 'label' => self::t('توضیحات کاتالوگ'), 'default' => self::t('شامل جدول مشخصات فنی، نقشه‌های شبیه‌سازی فوتومتریک و کد سفارش کلیه ادوات نوری برای پیمانکاران و پروژه‌های کلان شهری.')],
                            'catalog_btn_text'        => ['type' => 'text', 'label' => self::t('متن دکمه دریافت کاتالوگ'), 'default' => self::t('دانلود فایل کاتالوگ جامع (PDF)'), 'width' => 'half'],
                            'catalog_file_url'        => ['type' => 'text', 'label' => self::t('لینک دانلود فایل کاتالوگ (PDF)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => 'https://example.com/catalog.pdf', 'width' => 'half'],
                            'catalog_note_text'       => ['type' => 'text', 'label' => self::t('متن توضیحی کنار دکمه دانلود'), 'default' => self::t('شامل +۱۲۵ محصول تخصصی · آماده ارائه به شهرداری‌ها'), 'width' => 'half'],
                            'catalog_card_image'      => ['type' => 'image', 'label' => self::t('تصویر جلد کارت کاتالوگ'), 'default' => '', 'width' => 'half'],
                            'catalog_card_notch_text' => ['type' => 'text', 'label' => self::t('متن ناچ خم‌دار روی تصویر کاتالوگ'), 'default' => self::t('نسخه ۱۴۰۴ · ESE'), 'width' => 'half'],
                            'catalog_card_title'      => ['type' => 'text', 'label' => self::t('عنوان کارت کاتالوگ'), 'default' => self::t('کاتالوگ فنی و اجرایی'), 'width' => 'half'],
                            'catalog_card_subtitle'   => ['type' => 'text', 'label' => self::t('زیرعنوان کارت کاتالوگ'), 'default' => self::t('محصولات نورپردازی شهری'), 'width' => 'half'],
                            'catalog_card_url'        => ['type' => 'text', 'label' => self::t('لینک کارت کاتالوگ (در صورت خالی ماندن، صفحه فروشگاه)'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('۹. محتوای خدمات تخصصی نورپردازی (Services)'),
                        'fields' => [
                            'services_kicker' => ['type' => 'text', 'label' => self::t('برچسب خدمات'), 'default' => self::t('زنجیره ارزش کامل')],
                            'services_title'  => ['type' => 'text', 'label' => self::t('تیتر خدمات نورپردازی'), 'default' => self::t('خدمات مهندسی، مشاوره، طراحی و اجرای پروژه‌ها')],
                            'services_desc'   => ['type' => 'textarea', 'label' => self::t('توضیحات خدمات'), 'default' => self::t('از طراحی اولیه و محاسبات لوکس نوری تا تامین اقلام، نصب در محل و گارانتی بلندمدت.')],
                            'services_autoplay'       => ['type' => 'toggle', 'label' => self::t('اسلاید خودکار سکشن خدمات'), 'default' => '1', 'width' => 'half'],
                            'services_autoplay_speed' => ['type' => 'range', 'label' => self::t('سرعت اسلاید خودکار'), 'unit' => 'ms', 'default' => 5000, 'min' => 3000, 'max' => 12000, 'step' => 500, 'width' => 'half', 'depends_on' => 'services_autoplay'],
                            'services_items'          => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست خدمات (عنوان، آیکون، توضیح و تصویر اسلاید)'),
                                'button_label' => self::t('افزودن خدمت جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان خدمت'), 'default' => self::t('نورپردازی میادین شهری'), 'width' => 'half'],
                                    'icon'  => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون خدمت'),
                                        'default' => 'landmark',
                                        'width'   => 'half',
                                        'choices' => [
                                            'landmark'  => self::t('بنای تاریخی — مناسب میادین'),
                                            'milestone' => self::t('نشان راه — مناسب خیابان و بلوار'),
                                            'waypoints' => self::t('گره‌های شبکه — مناسب پل و تقاطع'),
                                            'sparkles'  => self::t('جرقه نور — مناسب المان‌های شهری'),
                                            'building'  => self::t('ساختمان — مناسب نورپردازی نما'),
                                            'sun'       => self::t('خورشید — مناسب نور طبیعی و پایدار'),
                                            'zap'       => self::t('برق و انرژی'),
                                        ],
                                    ],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیحات خدمت'), 'default' => self::t('خلق نقطه کانونی بصری در قلب شهر با المان‌های حجمی و سازه‌های نوری شاخص')],
                                    'image' => ['type' => 'image', 'label' => self::t('تصویر خدمت (اسلاید پیش‌نمایش)'), 'default' => 'images/light-sphere.jpg'],
                                ],
                                'default'      => [
                                    ['title' => self::t('نورپردازی میادین شهری'), 'icon' => 'landmark', 'desc' => self::t('خلق نقطه کانونی بصری در قلب شهر با المان‌های حجمی و سازه‌های نوری شاخص'), 'image' => 'images/light-sphere.jpg'],
                                    ['title' => self::t('نورپردازی خیابان و بلوار'), 'icon' => 'milestone', 'desc' => self::t('آذین‌بندی و روشنایی یکنواخت مسیرهای شهری با لوسترهای ستون و ریسه‌های IP68'), 'image' => 'images/hero.jpg'],
                                    ['title' => self::t('نورپردازی پل و تقاطع‌ها'), 'icon' => 'waypoints', 'desc' => self::t('نمای نورانی پل‌های سواره و پیاده با پوینت‌لایت‌های پیکسلی و والواشرهای خطی'), 'image' => 'images/string-lights.jpg'],
                                    ['title' => self::t('طراحی و ساخت المان‌های شهری'), 'icon' => 'sparkles', 'desc' => self::t('ساخت تونل‌های نوری و درختان هوشمند با هویت بصری اختصاصی برای هر شهر'), 'image' => 'images/light-element.jpg'],
                                    ['title' => self::t('نورپردازی نمای ابنیه و ساختمان'), 'icon' => 'building', 'desc' => self::t('روشنایی معماری نمای ساختمان‌های اداری، تاریخی و مراکز عمومی شهر'), 'image' => 'images/chandelier.jpg'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۱۰. محتوای استانداردهای کیفیت و آب‌بندی (Standards)'),
                        'fields' => [
                            'standards_kicker'=> ['type' => 'text', 'label' => self::t('برچسب استانداردها'), 'default' => self::t('کنترل کیفیت تضمین‌شده')],
                            'standards_title' => ['type' => 'text', 'label' => self::t('تیتر بخش استانداردها'), 'default' => self::t('گواهینامه‌های ملی و استانداردهای بین‌المللی IP68')],
                            'standards_desc'  => ['type' => 'textarea', 'label' => self::t('توضیحات استانداردها'), 'default' => self::t('تمام تجهیزات تولیدی در آزمایشگاه مجهز کارخانه تحت تست نفوذ آب، گرد و غبار و شوک حرارتی قرار می‌گیرند.')],
                            'standards_cards' => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های استاندارد و گواهینامه'),
                                'desc'         => self::t('در صورت حذف تمام کارت‌ها، شبکه استانداردها مخفی می‌شود.'),
                                'button_label' => self::t('افزودن کارت استاندارد جدید'),
                                'fields'       => [
                                    'code'  => ['type' => 'text', 'label' => self::t('کد یا برچسب استاندارد (مثلاً IP67 / IP68)'), 'default' => 'ISO 9001:2015', 'width' => 'half'],
                                    'icon'  => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون کارت'),
                                        'default' => 'badge-check',
                                        'width'   => 'half',
                                        'choices' => [
                                            'badge-check'  => self::t('نشان تایید (Badge Check)'),
                                            'cloud-rain'   => self::t('ضدآب / باران (Cloud Rain)'),
                                            'radio-tower'  => self::t('بی‌سیم / RF (Radio Tower)'),
                                            'shield-check' => self::t('سپر گارانتی (Shield Check)'),
                                            'award'        => self::t('مدال / گواهی (Award)'),
                                            'droplets'     => self::t('قطرات آب (Droplets)'),
                                            'zap'          => self::t('انرژی / برق (Zap)'),
                                            'check-circle' => self::t('تیک تایید (Check Circle)'),
                                        ],
                                    ],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان کارت'), 'default' => self::t('مدیریت کیفیت بین‌المللی')],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیح کارت'), 'default' => ''],
                                ],
                                'default'      => [
                                    [
                                        'code'  => 'ISO 9001:2015',
                                        'icon'  => 'badge-check',
                                        'title' => self::t('مدیریت کیفیت بین‌المللی'),
                                        'desc'  => self::t('کنترل کیفیت دقیق در تمامی مراحل قالب‌سازی، تزریق پلیمر و مونتاژ بردهای الکترونیکی'),
                                    ],
                                    [
                                        'code'  => 'IP67 / IP68',
                                        'icon'  => 'cloud-rain',
                                        'title' => self::t('عایق‌بندی تزریق مستقیم'),
                                        'desc'  => self::t('مقاومت کامل در برابر نفوذ آب، رطوبت شدید، گرد و غبار و تابش مستقیم UV خورشید'),
                                    ],
                                    [
                                        'code'  => 'NRF + WiFi',
                                        'icon'  => 'radio-tower',
                                        'title' => self::t('کنترل و همگام‌سازی هوشمند'),
                                        'desc'  => self::t('مدیریت بی‌سیم افکت‌های نوری و طیف ۱۶ میلیون رنگ بدون نیاز به سیم‌کشی دیتا بین المان‌ها'),
                                    ],
                                    [
                                        'code'  => self::t('۲۴ ماه گارانتی'),
                                        'icon'  => 'shield-check',
                                        'title' => self::t('گارانتی تعویض + ۵ سال خدمات'),
                                        'desc'  => self::t('ضمانت رسمی تعویض کارخانه و تامین پایدار قطعات یدکی برای شهرداری‌ها و پیمانکاران'),
                                    ],
                                ],
                            ],
                            'standards_process_enable'    => ['type' => 'toggle', 'label' => self::t('نمایش باکس فرآیند اجرای پروژه'), 'default' => '1', 'width' => 'half'],
                            'standards_process_subtitle'  => ['type' => 'text', 'label' => self::t('زیرعنوان سمت چپ فرآیند'), 'default' => self::t('۵ گام استاندارد مهندسی و اجرایی'), 'width' => 'half'],
                            'standards_process_title'     => ['type' => 'text', 'label' => self::t('تیتر اصلی فرآیند (بخش مشکی)'), 'default' => self::t('فرآیند اجرای پروژه در عرفان صنعت؛'), 'width' => 'half'],
                            'standards_process_highlight' => ['type' => 'text', 'label' => self::t('ادامه تیتر فرآیند (بخش سبز رنگ)'), 'default' => self::t('از ایده تا درخشش در شهر'), 'width' => 'half'],
                            'standards_process_steps'     => [
                                'type'         => 'repeater',
                                'label'        => self::t('گام‌های فرآیند اجرای پروژه'),
                                'desc'         => self::t('تعداد ستون‌ها در دسکتاپ به‌صورت خودکار با تعداد گام‌ها هماهنگ می‌شود.'),
                                'button_label' => self::t('افزودن گام جدید'),
                                'fields'       => [
                                    'step'  => ['type' => 'text', 'label' => self::t('برچسب گام (مثلاً گام ۱)'), 'default' => self::t('گام ۱'), 'width' => 'half'],
                                    'icon'  => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون گام'),
                                        'default' => 'search',
                                        'width'   => 'half',
                                        'choices' => [
                                            'search'       => self::t('جستجو / مشاوره (Search)'),
                                            'pencil-ruler' => self::t('طراحی مهندسی (Pencil Ruler)'),
                                            'wrench'       => self::t('تولید صنعتی (Wrench)'),
                                            'hard-hat'     => self::t('نصب و اجرا (Hard Hat)'),
                                            'lightbulb'    => self::t('پشتیبانی / روشنایی (Lightbulb)'),
                                            'shield-check' => self::t('ضمانت / گارانتی (Shield Check)'),
                                            'zap'          => self::t('سرعت / انرژی (Zap)'),
                                            'check-circle' => self::t('تکمیل / تایید (Check Circle)'),
                                        ],
                                    ],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان گام'), 'default' => self::t('مشاوره و نیازسنجی'), 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => self::t('توضیح کوتاه گام'), 'default' => self::t('بررسی ابعاد و اقلیم پروژه'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['step' => self::t('گام ۱'), 'icon' => 'search', 'title' => self::t('مشاوره و نیازسنجی'), 'desc' => self::t('بررسی ابعاد و اقلیم پروژه')],
                                    ['step' => self::t('گام ۲'), 'icon' => 'pencil-ruler', 'title' => self::t('طراحی سه‌بعدی اختصاصی'), 'desc' => self::t('شبیه‌سازی قبل از ساخت')],
                                    ['step' => self::t('گام ۳'), 'icon' => 'wrench', 'title' => self::t('تولید صنعتی در کارخانه'), 'desc' => self::t('متریال پلی‌کربنات و IP68')],
                                    ['step' => self::t('گام ۴'), 'icon' => 'hard-hat', 'title' => self::t('نصب و اجرای ایمن'), 'desc' => self::t('توسط تیم فنی مجرب')],
                                    ['step' => self::t('گام ۵'), 'icon' => 'lightbulb', 'title' => self::t('پشتیبانی و گارانتی'), 'desc' => self::t('۲۴ ماه ضمانت تعویض')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۱۱. محتوای گارانتی و شبکه خدمات سراسری (Warranty & Support)'),
                        'fields' => [
                            'warranty_kicker' => ['type' => 'text', 'label' => self::t('برچسب گارانتی'), 'default' => self::t('شبکه خدمات پس از فروش ESE')],
                            'warranty_title'  => ['type' => 'text', 'label' => self::t('تیتر گارانتی و پشتیبانی'), 'default' => self::t('پشتیبانی فنی و گارانتی تعویض در سراسر ایران')],
                            'warranty_desc'   => ['type' => 'textarea', 'label' => self::t('توضیحات گارانتی'), 'default' => self::t('همراهی عرفان صنعت با شهرداری‌ها و پیمانکاران پس از تحویل کالا آغاز می‌شود. ارائه نقشه‌های اجرایی، اعزام تیم نصب و ۲۴ ماه گارانتی تعویض سریع.')],
                            'phone_support'   => ['type' => 'text', 'label' => self::t('شماره تماس پشتیبانی گارانتی'), 'default' => '۰۳۱-۹۱۰۹۱۰۱۱'],
                        ],
                    ],
                    [
                        'title' => self::t('۱۲. محتوای مشتریان و کارفرمایان (Clients)'),
                        'fields' => [
                            'clients_kicker'       => ['type' => 'text', 'label' => self::t('برچسب مشتریان'), 'default' => self::t('مورد اعتماد مدیران شهری')],
                            'clients_title'        => ['type' => 'text', 'label' => self::t('تیتر مشتریان و سازمان‌ها'), 'default' => self::t('همکاری افتخارآمیز با بیش از ۶۰ شهرداری و سازمان دولتی')],
                            'clients_desc'         => ['type' => 'textarea', 'label' => self::t('توضیحات مشتریان'), 'default' => self::t('عرفان صنعت اصفهان افتخار تجهیز نورپردازی شاخص‌ترین میادین و پل‌های میهن عزیزمان را در کارنامه دارد.')],
                            'clients_cols_desktop' => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد ستون در دسکتاپ'),
                                'default' => '6',
                                'width'   => 'half',
                                'choices' => [
                                    '3' => self::t('۳ ستون'),
                                    '4' => self::t('۴ ستون'),
                                    '5' => self::t('۵ ستون'),
                                    '6' => self::t('۶ ستون (پیش‌فرض)'),
                                ],
                            ],
                            'clients_items'        => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست مشتریان، شهرداری‌ها و سازمان‌های همکار'),
                                'desc'         => self::t('در صورت خالی گذاشتن شماره، به‌صورت خودکار ۰۱، ۰۲ و... درج می‌شود. می‌توانید برای هر شهرداری/سازمان یک تصویر یا لوگوی اختصاصی انتخاب کنید تا جایگزین آیکون کارت شود. لینک هر کارت اختیاری است.'),
                                'button_label' => self::t('افزودن سازمان / کارفرما جدید'),
                                'fields'       => [
                                    'num'      => ['type' => 'text', 'label' => self::t('شماره نمایشی (اختیاری - مثلاً ۰۱)'), 'default' => '', 'width' => 'half'],
                                    'icon'     => [
                                        'type'    => 'select',
                                        'label'   => self::t('آیکون کارت (در صورت نداشتن لوگو)'),
                                        'default' => 'landmark',
                                        'width'   => 'half',
                                        'choices' => [
                                            'landmark'     => self::t('بنا / شهرداری (Landmark)'),
                                            'trees'        => self::t('فضای سبز / درخت (Trees)'),
                                            'sparkles'     => self::t('درخشش / نور (Sparkles)'),
                                            'building-2'   => self::t('ساختمان / سازمان (Building)'),
                                            'waves'        => self::t('رودخانه / پل (Waves)'),
                                            'sun'          => self::t('خورشید (Sun)'),
                                            'shield-check' => self::t('سپر / مقاوم (Shield Check)'),
                                            'file-badge-2' => self::t('سند رسمی (File Badge)'),
                                            'barcode'      => self::t('بارکد / ایران‌کد (Barcode)'),
                                            'columns-3'    => self::t('ستون / بلوار (Columns)'),
                                            'compass'      => self::t('قطب‌نما (Compass)'),
                                            'palette'      => self::t('زیباسازی (Palette)'),
                                            'award'        => self::t('نشان افتخار (Award)'),
                                        ],
                                    ],
                                    'logo'     => ['type' => 'image', 'label' => self::t('تصویر / لوگوی اختصاصی (جایگزین آیکون)'), 'default' => '', 'width' => 'full'],
                                    'title'    => ['type' => 'text', 'label' => self::t('نام شهرداری / سازمان'), 'default' => self::t('شهرداری جدید'), 'width' => 'half'],
                                    'subtitle' => ['type' => 'text', 'label' => self::t('توضیح کوتاه همکاری'), 'default' => self::t('تامین تجهیزات نورپردازی شهری'), 'width' => 'half'],
                                    'url'      => ['type' => 'text', 'label' => self::t('لینک اختیاری (مثلاً /projects/)'), 'default' => '', 'dir' => 'ltr', 'width' => 'full'],
                                ],
                                'default'      => [
                                    ['num' => '۰۱', 'icon' => 'landmark', 'logo' => '', 'title' => self::t('شهرداری اصفهان'), 'subtitle' => self::t('پروژه‌های تونل و المان نوری'), 'url' => ''],
                                    ['num' => '۰۲', 'icon' => 'trees', 'logo' => '', 'title' => self::t('شهرداری شیراز'), 'subtitle' => self::t('نورپردازی بلوار و بوستان‌ها'), 'url' => ''],
                                    ['num' => '۰۳', 'icon' => 'sparkles', 'logo' => '', 'title' => self::t('شهرداری مشهد'), 'subtitle' => self::t('درختان نوری و ریسه IP68'), 'url' => ''],
                                    ['num' => '۰۴', 'icon' => 'building-2', 'logo' => '', 'title' => self::t('شهرداری کرج'), 'subtitle' => self::t('تامین تجهیزات روشنایی'), 'url' => ''],
                                    ['num' => '۰۵', 'icon' => 'waves', 'logo' => '', 'title' => self::t('شهرداری اهواز'), 'subtitle' => self::t('پروژه‌های ساحلی و پل‌ها'), 'url' => ''],
                                    ['num' => '۰۶', 'icon' => 'sun', 'logo' => '', 'title' => self::t('شهرداری یزد'), 'subtitle' => self::t('المان‌های نوری بافت تاریخی'), 'url' => ''],
                                    ['num' => '۰۷', 'icon' => 'shield-check', 'logo' => '', 'title' => self::t('شهرداری تبریز'), 'subtitle' => self::t('سازه‌های نوری مقاوم به سرما'), 'url' => ''],
                                    ['num' => '۰۸', 'icon' => 'file-badge-2', 'logo' => '', 'title' => self::t('سامانه ستاد دولت'), 'subtitle' => self::t('تامین‌کننده رسمی ثبت‌شده'), 'url' => ''],
                                    ['num' => '۰۹', 'icon' => 'barcode', 'logo' => '', 'title' => self::t('مرکز ملی ایران‌کد'), 'subtitle' => self::t('دارای کد ملی کالا GS1'), 'url' => ''],
                                    ['num' => '۱۰', 'icon' => 'columns-3', 'logo' => '', 'title' => self::t('شهرداری ورامین'), 'subtitle' => self::t('لوسترهای ستون و بلوار'), 'url' => ''],
                                    ['num' => '۱۱', 'icon' => 'compass', 'logo' => '', 'title' => self::t('شهرداری ارومیه'), 'subtitle' => self::t('نورپردازی پارک‌ها و معابر'), 'url' => ''],
                                    ['num' => '۱۲', 'icon' => 'palette', 'logo' => '', 'title' => self::t('سازمان زیباسازی'), 'subtitle' => self::t('طراحی و ساخت المان حجمی'), 'url' => ''],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۱۳. محتوای پیش‌نمایش وبلاگ (Blog Preview)'),
                        'fields' => [
                            'blog_kicker'                 => ['type' => 'text', 'label' => self::t('برچسب وبلاگ'), 'default' => self::t('دانش مهندسی روشنایی')],
                            'blog_title'                  => ['type' => 'text', 'label' => self::t('تیتر وبلاگ'), 'default' => self::t('جدیدترین مقالات و راهنماهای نورپردازی شهری')],
                            'blog_desc'                   => ['type' => 'textarea', 'label' => self::t('توضیحات وبلاگ'), 'default' => self::t('اصول طراحی نورپردازی، استانداردهای لوکس و بررسی تازه‌ترین فناوری‌های LED در جهان.')],
                            'blog_count'                  => ['type' => 'number', 'label' => self::t('تعداد مقالات نمایشی در صفحه اصلی'), 'default' => 4, 'min' => 1, 'max' => 12, 'width' => 'half'],
                            'home_blog_layout'            => [
                                'type'    => 'select',
                                'label'   => self::t('سبک چیدمان بخش وبلاگ در صفحه اصلی'),
                                'default' => 'grid',
                                'choices' => [
                                    'grid'     => self::t('گرید کارت‌ها (استاندارد)'),
                                    'carousel' => self::t('اسکرول افقی / کاروسل'),
                                    'masonry'  => self::t('ماسونری (Masonry)'),
                                    'magazine' => self::t('مجله‌ای (مقاله اول شاخص + بقیه)'),
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_columns'           => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد ستون در دسکتاپ'),
                                'default' => '4',
                                'choices' => [
                                    '2' => self::t('۲ ستون'),
                                    '3' => self::t('۳ ستون'),
                                    '4' => self::t('۴ ستون'),
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_card_style'        => [
                                'type'    => 'select',
                                'label'   => self::t('سبک طراحی کارت مقالات در صفحه اصلی'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                            'home_blog_orderby'           => [
                                'type'    => 'select',
                                'label'   => self::t('ترتیب نمایش مقالات'),
                                'default' => 'date',
                                'choices' => [
                                    'date'          => self::t('جدیدترین مقالات'),
                                    'modified'      => self::t('آخرین بروزرسانی'),
                                    'comment_count' => self::t('پربحث‌ترین مقالات'),
                                    'rand'          => self::t('نمایش تصادفی'),
                                ],
                                'width'   => 'half',
                            ],
                            'home_blog_category'          => [
                                'type'    => 'select',
                                'label'   => self::t('فیلتر دسته‌بندی مقالات'),
                                'default' => '0',
                                'choices' => self::getBlogCategoryChoices(),
                                'width'   => 'half',
                            ],
                            'home_blog_carousel_autoplay' => [
                                'type'    => 'toggle',
                                'label'   => self::t('پخش خودکار در حالت اسکرول افقی / کاروسل'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'blog_btn_enabled'            => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه مشاهده آرشیو مقالات'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'blog_btn_text'               => ['type' => 'text', 'label' => self::t('متن دکمه آرشیو مقالات'), 'default' => self::t('مشاهده آرشیو مقالات'), 'width' => 'half', 'depends_on' => 'blog_btn_enabled'],
                            'blog_btn_url'                => ['type' => 'text', 'label' => self::t('لینک دلخواه دکمه آرشیو مقالات'), 'desc' => self::t('در صورت خالی بودن، لینک صفحه وبلاگ به‌صورت خودکار استفاده می‌شود.'), 'default' => '', 'width' => 'half', 'depends_on' => 'blog_btn_enabled'],
                        ],
                    ],
                    [
                        'title' => self::t('۱۴. محتوای فراخوان اقدام و استعلام سریع (Contact CTA)'),
                        'fields' => [
                            'consult_kicker'  => ['type' => 'text', 'label' => self::t('برچسب مشاوره'), 'default' => self::t('مشاوره تخصصی رایگان')],
                            'consult_title'   => ['type' => 'text', 'label' => self::t('تیتر جعبه مشاوره'), 'default' => self::t('نیاز به طراحی نورپردازی یا برآورد متراژ و هزینه دارید؟')],
                            'consult_desc'    => ['type' => 'textarea', 'label' => self::t('توضیحات مشاوره'), 'default' => self::t('مهندسان فنی عرفان صنعت با بررسی ابعاد پروژه، شبیه‌سازی سه‌بعدی و برآورد تجهیزات بهترین راهکار را ارائه می‌دهند.')],
                            'consult_phone'   => ['type' => 'text', 'label' => self::t('شماره تماس کارشناس مشاوره'), 'default' => '۰۹۱۳۷۹۷۶۹۱۵', 'width' => 'half'],
                            'consult_btn_text'=> ['type' => 'text', 'label' => self::t('متن دکمه ثبت درخواست'), 'default' => self::t('درخواست تماس کارشناس'), 'width' => 'half'],
                            'consult_btn_url' => ['type' => 'text', 'label' => self::t('لینک دکمه استعلام'), 'default' => '/contact/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('۱۵. محتوای اطلاعات تماس و شعب (Branches Info)'),
                        'fields' => [
                            'branches_kicker'     => ['type' => 'text', 'label' => self::t('برچسب شعب'), 'default' => self::t('مراجعه حضوری و بازدید از خط تولید')],
                            'branches_title'      => ['type' => 'text', 'label' => self::t('تیتر شعب و کارخانه‌ها'), 'default' => self::t('نشانی کارخانه و دفتر مرکزی اصفهان')],
                            'branches_desc'       => ['type' => 'textarea', 'label' => self::t('توضیحات شعب'), 'default' => self::t('محل استقرار کارخانه، خطوط مونتاژ و دفتر مرکزی فروش شرکت عرفان صنعت اصفهان.')],
                            'branches_address'    => ['type' => 'textarea', 'label' => self::t('نشانی کارخانه در سکشن صفحه اصلی'), 'desc' => self::t('در صورت خالی بودن، از نشانی رسمی کارخانه (برگه تماس) استفاده می‌شود.'), 'default' => ''],
                            'postal_code_factory' => ['type' => 'text', 'label' => self::t('کد پستی کارخانه'), 'default' => '8418148678', 'width' => 'half'],
                            'factory_map_url'     => ['type' => 'text', 'label' => self::t('لینک نقشه و مسیریابی کارخانه'), 'default' => '/contact/', 'width' => 'half'],
                            'branches'            => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست شعب و مراکز استقرار'),
                                'button_label' => self::t('افزودن شعبه / مرکز جدید'),
                                'fields'       => [
                                    'name'    => ['type' => 'text', 'label' => self::t('نام مرکز / شعبه'), 'default' => self::t('کارخانه دانش‌بنیان عرفان صنعت اصفهان (ESE)')],
                                    'city'    => ['type' => 'text', 'label' => self::t('شهر و منطقه صنعتی'), 'default' => self::t('اصفهان · شهرک صنعتی برق و الکترونیک'), 'width' => 'half'],
                                    'phone'   => ['type' => 'text', 'label' => self::t('تلفن تماس'), 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                                    'address' => ['type' => 'textarea', 'label' => self::t('آدرس کامل'), 'default' => self::t('شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹')],
                                    'map_url' => ['type' => 'text', 'label' => self::t('لینک نقشه و مسیریابی'), 'default' => '/contact/'],
                                ],
                                'default'      => [
                                    [
                                        'name'    => self::t('کارخانه دانش‌بنیان عرفان صنعت اصفهان (ESE)'),
                                        'city'    => self::t('اصفهان · شهرک صنعتی برق و الکترونیک'),
                                        'phone'   => '۰۳۱-۹۱۰۹۱۰۱۱',
                                        'address' => self::t('شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹'),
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
                'label' => self::t('صفحات تکی و برچسب‌ها'),
                'icon'  => 'dashicons-media-text',
                'panels' => [
                    [
                        'title' => self::t('تنظیمات صفحه تک‌محصول (Single Product)'),
                        'fields' => [
                            'spd_btn'                      => ['type' => 'text', 'label' => self::t('متن دکمه خرید و استعلام محصول'), 'default' => self::t('استعلام قیمت و خرید رسمی'), 'width' => 'half'],
                            'spd_specs'                    => ['type' => 'text', 'label' => self::t('عنوان تب مشخصات فنی'), 'default' => self::t('مشخصات فنی و استانداردها'), 'width' => 'half'],
                            'spd_content'                  => ['type' => 'toggle', 'label' => self::t('نمایش تب توضیحات تکمیلی محصول'), 'default' => 1, 'width' => 'half'],
                            'spd_content_title'            => ['type' => 'text', 'label' => self::t('عنوان بخش توضیحات محصول'), 'default' => self::t('توضیحات و کاربردهای محصول'), 'width' => 'half', 'depends_on' => 'spd_content'],
                            'spd_features'                 => ['type' => 'text', 'label' => self::t('عنوان ویژگی‌های محصول'), 'default' => self::t('ویژگی‌های کلیدی محصول'), 'width' => 'half'],
                            'sp_related_title'             => ['type' => 'text', 'label' => self::t('عنوان بخش محصولات مرتبط و مشابه'), 'default' => self::t('محصولات مرتبط و مشابه'), 'width' => 'half', 'depends_on' => 'spd_related_products_enabled'],
                            'spd_specs_tab_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش تب مشخصات فنی محصول'), 'default' => 1, 'width' => 'half'],
                            'spd_install_tab_enabled'      => ['type' => 'toggle', 'label' => self::t('نمایش تب نصب و نگهداری'), 'default' => 1, 'width' => 'half'],
                            'spd_docs_tab_enabled'         => ['type' => 'toggle', 'label' => self::t('نمایش تب فایل‌ها و کاتالوگ'), 'default' => 1, 'width' => 'half'],
                            'spd_reviews_tab_enabled'      => ['type' => 'toggle', 'label' => self::t('نمایش تب دیدگاه‌ها و نظرات'), 'default' => 1, 'width' => 'half'],
                            'spd_related_projects_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش بخش پروژه‌های مرتبط در تک‌محصول'), 'default' => 1, 'width' => 'half'],
                            'spd_inquiry_modal_enabled'    => ['type' => 'toggle', 'label' => self::t('نمایش مودال استعلام محصول'), 'desc' => self::t('در حالت خاموش، مسیر تماس تلفنی در دسترس می‌ماند.'), 'default' => 1, 'width' => 'half'],
                            'spd_faq_enabled'              => ['type' => 'toggle', 'label' => self::t('نمایش بخش سوالات متداول در تک‌محصول'), 'default' => 1, 'width' => 'half'],
                            'spd_related_products_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش بخش محصولات مشابه در تک‌محصول'), 'default' => 1, 'width' => 'half'],
                            'spd_bento_dock_enabled'       => ['type' => 'toggle', 'label' => self::t('نمایش کارت تضمین‌ها (Bento Dock) در سایدبار محصول'), 'default' => 1, 'width' => 'half'],
                            'sp_related_products_card_style' => [
                                'type'       => 'select',
                                'label'      => self::t('سبک کارت محصولات مشابه در صفحه محصول'),
                                'default'    => 'inherit',
                                'choices'    => self::getCardStyleChoices('product', true),
                                'width'      => 'half',
                                'depends_on' => 'spd_related_products_enabled',
                            ],
                            'sp_projects_card_style' => [
                                'type'       => 'select',
                                'label'      => self::t('سبک کارت پروژه‌های مرتبط در صفحه محصول'),
                                'default'    => 'inherit',
                                'choices'    => self::getCardStyleChoices('project', true),
                                'width'      => 'half',
                                'depends_on' => 'spd_related_projects_enabled',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('تنظیمات صفحه تک‌پروژه (Single Project)'),
                        'fields' => [
                            'spr_btn'                  => ['type' => 'text', 'label' => self::t('متن دکمه استعلام پروژه'), 'default' => self::t('استعلام اجرای پروژه مشابه'), 'width' => 'half'],
                            'spr_specs'                => ['type' => 'text', 'label' => self::t('عنوان جدول مشخصات پروژه'), 'default' => self::t('مشخصات فنی و اجرایی پروژه'), 'width' => 'half'],
                            'spr_lightbox_on'          => ['type' => 'toggle', 'label' => self::t('فعال بودن مدال لایت‌باکس بزرگنمایی تصاویر'), 'default' => 1, 'width' => 'half'],
                            'spr_video_on'             => ['type' => 'toggle', 'label' => self::t('نمایش ویدیوی مستند پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_stats_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش نوار آمار ۴ ستونه پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_gallery_enabled'      => ['type' => 'toggle', 'label' => self::t('نمایش گالری تصاویر پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_specs_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش جدول مشخصات فنی پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_highlights_enabled'   => ['type' => 'toggle', 'label' => self::t('نمایش باکس دستاوردها و ویژگی‌های پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_used_products_enabled'=> ['type' => 'toggle', 'label' => self::t('نمایش بخش محصولات استفاده‌شده در پروژه'), 'default' => 1, 'width' => 'half'],
                            'spr_related_enabled'      => ['type' => 'toggle', 'label' => self::t('نمایش بخش پروژه‌های مرتبط'), 'default' => 1, 'width' => 'half'],
                            'spr_video_title'          => ['type' => 'text', 'label' => self::t('عنوان بخش ویدیوی پروژه'), 'default' => self::t('مستند ویدیویی اجرای پروژه در شب'), 'width' => 'half', 'depends_on' => 'spr_video_on'],
                            'used_products_title'      => ['type' => 'text', 'label' => self::t('عنوان بخش محصولات استفاده شده'), 'default' => self::t('تجهیزات و محصولات استفاده شده در این پروژه'), 'width' => 'half', 'depends_on' => 'spr_used_products_enabled'],
                            'spr_used_products_card_style' => [
                                'type'       => 'select',
                                'label'      => self::t('سبک کارت محصولات استفاده‌شده در صفحه پروژه'),
                                'default'    => 'inherit',
                                'choices'    => self::getCardStyleChoices('product', true),
                                'width'      => 'half',
                                'depends_on' => 'spr_used_products_enabled',
                            ],
                            'spr_related_projects_card_style' => [
                                'type'       => 'select',
                                'label'      => self::t('سبک کارت پروژه‌های مرتبط در صفحه پروژه'),
                                'default'    => 'inherit',
                                'choices'    => self::getCardStyleChoices('project', true),
                                'width'      => 'half',
                                'depends_on' => 'spr_related_enabled',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('تنظیمات صفحه آرشیو پروژه‌ها (Projects Archive)'),
                        'fields' => [
                            'arc_prj_hero_enabled'    => ['type' => 'toggle', 'label' => self::t('نمایش بنر هیرو آرشیو پروژه‌ها'), 'default' => 1, 'width' => 'half'],
                            'arc_prj_filters_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش نوار فیلترها و جستجوی پروژه‌ها'), 'default' => 1, 'width' => 'half'],
                            'arc_prj_eyebrow'         => ['type' => 'text', 'label' => self::t('برچسب بالای هدر آرشیو پروژه‌ها'), 'default' => self::t('کارنامه اجرایی عرفان صنعت'), 'width' => 'half', 'depends_on' => 'arc_prj_hero_enabled'],
                            'arc_prj_title'           => ['type' => 'text', 'label' => self::t('عنوان اصلی صفحه آرشیو پروژه‌ها'), 'default' => self::t('پروژه‌های نورپردازی شهری و صنعتی در سراسر کشور'), 'width' => 'half', 'depends_on' => 'arc_prj_hero_enabled'],
                            'arc_prj_desc'            => ['type' => 'textarea', 'label' => self::t('متن توضیحی سربرگ آرشیو پروژه‌ها'), 'default' => self::t('گزیده‌ای از شاخص‌ترین المان‌های نوری، خورشیدنماها و نورپردازی ابنیه شهری اجرا شده برای شهرداری‌ها و سازمان‌های کشور.'), 'depends_on' => 'arc_prj_hero_enabled'],
                            'arc_prj_image'           => ['type' => 'image', 'label' => self::t('تصویر پس‌زمینه هدر آرشیو پروژه‌ها'), 'default' => '', 'depends_on' => 'arc_prj_hero_enabled'],
                            'arc_prj_cols'            => ['type' => 'select', 'label' => self::t('تعداد ستون‌های گرید پروژه‌ها در دسکتاپ'), 'default' => '3', 'choices' => ['2' => self::t('دو ستونه (بزرگ)'), '3' => self::t('سه ستونه (استاندارد)'), '4' => self::t('چهار ستونه (متراکم)')], 'width' => 'half'],
                            'arc_prj_cta'             => ['type' => 'toggle', 'label' => self::t('نمایش سکشن فراخوان اقدام (CTA) در انتهای آرشیو پروژه‌ها'), 'default' => 1, 'width' => 'half'],
                            'projects_archive_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت پروژه‌ها در آرشیو پروژه‌ها'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'full',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('تنظیمات برگه حساب کاربری (My Account)'),
                        'desc'  => self::t('مدیریت تیتراژ، توضیحات پروفایل، دسترسی‌های سریع و پشتیبانی در میز کار مشتریان.'),
                        'fields' => [
                            'myaccount_title'         => ['type' => 'text', 'label' => self::t('تیتر سربرگ خوش‌آمدگویی'), 'default' => self::t('حساب کاربری'), 'width' => 'half'],
                            'myaccount_desc'          => ['type' => 'text', 'label' => self::t('توضیحات زیر سربرگ حساب کاربری'), 'default' => '', 'width' => 'half'],
                            'myaccount_support_phone' => ['type' => 'text', 'label' => self::t('شماره پشتیبانی سفارشات حساب کاربری'), 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                            'myaccount_support_desc'  => ['type' => 'textarea', 'label' => self::t('متن راهنمای پشتیبانی در سایدبار'), 'default' => self::t('برای پیگیری سفارشات یا دریافت پیش‌فاکتور، با واحد فروش تماس بگیرید.')],
                            'myaccount_inquiry_url'          => ['type' => 'text', 'label' => self::t('لینک دکمه ثبت استعلام جدید'), 'default' => '/contact/', 'width' => 'half'],
                            'myaccount_catalog_url'          => ['type' => 'text', 'label' => self::t('لینک دانلود کاتالوگ جامع در پنل'), 'default' => '/shop/', 'width' => 'half'],
                            'myaccount_default_sales_expert' => [
                                'type'    => 'select',
                                'label'   => self::t('کارشناس فروش پیش‌فرض پنل مشتریان'),
                                'desc'    => self::t('شامل کارشناسان بخش «تماس با ما» و کارشناسان اختصاصی پنل. در صورت اختصاص کارشناس در پروفایل یک کاربر، همان اولویت دارد.'),
                                'default' => '',
                                'choices' => self::getSalesExpertChoices(),
                                'width'   => 'full',
                            ],
                            'myaccount_inq_expert_label'     => ['type' => 'text', 'label' => self::t('تیتر بخش کارشناس مسئول (تب استعلام‌ها)'), 'default' => self::t('کارشناس فروش مسئول'), 'width' => 'half'],
                            'myaccount_inq_phone_label'      => ['type' => 'text', 'label' => self::t('تیتر بخش تلفن تماس (تب استعلام‌ها)'), 'default' => self::t('تلفن مستقیم کارخانه'), 'width' => 'half'],
                            'myaccount_inq_response_label'   => ['type' => 'text', 'label' => self::t('تیتر بخش زمان پاسخگویی (تب استعلام‌ها)'), 'default' => self::t('زمان پاسخگویی و صدور پیش‌فاکتور'), 'width' => 'half'],
                            'myaccount_inq_response_value'   => ['type' => 'text', 'label' => self::t('مقدار پیش‌فرض زمان پاسخگویی (تب استعلام‌ها)'), 'default' => self::t('حداکثر ۳۰ دقیقه کاری'), 'width' => 'half'],
                            'myaccount_sales_experts'        => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارشناسان فروش اختصاصی پنل کاربری (سفارشی)'),
                                'desc'         => self::t('کارشناسان تعریف‌شده در اینجا به همراه شماره تماس اختصاصی، در لیست انتخابگر کارشناس پیش‌فرض و پروفایل هر مشتری در دسترس خواهند بود.'),
                                'button_label' => self::t('افزودن کارشناس اختصاصی جدید'),
                                'fields'       => [
                                    'name'          => ['type' => 'text', 'label' => self::t('نام و نام خانوادگی کارشناس'), 'default' => '', 'width' => 'half'],
                                    'role'          => ['type' => 'text', 'label' => self::t('سمت / عنوان شغلی (اختیاری)'), 'default' => '', 'placeholder' => self::t('مثال: کارشناس فروش'), 'width' => 'half'],
                                    'phone'         => ['type' => 'text', 'label' => self::t('شماره تماس اختصاصی'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                    'response_time' => ['type' => 'text', 'label' => self::t('زمان پاسخگویی اختصاصی (اختیاری)'), 'default' => '', 'placeholder' => self::t('پیش‌فرض: حداکثر ۳۰ دقیقه کاری'), 'width' => 'half'],
                                    'expert_id'     => ['type' => 'text', 'label' => self::t('شناسه یکتا (تولید خودکار)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => self::t('در صورت خالی بودن خودکار ساخته می‌شود'), 'width' => 'full'],
                                ],
                                'default'      => [],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('تنظیمات برگه وبلاگ و آرشیو مقالات (Blog Archive)'),
                        'fields' => [
                            'blog_archive_hero_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش بنر هیرو و اسلایدر وبلاگ'), 'default' => 1, 'width' => 'half'],
                            'blog_archive_cats_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش نوار دسته‌بندی‌های وبلاگ'), 'default' => 1, 'width' => 'half'],
                            'blog_archive_kicker'       => ['type' => 'text', 'label' => self::t('برچسب بالای هیرو وبلاگ'), 'default' => self::t('مجله تخصصی روشنایی و نورپردازی شهری'), 'width' => 'half', 'depends_on' => 'blog_archive_hero_enabled'],
                            'blog_archive_title'        => ['type' => 'text', 'label' => self::t('عنوان اصلی صفحه وبلاگ'), 'default' => self::t('وبلاگ و مقالات تخصصی عرفان صنعت'), 'width' => 'half', 'depends_on' => 'blog_archive_hero_enabled'],
                            'blog_archive_desc'         => ['type' => 'textarea', 'label' => self::t('توضیح زیر عنوان وبلاگ'), 'default' => self::t('تازه‌ترین راهنماهای فنی، استانداردهای نورپردازی شهری و مقالات تخصصی مهندسی روشنایی.'), 'depends_on' => 'blog_archive_hero_enabled'],
                            'post_card_style'           => [
                                'type'    => 'select',
                                'label'   => self::t('سبک پیش‌فرض کارت مقاله (سراسری)'),
                                'desc'    => self::t('سبک پایه کارت‌های مقاله در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.'),
                                'default' => 'classic',
                                'choices' => self::getCardStyleChoices('post', false),
                                'width'   => 'half',
                            ],
                            'blog_archive_card_style'   => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت مقاله در آرشیو وبلاگ و دسته‌بندی‌ها'),
                                'desc'    => self::t('در صورت انتخاب هر سبکی غیر از «ارث‌بری»، بر «سبک پیش‌فرض کارت مقاله (سراسری)» اولویت دارد.'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                            'blog_archive_layout'       => [
                                'type'    => 'select',
                                'label'   => self::t('چیدمان نمایش مقالات در آرشیو وبلاگ و دسته‌بندی‌ها'),
                                'default' => 'grid',
                                'choices' => [
                                    'grid'     => self::t('گرید کارت‌ها (استاندارد)'),
                                    'masonry'  => self::t('ماسونری (Masonry)'),
                                    'magazine' => self::t('مجله‌ای (مقاله اول شاخص + بقیه)'),
                                ],
                                'width'   => 'half',
                            ],
                            'blog_archive_columns'      => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد ستون‌های دسکتاپ در آرشیو وبلاگ'),
                                'default' => '3',
                                'choices' => [
                                    '2' => self::t('۲ ستون'),
                                    '3' => self::t('۳ ستون'),
                                    '4' => self::t('۴ ستون'),
                                ],
                                'width'   => 'half',
                            ],
                            'post_card_show_category'   => ['type' => 'toggle', 'label' => self::t('نمایش برچسب دسته‌بندی روی کارت مقاله'), 'default' => 1, 'width' => 'third'],
                            'post_card_show_date'       => ['type' => 'toggle', 'label' => self::t('نمایش تاریخ انتشار روی کارت مقاله'), 'default' => 1, 'width' => 'third'],
                            'post_card_show_read_time'  => ['type' => 'toggle', 'label' => self::t('نمایش مدت زمان مطالعه روی کارت مقاله'), 'default' => 1, 'width' => 'third'],
                            'post_card_show_excerpt'    => ['type' => 'toggle', 'label' => self::t('نمایش خلاصه متن روی کارت مقاله'), 'default' => 1, 'width' => 'half'],
                            'post_card_show_author'     => ['type' => 'toggle', 'label' => self::t('نمایش نام نویسنده روی کارت مقاله'), 'default' => 1, 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('تنظیمات بخش‌های مقالات تکی (Single Post Sections)'),
                        'fields' => [
                            'single_toc_enabled'            => ['type' => 'toggle', 'label' => self::t('نمایش فهرست سرفصل‌های مقاله (TOC)'), 'default' => 1, 'width' => 'third'],
                            'single_share_enabled'          => ['type' => 'toggle', 'label' => self::t('نمایش دکمه‌های اشتراک‌گذاری مقاله'), 'default' => 1, 'width' => 'third'],
                            'single_related_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش بخش مقالات مرتبط و پیشنهادی'), 'default' => 1, 'width' => 'third'],
                            'single_related_title'          => ['type' => 'text', 'label' => self::t('عنوان بخش مقالات مرتبط'), 'default' => self::t('مقالات مرتبط و پیشنهادی'), 'depends_on' => 'single_related_enabled'],
                            'single_related_post_card_style'=> [
                                'type'       => 'select',
                                'label'      => self::t('سبک کارت مقالات مرتبط در صفحه تک‌نوشته'),
                                'default'    => 'inherit',
                                'choices'    => self::getCardStyleChoices('post', true),
                                'depends_on' => 'single_related_enabled',
                                'width'   => 'full',
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 7. فروشگاه و ووکامرس */
            'woocommerce' => [
                'label' => self::t('فروشگاه و محصولات'),
                'icon'  => 'dashicons-cart',
                'panels' => [
                    [
                        'title' => self::t('برچسب‌ها و دکمه‌های فروشگاهی'),
                        'fields' => [
                            'shop_archive_title' => ['type' => 'text', 'label' => self::t('تیتر بنر فروشگاه'), 'default' => self::t('فروشگاه تجهیزات نورپردازی شهری و صنعتی')],
                            'shop_archive_desc'  => ['type' => 'textarea', 'label' => self::t('توضیحات بنر فروشگاه'), 'default' => self::t('خرید آنلاین انواع ریسه ال‌ای‌دی، پوینت لایت، درختان نوری و کنترلرهای صنعتی با ارسال به سراسر کشور.')],
                            'btn_buy_text'       => ['type' => 'text', 'label' => self::t('متن دکمه خرید آنلاین'), 'default' => self::t('افزودن به سبد خرید'), 'width' => 'half'],
                            'btn_inquiry_text'   => ['type' => 'text', 'label' => self::t('متن دکمه استعلام قیمت و پیش‌فاکتور'), 'default' => self::t('استعلام قیمت و مشاوره رسمی'), 'width' => 'half'],
                            'badge_ip68_text'    => ['type' => 'text', 'label' => self::t('متن برچسب استاندارد ضدآب'), 'default' => self::t('استاندارد عایق IP68'), 'width' => 'half'],
                            'badge_warranty_text'=> ['type' => 'text', 'label' => self::t('متن برچسب گارانتی'), 'default' => self::t('۲۴ ماه گارانتی تعویض'), 'width' => 'half'],
                            'pdf_catalog_text'   => ['type' => 'text', 'label' => self::t('متن دکمه دانلود کاتالوگ محصول'), 'default' => self::t('دانلود کاتالوگ و مشخصات فنی (PDF)'), 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('طراحی و استایل کارت‌های محصول و پروژه (Product & Project Cards)'),
                        'desc'  => self::t('انتخاب سبک پیش‌فرض و سبک اختصاصی کارت‌های محصول و پروژه در فروشگاه، صفحه اصلی، آرشیوها و جستجو.'),
                        'fields' => [
                            'product_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک پیش‌فرض کارت محصول (سراسری)'),
                                'desc'    => self::t('سبک پایه کارت‌های محصول در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.'),
                                'default' => 'style-1',
                                'choices' => self::getCardStyleChoices('product', false),
                                'width'   => 'half',
                            ],
                            'project_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک پیش‌فرض کارت پروژه (سراسری)'),
                                'desc'    => self::t('سبک پایه کارت‌های پروژه در بخش‌هایی که روی «ارث‌بری» تنظیم شده‌اند.'),
                                'default' => 'card-1',
                                'choices' => self::getCardStyleChoices('project', false),
                                'width'   => 'half',
                            ],
                            'shop_archive_product_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت محصول در آرشیو فروشگاه و دسته‌بندی‌ها'),
                                'default' => 'shop',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'archive_search_product_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت محصول در آرشیو عمومی و نتایج جستجو'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('product', true),
                                'width'   => 'half',
                            ],
                            'archive_search_project_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت پروژه در آرشیو عمومی و نتایج جستجو'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('project', true),
                                'width'   => 'half',
                            ],
                            'product_card_badge_buy' => [
                                'type'    => 'text',
                                'label'   => self::t('متن بج کارت محصول قابل خرید'),
                                'desc'    => self::t('نشان وضعیت روی کارت محصولاتی که امکان خرید آنلاین دارند.'),
                                'default' => self::t('خرید آنلاین'),
                                'width'   => 'third',
                            ],
                            'product_card_badge_inquiry' => [
                                'type'    => 'text',
                                'label'   => self::t('متن بج کارت محصول استعلامی'),
                                'desc'    => self::t('نشان وضعیت روی کارت محصولات استعلامی یا کاتالوگی.'),
                                'default' => self::t('استعلام پروژه'),
                                'width'   => 'third',
                            ],
                            'product_card_badge_oos' => [
                                'type'    => 'text',
                                'label'   => self::t('متن بج کارت محصول ناموجود'),
                                'desc'    => self::t('نشان وضعیت روی کارت محصولات ناموجود (در صورت فعال بودن نمایش موجودی).'),
                                'default' => self::t('ناموجود'),
                                'width'   => 'third',
                            ],
                            'archive_search_post_card_style' => [
                                'type'    => 'select',
                                'label'   => self::t('سبک کارت مقاله در آرشیو عمومی و نتایج جستجو'),
                                'default' => 'inherit',
                                'choices' => self::getCardStyleChoices('post', true),
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('هدر و بنر بالای دسته‌بندی محصولات (Category Header)'),
                        'desc'  => self::t('تنظیمات نمایش نوار زیردسته‌ها و دکمه‌های هدر بالای صفحه دسته‌بندی.'),
                        'fields' => [
                            'shop_show_subcategories' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش نوار زیردسته‌ها'),
                                'desc'    => self::t('در صورتی که دسته‌بندی دارای زیرشاخه باشد، نوار زیردسته‌ها با تعداد کالاها نمایش داده شود.'),
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_show_inquiry_btn' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش دکمه استعلام قیمت پروژه'),
                                'desc'    => self::t('نمایش دکمه تماس و استعلام سریع قیمت پروژه‌ای در کارت هدر.'),
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_inquiry_btn_text' => [
                                'type'       => 'text',
                                'label'      => self::t('متن دکمه استعلام قیمت'),
                                'default'    => self::t('استعلام قیمت'),
                                'width'      => 'half',
                                'depends_on' => 'shop_show_inquiry_btn',
                            ],
                            'shop_hero_enabled' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش بخش هیرو و بنر بالای فروشگاه'),
                                'desc'    => self::t('در صورت غیرفعال کردن، بنر هدر بالای صفحه دسته‌بندی و فروشگاه نمایش داده نمی‌شود.'),
                                'default' => '1',
                                'width'   => 'half',
                            ],
                            'shop_hero_show_status' => [
                                'type'       => 'toggle',
                                'label'      => self::t('نمایش نشان «محصول موجود و آماده تحویل» در هیرو فروشگاه'),
                                'desc'       => self::t('نمایش یا عدم نمایش برچسب تعداد محصولات موجود و آماده تحویل در بالای بخش هیرو فروشگاه و دسته‌بندی‌ها.'),
                                'default'    => 0,
                                'width'      => 'half',
                                'depends_on' => 'shop_hero_enabled',
                            ],
                            'shop_hero_image' => [
                                'type'       => 'image',
                                'label'      => self::t('تصویر پیش‌فرض بنر هدر فروشگاه'),
                                'desc'       => self::t('در صورتی که دسته‌بندی تصویر اختصاصی نداشته باشد، این تصویر نمایش داده می‌شود.'),
                                'default'    => '',
                                'width'      => 'half',
                                'depends_on' => 'shop_hero_enabled',
                            ],
                            'shop_show_catalog_btn' => [
                                'type'       => 'toggle',
                                'label'      => self::t('نمایش دکمه دانلود کاتالوگ در کارت هیرو فروشگاه'),
                                'desc'       => self::t('نمایش دکمه دریافت فایل PDF کاتالوگ در پایین اسلایدر هدر فروشگاه.'),
                                'default'    => '1',
                                'width'      => 'half',
                                'depends_on' => 'shop_hero_enabled',
                            ],
                            'shop_hero_slider_speed' => [
                                'type'       => 'range',
                                'label'      => self::t('زمان تغییر خودکار اسلایدر هیرو فروشگاه'),
                                'desc'       => self::t('مدت زمان مکث روی هر اسلاید بر حسب میلی‌ثانیه (مثلاً ۴۰۰۰ یعنی ۴ ثانیه).'),
                                'unit'       => 'ms',
                                'default'    => 4000,
                                'min'        => 1500,
                                'max'        => 15000,
                                'step'       => 500,
                                'width'      => 'half',
                                'depends_on' => 'shop_hero_enabled',
                            ],
                            'shop_catalog_btn_text' => [
                                'type'       => 'text',
                                'label'      => self::t('متن دکمه دانلود کاتالوگ فروشگاه'),
                                'default'    => self::t('دانلود کاتالوگ'),
                                'width'      => 'half',
                                'depends_on' => ['shop_hero_enabled', 'shop_show_catalog_btn'],
                            ],
                            'shop_catalog_file_url' => [
                                'type'        => 'text',
                                'label'       => self::t('لینک دانلود فایل کاتالوگ فروشگاه (PDF)'),
                                'desc'        => self::t('لینک مستقیم فایل PDF کاتالوگ. در صورت خالی ماندن، لینک کاتالوگ صفحه اصلی استفاده می‌شود.'),
                                'default'     => '',
                                'dir'         => 'ltr',
                                'placeholder' => 'https://example.com/catalog.pdf',
                                'width'       => 'full',
                                'depends_on'  => ['shop_hero_enabled', 'shop_show_catalog_btn'],
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_pricing',
                        'title' => self::t('قیمت‌گذاری، تخفیف و حالت کاتالوگ'),
                        'icon'  => 'dashicons-tag',
                        'desc'  => self::t('مدیریت نمایش قیمت محصولات متغیر، حالت کاتالوگ (بدون خرید آنلاین)، مخفی‌سازی قیمت و نشان تخفیف.'),
                        'fields' => [
                            'shop_short_variable_price' => [
                                'type'    => 'toggle',
                                'label'   => self::t('کوتاه کردن قیمت بازه‌ای محصولات متغیر'),
                                'desc'    => self::t('به جای نمایش بازه «کمترین تا بیشترین» قیمت، فقط کمترین قیمت محصول متغیر نمایش داده شود.'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_variable_price_prefix' => [
                                'type'       => 'text',
                                'label'      => self::t('پیشوند قیمت کوتاه‌شده محصولات متغیر'),
                                'desc'       => self::t('مثلاً «از » یا «شروع قیمت از » (فقط هنگام فعال بودن گزینه کوتاه کردن قیمت استفاده می‌شود).'),
                                'default'    => self::t('از '),
                                'width'      => 'half',
                                'depends_on' => 'shop_short_variable_price',
                            ],
                            'shop_catalog_mode' => [
                                'type'    => 'toggle',
                                'label'   => self::t('حالت کاتالوگ (غیرفعال‌سازی خرید آنلاین)'),
                                'desc'    => self::t('دکمه‌های خرید و افزودن به سبد خرید در کل فروشگاه غیرفعال شده و همه محصولات به حالت استعلام پروژه تبدیل می‌شوند.'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_hide_prices' => [
                                'type'    => 'toggle',
                                'label'   => self::t('مخفی کردن قیمت همه محصولات'),
                                'desc'    => self::t('قیمت تمام کالاها مخفی شده و متن جایگزین زیر نمایش داده می‌شود.'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_hide_price_text' => [
                                'type'       => 'text',
                                'label'      => self::t('متن جایگزین هنگام مخفی بودن قیمت'),
                                'default'    => self::t('تماس برای قیمت'),
                                'width'      => 'half',
                                'depends_on' => 'shop_hide_prices',
                            ],
                            'shop_show_discount_badge' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش برچسب درصد تخفیف روی کارت محصول'),
                                'desc'    => self::t('درصد تخفیف واقعی محصولات ساده و متغیر به‌صورت خودکار محاسبه و روی کارت نمایش داده می‌شود.'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_query',
                        'title' => self::t('موجودی، کوئری و مرتب‌سازی فروشگاه'),
                        'icon'  => 'dashicons-sort',
                        'desc'  => self::t('تنظیمات تعداد کالا در هر صفحه، مرتب‌سازی پیش‌فرض و مدیریت نمایش کالاهای ناموجود.'),
                        'fields' => [
                            'shop_per_page' => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد محصولات در هر صفحه فروشگاه'),
                                'default' => '9',
                                'choices' => [
                                    '6'  => self::t('۶ محصول'),
                                    '9'  => self::t('۹ محصول (پیشنهادی)'),
                                    '12' => self::t('۱۲ محصول'),
                                    '15' => self::t('۱۵ محصول'),
                                    '18' => self::t('۱۸ محصول'),
                                    '24' => self::t('۲۴ محصول'),
                                ],
                                'width'   => 'half',
                            ],
                            'shop_default_orderby' => [
                                'type'    => 'select',
                                'label'   => self::t('مرتب‌سازی پیش‌فرض محصولات فروشگاه'),
                                'default' => 'menu_order',
                                'choices' => [
                                    'menu_order' => self::t('پیش‌فرض کارخانه'),
                                    'date'       => self::t('جدیدترین محصولات'),
                                    'price'      => self::t('ارزان‌ترین'),
                                    'price-desc' => self::t('گران‌ترین'),
                                    'popularity' => self::t('پرفروش‌ترین'),
                                ],
                                'width'   => 'half',
                            ],
                            'shop_hide_out_of_stock' => [
                                'type'    => 'toggle',
                                'label'   => self::t('مخفی کردن محصولات ناموجود'),
                                'desc'    => self::t('کالاهای ناموجود به‌طور خودکار از لیست صفحه فروشگاه و دسته‌بندی‌ها حذف می‌شوند.'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_out_of_stock_last' => [
                                'type'    => 'toggle',
                                'label'   => self::t('انتقال خودکار محصولات ناموجود به انتهای لیست'),
                                'desc'    => self::t('کالاهای موجود همیشه بالاتر از محصولات ناموجود نمایش داده می‌شوند.'),
                                'default' => 0,
                                'width'   => 'half',
                            ],
                            'shop_out_of_stock_badge' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش نشان «ناموجود» و کمرنگ کردن کارت'),
                                'desc'    => self::t('روی کالاهای بدون موجودی نشان «ناموجود» نمایش داده شده و تصویر کارت کمی کمرنگ می‌شود.'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'id'    => 'shop_layout_cards',
                        'title' => self::t('چیدمان آرشیو، سایدبار و اجزای کارت محصول'),
                        'icon'  => 'dashicons-layout',
                        'desc'  => self::t('کنترل تعداد ستون‌ها، موقعیت سایدبار، نمایش اجزای کارت محصول و بخش‌های پایینی فروشگاه.'),
                        'fields' => [
                            'shop_grid_cols' => [
                                'type'    => 'select',
                                'label'   => self::t('تعداد ستون‌های گرید محصولات در دسکتاپ'),
                                'default' => '3',
                                'choices' => [
                                    '2' => self::t('۲ ستونه (بزرگ)'),
                                    '3' => self::t('۳ ستونه (استاندارد)'),
                                    '4' => self::t('۴ ستونه (متراکم)'),
                                ],
                                'width'   => 'half',
                            ],
                            'shop_sidebar_mode' => [
                                'type'    => 'select',
                                'label'   => self::t('موقعیت و نمایش سایدبار فیلترها'),
                                'default' => 'right',
                                'choices' => [
                                    'right'  => self::t('نمایش در سمت راست (پیش‌فرض)'),
                                    'left'   => self::t('نمایش در سمت چپ'),
                                    'hidden' => self::t('مخفی (تمام عرض بدون سایدبار)'),
                                ],
                                'width'   => 'half',
                            ],
                            'shop_hide_empty_cats' => [
                                'type'    => 'toggle',
                                'label'   => self::t('مخفی کردن دسته‌بندی‌های خالی در سایدبار'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_show_seo_guide' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش مقاله راهنمای خرید و سوالات متداول پایین فروشگاه'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_show_contact_cta' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش باکس مشاوره و تماس مستقیم کارخانه در انتهای فروشگاه'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_sku' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش کد محصول (SKU) روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_rating' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش امتیاز ستاره‌ای روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_views' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش تعداد بازدید روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_excerpt' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش توضیحات کوتاه روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_ip' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش نشان درجه حفاظت (IP) روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'shop_card_show_moq' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش برچسب حداقل سفارش (MOQ) روی کارت'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 8. برگه‌های داخلی */
            'pages' => [
                'label' => self::t('برگه‌های داخلی'),
                'icon'  => 'dashicons-admin-page',
                'panels' => [
                    [
                        'id'    => 'page_urls',
                        'title' => self::t('تنظیم آدرس صفحات داخلی'),
                        'icon'  => 'dashicons-admin-links',
                        'desc'  => self::t('تنظیم و سفارشی‌سازی آدرس (نامک یا پیوند یکتا) تمامی صفحات اصلی، برگه‌های الگو و آرشیوهای سایت. وضعیت اتصال قالب و انتشار هر برگه به صورت خودکار بررسی و اعتبارسنجی می‌شود.'),
                        'fields' => [
                            'page_url_contact' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه تماس با ما (Contact Us)'),
                                'desc'              => self::t('الگوی اختصاصی: Contact Page (page-templates/contact.php)'),
                                'default'           => '/contact/',
                                'placeholder'       => '/contact/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/contact.php',
                                'target_title'      => self::t('تماس با ما'),
                                'target_page_title' => self::t('تماس با ما'),
                                'fallback_slugs'    => ['contact', 'contact-us', 'تماس-با-ما'],
                                'width'             => 'half',
                            ],
                            'page_url_about' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه درباره ما (About Us)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه درباره ما (page-templates/page-about.php)'),
                                'default'           => '/about/',
                                'placeholder'       => '/about/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-about.php',
                                'target_title'      => self::t('درباره شرکت عرفان صنعت'),
                                'target_page_title' => self::t('درباره شرکت عرفان صنعت'),
                                'fallback_slugs'    => ['about', 'about-us', 'درباره-ما'],
                                'width'             => 'half',
                            ],
                            'page_url_projects' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس آرشیو پروژه‌ها (Projects Archive)'),
                                'desc'              => self::t('آرشیو پست‌تایپ پروژه‌های نورپردازی شهری و صنعتی (projects)'),
                                'default'           => '/projects/',
                                'placeholder'       => '/projects/',
                                'target_type'       => 'archive',
                                'target_post_type'  => 'projects',
                                'target_title'      => self::t('پروژه‌ها'),
                                'target_page_title' => self::t('پروژه‌ها'),
                                'fallback_slugs'    => ['projects'],
                                'width'             => 'half',
                            ],
                            'page_url_shop' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس فروشگاه و محصولات (Shop)'),
                                'desc'              => self::t('برگه اصلی فروشگاه ووکامرس (محصولات و تجهیزات روشنایی)'),
                                'default'           => '/shop/',
                                'placeholder'       => '/shop/',
                                'target_type'       => 'shop',
                                'target_title'      => self::t('فروشگاه'),
                                'target_page_title' => self::t('فروشگاه'),
                                'fallback_slugs'    => ['shop', 'products'],
                                'width'             => 'half',
                            ],
                            'page_url_blog' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس وبلاگ و مقالات (Blog)'),
                                'desc'              => self::t('برگه مقالات و نوشته‌های وردپرس (page_for_posts)'),
                                'default'           => '/blog/',
                                'placeholder'       => '/blog/',
                                'target_type'       => 'blog',
                                'target_title'      => self::t('وبلاگ'),
                                'target_page_title' => self::t('وبلاگ'),
                                'fallback_slugs'    => ['blog', 'articles', 'news'],
                                'width'             => 'half',
                            ],
                            'page_url_services' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه خدمات و راهکارها (Services)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه خدمات و راهکارها (page-templates/page-services.php)'),
                                'default'           => '/services/',
                                'placeholder'       => '/services/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-services.php',
                                'target_title'      => self::t('خدمات و راهکارهای روشنایی'),
                                'target_page_title' => self::t('خدمات و راهکارهای روشنایی'),
                                'fallback_slugs'    => ['services', 'our-services', self::t('خدمات')],
                                'width'             => 'half',
                            ],
                            'page_url_warranty' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه شرایط گارانتی (Warranty)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه شرایط گارانتی (page-templates/page-warranty.php)'),
                                'default'           => '/refund_returns/',
                                'placeholder'       => '/refund_returns/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-warranty.php',
                                'target_title'      => self::t('شرایط گارانتی و خدمات پس از فروش'),
                                'target_page_title' => self::t('شرایط گارانتی و خدمات پس از فروش'),
                                'fallback_slugs'    => ['refund_returns', 'warranty', 'guarantee', self::t('گارانتی')],
                                'width'             => 'half',
                            ],
                            'page_url_recruitment' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه فرصت‌های شغلی و استخدام (Recruitment)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه فرصت‌های شغلی و استخدام (page-templates/page-recruitment.php)'),
                                'default'           => '/recruitment/',
                                'placeholder'       => '/recruitment/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-recruitment.php',
                                'target_title'      => self::t('فرصت‌های شغلی و استخدام'),
                                'target_page_title' => self::t('فرصت‌های شغلی و استخدام'),
                                'fallback_slugs'    => ['recruitment', 'careers', 'jobs', self::t('استخدام')],
                                'width'             => 'half',
                            ],
                            'page_url_faq' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه سوالات متداول (FAQ)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه سوالات متداول (page-templates/page-faq.php)'),
                                'default'           => '/faq/',
                                'placeholder'       => '/faq/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-faq.php',
                                'target_title'      => self::t('سوالات متداول'),
                                'target_page_title' => self::t('سوالات متداول'),
                                'fallback_slugs'    => ['faq', 'questions', 'سوالات-متداول'],
                                'width'             => 'half',
                            ],
                            'page_url_licenses' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس برگه مجوزها و افتخارات (Licenses & Honors)'),
                                'desc'              => self::t('الگوی اختصاصی: برگه مجوزها و افتخارات (page-templates/page-licenses.php)'),
                                'default'           => '/licenses-and-honors/',
                                'placeholder'       => '/licenses-and-honors/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-licenses.php',
                                'target_title'      => self::t('مجوزها و افتخارات'),
                                'target_page_title' => self::t('مجوزها و افتخارات'),
                                'fallback_slugs'    => ['licenses-and-honors', 'licenses', 'honors', 'مجوزها-و-افتخارات'],
                                'width'             => 'half',
                            ],
                            'page_url_arya' => [
                                'type'              => 'page_url',
                                'label'             => self::t('آدرس لندینگ درب‌بازکن آریا (Arya Landing)'),
                                'desc'              => self::t('الگوی اختصاصی: لندینگ درب‌بازکن آریا (page-templates/page-landing-arya.php)'),
                                'default'           => '/arya/',
                                'placeholder'       => '/arya/',
                                'target_type'       => 'template',
                                'target_template'   => 'page-templates/page-landing-arya.php',
                                'target_title'      => self::t('درب‌بازکن کارتی و ریموتی آریا'),
                                'target_page_title' => self::t('درب‌بازکن کارتی و ریموتی آریا'),
                                'fallback_slugs'    => ['arya', 'landing-arya', 'arya-opener', self::t('آریا')],
                                'width'             => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('برگه تماس با ما (Contact Us)'),
                        'fields' => [
                            'contact_sections_order'      => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه تماس با ما'),
                                'default' => 'hero,features,channels,form-info,sales-team,map',
                                'choices' => [
                                    'hero'       => self::t('۱. بخش هیرو، دکمه‌های تماس و نوار آمار'),
                                    'features'   => self::t('۲. کارت‌های مزایا و تضمین‌های بالای صفحه تماس'),
                                    'channels'   => self::t('۳. ۴ کارت راه‌های ارتباطی (تلفن، ایمیل، ساعات کاری، آدرس)'),
                                    'form-info'  => self::t('۴. فرم مشاوره رایگان، تصویر کارخانه و باکس طراحی روشنایی'),
                                    'sales-team' => self::t('۵. کارشناسان و تیم مهندسی فروش (کارت‌های پرسنلی)'),
                                    'map'        => self::t('۶. نقشه تعاملی موقعیت کارخانه'),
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
                            'contact_hero_badge'          => ['type' => 'text', 'label' => self::t('نشان بالای تیتر هیرو'), 'default' => self::t('مشاوره و استعلام قیمت رایگان'), 'width' => 'half'],
                            'contact_hero_title'          => ['type' => 'text', 'label' => self::t('تیتر بالای صفحه تماس'), 'default' => self::t('تماس با ما؛ پاسخگوی شما هستیم'), 'width' => 'half'],
                            'contact_hero_desc'           => ['type' => 'textarea', 'label' => self::t('شرح صفحه تماس'), 'default' => self::t('راه‌های ارتباط و ثبت سفارش در شرکت دانش‌بنیان عرفان صنعت اصفهان؛ مشاوره رایگان، استعلام قیمت روز و راهنمایی کامل نصب و اجرا')],
                            'contact_hero_image'          => ['type' => 'image', 'label' => self::t('تصویر شاخص هیرو تماس'), 'default' => 'images/light-sphere.jpg', 'width' => 'half'],
                            'contact_factory_image'       => ['type' => 'image', 'label' => self::t('تصویر کارت کارخانه'), 'default' => 'images/factory.jpg', 'width' => 'half'],
                            'contact_channels_title'      => ['type' => 'text', 'label' => self::t('عنوان بخش راه‌های ارتباطی (۴ کارت)'), 'default' => self::t('راه‌های ارتباطی سریع و مستقیم'), 'width' => 'half'],
                            'contact_channels_desc'       => ['type' => 'text', 'label' => self::t('توضیح کوتاه بخش راه‌های ارتباطی'), 'default' => self::t('پاسخگویی مستقیم کارشناسان فروش، پشتیبانی فنی و هماهنگی بازدید از کارخانه'), 'width' => 'half'],
                            'contact_stats'               => [
                                'type'         => 'repeater',
                                'label'        => self::t('نوار آمار پایین هیرو (۴ ستون)'),
                                'button_label' => self::t('افزودن آمار جدید'),
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => self::t('مقدار / عدد'), 'default' => '۱۰', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => self::t('عنوان زیر عدد'), 'default' => self::t('خط ویژه پاسخگویی'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۱۰', 'label' => self::t('خط ویژه پاسخگویی')],
                                    ['value' => '۲۸۹+', 'label' => self::t('مشتری فعال')],
                                    ['value' => '۲۴', 'label' => self::t('ماه گارانتی')],
                                    ['value' => self::t('رایگان'), 'label' => self::t('مشاوره تخصصی')],
                                ],
                            ],
                            'contact_features'            => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های مزایا و تضمین‌های بالای صفحه تماس'),
                                'button_label' => self::t('افزودن کارت مزیت جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان مزیت'), 'default' => self::t('گارانتی ۲۴ ماهه طلایی'), 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => self::t('توضیحات کوتاه'), 'default' => self::t('ضمانت تعویض و خدمات رسمی کارخانه'), 'width' => 'half'],
                                    'icon'  => ['type' => 'text', 'label' => self::t('نام یا کلاس آیکون'), 'default' => 'shield-check', 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['title' => self::t('گارانتی ۲۴ ماهه طلایی'), 'desc' => self::t('ضمانت تعویض و خدمات رسمی کارخانه'), 'icon' => 'shield-check'],
                                    ['title' => self::t('ارسال سریع به سراسر کشور'), 'desc' => self::t('تحویل باربری و اکسپرس پروژه‌ای'), 'icon' => 'truck'],
                                    ['title' => self::t('پشتیبانی فنی و مهندسی'), 'desc' => self::t('مشاوره تخصصی روشنایی و طراحی'), 'icon' => 'headset'],
                                    ['title' => self::t('مشاوره رایگان پیش از خرید'), 'desc' => self::t('محاسبه لوکس نوری و بهینه‌سازی بودجه'), 'icon' => 'calculator'],
                                ],
                            ],
                            'contact_sales_team_title'    => ['type' => 'text', 'label' => self::t('تیتر بخش کارشناسان فروش'), 'default' => self::t('کارشناسان و تیم مهندسی فروش'), 'width' => 'half'],
                            'contact_sales_team_desc'     => ['type' => 'textarea', 'label' => self::t('توضیحات بخش کارشناسان فروش'), 'default' => self::t('ارتباط مستقیم با کارشناسان فروش جهت استعلام قیمت، مشاوره فنی و پیگیری پروژه‌ها')],
                            'contact_sales_team'          => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست کارشناسان و نیروهای فروش (کارت‌های پرسنلی)'),
                                'button_label' => self::t('افزودن کارشناس فروش جدید'),
                                'fields'       => [
                                    'name'     => ['type' => 'text', 'label' => self::t('نام و نام خانوادگی'), 'default' => self::t('آقای مرتضی کامرانی'), 'width' => 'half'],
                                    'role'     => ['type' => 'text', 'label' => self::t('سمت شغلی / سازمانی'), 'default' => self::t('پشتیبانی فروش'), 'width' => 'half'],
                                    'phone'    => ['type' => 'text', 'label' => self::t('شماره تماس مستقیم (موبایل)'), 'default' => '09139330097', 'width' => 'half'],
                                    'avatar'   => ['type' => 'image', 'label' => self::t('تصویر پرسنلی / آواتار'), 'default' => 'assets/images/team/kamrani.jpg', 'width' => 'half'],
                                    'whatsapp' => ['type' => 'text', 'label' => self::t('شماره یا لینک پیام‌رسان (اختیاری)'), 'default' => '09139330097', 'width' => 'half'],
                                ],
                                'default'      => class_exists(SalesExpertManager::class) ? SalesExpertManager::defaultContactTeam() : [],
                            ],
                            'contact_form_badge'          => ['type' => 'text', 'label' => self::t('نشان بالای فرم'), 'default' => self::t('فرم درخواست مشاوره رایگان'), 'width' => 'half'],
                            'contact_form_title'          => ['type' => 'text', 'label' => self::t('تیتر فرم مشاوره و استعلام'), 'default' => self::t('فرم درخواست مشاوره رایگان'), 'width' => 'half'],
                            'contact_form_desc'           => ['type' => 'textarea', 'label' => self::t('توضیحات فرم'), 'default' => self::t('اطلاعات پروژه خود را ثبت کنید؛ کارشناسان ما در سریع‌ترین زمان با شما تماس می‌گیرند. اگر طرح خاص و موردنظر خودتان را دارید، می‌توانیم آن را به صورت کامل پیاده‌سازی کنیم.')],
                            'contact_faq_title'           => ['type' => 'text', 'label' => self::t('عنوان باکس راهنمای طراحی روشنایی'), 'default' => self::t('آیا خدمات طراحی روشنایی هم ارائه می‌دهید؟')],
                            'contact_faq_desc'            => ['type' => 'textarea', 'label' => self::t('متن باکس راهنمای طراحی روشنایی'), 'default' => self::t('بله، تیم متخصص ما خدمات طراحی روشنایی را برای پروژه‌های مختلف شهری، تجاری و صنعتی ارائه می‌دهد. ما با در نظر گرفتن نیازهای شما و اصول طراحی روشنایی، بهترین راهکارها را پیشنهاد می‌دهیم. البته اگر شما خود نیز طرحی خاص و موردنظرتان را دارید، می‌توانیم به صورت کامل آن طرح را پیاده‌سازی کنیم.')],
                            'contact_phone_sales'         => ['type' => 'text', 'label' => self::t('تلفن دفتر فروش (۱۰ خط ویژه)'), 'default' => '۰۳۱-۹۱۰۹۱۰۱۱', 'width' => 'half'],
                            'contact_phone_factory'       => ['type' => 'text', 'label' => self::t('تلفن ثابت کارخانه و دفتر'), 'default' => '۰۳۱-۳۳۸۰۱۰۰۰', 'width' => 'half'],
                            'contact_phone_support'       => ['type' => 'text', 'label' => self::t('شماره پشتیبانی گارانتی'), 'default' => '۰۹۱۳۰۵۵۹۰۲۶', 'width' => 'half'],
                            'email_contact'               => ['type' => 'text', 'label' => self::t('پست الکترونیکی سازمانی'), 'default' => 'info@erfansanat.com', 'width' => 'half'],
                            'contact_address_office'      => ['type' => 'textarea', 'label' => self::t('نشانی دفتر مرکزی و بازرگانی'), 'default' => self::t('اصفهان، خیابان فردوسی، ساختمان اداری عرفان صنعت، طبقه دوم')],
                            'address_office'              => ['type' => 'textarea', 'label' => self::t('نشانی دفتر مرکزی (سازگاری)'), 'default' => self::t('اصفهان، خیابان فردوسی، ساختمان اداری عرفان صنعت')],
                            'contact_address_factory'     => ['type' => 'textarea', 'label' => self::t('نشانی کارخانه و خط تولید'), 'default' => self::t('خمینی‌شهر، شهرک صنعتی برق و الکترونیک')],
                            'address_factory'             => ['type' => 'textarea', 'label' => self::t('نشانی کارخانه (سازگاری)'), 'default' => self::t('اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹')],
                            'contact_working_hours'       => ['type' => 'text', 'label' => self::t('ساعات کاری رسمی'), 'default' => self::t('۷ صبح تا ۴:۳۰ بعدازظهر'), 'width' => 'half'],
                            'contact_working_hours_shift' => ['type' => 'text', 'label' => self::t('روزهای کاری و پشتیبانی'), 'default' => self::t('شنبه تا پنجشنبه'), 'width' => 'half'],
                            'contact_map_iframe'          => [
                                'type'    => 'code',
                                'label'   => self::t('کد آی‌فریم نقشه تعاملی (گوگل مپ / نشان / بلد)'),
                                'default' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d107474.34752538965!2d51.58319688461775!3d32.66228308477023!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3fbc35fe8c326799%3A0x729729d71c16fb38!2sIsfahan%2C%20Isfahan%20Province%2C%20Iran!5e0!3m2!1sen!2s!4v1700000000000!5m2!1sen!2s" width="100%" height="320" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('برگه فرصت‌های شغلی و استخدام (Recruitment)'),
                        'fields' => [
                            'recruit_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه استخدام'),
                                'default' => 'hero,jobs,form',
                                'choices' => [
                                    'hero' => self::t('۱. هدر و مزایای همکاری'),
                                    'jobs' => self::t('۲. فهرست موقعیت‌های شغلی باز'),
                                    'form' => self::t('۳. فرم ارسال رزومه و درخواست همکاری'),
                                ],
                                'toggles' => [
                                    'hero' => 'recruit_hero_enabled',
                                    'jobs' => 'recruit_jobs_enabled',
                                    'form' => 'recruit_form_enabled',
                                ],
                            ],
                            'recruit_title'       => ['type' => 'text', 'label' => self::t('تیتر برگه استخدام'), 'default' => self::t('پیوستن به تیم مهندسی و بازرگانی عرفان صنعت')],
                            'recruit_desc'        => ['type' => 'textarea', 'label' => self::t('توضیحات استخدام'), 'default' => self::t('ما مشتاق همکاری با متخصصان خلاق در زمینه الکترونیک، فروش و کنترل کیفیت هستیم.')],
                            'recruit_perk1'       => ['type' => 'text', 'label' => self::t('مزیت شغلی ۱'), 'default' => self::t('بیمه تامین اجتماعی، بیمه تکمیلی و مزایای رفاهی')],
                            'recruit_perk2'       => ['type' => 'text', 'label' => self::t('مزیت شغلی ۲'), 'default' => self::t('محیط پویا، دانش‌بنیان و امکان ارتقای شغلی')],
                            'recruit_perk3'       => ['type' => 'text', 'label' => self::t('مزیت شغلی ۳'), 'default' => self::t('حقوق منظم و پاداش مبتنی بر عملکرد')],
                            'recruit_jobs'        => [
                                'type'         => 'repeater',
                                'label'        => self::t('موقعیت‌های شغلی باز (نمایش آکاردئونی)'),
                                'desc'         => self::t('برای هر فرصت شغلی می‌توانید توضیحات کامل، شرح وظایف، شرایط احراز، سابقه کار، محل فعالیت و مزایا را تعریف کنید. در فیلدهای چندخطی هر مورد را در یک خط جداگانه بنویسید.'),
                                'button_label' => self::t('افزودن موقعیت شغلی'),
                                'fields'       => [
                                    'title'            => ['type' => 'text', 'label' => self::t('عنوان شغل'), 'default' => self::t('کارشناس فنی و مونتاژ الکترونیک'), 'width' => 'half'],
                                    'dept'             => ['type' => 'text', 'label' => self::t('واحد سازمانی'), 'default' => self::t('خط تولید و فنی'), 'width' => 'half'],
                                    'type'             => ['type' => 'text', 'label' => self::t('نوع همکاری'), 'default' => self::t('تمام وقت'), 'width' => 'half'],
                                    'location'         => ['type' => 'text', 'label' => self::t('محل کار / شهر'), 'default' => self::t('اصفهان'), 'width' => 'half'],
                                    'experience'       => ['type' => 'text', 'label' => self::t('سابقه کار مورد نیاز'), 'default' => self::t('حداقل ۲ سال سابقه مرتبط'), 'width' => 'half'],
                                    'salary'           => ['type' => 'text', 'label' => self::t('حقوق و مزایا'), 'default' => self::t('توافقی + بیمه تکمیلی و پاداش'), 'width' => 'half'],
                                    'desc'             => ['type' => 'textarea', 'label' => self::t('معرفی و توضیحات موقعیت شغلی'), 'default' => self::t('آشنایی با لحیم‌کاری قطعات الکترونیکی، تست و عایق‌کاری ریسه‌ها و باکس‌های کنترل LED.')],
                                    'responsibilities' => ['type' => 'textarea', 'label' => self::t('شرح وظایف کلیدی (هر مورد در یک خط)'), 'default' => ''],
                                    'requirements'     => ['type' => 'textarea', 'label' => self::t('شرایط احراز و مهارت‌های مورد نیاز (هر مورد در یک خط)'), 'default' => ''],
                                    'benefits'         => ['type' => 'textarea', 'label' => self::t('مزایا و تسهیلات جایگاه (هر مورد در یک خط — اختیاری)'), 'default' => ''],
                                ],
                                'default'      => [
                                    [
                                        'title'            => self::t('کارشناس فنی و مونتاژ الکترونیک'),
                                        'dept'             => self::t('خط تولید و فنی'),
                                        'type'             => self::t('تمام وقت'),
                                        'location'         => self::t('اصفهان — شهرک صنعتی برق و الکترونیک'),
                                        'experience'       => self::t('حداقل ۱ سال سابقه فنی'),
                                        'salary'           => self::t('حقوق ثابت + پاداش تولید + بیمه تکمیلی'),
                                        'desc'             => self::t('همکاری در خط تولید و مونتاژ بردهای الکترونیکی، تست عایق‌بندی IP68 و آماده‌سازی تجهیزات نورپردازی شهری.'),
                                        'responsibilities' => self::t("مونتاژ و لحیم‌کاری قطعات SMD و DIP روی بردهای کنترل نوری\nانجام تست‌های الکتریکی، عایق رطوبت IP68 و کنترل کیفیت پیش از بسته‌بندی\nمستندسازی گزارش‌های تست خط تولید و همکاری با واحد R&D"),
                                        'requirements'     => self::t("آشنایی با قطعات الکترونیکی، مولتی‌متر و نقشه‌خوانی مدار\nدقت بالا، روحیه کار تیمی و تعهد به زمان‌بندی تولید\nمدرک کاردانی یا کارشناسی الکترونیک/برق (یا تجربه عملی مرتبط)"),
                                        'benefits'         => self::t("بیمه تامین اجتماعی از روز اول و بیمه تکمیلی\nسرویس ایاب‌وذهاب و ناهار کارخانه"),
                                    ],
                                    [
                                        'title'            => self::t('کارشناس فروش و ارتباط با شهرداری‌ها'),
                                        'dept'             => self::t('واحد بازرگانی'),
                                        'type'             => self::t('تمام وقت'),
                                        'location'         => self::t('اصفهان — دفتر مرکزی'),
                                        'experience'       => self::t('حداقل ۲ سال سابقه فروش B2B'),
                                        'salary'           => self::t('حقوق ثابت + پورسانت فروش سازمانی'),
                                        'desc'             => self::t('پیگیری مناقصات سامانه ستاد، ارائه مشاوره فنی-بازرگانی به شهرداری‌ها و پیمانکاران پروژه‌های نورپردازی شهری.'),
                                        'responsibilities' => self::t("شناسایی و پیگیری مناقصات و استعلام‌های شهرداری‌ها در سامانه ستاد\nتهیه پیش‌فاکتور، کاتالوگ فنی و پیگیری سفارش تا مرحله تحویل\nارتباط مستمر با مشتریان سازمانی و توسعه شبکه همکاران استانی"),
                                        'requirements'     => self::t("روابط عمومی قوی و فن بیان حرفه‌ای در مذاکرات B2B\nآشنایی با سامانه تدارکات الکترونیکی دولت (ستاد) و نرم‌افزار CRM\nتوانایی پیگیری هم‌زمان چند پرونده پروژه‌ای"),
                                        'benefits'         => self::t("پورسانت شفاف بدون سقف بر اساس فروش\nآموزش تخصصی محصولات نورپردازی شهری"),
                                    ],
                                    [
                                        'title'            => self::t('اپراتور تولید و قالب‌سازی'),
                                        'dept'             => self::t('واحد تولید'),
                                        'type'             => self::t('تمام وقت'),
                                        'location'         => self::t('اصفهان — کارخانه عرفان صنعت'),
                                        'experience'       => self::t('حداقل ۱ سال سابقه کارگاهی'),
                                        'salary'           => self::t('حقوق مکفی + اضافه‌کاری و مزایای رفاهی'),
                                        'desc'             => self::t('کار با دستگاه‌های تزریق پلاستیک، قالب‌گیری بدنه چراغ‌ها و مونتاژ سازه‌های فلزی المان‌های نوری شهری.'),
                                        'responsibilities' => self::t("راه‌اندازی و پایش دستگاه‌های تزریق پلاستیک و رزین‌ریزی قطعات\nمونتاژ مکانیکی سازه‌های فلزی و المان‌های نورپردازی\nرعایت استانداردهای ایمنی و نگهداری دوره‌ای ابزارآلات"),
                                        'requirements'     => self::t("آشنایی عملی با دستگاه‌های تزریق پلاستیک یا جوشکاری/مونتاژ صنعتی\nمسئولیت‌پذیری، دقت در کیفیت خروجی و توانایی کار در محیط کارخانه"),
                                        'benefits'         => self::t("بیمه تامین اجتماعی و تکمیلی\nپاداش عملکرد ماهانه و بسته‌های مناسبتی"),
                                    ],
                                ],
                            ],
                            'recruit_accordion_autoplay' => [
                                'type'    => 'toggle',
                                'label'   => self::t('باز شدن خودکار آکاردئون فرصت‌های شغلی'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'recruit_accordion_interval' => [
                                'type'       => 'number',
                                'label'      => self::t('فاصله زمانی رفتن به آکاردئون بعدی (ثانیه)'),
                                'default'    => 6,
                                'min'        => 3,
                                'max'        => 20,
                                'width'      => 'half',
                                'depends_on' => 'recruit_accordion_autoplay',
                            ],
                            'recruit_form_positions' => [
                                'type'         => 'repeater',
                                'label'        => self::t('جایگاه‌های شغلی قابل انتخاب در فرم استخدام'),
                                'desc'         => self::t('گزینه‌های منوی کشویی «جایگاه شغلی درخواستی» در فرم ارسال رزومه. اگر این فهرست خالی باشد، به‌طور خودکار از عناوین «موقعیت‌های شغلی باز» استفاده می‌شود.'),
                                'button_label' => self::t('افزودن جایگاه شغلی'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان جایگاه شغلی (نمایش در فرم)'), 'default' => self::t('کارشناس فنی و مونتاژ الکترونیک'), 'width' => 'half'],
                                    'value' => ['type' => 'text', 'label' => self::t('مقدار ارسال/ثبت در سیستم (اختیاری)'), 'default' => '', 'placeholder' => self::t('در صورت خالی بودن، همان عنوان ثبت می‌شود'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['title' => self::t('مهندس الکترونیک و میکروکنترلر (R&D)'), 'value' => self::t('الکترونیک و R&D')],
                                    ['title' => self::t('کارشناس فنی و مونتاژ الکترونیک'), 'value' => self::t('فنی و مونتاژ الکترونیک')],
                                    ['title' => self::t('کارشناس فروش سازمانی و مناقصات'), 'value' => self::t('فروش سازمانی و مناقصات')],
                                    ['title' => self::t('تکنسین مونتاژ و کنترل کیفیت (QC)'), 'value' => self::t('مونتاژ و کنترل کیفیت')],
                                    ['title' => self::t('اپراتور تولید و قالب‌سازی'), 'value' => self::t('تولید و قالب‌سازی')],
                                ],
                            ],
                            'recruit_form_allow_other' => [
                                'type'    => 'toggle',
                                'label'   => self::t('نمایش گزینه «سایر تخصص‌ها (رزومه آزاد)» در فرم استخدام'),
                                'default' => 1,
                                'width'   => 'half',
                            ],
                            'recruit_form_other_label' => [
                                'type'       => 'text',
                                'label'      => self::t('عنوان گزینه رزومه آزاد در فرم'),
                                'default'    => self::t('سایر تخصص‌ها (رزومه آزاد)'),
                                'width'      => 'half',
                                'depends_on' => 'recruit_form_allow_other',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('برگه گارانتی و خدمات پس از فروش (Warranty)'),
                        'fields' => [
                            'warranty_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه گارانتی'),
                                'default' => 'hero,cards,terms,coverage,steps,faq,cta',
                                'choices' => [
                                    'hero'     => self::t('۱. هدر، عنوان شرایط گارانتی و نوار آمار'),
                                    'cards'    => self::t('۲. کارت‌های تعهدات و مزایای گارانتی'),
                                    'terms'    => self::t('۳. ضوابط رسمی گارانتی و جدول مدت پوشش محصولات'),
                                    'coverage' => self::t('۴. موارد مشمول و خارج از شمول گارانتی'),
                                    'steps'    => self::t('۵. مراحل ثبت درخواست و فرآیند تعویض کالا'),
                                    'faq'      => self::t('۶. سوالات متداول گارانتی و خدمات پس از فروش'),
                                    'cta'      => self::t('۷. باکس فراخوان و اطلاعات تماس واحد گارانتی'),
                                ],
                                'toggles' => [
                                    'hero'     => 'warranty_page_hero_enabled',
                                    'cards'    => 'warranty_page_cards_enabled',
                                    'terms'    => 'warranty_page_terms_enabled',
                                    'coverage' => 'warranty_page_coverage_enabled',
                                    'steps'    => 'warranty_page_steps_enabled',
                                    'faq'      => 'warranty_page_faq_enabled',
                                    'cta'      => 'warranty_page_cta_enabled',
                                ],
                            ],
                            'warranty_hero_badge' => [
                                'type'    => 'text',
                                'label'   => self::t('نشان بالای تیتر هیرو'),
                                'default' => self::t('ضمانت‌نامه رسمی کارخانه عرفان صنعت اصفهان'),
                                'width'   => 'half',
                            ],
                            'warranty_hero_title' => [
                                'type'       => 'text',
                                'label'      => self::t('تیتر برگه شرایط گارانتی'),
                                'allow_html' => true,
                                'default'    => self::t('شرایط <span class="text-emerald-700">گارانتی ۲۴ ماهه تعویض</span> و خدمات پس از فروش'),
                                'width'      => 'half',
                            ],
                            'warranty_hero_desc' => [
                                'type'    => 'textarea',
                                'label'   => self::t('توضیح بالای برگه گارانتی'),
                                'default' => self::t('آرامش خاطر مدیران شهری، شهرداری‌ها، پیمانکاران و خریداران با تعهد رسمی کارخانه عرفان صنعت اصفهان؛ از کنترل کیفیت ۴ مرحله‌ای پیش از ارسال تا تعویض بدون معطلی و ۵ سال تأمین قطعات.'),
                            ],
                            'warranty_hero_stats' => [
                                'type'         => 'repeater',
                                'label'        => self::t('نوار آمار کلیدی هیرو (۴ شاخص)'),
                                'button_label' => self::t('افزودن شاخص آماری'),
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => self::t('مقدار / عدد'), 'default' => self::t('۲۴ ماه'), 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => self::t('عنوان زیر عدد'), 'default' => self::t('گارانتی تعویض بی‌قیدوشرط'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => self::t('۲۴ ماه'), 'label' => self::t('گارانتی تعویض طلایی')],
                                    ['value' => self::t('۵ سال'), 'label' => self::t('تأمین قطعات و خدمات')],
                                    ['value' => self::t('۳۱ استان'), 'label' => self::t('پوشش سراسری پشتیبانی')],
                                    ['value' => self::t('۴ مرحله'), 'label' => self::t('تست کنترل کیفیت (QC)')],
                                ],
                            ],
                            'warranty_page_cards_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان بخش کارت‌های تعهدات گارانتی'),
                                'default' => self::t('تعهدات اصلی کارخانه عرفان صنعت در قبال مشتریان'),
                                'width'   => 'half',
                            ],
                            'warranty_page_cards_desc' => [
                                'type'    => 'text',
                                'label'   => self::t('توضیح کوتاه بخش کارت‌های تعهدات'),
                                'default' => self::t('تمامی تولیدات روشنایی شهری و تجهیزات الکترونیکی با شناسه رهگیری کارخانه و تضمین اصالت قطعه عرضه می‌شوند.'),
                                'width'   => 'half',
                            ],
                            'warranty_page_cards' => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های راهنمای گارانتی و خدمات'),
                                'button_label' => self::t('افزودن کارت راهنما'),
                                'fields'       => [
                                    'badge' => ['type' => 'text', 'label' => self::t('برچسب کوتاه (اختیاری)'), 'default' => self::t('۲۴ ماه تعویض'), 'width' => 'half'],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان کارت'), 'default' => self::t('۲۴ ماه گارانتی تعویض طلایی'), 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیح کارت'), 'default' => self::t('تضمین تعویض قطعات معیوب ناشی از نقص تولید یا نفوذ رطوبت در تمامی محصولات دارای استاندارد IP68.')],
                                ],
                                'default'      => [
                                    ['badge' => self::t('تعویض فوری'), 'title' => self::t('۲۴ ماه گارانتی تعویض طلایی'), 'desc' => self::t('تعویض سریع قطعه معیوب بدون معطلی در خط تعمیر، در برابر نقص تولید، سوختگی ال‌ای‌دی و نفوذ آب در محصولات استاندارد IP68.')],
                                    ['badge' => self::t('تضمین قطعات'), 'title' => self::t('۵ سال خدمات پس از فروش و تأمین قطعه'), 'desc' => self::t('تضمین دسترسی کامل به چیپ‌های نوری، لنزها، درایورها، پاورها و کنترلرهای اصلی برای پروژه‌های شهرداری‌ها و سازمان‌ها.')],
                                    ['badge' => self::t('کنترل کیفیت'), 'title' => self::t('کنترل کیفیت ۴ مرحله‌ای (QC)'), 'desc' => self::t('تست غوطه‌وری در آب، تست شوک حرارتی، تست نوسان ولتاژ و پایداری رنگ پیش از بسته‌بندی و ارسال از کارخانه.')],
                                ],
                            ],
                            'warranty_terms_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان باکس ضوابط رسمی گارانتی'),
                                'default' => self::t('ضوابط رسمی گارانتی و تعویض قطعات'),
                                'width'   => 'half',
                            ],
                            'warranty_product_periods_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان جدول مدت گارانتی گروه‌های محصول'),
                                'default' => self::t('مدت و نوع گارانتی به تفکیک گروه محصولات'),
                                'width'   => 'half',
                            ],
                            'warranty_terms' => [
                                'type'    => 'textarea',
                                'label'   => self::t('متن ضوابط تعویض قطعات'),
                                'default' => self::t("کلیه محصولات تولیدی شرکت دانش‌بنیان عرفان صنعت اصفهان دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار (مطابق درجه حفاظت IP محصول) و سوختگی ال‌ای‌دی یا نقص ساخت کارخانه می‌باشند.\nتاریخ شروع گارانتی از زمان صدور فاکتور رسمی فروش یا تاریخ تحویل مندرج در صورتجلسه پروژه محاسبه می‌شود. برای پروژه‌های شهرداری‌ها و سازمان‌های دولتی، ضمانت‌نامه کتبی ممهور همراه با شناسه پیگیری کالا صادر می‌گردد."),
                            ],
                            'warranty_product_periods' => [
                                'type'         => 'repeater',
                                'label'        => self::t('جدول مدت گارانتی گروه‌های محصول'),
                                'button_label' => self::t('افزودن گروه محصول'),
                                'fields'       => [
                                    'product'  => ['type' => 'text', 'label' => self::t('گروه محصول'), 'default' => self::t('المان‌ها و چراغ‌های نوری شهری (IP67 / IP68)'), 'width' => 'half'],
                                    'period'   => ['type' => 'text', 'label' => self::t('مدت گارانتی'), 'default' => self::t('۲۴ ماه تعویض'), 'width' => 'half'],
                                    'coverage' => ['type' => 'text', 'label' => self::t('نوع پوشش'), 'default' => self::t('تعویض قطعه معیوب + ۵ سال تأمین قطعه'), 'width' => 'half'],
                                    'note'     => ['type' => 'text', 'label' => self::t('توضیح تکمیلی'), 'default' => self::t('مقاوم در برابر بارش، رطوبت و گردوغبار'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['product' => self::t('المان‌ها، ریسه‌ها و چراغ‌های روشنایی شهری (IP68)'), 'period' => self::t('۲۴ ماه تعویض'), 'coverage' => self::t('تعویض کامل ماژول یا چراغ معیوب'), 'note' => self::t('شامل نفوذ آب، رطوبت و سوختگی LED')],
                                    ['product' => self::t('درایورها، منابع تغذیه و کنترلرهای هوشمند'), 'period' => self::t('۲۴ ماه ضمانت'), 'coverage' => self::t('تعویض یا تعمیر رایگان در کارخانه'), 'note' => self::t('در صورت نصب مطابق ولتاژ استاندارد')],
                                    ['product' => self::t('سازه‌های فلزی و پوشش رنگ الکترواستاتیک'), 'period' => self::t('۶۰ ماه پایداری'), 'coverage' => self::t('تضمین کیفیت جوش، استحکام و رنگ کوره‌ای'), 'note' => self::t('ویژه پروژه‌های شهری و فضای باز')],
                                    ['product' => self::t('درب‌بازکن کارتی و ریموتی آریا (ESE)'), 'period' => self::t('۲۴ ماه تعویض'), 'coverage' => self::t('تعویض برد اصلی و خدمات فنی'), 'note' => self::t('۵ سال پشتیبانی و تأمین قطعات یدکی')],
                                ],
                            ],
                            'warranty_coverage_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان بخش موارد مشمول و خارج از شمول'),
                                'default' => self::t('محدوده پوشش گارانتی؛ چه مواردی شامل و چه مواردی خارج از شمول است؟'),
                                'width'   => 'half',
                            ],
                            'warranty_coverage_desc' => [
                                'type'    => 'text',
                                'label'   => self::t('توضیح بخش محدوده پوشش گارانتی'),
                                'default' => self::t('شفافیت کامل در شرایط پذیرش کالا جهت تسریع در رسیدگی و جلوگیری از بروز ابهام در پروژه‌ها.'),
                                'width'   => 'half',
                            ],
                            'warranty_included_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان ستون موارد مشمول گارانتی'),
                                'default' => self::t('موارد تحت پوشش گارانتی تعویض'),
                                'width'   => 'half',
                            ],
                            'warranty_excluded_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان ستون موارد خارج از شمول'),
                                'default' => self::t('موارد خارج از شمول گارانتی'),
                                'width'   => 'half',
                            ],
                            'warranty_included_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست موارد تحت پوشش گارانتی'),
                                'button_label' => self::t('افزودن مورد تحت پوشش'),
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => self::t('شرح مورد'), 'default' => self::t('خرابی یا سوختگی چیپ‌های LED و افت غیرعادی نوردهی در دوره ضمانت')],
                                ],
                                'default'      => [
                                    ['text' => self::t('سوختگی چیپ‌های ال‌ای‌دی، چشمک‌زدن یا افت غیرعادی شدت نور در شرایط استفاده استاندارد')],
                                    ['text' => self::t('نفوذ آب، رطوبت یا گردوغبار به داخل محفظه در محصولات دارای استاندارد آب‌بندی IP67 و IP68')],
                                    ['text' => self::t('بروز نقص فنی در برد الکترونیکی، کنترلر یا درایور ناشی از ایراد مونتاژ و تولید کارخانه')],
                                    ['text' => self::t('عدم تطابق فنی کالا با مشخصات درج‌شده در پیش‌فاکتور رسمی یا کاتالوگ فنی')],
                                    ['text' => self::t('آسیب‌دیدگی احتمالی کالا در زمان تحویل اولیه از طریق ارسال مستقیم کارخانه (با گزارش هنگام تحویل)')],
                                ],
                            ],
                            'warranty_excluded_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست موارد خارج از شمول گارانتی'),
                                'button_label' => self::t('افزودن مورد خارج از شمول'),
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => self::t('شرح مورد'), 'default' => self::t('نوسانات شدید برق شهر، اتصال اشتباه فاز و نول یا استفاده از منبع تغذیه غیراستاندارد')],
                                ],
                                'default'      => [
                                    ['text' => self::t('آسیب ناشی از اتصال اشتباه برق، ولتاژ نامناسب یا نوسانات شدید شبکه بدون تجهیزات حفاظتی')],
                                    ['text' => self::t('ضربه فیزیکی شدید، شکستگی بدنه یا لنز، تصادف، خرابکاری و حوادث غیرمترقبه (صاعقه، سیل و آتش‌سوزی)')],
                                    ['text' => self::t('باز کردن، دستکاری، لحیم‌کاری یا تعمیر کالا توسط افراد غیرمتخصص و خارج از شبکه خدمات کارخانه')],
                                    ['text' => self::t('مخدوش بودن، کنده شدن یا ناخوانا بودن برچسب گارانتی، شماره سریال یا کد رهگیری محصول')],
                                    ['text' => self::t('نصب و بهره‌برداری مغایر با دستورالعمل فنی (مانند غوطه‌ور کردن محصولات غیردائم‌درآب یا برش غیراصولی سیم‌ها)')],
                                ],
                            ],
                            'warranty_steps_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان بخش مراحل ثبت و پیگیری گارانتی'),
                                'default' => self::t('فرآیند ثبت درخواست و دریافت خدمات گارانتی در ۴ گام ساده'),
                                'width'   => 'half',
                            ],
                            'warranty_steps_desc' => [
                                'type'    => 'text',
                                'label'   => self::t('توضیح بخش مراحل ثبت درخواست'),
                                'default' => self::t('برای صرفه‌جویی در زمان پیمانکاران و شهرداری‌ها، روند بررسی و تعویض قطعات در کوتاه‌ترین زمان انجام می‌شود.'),
                                'width'   => 'half',
                            ],
                            'warranty_process_steps' => [
                                'type'         => 'repeater',
                                'label'        => self::t('مراحل فرآیند استفاده از گارانتی'),
                                'button_label' => self::t('افزودن مرحله'),
                                'fields'       => [
                                    'step'  => ['type' => 'text', 'label' => self::t('شماره گام'), 'default' => '۰۱', 'width' => 'half'],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان مرحله'), 'default' => self::t('تماس و اعلام شماره فاکتور یا سریال'), 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیح مرحله'), 'default' => self::t('با واحد پشتیبانی گارانتی تماس بگیرید و شماره فاکتور، کد کالا و شرح کوتاه ایراد را اعلام نمایید.')],
                                ],
                                'default'      => [
                                    ['step' => '۰۱', 'title' => self::t('اعلام درخواست و استعلام سریال'), 'desc' => self::t('با واحد پشتیبانی تماس بگیرید یا تصویر برچسب سریال/شماره فاکتور رسمی و شرح مشکل را ارسال نمایید.')],
                                    ['step' => '۰۲', 'title' => self::t('بررسی فنی اولیه و صدور کد پذیرش'), 'desc' => self::t('کارشناسان فنی راهنمایی عیب‌یابی اولیه را ارائه کرده و در صورت نیاز به ارسال، کد پذیرش گارانتی صادر می‌کنند.')],
                                    ['step' => '۰۳', 'title' => self::t('ارسال کالا به واحد خدمات کارخانه'), 'desc' => self::t('قطعه معیوب را با بسته‌بندی ایمن و درج کد پذیرش به نشانی واحد خدمات پس از فروش کارخانه اصفهان ارسال نمایید.')],
                                    ['step' => '۰۴', 'title' => self::t('تست نهایی، تعویض و ارسال مجدد'), 'desc' => self::t('پس از تأیید کارشناسی، قطعه نو جایگزین یا رفع عیب شده و همراه با گزارش تست به نشانی شما ارسال می‌گردد.')],
                                ],
                            ],
                            'warranty_required_docs_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان باکس مدارک و اطلاعات مورد نیاز'),
                                'default' => self::t('مدارک و اطلاعات مورد نیاز هنگام ثبت درخواست گارانتی'),
                                'width'   => 'half',
                            ],
                            'warranty_required_docs' => [
                                'type'    => 'textarea',
                                'label'   => self::t('متن مدارک مورد نیاز (هر مورد در یک خط)'),
                                'default' => self::t("شماره فاکتور رسمی فروش یا نام سازمان/پروژه خریدار\nتصویر واضح از برچسب سریال یا کد رهگیری درج‌شده روی بدنه محصول\nتوضیح کوتاه یا ویدیوی ۱۰ ثانیه‌ای از ایراد مشاهده‌شده در محل نصب\nنام، شماره تماس هماهنگی و نشانی دقیق جهت بازگشت کالا"),
                            ],
                            'warranty_faq_title' => [
                                'type'    => 'text',
                                'label'   => self::t('عنوان بخش سوالات متداول گارانتی'),
                                'default' => self::t('پرسش‌های پرتکرار درباره گارانتی و خدمات پس از فروش'),
                                'width'   => 'half',
                            ],
                            'warranty_faq_desc' => [
                                'type'    => 'text',
                                'label'   => self::t('توضیح بخش سوالات متداول گارانتی'),
                                'default' => self::t('پاسخ سریع به رایج‌ترین سوالات مشتریان و پیمانکاران در خصوص شرایط تعویض، ارسال و پشتیبانی.'),
                                'width'   => 'half',
                            ],
                            'warranty_page_faqs' => [
                                'type'         => 'repeater',
                                'label'        => self::t('سوالات متداول اختصاصی صفحه گارانتی'),
                                'button_label' => self::t('افزودن پرسش و پاسخ'),
                                'fields'       => [
                                    'question' => ['type' => 'text', 'label' => self::t('پرسش'), 'default' => self::t('مدت زمان رسیدگی و تعویض کالای گارانتی چقدر است؟')],
                                    'answer'   => ['type' => 'textarea', 'label' => self::t('پاسخ'), 'default' => self::t('به‌طور معمول پس از دریافت کالا در کارخانه، بررسی فنی و تعویض قطعه بین ۲۴ تا ۷۲ ساعت کاری انجام و برای مشتری ارسال می‌شود.')],
                                ],
                                'default'      => [
                                    ['question' => self::t('اگر برگه فیزیکی گارانتی یا فاکتور را گم کرده باشیم، امکان استفاده از گارانتی وجود دارد؟'), 'answer' => self::t('بله؛ تمامی فروش‌های رسمی و پروژه‌ای در سیستم کارخانه با شماره تماس خریدار، نام سازمان و کد سریال محصول ثبت می‌شوند. با ارائه شماره تماس ثبت‌شده در فاکتور یا کد سریال بدنه کالا، استعلام گارانتی انجام می‌شود.')],
                                    ['question' => self::t('مدت زمان بررسی فنی و تعویض قطعه معیوب چقدر است؟'), 'answer' => self::t('پس از رسیدن کالا به واحد خدمات پس از فروش کارخانه اصفهان، فرآیند تست و تعویض معمولاً ظرف ۲۴ تا ۷۲ ساعت کاری انجام شده و از طریق باربری یا تیپاکس به سراسر کشور ارسال می‌گردد.')],
                                    ['question' => self::t('پس از اتمام دوره ۲۴ ماهه گارانتی، آیا امکان تعمیر یا تأمین قطعه وجود دارد؟'), 'answer' => self::t('بله؛ عرفان صنعت اصفهان تا ۵ سال پس از تولید هر محصول، تأمین قطعات اصلی (چیپ، لنز، درایور، کنترلر و بدنه) و خدمات تعمیر تخصصی را با تعرفه مصوب کارخانه تضمین می‌کند.')],
                                    ['question' => self::t('برای پروژه‌های بزرگ شهری و شهرداری‌ها آیا خدمات پشتیبانی در محل هم ارائه می‌شود؟'), 'answer' => self::t('بله؛ برای پروژه‌های سازمانی و شهری، علاوه بر پشتیبانی تلفنی و تصویری رایگان، امکان اعزام تیم فنی جهت عیب‌یابی، راه‌اندازی یا تحویل پروژه با هماهنگی قبلی وجود دارد.')],
                                ],
                            ],
                            'warranty_page_cta_badge' => [
                                'type'    => 'text',
                                'label'   => self::t('برچسب بالای باکس تماس گارانتی'),
                                'default' => self::t('واحد رسمی خدمات پس از فروش کارخانه'),
                                'width'   => 'half',
                            ],
                            'warranty_page_cta_title' => [
                                'type'    => 'text',
                                'label'   => self::t('تیتر باکس تماس گارانتی'),
                                'default' => self::t('نیاز به ثبت درخواست گارانتی، استعلام سریال یا راهنمایی نصب دارید؟'),
                                'width'   => 'half',
                            ],
                            'warranty_page_cta_desc' => [
                                'type'    => 'textarea',
                                'label'   => self::t('توضیح باکس تماس گارانتی'),
                                'default' => self::t('کارشناسان پشتیبانی فنی کارخانه آماده پاسخگویی، صدور کد پذیرش گارانتی و پیگیری سریع پرونده پروژه‌های شهری و خریداران سراسر کشور هستند.'),
                            ],
                            'warranty_support_phone' => [
                                'type'        => 'text',
                                'label'       => self::t('شماره تماس اختصاصی واحد گارانتی (اختیاری)'),
                                'desc'        => self::t('در صورت خالی بودن، از شماره پشتیبانی عمومی قالب استفاده می‌شود.'),
                                'default'     => '',
                                'placeholder' => '۰۳۱-۹۱۰۹۱۰۱۱',
                                'width'       => 'half',
                            ],
                            'warranty_support_hours' => [
                                'type'    => 'text',
                                'label'   => self::t('ساعات پاسخگویی واحد گارانتی'),
                                'default' => self::t('شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰'),
                                'width'   => 'half',
                            ],
                            'warranty_cta_secondary_text' => [
                                'type'    => 'text',
                                'label'   => self::t('متن دکمه دوم باکس فراخوان'),
                                'default' => self::t('مشاهده سوالات متداول'),
                                'width'   => 'half',
                            ],
                            'warranty_cta_secondary_url' => [
                                'type'    => 'text',
                                'label'   => self::t('لینک دکمه دوم باکس فراخوان'),
                                'default' => '/faq/',
                                'width'   => 'half',
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('لندینگ درب‌بازکن آریا (Arya Landing)'),
                        'fields' => [
                            'arya_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های لندینگ آریا'),
                                'default' => 'hero,features',
                                'choices' => [
                                    'hero'     => self::t('۱. بخش هیرو، تصویر محصول و دکمه‌های سفارش'),
                                    'features' => self::t('۲. کارت‌های ویژگی‌های فنی درب‌بازکن آریا'),
                                ],
                                'toggles' => [
                                    'hero'     => 'arya_hero_enabled',
                                    'features' => 'arya_features_enabled',
                                ],
                            ],
                            'arya_kicker'         => ['type' => 'text', 'label' => self::t('برچسب بالای لندینگ آریا'), 'default' => self::t('نسل جدید درب‌بازکن‌های کارتی و ریموتی ESE')],
                            'arya_title'          => ['type' => 'text', 'label' => self::t('تیتر لندینگ آریا'), 'allow_html' => true, 'default' => self::t('درب‌بازکن کارتی و ریموتی <span class="text-emerald-700">آریا</span>؛ نهایت امنیت و سهولت')],
                            'arya_desc'           => ['type' => 'textarea', 'label' => self::t('توضیحات لندینگ آریا'), 'default' => self::t('بدون نیاز به تعویض قفل یا سیم‌کشی مجدد! درب ساختمان، مجتمع مسکونی یا دفتر کار خود را با کارت RFID، تگ جاسوئیچی یا ریموت کنترل باز کنید.')],
                            'arya_image'          => ['type' => 'image', 'label' => self::t('تصویر شاخص محصول آریا'), 'default' => 'images/light-sphere.webp', 'width' => 'half'],
                            'arya_model_badge'    => ['type' => 'text', 'label' => self::t('برچسب مدل روی تصویر'), 'default' => 'ARYA-RFID-PRO', 'width' => 'half'],
                            'arya_btn_primary'    => ['type' => 'text', 'label' => self::t('متن دکمه استعلام قیمت'), 'default' => self::t('استعلام قیمت و خرید محصول'), 'width' => 'half'],
                            'arya_btn_secondary'  => ['type' => 'text', 'label' => self::t('متن دکمه کاتالوگ'), 'default' => self::t('مشاهده کاتالوگ فنی'), 'width' => 'half'],
                            'arya_features'       => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های ویژگی‌های فنی آریا'),
                                'button_label' => self::t('افزودن ویژگی جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان ویژگی'), 'default' => self::t('کارت RFID و ریموت کدینگ'), 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیح ویژگی'), 'default' => self::t('ظرفیت ثبت بیش از ۱۰۰۰ کارت و تگ با قابلیت حذف و اضافه آسان بدون نیاز به نصاب.')],
                                ],
                                'default'      => [
                                    ['title' => self::t('کارت RFID و ریموت کدینگ'), 'desc' => self::t('ظرفیت ثبت بیش از ۱۰۰۰ کارت و تگ با قابلیت حذف و اضافه آسان بدون نیاز به نصاب.')],
                                    ['title' => self::t('نصب سریع روی انواع قفل‌ها'), 'desc' => self::t('سازگار با تمامی قفل‌های برقی و زنجیری موجود در بازار بدون نیاز به تغییر سیم‌کشی.')],
                                    ['title' => self::t('۲۴ ماه گارانتی تعویض طلایی'), 'desc' => self::t('تضمین کیفیت برد الکترونیکی و آنتن‌دهی بالا با خدمات مستقیم کارخانه عرفان صنعت.')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('برگه خدمات نورپردازی و مهندسی (Services)'),
                        'fields' => [
                            'services_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه خدمات'),
                                'default' => 'hero,grid,cta',
                                'choices' => [
                                    'hero' => self::t('۱. هدر و معرفی خدمات'),
                                    'grid' => self::t('۲. کارت‌های خدمات مهندسی و اجرایی'),
                                    'cta'  => self::t('۳. باکس فراخوان مشاوره مهندسی'),
                                ],
                                'toggles' => [
                                    'hero' => 'services_page_hero_enabled',
                                    'grid' => 'services_page_grid_enabled',
                                    'cta'  => 'services_page_cta_enabled',
                                ],
                            ],
                            'services_page_kicker'    => ['type' => 'text', 'label' => self::t('برچسب بالای هدر خدمات'), 'default' => self::t('خدمات تخصصی و مهندسی نورپردازی'), 'width' => 'half'],
                            'services_page_title'     => ['type' => 'text', 'label' => self::t('تیتر اصلی برگه خدمات'), 'allow_html' => true, 'default' => self::t('توانمندی‌ها و خدمات فنی <span class="text-emerald-700">عرفان صنعت اصفهان</span>'), 'width' => 'half'],
                            'services_page_desc'      => ['type' => 'textarea', 'label' => self::t('توضیحات بالای برگه خدمات'), 'default' => self::t('از طراحی سه‌بعدی و محاسبات نوری تا تولید صنعتی، اجرای میدانی و پشتیبانی بلندمدت پروژه‌های شهری و تجاری.')],
                            'services_page_items'     => [
                                'type'         => 'repeater',
                                'label'        => self::t('فهرست کارت‌های خدمات'),
                                'button_label' => self::t('افزودن خدمت جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان خدمت'), 'default' => self::t('طراحی و شبیه‌سازی سه‌بعدی پروژه‌ها'), 'width' => 'half'],
                                    'url'   => ['type' => 'text', 'label' => self::t('لینک دکمه'), 'default' => '/contact/', 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیحات خدمت'), 'default' => self::t('پیش‌نمایش دقیق نورپردازی ساختمان‌ها، بلوارها و میادین پیش از اجرا با نرم‌افزارهای تخصصی مهندسی نور.')],
                                ],
                                'default'      => [
                                    ['title' => self::t('طراحی و شبیه‌سازی سه‌بعدی پروژه‌ها'), 'url' => '/projects/', 'desc' => self::t('پیش‌نمایش دقیق نورپردازی ساختمان‌ها، بلوارها و میادین پیش از اجرا با نرم‌افزارهای تخصصی مهندسی نور.')],
                                    ['title' => self::t('تولید انبوه و استاندارد تجهیزات نوری'), 'url' => '/shop/', 'desc' => self::t('ساخت ریسه‌های LED ضدآب IP68، درختان نوری و المان‌های نوری شهری با ماشین‌آلات پیشرفته.')],
                                    ['title' => self::t('اجرا، نصب و پشتیبانی سراسری'), 'url' => '/contact/', 'desc' => self::t('تیم‌های اجرایی مجرب برای نصب ایمن در سراسر کشور به همراه ۵ سال پشتیبانی فنی کارخانه.')],
                                ],
                            ],
                            'services_page_cta_title' => ['type' => 'text', 'label' => self::t('تیتر باکس فراخوان خدمات'), 'default' => self::t('آماده اجرای پروژه نورپردازی در شهر شما هستیم'), 'width' => 'half'],
                            'services_page_cta_desc'  => ['type' => 'text', 'label' => self::t('توضیح باکس فراخوان خدمات'), 'default' => self::t('برای دریافت مشاوره فنی و پیش‌فاکتور رسمی با واحد مهندسی فروش تماس بگیرید.'), 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('برگه خطای ۴۰۴ (404 Not Found)'),
                        'fields' => [
                            'p404_badge_enabled'       => ['type' => 'toggle', 'label' => self::t('نمایش نشان وضعیت خطای ۴۰۴'), 'default' => 1, 'width' => 'half'],
                            'p404_graphic_enabled'     => ['type' => 'toggle', 'label' => self::t('نمایش گرافیک و عدد ۴۰۴'), 'default' => 1, 'width' => 'half'],
                            'p404_actions_enabled'     => ['type' => 'toggle', 'label' => self::t('نمایش دکمه‌های بازگشت و جستجو'), 'default' => 1, 'width' => 'half'],
                            'p404_quick_links_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش لینک‌های دسترسی سریع'), 'default' => 1, 'width' => 'half'],
                            'p404_badge_text'          => ['type' => 'text', 'label' => self::t('متن نشان بالای صفحه ۴۰۴'), 'default' => self::t('خطای ۴۰۴ · مسیر پیدا نشد'), 'width' => 'half', 'depends_on' => 'p404_badge_enabled'],
                            'p404_title'               => ['type' => 'text', 'label' => self::t('تیتر اصلی صفحه ۴۰۴'), 'default' => self::t('به نظر می‌رسد این مدار قطع شده است!'), 'width' => 'half'],
                            'p404_desc'                => ['type' => 'textarea', 'label' => self::t('توضیحات صفحه ۴۰۴'), 'default' => self::t('صفحه‌ای که به دنبال آن بودید حذف شده، تغییر نام داده یا موقتاً در دسترس نیست. می‌توانید از مسیرهای سریع زیر به بخش‌های اصلی سایت برگردید.')],
                        ],
                    ],
                    [
                        'title' => self::t('باکس مشاوره سایدبار مقالات تکی (Single Post CTA)'),
                        'fields' => [
                            'single_cta_enabled'     => ['type' => 'toggle', 'label' => self::t('نمایش باکس مشاوره در سایدبار مقالات'), 'default' => true],
                            'single_cta_badge'       => ['type' => 'text', 'label' => self::t('برچسب بالای باکس'), 'default' => self::t('پشتیبانی مهندسی و فروش'), 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                            'single_cta_title'       => ['type' => 'text', 'label' => self::t('تیتر اصلی باکس مشاوره'), 'default' => self::t('نیاز به مشاوره تخصصی نورپردازی دارید؟'), 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                            'single_cta_desc'        => ['type' => 'textarea', 'label' => self::t('توضیحات باکس مشاوره'), 'default' => self::t('کارشناسان فنی عرفان صنعت آماده محاسبه لوکس نوری، انتخاب تجهیزات مناسب و ارائه پیش‌فاکتور رسمی برای پروژه شما هستند.'), 'depends_on' => 'single_cta_enabled'],
                            'single_cta_highlights'  => ['type' => 'textarea', 'label' => self::t('مزایا و نکات کلیدی داخل باکس (هر خط یک مورد)'), 'default' => self::t("طراحی و مشاوره فنی رایگان پیش از خرید\nضمانت ۲۴ ماهه تعویض و خدمات پس از فروش\nارسال مستقیم از کارخانه به سراسر کشور"), 'depends_on' => 'single_cta_enabled'],
                            'single_cta_phone'       => ['type' => 'text', 'label' => self::t('شماره تماس مستقیم (خالی = تلفن پیش‌فرض کارخانه)'), 'default' => '', 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                            'single_cta_phone_label' => ['type' => 'text', 'label' => self::t('عنوان کنار شماره تماس'), 'default' => self::t('تماس مستقیم:'), 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                            'single_cta_btn_text'    => ['type' => 'text', 'label' => self::t('متن دکمه دوم (فرم مشاوره / استعلام)'), 'default' => self::t('ثبت درخواست مشاوره رایگان'), 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                            'single_cta_btn_url'     => ['type' => 'text', 'label' => self::t('لینک دکمه دوم'), 'default' => '/contact/', 'width' => 'half', 'depends_on' => 'single_cta_enabled'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.5 برگه درباره ما (About Us) */
            'about_page' => [
                'label' => self::t('برگه درباره ما'),
                'icon'  => 'dashicons-building',
                'panels' => [
                    [
                        'title' => self::t('چینش، ترتیب و نمایش سکشن‌های درباره ما'),
                        'fields' => [
                            'about_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('ترتیب و نمایش سکشن‌های برگه درباره ما'),
                                'desc'    => self::t('سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را با کلید کنار آن فعال یا غیرفعال نمایید.'),
                                'default' => 'hero,overview,iso,principles,cta',
                                'choices' => [
                                    'hero'       => self::t('۱. بنر هیرو، تصویر کارخانه و آمارهای کلیدی'),
                                    'overview'   => self::t('۲. معرفی، تاریخچه و کارت‌های آمار کارخانه'),
                                    'iso'        => self::t('۳. گواهینامه بین‌المللی ISO 9001:2015'),
                                    'principles' => self::t('۴. اصول بنیادین عرفان صنعت و بنر پروژه‌ها'),
                                    'cta'        => self::t('۵. فراخوان مشاوره، استعلام و اطلاعات تماس'),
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
                        'title' => self::t('۱. سکشن هیرو و آمارهای کلیدی (Hero)'),
                        'fields' => [
                            'about_hero_watermark'     => ['type' => 'text', 'label' => self::t('متن واترمارک پس‌زمینه'), 'default' => self::t('عرفان صنعت'), 'width' => 'half'],
                            'about_hero_badge'         => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('شرکت دانش‌بنیان — تأسیس ۱۳۷۸'), 'width' => 'half'],
                            'about_hero_title_prefix'  => ['type' => 'text', 'label' => self::t('سطر اول تیتر اصلی'), 'default' => self::t('درباره شرکت'), 'width' => 'half'],
                            'about_hero_title'         => ['type' => 'text', 'label' => self::t('سطر دوم تیتر اصلی (رنگی)'), 'default' => self::t('عرفان صنعت اصفهان'), 'width' => 'half'],
                            'about_hero_desc'          => ['type' => 'textarea', 'label' => self::t('توضیح زیر تیتر هیرو'), 'default' => self::t('«درخشان‌تر از همیشه، آینده‌ای روشن را برای ایران می‌سازیم» — پیشگام طراحی، تولید و اجرای پروژه‌های نورپردازی شهری و صنعتی در ایران')],
                            'about_hero_image'         => ['type' => 'media', 'label' => self::t('تصویر اصلی کارخانه در هیرو'), 'default' => ''],
                            'about_hero_image_caption' => ['type' => 'text', 'label' => self::t('متن کادر پایین تصویر'), 'default' => self::t('شرکت دانش‌بنیان عرفان صنعت اصفهان'), 'width' => 'half'],
                            'about_hero_image_year'    => ['type' => 'text', 'label' => self::t('برچسب سال روی تصویر'), 'default' => self::t('از ۱۳۷۸'), 'width' => 'half'],
                            'about_hero_float1_title'  => ['type' => 'text', 'label' => self::t('تیتر کارت شناور اول (راست)'), 'default' => 'ISO 9001:2015', 'width' => 'half'],
                            'about_hero_float1_sub'    => ['type' => 'text', 'label' => self::t('زیرتیتر کارت شناور اول'), 'default' => self::t('مدیریت کیفیت بین‌المللی'), 'width' => 'half'],
                            'about_hero_float2_title'  => ['type' => 'text', 'label' => self::t('تیتر کارت شناور دوم (چپ)'), 'default' => self::t('۱۴۰+ نیروی متخصص'), 'width' => 'half'],
                            'about_hero_float2_sub'    => ['type' => 'text', 'label' => self::t('زیرتیتر کارت شناور دوم'), 'default' => self::t('تیم مهندسی و اجرایی'), 'width' => 'half'],
                            'about_hero_stats'         => [
                                'type'         => 'repeater',
                                'label'        => self::t('آمارهای نوار پایین هیرو'),
                                'button_label' => self::t('افزودن آمار جدید'),
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => self::t('عدد/مقدار'), 'default' => '۲۵+', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => self::t('عنوان آمار'), 'default' => self::t('سال تجربه درخشان'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۲۵+', 'label' => self::t('سال تجربه درخشان')],
                                    ['value' => '۸۵۰+', 'label' => self::t('پروژه تکمیل‌شده')],
                                    ['value' => '۲۸۹+', 'label' => self::t('مشتری فعال')],
                                    ['value' => '۹۰+', 'label' => self::t('محصول متنوع')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۲. سکشن معرفی، تاریخچه و آمار کارخانه (Overview)'),
                        'fields' => [
                            'about_overview_image'       => ['type' => 'media', 'label' => self::t('تصویر بخش معرفی کارخانه'), 'default' => ''],
                            'about_overview_badge_title' => ['type' => 'text', 'label' => self::t('تیتر کارت پایین تصویر'), 'default' => self::t('تأسیس ۱۳۷۸'), 'width' => 'half'],
                            'about_overview_badge_sub'   => ['type' => 'text', 'label' => self::t('توضیح کارت پایین تصویر'), 'default' => self::t('اولین تولیدکننده ریسه و تزئینات شهری در ایران'), 'width' => 'half'],
                            'about_overview_kicker'      => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('شرکت دانش‌بنیان'), 'width' => 'half'],
                            'about_overview_title'       => ['type' => 'text', 'label' => self::t('تیتر بخش معرفی (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('بیش از دو دهه پیشگامی در <span class="text-emerald-700">صنعت روشنایی ایران</span>'), 'width' => 'half'],
                            'about_overview_p1'          => ['type' => 'textarea', 'label' => self::t('پاراگراف اول معرفی (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('<strong class="text-slate-900">شرکت دانش‌بنیان عرفان صنعت اصفهان</strong> با بیش از دو دهه سابقه فعالیت، یکی از شرکت‌های پیشرو در حوزه طراحی، تولید و اجرای پروژه‌های نورپردازی شهری و المان‌های نوری در کشور به‌شمار می‌رود. ما با تکیه بر دانش فنی نیروهای متخصص، بهره‌گیری از فناوری‌های نوین و استفاده از متریال باکیفیت، در مسیر ارتقاء کیفیت بصری فضاهای شهری و ایجاد محیط‌هایی جذاب، ایمن و ماندگار گام برداشته‌ایم.')],
                            'about_overview_p2'          => ['type' => 'textarea', 'label' => self::t('پاراگراف دوم معرفی'), 'default' => self::t('حوزه فعالیت عرفان صنعت شامل طراحی و ساخت المان‌های نوری تزئینی، اجرای پروژه‌های نورپردازی محوطه‌ای، پارکی، خیابانی و میدانی، تولید تجهیزات تعاملی نوری و ارائه راهکارهای خلاقانه برای زیباسازی محیط‌های عمومی است.')],
                            'about_overview_stats'       => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های آمار زیر بخش معرفی'),
                                'button_label' => self::t('افزودن کارت آمار'),
                                'fields'       => [
                                    'value' => ['type' => 'text', 'label' => self::t('عدد/مقدار'), 'default' => '۲۵+', 'width' => 'half'],
                                    'label' => ['type' => 'text', 'label' => self::t('عنوان'), 'default' => self::t('سال تجربه درخشان'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['value' => '۲۵+', 'label' => self::t('سال تجربه درخشان')],
                                    ['value' => '۸۵۰+', 'label' => self::t('پروژه تکمیل‌شده')],
                                    ['value' => '۲۸۹+', 'label' => self::t('مشتری فعال')],
                                    ['value' => '۱۴۰+', 'label' => self::t('نیروی متخصص')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۳. سکشن گواهینامه ISO 9001:2015 (ISO)'),
                        'fields' => [
                            'about_iso_kicker'      => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('گواهینامه بین‌المللی'), 'width' => 'half'],
                            'about_iso_title'       => ['type' => 'text', 'label' => self::t('تیتر بخش گواهینامه (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('گواهینامه ISO 9001:2015؛ <span class="text-emerald-700">نشانه تعهد ما به کیفیت</span>'), 'width' => 'half'],
                            'about_iso_desc'        => ['type' => 'textarea', 'label' => self::t('توضیحات گواهینامه'), 'default' => self::t('شرکت ما با افتخار موفق به اخذ گواهینامه ISO 9001:2015 شده است. این گواهینامه بین‌المللی، مهر تأییدی است بر سیستم مدیریت کیفیت پیاده‌سازی‌شده در تمامی فرآیندهای سازمان ما؛ از طراحی و تولید تا ارائه خدمات پس از فروش، با رویکردی مشتری‌مدار و تمرکز بر بهبود مستمر.')],
                            'about_iso_bullets'     => [
                                'type'         => 'repeater',
                                'label'        => self::t('موارد کلیدی گواهینامه'),
                                'button_label' => self::t('افزودن مورد جدید'),
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => self::t('متن مورد'), 'default' => self::t('سیستم مدیریت کیفیت در تمامی فرآیندها')],
                                ],
                                'default'      => [
                                    ['text' => self::t('سیستم مدیریت کیفیت در تمامی فرآیندها')],
                                    ['text' => self::t('رویکرد مشتری‌مدار و بهبود مستمر')],
                                    ['text' => self::t('انطباق با الزامات و استانداردهای جهانی')],
                                ],
                            ],
                            'about_iso_card_code'   => ['type' => 'text', 'label' => self::t('عنوان کارت گواهینامه'), 'default' => 'ISO 9001:2015', 'width' => 'half'],
                            'about_iso_card_badge'  => ['type' => 'text', 'label' => self::t('برچسب پایین کارت'), 'default' => self::t('دارای اعتبار رسمی'), 'width' => 'half'],
                            'about_iso_card_sub_fa' => ['type' => 'text', 'label' => self::t('زیرتیتر فارسی کارت'), 'default' => self::t('سیستم مدیریت کیفیت بین‌المللی'), 'width' => 'half'],
                            'about_iso_card_sub_en' => ['type' => 'text', 'label' => self::t('زیرتیتر انگلیسی کارت'), 'default' => 'Quality Management System', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('۴. سکشن اصول بنیادین و بنر پروژه‌ها (Principles)'),
                        'fields' => [
                            'about_principles_title' => ['type' => 'text', 'label' => self::t('تیتر بخش اصول بنیادین (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('اصول بنیادین <span class="text-emerald-700">عرفان صنعت</span>')],
                            'about_principles_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های اصول بنیادین'),
                                'button_label' => self::t('افزودن اصل جدید'),
                                'fields'       => [
                                    'icon'  => ['type' => 'text', 'label' => self::t('آیکون (badge-check | target | leaf | heart-handshake)'), 'default' => 'badge-check', 'width' => 'half'],
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان کارت'), 'default' => self::t('تعهد به کیفیت'), 'width' => 'half'],
                                    'desc'  => ['type' => 'textarea', 'label' => self::t('توضیح کارت'), 'default' => self::t('رعایت سخت‌گیرانه استانداردهای فنی در تمام مراحل تولید')],
                                ],
                                'default'      => [
                                    ['icon' => 'badge-check', 'title' => self::t('تعهد به کیفیت'), 'desc' => self::t('رعایت سخت‌گیرانه استانداردهای فنی در تمام مراحل تولید')],
                                    ['icon' => 'target', 'title' => self::t('نوآوری در طراحی'), 'desc' => self::t('خلق المان‌های نوری منحصربه‌فرد با فناوری‌های نوین')],
                                    ['icon' => 'leaf', 'title' => self::t('استانداردهای زیست‌محیطی'), 'desc' => self::t('چیپ‌های LED پربازده و مصرف انرژی بهینه')],
                                    ['icon' => 'heart-handshake', 'title' => self::t('مشتری‌مداری'), 'desc' => self::t('از مشاوره رایگان تا ۵ سال خدمات پس از فروش')],
                                ],
                            ],
                            'about_banner_title'    => ['type' => 'text', 'label' => self::t('تیتر بنر پایین اصول بنیادین'), 'default' => self::t('درخشش در جای‌جای ایران و فراتر از مرزها')],
                            'about_banner_desc'     => ['type' => 'textarea', 'label' => self::t('متن بنر پایین اصول بنیادین'), 'default' => self::t('درخشش محصولات عرفان صنعت در سراسر ایران، گواهی بر تعهد بی‌چون و چرای ما به کیفیت، نوآوری و زیبایی است. از کلان‌شهرهای پویا تا شهرهای کوچک و صمیمی، نور عرفان صنعت نمادی از پیشرفت، توسعه پایدار و تعهد به آینده‌ای روشن‌تر است. اعتماد شما بزرگ‌ترین سرمایه ماست و تمامی محصولات ما با ۲۴ ماه گارانتی و ۵ سال خدمات پس از فروش ارائه می‌شوند.')],
                            'about_banner_btn_text' => ['type' => 'text', 'label' => self::t('متن دکمه بنر'), 'default' => self::t('مشاهده پروژه‌ها'), 'width' => 'half'],
                            'about_banner_btn_url'  => ['type' => 'text', 'label' => self::t('لینک دکمه بنر'), 'default' => '/projects/', 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('۵. سکشن فراخوان مشاوره و تماس (CTA)'),
                        'fields' => [
                            'about_cta_kicker'         => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('مشاوره مهندسی و استعلام قیمت مستقیم از کارخانه')],
                            'about_cta_title'          => ['type' => 'text', 'label' => self::t('تیتر فراخوان (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('روشنایی و هویت بصری متمایز را به <span class="text-emerald-700">شهر خود</span> دعوت کنید')],
                            'about_cta_desc'           => ['type' => 'textarea', 'label' => self::t('توضیحات فراخوان'), 'default' => self::t('واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.')],
                            'about_cta_primary_text'   => ['type' => 'text', 'label' => self::t('متن دکمه اصلی (تماس)'), 'default' => self::t('تماس مستقیم با کارشناسان فروش'), 'width' => 'half'],
                            'about_cta_secondary_text' => ['type' => 'text', 'label' => self::t('متن دکمه دوم'), 'default' => self::t('درخواست پیش‌فاکتور رسمی ستاد'), 'width' => 'half'],
                            'about_cta_secondary_url'  => ['type' => 'text', 'label' => self::t('لینک دکمه دوم'), 'default' => '/contact/', 'width' => 'half'],
                            'about_cta_phone_sub'      => ['type' => 'text', 'label' => self::t('زیرنویس کارت تماس'), 'default' => self::t('۱۰ خط ویژه'), 'width' => 'half'],
                            'about_cta_email_sub'      => ['type' => 'text', 'label' => self::t('زیرنویس کارت ایمیل'), 'default' => self::t('دریافت استعلام فنی و پیش‌فاکتور رسمی'), 'width' => 'half'],
                            'about_cta_hours_sub'      => ['type' => 'text', 'label' => self::t('زیرنویس کارت ساعات کاری'), 'default' => self::t('پشتیبانی تلفنی پروژه‌ها در تمام ایام هفته'), 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.6 برگه مجوزها و افتخارات (Licenses & Honors) */
            'licenses_page' => [
                'label' => self::t('مجوزها و افتخارات'),
                'icon'  => 'dashicons-awards',
                'panels' => [
                    [
                        'title' => self::t('چینش، ترتیب و نمایش سکشن‌های مجوزها و افتخارات'),
                        'fields' => [
                            'licenses_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('ترتیب و نمایش سکشن‌های برگه مجوزها و افتخارات'),
                                'desc'    => self::t('سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را فعال یا غیرفعال نمایید.'),
                                'default' => 'hero,highlights,grid,tenders',
                                'choices' => [
                                    'hero'       => self::t('۱. بنر هیرو و تیتر صفحه'),
                                    'highlights' => self::t('۲. نوار ۴ تاییدیه کلیدی'),
                                    'grid'       => self::t('۳. گرید کارت‌ها و تصاویر مجوزها و افتخارات'),
                                    'tenders'    => self::t('۴. باکس ویژه مناقصات و سامانه ستاد'),
                                ],
                                'toggles' => [
                                    'hero'       => 'licenses_section_hero_enabled',
                                    'highlights' => 'licenses_section_highlights_enabled',
                                    'grid'       => 'licenses_section_grid_enabled',
                                    'tenders'    => 'licenses_section_tenders_enabled',
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۱. سکشن هیرو صفحه مجوزها (Hero)'),
                        'fields' => [
                            'licenses_hero_badge' => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('گواهینامه‌ها، استانداردها و تاییدیه‌های رسمی')],
                            'licenses_hero_title' => ['type' => 'text', 'label' => self::t('تیتر اصلی (HTML مجاز)'), 'allow_html' => true, 'default' => self::t('مجوزها و افتخارات <span class="text-emerald-700">شرکت دانش‌بنیان عرفان صنعت اصفهان</span>')],
                            'licenses_hero_desc'  => ['type' => 'textarea', 'label' => self::t('توضیح زیر تیتر'), 'default' => self::t('پشتوانه بیش از دو دهه تولید صنعتی؛ از گواهی دانش‌بنیان معاونت علمی ریاست جمهوری و استاندارد مدیریت کیفیت ISO 9001:2015 تا گواهی‌های آزمایشگاهی IP67 / IP68 و کدهای بین‌المللی GS1')],
                        ],
                    ],
                    [
                        'title' => self::t('۲. نوار ۴ تاییدیه کلیدی (Highlights)'),
                        'fields' => [
                            'licenses_highlights_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('آیتم‌های نوار تاییدیه کلیدی'),
                                'button_label' => self::t('افزودن تاییدیه جدید'),
                                'fields'       => [
                                    'title' => ['type' => 'text', 'label' => self::t('عنوان'), 'default' => self::t('شرکت دانش‌بنیان'), 'width' => 'half'],
                                    'desc'  => ['type' => 'text', 'label' => self::t('توضیح کوتاه'), 'default' => self::t('مورد تایید معاونت علمی ریاست جمهوری'), 'width' => 'half'],
                                ],
                                'default'      => [
                                    ['title' => self::t('شرکت دانش‌بنیان'), 'desc' => self::t('مورد تایید معاونت علمی ریاست جمهوری')],
                                    ['title' => 'ISO 9001:2015', 'desc' => self::t('گواهینامه بین‌المللی مدیریت کیفیت تولید')],
                                    ['title' => self::t('تست آزمایشگاهی IP68'), 'desc' => self::t('گواهی مقاومت کامل در برابر آب و گردوغبار')],
                                    ['title' => self::t('شناسه رسمی GS1 / ستاد'), 'desc' => self::t('کدگذاری بین‌المللی GTIN و ایران‌کد')],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۳. کارت‌ها و تصاویر مجوزها و افتخارات (Grid)'),
                        'fields' => [
                            'licenses_featured_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش باکس ویژه «گواهی شاخص کارخانه» در بالای لیست'), 'default' => 1, 'width' => 'half'],
                            'licenses_featured_badge'   => ['type' => 'text', 'label' => self::t('نشان طلایی باکس گواهی شاخص'), 'default' => self::t('★ گواهی شاخص کارخانه'), 'width' => 'half', 'depends_on' => 'licenses_featured_enabled'],
                            'licenses_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('لیست مجوزها، گواهینامه‌ها و افتخارات (همراه با تصویر و توضیحات)'),
                                'desc'         => self::t('برای هر مجوز می‌توانید تصویر اسکن‌شده گواهینامه، توضیحات کوتاه و کامل، وضعیت اعتبار و لینک PDF را تنظیم کنید. آیتمی که گزینه «گواهی شاخص» آن روشن باشد در باکس ویژه زمردی بالای لیست نمایش داده می‌شود.'),
                                'button_label' => self::t('افزودن مجوز / افتخار جدید'),
                                'fields'       => [
                                    'is_featured' => ['type' => 'toggle', 'label' => self::t('نمایش در باکس ویژه گواهی شاخص (بالای صفحه)'), 'default' => 0],
                                    'image'       => ['type' => 'media', 'label' => self::t('تصویر گواهینامه / مجوز'), 'default' => ''],
                                    'category'    => ['type' => 'text', 'label' => self::t('دسته‌بندی / برچسب'), 'default' => self::t('دانش‌بنیان و فناوری'), 'width' => 'half'],
                                    'code'        => ['type' => 'text', 'label' => self::t('کد / شماره گواهی'), 'default' => 'KB-9904182', 'dir' => 'ltr', 'width' => 'half'],
                                    'title'       => ['type' => 'text', 'label' => self::t('عنوان مجوز یا افتخار'), 'default' => self::t('گواهی شرکت دانش‌بنیان')],
                                    'desc'        => ['type' => 'textarea', 'label' => self::t('توضیحات کوتاه روی کارت')],
                                    'full_desc'   => ['type' => 'textarea', 'label' => self::t('توضیحات تکمیلی و دامنه کاربرد (نمایش در باکس شاخص و پنجره جزئیات)')],
                                    'issuer'      => ['type' => 'text', 'label' => self::t('مرجع صادرکننده'), 'default' => self::t('معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری'), 'width' => 'half'],
                                    'year'        => ['type' => 'text', 'label' => self::t('سال صدور'), 'default' => '۱۴۰۰', 'width' => 'half'],
                                    'validity'    => ['type' => 'text', 'label' => self::t('وضعیت / تاریخ اعتبار (اختیاری)'), 'default' => self::t('معتبر و فعال'), 'width' => 'half'],
                                    'pdf_url'     => ['type' => 'text', 'label' => self::t('لینک فایل PDF مجوز (اختیاری)'), 'default' => '', 'dir' => 'ltr', 'placeholder' => 'https://.../certificate.pdf', 'width' => 'half'],
                                ],
                                'default'      => [
                                    [
                                        'is_featured' => 1,
                                        'image'       => '',
                                        'category'    => self::t('دانش‌بنیان و فناوری'),
                                        'code'        => 'KB-9904182',
                                        'title'       => self::t('گواهی شرکت دانش‌بنیان (معاونت علمی و فناوری ریاست جمهوری)'),
                                        'desc'        => self::t('احراز صلاحیت دانش‌بنیان در زمینه طراحی و تولید سیستم‌های کنترل هوشمند نورپردازی شهری، پوینت لایت‌های پیکسلی قابل آدرس‌دهی و المان‌های نوری مالتی‌مدیا.'),
                                        'full_desc'   => self::t('این گواهینامه پس از ارزیابی فنی خط تولید، آزمایشگاه‌های کنترل کیفیت و بررسی مدارهای طراحی‌شده بومی توسط کارگزاران معاونت علمی ریاست جمهوری صادر شده و امکان عقد قراردادهای مستقیم با دستگاه‌های اجرایی و استفاده از تسهیلات حمایتی مناقصات دانش‌بنیان را فراهم می‌سازد.'),
                                        'issuer'      => self::t('معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری'),
                                        'year'        => '۱۴۰۰',
                                        'validity'    => self::t('تمدید مستمر و فعال'),
                                        'pdf_url'     => '',
                                    ],
                                    [
                                        'is_featured' => 0,
                                        'image'       => '',
                                        'category'    => self::t('استاندارد بین‌المللی'),
                                        'code'        => 'QMS-2015-88412',
                                        'title'       => self::t('گواهینامه بین‌المللی سیستم مدیریت کیفیت ISO 9001:2015'),
                                        'desc'        => self::t('استقرار کامل استانداردهای کنترل کیفیت در خطوط تولید ریسه‌های LED، تزریق رزین، جوش التراسونیک و مونتاژ تابلوهای فرمان صنعتی.'),
                                        'full_desc'   => self::t('ممیزی سالانه تمامی فرآیندهای تأمین قطعه، مونتاژ SMT، تزریق رزین اپوکسی و بسته‌بندی نهایی محصولات روشنایی بر اساس الزامات ISO 9001:2015 انجام شده و ردیابی کامل شماره سریال هر محصول تا ۵ سال تضمین می‌گردد.'),
                                        'issuer'      => self::t('مؤسسه استاندارد و صدور گواهینامه‌های بین‌المللی'),
                                        'year'        => '۱۳۹۸',
                                        'validity'    => self::t('تمدید سالانه فعال'),
                                        'pdf_url'     => '',
                                    ],
                                    [
                                        'is_featured' => 0,
                                        'image'       => '',
                                        'category'    => self::t('آزمون فنی آزمایشگاهی'),
                                        'code'        => 'LAB-IP68-4019',
                                        'title'       => self::t('گواهی آزمون درجه حفاظت نفوذپذیری IP67 و IP68'),
                                        'desc'        => self::t('تأییدیه مقاومت کامل پوینت لایت‌های پیکسلی و ریسه‌های سوزنی و بلوطی عرفان صنعت در برابر غوطه‌وری در آب، نفوذ ریزگردها و شوک حرارتی.'),
                                        'full_desc'   => self::t('نمونه‌های تولیدی تحت آزمون‌های فشار آب مداوم، گردوغبار صنعتی و چرخه حرارتی منفی ۲۰ تا مثبت ۶۰ درجه سانتی‌گراد در آزمایشگاه همکار سازمان ملی استاندارد قرار گرفته و موفق به کسب گواهی کامل IP68 گردیده‌اند.'),
                                        'issuer'      => self::t('آزمایشگاه همکار سازمان ملی استاندارد ایران'),
                                        'year'        => '۱۴۰۱',
                                        'validity'    => self::t('تأییدیه آزمون تیپ'),
                                        'pdf_url'     => '',
                                    ],
                                    [
                                        'is_featured' => 0,
                                        'image'       => '',
                                        'category'    => self::t('شناسه رسمی و صادرات'),
                                        'code'        => 'GS1-62604918',
                                        'title'       => self::t('گواهی عضویت و کدگذاری بین‌المللی کالا (GS1 / ایران‌کد)'),
                                        'desc'        => self::t('ثبت رسمی تمامی محصولات تولیدی با کدهای بین‌المللی GTIN، کد ملی کالا، HS و ISIC جهت عرضه در سامانه تدارکات الکترونیکی دولت (ستاد) و صادرات.'),
                                        'full_desc'   => self::t('کلیه تجهیزات روشنایی شهری، المان‌های نوری و کنترلرها دارای شناسه یکتای ایران‌کد و بارکد بین‌المللی GS1 هستند که فرآیند استعلام بها، اسناد مناقصه و صدور فاکتور رسمی در سامانه ستاد را تسهیل می‌کند.'),
                                        'issuer'      => self::t('مرکز ملی شماره‌گذاری کالا و خدمات ایران'),
                                        'year'        => '۱۳۹۹',
                                        'validity'    => self::t('عضویت دائم فعال'),
                                        'pdf_url'     => '',
                                    ],
                                    [
                                        'is_featured' => 0,
                                        'image'       => '',
                                        'category'    => self::t('افتخارات اجرایی'),
                                        'code'        => 'HON-1403-ESF',
                                        'title'       => self::t('لوح تقدیر مجری برتر پروژه‌های زیباسازی و نورپردازی شهری'),
                                        'desc'        => self::t('تقدیر به‌پاس طراحی، ساخت و اجرای به موقع بیش از ۸۵۰ پروژه شاخص میدانگاهی، تونل نوری و نورپردازی پل در استان‌های اصفهان، البرز، خوزستان، خراسان و قم.'),
                                        'full_desc'   => self::t('ارائه طرح‌های سه‌بعدی اختصاصی، پایبندی به زمان‌بندی نصب پیش از اعیاد و بهره‌گیری از سازه‌های کم‌مصرف با ۲۴ ماه گارانتی تعویض موجب انتخاب عرفان صنعت به‌عنوان مجری برتر از سوی سازمان‌های زیباسازی شد.'),
                                        'issuer'      => self::t('سازمان‌های زیباسازی شهرداری‌های کشور'),
                                        'year'        => self::t('۱۴۰۲ و ۱۴۰۳'),
                                        'validity'    => self::t('لوح افتخار رسمی'),
                                        'pdf_url'     => '',
                                    ],
                                    [
                                        'is_featured' => 0,
                                        'image'       => '',
                                        'category'    => self::t('ثبت اختراع و طرح صنعتی'),
                                        'code'        => 'PAT-1400-39104',
                                        'title'       => self::t('گواهی ثبت طرح صنعتی قاب نگهدارنده ضدسرقت پیکسل (PLT)'),
                                        'desc'        => self::t('طراحی انحصاری ریل و قاب نگهدارنده PLT جهت نصب سریع، منظم و ضدسرقت پوینت لایت‌های پیکسلی در تونل‌های نوری و نماهای شهری.'),
                                        'full_desc'   => self::t('این سازه مکانیکی ثبت‌شده، زمان نصب پوینت لایت در معابر و پل‌های شهری را تا ۶۰ درصد کاهش داده و با مکانیزم قفل مخفی مانع سرقت یا جابه‌جایی چراغ‌ها در اثر باد و لرزش می‌شود.'),
                                        'issuer'      => self::t('مرکز مالکیت معنوی قوه قضائیه'),
                                        'year'        => '۱۴۰۰',
                                        'validity'    => self::t('مالکیت معنوی انحصاری'),
                                        'pdf_url'     => '',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۴. باکس ویژه مناقصات و سامانه ستاد (Tenders)'),
                        'fields' => [
                            'licenses_tender_badge'     => ['type' => 'text', 'label' => self::t('برچسب بالای باکس'), 'default' => self::t('ویژه شهرداری‌ها، دهیاری‌ها و دستگاه‌های اجرایی')],
                            'licenses_tender_title'     => ['type' => 'text', 'label' => self::t('تیتر باکس مناقصات'), 'default' => self::t('آمادگی کامل جهت عقد قراردادهای رسمی و عرضه در سامانه تدارکات الکترونیکی دولت (ستاد)')],
                            'licenses_tender_desc'      => ['type' => 'textarea', 'label' => self::t('توضیحات باکس مناقصات'), 'default' => self::t('تمامی محصولات تولیدی شرکت دانش‌بنیان عرفان صنعت اصفهان دارای کد ملی کالا، کد بین‌المللی GS1 (GTIN)، کد HS گمرکی و کد ISIC صنعتی بوده و مستندات آزمایشگاهی آن‌ها جهت پیوست در اسناد مناقصه و خریدهای دولتی آماده ارائه به کارفرمایان محترم است.')],
                            'licenses_tender_bullets'   => [
                                'type'         => 'repeater',
                                'label'        => self::t('مزایای قراردادهای رسمی'),
                                'button_label' => self::t('افزودن مزیت جدید'),
                                'fields'       => [
                                    'text' => ['type' => 'text', 'label' => self::t('متن مزیت'), 'default' => self::t('ارائه پیش‌فاکتور رسمی ممهور در کمتر از ۲ ساعت کاری')],
                                ],
                                'default'      => [
                                    ['text' => self::t('ارائه پیش‌فاکتور رسمی ممهور در کمتر از ۲ ساعت کاری')],
                                    ['text' => self::t('پیوست برگه‌های آنالیز فنی و گواهی‌های آزمایشگاهی IP67 / IP68')],
                                    ['text' => self::t('امکان بازدید حضوری هیئت‌های کارشناسی از خطوط تولید کارخانه')],
                                    ['text' => self::t('ضمانت‌نامه معتبر ۲۴ ماهه تعویض و ۵ سال خدمات پس از فروش')],
                                ],
                            ],
                            'licenses_tender_box_title' => ['type' => 'text', 'label' => self::t('تیتر کارت دریافت مستندات'), 'default' => self::t('دریافت مستندات و کاتالوگ رسمی'), 'width' => 'half'],
                            'licenses_tender_box_desc'  => ['type' => 'text', 'label' => self::t('توضیح کارت دریافت مستندات'), 'default' => self::t('جهت دریافت فایل PDF گواهینامه‌ها و استعلام بهای محصولات با واحد فروش کارخانه تماس بگیرید:'), 'width' => 'half'],
                            'licenses_tender_btn_text'  => ['type' => 'text', 'label' => self::t('متن دکمه فروشگاه'), 'default' => self::t('مشاهده محصولات دارای شناسه رسمی'), 'width' => 'half'],
                            'licenses_tender_btn_url'   => ['type' => 'text', 'label' => self::t('لینک دکمه فروشگاه'), 'default' => '/shop/', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 9.7 برگه سوالات متداول (FAQ) */
            'faq_page' => [
                'label' => self::t('برگه سوالات متداول'),
                'icon'  => 'dashicons-editor-help',
                'panels' => [
                    [
                        'title' => self::t('چینش، ترتیب و نمایش سکشن‌های سوالات متداول'),
                        'fields' => [
                            'faq_page_sections_order' => [
                                'type'    => 'sortable',
                                'label'   => self::t('چیدمان، ترتیب نمایش و فعال/غیرفعال‌سازی سکشن‌های برگه سوالات متداول'),
                                'desc'    => self::t('سکشن‌ها را با کشیدن و رها کردن (Drag & Drop) جابه‌جا کنید و نمایش هر سکشن را با کلید کنار آن فعال یا غیرفعال نمایید.'),
                                'default' => 'hero,highlights,accordions,cta',
                                'choices' => [
                                    'hero'       => self::t('۱. بنر هیرو، آمار و جستجوی زنده'),
                                    'highlights' => self::t('۲. نوار کارت‌های موضوعی و دسترسی سریع'),
                                    'accordions' => self::t('۳. فهرست پرسش و پاسخ‌ها و فیلتر دسته‌بندی'),
                                    'cta'        => self::t('۴. باکس فراخوان مشاوره و اطلاعات تماس'),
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
                        'title' => self::t('۱. سکشن هیرو و جستجوی زنده (Hero)'),
                        'fields' => [
                            'faq_page_kicker'             => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر'), 'default' => self::t('راهنما و پاسخ به پرسش‌های شما'), 'width' => 'half'],
                            'faq_page_hero_badge_hours'   => ['type' => 'text', 'label' => self::t('نشان وضعیت پاسخگویی در نوار آمار'), 'default' => self::t('پاسخگویی سریع کارشناسان کارخانه'), 'width' => 'half'],
                            'faq_page_title'              => ['type' => 'text', 'label' => self::t('تیتر اصلی برگه سوالات متداول'), 'default' => self::t('سوالات متداول'), 'width' => 'half'],
                            'faq_page_title_highlight'    => ['type' => 'text', 'label' => self::t('بخش رنگی تیتر (اختیاری)'), 'default' => self::t('مشتریان و کارفرمایان عرفان صنعت'), 'width' => 'half'],
                            'faq_page_desc'               => ['type' => 'textarea', 'label' => self::t('توضیحات زیر تیتر هیرو'), 'default' => self::t('در این بخش، تمامی سوالات پرتکرار مشتریان عرفان صنعت درباره محصولات، خدمات، استانداردهای کیفیت، نحوه خرید و پروژه‌های شهری و صنعتی را پیدا خواهید کرد.')],
                            'faq_page_search_enabled'     => ['type' => 'toggle', 'label' => self::t('نمایش باکس جستجوی زنده فوری در هیرو'), 'default' => 1, 'width' => 'half'],
                            'faq_page_hero_stats_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش نوار آمار (تعداد سوالات و دسته‌ها)'), 'default' => 1, 'width' => 'half'],
                            'faq_page_search_placeholder' => ['type' => 'text', 'label' => self::t('متن راهنمای داخل کادر جستجو (Placeholder)'), 'default' => self::t('عبارت یا موضوع مورد نظر خود را جستجو کنید... (مثلاً: گارانتی، IP68، سفارش)'), 'depends_on' => 'faq_page_search_enabled'],
                        ],
                    ],
                    [
                        'title' => self::t('۲. نوار کارت‌های موضوعی و دسترسی سریع (Highlights)'),
                        'fields' => [
                            'faq_page_highlights_mode' => [
                                'type'    => 'select',
                                'label'   => self::t('حالت ساخت کارت‌های موضوعی'),
                                'default' => 'auto',
                                'choices' => [
                                    'auto'   => self::t('ساخت خودکار از دسته‌بندی‌های سوالات متداول (پیشنهادی)'),
                                    'custom' => self::t('کارت‌های سفارشی زیر'),
                                ],
                            ],
                            'faq_page_highlights_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('کارت‌های موضوعی دسترسی سریع'),
                                'desc'         => self::t('در حالت «خودکار»، عنوان هر دسته از لیست سوالات خوانده می‌شود و توضیح متناظر از این بخش (بر اساس نام دسته‌بندی هدف یا ترتیب) نمایش داده می‌شود.'),
                                'button_label' => self::t('افزودن کارت موضوعی'),
                                'fields'       => [
                                    'title'           => ['type' => 'text', 'label' => self::t('عنوان کارت'), 'default' => self::t('راهنمای ثبت سفارش برای مشتریان'), 'width' => 'half'],
                                    'category_target' => ['type' => 'text', 'label' => self::t('نام دسته‌بندی هدف برای فیلتر'), 'default' => self::t('راهنمای ثبت سفارش برای مشتریان'), 'width' => 'half'],
                                    'desc'            => ['type' => 'text', 'label' => self::t('توضیح کوتاه کارت'), 'default' => self::t('روش‌های خرید، صدور پیش‌فاکتور و ثبت سفارش پروژه‌های سفارشی')],
                                ],
                                'default' => [
                                    [
                                        'title'           => self::t('راهنمای ثبت سفارش برای مشتریان'),
                                        'category_target' => self::t('راهنمای ثبت سفارش برای مشتریان'),
                                        'desc'            => self::t('روش‌های خرید، اطلاعات مورد نیاز سفارش، صدور پیش‌فاکتور و پیگیری'),
                                    ],
                                    [
                                        'title'           => self::t('محصولات و تولیدات شرکت'),
                                        'category_target' => self::t('محصولات و تولیدات شرکت'),
                                        'desc'            => self::t('معرفی تجهیزات نورپردازی شهری، استاندارد IP68 و کنترل هوشمند'),
                                    ],
                                    [
                                        'title'           => self::t('خدمات فنی و پشتیبانی محصولات'),
                                        'category_target' => self::t('خدمات فنی و پشتیبانی محصولات'),
                                        'desc'            => self::t('گارانتی تعمیر و تعویض، مشاوره پیش از نصب و آموزش کاربری'),
                                    ],
                                    [
                                        'title'           => self::t('درباره شرکت و پروژه‌های اجرایی'),
                                        'category_target' => self::t('درباره شرکت و پروژه‌های اجرایی'),
                                        'desc'            => self::t('سوابق پروژه‌های شهری، همکاری با شهرداری‌ها و حضور در نمایشگاه‌ها'),
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۳. فهرست پرسش و پاسخ‌ها و فیلترها (Accordions)'),
                        'fields' => [
                            'faq_page_layout' => [
                                'type'    => 'select',
                                'label'   => self::t('چیدمان بخش پرسش و پاسخ‌ها'),
                                'default' => 'sidebar',
                                'width'   => 'half',
                                'choices' => [
                                    'sidebar' => self::t('سایدبار دسته‌بندی چسبان + لیست سوالات (دو ستونه)'),
                                    'tabs'    => self::t('تب‌های افقی دسته‌بندی بالای لیست (متمرکز)'),
                                ],
                            ],
                            'faq_page_category_filter_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش فیلتر دسته‌بندی‌ها'), 'default' => 1, 'width' => 'half'],
                            'faq_page_expand_all_enabled'       => ['type' => 'toggle', 'label' => self::t('نمایش دکمه «باز / بستن همه»'), 'default' => 1, 'width' => 'half'],
                            'faq_page_first_open'               => ['type' => 'toggle', 'label' => self::t('باز بودن اولین سوال به‌صورت پیش‌فرض'), 'default' => 1, 'width' => 'half'],
                            'faq_page_single_open'              => ['type' => 'toggle', 'label' => self::t('حالت تک‌آکاردئون (با باز شدن هر سوال، بقیه بسته شوند)'), 'default' => 0, 'width' => 'half'],
                            'faq_page_copy_link_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش دکمه «کپی لینک مستقیم» برای هر سوال'), 'default' => 1, 'width' => 'half'],
                            'faq_page_empty_title'              => ['type' => 'text', 'label' => self::t('تیتر پیام نبود نتیجه در جستجو'), 'default' => self::t('نتیجه‌ای برای جستجوی شما یافت نشد'), 'width' => 'half'],
                            'faq_page_empty_desc'               => ['type' => 'text', 'label' => self::t('توضیح پیام نبود نتیجه در جستجو'), 'default' => self::t('واژه دیگری را امتحان کنید یا مستقیماً با کارشناسان فنی عرفان صنعت تماس بگیرید.'), 'width' => 'half'],
                            'faq_page_items' => [
                                'type'         => 'repeater',
                                'label'        => self::t('لیست پرسش و پاسخ‌ها'),
                                'button_label' => self::t('افزودن سوال جدید'),
                                'fields'       => [
                                    'category' => ['type' => 'text', 'label' => self::t('دسته‌بندی'), 'default' => self::t('راهنمای ثبت سفارش برای مشتریان'), 'width' => 'half'],
                                    'question' => ['type' => 'text', 'label' => self::t('متن سوال'), 'default' => self::t('چگونه می‌توانم محصولات شرکت عرفان صنعت را خریداری کنم؟'), 'width' => 'half'],
                                    'answer'   => ['type' => 'textarea', 'label' => self::t('پاسخ کامل'), 'default' => self::t('برای ثبت سفارش با تیم فروش شرکت تماس بگیرید یا از طریق فرم تماس اقدام کنید.')],
                                ],
                                'default' => self::getDefaultFaqItems(),
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('۴. باکس فراخوان مشاوره و تماس (CTA)'),
                        'fields' => [
                            'faq_page_cta_kicker'          => ['type' => 'text', 'label' => self::t('برچسب بالای تیتر فراخوان'), 'default' => self::t('پشتیبانی مهندسی و مشاوره فروش کارخانه'), 'width' => 'half'],
                            'faq_page_cta_show_info_cards' => ['type' => 'toggle', 'label' => self::t('نمایش ۳ کارت اطلاعات تماس (تلفن، ایمیل، ساعات کاری)'), 'default' => 1, 'width' => 'half'],
                            'faq_page_cta_title'           => ['type' => 'text', 'label' => self::t('تیتر باکس تماس سوالات متداول'), 'default' => self::t('پاسخ سوال خود را نیافتید؟'), 'width' => 'half'],
                            'faq_page_cta_phone'           => ['type' => 'text', 'label' => self::t('شماره تماس اختصاصی (خالی = تلفن پیش‌فرض قالب)'), 'default' => '', 'width' => 'half'],
                            'faq_page_cta_desc'            => ['type' => 'textarea', 'label' => self::t('توضیح باکس تماس سوالات متداول'), 'default' => self::t('کارشناسان فنی و فروش عرفان صنعت اصفهان آماده پاسخگویی به پرسش‌های تخصصی، ارائه پیش‌طرح نورپردازی و صدور پیش‌فاکتور رسمی هستند.')],
                            'faq_page_cta_primary_text'    => ['type' => 'text', 'label' => self::t('متن دکمه اصلی (تماس)'), 'default' => self::t('تماس مستقیم با کارشناسان فروش'), 'width' => 'half'],
                            'faq_page_cta_secondary_text'  => ['type' => 'text', 'label' => self::t('متن دکمه دوم'), 'default' => self::t('ارسال پیام و درخواست مشاوره'), 'width' => 'half'],
                            'faq_page_cta_secondary_url'   => ['type' => 'text', 'label' => self::t('لینک دکمه دوم'), 'default' => '/contact/', 'width' => 'half'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 10. فوتر سازمانی */
            'footer' => [
                'label' => self::t('فوتر سازمانی'),
                'icon'  => 'dashicons-feedback',
                'panels' => [
                    [
                        'title' => self::t('نمایش و چیدمان بخش‌های فوتر'),
                        'fields' => [
                            'footer_badges_enabled'      => ['type' => 'toggle', 'label' => self::t('نمایش نشان‌های استاندارد (ISO/GS1/ستاد)'), 'default' => 1, 'width' => 'half'],
                            'footer_quick_links_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش ستون دسترسی سریع'), 'default' => 1, 'width' => 'half'],
                            'footer_cats_enabled'        => ['type' => 'toggle', 'label' => self::t('نمایش ستون دسته‌بندی محصولات'), 'default' => 1, 'width' => 'half'],
                            'footer_contact_enabled'     => ['type' => 'toggle', 'label' => self::t('نمایش ستون اطلاعات تماس کارخانه'), 'default' => 1, 'width' => 'half'],
                            'footer_back_to_top_enabled' => ['type' => 'toggle', 'label' => self::t('نمایش دکمه بازگشت به بالا در فوتر'), 'default' => 1, 'width' => 'half'],
                        ],
                    ],
                    [
                        'title' => self::t('هویت برند، معرفی و نشان‌های فوتر'),
                        'fields' => [
                            'footer_logo_image'    => ['type' => 'image', 'label' => self::t('لوگوی تصویری اختصاصی فوتر (اختیاری)'), 'desc' => self::t('در صورت انتخاب تصویر، به‌جای باکس متنی لوگو در فوتر نمایش داده می‌شود.'), 'default' => ''],
                            'footer_logo_text'     => ['type' => 'text', 'label' => self::t('مخفف متنی لوگو در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از مخفف برند در تب عمومی استفاده می‌شود.'), 'default' => '', 'placeholder' => 'ESE', 'width' => 'third'],
                            'footer_brand_title'   => ['type' => 'text', 'label' => self::t('نام برند در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از نام رسمی شرکت در تب عمومی استفاده می‌شود.'), 'default' => '', 'placeholder' => self::t('عرفان صنعت اصفهان'), 'width' => 'third'],
                            'footer_brand_tagline' => ['type' => 'text', 'label' => self::t('شعار برند در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از شعار سازمانی در تب عمومی استفاده می‌شود.'), 'default' => '', 'placeholder' => self::t('شرکت دانش‌بنیان نورپردازی شهری و صنعتی'), 'width' => 'third'],
                            'footer_about'         => ['type' => 'textarea', 'label' => self::t('متن معرفی شرکت در فوتر'), 'default' => self::t('طراح و تولیدکننده تجهیزات نورپردازی پیشرفته، المان‌های نوری تزئینی، درختان نوری هوشمند، خورشیدنماها، ریسه‌های LED (بلوطی، فندقی، سوزنی IP68) و پوینت لایت پیکسل با ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.')],
                            'footer_badges'        => [
                                'type'         => 'repeater',
                                'label'        => self::t('نشان‌ها و برچسب‌های استاندارد فوتر'),
                                'button_label' => self::t('افزودن نشان جدید'),
                                'default'      => self::getDefaultFooterBadges(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => self::t('نمایش'), 'default' => 1, 'width' => 'half'],
                                    'label'   => ['type' => 'text', 'label' => self::t('متن نشان'), 'default' => '', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('ستون دسترسی سریع فوتر'),
                        'fields' => [
                            'footer_quick_links_title' => ['type' => 'text', 'label' => self::t('عنوان ستون دسترسی سریع'), 'default' => self::t('دسترسی سریع')],
                            'footer_quick_links'       => [
                                'type'         => 'repeater',
                                'label'        => self::t('آیتم‌های ستون دسترسی سریع'),
                                'desc'         => self::t('در فیلد آدرس می‌توانید کلید برگه (مانند shop, projects, services, licenses, faq, warranty, recruitment, blog) یا آدرس دلخواه (/page/ یا https://...) وارد کنید.'),
                                'button_label' => self::t('افزودن لینک دسترسی سریع'),
                                'default'      => self::getDefaultFooterQuickLinks(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => self::t('فعال'), 'default' => 1, 'width' => 'half'],
                                    'new_tab' => ['type' => 'toggle', 'label' => self::t('باز شدن در تب جدید'), 'default' => 0, 'width' => 'half'],
                                    'title'   => ['type' => 'text', 'label' => self::t('عنوان لینک'), 'default' => '', 'width' => 'half'],
                                    'url'     => ['type' => 'text', 'label' => self::t('آدرس لینک یا کلید برگه'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('ستون دسته‌بندی محصولات فوتر'),
                        'fields' => [
                            'footer_cats_title' => ['type' => 'text', 'label' => self::t('عنوان ستون دسته‌بندی محصولات'), 'default' => self::t('دسته‌بندی محصولات')],
                            'footer_cats_links' => [
                                'type'         => 'repeater',
                                'label'        => self::t('آیتم‌های ستون دسته‌بندی محصولات'),
                                'desc'         => self::t('در فیلد لینک می‌توانید اسلاگ دسته‌بندی محصول (مانند point-light, light-tree) برای پیوند خودکار یا آدرس سفارشی وارد کنید.'),
                                'button_label' => self::t('افزودن دسته‌بندی به فوتر'),
                                'default'      => self::getDefaultFooterCategories(),
                                'fields'       => [
                                    'enabled' => ['type' => 'toggle', 'label' => self::t('فعال'), 'default' => 1, 'width' => 'half'],
                                    'new_tab' => ['type' => 'toggle', 'label' => self::t('باز شدن در تب جدید'), 'default' => 0, 'width' => 'half'],
                                    'title'   => ['type' => 'text', 'label' => self::t('عنوان نمایشی دسته‌بندی'), 'default' => '', 'width' => 'half'],
                                    'url'     => ['type' => 'text', 'label' => self::t('اسلاگ دسته‌بندی یا آدرس دلخواه'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('اطلاعات تماس، کپی‌رایت و شبکه‌های اجتماعی'),
                        'fields' => [
                            'footer_contact_title'    => ['type' => 'text', 'label' => self::t('عنوان ستون اطلاعات تماس'), 'default' => self::t('اطلاعات تماس کارخانه')],
                            'footer_address'          => ['type' => 'textarea', 'label' => self::t('نشانی در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از نشانی کارخانه در برگه تماس با ما استفاده می‌شود.'), 'default' => ''],
                            'footer_phone_factory'    => ['type' => 'text', 'label' => self::t('تلفن ثابت کارخانه در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از شماره کارخانه در تب هدر استفاده می‌شود.'), 'default' => '', 'width' => 'half'],
                            'footer_email'            => ['type' => 'text', 'label' => self::t('ایمیل سازمانی در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از ایمیل تماس در برگه تماس با ما استفاده می‌شود.'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                            'footer_sales_label'      => ['type' => 'text', 'label' => self::t('عنوان سمت خط فروش در فوتر'), 'default' => self::t('مدیر فروش'), 'width' => 'third'],
                            'sales_manager_name'      => ['type' => 'text', 'label' => self::t('نام مدیر فروش در فوتر'), 'default' => self::t('آقای محمدعلی قربانی'), 'width' => 'third'],
                            'footer_phone_sales'      => ['type' => 'text', 'label' => self::t('شماره همراه فروش در فوتر (اختیاری)'), 'desc' => self::t('در صورت خالی بودن، از شماره فروش در تب هدر استفاده می‌شود.'), 'default' => '', 'width' => 'third'],
                            'working_hours'           => ['type' => 'text', 'label' => self::t('ساعات کاری کارخانه و دفتر'), 'default' => self::t('شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر'), 'width' => 'half'],
                            'footer_back_to_top_text' => ['type' => 'text', 'label' => self::t('متن دکمه بازگشت به بالا'), 'default' => self::t('بازگشت به بالا'), 'width' => 'half'],
                            'footer_copyright'        => ['type' => 'text', 'label' => self::t('متن کپی‌رایت انتهای فوتر'), 'default' => self::t('© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.')],
                            'social_telegram'         => ['type' => 'text', 'label' => self::t('لینک کانال تلگرام'), 'default' => 'https://t.me/erfansanat'],
                            'social_instagram'        => ['type' => 'text', 'label' => self::t('لینک پیج اینستاگرام'), 'default' => 'https://instagram.com/erfansanat'],
                            'social_aparat'           => ['type' => 'text', 'label' => self::t('لینک کانال آپارات'), 'default' => 'https://aparat.com/erfansanat'],
                        ],
                    ],
                ],
            ],

            /* ------------------------------------------------------------- 11. سئو، اسکیما و اسکریپت‌ها */
            'seo_scripts' => [
                'label' => self::t('سئو و کدهای سفارشی'),
                'icon'  => 'dashicons-admin-site-alt3',
                'panels' => [
                    [
                        'title' => self::t('داده‌های ساختاریافته Google Schema'),
                        'fields' => [
                            'schema_enable'     => ['type' => 'toggle', 'label' => self::t('تزریق اتوماتیک اسکیماهای JSON-LD'), 'default' => 1],
                            'schema_faq_enable' => ['type' => 'toggle', 'label' => self::t('تزریق اسکیمای سوالات متداول (FAQPage)'), 'default' => 1, 'depends_on' => 'schema_enable'],
                            'schema_org_name'   => ['type' => 'text', 'label' => self::t('نام سازمان در اسکیما'), 'default' => self::t('شرکت دانش‌بنیان عرفان صنعت اصفهان'), 'depends_on' => 'schema_enable'],
                            'schema_factory_latitude' => ['type' => 'text', 'label' => self::t('عرض جغرافیایی کارخانه'), 'desc' => self::t('عدد اعشاری از ‎−۹۰ تا ۹۰؛ بدون مقدار، مختصات منتشر نمی‌شود.'), 'default' => '', 'dir' => 'ltr', 'width' => 'half', 'depends_on' => 'schema_enable'],
                            'schema_factory_longitude' => ['type' => 'text', 'label' => self::t('طول جغرافیایی کارخانه'), 'desc' => self::t('عدد اعشاری از ‎−۱۸۰ تا ۱۸۰.'), 'default' => '', 'dir' => 'ltr', 'width' => 'half', 'depends_on' => 'schema_enable'],
                            'schema_factory_phone' => ['type' => 'text', 'label' => self::t('تلفن کارخانه برای اسکیما'), 'desc' => self::t('با کد کشور وارد کنید؛ در صورت خالی بودن از شمارهٔ فروش استفاده می‌شود.'), 'default' => '', 'dir' => 'ltr', 'depends_on' => 'schema_enable'],
                            'schema_return_warranty_days' => ['type' => 'number', 'label' => self::t('مدت گارانتی و مهلت مرجوعی (روز)'), 'desc' => self::t('مرجوعی در کل دوره گارانتی و طبق شرایط گارانتی است و هزینه برگشت با مشتری است. پیش‌فرض ۷۳۰ روز (۲۴ ماه)، خالی گذاشتن هم ۷۳۰ ذخیره می‌کند؛ عدد ۰ سیاست بازگشت را در اسکیمای محصول منتشر نمی‌کند. هر محصول می‌تواند در تب «همگانی» ووکامرس مقدار خودش را داشته باشد.'), 'default' => 730, 'empty_as_default' => true, 'min' => 0, 'max' => 3650, 'width' => 'half', 'depends_on' => 'schema_enable'],
                            'schema_factory_hours' => [
                                'type'         => 'repeater',
                                'label'        => self::t('ساعت کاری کارخانه برای اسکیما'),
                                'desc'         => self::t('برای هر روز کاری یک ردیف اضافه کنید و ساعت‌ها را به شکل 07:00 و 16:30 وارد کنید. روزهای تعطیل را وارد نکنید.'),
                                'button_label' => self::t('افزودن روز کاری'),
                                'default'      => [],
                                'depends_on'   => 'schema_enable',
                                'fields' => [
                                    'day' => ['type' => 'select', 'label' => self::t('روز هفته'), 'default' => 'Saturday', 'choices' => ['Saturday' => self::t('شنبه'), 'Sunday' => self::t('یکشنبه'), 'Monday' => self::t('دوشنبه'), 'Tuesday' => self::t('سه‌شنبه'), 'Wednesday' => self::t('چهارشنبه'), 'Thursday' => self::t('پنجشنبه'), 'Friday' => self::t('جمعه')]],
                                    'opens' => ['type' => 'text', 'label' => self::t('شروع'), 'default' => '', 'dir' => 'ltr'],
                                    'closes' => ['type' => 'text', 'label' => self::t('پایان'), 'default' => '', 'dir' => 'ltr'],
                                ],
                            ],
                            // Prices are always converted to IRR before output (SEO-15);
                            // a free-text currency label only produced unit errors.
                        ],
                    ],
                    [
                        'title' => self::t('متادیتا، شبکه‌های اجتماعی و زبان‌ها'),
                        'fields' => [
                            'meta_og_enable'       => ['type' => 'toggle', 'label' => self::t('تولید متاتگ‌های OpenGraph و Twitter Cards'), 'default' => 1],
                            'hreflang_enable'      => ['type' => 'toggle', 'label' => self::t('تولید اتوماتیک تگ‌های زبان (Hreflang)'), 'default' => 1],
                            // #33 language map: /en and /ar are separate WordPress installs, linked per page.
                            'lang_map_enable'      => ['type' => 'toggle', 'label' => self::t('نقشه زبان‌ها (سایت‌های جدای /en و /ar)'), 'desc' => self::t('روشن: تگ‌های hreflang از جدول «عرفان صنعت › نقشه زبان‌ها» ساخته می‌شوند، ریدایرکت قدیمی /en و /ar به فارسی خاموش می‌شود و سوییچر زبان هدر قابل استفاده است. قبل از روشن کردن، جدول را پر و لینک‌ها را بررسی کنید.'), 'default' => 0],
                            'lang_map_base_en'     => ['type' => 'text', 'label' => self::t('آدرس پایه سایت انگلیسی'), 'desc' => self::t('مثل https://erfansanat.com/en/ ؛ خالی یعنی همین دامنه با /en/'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                            'lang_map_base_ar'     => ['type' => 'text', 'label' => self::t('آدرس پایه سایت عربی'), 'desc' => self::t('مثل https://erfansanat.com/ar/ ؛ خالی یعنی همین دامنه با /ar/'), 'default' => '', 'dir' => 'ltr', 'width' => 'half'],
                            'lang_map_keep_legacy_redirects' => ['type' => 'toggle', 'label' => self::t('نگه‌داشتن ریدایرکت قدیمی /en و /ar به فارسی'), 'desc' => self::t('فقط برای دوره گذار. وقتی سایت‌های انگلیسی و عربی بالا هستند خاموش بماند.'), 'default' => 0, 'depends_on' => 'lang_map_enable'],
                            'seo_default_og_image' => ['type' => 'image', 'label' => self::t('تصویر پیش‌فرض اشتراک‌گذاری شبکه‌های اجتماعی (OG Image)'), 'default' => ''],
                        ],
                    ],
                    [
                        'title' => self::t('بهینه‌سازی، سرعت و بارگذاری (Performance & DeBloat)'),
                        'desc'  => self::t('مدیریت و غیرفعال‌سازی اسکریپت‌ها، استایل‌ها و درخواست‌های غیرضروری برای افزایش سرعت بارگذاری.'),
                        'fields' => [
                            'perf_clean_head'      => ['type' => 'toggle', 'label' => self::t('پاکسازی تگ‌های غیرضروری هدر (Clean Head)'), 'default' => 1],
                            'perf_no_emoji'        => ['type' => 'toggle', 'label' => self::t('غیرفعال‌سازی ایموجی‌های وردپرس (Disable Emojis)'), 'default' => 1],
                            'perf_debloat_blocks'  => ['type' => 'toggle', 'label' => self::t('حذف استایل‌های بلوک در صفحات غیربلوکی (Block Styles DeBloat)'), 'default' => 1],
                            'perf_defer_wc_jquery' => ['type' => 'toggle', 'label' => self::t('بارگذاری با تأخیر jQuery در صفحات فروشگاه'), 'desc' => self::t('سرعت رندر صفحات ووکامرس را بهتر می‌کند. اگر افزونه‌ای به بارگذاری فوری jQuery وابسته بود، خاموشش کنید.'), 'default' => 1],
                            'perf_debloat_wc'      => ['type' => 'toggle', 'label' => self::t('حذف استایل و اسکریپت ووکامرس در صفحات غیرفروشگاهی (WC Asset Trimming)'), 'default' => 1],
                            'perf_no_embeds'       => ['type' => 'toggle', 'label' => self::t('غیرفعال‌سازی اسکریپت‌های توکار وردپرس (Disable WP Embed)'), 'default' => 1],
                            'perf_disable_xmlrpc'  => ['type' => 'toggle', 'label' => self::t('غیرفعال‌سازی کامل پروتکل XML-RPC و پینگ‌بک'), 'default' => 1],
                            'perf_preload_fonts'     => ['type' => 'toggle', 'label' => self::t('پیش‌بارگذاری فونت‌های اصلی وزیرمتن (Preload WOFF2)'), 'default' => 1],
                            'perf_preload_lcp'       => ['type' => 'toggle', 'label' => self::t('پیش‌بارگذاری تصویر بنر صفحه اصلی (Preload LCP Hero)'), 'default' => 1],
                            'perf_gpu_static_blobs'  => [
                                'type'    => 'toggle',
                                'label'   => self::t('هاله‌های پس‌زمینه ایستا (توقف انیمیشن مداوم GPU)'),
                                'desc'    => self::t('حلقه مداوم حرکت هاله‌های نوری پس‌زمینه (esAmbientFloat) را متوقف می‌کند تا مصرف GPU و باتری در موبایل کاهش یابد؛ ظاهر نرم هاله‌ها حفظ می‌شود.'),
                                'default' => 1,
                            ],
                            'perf_gpu_footer_radial' => [
                                'type'    => 'toggle',
                                'label'   => self::t('جایگزینی بلور سنگین فوتر (blur-130px) با گرادیان سبک'),
                                'desc'    => self::t('به‌جای فیلتر سنگین blur-[130px] در پس‌زمینه فوتر، از گرادیان شعاعی سبک و کم‌مصرف استفاده می‌کند.'),
                                'default' => 1,
                            ],
                            'perf_gpu_light_glass'   => [
                                'type'    => 'toggle',
                                'label'   => self::t('سبک‌سازی افکت شیشه‌ای ناچ هیرو، تیتر و کارت‌ها'),
                                'desc'    => self::t('بلور ناچ هیرو را از 40px به 16px کاهش می‌دهد، بازرسمی مداوم شیمر تیتر را متوقف می‌کند و بلور کارت‌های تکراری را با سطح نیمه‌شفاف شارپ جایگزین می‌کند.'),
                                'default' => 1,
                            ],
                            'perf_early_hints'       => [
                                'type'    => 'toggle',
                                'label'   => self::t('ارسال هدر HTTP Early Hints (لایت‌اسپید)'),
                                'desc'    => self::t('هدرهای استاندارد Link Preload را برای فونت اصلی و تصویر LCP ارسال می‌کند تا وب‌سرور LiteSpeed آن‌ها را به‌صورت HTTP 103 Early Hints پیش‌بارگذاری کند.'),
                                'default' => 1,
                            ],
                            'perf_object_cache_menu' => [
                                'type'    => 'toggle',
                                'label'   => self::t('کش مگامنوی دسکتاپ در Object Cache (Redis / Memcached)'),
                                'desc'    => self::t('خروجی HTML مگامنوی اصلی را در کش حافظه (Redis / Memcached) نگهداری می‌کند و هنگام تغییر فهرست یا دسته‌بندی‌ها به‌طور خودکار پاکسازی می‌شود.'),
                                'default' => 1,
                            ],
                            'perf_object_cache_search' => [
                                'type'    => 'toggle',
                                'label'   => self::t('کش جستجوی زنده هدر در Object Cache (Redis / Memcached)'),
                                'desc'    => self::t('نتایج جستجوی زنده AJAX را با پاکسازی خودکار هنگام انتشار/ویرایش محصول یا پروژه در حافظه کش می‌کند تا از اسکن مکرر دیتابیس جلوگیری شود.'),
                                'default' => 1,
                            ],
                        ],
                    ],
                    [
                        'title' => self::t('کدهای سفارشی CSS و جاوااسکریپت'),
                        'desc'  => self::t('کدهای مورد نیاز برای گوگل آنالیتیکس، تگ منیجر یا استایل‌های اختصاصی.'),
                        'fields' => [
                            'custom_css'        => ['type' => 'code', 'label' => self::t('استایل‌های سفارشی (Custom CSS)')],
                            'header_scripts'    => ['type' => 'code', 'label' => self::t('اسکریپت‌های هدر (<head>)')],
                            'footer_scripts'    => ['type' => 'code', 'label' => self::t('اسکریپت‌های فوتر (قبل از </body>)')],
                        ],
                    ],
                ],
            ],
            'more_settings' => [
                'label' => self::t('تنظیمات بیشتر'),
                'icon'  => 'dashicons-admin-tools',
                'panels' => [
                    [
                        'id'    => 'panel-backup-restore',
                        'title' => self::t('پشتیبان‌گیری و انتقال تنظیمات'),
                        'icon'  => 'dashicons-database-export',
                        'desc'  => self::t('دریافت نسخه پشتیبان (JSON)، بازگردانی تنظیمات و انتقال امن داده‌ها بین سایت‌ها.'),
                        'fields' => [],
                    ],
                    [
                        'id'    => 'panel-reset-maintenance',
                        'title' => self::t('بازنشانی و نگهداری سیستم'),
                        'icon'  => 'dashicons-image-rotate',
                        'desc'  => self::t('بازنشانی مقادیر به پیش‌فرض‌های اولیه کارخانه و مشخصات فنی سرور و هاستینگ.'),
                        'fields' => [],
                    ],
                    [
                        'id'    => 'panel-elementor-compat',
                        'title' => self::t('سازگاری با المنتور و عیب‌یابی'),
                        'icon'  => 'dashicons-admin-plugins',
                        'desc'  => self::t('کنترل جداسازی CSS، محافظت غیرتخریبی از برگه‌های اختصاصی قالب و گزارش زنده وضعیت متادیتای المنتور در دیتابیس.'),
                        'fields' => [],
                    ],
                    [
                        'id'    => 'panel-theme-pages',
                        'title' => self::t('بررسی و ساخت خودکار برگه‌های قالب'),
                        'icon'  => 'dashicons-admin-page',
                        'desc'  => self::t('بررسی خودکار تمام برگه‌های موردنیاز قالب (مانند گارانتی، سوالات متداول، مجوزها و...)، ساخت برگه‌های مفقود و درون‌ریزی قالب و تنظیمات پیش‌فرض آن‌ها.'),
                        'fields' => [],
                    ],
                    [
                        'id'    => 'panel-bug-fixer',
                        'title' => self::t('باگ فیکسر'),
                        'icon'  => 'dashicons-hammer',
                        'desc'  => self::t('شناسایی و رفع خودکار باگ‌های دیتابیس، دسته‌بندی‌های تکراری خالی پروژه‌ها/شهرها، لینک‌های شکسته یا مسطح منوها، قالب‌های قدیمی برگه‌ها و همگام‌سازی پیوندهای یکتا.'),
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
                                $toggleDefaults = isset($field['toggle_defaults']) && is_array($field['toggle_defaults']) ? $field['toggle_defaults'] : [];
                                foreach ($field['toggles'] as $slug => $toggleKey) {
                                    $defaults[$toggleKey] = array_key_exists($slug, $toggleDefaults) ? (int) $toggleDefaults[$slug] : 1;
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
                        $toggleDefaults = isset($field['toggle_defaults']) && is_array($field['toggle_defaults']) ? $field['toggle_defaults'] : [];
                        foreach ($field['toggles'] as $slug => $toggleKey) {
                            $map[$toggleKey] = [
                                'type'    => 'toggle',
                                'default' => array_key_exists($slug, $toggleDefaults) ? (int) $toggleDefaults[$slug] : 1,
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
