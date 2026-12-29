<?php
/**
 * Professional Admin Theme Options Dashboard for Erfan Sanat.
 * Integrates OptionsSchema, FieldRenderer, Frontend Design Tokens, Export/Import/Reset, and AJAX/POST save.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ThemeOptions {

    public const OPTION_NAME  = 'ese_theme_options';
    public const NONCE_ACTION = 'es_save_options_nonce';
    public const MENU_SLUG    = 'es-options';

    private const PAGES_SCAN_TRANSIENT = 'es_admin_pages_scan_v1';
    private const BUG_SCAN_TRANSIENT   = 'es_admin_bug_scan_v1';

    /**
     * Request-scoped choice cache during sanitizeOptionsBySchema().
     *
     * @var array<string, array<int|string, string>>
     */
    private array $sanitizeChoiceCache = [];

    /**
     * Request-scoped memoization for getPageSlugStatus() and page templates.
     *
     * @var array<string, array<string, mixed>>
     */
    private static array $pageSlugStatusCache = [];

    /**
     * @var array<string, string>|null
     */
    private static ?array $themePageTemplatesCache = null;

    /**
     * Clear static memoization for page slug status lookups.
     */
    public static function clearPageSlugStatusCache(): void {
        self::$pageSlugStatusCache     = [];
        self::$themePageTemplatesCache = null;
    }

    /**
     * Clear cached admin diagnostic scan transients (theme pages & bug fixer).
     */
    public static function clearAdminDiagnosticCaches(): void {
        self::clearPageSlugStatusCache();
        if (function_exists('delete_transient')) {
            delete_transient(self::PAGES_SCAN_TRANSIENT);
            delete_transient(self::BUG_SCAN_TRANSIENT);
        }
    }

    /**
     * Resolve an admin CSS/JS asset URI and version, preferring `.min.*` when SCRIPT_DEBUG is off.
     *
     * @return array{uri: string, ver: string}
     */
    public static function resolveAdminAsset(string $relPath, string $fallbackVer): array {
        $useMin = !(defined('SCRIPT_DEBUG') && SCRIPT_DEBUG);
        $target = $relPath;
        if ($useMin && preg_match('/\.(css|js)$/i', $relPath) && !preg_match('/\.min\.(css|js)$/i', $relPath)) {
            $minRel  = (string) preg_replace('/\.(css|js)$/i', '.min.$1', $relPath);
            $minFile = get_theme_file_path($minRel);
            if ($minFile !== '' && is_file($minFile)) {
                $target = $minRel;
            }
        }
        $file = get_theme_file_path($target);
        $ver  = ($file !== '' && is_file($file))
            ? (function_exists('es_asset_version') ? es_asset_version($file) : (string) filemtime($file))
            : $fallbackVer;

        return [
            'uri' => get_theme_file_uri($target),
            'ver' => $ver,
        ];
    }

    /**
     * One-time admin cleanup: move legacy `erfansanat_theme_options` backup off autoload
     * (preserves all backup data without loading 12+ KB on every WordPress boot).
     */
    public function maybeDisableLegacyOptionsAutoload(): void {
        if (!function_exists('get_option') || !function_exists('update_option')) {
            return;
        }
        if (get_option('ese_legacy_autoload_v1', '') === '1') {
            return;
        }
        if (function_exists('es_disable_legacy_options_autoload')) {
            es_disable_legacy_options_autoload();
        }
        update_option('ese_legacy_autoload_v1', '1', false);
    }

    /**
     * Self-contained schema definitions for Elementor compatibility & legacy DB diagnostics toggles.
     * Kept here so OptionsSchema.php remains untouched while saving, sanitizing, and resetting cleanly.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getElementorCompatFieldMap(): array {
        return [
            'elementor_preserve_theme_styles' => [
                'type'    => 'toggle',
                'label'   => __('محافظت از استایل‌های قالب در برابر کیت المنتور', 'erfansanat'),
                'desc'    => __('جلوگیری از بازنویسی رنگ‌ها، فونت‌ها، لینک‌ها و کلاس‌های Tailwind قالب توسط استایل‌های عمومی Kit المنتور (.elementor-kit-*).', 'erfansanat'),
                'default' => 1,
                'tooltip' => [
                    'title'       => __('محافظت از استایل‌های قالب در برابر کیت المنتور', 'erfansanat'),
                    'summary'     => __('کلاس `es-preserve-theme-styles` را به تگ `<body>` اضافه می‌کند تا فایل `elementor-compat.css` از بازنویسی فونت وزیرمتن، رنگ لینک‌ها و استایل‌های پایه قالب توسط `.elementor-kit-*` جلوگیری کند.', 'erfansanat'),
                    'steps_title' => __('نحوه استفاده و رفع تداخل استایل:', 'erfansanat'),
                    'steps'       => [
                        __('در حالت عادی این سوییچ را **روشن** نگه دارید تا هدر، فوتر، دکمه‌ها و کارت‌های قالب ظاهر اصلی خود را حفظ کنند.', 'erfansanat'),
                        __('وارد `المنتور ← تنظیمات ← عمومی` شوید و دو گزینه «غیرفعال کردن رنگ‌های پیش‌فرض» و «غیرفعال کردن فونت‌های پیش‌فرض» را تیک بزنید.', 'erfansanat'),
                        __('اگر صفحه‌ای را با قالب `Elementor Canvas` طراحی می‌کنید، قالب به‌طور خودکار این ایزوله‌سازی را برمی‌دارد تا طراحی بوم خالی بدون محدودیت اجرا شود.', 'erfansanat'),
                        __('اگر دکمه یا متن یک ویجت المنتور از استایل دلخواه شما پیروی نمی‌کند، در همان ویجت تب «استایل» رنگ و تایپوگرافی را مستقیماً مقداردهی کرده و سپس از `المنتور ← ابزارها ← بازسازی فایل‌ها و داده‌ها` کش CSS را بازسازی کنید.', 'erfansanat'),
                    ],
                    'note'        => __('غیرفعال کردن این گزینه فقط در صورتی توصیه می‌شود که کل طراحی سایت را یکپارچه با Site Settings المنتور مدیریت می‌کنید.', 'erfansanat'),
                ],
            ],
            'elementor_protect_managed_pages' => [
                'type'    => 'toggle',
                'label'   => __('محافظت غیرتخریبی از برگه‌های اختصاصی قالب', 'erfansanat'),
                'desc'    => __('محافظت از صفحه اصلی، درباره ما، مجوزها، برگه‌های دارای قالب اختصاصی و صفحات ووکامرس (سبد خرید/تسویه‌حساب/حساب کاربری) در برابر داده‌های قدیمی _elementor_edit_mode و شرط‌های قدیمی Theme Builder بدون حذف داده‌های دیتابیس.', 'erfansanat'),
                'default' => 1,
                'tooltip' => [
                    'title'       => __('محافظت غیرتخریبی از برگه‌های اختصاصی قالب', 'erfansanat'),
                    'summary'     => __('هنگام بارگذاری صفحه اصلی، برگه‌های ماژولار (`about`، `licenses-and-honors`، `faq`)، برگه‌های `page-templates/*` و صفحات اصلی ووکامرس، مانع از جایگزینی قالب توسط `_elementor_edit_mode` قدیمی یا شرط‌های `single`/`archive` سازنده قالب می‌شود.', 'erfansanat'),
                    'steps_title' => __('نحوه عیب‌یابی و برطرف کردن تداخل برگه‌ها:', 'erfansanat'),
                    'steps'       => [
                        __('این گزینه هیچ رکوردی را از دیتابیس حذف نمی‌کند؛ برای محافظت فوری برگه‌های قالب آن را **روشن** نگه دارید.', 'erfansanat'),
                        __('اگر برگه اصلی یا یکی از برگه‌های اختصاصی با ظاهر المنتور باز می‌شود، مطمئن شوید این سوییچ فعال است و کش افزونه‌های کش (مانند WP Rocket / LiteSpeed) را پاک کنید.', 'erfansanat'),
                        __('اگر می‌خواهید یک برگه جدید را کاملاً با المنتور بسازید، از یک برگه مجزا با قالب «پیش‌فرض» یا «تمام‌عرض المنتور» استفاده کنید و به برگه‌های سیستمی قالب دست نزنید.', 'erfansanat'),
                        __('برای پاکسازی ریشه‌ای هشدارها، موارد لیست‌شده در جدول «گزارش خواندنی وضعیت دیتابیس المنتور» در پایین همین صفحه را بررسی و اصلاح کنید.', 'erfansanat'),
                    ],
                    'note'        => __('در حالت پیش‌نمایش/ویرایشگر المنتور (`es_is_elementor_preview`) این محافظت موقتاً متوقف می‌شود تا ویرایشگر بدون مانع کار کند.', 'erfansanat'),
                ],
            ],
            'elementor_show_legacy_diagnostics' => [
                'type'    => 'toggle',
                'label'   => __('نمایش هشدار تشخیصی داده‌های قدیمی المنتور در پیشخوان', 'erfansanat'),
                'desc'    => __('نمایش اعلان غیرتخریبی در پیشخوان وردپرس هنگام شناسایی متادیتای قدیمی المنتور یا شرط‌های Theme Builder فعال روی برگه‌های قالب.', 'erfansanat'),
                'default' => 1,
                'tooltip' => [
                    'title'       => __('هشدار تشخیصی داده‌های قدیمی المنتور در پیشخوان', 'erfansanat'),
                    'summary'     => __('هر زمان المنتور فعال باشد و در دیتابیس متادیتای `_elementor_edit_mode` روی برگه‌های اختصاصی یا شرط فعال Theme Builder وجود داشته باشد، یک اعلان غیرتخریبی در بالای پیشخوان نمایش می‌دهد.', 'erfansanat'),
                    'steps_title' => __('نحوه مدیریت و رفع هشدار پیشخوان:', 'erfansanat'),
                    'steps'       => [
                        __('اگر روی ضربدر بستن اعلان در پیشخوان کلیک کنید، اعلان فقط برای حساب کاربری فعلی شما مخفی می‌شود.', 'erfansanat'),
                        __('برای پنهان‌کردن سراسری اعلان برای تمام مدیران سایت، این سوییچ را خاموش و تنظیمات را ذخیره کنید.', 'erfansanat'),
                        __('بهترین و اصولی‌ترین راه‌حل این است که سوییچ روشن بماند و تداخل‌های ثبت‌شده در کارت گزارش پایین را برطرف کنید تا اعلان به‌طور خودکار ناپدید شود.', 'erfansanat'),
                    ],
                    'note'        => __('این ابزار صرفاً حالت خواندنی (Read-Only) دارد و هیچ تغییری در جدول‌های دیتابیس ایجاد نمی‌کند.', 'erfansanat'),
                ],
            ],
        ];
    }

    /**
     * Structured Persian educational & troubleshooting guides for Elementor status and DB diagnostics rows.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getElementorDiagnosticsTooltips(): array {
        return [
            'el_core_status' => [
                'title'       => __('وضعیت Elementor Core', 'erfansanat'),
                'summary'     => __('نشان می‌دهد هسته اصلی افزونه Elementor هم‌اکنون در وردپرس بارگذاری و فعال است یا خیر.', 'erfansanat'),
                'steps_title' => __('آموزش بررسی و رفع مشکل:', 'erfansanat'),
                'steps'       => [
                    __('اگر صفحات سایت را با تنظیمات خود قالب مدیریت می‌کنید و به المنتور نیازی ندارید، وضعیت «غیرفعال» بهترین حالت برای سرعت سایت است.', 'erfansanat'),
                    __('اگر قصد ویرایش برگه‌ها با المنتور را دارید ولی وضعیت «غیرفعال» است، به مسیر `افزونه‌ها ← افزونه‌های نصب‌شده` بروید و افزونه `Elementor` را فعال کنید.', 'erfansanat'),
                    __('در صورت مشاهده به‌هم‌ریختگی استایل بعد از آپدیت المنتور، به `المنتور ← ابزارها ← عمومی` رفته و دکمه `Regenerate Files & Data` را بزنید.', 'erfansanat'),
                ],
                'note'        => __('وقتی Elementor غیرفعال باشد، فایل‌های سازگاری المنتور هیچ سربار اضافه‌ای روی صفحات سایت تحمیل نمی‌کنند.', 'erfansanat'),
            ],
            'el_pro_status' => [
                'title'       => __('وضعیت Elementor Pro', 'erfansanat'),
                'summary'     => __('فعال بودن نسخه حرفه‌ای Elementor Pro و ماژول سازنده قالب (Theme Builder) را بررسی می‌کند.', 'erfansanat'),
                'steps_title' => __('آموزش بررسی و رفع تداخل:', 'erfansanat'),
                'steps'       => [
                    __('قالب عرفان صنعت برای هدر، فوتر، صفحه اصلی، محصولات و وبلاگ نیازی به Elementor Pro ندارد و «غیرفعال» بودن آن کاملاً طبیعی است.', 'erfansanat'),
                    __('اگر Elementor Pro فعال است و بخش‌هایی از سایت ناگهان تغییر شکل داده‌اند، وارد `قالب‌ها ← سازنده قالب (Theme Builder)` شوید و قالب‌های منتشرشده را بررسی کنید.', 'erfansanat'),
                    __('اطمینان حاصل کنید سوییچ «محافظت غیرتخریبی از برگه‌های اختصاصی قالب» روشن باشد تا شرط‌های سراسری نسخه Pro برگه‌های اصلی قالب را بازنویسی نکنند.', 'erfansanat'),
                ],
            ],
            'el_active_kit' => [
                'title'       => __('کیت فعال المنتور (Active Kit)', 'erfansanat'),
                'summary'     => __('شناسه تنظیمات سراسری کیت المنتور (`elementor_active_kit`) است که رنگ‌ها، فونت‌ها و متغیرهای عمومی ویجت‌های المنتور در آن ذخیره می‌شوند.', 'erfansanat'),
                'steps_title' => __('آموزش ساخت یا اصلاح Active Kit:', 'erfansanat'),
                'steps'       => [
                    __('اگر المنتور فعال است اما مقدار «تنظیم نشده» نمایش داده می‌شود، از پیشخوان وارد `المنتور ← ابزارها ← عمومی` شوید و گزینه **بازسازی کیت (Recreate Kit)** را اجرا کنید.', 'erfansanat'),
                    __('اگر پس از نصب کیت جدید رنگ یا فونت کل سایت تغییر کرده، در `المنتور ← تنظیمات ← عمومی` گزینه‌های غیرفعال‌سازی رنگ‌ها و فونت‌های پیش‌فرض را فعال کنید.', 'erfansanat'),
                    __('روشن بودن سوییچ «محافظت از استایل‌های قالب در برابر کیت المنتور» از تداخل `.elementor-kit-*` با ظاهر قالب جلوگیری می‌کند.', 'erfansanat'),
                ],
                'note'        => __('فونت `Vazirmatn` و فونت‌های سفارشی آپلودشده قالب به‌صورت خودکار در گروه `فونت‌های قالب عرفان صنعت` داخل تنظیمات تایپوگرافی المنتور ثبت می‌شوند.', 'erfansanat'),
            ],
            'el_tb_locations' => [
                'title'       => __('پشتیبانی Theme Builder Locations', 'erfansanat'),
                'summary'     => __('قالب عرفان صنعت هر ۴ جایگاه اصلی (`header`، `footer`، `single`، `archive`) را از طریق `register_all_core_location` برای المنتور ثبت کرده است.', 'erfansanat'),
                'steps_title' => __('آموزش کنترل و برطرف کردن تداخل جایگاه‌ها:', 'erfansanat'),
                'steps'       => [
                    __('اگر قصد استفاده از هدر یا فوتر اختصاصی قالب را دارید، هیچ قالب فعالِ دارای شرط روی جایگاه `Header` یا `Footer` در سازنده قالب المنتور نداشته باشید.', 'erfansanat'),
                    __('در صورت ساخت هدر با المنتور، کلاس هدر ثابت قالب (`es-has-fixed-header`) به‌صورت خودکار غیرفعال می‌شود تا دو هدر هم‌زمان نمایش داده نشوند.', 'erfansanat'),
                    __('اگر هدر یا فوتر المنتور به‌اشتباه جایگزین قالب شده، در `قالب‌ها ← سازنده قالب` قالب مربوطه را ویرایش کرده و `Display Conditions` آن را حذف کنید یا قالب را به پیش‌نویس ببرید.', 'erfansanat'),
                ],
            ],
            'diag_stale_pages' => [
                'title'       => __('رفع تداخل برگه‌های اختصاصی دارای _elementor_edit_mode', 'erfansanat'),
                'summary'     => __('تعداد برگه‌های اختصاصی قالب (صفحه اصلی، برگه نوشته‌ها، سبد خرید/تسویه‌حساب/حساب کاربری، درباره ما، مجوزها، سوالات متداول یا برگه‌های `page-templates/*`) که در دیتابیس هنوز متادیتای `_elementor_edit_mode = builder` دارند.', 'erfansanat'),
                'steps_title' => __('آموزش کامل و گام‌به‌گام برطرف کردن:', 'erfansanat'),
                'steps'       => [
                    __('از جدول «برگه‌های اختصاصی دارای متادیتای المنتور» در پایین همین کارت، روی لینک **ویرایش** کنار برگه موردنظر کلیک کنید.', 'erfansanat'),
                    __('در ستون تنظیمات سمت چپ برگه (بخش **قالب / Template**)، بررسی کنید قالب برگه روی قالب اختصاصی صحیح (یا `Default Template`) قرار داشته باشد و روی `Elementor Canvas` یا `Elementor Full Width` نباشد.', 'erfansanat'),
                    __('اگر ویرایشگر المنتور فعال است، در نوار بالای ویرایشگر کلاسیک/گوتنبرگ روی دکمه **«بازگشت به ویرایشگر وردپرس» (Back to WordPress Editor)** کلیک کنید و سپس برگه را **به‌روزرسانی (Update)** نمایید.', 'erfansanat'),
                    __('اگر برگه قبلاً با المنتور بوده و پس از خروج هنوز در این فهرست دیده می‌شود (متادیتای یتیم قدیمی)، ابتدا از دیتابیس بکاپ بگیرید؛ سپس در ابزار دیتابیس (مانند phpMyAdmin) در جدول `wp_postmeta` رکورد با `post_id` همان برگه و `meta_key = _elementor_edit_mode` (و در صورت عدم نیاز `_elementor_data`) را حذف کنید.', 'erfansanat'),
                    __('در پایان صفحه تنظیمات قالب را رفرش کنید تا شمارنده این مورد به `0` برسد.', 'erfansanat'),
                ],
                'note'        => __('تا زمانی که سوییچ «محافظت غیرتخریبی از برگه‌های اختصاصی قالب» روشن است، سایت بدون نیاز به حذف فوری دیتابیس به‌درستی نمایش داده می‌شود.', 'erfansanat'),
            ],
            'diag_stale_products' => [
                'title'       => __('رفع تداخل محصولات دارای _elementor_edit_mode / قالب المنتور', 'erfansanat'),
                'summary'     => __('تعداد محصولات ووکامرسی که با المنتور ویرایش شده‌اند (`_elementor_edit_mode = builder`) یا قالب صفحه آن‌ها روی `elementor_header_footer` / `elementor_canvas` تنظیم شده و ممکن است چیدمان اختصاصی محصول قالب را دور بزنند.', 'erfansanat'),
                'steps_title' => __('آموزش کامل و گام‌به‌گام برطرف کردن:', 'erfansanat'),
                'steps'       => [
                    __('در جدول «محصولات دارای متادیتا یا قالب المنتور» پایین، روی لینک **ویرایش** کنار محصول کلیک کنید.', 'erfansanat'),
                    __('در صفحه ویرایش محصول، پنل کناری **تنظیمات برگه / Template** را باز کرده و در صورت انتخاب بودن `Elementor Canvas` یا `Elementor Full Width`، آن را به **قالب پیش‌فرض (`Default Template`)** تغییر دهید.', 'erfansanat'),
                    __('اگر محصول نباید با المنتور رندر شود، روی دکمه **«بازگشت به ویرایشگر وردپرس» (Back to WordPress Editor)** کلیک کرده و محصول را **به‌روزرسانی** کنید.', 'erfansanat'),
                    __('اگر همچنان متادیتای قدیمی باقی مانده است، پس از تهیه نسخه پشتیبان از دیتابیس، در جدول `wp_postmeta` برای `post_id` آن محصول کلیدهای `_elementor_edit_mode` و `_elementor_template_type` را بررسی و پاکسازی کنید و قالب `_wp_page_template` را روی `default` قرار دهید.', 'erfansanat'),
                ],
                'note'        => __('اگر عمداً توضیحات یک محصول را با المنتور ساخته‌اید، تنها تغییر قالب از Canvas به `Default Template` کافیست تا هدر، گالری و باکس خرید استاندارد قالب حفظ شود.', 'erfansanat'),
            ],
            'diag_tb_conditions' => [
                'title'       => __('رفع تداخل قالب‌های فعال Elementor Pro Theme Builder', 'erfansanat'),
                'summary'     => __('تعداد قالب‌های منتشرشده در `elementor_library` که در گزینه `elementor_pro_theme_builder_conditions` دارای شرط نمایش فعال هستند و می‌توانند روی صفحات، نوشته‌ها، محصولات یا هدر و فوتر قالب اعمال شوند.', 'erfansanat'),
                'steps_title' => __('آموزش کامل و گام‌به‌گام برطرف کردن:', 'erfansanat'),
                'steps'       => [
                    __('از پیشخوان وردپرس وارد `قالب‌ها ← سازنده قالب (Theme Builder)` شوید یا از جدول «شرط‌های فعال Elementor Pro Theme Builder» در پایین روی لینک **ویرایش** کلیک کنید.', 'erfansanat'),
                    __('روی گزینه **Display Conditions** (شرایط نمایش) آن قالب کلیک کنید.', 'erfansanat'),
                    __('شرط‌های کلی و تداخل‌ساز مانند `Entire Site`، `All Singular`، `All Pages` یا `All Products` را حذف کنید یا با افزودن شرط `Exclude` برگه‌های اختصاصی قالب را از آن مستثنی نمایید.', 'erfansanat'),
                    __('اگر قصد دارید از طراحی بومی قالب عرفان صنعت استفاده کنید، قالب اضافی المنتور را به حالت **پیش‌نویس (Draft)** تغییر دهید یا به زباله‌دان منتقل کنید.', 'erfansanat'),
                    __('پس از اصلاح شرط‌ها، در مسیر `المنتور ← ابزارها` فایل‌های CSS را بازسازی کرده و کش سایت را پاک نمایید.', 'erfansanat'),
                ],
                'note'        => __('حذف یا محدودکردن Display Conditions کاملاً برگشت‌پذیر است و محتوای خود قالب المنتور را پاک نمی‌کند.', 'erfansanat'),
            ],
            'diag_stale_content_posts' => [
                'title'       => __('تبدیل برگه‌ها، نوشته‌ها و پروژه‌های ساخته‌شده با المنتور', 'erfansanat'),
                'summary'     => __('برگه‌های آزاد (غیر از برگه‌های سیستمی قالب)، نوشته‌های وبلاگ و پروژه‌هایی که با المنتور ساخته شده‌اند و محتوای آن‌ها در `_elementor_data` نگهداری می‌شود.', 'erfansanat'),
                'steps_title' => __('نحوه انتقال ایمن به قالب بومی:', 'erfansanat'),
                'steps'       => [
                    __('با کلیک روی دکمه **«تبدیل به قالب بومی»** کنار هر ردیف، متن، تیترها، تصاویر، لیست‌ها و آکاردئون‌ها از `_elementor_data` به HTML استاندارد وردپرس داخل `post_content` منتقل می‌شوند.', 'erfansanat'),
                    __('قالب صفحه از `Canvas` / `Full Width` به حالت پیش‌فرض قالب برمی‌گردد و پرچم `_elementor_edit_mode` برداشته می‌شود.', 'erfansanat'),
                    __('داده‌های خام `_elementor_data` در دیتابیس دست‌نخورده باقی می‌مانند و در هر لحظه می‌توانید با دکمه **«بازگردانی»** به حالت قبل برگردید.', 'erfansanat'),
                ],
                'note'        => __('پس از تبدیل هر مورد، صفحه را در سایت بررسی کنید تا از ظاهر نهایی آن مطمئن شوید.', 'erfansanat'),
            ],
        ];
    }

    /**
     * Default values for Elementor compatibility toggles.
     *
     * @return array<string, int>
     */
    public static function getElementorCompatDefaults(): array {
        $defaults = [];
        foreach (self::getElementorCompatFieldMap() as $key => $field) {
            $defaults[$key] = (int) ($field['default'] ?? 1);
        }
        return $defaults;
    }

    /**
     * Register frontend hooks unconditionally (outside is_admin()).
     */
    public static function registerFrontendHooks(): void {
        $instance = new self();
        add_action('wp_head', [$instance, 'outputFavicon'], 5);
        add_action('wp_head', [$instance, 'outputFrontendThemeVars'], 25);
        add_action('wp_head', [$instance, 'outputHeadScriptsAndCss'], 99);
        add_action('wp_footer', [$instance, 'outputFooterScripts'], 99);
    }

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
        add_action('admin_init', [$this, 'handleLegacyDashboardRedirect']);
        add_action('admin_init', [$this, 'maybeDisableLegacyOptionsAutoload']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);

        // Invalidate cached More-Settings diagnostic scans when pages, menus, or terms change
        add_action('save_post_page', [self::class, 'clearAdminDiagnosticCaches']);
        add_action('wp_update_nav_menu', [self::class, 'clearAdminDiagnosticCaches']);
        add_action('edited_term', [self::class, 'clearAdminDiagnosticCaches']);
        add_action('delete_term', [self::class, 'clearAdminDiagnosticCaches']);

        add_action('admin_post_es_save_options', [$this, 'handleNonAjaxSave']);
        add_action('wp_ajax_es_save_theme_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_erfansanat_save_options', [$this, 'handleAjaxSave']);
        add_action('wp_ajax_es_reset_options', [$this, 'handleAjaxReset']);
        add_action('wp_ajax_es_export_options', [$this, 'handleAjaxExport']);
        add_action('wp_ajax_es_import_options', [$this, 'handleAjaxImport']);

        // Smart Page Status Validator & 1-Click Resolvers
        add_action('wp_ajax_es_check_page_status', [$this, 'handleAjaxCheckPageStatus']);
        add_action('wp_ajax_es_count_urban_projects', [$this, 'handleAjaxCountUrbanProjects']);
        add_action('wp_ajax_es_create_page_for_slug', [$this, 'handleAjaxCreatePageForSlug']);
        add_action('wp_ajax_es_assign_page_template', [$this, 'handleAjaxAssignPageTemplate']);

        // Dynamic Mega Menu Seeder
        add_action('wp_ajax_es_seed_default_menus', [$this, 'handleAjaxSeedMenus']);

        // Custom Font Library Upload & Delete
        add_action('wp_ajax_es_upload_custom_font', [$this, 'handleAjaxUploadCustomFont']);
        add_action('wp_ajax_es_delete_custom_font', [$this, 'handleAjaxDeleteCustomFont']);

        // Elementor Diagnostics 1-by-1 Fix & Undo
        add_action('wp_ajax_es_fix_elementor_diag_item', [$this, 'handleAjaxFixElementorItem']);
        add_action('wp_ajax_es_undo_elementor_diag_item', [$this, 'handleAjaxUndoElementorItem']);

        // GitHub Releases Theme Auto-Updater
        add_action('wp_ajax_es_check_theme_update', [$this, 'handleAjaxCheckThemeUpdate']);
        add_action('wp_ajax_es_save_github_update_token', [$this, 'handleAjaxSaveGithubUpdateToken']);

        // Managed Theme Pages Auto-Scanner & Provisioner (More Settings)
        add_action('wp_ajax_es_scan_theme_pages', [$this, 'handleAjaxScanThemePages']);
        add_action('wp_ajax_es_provision_theme_pages', [$this, 'handleAjaxProvisionThemePages']);

        // Smart Site & Database Bug Fixer (More Settings)
        add_action('wp_ajax_es_scan_site_bugs', [$this, 'handleAjaxScanSiteBugs']);
        add_action('wp_ajax_es_run_bug_fixer', [$this, 'handleAjaxRunBugFixer']);
    }

    /**
     * Strip opening/closing <style> tags iteratively to prevent nested breakout payloads.
     */
    public static function stripStyleTags(string $css): string {
        $prev = null;
        do {
            $prev = $css;
            $css  = (string) preg_replace('#<\s*/?\s*style\b[^>]*>?#i', '', $css);
        } while ($css !== $prev);
        return trim($css);
    }

    /**
     * Sanitize media/asset path or full URL while preserving safe relative theme paths.
     */
    public static function sanitizeMediaValue(string $val): string {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return '';
        }
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }
        if (!preg_match('#^(https?:)?//#i', $trimmed) && !str_starts_with($trimmed, '/')) {
            if (!str_contains($trimmed, '..') && preg_match('#^[a-zA-Z0-9_./-]+$#', $trimmed)) {
                return ltrim($trimmed, '/');
            }
        }
        return esc_url_raw($trimmed);
    }

    /**
     * Output configured favicon if WP Core Site Icon is absent.
     */
    public function outputFavicon(): void {
        if (function_exists('has_site_icon') && has_site_icon()) {
            return;
        }
        $favicon = function_exists('es_opt') ? (string) es_opt('favicon', '') : '';
        if ($favicon === '') {
            return;
        }
        $resolved = function_exists('es_resolve_url') ? es_resolve_url($favicon, '') : self::sanitizeMediaValue($favicon);
        if ($resolved !== '') {
            printf("<link rel=\"icon\" href=\"%s\" />\n", esc_url($resolved));
        }
    }

    /**
     * Output dynamic CSS design tokens, typography, and smooth scroll rules in frontend <head>.
     */
    public function outputFrontendThemeVars(): void {
        $elementorActive = function_exists('es_is_elementor_active') && es_is_elementor_active();
        $cacheKey        = 'es_theme_tokens_css_v2_' . ($elementorActive ? 'el1' : 'el0');

        if (function_exists('get_transient')) {
            $cached = get_transient($cacheKey);
            if (is_string($cached) && $cached !== '') {
                echo "\n<style id=\"ese-theme-tokens\">" . $cached . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- design-token CSS generated by the theme from sanitized options
                return;
            }
        }

        $preset = (string) es_opt('color_preset', 'erfan-emerald');
        $presets = [
            'erfan-emerald' => [
                'primary'       => '#047857',
                'primary_dark'  => '#065f46',
                'primary_light' => '#10b981',
                'accent_gold'   => '#f59e0b',
                'body_bg'       => '#f6f8f7',
                'card_bg'       => '#ffffff',
                'text_primary'  => '#0f172a',
                'text_muted'    => '#475569',
            ],
            'industrial-navy' => [
                'primary'       => '#1d4ed8',
                'primary_dark'  => '#1e3a8a',
                'primary_light' => '#3b82f6',
                'accent_gold'   => '#f59e0b',
                'body_bg'       => '#f8fafc',
                'card_bg'       => '#ffffff',
                'text_primary'  => '#0f172a',
                'text_muted'    => '#475569',
            ],
            'royal-teal' => [
                'primary'       => '#0f766e',
                'primary_dark'  => '#115e59',
                'primary_light' => '#14b8a6',
                'accent_gold'   => '#d97706',
                'body_bg'       => '#f5f9f9',
                'card_bg'       => '#ffffff',
                'text_primary'  => '#0f172a',
                'text_muted'    => '#475569',
            ],
        ];

        if ($preset !== 'custom' && isset($presets[$preset])) {
            $p            = $presets[$preset];
            $primary      = $p['primary'];
            $primaryDark  = $p['primary_dark'];
            $primaryLight = $p['primary_light'];
            $accentGold   = $p['accent_gold'];
            $bodyBg       = $p['body_bg'];
            $cardBg       = $p['card_bg'];
            $textPrimary  = $p['text_primary'];
            $textMuted    = $p['text_muted'];
        } else {
            $primary      = sanitize_hex_color((string) es_opt('color_primary', '#047857')) ?: '#047857';
            $primaryDark  = sanitize_hex_color((string) es_opt('color_primary_dark', '#065f46')) ?: '#065f46';
            $primaryLight = sanitize_hex_color((string) es_opt('color_primary_light', '#10b981')) ?: '#10b981';
            $accentGold   = sanitize_hex_color((string) es_opt('color_accent_gold', '#f59e0b')) ?: '#f59e0b';
            $bodyBg       = sanitize_hex_color((string) es_opt('color_body_bg', '#f6f8f7')) ?: '#f6f8f7';
            $cardBg       = sanitize_hex_color((string) es_opt('color_card_bg', '#ffffff')) ?: '#ffffff';
            $textPrimary  = sanitize_hex_color((string) es_opt('color_text_primary', '#0f172a')) ?: '#0f172a';
            $textMuted    = sanitize_hex_color((string) es_opt('color_text_muted', '#475569')) ?: '#475569';
        }

        $smoothScroll = function_exists('es_is_on') ? es_is_on('smooth_scroll', true) : true;

        $css = '';
        if (class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            $css .= \ErfanSanat\Theme\Core\FontManager::buildCustomFontFacesCss();
        }

        $css .= ":root {\n";
        $css .= "  --es-primary: {$primary};\n";
        $css .= "  --es-primary-dark: {$primaryDark};\n";
        $css .= "  --es-primary-light: {$primaryLight};\n";
        $css .= "  --es-gold: {$accentGold};\n";
        $css .= "  --es-body-bg: {$bodyBg};\n";
        $css .= "  --es-card-bg: {$cardBg};\n";
        $css .= "  --es-text-primary: {$textPrimary};\n";
        $css .= "  --es-text-muted: {$textMuted};\n";
        $css .= "  --es-surface-tint: color-mix(in srgb, {$primary} 6%, #ffffff);\n";

        if (strcasecmp($primary, '#047857') !== 0 || strcasecmp($primaryDark, '#065f46') !== 0 || strcasecmp($primaryLight, '#10b981') !== 0) {
            $css .= "  --color-emerald-50: color-mix(in srgb, {$primaryLight} 8%, #ffffff);\n";
            $css .= "  --color-emerald-100: color-mix(in srgb, {$primaryLight} 16%, #ffffff);\n";
            $css .= "  --color-emerald-200: color-mix(in srgb, {$primaryLight} 30%, #ffffff);\n";
            $css .= "  --color-emerald-300: color-mix(in srgb, {$primaryLight} 52%, #ffffff);\n";
            $css .= "  --color-emerald-400: color-mix(in srgb, {$primaryLight} 78%, #ffffff);\n";
            $css .= "  --color-emerald-500: {$primaryLight};\n";
            $css .= "  --color-emerald-600: color-mix(in srgb, {$primary} 78%, {$primaryLight});\n";
            $css .= "  --color-emerald-700: {$primary};\n";
            $css .= "  --color-emerald-800: {$primaryDark};\n";
            $css .= "  --color-emerald-900: color-mix(in srgb, {$primaryDark} 82%, #000000);\n";
            $css .= "  --color-emerald-950: color-mix(in srgb, {$primaryDark} 60%, #000000);\n";
            $css .= "  --color-teal-700: color-mix(in srgb, {$primary} 85%, #0f766e);\n";
        }
        if (strcasecmp($accentGold, '#f59e0b') !== 0) {
            $css .= "  --color-amber-500: {$accentGold};\n";
            $css .= "  --color-amber-600: color-mix(in srgb, {$accentGold} 82%, #000000);\n";
        }

        $topbarEnable = function_exists('es_is_on') ? es_is_on('topbar_enable', true) : true;
        $topbarMobile = function_exists('es_is_on') ? es_is_on('topbar_mobile_enable', false) : false;
        $density      = function_exists('es_opt') ? (string) es_opt('header_density', 'normal') : 'normal';
        $mobileOffset = ($topbarEnable && $topbarMobile) ? '6.5rem' : '4.75rem';
        if (!$topbarEnable) {
            $desktopOffset = '4.75rem';
        } elseif ($density === 'compact') {
            $desktopOffset = '6.25rem';
        } elseif ($density === 'spacious') {
            $desktopOffset = '7.25rem';
        } else {
            $desktopOffset = '6.75rem';
        }
        $css .= "  --es-header-offset: {$mobileOffset};\n";
        $css .= "  --es-header-offset-desktop: {$desktopOffset};\n";
        $css .= "}\n";

        if ($smoothScroll) {
            $css .= "html { scroll-behavior: smooth; }\n";
        }

        if (class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            $css .= \ErfanSanat\Theme\Core\FontManager::buildFrontendTypographyCss();
        }

        $preserveThemeStyles = function_exists('es_is_on') ? es_is_on('elementor_preserve_theme_styles', true) : true;
        if ($elementorActive && !$preserveThemeStyles) {
            $css .= "body:not(.elementor-template-canvas):not([class*=\"elementor-kit-\"]) { color: {$textPrimary}; background-color: {$bodyBg}; }\n";
        } else {
            $css .= "html body:not(.elementor-template-canvas) { color: {$textPrimary}; background-color: {$bodyBg}; }\n";
        }

        if (strcasecmp($cardBg, '#ffffff') !== 0) {
            $css .= ".card-light:not(.elementor *) { background-color: {$cardBg}; }\n";
        }

        if (function_exists('es_is_on') && !es_is_on('grid_overlay', true)) {
            $css .= ".light-dot-grid, .grid-Floor { display: none !important; }\n";
        }
        if (function_exists('es_is_on') && !es_is_on('ambient_blobs', true)) {
            $css .= "[data-es-ambient-blobs=\"true\"] { display: none !important; }\n";
        }

        // #70 + ADM-10: one fixed cache key per Elementor state, checked before CSS build and invalidated on save.
        $minifiedCss = trim((string) preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', $css)));

        if (function_exists('set_transient')) {
            set_transient($cacheKey, $minifiedCss, DAY_IN_SECONDS);
        }

        echo "\n<style id=\"ese-theme-tokens\">" . $minifiedCss . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- design-token CSS generated by the theme from sanitized options
    }

    /**
     * Invalidate cached frontend theme tokens CSS transients.
     */
    private static function clearThemeTokensCache(): void {
        if (function_exists('delete_transient')) {
            delete_transient('es_theme_tokens_css_v2');
            delete_transient('es_theme_tokens_css_v2_el0');
            delete_transient('es_theme_tokens_css_v2_el1');
        }
    }

    /**
     * Purge external full-page & object caches (WP Rocket, LiteSpeed, W3TC, WP Super Cache, etc.)
     * after Theme Options are saved, reset, or imported so frontend pages reflect changes immediately.
     */
    private static function purgeExternalPageCaches(): void {
        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
        }
        if (function_exists('do_action')) {
            do_action('litespeed_purge_all');
        }
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
        }
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache();
        }
        if (function_exists('wpfc_clear_all_cache')) {
            wpfc_clear_all_cache(true);
        }
    }

    /**
     * Output custom CSS and header scripts in wp_head.
     */
    public function outputHeadScriptsAndCss(): void {
        $customCss = function_exists('es_opt') ? (string) es_opt('custom_css', '') : '';
        if ($customCss !== '') {
            $sanitizedCss = self::stripStyleTags($customCss);
            if ($sanitizedCss !== '' && class_exists('\ErfanSanat\Theme\Core\FontManager')) {
                $sanitizedCss = \ErfanSanat\Theme\Core\FontManager::normalizeLegacyFontUrlsInCss($sanitizedCss);
            }
            if ($sanitizedCss !== '') {
                echo "\n<style id=\"ese-custom-css\">\n" . $sanitizedCss . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- custom CSS already sanitized (tags stripped) before output
            }
        }

        $headerScripts = function_exists('es_opt') ? (string) es_opt('header_scripts', '') : '';
        if ($headerScripts !== '') {
            echo "\n<!-- ESE Custom Header Scripts -->\n" . $headerScripts . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-entered header/footer scripts are raw HTML by design (manage_options only)
        }
    }

    /**
     * Output custom footer scripts in wp_footer.
     */
    public function outputFooterScripts(): void {
        $footerScripts = function_exists('es_opt') ? (string) es_opt('footer_scripts', '') : '';
        if ($footerScripts !== '') {
            echo "\n<!-- ESE Custom Footer Scripts -->\n" . $footerScripts . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-entered header/footer scripts are raw HTML by design (manage_options only)
        }
    }

    /**
     * Seamless 301 canonical redirect from legacy 'erfansanat-dashboard' slug to 'es-options'.
     */
    public function handleLegacyDashboardRedirect(bool $doExit = true): void {
        global $pagenow;
        if ($pagenow === 'admin.php' && isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'erfansanat-dashboard') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen parameter, no state change
            $params = [];
            foreach ($_GET as $k => $v) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen parameter, no state change
                if (is_scalar($v)) {
                    $params[sanitize_key((string) $k)] = sanitize_text_field(wp_unslash((string) $v));
                }
            }
            $params['page'] = self::MENU_SLUG;
            wp_safe_redirect(add_query_arg($params, admin_url('admin.php')), 301);
            if ($doExit) {
                exit;
            }
        }
    }

    /**
     * SVG icon for theme menu.
     */
    protected function getMenuIcon(): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Register main sidebar menu and submenus in WP Admin.
     */
    public function registerAdminMenu(): void {
        add_menu_page(
            __('تنظیمات قالب عرفان صنعت', 'erfansanat'),
            __('عرفان صنعت', 'erfansanat'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderDashboardView'],
            $this->getMenuIcon(),
            59
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('پیشخوان تنظیمات پوسته', 'erfansanat'),
            __('تنظیمات پوسته', 'erfansanat'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderDashboardView']
        );

        add_submenu_page(
            '',
            __('تنظیمات قالب عرفان صنعت', 'erfansanat'),
            '',
            'manage_options',
            'erfansanat-dashboard',
            [$this, 'renderDashboardView']
        );
    }

    /**
     * Enqueue media uploader, sortable, and custom Vazirmatn admin assets.
     */
    public function enqueueAdminAssets(string $hook): void {
        $isThemeOptions = preg_match(
            '/(?:^|_)(?:' . preg_quote(self::MENU_SLUG, '/') . '|erfansanat-dashboard)$/',
            $hook
        ) === 1;

        // CSS used to load on every wp-admin screen and override WooCommerce,
        // Elementor and other plugins. Keep it to this theme's own screens.
        if (!$isThemeOptions) {
            return;
        }

        wp_enqueue_style('dashicons');

        $themeVerFallback = function_exists('es_theme_version') ? es_theme_version() : ERFAN_SANAT_VERSION;

        $cssAsset = self::resolveAdminAsset('assets/css/admin-options.css', $themeVerFallback);
        wp_enqueue_style(
            'es-admin-options',
            $cssAsset['uri'],
            ['dashicons'],
            $cssAsset['ver']
        );

        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        $jsAsset = self::resolveAdminAsset('assets/js/admin-options.js', $themeVerFallback);
        wp_enqueue_script(
            'es-admin-options',
            $jsAsset['uri'],
            ['jquery', 'jquery-ui-sortable'],
            $jsAsset['ver'],
            true
        );

        wp_localize_script(
            'es-admin-options',
            'esAdminOptionsData',
            [
                'themeUri' => trailingslashit(get_theme_file_uri('')),
            ]
        );
    }

    /**
     * Sanitize a single field strictly according to its OptionsSchema definition.
     *
     * @param string $key      Field key.
     * @param mixed  $val      Raw submitted value.
     * @param array  $field    Field schema definition.
     * @param array  $existing Existing saved options (used to protect script fields for non-unfiltered_html).
     * @return mixed
     */
    protected function sanitizeFieldBySchema(string $key, mixed $val, array $field, array $existing = []): mixed {
        $type = $field['type'] ?? 'text';

        switch ($type) {
            case 'toggle':
            case 'checkbox':
                $norm = is_bool($val) ? ($val ? '1' : '0') : strtolower(trim(is_scalar($val) ? (string) $val : ''));
                return in_array($norm, ['1', 'true', 'on', 'yes'], true) ? '1' : '0';

            case 'number':
            case 'range':
                // Fields marked empty_as_default (e.g. warranty days) keep their default when the
                // input is submitted empty, so clearing the field never silently stores 0.
                if (!empty($field['empty_as_default']) && isset($field['default']) && (!is_scalar($val) || trim((string) $val) === '')) {
                    return (int) $field['default'];
                }
                $num = is_scalar($val) ? (int) $val : (isset($field['default']) ? (int) $field['default'] : 0);
                if (isset($field['min'])) {
                    $num = max((int) $field['min'], $num);
                }
                if (isset($field['max'])) {
                    $num = min((int) $field['max'], $num);
                }
                return $num;

            case 'color':
                $trimmed = trim(is_scalar($val) ? (string) $val : '');
                if ($trimmed === '') {
                    return '';
                }
                $hex = sanitize_hex_color($trimmed);
                return $hex ?: ($field['default'] ?? '');

            case 'select':
                $str     = is_scalar($val) ? (string) $val : '';
                $choices = isset($field['choices']) && is_array($field['choices']) ? $field['choices'] : [];
                if (str_ends_with($key, 'font_family') && class_exists('\ErfanSanat\Theme\Core\FontManager')) {
                    $incInherit = array_key_exists('inherit', $choices);
                    $cacheKey   = $incInherit ? 'font_inherit' : 'font_base';
                    if (!isset($this->sanitizeChoiceCache[$cacheKey])) {
                        $this->sanitizeChoiceCache[$cacheKey] = \ErfanSanat\Theme\Core\FontManager::getFontChoices($incInherit);
                    }
                    $choices = $this->sanitizeChoiceCache[$cacheKey];
                }
                if ($key === 'myaccount_default_sales_expert' && class_exists(SalesExpertManager::class)) {
                    $choices = SalesExpertManager::getSelectChoices(true, '', $existing);
                }
                if ($key === 'term_id') {
                    if (!isset($this->sanitizeChoiceCache['project_type'])) {
                        $this->sanitizeChoiceCache['project_type'] = OptionsSchema::getProjectTypeChoices();
                    }
                    $choices = $this->sanitizeChoiceCache['project_type'];
                }
                if ($key === 'featured_cat_id') {
                    if (!isset($this->sanitizeChoiceCache['product_cat'])) {
                        $this->sanitizeChoiceCache['product_cat'] = OptionsSchema::getProductCategoryChoices();
                    }
                    $choices = $this->sanitizeChoiceCache['product_cat'];
                }
                if ($key === 'home_blog_category' && function_exists('get_categories')) {
                    if (!isset($this->sanitizeChoiceCache['blog_categories'])) {
                        $catChoices = ['0' => __('همه دسته‌بندی‌ها (بدون فیلتر)', 'erfansanat')];
                        $cats       = get_categories(['hide_empty' => false]);
                        if (is_array($cats)) {
                            foreach ($cats as $cat) {
                                if (isset($cat->term_id, $cat->name)) {
                                    $catChoices[(string) $cat->term_id] = (string) $cat->name;
                                }
                            }
                        }
                        $this->sanitizeChoiceCache['blog_categories'] = $catChoices;
                    }
                    $choices = $this->sanitizeChoiceCache['blog_categories'];
                }
                if (!empty($choices) && !array_key_exists($str, $choices)) {
                    return $field['default'] ?? (string) array_key_first($choices);
                }
                return $str;

            case 'custom_fonts':
                return class_exists('\ErfanSanat\Theme\Core\FontManager')
                    ? \ErfanSanat\Theme\Core\FontManager::sanitizeCustomFonts($val)
                    : [];

            case 'textarea':
                $strVal = self::scalarString($val);
                if ($key === 'contact_map_iframe') {
                    return self::sanitizeMapIframe($strVal);
                }
                if (!empty($field['allow_html'])) {
                    return trim(wp_kses($strVal, self::allowedInlineHtmlTags()));
                }
                return sanitize_textarea_field($strVal);

            case 'image':
            case 'video':
            case 'media':
                return self::sanitizeMediaValue(self::scalarString($val));

            case 'code':
                if ($key === 'contact_map_iframe') {
                    return self::sanitizeMapIframe(self::scalarString($val));
                }
                if ($key === 'custom_css') {
                    return is_string($val) ? self::stripStyleTags($val) : '';
                }
                if (in_array($key, ['header_scripts', 'footer_scripts'], true)) {
                    if (!current_user_can('unfiltered_html')) {
                        return isset($existing[$key]) ? (string) $existing[$key] : '';
                    }
                    return is_string($val) ? trim($val) : '';
                }
                return sanitize_textarea_field(self::scalarString($val));

            case 'sortable':
                $choices = isset($field['choices']) && is_array($field['choices']) ? array_keys($field['choices']) : [];
                $parts   = array_values(array_filter(array_map('sanitize_key', explode(',', self::scalarString($val)))));
                if (!empty($choices)) {
                    $parts = array_values(array_intersect($parts, $choices));
                    foreach ($choices as $slug) {
                        if (!in_array($slug, $parts, true)) {
                            $parts[] = $slug;
                        }
                    }
                }
                return implode(',', $parts);

            case 'repeater':
                if ($val === '' || !is_array($val)) {
                    return [];
                }
                $subFields = isset($field['fields']) && is_array($field['fields']) ? $field['fields'] : [];
                $rows      = [];
                foreach ($val as $rowIdx => $row) {
                    if ((string) $rowIdx === '__INDEX__' || !is_array($row)) {
                        continue;
                    }
                    $cleanRow   = [];
                    $hasContent = false;
                    foreach ($subFields as $subKey => $subDef) {
                        $rawSub = array_key_exists($subKey, $row) ? $row[$subKey] : ($subDef['default'] ?? '');
                        $cleanSub = $this->sanitizeFieldBySchema((string) $subKey, $rawSub, $subDef, []);
                        if ($cleanSub !== '' && $cleanSub !== []) {
                            $hasContent = true;
                        }
                        $cleanRow[$subKey] = $cleanSub;
                    }
                    if ($hasContent) {
                        $rows[] = $cleanRow;
                    }
                }
                $rows = array_values($rows);
                if ($key === 'myaccount_sales_experts' && class_exists(SalesExpertManager::class)) {
                    $rows = array_values(array_filter($rows, static function (array $r): bool {
                        return trim((string) ($r['name'] ?? '')) !== '' || trim((string) ($r['phone'] ?? '')) !== '';
                    }));
                    $rows = SalesExpertManager::ensureExpertIds($rows);
                }
                return $rows;

            case 'page_url':
                return sanitize_text_field(self::scalarString($val));

            default:
                $strVal = self::scalarString($val);
                if ($key === 'selector' && class_exists('\ErfanSanat\Theme\Core\FontManager')) {
                    return \ErfanSanat\Theme\Core\FontManager::sanitizeCssSelectorList($strVal);
                }
                if (in_array($key, ['font_size', 'line_height', 'body_line_height', 'heading_line_height', 'prose_line_height'], true) && class_exists('\ErfanSanat\Theme\Core\FontManager')) {
                    return \ErfanSanat\Theme\Core\FontManager::sanitizeCssDimension($strVal);
                }
                if (!empty($field['allow_html'])) {
                    return trim(wp_kses($strVal, self::allowedInlineHtmlTags()));
                }
                return sanitize_text_field($strVal);
        }
    }

    /**
     * Safely coerce an arbitrary value to a string without triggering PHP 8.4 array conversion warnings.
     */
    private static function scalarString(mixed $value, string $fallback = ''): string {
        return is_scalar($value) ? (string) $value : $fallback;
    }

    /**
     * Allowlist of safe inline HTML tags for fields marked with allow_html.
     *
     * @return array<string, array<string, bool>>
     */
    private static function allowedInlineHtmlTags(): array {
        $attrs = ['class' => true];
        return [
            'span'   => $attrs,
            'strong' => $attrs,
            'em'     => $attrs,
            'b'      => $attrs,
            'i'      => $attrs,
            'br'     => [],
        ];
    }

    /**
     * Sanitize interactive map embed markup allowing safe <iframe> attributes only.
     */
    public static function sanitizeMapIframe(string $val): string {
        $stripped = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $val);
        $allowed  = [
            'iframe' => [
                'src'             => true,
                'width'           => true,
                'height'          => true,
                'style'           => true,
                'class'           => true,
                'title'           => true,
                'allowfullscreen' => true,
                'loading'         => true,
                'referrerpolicy'  => true,
                'frameborder'     => true,
            ],
        ];
        $clean = trim(wp_kses($stripped, $allowed));
        if ($clean !== '' && stripos($clean, '<iframe') !== false && !preg_match('/\bloading\s*=/i', $clean)) {
            $clean = (string) preg_replace('/<iframe\b/i', '<iframe loading="lazy"', $clean, 1);
        }
        return $clean;
    }

    /**
     * Sanitize submitted options strictly against OptionsSchema::getFieldMap().
     */
    public function sanitizeOptionsBySchema(array $rawOptions, array $existingOptions = []): array {
        $this->sanitizeChoiceCache = [];
        $fieldMap                  = array_merge(OptionsSchema::getFieldMap(), self::getElementorCompatFieldMap());
        $clean                     = [];
        $mergedState               = $existingOptions;

        $pendingDefaultSalesExpert = null;
        foreach ($rawOptions as $key => $val) {
            if ((string) $key === '__INDEX__') {
                continue;
            }
            $cleanKey = sanitize_key((string) $key);
            if (!isset($fieldMap[$cleanKey])) {
                continue;
            }
            if ($cleanKey === 'myaccount_default_sales_expert') {
                $pendingDefaultSalesExpert = $val;
                continue;
            }
            $sanitizedVal           = $this->sanitizeFieldBySchema($cleanKey, $val, $fieldMap[$cleanKey], $mergedState);
            $clean[$cleanKey]       = $sanitizedVal;
            $mergedState[$cleanKey] = $sanitizedVal;
        }

        if ($pendingDefaultSalesExpert !== null && isset($fieldMap['myaccount_default_sales_expert'])) {
            $clean['myaccount_default_sales_expert'] = $this->sanitizeFieldBySchema(
                'myaccount_default_sales_expert',
                $pendingDefaultSalesExpert,
                $fieldMap['myaccount_default_sales_expert'],
                $mergedState
            );
        }

        return $clean;
    }

    /**
     * Shared persistence logic for AJAX and standard POST saves.
     */
    protected function processSavePayload(array $rawOptions): array {
        $existing = function_exists('es_get_all_saved_options')
            ? es_get_all_saved_options()
            : get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $cleanOptions = $this->sanitizeOptionsBySchema($rawOptions, $existing);
        $merged       = array_merge($existing, $cleanOptions);
        if (function_exists('es_save_split_options')) {
            es_save_split_options($merged);
        } else {
            update_option(self::OPTION_NAME, $merged);
        }

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        } else {
            self::clearThemeTokensCache();
        }
        self::clearPageSlugStatusCache();
        self::purgeExternalPageCaches();

        return $merged;
    }

    /**
     * Extract submitted options array from JSON payload or standard POST fields.
     *
     * Using `es_options_json` avoids PHP `max_input_vars` truncation when forms
     * exceed 1,000 inputs. Returns null only when an invalid JSON payload is sent.
     */
    protected function extractRawOptionsFromRequest(): ?array {
        if (isset($_POST['es_options_json'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called by save handlers after wp_verify_nonce(self::NONCE_ACTION)
            $decoded = json_decode((string) wp_unslash($_POST['es_options_json']), true); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only called after wp_verify_nonce(); every option is sanitized by sanitizeOptionsBySchema()
            return is_array($decoded) ? $decoded : null;
        }

        if (isset($_POST['es_options'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called by save handlers after wp_verify_nonce(self::NONCE_ACTION)
            return (array) wp_unslash($_POST['es_options']); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only called after wp_verify_nonce(); every option is sanitized by sanitizeOptionsBySchema()
        }

        if (isset($_POST['options'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called by save handlers after wp_verify_nonce(self::NONCE_ACTION)
            return (array) wp_unslash($_POST['options']); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only called after wp_verify_nonce(); every option is sanitized by sanitizeOptionsBySchema()
        }

        return [];
    }

    /**
     * Handle AJAX options saving securely.
     */
    public function handleAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است. لطفاً صفحه را رفرش فرمایید.', 'erfansanat')], 403);
            return;
        }

        $rawOptions = $this->extractRawOptionsFromRequest();
        if ($rawOptions === null) {
            wp_send_json_error(['message' => __('ساختار داده‌های ارسالی نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        $merged = $this->processSavePayload($rawOptions);

        $response = [
            'message' => __('تنظیمات پوسته عرفان صنعت اصفهان با موفقیت ذخیره شد.', 'erfansanat'),
        ];
        if (class_exists(SalesExpertManager::class)) {
            $response['sales_expert_choices']    = SalesExpertManager::getSelectChoices(true, __('پیش‌فرض عمومی (تنظیمات بخش تماس و پشتیبانی)', 'erfansanat'), $merged);
            $response['sales_expert_default']    = (string) ($merged['myaccount_default_sales_expert'] ?? '');
            $response['myaccount_sales_experts'] = is_array($merged['myaccount_sales_experts'] ?? null)
                ? array_values($merged['myaccount_sales_experts'])
                : [];
        }

        wp_send_json_success($response);
    }

    /**
     * Handle non-AJAX POST form submission fallback.
     */
    public function handleNonAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die(esc_html__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        $rawOptions = $this->extractRawOptionsFromRequest() ?? [];
        $this->processSavePayload($rawOptions);

        $tab      = isset($_POST['es_active_tab']) ? sanitize_key(wp_unslash($_POST['es_active_tab'])) : '';
        $subpanel = isset($_POST['es_active_subpanel']) ? sanitize_key(wp_unslash($_POST['es_active_subpanel'])) : '';
        $url      = admin_url(
            'admin.php?page=' . self::MENU_SLUG
            . '&saved=1'
            . ($tab !== '' ? '&tab=' . $tab : '')
            . ($subpanel !== '' ? '&subpanel=' . $subpanel : '')
        );
        wp_safe_redirect($url);
        exit;
    }

    /**
     * Reset all theme options back to OptionsSchema defaults via AJAX.
     */
    public function handleAjaxReset(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $defaults = array_merge(OptionsSchema::getDefaults(), self::getElementorCompatDefaults());
        if (function_exists('es_save_split_options')) {
            es_save_split_options($defaults);
        } else {
            update_option(self::OPTION_NAME, $defaults);
        }

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        } else {
            self::clearThemeTokensCache();
        }
        self::clearPageSlugStatusCache();
        self::purgeExternalPageCaches();

        wp_send_json_success([
            'message' => __('تمام تنظیمات به مقادیر پیش‌فرض کارخانه بازنشانی شد.', 'erfansanat'),
        ]);
    }

    /**
     * Export current theme options as validated JSON via AJAX.
     */
    public function handleAjaxExport(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $stored = function_exists('es_get_all_saved_options')
            ? es_get_all_saved_options()
            : get_option(self::OPTION_NAME, []);
        if (!is_array($stored)) {
            $stored = [];
        }

        wp_send_json_success([
            'filename' => 'ese-theme-options-' . wp_date('Y-m-d-His') . '.json',
            'payload'  => [
                'theme'          => 'ese-new-theme',
                'schema_version' => defined('ES_OPTIONS_SCHEMA_VERSION') ? ES_OPTIONS_SCHEMA_VERSION : '2.0.0',
                'exported_at'    => wp_date('c'),
                'options'        => $stored,
            ],
        ]);
    }

    /**
     * Import theme options from JSON payload securely via AJAX.
     */
    public function handleAjaxImport(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $rawJson = isset($_POST['import_json']) ? (string) wp_unslash($_POST['import_json']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload decoded and sanitized key by key below (nonce verified above)
        $decoded = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            wp_send_json_error(['message' => __('فایل JSON نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        $candidate = isset($decoded['options']) && is_array($decoded['options']) ? $decoded['options'] : $decoded;
        if (!is_array($candidate) || empty($candidate)) {
            wp_send_json_error(['message' => __('هیچ تنظیم معتبری در فایل یافت نشد.', 'erfansanat')], 400);
            return;
        }

        $existing = function_exists('es_get_all_saved_options')
            ? es_get_all_saved_options()
            : get_option(self::OPTION_NAME, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $sanitized = $this->sanitizeOptionsBySchema($candidate, $existing);
        if (empty($sanitized)) {
            wp_send_json_error(['message' => __('کلیدهای فایل با اسکیماى قالب مطابقت ندارند.', 'erfansanat')], 400);
            return;
        }

        $merged = array_merge($existing, $sanitized);
        if (function_exists('es_save_split_options')) {
            es_save_split_options($merged);
        } else {
            update_option(self::OPTION_NAME, $merged);
        }

        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        } else {
            self::clearThemeTokensCache();
        }
        self::clearPageSlugStatusCache();
        self::purgeExternalPageCaches();

        wp_send_json_success([
            'message' => sprintf(__('%d تنظیم با موفقیت درون‌ریزی و ذخیره شد.', 'erfansanat'), count($sanitized)),
            'count'   => count($sanitized),
        ]);
    }

    /**
     * Inspect a page URL / slug and assess its status in the WordPress database.
     *
     * @param string $url Target URL, path, or slug entered by user.
     * @param string $targetTemplate Expected WordPress page template (e.g. 'page-templates/contact.php').
     * @param string $targetType Target type: 'template', 'archive', 'shop', 'blog'.
     * @param string $targetTitle Target page title for auto-creation.
     * @param array $fallbackSlugs Optional list of fallback slugs.
     * @return array Status array with keys: state ('green'|'yellow'|'red'|'blue'|'slate'|'empty'), message, page_id, slug, etc.
     */
    public static function getPageSlugStatus(string $url, string $targetTemplate = '', string $targetType = 'template', string $targetTitle = '', array $fallbackSlugs = []): array {
        $memoKey = md5($url . '|' . $targetTemplate . '|' . $targetType . '|' . $targetTitle . '|' . implode(',', $fallbackSlugs));
        if (isset(self::$pageSlugStatusCache[$memoKey])) {
            return self::$pageSlugStatusCache[$memoKey];
        }

        $result = self::computePageSlugStatus($url, $targetTemplate, $targetType, $targetTitle, $fallbackSlugs);
        return self::$pageSlugStatusCache[$memoKey] = $result;
    }

    /**
     * Uncached implementation of getPageSlugStatus() with memoized theme template map.
     *
     * @param array<int, string> $fallbackSlugs
     * @return array<string, mixed>
     */
    private static function computePageSlugStatus(string $url, string $targetTemplate = '', string $targetType = 'template', string $targetTitle = '', array $fallbackSlugs = []): array {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return [
                'state'   => 'empty',
                'message' => __('آدرسی وارد نشده است (از مقدار پیش‌فرض استفاده می‌شود).', 'erfansanat'),
            ];
        }

        if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, 'tel:') || str_starts_with($trimmed, 'mailto:')) {
            return [
                'state'   => 'slate',
                'message' => __('پیوند لنگر، تماس تلفنی یا ایمیل (بدون نیاز به برگه داخلی).', 'erfansanat'),
            ];
        }

        $homeHost = function_exists('home_url') ? (string) wp_parse_url(home_url(), PHP_URL_HOST) : '';
        $urlHost  = (string) wp_parse_url($trimmed, PHP_URL_HOST);
        if (!empty($urlHost) && !empty($homeHost) && strcasecmp($urlHost, $homeHost) !== 0) {
            return [
                'state'   => 'slate',
                'message' => sprintf(__('پیوند خارجی به دامنه %s (بدون نیاز به برگه داخلی).', 'erfansanat'), $urlHost),
            ];
        }

        $path = wp_parse_url($trimmed, PHP_URL_PATH) ?: $trimmed;
        $path = trim((string) $path, '/');
        if ($path === '') {
            return [
                'state'   => 'green',
                'message' => __('اشاره به صفحه اصلی وب‌سایت.', 'erfansanat'),
            ];
        }

        $segments = explode('/', $path);
        $rawSlug  = urldecode(end($segments));
        $sanSlug  = function_exists('sanitize_title') ? sanitize_title($rawSlug) : $rawSlug;

        global $wpdb;

        // 1. Archive check (projects)
        if ($targetType === 'archive') {
            if ($wpdb) {
                $collidingPage = $wpdb->get_row($wpdb->prepare(
                    "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND (post_name = %s OR post_name = %s) LIMIT 1",
                    $rawSlug, $sanSlug
                ));
                if ($collidingPage) {
                    return [
                        'state'   => 'yellow',
                        'message' => sprintf(__('یک برگه وردپرس با نامک «%s» ساخته شده است که ممکن است با صفحه آرشیو تداخل کند.', 'erfansanat'), $collidingPage->post_title),
                        'page_id' => (int) $collidingPage->ID,
                        'slug'    => $rawSlug,
                    ];
                }
            }
            return [
                'state'   => 'green',
                'message' => __('آدرس مستقیماً به صفحه آرشیو پست‌تایپ اشاره می‌کند.', 'erfansanat'),
                'slug'    => $rawSlug,
            ];
        }

        // 2. Shop check
        if ($targetType === 'shop') {
            if (function_exists('wc_get_page_id')) {
                $shopId = (int) wc_get_page_id('shop');
                if ($shopId > 0 && function_exists('get_post_status') && get_post_status($shopId) === 'publish') {
                    return [
                        'state'   => 'green',
                        'message' => sprintf(__('برگه فروشگاه ووکامرس (شناسه: %d) فعال و در دسترس است.', 'erfansanat'), $shopId),
                        'page_id' => $shopId,
                        'slug'    => $rawSlug,
                    ];
                }
            }
        }

        // 3. Blog check
        if ($targetType === 'blog') {
            $postsPageId = function_exists('get_option') ? (int) get_option('page_for_posts', 0) : 0;
            if ($postsPageId > 0 && function_exists('get_post_status') && get_post_status($postsPageId) === 'publish') {
                return [
                    'state'   => 'green',
                    'message' => sprintf(__('برگه وبلاگ و نوشته‌های وردپرس (شناسه: %d) فعال و در دسترس است.', 'erfansanat'), $postsPageId),
                    'page_id' => $postsPageId,
                    'slug'    => $rawSlug,
                ];
            }
        }

        if (!$wpdb) {
            return [
                'state'   => 'neutral',
                'message' => __('دیتابیس در دسترس نیست.', 'erfansanat'),
            ];
        }

        // 4. Trash Check (Red State: prevents -2 collisions)
        $trashLike1 = $wpdb->esc_like($rawSlug . '__trashed') . '%';
        $trashLike2 = $wpdb->esc_like($sanSlug . '__trashed') . '%';
        $trashed = $wpdb->get_row($wpdb->prepare(
            "SELECT p.ID, p.post_title, p.post_name FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_desired_post_slug'
             WHERE p.post_type = 'page' AND p.post_status = 'trash' AND (p.post_name = %s OR p.post_name = %s OR p.post_name LIKE %s OR p.post_name LIKE %s OR pm.meta_value = %s OR pm.meta_value = %s)
             ORDER BY p.ID DESC LIMIT 1",
            $rawSlug, $sanSlug, $trashLike1, $trashLike2, $rawSlug, $sanSlug
        ));

        if ($trashed) {
            return [
                'state'      => 'red',
                'message'    => sprintf(
                    __('هشدار تداخل: برگه «%s» (شناسه: %d) با همین نامک در سطل زباله قرار دارد. برای جلوگیری از تداخل نامک و ایجاد پسوند عددی (-2)، سطل زباله را خالی یا این برگه را کاملاً پاک کنید.', 'erfansanat'),
                    $trashed->post_title ?: $rawSlug,
                    (int) $trashed->ID
                ),
                'page_id'    => (int) $trashed->ID,
                'slug'       => $rawSlug,
            ];
        }

        // 5. Active Pages Check
        // ADM-09: an administrator may have renamed the page (e.g. about-us), so
        // the declared fallback slugs are accepted as valid matches too.
        $candidateSlugs = [$rawSlug, $sanSlug];
        foreach ($fallbackSlugs as $fallbackSlug) {
            $fallbackSlug = trim((string) $fallbackSlug);
            if ($fallbackSlug === '') {
                continue;
            }
            $candidateSlugs[] = urldecode($fallbackSlug);
            $candidateSlugs[] = function_exists('sanitize_title') ? sanitize_title($fallbackSlug) : $fallbackSlug;
        }
        $candidateSlugs = array_values(array_unique(array_filter($candidateSlugs)));

        $slugPlaceholders = implode(', ', array_fill(0, count($candidateSlugs), '%s'));
        $active = $wpdb->get_row($wpdb->prepare(
            "SELECT ID, post_title, post_name, post_status FROM {$wpdb->posts}
             WHERE post_type = 'page' AND post_status IN ('publish', 'draft', 'pending', 'private') AND post_name IN ({$slugPlaceholders})
             ORDER BY CASE WHEN post_status = 'publish' THEN 1 ELSE 2 END, ID DESC LIMIT 1",
            ...$candidateSlugs
        ));

        if ($active) {
            $assignedTemplate = function_exists('get_page_template_slug') ? (string) get_page_template_slug($active->ID) : '';
            if (self::$themePageTemplatesCache === null) {
                self::$themePageTemplatesCache = function_exists('wp_get_theme') ? (array) wp_get_theme()->get_page_templates() : [];
            }
            $themeTemplates = self::$themePageTemplatesCache;
            $targetLabel      = $themeTemplates[$targetTemplate] ?? $targetTemplate;
            $currentLabel     = !empty($assignedTemplate) ? ($themeTemplates[$assignedTemplate] ?? $assignedTemplate) : __('قالب پیش‌فرض (Default)', 'erfansanat');

            $isMatch = false;
            if (empty($targetTemplate)) {
                $isMatch = true;
            } elseif ($assignedTemplate === $targetTemplate) {
                $isMatch = true;
            } else {
                // Canonical equivalence check (handles page-templates/page-X.php vs page-templates/X.php)
                $canonicalTarget   = str_replace(['page-templates/page-', 'page-templates/'], '', $targetTemplate);
                $canonicalAssigned = str_replace(['page-templates/page-', 'page-templates/'], '', $assignedTemplate);
                if (!empty($canonicalTarget) && $canonicalTarget === $canonicalAssigned) {
                    $isMatch = true;
                }
            }

            if ($isMatch) {
                return [
                    'state'           => 'green',
                    'message'         => sprintf(__('برگه «%s» (شناسه: %d) فعال است و قالب هدف به درستی متصل است.', 'erfansanat'), $active->post_title, (int) $active->ID),
                    'page_id'         => (int) $active->ID,
                    'slug'            => $rawSlug,
                    'target_template' => $targetTemplate,
                ];
            }

            return [
                'state'            => 'yellow',
                'message'          => sprintf(
                    __('برگه «%s» (شناسه: %d) یافت شد، اما قالب آن روی «%s» تنظیم است (قالب موردنیاز: «%s»).', 'erfansanat'),
                    $active->post_title,
                    (int) $active->ID,
                    $currentLabel,
                    $targetLabel
                ),
                'page_id'          => (int) $active->ID,
                'slug'             => $rawSlug,
                'target_template'  => $targetTemplate,
                'current_template' => $assignedTemplate,
                'page_title'       => $active->post_title,
            ];
        }

        // 6. Not Found (Blue State: 1-click auto create)
        return [
            'state'           => 'blue',
            'message'         => sprintf(__('هیچ برگه‌ای با نامک «%s» در سایت یافت نشد. می‌توانید با دکمه زیر برگه را به طور خودکار ایجاد نمایید.', 'erfansanat'), $rawSlug),
            'slug'            => $rawSlug,
            'target_template' => $targetTemplate,
            'page_title'      => $targetTitle ?: $rawSlug,
        ];
    }

    /**
     * AJAX handler: Live-compute unique project counts per urban tab & total union.
     */
    public function handleAjaxCountUrbanProjects(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $rawJson = isset($_POST['tabs_json']) ? (string) wp_unslash($_POST['tabs_json']) : '[]'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload decoded and sanitized key by key below (nonce verified above)
        $tabs    = json_decode($rawJson, true);
        if (!is_array($tabs)) {
            $tabs = [];
        }

        $cleanTabs = [];
        foreach (array_values($tabs) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cleanTabs[] = [
                'term_id'     => sanitize_text_field((string) ($row['term_id'] ?? '0')),
                'term_slugs'  => sanitize_text_field((string) ($row['term_slugs'] ?? '')),
                'project_ids' => sanitize_text_field((string) ($row['project_ids'] ?? '')),
                'orderby'     => sanitize_key((string) ($row['orderby'] ?? 'inherit')),
            ];
        }

        $counts = function_exists('es_compute_urban_projects_counts')
            ? es_compute_urban_projects_counts($cleanTabs, function_exists('es_opt') ? (string) es_opt('urban_orderby', 'date') : 'date')
            : ['tabs' => [], 'all_total' => 0];

        $tabStats = [];
        foreach ($cleanTabs as $idx => $_unused) {
            $info       = $counts['tabs'][$idx] ?? ['total' => 0, 'tax_count' => 0, 'manual_count' => 0];
            $tabStats[] = [
                'total'        => (int) ($info['total'] ?? 0),
                'tax_count'    => (int) ($info['tax_count'] ?? 0),
                'manual_count' => (int) ($info['manual_count'] ?? 0),
            ];
        }

        wp_send_json_success([
            'all_total' => (int) ($counts['all_total'] ?? 0),
            'tabs'      => $tabStats,
        ]);
    }

    /**
     * AJAX handler: Check page status for a given URL / slug dynamically.
     */
    public function handleAjaxCheckPageStatus(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $url            = isset($_POST['url']) ? sanitize_text_field(wp_unslash($_POST['url'])) : '';
        $targetTemplate = isset($_POST['target_template']) ? sanitize_text_field(wp_unslash($_POST['target_template'])) : '';
        $targetType     = isset($_POST['target_type']) ? sanitize_key(wp_unslash($_POST['target_type'])) : 'template';
        $targetTitle    = isset($_POST['target_title']) ? sanitize_text_field(wp_unslash($_POST['target_title'])) : '';

        $fallbackSlugs  = [];
        if (isset($_POST['fallback_slugs'])) {
            $decodedFallback = json_decode((string) wp_unslash($_POST['fallback_slugs']), true); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload decoded and sanitized key by key below (nonce verified above)
            if (is_array($decodedFallback)) {
                $fallbackSlugs = array_map('sanitize_title', array_filter(array_map('strval', $decodedFallback)));
            }
        }

        $status = self::getPageSlugStatus($url, $targetTemplate, $targetType, $targetTitle, $fallbackSlugs);
        $html   = FieldRenderer::renderPageStatusBadge($status);

        wp_send_json_success([
            'status' => $status,
            'html'   => $html,
        ]);
    }

    protected static function isAllowedPageTemplate(string $template): bool {
        if ($template === '' || $template === 'default') {
            return true;
        }
        $allowed = [];
        if (function_exists('wp_get_theme')) {
            $theme = wp_get_theme();
            if (is_object($theme) && method_exists($theme, 'get_page_templates')) {
                $allowed = array_keys((array) $theme->get_page_templates(null, 'page'));
            }
        }
        foreach (self::getManagedThemePagesManifest() as $mItem) {
            $mTpl = (string) ($mItem['target_template'] ?? '');
            if ($mTpl !== '') {
                $allowed[] = $mTpl;
            }
        }
        return in_array($template, array_unique($allowed), true);
    }

    /**
     * AJAX handler: Auto-create a page for a missing slug and assign its target template (1-Click).
     */
    public function handleAjaxCreatePageForSlug(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $rawSlug        = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
        $targetTemplate = isset($_POST['target_template']) ? sanitize_text_field(wp_unslash($_POST['target_template'])) : '';
        $targetTitle    = isset($_POST['target_title']) ? sanitize_text_field(wp_unslash($_POST['target_title'])) : '';

        $slug = sanitize_title($rawSlug);
        if ($slug === '') {
            wp_send_json_error(['message' => __('نامک برگه نامعتبر یا خالی است.', 'erfansanat')], 400);
            return;
        }
        if ($targetTemplate !== '' && !self::isAllowedPageTemplate($targetTemplate)) {
            wp_send_json_error(['message' => __('قالب هدف مجاز نیست.', 'erfansanat')], 400);
            return;
        }

        if (empty($targetTitle)) {
            $targetTitle = ucfirst(str_replace('-', ' ', $slug));
        }

        $postId = wp_insert_post([
            'post_title'  => $targetTitle,
            'post_name'   => $slug,
            'post_type'   => 'page',
            'post_status' => 'publish',
        ]);

        if (is_wp_error($postId) || empty($postId)) {
            $err = is_wp_error($postId) ? $postId->get_error_message() : __('خطا در ساخت برگه.', 'erfansanat');
            wp_send_json_error(['message' => $err], 500);
            return;
        }

        if (!empty($targetTemplate)) {
            update_post_meta((int) $postId, '_wp_page_template', $targetTemplate);
        }

        self::clearAdminDiagnosticCaches();
        $newStatus = self::getPageSlugStatus('/' . $slug . '/', $targetTemplate, 'template', $targetTitle);
        $html      = FieldRenderer::renderPageStatusBadge($newStatus);

        wp_send_json_success([
            'page_id' => (int) $postId,
            'status'  => $newStatus,
            'html'    => $html,
            'message' => sprintf(__('برگه «%s» با موفقیت ایجاد و قالب مربوطه تنظیم شد.', 'erfansanat'), $targetTitle),
        ]);
    }

    /**
     * AJAX handler: Assign the target template to an existing page (1-Click).
     */
    public function handleAjaxAssignPageTemplate(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['es_nonce']))
            : (isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '');

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $pageId         = isset($_POST['page_id']) ? (int) wp_unslash($_POST['page_id']) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- (int) cast of the page id
        $targetTemplate = isset($_POST['target_template']) ? sanitize_text_field(wp_unslash($_POST['target_template'])) : '';
        $existingPage   = $pageId > 0 ? get_post($pageId) : null;

        if (!$existingPage || ($existingPage->post_type ?? '') !== 'page') {
            wp_send_json_error(['message' => __('شناسه برگه نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        if ($targetTemplate === '' || !self::isAllowedPageTemplate($targetTemplate)) {
            wp_send_json_error(['message' => __('قالب هدف نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        update_post_meta($pageId, '_wp_page_template', $targetTemplate);

        self::clearAdminDiagnosticCaches();
        $post      = get_post($pageId);
        $newStatus = self::getPageSlugStatus('/' . $post->post_name . '/', $targetTemplate, 'template', $post->post_title);
        $html      = FieldRenderer::renderPageStatusBadge($newStatus);

        wp_send_json_success([
            'page_id' => $pageId,
            'status'  => $newStatus,
            'html'    => $html,
            'message' => __('قالب هدف با موفقیت به برگه اختصاص داده شد.', 'erfansanat'),
        ]);
    }

    /**
     * Collect all managed theme pages declared via page_url_* fields in OptionsSchema.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getManagedThemePagesManifest(): array {
        $fieldMap      = OptionsSchema::getFieldMap();
        $storedOptions = function_exists('get_option') ? get_option(self::OPTION_NAME, []) : [];
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }
        $manifest      = [];

        foreach ($fieldMap as $key => $field) {
            if (
                ($field['type'] ?? '') !== 'page_url'
                || !str_starts_with((string) $key, 'page_url_')
                || (empty($field['target_type']) && empty($field['target_template']))
            ) {
                continue;
            }

            $configuredUrl = trim((string) ($storedOptions[$key] ?? ($field['default'] ?? '')));
            if ($configuredUrl === '') {
                $configuredUrl = trim((string) ($field['default'] ?? ''));
            }

            $parsedPath = wp_parse_url($configuredUrl, PHP_URL_PATH);
            $trimmed    = trim((string) ($parsedPath ?: $configuredUrl), '/');
            $segments   = $trimmed !== '' ? explode('/', $trimmed) : [];
            $slug       = !empty($segments) ? urldecode((string) end($segments)) : '';

            $manifest[] = [
                'option_key'      => (string) $key,
                'label'           => (string) ($field['label'] ?? $key),
                'desc'            => (string) ($field['desc'] ?? ''),
                'url'             => $configuredUrl,
                'slug'            => $slug,
                'target_type'     => (string) ($field['target_type'] ?? 'template'),
                'target_template' => (string) ($field['target_template'] ?? ''),
                'target_title'    => (string) ($field['target_page_title'] ?? ($field['target_title'] ?? $slug)),
                'fallback_slugs'  => is_array($field['fallback_slugs'] ?? null) ? $field['fallback_slugs'] : [],
            ];
        }

        return $manifest;
    }

    /**
     * Scan live WordPress status for all managed theme pages.
     *
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     summary: array{total: int, ready: int, missing: int, needs_fix: int, trashed: int}
     * }
     */
    public static function scanManagedThemePages(): array {
        $manifest = self::getManagedThemePagesManifest();
        $items    = [];
        $summary  = [
            'total'     => 0,
            'ready'     => 0,
            'missing'   => 0,
            'needs_fix' => 0,
            'trashed'   => 0,
        ];

        foreach ($manifest as $entry) {
            $status = self::getPageSlugStatus(
                (string) $entry['url'],
                (string) $entry['target_template'],
                (string) $entry['target_type'],
                (string) $entry['target_title'],
                (array) $entry['fallback_slugs']
            );

            $state        = (string) ($status['state'] ?? 'neutral');
            $pageId       = (int) ($status['page_id'] ?? 0);
            $actionNeeded = 'none';

            if ($state === 'blue') {
                $actionNeeded = 'create';
                $summary['missing']++;
            } elseif ($state === 'yellow' && $entry['target_type'] !== 'archive' && $pageId > 0) {
                $actionNeeded = 'assign_template';
                $summary['needs_fix']++;
            } elseif ($state === 'red' && $pageId > 0) {
                $actionNeeded = 'restore_trash';
                $summary['trashed']++;
            } elseif ($state === 'green') {
                $summary['ready']++;
            } else {
                $summary['needs_fix']++;
            }

            $summary['total']++;

            $editUrl = ($pageId > 0 && function_exists('get_edit_post_link')) ? (string) get_edit_post_link($pageId, 'raw') : '';
            $viewUrl = '';
            if ($pageId > 0 && $state !== 'red' && function_exists('get_permalink')) {
                $viewUrl = (string) get_permalink($pageId);
            } elseif ($entry['target_type'] === 'archive' && function_exists('home_url')) {
                $viewUrl = home_url('/' . ltrim((string) $entry['url'], '/'));
            }

            $items[] = [
                'option_key'      => $entry['option_key'],
                'label'           => $entry['label'],
                'title'           => $entry['target_title'],
                'slug'            => $entry['slug'],
                'url'             => $entry['url'],
                'target_type'     => $entry['target_type'],
                'target_template' => $entry['target_template'],
                'state'           => $state,
                'message'         => (string) ($status['message'] ?? ''),
                'page_id'         => $pageId,
                'edit_url'        => $editUrl,
                'view_url'        => $viewUrl,
                'action_needed'   => $actionNeeded,
            ];
        }

        return [
            'items'   => $items,
            'summary' => $summary,
        ];
    }

    /**
     * Seed missing default theme options for a specific managed page without overwriting existing customizations.
     *
     * @return int Number of newly seeded option keys.
     */
    protected static function seedMissingPageDefaultOptions(string $optionKey, string $slug): int {
        $prefixMap = [
            'page_url_warranty'    => ['warranty_'],
            'page_url_contact'     => ['contact_'],
            'page_url_about'       => ['about_'],
            'page_url_services'    => ['services_page_'],
            'page_url_recruitment' => ['recruit_'],
            'page_url_faq'         => ['faq_page_'],
            'page_url_licenses'    => ['licenses_'],
            'page_url_arya'        => ['arya_'],
        ];

        $defaults = OptionsSchema::getDefaults();
        $stored   = function_exists('es_get_all_saved_options')
            ? es_get_all_saved_options()
            : get_option(self::OPTION_NAME, []);
        if (!is_array($stored)) {
            $stored = [];
        }

        $seeded = 0;
        if (!isset($stored[$optionKey]) || trim((string) $stored[$optionKey]) === '') {
            $stored[$optionKey] = '/' . trim($slug, '/') . '/';
            $seeded++;
        }

        $prefixes = $prefixMap[$optionKey] ?? [];
        if (!empty($prefixes)) {
            foreach ($defaults as $defKey => $defVal) {
                if (array_key_exists($defKey, $stored)) {
                    continue;
                }
                foreach ($prefixes as $prefix) {
                    if (str_starts_with((string) $defKey, $prefix)) {
                        $stored[$defKey] = $defVal;
                        $seeded++;
                        break;
                    }
                }
            }
        }

        if ($seeded > 0) {
            if (function_exists('es_save_split_options')) {
                es_save_split_options($stored);
            } else {
                update_option(self::OPTION_NAME, $stored);
            }
            if (function_exists('es_clear_options_cache')) {
                es_clear_options_cache();
            }
        }

        return $seeded;
    }

    /**
     * Auto-create, restore from trash, or attach page templates for missing/misconfigured theme pages
     * and seed their default theme options.
     *
     * @param string|null $onlyKey Optional single page_url_* option key; null provisions all pending pages.
     * @return array{
     *     created: int,
     *     fixed: int,
     *     restored: int,
     *     seeded_options: int,
     *     errors: array<int, string>,
     *     details: array<int, string>
     * }
     */
    public static function provisionManagedThemePages(?string $onlyKey = null): array {
        $scan    = self::scanManagedThemePages();
        $created = 0;
        $fixed   = 0;
        $restored = 0;
        $seededTotal = 0;
        $errors  = [];
        $details = [];
        $touchedRewrite = false;

        foreach ($scan['items'] as $item) {
            if ($onlyKey !== null && $onlyKey !== '' && $item['option_key'] !== $onlyKey) {
                continue;
            }

            $action = (string) $item['action_needed'];
            if ($action === 'none' || $item['target_type'] === 'archive') {
                continue;
            }

            $slug           = sanitize_title((string) $item['slug']) ?: (string) $item['slug'];
            $title          = (string) ($item['title'] ?: $slug);
            $targetTemplate = (string) $item['target_template'];
            $targetType     = (string) $item['target_type'];

            if ($action === 'create') {
                $postId = wp_insert_post([
                    'post_title'  => $title,
                    'post_name'   => $slug,
                    'post_type'   => 'page',
                    'post_status' => 'publish',
                ], true);

                if (is_wp_error($postId) || (int) $postId <= 0) {
                    $errors[] = sprintf(
                        __('خطا در ساخت برگه «%s»: %s', 'erfansanat'),
                        $title,
                        is_wp_error($postId) ? $postId->get_error_message() : __('خطای نامشخص', 'erfansanat')
                    );
                    continue;
                }

                $postId = (int) $postId;
                if ($targetTemplate !== '') {
                    update_post_meta($postId, '_wp_page_template', $targetTemplate);
                }
                if ($targetType === 'blog' && (int) get_option('page_for_posts', 0) <= 0) {
                    update_option('page_for_posts', $postId);
                }
                if ($targetType === 'shop' && function_exists('wc_get_page_id') && (int) wc_get_page_id('shop') <= 0) {
                    update_option('woocommerce_shop_page_id', $postId);
                }

                $seededTotal += self::seedMissingPageDefaultOptions((string) $item['option_key'], $slug);
                $created++;
                $touchedRewrite = true;
                $details[] = sprintf(__('برگه «%s» (/%s/) ساخته و درون‌ریزی شد.', 'erfansanat'), $title, $slug);
            } elseif ($action === 'assign_template' && (int) $item['page_id'] > 0) {
                $pageId = (int) $item['page_id'];
                if ($targetTemplate !== '') {
                    update_post_meta($pageId, '_wp_page_template', $targetTemplate);
                }
                $seededTotal += self::seedMissingPageDefaultOptions((string) $item['option_key'], $slug);
                $fixed++;
                $details[] = sprintf(__('قالب اختصاصی برگه «%s» متصل شد.', 'erfansanat'), $title);
            } elseif ($action === 'restore_trash' && (int) $item['page_id'] > 0) {
                $pageId = (int) $item['page_id'];
                if (function_exists('get_post_type') && get_post_type($pageId) !== 'page') {
                    continue;
                }
                if (function_exists('wp_untrash_post')) {
                    wp_untrash_post($pageId);
                }
                wp_update_post([
                    'ID'          => $pageId,
                    'post_status' => 'publish',
                    'post_name'   => $slug,
                ]);
                if ($targetTemplate !== '') {
                    update_post_meta($pageId, '_wp_page_template', $targetTemplate);
                }
                $seededTotal += self::seedMissingPageDefaultOptions((string) $item['option_key'], $slug);
                $restored++;
                $touchedRewrite = true;
                $details[] = sprintf(__('برگه «%s» از سطل زباله بازیابی، منتشر و متصل شد.', 'erfansanat'), $title);
            }
        }

        if ($touchedRewrite && function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules(false);
        }

        self::clearAdminDiagnosticCaches();

        return [
            'created'        => $created,
            'fixed'          => $fixed,
            'restored'       => $restored,
            'seeded_options' => $seededTotal,
            'errors'         => $errors,
            'details'        => $details,
        ];
    }

    /**
     * Render HTML table rows for the Managed Theme Pages scanner/provisioner table.
     *
     * @param array<int, array<string, mixed>> $items
     */
    protected static function renderThemePagesRowsHtml(array $items): string {
        ob_start();
        foreach ($items as $item) {
            $state        = (string) ($item['state'] ?? 'neutral');
            $actionNeeded = (string) ($item['action_needed'] ?? 'none');
            $badgeLabel   = __('آماده و فعال', 'erfansanat');
            $badgeClass   = 'es-pages-badge--green';

            if ($state === 'blue') {
                $badgeLabel = __('وجود ندارد', 'erfansanat');
                $badgeClass = 'es-pages-badge--blue';
            } elseif ($state === 'yellow') {
                $badgeLabel = __('نیازمند اتصال قالب', 'erfansanat');
                $badgeClass = 'es-pages-badge--yellow';
            } elseif ($state === 'red') {
                $badgeLabel = __('در سطل زباله', 'erfansanat');
                $badgeClass = 'es-pages-badge--red';
            }

            $btnLabel = '';
            if ($actionNeeded === 'create') {
                $btnLabel = __('ساخت و درون‌ریزی', 'erfansanat');
            } elseif ($actionNeeded === 'assign_template') {
                $btnLabel = __('اتصال قالب', 'erfansanat');
            } elseif ($actionNeeded === 'restore_trash') {
                $btnLabel = __('بازیابی و انتشار', 'erfansanat');
            }
            ?>
            <tr data-option-key="<?php echo esc_attr((string) $item['option_key']); ?>">
                <td>
                    <strong><?php echo esc_html((string) $item['title']); ?></strong>
                    <div class="es-pages-row-sub"><?php echo esc_html((string) $item['label']); ?></div>
                </td>
                <td><code dir="ltr"><?php echo esc_html((string) $item['url']); ?></code></td>
                <td>
                    <?php if (!empty($item['target_template'])): ?>
                        <code dir="ltr"><?php echo esc_html((string) $item['target_template']); ?></code>
                    <?php else: ?>
                        <span class="es-pages-row-sub"><?php echo esc_html($item['target_type'] === 'archive' ? __('آرشیو پست‌تایپ', 'erfansanat') : __('برگه استاندارد', 'erfansanat')); ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="es-pages-badge <?php echo esc_attr($badgeClass); ?>" title="<?php echo esc_attr((string) $item['message']); ?>">
                        <?php echo esc_html($badgeLabel); ?>
                    </span>
                </td>
                <td>
                    <div class="es-pages-actions">
                        <?php if ($btnLabel !== ''): ?>
                            <button
                                type="button"
                                class="button button-small button-primary es-theme-page-action-btn"
                                data-option-key="<?php echo esc_attr((string) $item['option_key']); ?>"
                            ><?php echo esc_html($btnLabel); ?></button>
                        <?php endif; ?>
                        <?php if (!empty($item['view_url'])): ?>
                            <a class="button button-small" href="<?php echo esc_url((string) $item['view_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('مشاهده', 'erfansanat'); ?></a>
                        <?php endif; ?>
                        <?php if (!empty($item['edit_url'])): ?>
                            <a class="es-diag-edit-link" href="<?php echo esc_url((string) $item['edit_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('ویرایش', 'erfansanat'); ?></a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php
        }
        return (string) ob_get_clean();
    }

    /**
     * AJAX handler: Re-scan all managed theme pages status.
     */
    public function handleAjaxScanThemePages(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        self::clearAdminDiagnosticCaches();
        $scan = self::scanManagedThemePages();
        if (function_exists('set_transient')) {
            set_transient(self::PAGES_SCAN_TRANSIENT, $scan, 5 * MINUTE_IN_SECONDS);
        }
        wp_send_json_success([
            'summary'    => $scan['summary'],
            'tbody_html' => self::renderThemePagesRowsHtml($scan['items']),
            'message'    => __('وضعیت تمام برگه‌های قالب با موفقیت بررسی شد.', 'erfansanat'),
        ]);
    }

    /**
     * AJAX handler: Provision (create/restore/assign template + seed defaults) missing theme pages.
     */
    public function handleAjaxProvisionThemePages(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $onlyKey = isset($_POST['option_key']) ? sanitize_key(wp_unslash($_POST['option_key'])) : '';
        $result  = self::provisionManagedThemePages($onlyKey !== '' ? $onlyKey : null);
        $scan    = self::scanManagedThemePages();
        if (function_exists('set_transient')) {
            set_transient(self::PAGES_SCAN_TRANSIENT, $scan, 5 * MINUTE_IN_SECONDS);
        }

        $totalChanged = (int) $result['created'] + (int) $result['fixed'] + (int) $result['restored'];
        if ($totalChanged === 0 && empty($result['errors'])) {
            $message = __('همه برگه‌های قالب از قبل موجود و به‌درستی متصل هستند؛ نیازی به ساخت برگه جدید نبود.', 'erfansanat');
        } else {
            $parts = [];
            if ($result['created'] > 0) {
                $parts[] = sprintf(__('%d برگه جدید ساخته شد', 'erfansanat'), $result['created']);
            }
            if ($result['fixed'] > 0) {
                $parts[] = sprintf(__('قالب %d برگه متصل شد', 'erfansanat'), $result['fixed']);
            }
            if ($result['restored'] > 0) {
                $parts[] = sprintf(__('%d برگه از سطل زباله بازیابی شد', 'erfansanat'), $result['restored']);
            }
            if ($result['seeded_options'] > 0) {
                $parts[] = sprintf(__('%d تنظیم پیش‌فرض درون‌ریزی شد', 'erfansanat'), $result['seeded_options']);
            }
            $message = implode(' · ', $parts);
        }

        if (!empty($result['errors'])) {
            $message .= ($message !== '' ? ' | ' : '') . implode(' | ', $result['errors']);
        }

        wp_send_json_success([
            'summary'    => $scan['summary'],
            'tbody_html' => self::renderThemePagesRowsHtml($scan['items']),
            'result'     => $result,
            'message'    => $message,
        ]);
    }

    /**
     * Render HTML table rows for the Site & DB Bug Fixer diagnostics table.
     *
     * @param array<int, array<string, mixed>> $issues
     */
    protected static function renderBugFixerRowsHtml(array $issues): string {
        if (empty($issues)) {
            return '<tr><td colspan="4" style="text-align:center; padding:18px; color:#065f46; font-weight:700;">'
                . esc_html__('هیچ باگ یا ناهماهنگی در دسته‌بندی‌ها، منوها، قالب برگه‌ها و تنظیمات آدرس یافت نشد. همه‌چیز سالم است ✓', 'erfansanat')
                . '</td></tr>';
        }

        ob_start();
        foreach ($issues as $issue) {
            $cat        = (string) ($issue['category'] ?? '');
            $badgeClass = match ($cat) {
                'duplicate_terms'   => 'es-pages-badge--red',
                'broken_menu_links' => 'es-pages-badge--yellow',
                'legacy_templates'  => 'es-pages-badge--blue',
                default             => 'es-pages-badge--yellow',
            };
            ?>
            <tr>
                <td>
                    <span class="es-pages-badge <?php echo esc_attr($badgeClass); ?>">
                        <?php echo esc_html((string) ($issue['category_label'] ?? $cat)); ?>
                    </span>
                </td>
                <td>
                    <strong><?php echo esc_html((string) ($issue['current_label'] ?? '')); ?></strong>
                    <?php if (!empty($issue['current_url'])): ?>
                        <div class="es-pages-row-sub"><code dir="ltr"><?php echo esc_html(urldecode((string) $issue['current_url'])); ?></code></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div><?php echo esc_html((string) ($issue['suggested_label'] ?? '')); ?></div>
                    <?php if (!empty($issue['suggested_url'])): ?>
                        <div class="es-pages-row-sub"><code dir="ltr"><?php echo esc_html(urldecode((string) $issue['suggested_url'])); ?></code></div>
                    <?php endif; ?>
                </td>
                <td>
                    <button
                        type="button"
                        class="button button-small button-primary es-bugfix-cat-btn"
                        data-bug-category="<?php echo esc_attr($cat); ?>"
                    ><?php esc_html_e('رفع این دسته', 'erfansanat'); ?></button>
                </td>
            </tr>
            <?php
        }
        return (string) ob_get_clean();
    }

    /**
     * AJAX handler: Scan site, menus, taxonomies, and page metadata for fixable bugs.
     */
    public function handleAjaxScanSiteBugs(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        self::clearAdminDiagnosticCaches();
        $scan = SiteBugFixer::scan();
        if (function_exists('set_transient')) {
            set_transient(self::BUG_SCAN_TRANSIENT, $scan, 5 * MINUTE_IN_SECONDS);
        }
        $msg  = $scan['summary']['total'] > 0
            ? sprintf(__('اسکن تکمیل شد: %d مورد قابل اصلاح شناسایی شد.', 'erfansanat'), (int) $scan['summary']['total'])
            : __('اسکن تکمیل شد: هیچ باگ یا لینک شکسته‌ای یافت نشد ✓', 'erfansanat');

        wp_send_json_success([
            'summary'    => $scan['summary'],
            'tbody_html' => self::renderBugFixerRowsHtml($scan['issues']),
            'message'    => $msg,
        ]);
    }

    /**
     * AJAX handler: Run Smart Site & DB Bug Fixer (all or one category).
     */
    public function handleAjaxRunBugFixer(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $category = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : '';
        $result   = SiteBugFixer::fixAll($category !== '' ? $category : null);
        self::clearAdminDiagnosticCaches();
        $scan     = SiteBugFixer::scan();
        if (function_exists('set_transient')) {
            set_transient(self::BUG_SCAN_TRANSIENT, $scan, 5 * MINUTE_IN_SECONDS);
        }

        $parts = [];
        if ($result['fixed_menu_links'] > 0) {
            $parts[] = sprintf(__('%d لینک منو اصلاح شد', 'erfansanat'), $result['fixed_menu_links']);
        }
        if ($result['deleted_duplicate_terms'] > 0) {
            $parts[] = sprintf(__('%d دسته تکراری خالی حذف شد', 'erfansanat'), $result['deleted_duplicate_terms']);
        }
        if ($result['updated_templates'] > 0) {
            $parts[] = sprintf(__('قالب %d برگه به‌روز شد', 'erfansanat'), $result['updated_templates']);
        }
        if ($result['synced_options'] > 0) {
            $parts[] = sprintf(__('%d تنظیم آدرس همگام شد', 'erfansanat'), $result['synced_options']);
        }

        $msg = !empty($parts)
            ? implode(' · ', $parts) . ' ' . __('(کش و پیوندهای یکتا بازسازی شدند)', 'erfansanat')
            : __('مورد جدیدی برای اصلاح وجود نداشت؛ کش‌ها و پیوندهای یکتا بازسازی شدند ✓', 'erfansanat');

        if (!empty($result['errors'])) {
            $msg .= ' | ' . implode(' | ', $result['errors']);
        }

        wp_send_json_success([
            'summary'    => $scan['summary'],
            'tbody_html' => self::renderBugFixerRowsHtml($scan['issues']),
            'result'     => $result,
            'message'    => $msg,
        ]);
    }

    /**
     * AJAX handler: Fix a single Elementor diagnostic item safely with per-item backup.
     */
    public function handleAjaxFixElementorItem(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $itemType = isset($_POST['item_type']) ? sanitize_key(wp_unslash($_POST['item_type'])) : '';
        $postId   = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
        $location = isset($_POST['location']) ? sanitize_key(wp_unslash($_POST['location'])) : '';
        $source   = isset($_POST['source']) ? sanitize_key(wp_unslash($_POST['source'])) : 'theme_builder';

        $result = ElementorDiagnosticsFixer::fixItem($itemType, $postId, [
            'location' => $location,
            'source'   => $source,
        ]);

        if (empty($result['success'])) {
            wp_send_json_error([
                'message' => (string) ($result['message'] ?? __('خطا در اصلاح آیتم.', 'erfansanat')),
            ], 400);
            return;
        }

        $diag = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            ? \ErfanSanat\Theme\Integrations\Elementor::getCachedLegacyDbDiagnostics(true)
            : ['summary' => []];

        wp_send_json_success([
            'message'    => (string) $result['message'],
            'changes'    => (array) ($result['changes'] ?? []),
            'backup_key' => (string) ($result['backup_key'] ?? ''),
            'summary'    => (array) ($diag['summary'] ?? []),
        ]);
    }

    /**
     * AJAX handler: Undo a previously fixed Elementor diagnostic item from its backup.
     */
    public function handleAjaxUndoElementorItem(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $itemType = isset($_POST['item_type']) ? sanitize_key(wp_unslash($_POST['item_type'])) : '';
        $postId   = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
        $location = isset($_POST['location']) ? sanitize_key(wp_unslash($_POST['location'])) : '';

        $result = ElementorDiagnosticsFixer::undoItem($itemType, $postId, $location);

        if (empty($result['success'])) {
            wp_send_json_error([
                'message' => (string) ($result['message'] ?? __('خطا در بازگردانی آیتم.', 'erfansanat')),
            ], 400);
            return;
        }

        $diag = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            ? \ErfanSanat\Theme\Integrations\Elementor::getCachedLegacyDbDiagnostics(true)
            : ['summary' => []];

        wp_send_json_success([
            'message' => (string) $result['message'],
            'summary' => (array) ($diag['summary'] ?? []),
        ]);
    }

    /**
     * AJAX handler: Force-check latest GitHub Release for theme updates.
     */
    public function handleAjaxCheckThemeUpdate(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $summary = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(true);
        $msg     = !empty($summary['error'])
            ? (string) $summary['error']
            : (!empty($summary['update_available'])
                ? sprintf(__('نسخه جدید %s روی گیت‌هاب یافت شد و آماده نصب است.', 'erfansanat'), (string) $summary['latest_version'])
                : sprintf(__('قالب شما روی آخرین نسخه منتشرشده (%s) و کاملاً به‌روز است.', 'erfansanat'), (string) $summary['current_version']));

        wp_send_json_success([
            'message' => $msg,
            'summary' => $summary,
        ]);
    }

    /**
     * AJAX handler: Save or delete isolated GitHub Personal Access Token for private repo updates.
     */
    public function handleAjaxSaveGithubUpdateToken(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        if (\ErfanSanat\Theme\Core\ThemeUpdater::isTokenConstantDefined()) {
            wp_send_json_error([
                'message' => __('توکن از طریق ثابت ES_GITHUB_UPDATE_TOKEN در wp-config.php تنظیم شده و از پیشخوان قابل ویرایش نیست.', 'erfansanat'),
            ], 400);
            return;
        }

        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'save';
        if ($mode === 'delete') {
            \ErfanSanat\Theme\Core\ThemeUpdater::deleteToken();
            $summary = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(true);
            wp_send_json_success([
                'message' => __('توکن گیت‌هاب با موفقیت حذف شد.', 'erfansanat'),
                'summary' => $summary,
            ]);
            return;
        }

        $rawToken = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
        $token    = trim($rawToken);
        if ($token === '') {
            wp_send_json_error([
                'message' => __('لطفاً یک توکن معتبر گیت‌هاب وارد کنید.', 'erfansanat'),
            ], 400);
            return;
        }

        \ErfanSanat\Theme\Core\ThemeUpdater::saveToken($token);
        $summary = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(true);
        $msg     = !empty($summary['error'])
            ? sprintf(__('توکن ذخیره شد اما بررسی اتصال با خطا مواجه شد: %s', 'erfansanat'), (string) $summary['error'])
            : __('توکن با موفقیت ذخیره شد و اتصال به مخزن GitHub Releases برقرار گردید.', 'erfansanat');

        wp_send_json_success([
            'message' => $msg,
            'summary' => $summary,
        ]);
    }

    /**
     * Evaluate whether a schema panel is enabled based on its depends_on_toggle key.
     *
     * @param array<string, mixed> $panel
     * @param array<string, mixed> $storedOptions
     */
    protected static function isPanelEnabledForOptions(array $panel, array $storedOptions): bool {
        $depToggle = (string) ($panel['depends_on_toggle'] ?? '');
        if ($depToggle === '') {
            return true;
        }
        if (array_key_exists($depToggle, $storedOptions)) {
            $rawVal = $storedOptions[$depToggle];
            return is_bool($rawVal)
                ? $rawVal
                : !in_array(strtolower(trim((string) $rawVal)), ['0', 'false', 'off', 'no'], true);
        }
        return function_exists('es_is_on') ? es_is_on($depToggle, true) : true;
    }

    /**
     * Resolve the DOM ID of a subpanel container.
     */
    protected static function getSubpanelDomId(string $tabKey, string $panelId): string {
        if ($tabKey === 'more_settings' && $panelId === 'panel-elementor-compat') {
            return 'es-elementor-diagnostics';
        }
        return 'panel-' . $tabKey . '-' . $panelId;
    }

    /**
     * Format a panel title into a clean, concise sidebar submenu label + optional step badge.
     * Preserves the full descriptive panel title in the main panel header while keeping
     * the 292px sidebar crisp, organized, and free of awkward multi-line English parentheticals.
     *
     * @return array{step: string, label: string, full_title: string}
     */
    protected static function formatSidebarPanelLabel(string $tabKey, string $panelId, string $fullTitle): array {
        $map = [
            'general' => [
                'brand'    => __('هویت برند و لوگو', 'erfansanat'),
                'behavior' => __('رفتار عمومی صفحات', 'erfansanat'),
                'colors'   => __('رنگ‌ها و پالت برند', 'erfansanat'),
            ],
            'typography' => [
                'font_library'       => __('کتابخانه و آپلود فونت‌ها', 'erfansanat'),
                'section_typography' => __('فونت بخش‌های سایت', 'erfansanat'),
                'custom_selectors'   => __('سلکتورهای خاص CSS', 'erfansanat'),
                'font_performance'   => __('بهینه‌سازی و ارقام', 'erfansanat'),
            ],
            'header' => [
                'topbar'  => __('نوار اعلان بالایی', 'erfansanat'),
                'layout'  => __('ابعاد، رفتار و ظاهر هدر', 'erfansanat'),
                'actions' => __('دکمه‌ها و اکشن‌های هدر', 'erfansanat'),
                'search'  => __('جستجوی زنده هدر', 'erfansanat'),
                'mega'    => __('ناوبری و مگامنو', 'erfansanat'),
                'mobile'  => __('منوی کشویی موبایل', 'erfansanat'),
            ],
            'menus_mega' => [
                'menu_locations'     => __('منبع و جایگاه فهرست‌ها', 'erfansanat'),
                'mega_appearance'    => __('ظاهر و رفتار مگامنو', 'erfansanat'),
                'menu_mobile_topbar' => __('منوی موبایل و نوار بالایی', 'erfansanat'),
                'menu_seeder_tools'  => __('ساخت و همگام‌سازی خودکار', 'erfansanat'),
            ],
            'sections_order' => [
                'panel-0'                   => __('چیدمان و فعال‌سازی ۱۵ سکشن', 'erfansanat'),
                'home-sections-spacing'     => __('فاصله‌گذاری سکشن‌ها', 'erfansanat'),
                'home-sections-dot-pattern' => __('بافت نقطه‌ای پس‌زمینه', 'erfansanat'),
            ],
            'home_content' => [
                'hero'              => ['۱', __('هیرو و اسلایدر اصلی', 'erfansanat')],
                'projects-filter'   => ['۲', __('فیلتر و گالری پروژه‌ها', 'erfansanat')],
                'projects-grid'     => ['۳', __('المان‌های شهری و خورشیدنما', 'erfansanat')],
                'about-intro'       => ['۴', __('داستان برند و کارخانه', 'erfansanat')],
                'features'          => ['۵', __('ویژگی‌ها و مزایای رقابتی', 'erfansanat')],
                'timeline'          => ['۶', __('تاریخچه و تایم‌لاین', 'erfansanat')],
                'products-featured' => ['۷', __('محصولات پرچمدار', 'erfansanat')],
                'products-catalog'  => ['۸', __('کاتالوگ جامع محصولات', 'erfansanat')],
                'services'          => ['۹', __('خدمات تخصصی نورپردازی', 'erfansanat')],
                'standards'         => ['۱۰', __('استانداردهای کیفیت و آب‌بندی', 'erfansanat')],
                'warranty-support'  => ['۱۱', __('گارانتی و خدمات سراسری', 'erfansanat')],
                'clients'           => ['۱۲', __('مشتریان و کارفرمایان', 'erfansanat')],
                'blog-preview'      => ['۱۳', __('پیش‌نمایش وبلاگ', 'erfansanat')],
                'contact-cta'       => ['۱۴', __('فراخوان اقدام و استعلام', 'erfansanat')],
                'branches-info'     => ['۱۵', __('اطلاعات تماس و شعب', 'erfansanat')],
            ],
            'singles' => [
                'panel-0' => __('صفحه تک‌محصول', 'erfansanat'),
                'panel-1' => __('صفحه تک‌پروژه', 'erfansanat'),
                'panel-2' => __('آرشیو پروژه‌ها', 'erfansanat'),
                'panel-3' => __('حساب کاربری مشتریان', 'erfansanat'),
                'panel-4' => __('وبلاگ و آرشیو مقالات', 'erfansanat'),
                'panel-5' => __('بخش‌های مقالات تکی', 'erfansanat'),
            ],
            'woocommerce' => [
                'panel-0'           => __('برچسب‌ها و دکمه‌های فروشگاهی', 'erfansanat'),
                'panel-1'           => __('استایل کارت‌های محصول و پروژه', 'erfansanat'),
                'panel-2'           => __('هدر و بنر دسته‌بندی‌ها', 'erfansanat'),
                'shop_pricing'      => __('قیمت‌گذاری، تخفیف و کاتالوگ', 'erfansanat'),
                'shop_query'        => __('موجودی، کوئری و مرتب‌سازی', 'erfansanat'),
                'shop_layout_cards' => __('چیدمان آرشیو و اجزای کارت', 'erfansanat'),
            ],
            'pages' => [
                'page_urls' => __('تنظیم آدرس صفحات داخلی', 'erfansanat'),
                'panel-1'   => __('برگه تماس با ما', 'erfansanat'),
                'panel-2'   => __('فرصت‌های شغلی و استخدام', 'erfansanat'),
                'panel-3'   => __('گارانتی و خدمات پس از فروش', 'erfansanat'),
                'panel-4'   => __('لندینگ درب‌بازکن آریا', 'erfansanat'),
                'panel-5'   => __('خدمات نورپردازی و مهندسی', 'erfansanat'),
                'panel-6'   => __('برگه خطای ۴۰۴', 'erfansanat'),
                'panel-7'   => __('باکس مشاوره مقالات تکی', 'erfansanat'),
            ],
            'about_page' => [
                'about_order' => __('چیدمان و نمایش سکشن‌ها', 'erfansanat'),
                'hero'        => ['۱', __('هیرو و آمارهای کلیدی', 'erfansanat')],
                'overview'    => ['۲', __('معرفی و تاریخچه کارخانه', 'erfansanat')],
                'iso'         => ['۳', __('گواهینامه ISO 9001:2015', 'erfansanat')],
                'principles'  => ['۴', __('اصول بنیادین و پروژه‌ها', 'erfansanat')],
                'cta'         => ['۵', __('فراخوان مشاوره و تماس', 'erfansanat')],
            ],
            'licenses_page' => [
                'licenses_order' => __('چیدمان و نمایش سکشن‌ها', 'erfansanat'),
                'hero'           => ['۱', __('هیرو صفحه مجوزها', 'erfansanat')],
                'highlights'     => ['۲', __('نوار ۴ تاییدیه کلیدی', 'erfansanat')],
                'grid'           => ['۳', __('کارت‌ها و تصاویر مجوزها', 'erfansanat')],
                'tenders'        => ['۴', __('باکس ویژه مناقصات و ستاد', 'erfansanat')],
            ],
            'faq_page' => [
                'faq_order'  => __('چیدمان و نمایش سکشن‌ها', 'erfansanat'),
                'hero'       => ['۱', __('هیرو و جستجوی زنده', 'erfansanat')],
                'highlights' => ['۲', __('کارت‌های موضوعی سریع', 'erfansanat')],
                'accordions' => ['۳', __('پرسش و پاسخ‌ها و فیلترها', 'erfansanat')],
                'cta'        => ['۴', __('باکس فراخوان مشاوره', 'erfansanat')],
            ],
            'footer' => [
                'panel-0' => __('نمایش و چیدمان فوتر', 'erfansanat'),
                'panel-1' => __('هویت برند و نشان‌های فوتر', 'erfansanat'),
                'panel-2' => __('ستون دسترسی سریع', 'erfansanat'),
                'panel-3' => __('ستون دسته‌بندی محصولات', 'erfansanat'),
                'panel-4' => __('تماس، کپی‌رایت و شبکه‌ها', 'erfansanat'),
            ],
            'seo_scripts' => [
                'panel-0' => __('داده‌های ساختاریافته Schema', 'erfansanat'),
                'panel-1' => __('متادیتا، شبکه‌ها و زبان‌ها', 'erfansanat'),
                'panel-2' => __('بهینه‌سازی سرعت و DeBloat', 'erfansanat'),
                'panel-3' => __('کدهای سفارشی CSS و JS', 'erfansanat'),
            ],
            'more_settings' => [
                'panel-backup-restore'    => __('پشتیبان‌گیری و انتقال', 'erfansanat'),
                'panel-reset-maintenance' => __('بازنشانی، آپدیت و سرور', 'erfansanat'),
                'panel-elementor-compat'  => __('سازگاری و عیب‌یابی المنتور', 'erfansanat'),
                'panel-theme-pages'       => __('ساخت خودکار برگه‌های قالب', 'erfansanat'),
                'panel-bug-fixer'         => __('باگ فیکسر هوشمند', 'erfansanat'),
            ],
        ];

        $entry = $map[$tabKey][$panelId] ?? null;
        if (is_array($entry)) {
            return [
                'step'       => (string) $entry[0],
                'label'      => (string) $entry[1],
                'full_title' => $fullTitle,
            ];
        }
        if (is_string($entry) && $entry !== '') {
            return [
                'step'       => '',
                'label'      => $entry,
                'full_title' => $fullTitle,
            ];
        }

        // Dynamic fallback: trim trailing Latin parentheticals if Persian text precedes them.
        $clean = trim((string) preg_replace('/\s*\([A-Za-z0-9\s&\/+\-_.:]+\)\s*$/u', '', $fullTitle));
        $step  = '';
        if (preg_match('/^([۰-۹0-9]+)\.\s*(.+)$/u', $clean, $m)) {
            $step  = $m[1];
            $clean = trim($m[2]);
        }

        return [
            'step'       => $step,
            'label'      => $clean !== '' ? $clean : $fullTitle,
            'full_title' => $fullTitle,
        ];
    }

    /**
     * Build the grouped sidebar navigation tree decoupled from raw OptionsSchema tab keys.
     *
     * Phase 1 ($consolidated = false): preserves all 15 top-level menus in 4 visual groups
     * and moves all 83 subpanels into collapsible sidebar accordion submenus.
     * Phase 2 ($consolidated = true): additionally merges related sibling menus
     * (header + menus_mega, sections_order + home_content) while keeping OptionsSchema intact.
     *
     * @param array<string, array<string, mixed>> $schema
     * @param array<string, mixed>                $storedOptions
     * @param bool                                $consolidated
     * @return array<int, array<string, mixed>>
     */
    public static function getNavigationStructure(array $schema, array $storedOptions = [], bool $consolidated = true): array {
        $buildChildren = static function (string $tabKey, string $subgroupLabel = '') use ($schema, $storedOptions): array {
            $panels = $schema[$tabKey]['panels'] ?? [];
            $items  = [];
            foreach ($panels as $pIndex => $panel) {
                $pId       = (string) ($panel['id'] ?? ('panel-' . $pIndex));
                $rawTitle  = (string) ($panel['title'] ?? sprintf(__('بخش %d', 'erfansanat'), $pIndex + 1));
                $formatted = self::formatSidebarPanelLabel($tabKey, $pId, $rawTitle);
                $items[]   = [
                    'tab'               => $tabKey,
                    'subpanel'          => $pId,
                    'title'             => $formatted['label'],
                    'step'              => $formatted['step'],
                    'full_title'        => $formatted['full_title'],
                    'icon'              => (string) ($panel['icon'] ?? ''),
                    'depends_on_toggle' => (string) ($panel['depends_on_toggle'] ?? ''),
                    'enabled'           => self::isPanelEnabledForOptions($panel, $storedOptions),
                    'controls_id'       => self::getSubpanelDomId($tabKey, $pId),
                    'subgroup'          => ($pIndex === 0 && $subgroupLabel !== '') ? $subgroupLabel : '',
                ];
            }
            return $items;
        };

        if ($consolidated) {
            $groupDefs = [
                [
                    'id'    => 'identity_appearance',
                    'label' => __('هویت و ظاهر', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'general', 'tabs' => ['general']],
                        ['nav_id' => 'typography', 'tabs' => ['typography']],
                        [
                            'nav_id'    => 'header',
                            'label'     => __('هدر، منوها و مگامنو', 'erfansanat'),
                            'icon'      => 'dashicons-menu-alt3',
                            'tabs'      => ['header', 'menus_mega'],
                            'subgroups' => [
                                'header'     => __('تنظیمات هدر', 'erfansanat'),
                                'menus_mega' => __('فهرست‌ها و مگامنو', 'erfansanat'),
                            ],
                        ],
                        ['nav_id' => 'footer', 'tabs' => ['footer']],
                    ],
                ],
                [
                    'id'    => 'home_shop',
                    'label' => __('صفحه اصلی و فروشگاه', 'erfansanat'),
                    'items' => [
                        [
                            'nav_id'    => 'home_content',
                            'label'     => __('صفحه اصلی', 'erfansanat'),
                            'icon'      => 'dashicons-admin-home',
                            'tabs'      => ['sections_order', 'home_content'],
                            'subgroups' => [
                                'sections_order' => __('چیدمان و مدیریت سکشن‌ها', 'erfansanat'),
                                'home_content'   => __('محتوای سکشن‌های فعال', 'erfansanat'),
                            ],
                        ],
                        ['nav_id' => 'woocommerce', 'tabs' => ['woocommerce']],
                        ['nav_id' => 'singles', 'tabs' => ['singles']],
                    ],
                ],
                [
                    'id'    => 'site_pages',
                    'label' => __('برگه‌های سایت', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'pages', 'tabs' => ['pages']],
                        ['nav_id' => 'about_page', 'tabs' => ['about_page']],
                        ['nav_id' => 'licenses_page', 'tabs' => ['licenses_page']],
                        ['nav_id' => 'faq_page', 'tabs' => ['faq_page']],
                    ],
                ],
                [
                    'id'    => 'seo_system',
                    'label' => __('سئو و ابزارهای سیستم', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'seo_scripts', 'tabs' => ['seo_scripts']],
                        [
                            'nav_id' => 'more_settings',
                            'label'  => __('تنظیمات و ابزارهای سیستم', 'erfansanat'),
                            'tabs'   => ['more_settings'],
                        ],
                    ],
                ],
            ];
        } else {
            $groupDefs = [
                [
                    'id'    => 'identity_appearance',
                    'label' => __('هویت و ظاهر', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'general', 'tabs' => ['general']],
                        ['nav_id' => 'typography', 'tabs' => ['typography']],
                        ['nav_id' => 'header', 'tabs' => ['header']],
                        ['nav_id' => 'menus_mega', 'tabs' => ['menus_mega']],
                        ['nav_id' => 'footer', 'tabs' => ['footer']],
                    ],
                ],
                [
                    'id'    => 'homepage',
                    'label' => __('صفحه اصلی', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'sections_order', 'tabs' => ['sections_order']],
                        ['nav_id' => 'home_content', 'tabs' => ['home_content']],
                    ],
                ],
                [
                    'id'    => 'shop_pages',
                    'label' => __('فروشگاه و برگه‌ها', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'woocommerce', 'tabs' => ['woocommerce']],
                        ['nav_id' => 'singles', 'tabs' => ['singles']],
                        ['nav_id' => 'pages', 'tabs' => ['pages']],
                        ['nav_id' => 'about_page', 'tabs' => ['about_page']],
                        ['nav_id' => 'licenses_page', 'tabs' => ['licenses_page']],
                        ['nav_id' => 'faq_page', 'tabs' => ['faq_page']],
                    ],
                ],
                [
                    'id'    => 'seo_system',
                    'label' => __('سئو و ابزارها', 'erfansanat'),
                    'items' => [
                        ['nav_id' => 'seo_scripts', 'tabs' => ['seo_scripts']],
                        ['nav_id' => 'more_settings', 'tabs' => ['more_settings']],
                    ],
                ],
            ];
        }

        $mappedTabs = [];
        $groups     = [];

        foreach ($groupDefs as $gDef) {
            $groupItems = [];
            foreach ($gDef['items'] as $itemDef) {
                $itemTabs = array_values(array_filter(
                    (array) ($itemDef['tabs'] ?? []),
                    static fn(string $tk): bool => isset($schema[$tk])
                ));
                if (empty($itemTabs)) {
                    continue;
                }

                $primaryTab = $itemTabs[0];
                $navId      = (string) ($itemDef['nav_id'] ?? $primaryTab);
                $label      = (string) ($itemDef['label'] ?? ($schema[$navId]['label'] ?? $schema[$primaryTab]['label'] ?? $navId));
                $icon       = (string) ($itemDef['icon'] ?? ($schema[$navId]['icon'] ?? $schema[$primaryTab]['icon'] ?? 'dashicons-admin-generic'));
                $subgroups  = is_array($itemDef['subgroups'] ?? null) ? $itemDef['subgroups'] : [];

                $children = [];
                foreach ($itemTabs as $tk) {
                    $mappedTabs[$tk] = true;
                    $sgLabel         = (string) ($subgroups[$tk] ?? '');
                    foreach ($buildChildren($tk, $sgLabel) as $child) {
                        $children[] = $child;
                    }
                }

                $enabledCount = 0;
                foreach ($children as $ch) {
                    if (!empty($ch['enabled'])) {
                        $enabledCount++;
                    }
                }

                $groupItems[] = [
                    'nav_id'        => $navId,
                    'primary_tab'   => $primaryTab,
                    'tabs'          => $itemTabs,
                    'label'         => $label,
                    'icon'          => $icon,
                    'children'      => $children,
                    'has_children'  => count($children) > 1,
                    'enabled_count' => $enabledCount,
                ];
            }

            if (!empty($groupItems)) {
                $groups[] = [
                    'id'    => (string) $gDef['id'],
                    'label' => (string) $gDef['label'],
                    'items' => $groupItems,
                ];
            }
        }

        // Append any extra schema tabs registered dynamically via filters so nothing is ever lost.
        $extraItems = [];
        foreach ($schema as $tabKey => $tabDef) {
            if (isset($mappedTabs[$tabKey])) {
                continue;
            }
            $children     = $buildChildren($tabKey);
            $enabledCount = count(array_filter($children, static fn(array $c): bool => !empty($c['enabled'])));
            $extraItems[] = [
                'nav_id'        => $tabKey,
                'primary_tab'   => $tabKey,
                'tabs'          => [$tabKey],
                'label'         => (string) ($tabDef['label'] ?? $tabKey),
                'icon'          => (string) ($tabDef['icon'] ?? 'dashicons-admin-generic'),
                'children'      => $children,
                'has_children'  => count($children) > 1,
                'enabled_count' => $enabledCount,
            ];
        }
        if (!empty($extraItems)) {
            $groups[] = [
                'id'    => 'other_tabs',
                'label' => __('سایر بخش‌ها', 'erfansanat'),
                'items' => $extraItems,
            ];
        }

        return $groups;
    }

    /**
     * Render the main dashboard view.
     */
    public function renderDashboardView(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $schema        = OptionsSchema::getSchema();
        $fieldMap      = OptionsSchema::getFieldMap();
        $storedOptions = function_exists('es_get_all_saved_options')
            ? es_get_all_saved_options()
            : get_option(self::OPTION_NAME, []);
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }

        $nonce       = wp_create_nonce(self::NONCE_ACTION);
        $activeTab   = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : (string) array_key_first($schema); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen parameter, no state change
        if (!isset($schema[$activeTab])) {
            $activeTab = (string) array_key_first($schema);
        }
        $requestedSub = isset($_GET['subpanel']) ? sanitize_text_field(wp_unslash($_GET['subpanel'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen parameter, no state change

        $navGroups = self::getNavigationStructure($schema, $storedOptions, true);

        // Precompute enabled state and initial active subpanel for every tab.
        $panelStatesByTab = [];
        $activeSubByTab   = [];
        $allDisabledByTab = [];

        foreach ($schema as $tabKey => $tab) {
            $panels           = $tab['panels'] ?? [];
            $panelCount       = count($panels);
            $states           = [];
            $firstEnabledId   = '';
            $matchedReqSubId  = '';

            foreach ($panels as $pIdx => $pItem) {
                $pId     = (string) ($pItem['id'] ?? ('panel-' . $pIdx));
                $enabled = self::isPanelEnabledForOptions($pItem, $storedOptions);
                $states[$pIdx] = $enabled;

                if ($enabled && $firstEnabledId === '') {
                    $firstEnabledId = $pId;
                }
                if ($enabled && $tabKey === $activeTab && $requestedSub !== '' && $pId === $requestedSub) {
                    $matchedReqSubId = $pId;
                }
            }

            $panelStatesByTab[$tabKey] = $states;
            $activeSubByTab[$tabKey]   = $matchedReqSubId !== '' ? $matchedReqSubId : $firstEnabledId;
            $allDisabledByTab[$tabKey] = ($panelCount > 0 && $firstEnabledId === '');
        }

        $activeSubpanel = (string) ($activeSubByTab[$activeTab] ?? '');

        // Resolve active nav parent and initial breadcrumb text.
        $activeNavId      = $activeTab;
        $activeNavLabel   = (string) ($schema[$activeTab]['label'] ?? '');
        $activeNavIcon    = (string) ($schema[$activeTab]['icon'] ?? 'dashicons-admin-generic');
        $activePanelTitle = '';
        $activeNavCount   = 0;

        foreach ($navGroups as $group) {
            foreach ($group['items'] as $navItem) {
                if (in_array($activeTab, $navItem['tabs'], true)) {
                    $activeNavId    = (string) $navItem['nav_id'];
                    $activeNavLabel = (string) $navItem['label'];
                    $activeNavIcon  = (string) $navItem['icon'];
                    $activeNavCount = (int) $navItem['enabled_count'];
                    foreach ($navItem['children'] as $child) {
                        if ($child['tab'] === $activeTab && $child['subpanel'] === $activeSubpanel) {
                            $stepPrefix       = ($child['step'] ?? '') !== '' ? ($child['step'] . '. ') : '';
                            $activePanelTitle = $stepPrefix . (string) $child['title'];
                            break;
                        }
                    }
                    break 2;
                }
            }
        }
        ?>
        <div class="wrap" id="es-theme-options-wrap">
            <?php if (isset($_GET['saved'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen parameter, no state change ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('تنظیمات با موفقیت ذخیره شد.', 'erfansanat'); ?></p></div>
            <?php endif; ?>

            <form id="es-theme-options-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="es_save_options" />
                <input type="hidden" name="es_nonce" value="<?php echo esc_attr($nonce); ?>" />
                <input type="hidden" name="es_active_tab" id="es-active-tab-input" value="<?php echo esc_attr($activeTab); ?>" />
                <input type="hidden" name="es_active_subpanel" id="es-active-subpanel-input" value="<?php echo esc_attr($activeSubpanel); ?>" />

                <!-- Body -->
                <div class="es-options-body">
                    <!-- Sidebar Accordion Navigation -->
                    <div class="es-options-sidebar" id="es-options-sidebar">
                        <nav class="es-options-nav" aria-label="<?php esc_attr_e('بخش‌های تنظیمات قالب', 'erfansanat'); ?>">
                            <ul class="es-options-tabs" role="list">
                                <?php foreach ($navGroups as $group): ?>
                                    <li class="es-nav-group-label" role="presentation" data-nav-group="<?php echo esc_attr($group['id']); ?>">
                                        <span><?php echo esc_html($group['label']); ?></span>
                                    </li>
                                    <?php foreach ($group['items'] as $navItem):
                                        $navId       = (string) $navItem['nav_id'];
                                        $primaryTab  = (string) $navItem['primary_tab'];
                                        $navTabs     = (array) $navItem['tabs'];
                                        $hasChildren = (bool) $navItem['has_children'];
                                        $isNavActive = ($navId === $activeNavId);
                                        $isNavOpen   = ($isNavActive && $hasChildren);
                                        $icon        = (string) $navItem['icon'];
                                        $enabledCnt  = (int) $navItem['enabled_count'];
                                    ?>
                                        <li
                                            class="es-options-nav-item<?php echo $hasChildren ? ' is-has-children' : ''; ?><?php echo $isNavActive ? ' is-active' : ''; ?><?php echo $isNavOpen ? ' is-open' : ''; ?>"
                                            data-nav="<?php echo esc_attr($navId); ?>"
                                            data-tabs="<?php echo esc_attr(implode(',', $navTabs)); ?>"
                                        >
                                            <a
                                                href="#es-tab-<?php echo esc_attr($primaryTab); ?>"
                                                id="es-tab-link-<?php echo esc_attr($navId); ?>"
                                                class="es-options-tab-link<?php echo $isNavActive ? ' is-active' : ''; ?>"
                                                data-nav="<?php echo esc_attr($navId); ?>"
                                                data-tab="<?php echo esc_attr($primaryTab); ?>"
                                                <?php if ($hasChildren): ?>
                                                    aria-expanded="<?php echo $isNavOpen ? 'true' : 'false'; ?>"
                                                    aria-controls="es-submenu-<?php echo esc_attr($navId); ?>"
                                                <?php else: ?>
                                                    aria-current="<?php echo $isNavActive ? 'page' : 'false'; ?>"
                                                <?php endif; ?>
                                            >
                                                <span class="es-options-tab-link__icon" aria-hidden="true">
                                                    <span class="dashicons <?php echo esc_attr($icon); ?>"></span>
                                                </span>
                                                <span class="es-options-tab-link__label"><?php echo esc_html($navItem['label']); ?></span>
                                                <?php if ($hasChildren): ?>
                                                    <span class="es-options-tab-link__meta">
                                                        <span class="es-options-tab-link__count" data-nav-count="<?php echo esc_attr($navId); ?>"><?php echo esc_html((string) $enabledCnt); ?></span>
                                                        <span class="dashicons dashicons-arrow-down-alt2 es-options-tab-link__chevron" aria-hidden="true"></span>
                                                    </span>
                                                <?php endif; ?>
                                            </a>

                                            <?php if ($hasChildren): ?>
                                                <div
                                                    class="es-options-submenu-wrap<?php echo $isNavOpen ? ' is-open' : ''; ?>"
                                                    id="es-submenu-<?php echo esc_attr($navId); ?>"
                                                    aria-hidden="<?php echo $isNavOpen ? 'false' : 'true'; ?>"
                                                >
                                                    <ul class="es-options-submenu" role="list">
                                                        <?php foreach ($navItem['children'] as $child):
                                                            $cTab       = (string) $child['tab'];
                                                            $cSubId     = (string) $child['subpanel'];
                                                            $cEnabled   = (bool) $child['enabled'];
                                                            $cDepToggle = (string) $child['depends_on_toggle'];
                                                            $cSubgroup  = (string) $child['subgroup'];
                                                            $cStep      = (string) ($child['step'] ?? '');
                                                            $cFullTitle = (string) ($child['full_title'] ?? $child['title']);
                                                            $isSubBtnActive = ($cEnabled && $cTab === $activeTab && $cSubId === $activeSubpanel)
                                                                || ($cEnabled && !$isNavActive && $cSubId === ($activeSubByTab[$cTab] ?? '') && $cTab === $primaryTab);
                                                        ?>
                                                            <?php if ($cSubgroup !== ''): ?>
                                                                <li class="es-options-submenu__divider" role="presentation">
                                                                    <span><?php echo esc_html($cSubgroup); ?></span>
                                                                </li>
                                                            <?php endif; ?>
                                                            <li
                                                                class="es-options-submenu__item<?php echo !$cEnabled ? ' is-section-disabled' : ''; ?>"
                                                                <?php if ($cDepToggle !== ''): ?>data-depends-toggle="<?php echo esc_attr($cDepToggle); ?>"<?php endif; ?>
                                                            >
                                                                <button
                                                                    type="button"
                                                                    class="es-options-subtab-link<?php echo $isSubBtnActive ? ' is-active' : ''; ?><?php echo !$cEnabled ? ' is-section-disabled' : ''; ?>"
                                                                    data-nav="<?php echo esc_attr($navId); ?>"
                                                                    data-tab="<?php echo esc_attr($cTab); ?>"
                                                                    data-subpanel="<?php echo esc_attr($cSubId); ?>"
                                                                    <?php if ($cDepToggle !== ''): ?>data-depends-toggle="<?php echo esc_attr($cDepToggle); ?>"<?php endif; ?>
                                                                    <?php if ($cFullTitle !== (string) $child['title']): ?>title="<?php echo esc_attr($cFullTitle); ?>"<?php endif; ?>
                                                                    aria-controls="<?php echo esc_attr((string) $child['controls_id']); ?>"
                                                                    aria-current="<?php echo ($isNavActive && $isSubBtnActive) ? 'page' : 'false'; ?>"
                                                                >
                                                                    <?php if ($cStep !== ''): ?>
                                                                        <span class="es-options-subtab-link__step" aria-hidden="true"><?php echo esc_html($cStep); ?></span>
                                                                    <?php else: ?>
                                                                        <span class="es-options-subtab-link__dot" aria-hidden="true"></span>
                                                                    <?php endif; ?>
                                                                    <span class="es-options-subtab-link__text"><?php echo esc_html((string) $child['title']); ?></span>
                                                                    <span class="dashicons dashicons-arrow-left-alt2 es-options-subtab-link__arrow" aria-hidden="true"></span>
                                                                </button>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </ul>
                        </nav>
                    </div>

                    <!-- Main Tab Panes -->
                    <div class="es-options-main">
                        <!-- Compact Breadcrumb & Mobile Navigation Trigger -->
                        <div class="es-panel-breadcrumb" id="es-panel-breadcrumb">
                            <button
                                type="button"
                                class="es-mobile-nav-toggle"
                                id="es-mobile-nav-toggle"
                                aria-expanded="false"
                                aria-controls="es-options-sidebar"
                            >
                                <span class="dashicons dashicons-menu-alt3" aria-hidden="true"></span>
                                <span><?php esc_html_e('فهرست بخش‌ها', 'erfansanat'); ?></span>
                            </button>

                            <div class="es-panel-breadcrumb__trail" aria-label="<?php esc_attr_e('مسیر فعلی تنظیمات', 'erfansanat'); ?>">
                                <span class="dashicons <?php echo esc_attr($activeNavIcon); ?> es-panel-breadcrumb__icon" id="es-breadcrumb-icon" aria-hidden="true"></span>
                                <span class="es-panel-breadcrumb__parent" id="es-breadcrumb-parent"><?php echo esc_html($activeNavLabel); ?></span>
                                <span class="es-panel-breadcrumb__sep<?php echo $activePanelTitle === '' ? ' is-hidden' : ''; ?>" id="es-breadcrumb-sep" aria-hidden="true"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"></path></svg></span>
                                <strong class="es-panel-breadcrumb__current<?php echo $activePanelTitle === '' ? ' is-hidden' : ''; ?>" id="es-breadcrumb-current"><?php echo esc_html($activePanelTitle); ?></strong>
                            </div>

                            <div class="es-panel-breadcrumb__nav<?php echo $activeNavCount <= 1 ? ' is-hidden' : ''; ?>" id="es-breadcrumb-nav">
                                <button type="button" class="es-breadcrumb-step-btn" data-step="prev" title="<?php esc_attr_e('زیربخش قبلی', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('زیربخش قبلی', 'erfansanat'); ?>">
                                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                                </button>
                                <button type="button" class="es-breadcrumb-step-btn" data-step="next" title="<?php esc_attr_e('زیربخش بعدی', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('زیربخش بعدی', 'erfansanat'); ?>">
                                    <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
                                </button>
                            </div>
                        </div>

                        <?php foreach ($schema as $tabKey => $tab):
                            $isActive          = ($tabKey === $activeTab);
                            $panels            = $tab['panels'] ?? [];
                            $panelCount        = count($panels);
                            $panelStates       = $panelStatesByTab[$tabKey] ?? [];
                            $tabActiveSubId    = (string) ($activeSubByTab[$tabKey] ?? '');
                            $allPanelsDisabled = (bool) ($allDisabledByTab[$tabKey] ?? false);
                        ?>
                            <div
                                class="es-tab-pane <?php echo $isActive ? 'is-active' : ''; ?>"
                                id="es-tab-<?php echo esc_attr($tabKey); ?>"
                                role="region"
                                aria-label="<?php echo esc_attr((string) ($tab['label'] ?? $tabKey)); ?>"
                            >
                                <?php if ($tabKey === 'home_content'): ?>
                                    <div id="es-home-empty-sections" class="es-empty-sections-notice<?php echo $allPanelsDisabled ? '' : ' is-hidden'; ?>">
                                        <span class="dashicons dashicons-visibility" aria-hidden="true"></span>
                                        <div>
                                            <strong><?php esc_html_e('تمامی سکشن‌های صفحه اصلی در حال حاضر غیرفعال هستند.', 'erfansanat'); ?></strong>
                                            <p><?php esc_html_e('تنظیمات هر سکشن تنها زمانی در این بخش نمایش داده می‌شود که آن سکشن در بخش «چیدمان سکشن‌ها» فعال باشد.', 'erfansanat'); ?></p>
                                        </div>
                                        <button type="button" class="button button-primary es-jump-tab-btn" data-jump-tab="sections_order">
                                            <span class="dashicons dashicons-sort" style="vertical-align:middle;margin-left:4px;"></span>
                                            <?php esc_html_e('مدیریت و فعال‌سازی در چیدمان سکشن‌ها', 'erfansanat'); ?>
                                        </button>
                                    </div>
                                <?php endif; ?>

                                <?php if ($tabKey === 'more_settings'): ?>
                                    <?php $this->renderMoreSettingsTab($panels, $storedOptions, $tabActiveSubId !== '' ? $tabActiveSubId : 'panel-backup-restore'); ?>
                                <?php else: ?>

                                    <?php foreach ($panels as $pIndex => $panel):
                                        $pId            = (string) ($panel['id'] ?? ('panel-' . $pIndex));
                                        $depToggle      = (string) ($panel['depends_on_toggle'] ?? '');
                                        $isPanelEnabled = $panelStates[$pIndex] ?? true;
                                        $isSubActive    = $isPanelEnabled && ($panelCount <= 1 || $pId === $tabActiveSubId);
                                    ?>
                                        <div
                                            id="panel-<?php echo esc_attr($tabKey . '-' . $pId); ?>"
                                            role="tabpanel"
                                            class="es-panel es-subpanel <?php echo $isSubActive ? 'is-active' : 'is-hidden'; ?><?php echo !$isPanelEnabled ? ' is-section-disabled' : ''; ?>"
                                            data-subpanel-id="<?php echo esc_attr($pId); ?>"
                                            <?php if ($depToggle !== ''): ?>data-depends-toggle="<?php echo esc_attr($depToggle); ?>"<?php endif; ?>
                                        >
                                            <div class="es-panel__header">
                                                <h3 class="es-panel__title"><?php echo esc_html($panel['title']); ?></h3>
                                                <?php if (!empty($panel['desc'])): ?>
                                                    <p class="es-panel__desc"><?php echo esc_html($panel['desc']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="es-panel__body">
                                                <?php
                                                if ($tabKey === 'menus_mega' && $pId === 'menu_locations') {
                                                    $this->renderMenuLocationsStatusBox();
                                                }
                                                if ($tabKey === 'typography' && $pId === 'font_library') {
                                                    $this->renderFontLibraryPanel($storedOptions);
                                                } elseif ($tabKey === 'menus_mega' && $pId === 'menu_seeder_tools') {
                                                    $this->renderMenusMegaSeederPanel();
                                                } else {
                                                    $fields = $panel['fields'] ?? [];
                                                    foreach ($fields as $fieldKey => $fieldDef) {
                                                        $fieldVal = array_key_exists($fieldKey, $storedOptions)
                                                            ? $storedOptions[$fieldKey]
                                                            : ($fieldDef['default'] ?? '');
                                                        if (!empty($fieldDef['depends_on']) || !empty($fieldDef['depends_on_values'])) {
                                                            $allOn = true;
                                                            if (!empty($fieldDef['depends_on'])) {
                                                                $deps = is_array($fieldDef['depends_on']) ? $fieldDef['depends_on'] : [$fieldDef['depends_on']];
                                                                foreach ($deps as $depKey) {
                                                                    $depRaw = array_key_exists($depKey, $storedOptions)
                                                                        ? $storedOptions[$depKey]
                                                                        : ($fieldMap[$depKey]['default'] ?? 0);
                                                                    if (in_array($depRaw, [0, '0', false, 'false', 'off', 'no', ''], true)) {
                                                                        $allOn = false;
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            if ($allOn && !empty($fieldDef['depends_on_values']) && is_array($fieldDef['depends_on_values'])) {
                                                                foreach ($fieldDef['depends_on_values'] as $depKey => $expected) {
                                                                    $depKeyStr = (string) $depKey;
                                                                    $depRaw    = array_key_exists($depKeyStr, $storedOptions)
                                                                        ? $storedOptions[$depKeyStr]
                                                                        : ($fieldMap[$depKeyStr]['default'] ?? '');
                                                                    $allowed   = array_map('strval', is_array($expected) ? $expected : [$expected]);
                                                                    if (!in_array((string) $depRaw, $allowed, true)) {
                                                                        $allOn = false;
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            $fieldDef['_deps_active'] = $allOn;
                                                        }
                                                        FieldRenderer::renderField($fieldKey, $fieldDef, $fieldVal, 'es_options');
                                                    }
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sticky Save Bar -->
                <div class="es-save-bar">
                    <div class="es-save-bar__status">
                        <span class="es-save-bar__dot"></span>
                        <span class="dashicons dashicons-yes" style="color: #047857;"></span>
                        <span class="es-save-bar__status-text"><?php esc_html_e('تمامی تغییرات با دیتابیس همگام است.', 'erfansanat'); ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <button type="button" id="es-btn-reset-options" class="button link-delete" style="color: #dc2626; font-weight: bold;">
                            <span class="dashicons dashicons-image-rotate" style="vertical-align: middle;"></span>
                            <?php esc_html_e('بازنشانی پیش‌فرض‌ها', 'erfansanat'); ?>
                        </button>
                        <span class="es-save-bar__shortcut" title="<?php esc_attr_e('کلید میانبر ذخیره', 'erfansanat'); ?>">
                            <kbd>Ctrl</kbd> + <kbd>S</kbd>
                        </span>
                        <button type="submit" class="button es-save-btn es-save-btn--footer">
                            <span class="dashicons dashicons-saved" style="vertical-align: middle; margin-left: 4px;"></span>
                            <?php esc_html_e('ذخیره تغییرات', 'erfansanat'); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render the "More Settings" (تنظیمات بیشتر) tab with backup, import/export, and system tools.
     */
    protected function renderMoreSettingsTab(array $panels, array $storedOptions, string $activeSubpanel = 'panel-backup-restore'): void {
        $validMoreSubs = [
            'panel-backup-restore',
            'panel-reset-maintenance',
            'panel-elementor-compat',
            'panel-theme-pages',
            'panel-bug-fixer',
        ];
        if (!in_array($activeSubpanel, $validMoreSubs, true)) {
            $activeSubpanel = 'panel-backup-restore';
        }
        // ADM-06: a fresh install stores nothing yet, so count the schema defaults
        // instead of showing "0 options" while 560 keys are in effect.
        $schemaDefaults    = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
        $totalOptionsCount = count($storedOptions) > 0 ? count($storedOptions) : count($schemaDefaults);
        ?>
        <!-- Subpanel 1: Backup & Migration -->
        <div id="panel-more_settings-panel-backup-restore" role="tabpanel" class="es-panel es-subpanel <?php echo $activeSubpanel === 'panel-backup-restore' ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="panel-backup-restore">
            <div class="es-panel__header">
                <h3 class="es-panel__title"><?php esc_html_e('پشتیبان‌گیری و انتقال تنظیمات قالب', 'erfansanat'); ?></h3>
                <p class="es-panel__desc"><?php esc_html_e('ابزارهای رسمی دریافت نسخه پشتیبان، برون‌ریزی و درون‌ریزی تمامی تنظیمات، گزینه‌ها و پیکربندی‌های قالب با فرمت استاندارد JSON.', 'erfansanat'); ?></p>
            </div>
            <div class="es-panel__body">
                <div class="es-tools-grid">
                    <!-- Export Card -->
                    <div class="es-tool-card es-tool-card--export">
                        <div class="es-tool-card__header">
                            <div class="es-tool-card__icon es-tool-card__icon--emerald">
                                <span class="dashicons dashicons-database-export"></span>
                            </div>
                            <div>
                                <h4 class="es-tool-card__title"><?php esc_html_e('برون‌ریزی تنظیمات (تهیه فایل پشتیبان)', 'erfansanat'); ?></h4>
                                <span class="es-tool-card__badge"><?php esc_html_e('خروجی JSON استاندارد', 'erfansanat'); ?></span>
                            </div>
                        </div>
                        <p class="es-tool-card__desc">
                            <?php esc_html_e('تمامی متغیرها، رنگ‌بندی‌ها، محتواهای سکشن‌ها، فونت‌ها و تنظیمات عمومی سایت در قالب یک فایل JSON دانلود می‌شوند. این فایل به عنوان نسخه پشتیبان ایمن یا جهت انتقال تنظیمات به دامنه و وب‌سایت دیگر قابل استفاده است.', 'erfansanat'); ?>
                        </p>
                        <div class="es-tool-card__action">
                            <button type="button" id="es-btn-export-options" class="button es-tool-btn es-tool-btn--emerald">
                                <span class="dashicons dashicons-download" aria-hidden="true"></span>
                                <span><?php esc_html_e('دریافت فایل پشتیبان تنظیمات (JSON)', 'erfansanat'); ?></span>
                            </button>
                        </div>
                    </div>

                    <!-- Import Card -->
                    <div class="es-tool-card es-tool-card--import">
                        <div class="es-tool-card__header">
                            <div class="es-tool-card__icon es-tool-card__icon--blue">
                                <span class="dashicons dashicons-database-import"></span>
                            </div>
                            <div>
                                <h4 class="es-tool-card__title"><?php esc_html_e('درون‌ریزی تنظیمات (بازیابی فایل پشتیبان)', 'erfansanat'); ?></h4>
                                <span class="es-tool-card__badge es-tool-card__badge--blue"><?php esc_html_e('اعتبارسنجی خودکار', 'erfansanat'); ?></span>
                            </div>
                        </div>
                        <p class="es-tool-card__desc">
                            <?php esc_html_e('فایل JSON پشتیبان قبلی خود را انتخاب کنید تا تنظیمات به صورت آنی بارگذاری، اعتبارسنجی و ذخیره شوند. ساختار فایل قبل از ذخیره‌سازی از نظر امنیتی فیلتر و ضدعفونی می‌شود.', 'erfansanat'); ?>
                        </p>
                        <div class="es-tool-card__note">
                            <span class="dashicons dashicons-info"></span>
                            <span><?php esc_html_e('نکته: درون‌ریزی تنظیمات، فقط کلیدهای موجود در فایل را با مقادیر جاری ادغام و به‌روزرسانی می‌کند و سایر تنظیمات دست‌نخورده می‌مانند. در صورت نیاز ابتدا نسخه پشتیبان تهیه کنید.', 'erfansanat'); ?></span>
                        </div>
                        <div class="es-tool-card__action">
                            <button type="button" id="es-btn-import-options" class="button es-tool-btn es-tool-btn--blue">
                                <span class="dashicons dashicons-upload" aria-hidden="true"></span>
                                <span><?php esc_html_e('انتخاب و بارگذاری فایل JSON', 'erfansanat'); ?></span>
                            </button>
                            <input type="file" id="es-import-file-input" accept=".json,application/json" style="display:none;" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->renderResetMaintenancePanel($activeSubpanel, (int) $totalOptionsCount); ?>

        <!-- Elementor Compatibility & Legacy DB Diagnostics -->
        <?php
        $elActive    = function_exists('es_is_elementor_active') && es_is_elementor_active();
        $elProActive = defined('ELEMENTOR_PRO_VERSION') || class_exists('\ElementorPro\Plugin', false);
        $elKitId     = (int) get_option('elementor_active_kit', 0);
        $elCompatMap = self::getElementorCompatFieldMap();
        $elDiag      = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            ? \ErfanSanat\Theme\Integrations\Elementor::getCachedLegacyDbDiagnostics()
            : [
                'stale_pages'          => [],
                'stale_products'       => [],
                'stale_content_posts'  => [],
                'legacy_tb_conditions' => [],
                'summary'              => [
                    'stale_pages_count'         => 0,
                    'stale_products_count'      => 0,
                    'stale_content_posts_count' => 0,
                    'tb_templates_count'        => 0,
                    'has_conflicts'             => false,
                ],
            ];
        $elSummary    = $elDiag['summary'];
        $diagTooltips = self::getElementorDiagnosticsTooltips();

        $elStatusRows = [
            [
                'key'     => 'el_core_status',
                'label'   => __('وضعیت Elementor Core:', 'erfansanat'),
                'val'     => $elActive
                    ? __('فعال', 'erfansanat') . (defined('ELEMENTOR_VERSION') ? ' (v' . (string) ELEMENTOR_VERSION . ')' : '')
                    : __('غیرفعال', 'erfansanat'),
                'variant' => 'info',
            ],
            [
                'key'     => 'el_pro_status',
                'label'   => __('وضعیت Elementor Pro:', 'erfansanat'),
                'val'     => $elProActive
                    ? __('فعال', 'erfansanat') . (defined('ELEMENTOR_PRO_VERSION') ? ' (v' . (string) ELEMENTOR_PRO_VERSION . ')' : '')
                    : __('غیرفعال', 'erfansanat'),
                'variant' => 'info',
            ],
            [
                'key'     => 'el_active_kit',
                'label'   => __('کیت فعال المنتور (Active Kit):', 'erfansanat'),
                'val'     => $elKitId > 0 ? '#' . (string) $elKitId : __('تنظیم نشده', 'erfansanat'),
                'variant' => ($elActive && $elKitId <= 0) ? 'warning' : 'info',
            ],
            [
                'key'     => 'el_tb_locations',
                'label'   => __('پشتیبانی Theme Builder Locations:', 'erfansanat'),
                'val'     => __('ثبت شده (header, footer, single, archive)', 'erfansanat'),
                'variant' => 'info',
            ],
        ];

        $elDbMetricRows = [
            [
                'key'     => 'diag_stale_pages',
                'metric'  => 'stale_pages',
                'label'   => __('برگه‌های اختصاصی دارای _elementor_edit_mode:', 'erfansanat'),
                'val'     => (string) $elSummary['stale_pages_count'],
                'variant' => ((int) $elSummary['stale_pages_count'] > 0) ? 'warning' : 'info',
            ],
            [
                'key'     => 'diag_stale_products',
                'metric'  => 'stale_products',
                'label'   => __('محصولات دارای _elementor_edit_mode / قالب المنتور:', 'erfansanat'),
                'val'     => (string) $elSummary['stale_products_count'],
                'variant' => ((int) $elSummary['stale_products_count'] > 0) ? 'warning' : 'info',
            ],
            [
                'key'     => 'diag_stale_content_posts',
                'metric'  => 'stale_content_posts',
                'label'   => __('سایر برگه‌ها، نوشته‌ها و پروژه‌های المنتوری:', 'erfansanat'),
                'val'     => (string) ($elSummary['stale_content_posts_count'] ?? 0),
                'variant' => ((int) ($elSummary['stale_content_posts_count'] ?? 0) > 0) ? 'warning' : 'info',
            ],
            [
                'key'     => 'diag_tb_conditions',
                'metric'  => 'tb_templates',
                'label'   => __('قالب‌های فعال Elementor Pro Theme Builder:', 'erfansanat'),
                'val'     => (string) $elSummary['tb_templates_count'],
                'variant' => ((int) $elSummary['tb_templates_count'] > 0) ? 'warning' : 'info',
            ],
        ];
        ?>
        <!-- Subpanel 3: Elementor Compatibility & Legacy DB Diagnostics -->
        <div id="es-elementor-diagnostics" role="tabpanel" class="es-panel es-subpanel <?php echo $activeSubpanel === 'panel-elementor-compat' ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="panel-elementor-compat">
            <div class="es-panel__header">
                <h3 class="es-panel__title"><?php esc_html_e('سازگاری با المنتور و عیب‌یابی غیرتخریبی دیتابیس', 'erfansanat'); ?></h3>
                <p class="es-panel__desc"><?php esc_html_e('کنترل جداسازی CSS، محافظت غیرتخریبی از برگه‌های اختصاصی قالب، گزارش زنده وضعیت متادیتای المنتور و اصلاح خودکار تک‌به‌تک هر مورد (همراه با پشتیبان‌گیری و دکمه بازگردانی بدون حذف _elementor_data).', 'erfansanat'); ?></p>
            </div>
            <div class="es-panel__body">
                <div class="es-sys-info-list" style="margin-bottom: 18px;">
                    <?php foreach ($elStatusRows as $row): ?>
                        <?php
                        $rowTip = $diagTooltips[$row['key']] ?? [];
                        if (!empty($rowTip)) {
                            $rowTip['variant'] = $row['variant'];
                        }
                        ?>
                        <div class="es-sys-info-item">
                            <span class="es-sys-info-item__label-wrap">
                                <span class="es-sys-info-item__label"><?php echo esc_html($row['label']); ?></span>
                                <?php
                                if (!empty($rowTip)) {
                                    FieldRenderer::renderHelpTooltip($rowTip, $row['label']);
                                }
                                ?>
                            </span>
                            <span class="es-sys-info-item__val"><?php echo esc_html($row['val']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php
                foreach ($elCompatMap as $fieldKey => $fieldDef) {
                    $fieldVal = array_key_exists($fieldKey, $storedOptions)
                        ? $storedOptions[$fieldKey]
                        : ($fieldDef['default'] ?? 1);
                    FieldRenderer::renderField($fieldKey, $fieldDef, $fieldVal, 'es_options');
                }
                ?>

                <div class="es-tool-card es-tool-card--info" style="margin-top: 18px;">
                    <div class="es-tool-card__header">
                        <div id="es-diag-status-icon" class="es-tool-card__icon es-tool-card__icon--<?php echo !empty($elSummary['has_conflicts']) ? 'danger' : 'emerald'; ?>">
                            <span class="dashicons dashicons-<?php echo !empty($elSummary['has_conflicts']) ? 'warning' : 'yes-alt'; ?>"></span>
                        </div>
                        <div>
                            <h4 class="es-tool-card__title"><?php esc_html_e('گزارش خواندنی وضعیت دیتابیس المنتور', 'erfansanat'); ?></h4>
                            <span id="es-diag-status-badge" class="es-tool-card__badge">
                                <?php
                                echo !empty($elSummary['has_conflicts'])
                                    ? esc_html__('تداخل بالقوه شناسایی شد (محافظت غیرتخریبی)', 'erfansanat')
                                    : esc_html__('پاک و بدون تداخل', 'erfansanat');
                                ?>
                            </span>
                        </div>
                    </div>

                    <div class="es-sys-info-list" style="margin-top: 10px;">
                        <?php foreach ($elDbMetricRows as $row): ?>
                            <?php
                            $rowTip = $diagTooltips[$row['key']] ?? [];
                            if (!empty($rowTip)) {
                                $rowTip['variant'] = $row['variant'];
                            }
                            ?>
                            <div class="es-sys-info-item">
                                <span class="es-sys-info-item__label-wrap">
                                    <span class="es-sys-info-item__label"><?php echo esc_html($row['label']); ?></span>
                                    <?php
                                    if (!empty($rowTip)) {
                                        FieldRenderer::renderHelpTooltip($rowTip, $row['label']);
                                    }
                                    ?>
                                </span>
                                <span class="es-sys-info-item__val" data-diag-metric="<?php echo esc_attr((string) $row['metric']); ?>"><?php echo esc_html($row['val']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($elDiag['stale_pages'])): ?>
                        <h5 style="margin: 14px 0 6px; font-size: 13px;"><?php esc_html_e('برگه‌های اختصاصی دارای متادیتای المنتور:', 'erfansanat'); ?></h5>
                        <table class="widefat striped" style="margin-bottom: 10px;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th><?php esc_html_e('عنوان برگه', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('نقش در قالب', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('قالب برگه', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($elDiag['stale_pages'] as $sp): ?>
                                    <tr>
                                        <td><?php echo esc_html((string) $sp['ID']); ?></td>
                                        <td><?php echo esc_html((string) $sp['post_title']); ?></td>
                                        <td><?php echo esc_html((string) $sp['role_label']); ?></td>
                                        <td><code><?php echo esc_html((string) $sp['template']); ?></code></td>
                                        <td>
                                            <div class="es-diag-actions">
                                                <button
                                                    type="button"
                                                    class="button button-small es-diag-fix-btn"
                                                    data-item-type="managed_page"
                                                    data-post-id="<?php echo esc_attr((string) $sp['ID']); ?>"
                                                    data-location=""
                                                    data-source=""
                                                ><?php esc_html_e('اصلاح خودکار', 'erfansanat'); ?></button>
                                                <?php if (!empty($sp['edit_url'])): ?>
                                                    <a class="es-diag-edit-link" href="<?php echo esc_url((string) $sp['edit_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('ویرایش', 'erfansanat'); ?></a>
                                                <?php endif; ?>
                                                <span class="es-diag-row-feedback" aria-live="polite"></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if (!empty($elDiag['stale_products'])): ?>
                        <h5 style="margin: 14px 0 6px; font-size: 13px;"><?php esc_html_e('محصولات دارای متادیتا یا قالب المنتور:', 'erfansanat'); ?></h5>
                        <table class="widefat striped" style="margin-bottom: 10px;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th><?php esc_html_e('عنوان محصول', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('قالب برگه', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($elDiag['stale_products'] as $spr): ?>
                                    <tr>
                                        <td><?php echo esc_html((string) $spr['ID']); ?></td>
                                        <td><?php echo esc_html((string) $spr['post_title']); ?></td>
                                        <td><code><?php echo esc_html((string) $spr['template']); ?></code></td>
                                        <td>
                                            <div class="es-diag-actions">
                                                <button
                                                    type="button"
                                                    class="button button-small es-diag-fix-btn"
                                                    data-item-type="product"
                                                    data-post-id="<?php echo esc_attr((string) $spr['ID']); ?>"
                                                    data-location=""
                                                    data-source=""
                                                ><?php esc_html_e('اصلاح خودکار', 'erfansanat'); ?></button>
                                                <?php if (!empty($spr['edit_url'])): ?>
                                                    <a class="es-diag-edit-link" href="<?php echo esc_url((string) $spr['edit_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('ویرایش', 'erfansanat'); ?></a>
                                                <?php endif; ?>
                                                <span class="es-diag-row-feedback" aria-live="polite"></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if (!empty($elDiag['stale_content_posts'])): ?>
                        <h5 style="margin: 14px 0 6px; font-size: 13px;"><?php esc_html_e('سایر برگه‌ها، نوشته‌ها و پروژه‌های ساخته‌شده با المنتور:', 'erfansanat'); ?></h5>
                        <table class="widefat striped" style="margin-bottom: 10px;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th><?php esc_html_e('عنوان', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('نوع', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('قالب برگه', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($elDiag['stale_content_posts'] as $scp): ?>
                                    <tr>
                                        <td><?php echo esc_html((string) $scp['ID']); ?></td>
                                        <td><?php echo esc_html((string) $scp['post_title']); ?></td>
                                        <td><?php echo esc_html((string) $scp['post_type_label']); ?></td>
                                        <td><code><?php echo esc_html((string) $scp['template']); ?></code></td>
                                        <td>
                                            <div class="es-diag-actions">
                                                <button
                                                    type="button"
                                                    class="button button-small es-diag-fix-btn"
                                                    data-item-type="content_post"
                                                    data-post-id="<?php echo esc_attr((string) $scp['ID']); ?>"
                                                    data-location=""
                                                    data-source=""
                                                ><?php esc_html_e('تبدیل به قالب بومی', 'erfansanat'); ?></button>
                                                <?php if (!empty($scp['edit_url'])): ?>
                                                    <a class="es-diag-edit-link" href="<?php echo esc_url((string) $scp['edit_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('ویرایش', 'erfansanat'); ?></a>
                                                <?php endif; ?>
                                                <span class="es-diag-row-feedback" aria-live="polite"></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if (!empty($elDiag['legacy_tb_conditions'])): ?>
                        <h5 style="margin: 14px 0 6px; font-size: 13px;"><?php esc_html_e('شرط‌های فعال Elementor Pro Theme Builder:', 'erfansanat'); ?></h5>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('جایگاه', 'erfansanat'); ?></th>
                                    <th>ID</th>
                                    <th><?php esc_html_e('عنوان قالب', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('شرط‌ها', 'erfansanat'); ?></th>
                                    <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($elDiag['legacy_tb_conditions'] as $loc => $items): ?>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><code><?php echo esc_html((string) $loc); ?></code></td>
                                            <td><?php echo esc_html((string) $item['id']); ?></td>
                                            <td><?php echo esc_html((string) $item['title']); ?></td>
                                            <td><code><?php echo esc_html(implode(', ', (array) ($item['conditions'] ?? []))); ?></code></td>
                                            <td>
                                                <div class="es-diag-actions">
                                                    <button
                                                        type="button"
                                                        class="button button-small es-diag-fix-btn"
                                                        data-item-type="tb_template"
                                                        data-post-id="<?php echo esc_attr((string) $item['id']); ?>"
                                                        data-location="<?php echo esc_attr((string) $loc); ?>"
                                                        data-source="<?php echo esc_attr((string) ($item['source'] ?? 'theme_builder')); ?>"
                                                    ><?php esc_html_e('انتقال به قالب بومی', 'erfansanat'); ?></button>
                                                    <?php if (!empty($item['edit_url'])): ?>
                                                        <a class="es-diag-edit-link" href="<?php echo esc_url((string) $item['edit_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('ویرایش', 'erfansanat'); ?></a>
                                                    <?php endif; ?>
                                                    <span class="es-diag-row-feedback" aria-live="polite"></span>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Subpanel 4: Managed Theme Pages Auto-Scanner & Provisioner -->
        <?php
        $pagesScan = function_exists('get_transient') ? get_transient(self::PAGES_SCAN_TRANSIENT) : false;
        if (!is_array($pagesScan) || !isset($pagesScan['summary'], $pagesScan['items'])) {
            $pagesScan = self::scanManagedThemePages();
            if (function_exists('set_transient')) {
                set_transient(self::PAGES_SCAN_TRANSIENT, $pagesScan, 5 * MINUTE_IN_SECONDS);
            }
        }
        $pagesSummary = $pagesScan['summary'];
        $pendingCount = (int) $pagesSummary['missing'] + (int) $pagesSummary['needs_fix'] + (int) $pagesSummary['trashed'];
        ?>
        <div id="panel-more_settings-panel-theme-pages" role="tabpanel" class="es-panel es-subpanel <?php echo $activeSubpanel === 'panel-theme-pages' ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="panel-theme-pages">
            <div class="es-panel__header">
                <h3 class="es-panel__title"><?php esc_html_e('بررسی و ساخت خودکار برگه‌های قالب', 'erfansanat'); ?></h3>
                <p class="es-panel__desc"><?php esc_html_e('تمامی برگه‌های تعریف‌شده در قالب (مانند شرایط گارانتی، سوالات متداول، مجوزها، خدمات، استخدام، درباره ما و...) را به‌صورت خودکار بررسی می‌کند و در صورت نبود هر برگه، آن را ساخته، قالب اختصاصی‌اش را متصل و تنظیمات پیش‌فرضش را درون‌ریزی می‌کند.', 'erfansanat'); ?></p>
            </div>
            <div class="es-panel__body">
                <div class="es-pages-summary-grid">
                    <div class="es-pages-stat">
                        <span class="es-pages-stat__label"><?php esc_html_e('کل برگه‌های قالب', 'erfansanat'); ?></span>
                        <strong id="es-pages-stat-total" class="es-pages-stat__val"><?php echo esc_html((string) $pagesSummary['total']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--green">
                        <span class="es-pages-stat__label"><?php esc_html_e('آماده و متصل', 'erfansanat'); ?></span>
                        <strong id="es-pages-stat-ready" class="es-pages-stat__val"><?php echo esc_html((string) $pagesSummary['ready']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--blue">
                        <span class="es-pages-stat__label"><?php esc_html_e('مفقود (نیاز به ساخت)', 'erfansanat'); ?></span>
                        <strong id="es-pages-stat-missing" class="es-pages-stat__val"><?php echo esc_html((string) $pagesSummary['missing']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--yellow">
                        <span class="es-pages-stat__label"><?php esc_html_e('نیازمند اتصال یا بازیابی', 'erfansanat'); ?></span>
                        <strong id="es-pages-stat-pending" class="es-pages-stat__val"><?php echo esc_html((string) ((int) $pagesSummary['needs_fix'] + (int) $pagesSummary['trashed'])); ?></strong>
                    </div>
                </div>

                <div class="es-pages-toolbar">
                    <button type="button" id="es-btn-provision-all-pages" class="button es-tool-btn es-tool-btn--emerald">
                        <span class="dashicons dashicons-database-import" aria-hidden="true"></span>
                        <span><?php echo esc_html($pendingCount > 0 ? __('ساخت خودکار برگه‌های مفقود و درون‌ریزی همه', 'erfansanat') : __('بررسی و همگام‌سازی مجدد برگه‌ها', 'erfansanat')); ?></span>
                    </button>
                    <button type="button" id="es-btn-rescan-theme-pages" class="button es-tool-btn es-tool-btn--blue">
                        <span class="dashicons dashicons-search" aria-hidden="true"></span>
                        <span><?php esc_html_e('اسکن مجدد وضعیت برگه‌ها', 'erfansanat'); ?></span>
                    </button>
                </div>

                <div id="es-theme-pages-feedback" class="es-pages-feedback is-hidden" role="status" aria-live="polite"></div>

                <div class="es-pages-table-wrap">
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('عنوان برگه', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('آدرس (نامک)', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('قالب اختصاصی', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('وضعیت', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="es-theme-pages-tbody">
                            <?php echo self::renderThemePagesRowsHtml($pagesScan['items']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Subpanel 5: Smart Site & Database Bug Fixer -->
        <?php
        $bugScan = function_exists('get_transient') ? get_transient(self::BUG_SCAN_TRANSIENT) : false;
        if (!is_array($bugScan) || !isset($bugScan['summary'], $bugScan['issues'])) {
            $bugScan = SiteBugFixer::scan();
            if (function_exists('set_transient')) {
                set_transient(self::BUG_SCAN_TRANSIENT, $bugScan, 5 * MINUTE_IN_SECONDS);
            }
        }
        $bugSummary = $bugScan['summary'];
        ?>
        <div id="panel-more_settings-panel-bug-fixer" role="tabpanel" class="es-panel es-subpanel <?php echo $activeSubpanel === 'panel-bug-fixer' ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="panel-bug-fixer">
            <div class="es-panel__header">
                <h3 class="es-panel__title"><?php esc_html_e('باگ فیکسر هوشمند (قالب، منوها و دیتابیس)', 'erfansanat'); ?></h3>
                <p class="es-panel__desc"><?php esc_html_e('شناسایی و رفع خودکار دسته‌بندی‌های تکراری و خالی پروژه‌ها و شهرها (مانند square-lighting در برابر field-lighting)، لینک‌های شکسته یا مسطح در منوها، قالب‌های قدیمی برگه‌ها و همگام‌سازی کش‌ها و پیوندهای یکتا با یک کلیک.', 'erfansanat'); ?></p>
            </div>
            <div class="es-panel__body">
                <div class="es-pages-summary-grid">
                    <div class="es-pages-stat">
                        <span class="es-pages-stat__label"><?php esc_html_e('کل موارد قابل اصلاح', 'erfansanat'); ?></span>
                        <strong id="es-bug-stat-total" class="es-pages-stat__val"><?php echo esc_html((string) $bugSummary['total']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--yellow">
                        <span class="es-pages-stat__label"><?php esc_html_e('لینک‌های شکسته / ناهماهنگ منو', 'erfansanat'); ?></span>
                        <strong id="es-bug-stat-menus" class="es-pages-stat__val"><?php echo esc_html((string) $bugSummary['broken_menu_links']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--blue">
                        <span class="es-pages-stat__label"><?php esc_html_e('دسته‌های تکراری خالی', 'erfansanat'); ?></span>
                        <strong id="es-bug-stat-terms" class="es-pages-stat__val"><?php echo esc_html((string) $bugSummary['duplicate_terms']); ?></strong>
                    </div>
                    <div class="es-pages-stat es-pages-stat--green">
                        <span class="es-pages-stat__label"><?php esc_html_e('قالب / آدرس قدیمی برگه‌ها', 'erfansanat'); ?></span>
                        <strong id="es-bug-stat-pages" class="es-pages-stat__val"><?php echo esc_html((string) ((int) $bugSummary['legacy_templates'] + (int) $bugSummary['stale_options'])); ?></strong>
                    </div>
                </div>

                <div class="es-pages-toolbar">
                    <button type="button" id="es-btn-run-bug-fixer" class="button es-tool-btn es-tool-btn--emerald">
                        <span class="dashicons dashicons-hammer" aria-hidden="true"></span>
                        <span><?php esc_html_e('اجرای باگ فیکسر و رفع خودکار همه موارد', 'erfansanat'); ?></span>
                    </button>
                    <button type="button" id="es-btn-scan-site-bugs" class="button es-tool-btn es-tool-btn--blue">
                        <span class="dashicons dashicons-search" aria-hidden="true"></span>
                        <span><?php esc_html_e('اسکن مجدد سایت و دیتابیس', 'erfansanat'); ?></span>
                    </button>
                </div>

                <div id="es-bug-fixer-feedback" class="es-pages-feedback is-hidden" role="status" aria-live="polite"></div>

                <div class="es-pages-table-wrap">
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('نوع باگ', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('مورد فعلی (مشکل‌دار)', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('اصلاح خودکار پیشنهادی', 'erfansanat'); ?></th>
                                <th><?php esc_html_e('عملیات', 'erfansanat'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="es-bug-fixer-tbody">
                            <?php echo self::renderBugFixerRowsHtml($bugScan['issues']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the "بازنشانی، آپدیت و سرور" subpanel.
     *
     * Layout (top to bottom): status overview strip, theme updater, server
     * environment report, and a separated danger zone for the factory reset.
     * Every id/class used by admin-options.js for the updater and reset flows
     * is preserved.
     */
    protected function renderResetMaintenancePanel(string $activeSubpanel, int $totalOptionsCount): void {
        $upd          = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(false);
        $hasUpdate    = !empty($upd['update_available']);
        $hasError     = !empty($upd['error']);
        $env          = self::collectSystemEnvironment($totalOptionsCount);
        $checkedRows  = array_filter($env, static fn(array $r): bool => $r['status'] !== 'neutral');
        $okRows       = array_filter($checkedRows, static fn(array $r): bool => $r['status'] === 'ok');
        $warnCount    = count($checkedRows) - count($okRows);
        $liveThemeVer = (string) ($upd['current_version'] ?? '');
        if ($liveThemeVer === '') {
            $liveThemeVer = function_exists('es_theme_version') ? es_theme_version() : (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '');
        }
        $backupUrl = admin_url('admin.php?page=' . self::MENU_SLUG . '&tab=more_settings&subpanel=panel-backup-restore');

        $updState = $hasUpdate ? 'available' : ($hasError ? 'error' : 'ok');
        $updText  = $hasUpdate
            ? sprintf(__('نسخه %s آماده است', 'erfansanat'), (string) $upd['latest_version'])
            : ($hasError ? __('نیازمند بررسی اتصال', 'erfansanat') : __('به‌روز است', 'erfansanat'));

        $reportLines = [
            'ESE Theme System Report',
            'Generated: ' . gmdate('Y-m-d H:i') . ' UTC',
        ];
        foreach ($env as $row) {
            $reportLines[] = $row['label'] . ': ' . $row['value'] . ($row['status'] === 'warn' ? '  [!] ' . $row['hint'] : '');
        }
        $envByKey = [];
        foreach ($env as $row) {
            $envByKey[$row['key']] = $row;
        }
        $pillFor = static function (string $key) use ($envByKey): array {
            $st = $envByKey[$key]['status'] ?? 'neutral';
            return $st === 'warn' ? ['warn', __('نیاز به ارتقا', 'erfansanat')] : ['ok', __('سالم', 'erfansanat')];
        };
        [$wpState, $wpPill]   = $pillFor('wp');
        [$phpState, $phpPill] = $pillFor('php');
        $overview = [
            ['icon' => 'admin-appearance', 'tone' => 'emerald', 'label' => __('نسخه قالب', 'erfansanat'), 'value' => 'v' . $liveThemeVer, 'ltr' => true, 'state' => $updState, 'pill' => $updText, 'id' => 'es-maint-overview-update'],
            ['icon' => 'wordpress', 'tone' => 'blue', 'label' => __('وردپرس', 'erfansanat'), 'value' => (string) get_bloginfo('version'), 'ltr' => true, 'state' => $wpState, 'pill' => $wpPill, 'id' => ''],
            ['icon' => 'editor-code', 'tone' => 'violet', 'label' => __('نسخه PHP', 'erfansanat'), 'value' => PHP_VERSION, 'ltr' => true, 'state' => $phpState, 'pill' => $phpPill, 'id' => ''],
            [
                'icon'  => $warnCount > 0 ? 'warning' : 'heart',
                'tone'  => $warnCount > 0 ? 'amber' : 'emerald',
                'label' => __('سلامت سرور', 'erfansanat'),
                'value' => sprintf(__('%1$s از %2$s', 'erfansanat'), number_format_i18n(count($okRows)), number_format_i18n(count($checkedRows))),
                'ltr'   => false,
                'state' => $warnCount > 0 ? 'warn' : 'ok',
                'pill'  => $warnCount > 0 ? sprintf(__('%s هشدار', 'erfansanat'), number_format_i18n($warnCount)) : __('همه سالم', 'erfansanat'),
                'id'    => '',
            ],
        ];
        ?>
        <!-- Subpanel 2: Reset, Update & Server -->
        <div id="panel-more_settings-panel-reset-maintenance" role="tabpanel" class="es-panel es-subpanel es-maint <?php echo $activeSubpanel === 'panel-reset-maintenance' ? 'is-active' : 'is-hidden'; ?>" data-subpanel-id="panel-reset-maintenance">
            <div class="es-panel__header">
                <h3 class="es-panel__title"><?php esc_html_e('بازنشانی تنظیمات، به‌روزرسانی و نگهداری سیستم', 'erfansanat'); ?></h3>
                <p class="es-panel__desc"><?php esc_html_e('وضعیت نسخه قالب، به‌روزرسانی از GitHub Releases، گزارش محیط سرور و بازگردانی تنظیمات به پیش‌فرض کارخانه، همه در یک نگاه.', 'erfansanat'); ?></p>
            </div>
            <div class="es-panel__body">

                <!-- Overview strip -->
                <div class="es-maint-overview" role="list">
                    <?php foreach ($overview as $tile) : ?>
                        <div class="es-maint-stat" role="listitem">
                            <span class="es-maint-stat__icon es-maint-stat__icon--<?php echo esc_attr($tile['tone']); ?>"><span class="dashicons dashicons-<?php echo esc_attr($tile['icon']); ?>" aria-hidden="true"></span></span>
                            <span class="es-maint-stat__body">
                                <span class="es-maint-stat__label"><?php echo esc_html($tile['label']); ?></span>
                                <span class="es-maint-stat__value"<?php echo $tile['ltr'] ? ' dir="ltr"' : ''; ?>><?php echo esc_html($tile['value']); ?></span>
                            </span>
                            <span<?php echo $tile['id'] !== '' ? ' id="' . esc_attr($tile['id']) . '"' : ''; ?> class="es-maint-pill es-maint-pill--<?php echo esc_attr($tile['state']); ?>"><?php echo esc_html($tile['pill']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Section 1: theme updater -->
                <?php $this->renderThemeUpdaterCard($upd); ?>

                <!-- Section 2: server environment -->
                <section class="es-maint-card" aria-labelledby="es-maint-env-title">
                    <header class="es-maint-card__head">
                        <span class="es-tool-card__icon es-tool-card__icon--slate"><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span></span>
                        <div class="es-maint-card__heading">
                            <h4 id="es-maint-env-title" class="es-maint-card__title"><?php esc_html_e('محیط سرور و هاستینگ', 'erfansanat'); ?></h4>
                            <p class="es-maint-card__sub"><?php esc_html_e('مقادیر زرد یعنی بهتر است با هاستینگ هماهنگ کنید؛ برای پشتیبانی، گزارش را کپی و ارسال کنید.', 'erfansanat'); ?></p>
                        </div>
                        <div class="es-maint-card__tools">
                            <button type="button" id="es-btn-copy-sysreport" class="button es-maint-btn es-maint-btn--ghost" data-done="<?php esc_attr_e('کپی شد', 'erfansanat'); ?>">
                                <span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
                                <span><?php esc_html_e('کپی گزارش سیستم', 'erfansanat'); ?></span>
                            </button>
                        </div>
                    </header>
                    <dl class="es-maint-env">
                        <?php foreach ($env as $row) : ?>
                            <div class="es-maint-env__row is-<?php echo esc_attr($row['status']); ?>"<?php echo $row['hint'] !== '' ? ' title="' . esc_attr($row['hint']) . '"' : ''; ?>>
                                <dt class="es-maint-env__label">
                                    <span class="es-maint-env__dot" aria-hidden="true"></span>
                                    <span><?php echo esc_html($row['label']); ?></span>
                                </dt>
                                <dd class="es-maint-env__val">
                                    <span class="es-maint-env__text"><?php echo esc_html($row['value']); ?></span>
                                    <?php if ($row['hint'] !== '') : ?>
                                        <span class="screen-reader-text"><?php echo esc_html($row['hint']); ?></span>
                                    <?php endif; ?>
                                </dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <textarea id="es-sysreport-text" class="screen-reader-text" readonly tabindex="-1" aria-hidden="true"><?php echo esc_textarea(implode("\n", $reportLines)); ?></textarea>
                </section>

                <!-- Section 3: danger zone -->
                <section class="es-maint-card es-maint-card--danger" aria-labelledby="es-maint-danger-title">
                    <header class="es-maint-card__head">
                        <span class="es-tool-card__icon es-tool-card__icon--danger"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span></span>
                        <div class="es-maint-card__heading">
                            <h4 id="es-maint-danger-title" class="es-maint-card__title"><?php esc_html_e('بازنشانی به پیش‌فرض کارخانه', 'erfansanat'); ?></h4>
                            <p class="es-maint-card__sub"><?php echo esc_html(sprintf(__('رنگ‌ها، سکشن‌ها، متن‌ها و کدهای سفارشی این پیشخوان به پیش‌فرض نسخه %s برمی‌گردند. برگه‌ها، محصولات و رسانه دست نمی‌خورند. این کار برگشت‌پذیر نیست.', 'erfansanat'), $liveThemeVer)); ?></p>
                        </div>
                    </header>

                    <div class="es-maint-danger">
                        <div class="es-maint-step">
                            <span class="es-maint-step__num">۱</span>
                            <div class="es-maint-step__body">
                                <span class="es-maint-step__title"><?php esc_html_e('پشتیبان بگیرید', 'erfansanat'); ?></span>
                                <span class="es-maint-step__desc"><?php esc_html_e('یک فایل JSON از تنظیمات فعلی دانلود کنید تا در صورت نیاز برگردانید.', 'erfansanat'); ?></span>
                            </div>
                            <a class="button es-maint-btn es-maint-btn--ghost" href="<?php echo esc_url($backupUrl); ?>">
                                <span class="dashicons dashicons-database-export" aria-hidden="true"></span>
                                <span><?php esc_html_e('رفتن به پشتیبان‌گیری', 'erfansanat'); ?></span>
                            </a>
                        </div>
                        <div class="es-maint-step">
                            <span class="es-maint-step__num">۲</span>
                            <div class="es-maint-step__body">
                                <label class="es-maint-step__title" for="es-reset-confirm-input"><?php esc_html_e('تأیید و بازنشانی', 'erfansanat'); ?></label>
                                <span class="es-maint-step__desc">
                                    <?php
                                    printf(
                                        /* translators: %s: confirmation word */
                                        esc_html__('کلمه %s را تایپ کنید تا دکمه فعال شود.', 'erfansanat'),
                                        '<code>' . esc_html__('بازنشانی', 'erfansanat') . '</code>'
                                    );
                                    ?>
                                </span>
                            </div>
                            <div class="es-maint-step__controls">
                                <input type="text" id="es-reset-confirm-input" class="es-maint-confirm" autocomplete="off" data-word="<?php esc_attr_e('بازنشانی', 'erfansanat'); ?>" placeholder="<?php esc_attr_e('بازنشانی', 'erfansanat'); ?>" />
                                <button type="button" class="button es-maint-btn es-maint-btn--danger es-btn-reset-trigger" disabled aria-disabled="true">
                                    <span class="dashicons dashicons-trash" aria-hidden="true"></span>
                                    <span><?php esc_html_e('بازنشانی همه تنظیمات', 'erfansanat'); ?></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <?php
    }

    /**
     * Server/hosting facts for the maintenance panel, each with a health status.
     *
     * @return array<int, array{key:string,label:string,value:string,status:string,hint:string}>
     */
    public static function collectSystemEnvironment(int $totalOptionsCount): array {
        $toBytes = static function ($val): int {
            $val = trim((string) $val);
            if ($val === '' || $val === '-1') {
                return -1;
            }
            $num  = (float) $val;
            $unit = strtolower(substr($val, -1));
            $mult = ['g' => 1073741824, 'm' => 1048576, 'k' => 1024][$unit] ?? 1;
            return (int) ($num * $mult);
        };
        $mb = 1048576;
        $rows = [];
        $add = static function (string $key, string $label, string $value, string $status = 'neutral', string $hint = '') use (&$rows): void {
            $rows[] = ['key' => $key, 'label' => $label, 'value' => $value, 'status' => $status, 'hint' => $hint];
        };

        $themeVer = function_exists('es_theme_version') ? es_theme_version() : (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '');
        $add('theme', __('نسخه قالب', 'erfansanat'), 'ESE Core ' . $themeVer);

        $wpVer = (string) get_bloginfo('version');
        $add('wp', __('نسخه وردپرس', 'erfansanat'), $wpVer, version_compare($wpVer, '6.4', '>=') ? 'ok' : 'warn', version_compare($wpVer, '6.4', '>=') ? '' : __('حداقل 6.4 پیشنهاد می‌شود', 'erfansanat'));

        $phpOk = version_compare(PHP_VERSION, '8.1', '>=');
        $add('php', __('نسخه PHP', 'erfansanat'), PHP_VERSION, $phpOk ? 'ok' : 'warn', $phpOk ? '' : __('حداقل 8.1 پیشنهاد می‌شود', 'erfansanat'));

        $phpMem   = (string) ini_get('memory_limit');
        $phpMemB  = $toBytes($phpMem);
        $phpMemOk = $phpMemB === -1 || $phpMemB >= 256 * $mb;
        $add('php_memory', __('حافظه PHP', 'erfansanat'), $phpMem === '-1' ? __('نامحدود', 'erfansanat') : $phpMem, $phpMemOk ? 'ok' : 'warn', $phpMemOk ? '' : __('حداقل 256M برای memory_limit پیشنهاد می‌شود', 'erfansanat'));

        $wpMem = defined('WP_MEMORY_LIMIT') ? (string) WP_MEMORY_LIMIT : '';
        $add('wp_memory', __('حافظه وردپرس', 'erfansanat'), $wpMem !== '' ? $wpMem : __('پیش‌فرض', 'erfansanat'));

        $upload   = (int) wp_max_upload_size();
        $uploadOk = $upload >= 32 * $mb;
        $add('upload', __('حداکثر حجم آپلود', 'erfansanat'), (string) size_format($upload), $uploadOk ? 'ok' : 'warn', $uploadOk ? '' : __('برای ویدیو و کاتالوگ کم است', 'erfansanat'));

        $exec   = (int) ini_get('max_execution_time');
        $execOk = $exec === 0 || $exec >= 60;
        $add('exec', __('حداکثر زمان اجرا', 'erfansanat'), $exec === 0 ? __('نامحدود', 'erfansanat') : sprintf(__('%s ثانیه', 'erfansanat'), number_format_i18n($exec)), $execOk ? 'ok' : 'warn', $execOk ? '' : __('حداقل 60 ثانیه پیشنهاد می‌شود', 'erfansanat'));

        $https = function_exists('is_ssl') ? (bool) is_ssl() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $add('https', __('اتصال امن HTTPS', 'erfansanat'), $https ? __('فعال', 'erfansanat') : __('غیرفعال', 'erfansanat'), $https ? 'ok' : 'warn');

        $debug = defined('WP_DEBUG') && WP_DEBUG;
        $add('debug', __('حالت دیباگ', 'erfansanat'), $debug ? __('روشن', 'erfansanat') : __('خاموش', 'erfansanat'), $debug ? 'warn' : 'ok', $debug ? __('WP_DEBUG روی سایت زنده خاموش باشد', 'erfansanat') : '');

        $objCache = function_exists('wp_using_ext_object_cache') && wp_using_ext_object_cache();
        $add('object_cache', __('کش شیء', 'erfansanat'), $objCache ? __('فعال', 'erfansanat') : __('غیرفعال', 'erfansanat'));

        $server = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash((string) $_SERVER['SERVER_SOFTWARE'])) : '';
        $add('server', __('وب‌سرور', 'erfansanat'), $server !== '' ? $server : '—');

        global $wpdb;
        $dbVer = (is_object($wpdb) && method_exists($wpdb, 'db_server_info')) ? (string) $wpdb->db_server_info() : ((is_object($wpdb) && method_exists($wpdb, 'db_version')) ? (string) $wpdb->db_version() : '');
        $add('db', __('پایگاه داده', 'erfansanat'), $dbVer !== '' ? $dbVer : '—');

        $add('options', __('تنظیمات فعال قالب', 'erfansanat'), sprintf(__('%s گزینه', 'erfansanat'), number_format_i18n($totalOptionsCount)));

        return $rows;
    }

    /**
     * Render the GitHub Releases theme updater section.
     *
     * Keeps every id/class that admin-options.js (renderThemeUpdaterState) reads.
     */
    protected function renderThemeUpdaterCard(?array $upd = null): void {
        $upd             = $upd ?? \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(false);
        $hasUpdate       = !empty($upd['update_available']);
        $hasError        = !empty($upd['error']);
        $hasToken        = !empty($upd['has_token']);
        $canUpdateThemes = current_user_can('update_themes');

        $badgeText = $hasUpdate
            ? sprintf(__('نسخه جدید %s آماده نصب است', 'erfansanat'), (string) $upd['latest_version'])
            : ($hasError
                ? __('نیازمند بررسی اتصال / توکن', 'erfansanat')
                : __('قالب به‌روز است', 'erfansanat'));

        $iconVariant = $hasUpdate ? 'emerald' : ($hasError ? 'danger' : 'blue');
        $iconClass   = $hasUpdate ? 'update' : ($hasError ? 'warning' : 'yes-alt');
        $checkedFa   = (string) ($upd['checked_at_fa'] ?? '');
        $latestLabel = ($upd['latest_version'] ?? '') !== '' ? ('v' . (string) $upd['latest_version']) : '—';
        $notesHtml   = (string) ($upd['notes_html'] ?? '');
        $tokenOpen   = !$hasToken && empty($upd['token_via_constant']) || $hasError;
        ?>
        <section id="es-theme-updater" class="es-maint-card es-updater-card <?php echo $hasUpdate ? 'es-updater-card--available' : ($hasError ? 'es-updater-card--error' : 'es-updater-card--uptodate'); ?>" aria-labelledby="es-updater-title">
            <header class="es-maint-card__head">
                <div id="es-updater-icon" class="es-tool-card__icon es-tool-card__icon--<?php echo esc_attr($iconVariant); ?>">
                    <span class="dashicons dashicons-<?php echo esc_attr($iconClass); ?>" aria-hidden="true"></span>
                </div>
                <div class="es-maint-card__heading">
                    <h4 id="es-updater-title" class="es-maint-card__title"><?php esc_html_e('به‌روزرسانی قالب', 'erfansanat'); ?></h4>
                    <p class="es-maint-card__sub">
                        <span id="es-updater-badge" class="es-tool-card__badge <?php echo $hasError ? 'es-tool-card__badge--danger' : ($hasUpdate ? '' : 'es-tool-card__badge--blue'); ?>"><?php echo esc_html($badgeText); ?></span>
                        <span class="es-maint-card__meta">
                            <?php esc_html_e('آخرین بررسی:', 'erfansanat'); ?>
                            <span id="es-updater-checked-at"><?php echo esc_html($checkedFa !== '' ? $checkedFa : '—'); ?></span>
                        </span>
                        <a href="<?php echo esc_url(admin_url('update-core.php')); ?>" class="es-maint-link"><?php esc_html_e('به‌روزرسانی‌های وردپرس', 'erfansanat'); ?></a>
                    </p>
                </div>
                <div class="es-maint-card__tools es-updater-actions">
                    <button type="button" id="es-btn-check-theme-update" class="button es-maint-btn es-maint-btn--ghost">
                        <span class="dashicons dashicons-update" aria-hidden="true"></span>
                        <span><?php esc_html_e('بررسی نسخه جدید', 'erfansanat'); ?></span>
                    </button>
                    <?php if ($canUpdateThemes) : ?>
                        <a
                            id="es-btn-upgrade-theme"
                            href="<?php echo esc_url($hasUpdate ? (string) $upd['upgrade_url'] : '#'); ?>"
                            class="button es-maint-btn es-maint-btn--primary <?php echo $hasUpdate ? '' : 'is-hidden'; ?>"
                        >
                            <span class="dashicons dashicons-download" aria-hidden="true"></span>
                            <span id="es-btn-upgrade-theme-label">
                                <?php echo esc_html($hasUpdate ? sprintf(__('به‌روزرسانی خودکار به نسخه %s', 'erfansanat'), (string) $upd['latest_version']) : __('به‌روزرسانی خودکار قالب', 'erfansanat')); ?>
                            </span>
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <dl class="es-updater-versions">
                <div class="es-updater-ver">
                    <dt class="es-updater-ver__label"><?php esc_html_e('نسخه نصب‌شده', 'erfansanat'); ?></dt>
                    <dd class="es-updater-ver__num" id="es-updater-current-ver" dir="ltr"><?php echo esc_html((string) $upd['current_version']); ?></dd>
                </div>
                <div class="es-updater-ver es-updater-ver--latest">
                    <dt class="es-updater-ver__label"><?php esc_html_e('آخرین نسخه در GitHub', 'erfansanat'); ?></dt>
                    <dd class="es-updater-ver__num" id="es-updater-latest-ver" dir="ltr"><?php echo esc_html($latestLabel); ?></dd>
                </div>
                <div class="es-updater-ver">
                    <dt class="es-updater-ver__label"><?php esc_html_e('تاریخ انتشار', 'erfansanat'); ?></dt>
                    <dd class="es-updater-ver__num es-updater-ver__num--sm" id="es-updater-published-at"><?php echo esc_html(($upd['published_fa'] ?? '') !== '' ? (string) $upd['published_fa'] : '—'); ?></dd>
                </div>
                <div class="es-updater-ver">
                    <dt class="es-updater-ver__label"><?php esc_html_e('مخزن انتشار', 'erfansanat'); ?></dt>
                    <dd class="es-updater-ver__num es-updater-ver__num--sm">
                        <a id="es-updater-release-link" href="<?php echo esc_url((string) $upd['release_url']); ?>" target="_blank" rel="noopener" dir="ltr">
                            ese-new-theme <span class="dashicons dashicons-external" aria-hidden="true"></span>
                        </a>
                    </dd>
                </div>
            </dl>

            <div id="es-updater-message" class="es-updater-alert <?php echo $hasError ? 'is-error' : 'is-hidden'; ?>" role="status" aria-live="polite"><?php if ($hasError) : ?><?php echo esc_html((string) $upd['error']); ?><?php endif; ?></div>

            <div id="es-updater-notes-wrap" class="es-updater-notes is-collapsed <?php echo $notesHtml === '' ? 'is-hidden' : ''; ?>">
                <div class="es-updater-notes__title"><button type="button" class="es-updater-notes__toggle" aria-expanded="false" aria-controls="es-updater-notes-body"><span class="dashicons dashicons-media-text" aria-hidden="true"></span><?php esc_html_e('تغییرات آخرین نسخه', 'erfansanat'); ?><span class="es-updater-notes__chev dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button></div>
                <div id="es-updater-notes-body" class="es-updater-notes__body"><?php echo wp_kses_post($notesHtml); ?></div>
            </div>

            <details class="es-updater-token-box es-maint-details" <?php echo $tokenOpen ? 'open' : ''; ?>>
                <summary class="es-updater-token-box__head">
                    <span class="es-maint-details__title">
                        <span class="dashicons dashicons-lock" aria-hidden="true"></span>
                        <?php esc_html_e('اتصال به مخزن خصوصی GitHub (توکن دسترسی)', 'erfansanat'); ?>
                    </span>
                    <span id="es-updater-token-status" class="es-updater-token-status <?php echo $hasToken ? 'is-set' : 'is-empty'; ?>">
                        <?php
                        if (!empty($upd['token_via_constant'])) {
                            esc_html_e('تنظیم‌شده از طریق wp-config.php (ES_GITHUB_UPDATE_TOKEN)', 'erfansanat');
                        } elseif ($hasToken) {
                            echo esc_html(sprintf(__('ذخیره‌شده (%s)', 'erfansanat'), (string) $upd['masked_token']));
                        } else {
                            esc_html_e('تنظیم نشده', 'erfansanat');
                        }
                        ?>
                    </span>
                </summary>

                <div class="es-maint-details__body">
                    <p class="es-updater-token-box__desc">
                        <?php esc_html_e('یک Fine-grained Personal Access Token فقط با دسترسی Contents (Read-only) روی مخزن diswebir/ese-new-theme بسازید و این‌جا وارد کنید. توکن جدا از تنظیمات قالب ذخیره می‌شود و در فایل پشتیبان JSON نمی‌آید.', 'erfansanat'); ?>
                    </p>

                    <?php if (empty($upd['token_via_constant'])) : ?>
                        <div class="es-updater-token-box__controls">
                            <label for="es-github-token-input" class="screen-reader-text"><?php esc_html_e('توکن دسترسی گیت‌هاب', 'erfansanat'); ?></label>
                            <input
                                type="password"
                                id="es-github-token-input"
                                class="regular-text es-input--ltr es-maint-input"
                                dir="ltr"
                                value=""
                                autocomplete="new-password"
                                placeholder="<?php echo esc_attr($hasToken ? (string) $upd['masked_token'] : 'github_pat_...'); ?>"
                            />
                            <button type="button" id="es-btn-save-github-token" class="button es-maint-btn es-maint-btn--dark">
                                <span class="dashicons dashicons-yes" aria-hidden="true"></span>
                                <span><?php esc_html_e('ذخیره و بررسی اتصال', 'erfansanat'); ?></span>
                            </button>
                            <button type="button" id="es-btn-delete-github-token" class="button es-maint-btn es-maint-btn--text-danger <?php echo $hasToken ? '' : 'is-hidden'; ?>">
                                <?php esc_html_e('حذف توکن', 'erfansanat'); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </details>

        </section>
        <?php
    }

    /**
     * Handle AJAX request to seed or rebuild default Mega Menu & Topbar menus.
     */
    public function handleAjaxSeedMenus(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $mode      = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'create_or_sync';
        $overwrite = ($mode === 'rebuild');

        if (!class_exists('\ErfanSanat\Theme\Navigation\MenuSeeder')) {
            wp_send_json_error(['message' => __('ماژول MenuSeeder یافت نشد.', 'erfansanat')], 500);
            return;
        }

        $result = \ErfanSanat\Theme\Navigation\MenuSeeder::seedDefaultMenus($overwrite, true);

        wp_send_json_success([
            'message' => $overwrite
                ? __('ساختار پیش‌فرض مگامنوها با موفقیت بازسازی و به جایگاه‌های هدر متصل شد.', 'erfansanat')
                : __('فهرست مگامنو ساخته / همگام‌سازی شد و حالت داینامیک فعال گردید.', 'erfansanat'),
            'result'  => $result,
        ]);
    }

    /**
     * Render live WordPress nav menu locations status cards inside menus_mega -> menu_locations.
     */
    protected function renderMenuLocationsStatusBox(): void {
        if (!class_exists('\ErfanSanat\Theme\Navigation\MenuSeeder')) {
            return;
        }
        $locations = \ErfanSanat\Theme\Navigation\MenuSeeder::getLocationsStatus();
        $navSource = function_exists('es_opt') ? (string) es_opt('header_nav_source', 'mega_catalog') : 'mega_catalog';
        $isDynamic = ($navSource === 'wp_menu');
        ?>
        <div class="es-menu-locations-wrap" style="margin-bottom: 18px;">
            <div class="es-menu-source-banner <?php echo $isDynamic ? 'is-dynamic' : 'is-static'; ?>">
                <div>
                    <strong>
                        <?php echo $isDynamic
                            ? esc_html__('وضعیت فعلی هدر: فهرست داینامیک وردپرس فعال است', 'erfansanat')
                            : esc_html__('وضعیت فعلی هدر: مگامنوی استاتیک قالب فعال است', 'erfansanat'); ?>
                    </strong>
                    <span>
                        <?php echo $isDynamic
                            ? esc_html__('منوی دسکتاپ و موبایل مستقیماً از بخش «نمایش ← فهرست‌ها» خوانده می‌شوند.', 'erfansanat')
                            : esc_html__('برای استفاده از فهرست‌های وردپرس، از زیرتب «ساخت و همگام‌سازی خودکار» دکمه راه‌اندازی را بزنید یا از تب هدر گزینه منبع ناوبری را روی فهرست وردپرس بگذارید.', 'erfansanat'); ?>
                    </span>
                </div>
                <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>" class="button button-secondary" target="_blank" rel="noopener">
                    <span class="dashicons dashicons-external" style="vertical-align: middle; margin-left: 4px;"></span>
                    <?php esc_html_e('مدیریت فهرست‌های وردپرس', 'erfansanat'); ?>
                </a>
            </div>

            <div class="es-menu-locations-grid">
                <?php foreach ($locations as $loc) : ?>
                    <div class="es-menu-loc-card <?php echo !empty($loc['assigned']) ? 'is-assigned' : 'is-unassigned'; ?>">
                        <div class="es-menu-loc-card__head">
                            <span class="es-menu-loc-card__dot"></span>
                            <strong><?php echo esc_html($loc['label']); ?></strong>
                            <code><?php echo esc_html($loc['key']); ?></code>
                        </div>
                        <div class="es-menu-loc-card__meta">
                            <?php if (!empty($loc['assigned'])) : ?>
                                <span><?php echo esc_html(sprintf(__('فهرست متصل: %s (%d آیتم)', 'erfansanat'), $loc['menu_name'], (int) $loc['item_count'])); ?></span>
                            <?php else : ?>
                                <span><?php esc_html_e('فهرستی به این جایگاه متصل نیست (از همگام‌سازی یا پیش‌فرض استفاده می‌شود)', 'erfansanat'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="es-menu-loc-card__actions">
                            <a href="<?php echo esc_url($loc['edit_url']); ?>" class="button button-small" target="_blank" rel="noopener">
                                <?php echo !empty($loc['assigned']) ? esc_html__('ویرایش آیتم‌ها', 'erfansanat') : esc_html__('تخصیص فهرست', 'erfansanat'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render rich 1-click Seeder & Guide cards inside menus_mega -> menu_seeder_tools.
     */
    protected function renderMenusMegaSeederPanel(): void {
        ?>
        <div class="es-tools-grid">
            <div class="es-tool-card es-tool-card--export">
                <div class="es-tool-card__header">
                    <div class="es-tool-card__icon es-tool-card__icon--emerald">
                        <span class="dashicons dashicons-plus-alt"></span>
                    </div>
                    <div>
                        <h4 class="es-tool-card__title"><?php esc_html_e('ساخت / همگام‌سازی خودکار مگامنو', 'erfansanat'); ?></h4>
                        <span class="es-tool-card__badge"><?php esc_html_e('غیرمخرب (ایمن)', 'erfansanat'); ?></span>
                    </div>
                </div>
                <p class="es-tool-card__desc">
                    <?php esc_html_e('یک فهرست تمیز و استاندارد شامل ۴ مگامنو (محصولات تب‌دار، پروژه‌ها بر اساس سازه/شهر، خدمات و کارت‌های درباره شرکت) به همراه منوی نوار بالا ساخته، به جایگاه‌ها متصل و حالت داینامیک را فعال می‌کند. فهرست‌های قدیمی شما دست‌نخورده باقی می‌مانند.', 'erfansanat'); ?>
                </p>
                <div class="es-tool-card__action">
                    <button type="button" id="es-btn-seed-menus" class="button es-tool-btn es-tool-btn--emerald">
                        <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                        <span><?php esc_html_e('ساخت و فعال‌سازی فهرست مگامنو', 'erfansanat'); ?></span>
                    </button>
                </div>
            </div>

            <div class="es-tool-card es-tool-card--danger">
                <div class="es-tool-card__header">
                    <div class="es-tool-card__icon es-tool-card__icon--danger">
                        <span class="dashicons dashicons-image-rotate"></span>
                    </div>
                    <div>
                        <h4 class="es-tool-card__title"><?php esc_html_e('بازسازی کامل ساختار پیش‌فرض مگامنو', 'erfansanat'); ?></h4>
                        <span class="es-tool-card__badge es-tool-card__badge--danger"><?php esc_html_e('بازنشانی فهرست اصلی', 'erfansanat'); ?></span>
                    </div>
                </div>
                <p class="es-tool-card__desc">
                    <?php esc_html_e('چنانچه فهرست «مگامنوی اصلی عرفان صنعت» را تغییر داده‌اید و می‌خواهید تمام آیتم‌ها، زیرمنوها و تنظیمات مگامنوی آن به ساختار استاندارد کارخانه برگردد، از این گزینه استفاده کنید.', 'erfansanat'); ?>
                </p>
                <div class="es-tool-card__action">
                    <button type="button" id="es-btn-rebuild-menus" class="button es-tool-btn es-tool-btn--danger">
                        <span class="dashicons dashicons-update" aria-hidden="true"></span>
                        <span><?php esc_html_e('بازسازی ساختار استاندارد مگامنو', 'erfansanat'); ?></span>
                    </button>
                </div>
            </div>

            <div class="es-tool-card es-tool-card--info">
                <div class="es-tool-card__header">
                    <div class="es-tool-card__icon es-tool-card__icon--slate">
                        <span class="dashicons dashicons-editor-help"></span>
                    </div>
                    <div>
                        <h4 class="es-tool-card__title"><?php esc_html_e('راهنمای ویرایش در فهرست‌های وردپرس', 'erfansanat'); ?></h4>
                        <span class="es-tool-card__badge es-tool-card__badge--slate"><?php esc_html_e('۳ گام ساده', 'erfansanat'); ?></span>
                    </div>
                </div>
                <p class="es-tool-card__desc">
                    <?php esc_html_e('۱. به «نمایش ← فهرست‌ها» بروید و فهرست «مگامنوی اصلی عرفان صنعت» را باز کنید. ۲. روی هر سرمنو (سطح اول) باکس «تنظیمات مگامنو و آیکون عرفان صنعت» را باز کرده و چیدمان (تب‌دار، سازمانی، کشویی یا خودکار از دسته‌بندی‌ها) را انتخاب کنید. ۳. برای تب‌های سطح دوم، آیکون و عنوان کوتاه موبایل تعیین کنید و ذخیره بزنید.', 'erfansanat'); ?>
                </p>
                <div class="es-tool-card__action">
                    <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>" class="button es-tool-btn es-tool-btn--blue" target="_blank" rel="noopener">
                        <span class="dashicons dashicons-menu-alt" aria-hidden="true"></span>
                        <span><?php esc_html_e('ورود به بخش فهرست‌های وردپرس', 'erfansanat'); ?></span>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render a single font card for the Font Studio library grid.
     *
     * @param array<string, mixed> $font
     */
    protected function renderFontCard(array $font): string {
        $slug      = (string) ($font['slug'] ?? '');
        $label     = (string) ($font['label'] ?? $slug);
        $family    = (string) ($font['family'] ?? '');
        $mode      = (string) ($font['mode'] ?? 'variable');
        $isBuiltin = !empty($font['builtin']);
        $files     = isset($font['files']) && is_array($font['files']) ? $font['files'] : [];

        $previewFamily = $family === 'system'
            ? '-apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif'
            : '"' . $family . '", "Vazirmatn", Tahoma, sans-serif';

        $modeLabel = match ($mode) {
            'variable' => __('فونت متغیر (100–900)', 'erfansanat'),
            'static'   => __('چندوزنی مجزا', 'erfansanat'),
            default    => __('سیستمی', 'erfansanat'),
        };

        ob_start();
        ?>
        <div class="es-font-card" data-font-slug="<?php echo esc_attr($slug); ?>">
            <div class="es-font-card__head">
                <div>
                    <h4 class="es-font-card__title"><?php echo esc_html($label); ?></h4>
                    <span class="es-font-card__family"><?php echo esc_html($family); ?></span>
                </div>
                <span class="es-font-card__badge <?php echo $isBuiltin ? '' : 'es-font-card__badge--custom'; ?>">
                    <?php echo $isBuiltin ? esc_html__('فونت توکار قالب', 'erfansanat') : esc_html__('فونت سفارشی', 'erfansanat'); ?>
                </span>
            </div>

            <div class="es-font-preview-box" style="font-family: <?php echo esc_attr($previewFamily); ?>;">
                <div>شرکت دانش‌بنیان عرفان صنعت اصفهان — ۱۲۳۴۵۶۷۸۹۰</div>
                <div class="es-font-preview-box__en">Erfan Sanat Urban Lighting — 0123456789</div>
            </div>

            <div class="es-font-card__meta">
                <span class="es-font-weight-pill"><?php echo esc_html($modeLabel); ?></span>
                <?php if (!$isBuiltin && !empty($files)): ?>
                    <?php foreach (array_keys($files) as $wKey): ?>
                        <span class="es-font-weight-pill"><?php echo esc_html((string) $wKey); ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (!$isBuiltin): ?>
                <div class="es-font-card__actions">
                    <button type="button" class="button button-small button-link-delete es-btn-delete-custom-font" data-slug="<?php echo esc_attr($slug); ?>" data-family="<?php echo esc_attr($family); ?>">
                        <span class="dashicons dashicons-trash" style="vertical-align:middle;"></span>
                        <?php esc_html_e('حذف فونت', 'erfansanat'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return trim((string) ob_get_clean());
    }

    /**
     * Render the Font Studio library & custom uploader panel inside typography -> font_library.
     *
     * @param array<string, mixed> $storedOptions
     */
    protected function renderFontLibraryPanel(array $storedOptions): void {
        $availableFonts = class_exists('\ErfanSanat\Theme\Core\FontManager')
            ? \ErfanSanat\Theme\Core\FontManager::getAvailableFonts($storedOptions)
            : [];
        $staticWeights = class_exists('\ErfanSanat\Theme\Core\FontManager')
            ? \ErfanSanat\Theme\Core\FontManager::STATIC_WEIGHTS
            : [];
        ?>
        <div class="es-font-studio">
            <div class="es-font-library-grid">
                <?php foreach ($availableFonts as $font): ?>
                    <?php echo $this->renderFontCard($font); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endforeach; ?>
            </div>

            <div class="es-font-upload-form">
                <h4 class="es-font-upload-form__title">
                    <span class="dashicons dashicons-plus-alt"></span>
                    <?php esc_html_e('افزودن و آپلود فونت جدید در پوشه قالب (assets/fonts/custom/)', 'erfansanat'); ?>
                </h4>
                <p class="es-panel__desc" style="margin:0;">
                    <?php esc_html_e('فایل‌های فونت با فرمت‌های استاندارد WOFF2 (پیشنهادی)، WOFF، TTF یا OTF مستقیماً درون پوشه قالب ذخیره می‌شوند تا با انتقال قالب روی هر هاست یا دامنه‌ای بدون نیاز به تنظیمات مجدد کار کنند.', 'erfansanat'); ?>
                </p>

                <div class="es-font-upload-row">
                    <div>
                        <label for="es-font-upload-label" style="display:block;font-weight:700;margin-bottom:4px;">
                            <?php esc_html_e('نام نمایشی فونت (فارسی)', 'erfansanat'); ?>
                        </label>
                        <input type="text" id="es-font-upload-label" class="es-input" placeholder="مثلاً: ایران‌سنس ایکس" />
                    </div>
                    <div>
                        <label for="es-font-upload-family" style="display:block;font-weight:700;margin-bottom:4px;">
                            <?php esc_html_e('نام خانواده فونت در CSS (انگلیسی)', 'erfansanat'); ?>
                        </label>
                        <input type="text" id="es-font-upload-family" class="es-input es-input--ltr" dir="ltr" placeholder="e.g. IRANSansX" />
                    </div>
                </div>

                <div>
                    <span style="display:block;font-weight:700;margin-bottom:6px;"><?php esc_html_e('ساختار فایل‌های فونت:', 'erfansanat'); ?></span>
                    <div class="es-font-mode-switch">
                        <label class="es-font-mode-option">
                            <input type="radio" name="es_font_upload_mode" value="variable" checked="checked" />
                            <span><?php esc_html_e('فونت متغیر تک‌فایلی (Variable Font — پوشش تمام وزن‌ها ۱۰۰ تا ۹۰۰)', 'erfansanat'); ?></span>
                        </label>
                        <label class="es-font-mode-option">
                            <input type="radio" name="es_font_upload_mode" value="static" />
                            <span><?php esc_html_e('فونت چندوزنی مجزا (آپلود فایل جداگانه برای هر وزن)', 'erfansanat'); ?></span>
                        </label>
                    </div>
                </div>

                <div class="es-font-mode-panel--variable">
                    <div class="es-font-weight-slot">
                        <div class="es-font-weight-slot__title"><?php esc_html_e('فایل فونت متغیر (100–900)', 'erfansanat'); ?></div>
                        <div class="es-font-file-input-row">
                            <label for="es-font-variable-woff2">WOFF2</label>
                            <input type="file" id="es-font-variable-woff2" name="font_files[variable][woff2]" accept=".woff2" />
                        </div>
                        <div class="es-font-file-input-row">
                            <label for="es-font-variable-woff">WOFF</label>
                            <input type="file" id="es-font-variable-woff" name="font_files[variable][woff]" accept=".woff" />
                        </div>
                        <div class="es-font-file-input-row">
                            <label for="es-font-variable-ttf">TTF</label>
                            <input type="file" id="es-font-variable-ttf" name="font_files[variable][ttf]" accept=".ttf" />
                        </div>
                        <div class="es-font-file-input-row">
                            <label for="es-font-variable-otf">OTF</label>
                            <input type="file" id="es-font-variable-otf" name="font_files[variable][otf]" accept=".otf" />
                        </div>
                    </div>
                </div>

                <div class="es-font-mode-panel--static" style="display:none;">
                    <div class="es-font-weight-grid">
                        <?php foreach ($staticWeights as $wKey => $wLabel): ?>
                            <div class="es-font-weight-slot">
                                <div class="es-font-weight-slot__title"><?php echo esc_html($wLabel); ?></div>
                                <div class="es-font-file-input-row">
                                    <label for="es-font-<?php echo esc_attr($wKey); ?>-woff2">WOFF2</label>
                                    <input type="file" id="es-font-<?php echo esc_attr($wKey); ?>-woff2" name="font_files[<?php echo esc_attr($wKey); ?>][woff2]" accept=".woff2" />
                                </div>
                                <div class="es-font-file-input-row">
                                    <label for="es-font-<?php echo esc_attr($wKey); ?>-woff">WOFF</label>
                                    <input type="file" id="es-font-<?php echo esc_attr($wKey); ?>-woff" name="font_files[<?php echo esc_attr($wKey); ?>][woff]" accept=".woff" />
                                </div>
                                <div class="es-font-file-input-row">
                                    <label for="es-font-<?php echo esc_attr($wKey); ?>-ttf">TTF</label>
                                    <input type="file" id="es-font-<?php echo esc_attr($wKey); ?>-ttf" name="font_files[<?php echo esc_attr($wKey); ?>][ttf]" accept=".ttf" />
                                </div>
                                <div class="es-font-file-input-row">
                                    <label for="es-font-<?php echo esc_attr($wKey); ?>-otf">OTF</label>
                                    <input type="file" id="es-font-<?php echo esc_attr($wKey); ?>-otf" name="font_files[<?php echo esc_attr($wKey); ?>][otf]" accept=".otf" />
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="es-font-upload-footer">
                    <button type="button" id="es-btn-upload-custom-font" class="button button-primary es-tool-btn es-tool-btn--emerald">
                        <span class="dashicons dashicons-upload" aria-hidden="true"></span>
                        <span class="es-upload-btn-label"><?php esc_html_e('آپلود و ذخیره فونت در پوشه قالب', 'erfansanat'); ?></span>
                    </button>
                    <span id="es-font-upload-status" class="es-font-upload-status"></span>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler: Upload and register a custom font inside assets/fonts/custom/.
     */
    public function handleAjaxUploadCustomFont(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        if (!class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            wp_send_json_error(['message' => __('ماژول FontManager در دسترس نیست.', 'erfansanat')], 500);
            return;
        }

        $result = \ErfanSanat\Theme\Core\FontManager::handleFontUpload(wp_unslash($_POST), $_FILES);
        if (empty($result['success']) || empty($result['font'])) {
            wp_send_json_error(['message' => $result['message'] ?? __('خطا در آپلود فونت.', 'erfansanat')], 400);
            return;
        }

        $font = $result['font'];
        wp_send_json_success([
            'message'       => $result['message'],
            'font'          => $font,
            'card_html'     => $this->renderFontCard($font),
            'font_face_css' => \ErfanSanat\Theme\Core\FontManager::buildCustomFontFacesCss(),
        ]);
    }

    /**
     * AJAX handler: Delete a custom uploaded font from options and disk.
     */
    public function handleAjaxDeleteCustomFont(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
        if (!class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            wp_send_json_error(['message' => __('ماژول FontManager در دسترس نیست.', 'erfansanat')], 500);
            return;
        }

        $result = \ErfanSanat\Theme\Core\FontManager::deleteCustomFont($slug);
        if (empty($result['success'])) {
            wp_send_json_error(['message' => $result['message'] ?? __('خطا در حذف فونت.', 'erfansanat')], 400);
            return;
        }

        wp_send_json_success([
            'message' => $result['message'],
        ]);
    }
}
