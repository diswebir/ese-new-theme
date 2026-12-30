<?php
/**
 * «عرفان صنعت › نقشه زبان‌ها» admin screen (#33), the approved v2 mockup design.
 *
 * The server renders the accessible shell (table, filters, dialogs); admin-lang-map.js
 * fills rows through es_lm_list. CSS/JS load on this screen only.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

use ErfanSanat\Theme\Admin\ThemeOptions;

defined('ABSPATH') || exit;

class AdminPage {

    public const SLUG   = 'es-lang-map';
    public const HANDLE = 'es-admin-lang-map';

    public static function init(): void {
        $self = new self();
        add_action('admin_menu', [$self, 'registerMenu'], 20);
        add_action('admin_enqueue_scripts', [$self, 'enqueue']);
    }

    public function registerMenu(): void {
        add_submenu_page(
            ThemeOptions::MENU_SLUG,
            __('نقشه زبان‌ها', 'erfansanat'),
            __('نقشه زبان‌ها', 'erfansanat'),
            'manage_options',
            self::SLUG,
            [$this, 'render']
        );
    }

    public function enqueue(string $hook): void {
        if (!str_ends_with($hook, '_page_' . self::SLUG)) {
            return;
        }
        $ver = defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '1';
        $css = ThemeOptions::resolveAdminAsset('assets/css/admin-lang-map.css', $ver);
        $js  = ThemeOptions::resolveAdminAsset('assets/js/admin-lang-map.js', $ver);
        wp_enqueue_style(self::HANDLE, $css['uri'], [], $css['ver']);
        wp_enqueue_script(self::HANDLE, $js['uri'], [], $js['ver'], true);
        wp_localize_script(self::HANDLE, 'esLangMap', self::clientConfig());
        add_action('admin_head', [self::class, 'printFontPreload']);
    }

    /**
     * The Vazirmatn arabic subset the screen's text uses, preloaded so it is usually ready
     * before first paint (B2-6). The CSS loads it with font-display:optional over a
     * metric-matched fallback, so a late font never reflows the screen.
     */
    public static function fontPreloadTag(): string {
        return '<link rel="preload" href="' . esc_url(get_theme_file_uri('assets/fonts/vazirmatn-arabic.woff2')) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    }

    public static function printFontPreload(): void {
        echo self::fontPreloadTag(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URL escaped in fontPreloadTag()
    }

    /**
     * @return array<string, mixed>
     */
    public static function clientConfig(): array {
        $bases = [];
        foreach (Settings::LANGS as $lang) {
            $parts        = Settings::baseParts($lang);
            $bases[$lang] = [
                'url'    => Settings::base($lang),
                'host'   => $parts['host'] . ($parts['port'] ? ':' . $parts['port'] : ''),
                'scheme' => $parts['scheme'],
                'path'   => $parts['path'],
            ];
        }
        return [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce(AjaxController::NONCE),
            'exportUrl'   => add_query_arg(['action' => 'es_lm_export', '_wpnonce' => wp_create_nonce(AjaxController::NONCE)], admin_url('admin-post.php')),
            'settingsUrl' => admin_url('admin.php?page=es-options&tab=seo_scripts'),
            'home'        => self::origin(home_url('/')),
            'enabled'     => Settings::mapEnabled(),
            'bases'       => $bases,
            'flags'       => ['fa' => Settings::flag('fa'), 'en' => Settings::flag('en'), 'ar' => Settings::flag('ar')],
            'types'       => RowRepository::typeLabels(),
            'typesPlural' => RowRepository::typeLabelsPlural(),
            'natives'     => ['fa' => __('فارسی', 'erfansanat'), 'en' => 'English', 'ar' => __('العربية', 'erfansanat')],
            'strings'     => self::strings(),
        ];
    }

    /**
     * scheme://host[:port] of a URL: the JS shows only the path of URLs on this origin.
     */
    private static function origin(string $url): string {
        $p = wp_parse_url($url);
        if (!is_array($p) || empty($p['host'])) {
            return '';
        }
        return strtolower((string) ($p['scheme'] ?? 'https')) . '://' . strtolower((string) $p['host']) . (isset($p['port']) ? ':' . (int) $p['port'] : '');
    }

    /**
     * Every UI string the admin JS shows, translated here (placeholders %1$s, %2$s …).
     *
     * @return array<string, string>
     */
    public static function strings(): array {
        return [
            'all'            => __('همه', 'erfansanat'),
            'allStatuses'    => __('همه وضعیت‌ها', 'erfansanat'),
            'stOk'           => __('کامل', 'erfansanat'),
            'stMiss'         => __('ناقص', 'erfansanat'),
            'stBad'          => __('خراب', 'erfansanat'),
            'stUnk'          => __('بررسی‌نشده', 'erfansanat'),
            /* translators: short chip in a link cell: HTTP status 200, the link answered OK. Keep it short. */
            'chipOk'         => _x('۲۰۰', 'link status chip: HTTP 200 OK', 'erfansanat'),
            'chipRedirect'   => __('ریدایرکت', 'erfansanat'),
            'chipBroken'     => __('خراب', 'erfansanat'),
            'chipUnk'        => __('بررسی‌نشده', 'erfansanat'),
            'saved'          => __('ذخیره شد', 'erfansanat'),
            'faName'         => __('فارسی', 'erfansanat'),
            'enName'         => __('انگلیسی', 'erfansanat'),
            'arName'         => __('عربی', 'erfansanat'),
            /* translators: text of the button in an empty link cell; the plus sign is decorative. */
            'addLink'        => _x('+ افزودن لینک', 'empty link cell button', 'erfansanat'),
            /* translators: 1: language name in Persian (e.g. انگلیسی), 2: Persian page title. Accessible name of the empty-cell button. */
            'addLinkFor'     => __('افزودن لینک %1$s برای %2$s', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: the saved URL. Accessible name of a link cell. */
            'editLink'       => __('ویرایش لینک %1$s: %2$s', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title. Label of the inline URL editor. */
            'linkFor'        => __('لینک %1$s برای %2$s', 'erfansanat'),
            /* translators: %s: Persian page title. Accessible name of the row checkbox. */
            'select'         => __('انتخاب %s', 'erfansanat'),
            /* translators: %s: row status word (کامل / ناقص / خراب / بررسی‌نشده). */
            'status'         => __('وضعیت: %s', 'erfansanat'),
            'checking'       => __('در حال بررسی', 'erfansanat'),
            'enterSave'      => __('ذخیره', 'erfansanat'),
            'escCancel'      => __('لغو', 'erfansanat'),
            'emptyRemoves'   => __('خالی بگذارید و Enter بزنید تا لینک حذف شود', 'erfansanat'),
            'urlLooksOk'     => __('آدرس درست است', 'erfansanat'),
            /* translators: %s: example URL, e.g. https://example.com/en/… */
            'errFull'        => __('آدرس کامل لازم است؛ مثل %s', 'erfansanat'),
            /* translators: %s: expected URL scheme, e.g. https:// */
            'errScheme'      => __('آدرس باید با %s شروع شود.', 'erfansanat'),
            /* translators: %s: expected host name of that language home. */
            'errHost'        => __('دامنه باید %s باشد.', 'erfansanat'),
            /* translators: 1: expected path prefix, e.g. /en/, 2: language name in Persian. */
            'errPrefix'      => __('مسیر باید با %1$s شروع شود؛ این خانه %2$s است.', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title. */
            'savedToast'     => __('لینک %1$s «%2$s» ذخیره شد', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title. */
            'removedToast'   => __('لینک %1$s «%2$s» حذف شد', 'erfansanat'),
            'undo'           => __('بازگردانی', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title, 3: error message from the server, 4: the URL the user entered. */
            'saveFailedRow'  => __('ذخیره لینک %1$s «%2$s» ناموفق بود: %3$s — مقدار شما: %4$s', 'erfansanat'),
            'reEdit'         => __('ویرایش دوباره', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title. */
            'savingCell'     => __('لینک %1$s «%2$s» در حال ذخیره است؛ کمی صبر کنید.', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: Persian page title, 3: the URL the user entered. */
            'editGone'       => __('ویرایش لینک %1$s «%2$s» بسته شد، چون این ردیف دیگر در فهرست نیست. مقدار شما: %3$s', 'erfansanat'),
            'undone'         => __('تغییر برگردانده شد', 'erfansanat'),
            /* translators: %s: error message returned by the server. */
            'error'          => __('خطا: %s', 'erfansanat'),
            'netError'       => __('ارتباط با سرور برقرار نشد. دوباره تلاش کنید.', 'erfansanat'),
            'saveMaybe'      => __('ارتباط با سرور به‌موقع پاسخ نداد؛ شاید ذخیره انجام شده باشد. فهرست دوباره بارگذاری شد؛ پیش از تلاش دوباره، مقدار را بررسی کنید.', 'erfansanat'),
            /* translators: %s: relative time of the last check, e.g. «۵ دقیقه پیش». */
            'tipOk'          => __('پاسخ ۲۰۰؛ صفحه سالم است. آخرین بررسی: %s', 'erfansanat'),
            /* translators: 1: HTTP status code (or —), 2: language name in its own script, e.g. English. */
            'tipBroken'      => __('صفحه در دسترس نیست (کد %1$s). سوییچر به‌جای آن صفحه اصلی %2$s را نشان می‌دهد.', 'erfansanat'),
            /* translators: 1: HTTP redirect status code, 2: final URL after the redirect. */
            'tipRedirect'    => __('ریدایرکت %1$s به %2$s؛ آدرس نهایی را جایگزین کنید.', 'erfansanat'),
            'tipUnk'         => __('هنوز بررسی نشده. «بررسی لینک‌ها» را بزنید.', 'erfansanat'),
            'useFinal'       => __('جایگزینی با آدرس نهایی', 'erfansanat'),
            /* translators: 1: number of healthy links, 2: number of possible links (rows × 2). */
            'covText'        => __('%1$s از %2$s لینک انگلیسی و عربی ثبت شده و سالم است.', 'erfansanat'),
            /* translators: %s: coverage percentage. */
            'covAria'        => __('پوشش کل %s', 'erfansanat'),
            /* translators: 1: pages with a link in this language, 2: all pages. */
            'langBarCount'   => __('%1$s از %2$s صفحه', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: healthy, 3: unchecked, 4: broken, 5: empty (counts of pages). */
            'langBarAria'    => __('%1$s: %2$s سالم، %3$s بررسی‌نشده، %4$s خراب، %5$s خالی', 'erfansanat'),
            'legendOk'       => __('سالم', 'erfansanat'),
            'legendUnk'      => __('بررسی‌نشده', 'erfansanat'),
            'legendBad'      => __('خراب', 'erfansanat'),
            'legendEmpty'    => __('خالی', 'erfansanat'),
            /* translators: %s: number of suggestions with a slug similarity above 90 percent. */
            'acceptHigh'     => __('پذیرش %s مورد بالای ۹۰٪', 'erfansanat'),
            'lastCheckNever' => __('هنوز بررسی نشده', 'erfansanat'),
            /* translators: %s: relative time, e.g. «۲ ساعت پیش». */
            'lastCheckAgo'   => __('آخرین بررسی لینک‌ها، %s', 'erfansanat'),
            /* translators: %s: number of selected rows. */
            'selected'       => __('%s ردیف انتخاب شد', 'erfansanat'),
            /* translators: 1: first row number, 2: last row number, 3: total rows. */
            'showing'        => __('نمایش %1$s تا %2$s از %3$s ردیف', 'erfansanat'),
            'pagePrev'       => __('صفحه قبل', 'erfansanat'),
            'pageNext'       => __('صفحه بعد', 'erfansanat'),
            /* translators: %s: page number in the pagination. */
            'pageN'          => __('صفحه %s', 'erfansanat'),
            /* translators: %s: the search text the user typed. */
            'emptySearch'    => __('برای «%s» چیزی پیدا نشد. املای عبارت یا فیلتر وضعیت را بررسی کنید.', 'erfansanat'),
            'emptyFilter'    => __('با این ترکیب نوع و وضعیت ردیفی وجود ندارد.', 'erfansanat'),
            'checkBtn'       => __('بررسی لینک‌ها', 'erfansanat'),
            'checkingBtn'    => __('در حال بررسی…', 'erfansanat'),
            /* translators: 1: links checked so far, 2: links to check. */
            'progress'       => __('%1$s از %2$s لینک', 'erfansanat'),
            /* translators: 1: healthy links, 2: broken or redirected links. */
            'checkDone'      => __('بررسی تمام شد: %1$s سالم، %2$s خراب یا ریدایرکت', 'erfansanat'),
            /* translators: 1: links checked, 2: links that were queued. */
            'checkStopped'   => __('بررسی متوقف شد: %1$s از %2$s لینک بررسی شد', 'erfansanat'),
            'nothingToCheck' => __('لینکی برای بررسی نیست', 'erfansanat'),
            /* translators: %s: language name in its own script, e.g. English (whose sitemap gave the suggestion). */
            'sugTip'         => __('شباهت نامک با سایت‌مپ %s', 'erfansanat'),
            /* translators: 1: language name in Persian, 2: suggested URL. */
            'sugAria'        => __('افزودن لینک %1$s؛ پیشنهاد: %2$s', 'erfansanat'),
            'accept'         => __('پذیرش', 'erfansanat'),
            /* translators: 1: suggested URL, 2: slug similarity as a percentage */
            'acceptAriaPct'  => __('پذیرش پیشنهاد %1$s (شباهت نامک %2$s)', 'erfansanat'),
            'dismissAria'    => __('رد پیشنهاد', 'erfansanat'),
            'sugDismissed'   => __('پیشنهاد رد شد', 'erfansanat'),
            /* translators: %s: number of accepted suggestions. */
            'sugAcceptedN'   => __('%s پیشنهاد پذیرفته شد', 'erfansanat'),
            /* translators: %s: number of rows whose links were cleared. */
            'cleared'        => __('لینک‌های %s ردیف پاک شد', 'erfansanat'),
            /* translators: %s: number of rejected items. */
            'rejectedN'      => __('%s مورد رد شد (دسترسی یا آدرس نامعتبر)', 'erfansanat'),
            'exported'       => __('فایل CSV ساخته شد', 'erfansanat'),
            'drUrls'         => __('آدرس در سه زبان', 'erfansanat'),
            'drHreflang'     => __('پیش‌نمایش hreflang در head این صفحه', 'erfansanat'),
            'drHistory'      => __('تاریخچه بررسی', 'erfansanat'),
            /* translators: %s: WordPress post or term id */
            'drId'           => __('شناسه %s', 'erfansanat'),
            /* translators: %s: date and time of the last edit */
            'drModified'     => __('آخرین ویرایش: %s', 'erfansanat'),
            /* translators: %s: language name in Persian, e.g. انگلیسی */
            'copyAria'       => __('کپی آدرس %s', 'erfansanat'),
            /* translators: %s: language name in Persian, e.g. انگلیسی */
            'editAria'       => __('ویرایش لینک %s', 'erfansanat'),
            'copied'         => __('آدرس کپی شد', 'erfansanat'),
            'copyFailed'     => __('کپی انجام نشد', 'erfansanat'),
            'closeMsg'       => __('بستن پیام', 'erfansanat'),
            /* translators: reason in the hreflang preview comment for a language that has no stored link. */
            'hlNoLink'       => __('بدون لینک', 'erfansanat'),
            'impEmpty'       => _x('خالی', 'empty current value in the CSV import diff', 'erfansanat'),
            'notSet'         => __('ثبت نشده', 'erfansanat'),
            'noLink'         => __('ثبت نشده؛ سوییچر صفحه اصلی این زبان را نشان می‌دهد', 'erfansanat'),
            'noHistory'      => __('هنوز بررسی نشده است.', 'erfansanat'),
            'hreflangNone'   => __('برای این صفحه تگ hreflang چاپ نمی‌شود (هیچ لینک سالمی نیست).', 'erfansanat'),
            'impReading'     => __('در حال خواندن فایل…', 'erfansanat'),
            /* translators: 1: new links, 2: changed links, 3: invalid rows, 4: unchanged rows in the CSV. */
            'impSummary'     => __('%1$s جدید، %2$s تغییر، %3$s نامعتبر، %4$s بدون تغییر', 'erfansanat'),
            /* translators: %s: number of changes to apply. */
            'impApply'       => __('اعمال %s تغییر', 'erfansanat'),
            /* translators: 1: links applied, 2: links rejected. */
            'impApplied'     => __('%1$s لینک اعمال شد، %2$s رد شد', 'erfansanat'),
            'impNew'         => __('جدید', 'erfansanat'),
            'impFilter'      => __('فیلتر تغییرها', 'erfansanat'),
            'impThPage'      => __('صفحه فارسی', 'erfansanat'),
            'impThLang'      => __('زبان', 'erfansanat'),
            'impThOld'       => __('فعلی', 'erfansanat'),
            'impThNew'       => __('تازه', 'erfansanat'),
            'impThResult'    => __('نتیجه', 'erfansanat'),
            'impChg'         => __('تغییر', 'erfansanat'),
            'impBad'         => __('نامعتبر', 'erfansanat'),
            'impSame'        => __('بدون تغییر', 'erfansanat'),
            'impNoChanges'   => __('تغییری برای اعمال نیست.', 'erfansanat'),
        ];
    }

    public function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('اجازه دسترسی به این صفحه را ندارید.', 'erfansanat'));
        }
        $enabled = Settings::mapEnabled();
        ?>
<div class="wrap es-lm" dir="rtl">
<svg width="0" height="0" class="es-lm-sprite" aria-hidden="true" focusable="false"><defs>
<?php echo Flags::spriteDefs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG built from constants ?>
<?php echo self::iconDefs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG built from constants ?>
</defs></svg>
<div class="es-lm-body">
<div class="es-lm-crumb"><?php esc_html_e('عرفان صنعت', 'erfansanat'); ?> <svg aria-hidden="true"><use href="#es-lm-i-chev-l"/></svg> <?php esc_html_e('نقشه زبان‌ها', 'erfansanat'); ?></div>
<div class="es-lm-head">
    <div>
        <h1><?php esc_html_e('نقشه زبان‌ها', 'erfansanat'); ?></h1>
        <p><?php esc_html_e('هر صفحه سایت فارسی را به همان صفحه در سایت انگلیسی و عربی وصل کنید. سوییچر زبان هدر و تگ‌های hreflang فقط از همین جدول ساخته می‌شوند.', 'erfansanat'); ?></p>
    </div>
    <div class="es-lm-acts">
        <button class="es-lm-btn" type="button" id="btnImport" aria-haspopup="dialog"><svg aria-hidden="true"><use href="#es-lm-i-up"/></svg><?php esc_html_e('ورود از CSV', 'erfansanat'); ?></button>
        <button class="es-lm-btn" type="button" id="btnExport"><svg aria-hidden="true"><use href="#es-lm-i-down"/></svg><?php esc_html_e('خروجی CSV', 'erfansanat'); ?></button>
        <button class="es-lm-btn es-lm-btn--primary" type="button" id="btnCheck"><svg aria-hidden="true"><use href="#es-lm-i-refresh"/></svg><span><?php esc_html_e('بررسی لینک‌ها', 'erfansanat'); ?></span></button>
    </div>
</div>
<?php if (!$enabled) : ?>
<div class="es-lm-note" role="note"><svg aria-hidden="true"><use href="#es-lm-i-info"/></svg><span><?php esc_html_e('نقشه زبان‌ها هنوز روشن نیست: داده‌ها ذخیره می‌شوند ولی سوییچر و hreflang تا روشن کردن آن در «تنظیمات سئو» فعال نمی‌شوند.', 'erfansanat'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=es-options&tab=seo_scripts')); ?>"><?php esc_html_e('رفتن به تنظیمات', 'erfansanat'); ?></a></span></div>
    <?php if (Settings::legacyBlockReadsBase()) : ?>
<div class="es-lm-note es-lm-note--legacy" role="note"><svg aria-hidden="true"><use href="#es-lm-i-warn"/></svg><span><?php esc_html_e('توجه: نشانی پایه انگلیسی یا عربی بیرون از مسیر /en/ و /ar/ همین سایت است؛ بلوک قدیمی hreflang هدر همین حالا لینک‌های ذخیره‌شده این جدول را (بدون بررسی سلامت) چاپ می‌کند.', 'erfansanat'); ?></span></div>
    <?php endif; ?>
<?php endif; ?>

<section class="es-lm-cov" aria-label="<?php esc_attr_e('خلاصه پوشش ترجمه', 'erfansanat'); ?>">
    <div class="es-lm-cov-ring">
        <div class="es-lm-ring" role="img" id="ringImg" aria-label="">
            <svg viewBox="0 0 104 104" aria-hidden="true"><circle class="trk" cx="52" cy="52" r="45"/><circle class="val" id="ringVal" cx="52" cy="52" r="45" stroke-dasharray="282.74" stroke-dashoffset="282.74"/></svg>
            <div class="lbl"><div><b class="tnum" id="ringPct">—</b><span><?php esc_html_e('پوشش کل', 'erfansanat'); ?></span></div></div>
        </div>
        <div>
            <h2><?php esc_html_e('پوشش ترجمه', 'erfansanat'); ?></h2>
            <p id="ringText"><?php esc_html_e('از همه خانه‌های English و العربية چند تا لینک سالم دارند.', 'erfansanat'); ?></p>
        </div>
    </div>
    <div class="es-lm-langbars" id="langBars"><?php self::langBarsSkeleton(); ?></div>
    <div class="es-lm-cov-side">
        <div class="kv"><span class="ic bad"><svg aria-hidden="true"><use href="#es-lm-i-warn"/></svg></span><span class="tx"><b class="tnum" id="kBad">—</b><?php esc_html_e('لینک خراب یا ریدایرکت', 'erfansanat'); ?></span><button class="es-lm-linkbtn danger" type="button" id="showBad"><?php esc_html_e('نمایش', 'erfansanat'); ?></button></div>
        <div class="kv"><span class="ic sug"><svg aria-hidden="true"><use href="#es-lm-i-spark"/></svg></span><span class="tx"><b class="tnum" id="kSug">—</b><?php esc_html_e('پیشنهاد از سایت‌مپ en و ar در این صفحه', 'erfansanat'); ?></span><button class="es-lm-linkbtn" type="button" id="acceptHigh" hidden><?php echo esc_html(sprintf(/* translators: %s: number of suggestions */ __('پذیرش %s مورد بالای ۹۰٪', 'erfansanat'), number_format_i18n(0))); ?></button></div>
        <div class="kv"><span class="ic time"><svg aria-hidden="true"><use href="#es-lm-i-clock"/></svg></span><span class="tx"><b class="tnum" id="kTime">—</b><span id="kTimeSub"><?php esc_html_e('آخرین بررسی لینک‌ها', 'erfansanat'); ?></span></span></div>
    </div>
</section>

<div class="es-lm-panel" id="panel">
    <div class="es-lm-tb">
        <div class="es-lm-seg" role="group" aria-label="<?php esc_attr_e('نوع محتوا', 'erfansanat'); ?>" id="typeSeg"></div>
    </div>
    <div class="es-lm-tb2" id="filterBar">
        <label class="es-lm-search"><svg aria-hidden="true"><use href="#es-lm-i-search"/></svg><span class="es-lm-sr"><?php esc_html_e('جستجو در عنوان یا آدرس', 'erfansanat'); ?></span><input type="search" id="q" placeholder="<?php esc_attr_e('جستجوی عنوان یا آدرس…', 'erfansanat'); ?>" autocomplete="off"><kbd aria-hidden="true">/</kbd></label>
        <span class="es-lm-qheld" id="qHeld" hidden><?php esc_html_e('جستجو پس از اصلاح یا لغو ویرایش باز انجام می‌شود.', 'erfansanat'); ?></span>
        <div class="es-lm-chips" role="group" aria-label="<?php esc_attr_e('وضعیت', 'erfansanat'); ?>" id="statusChips"></div>
        <div class="es-lm-end"><label class="es-lm-switch"><input type="checkbox" id="sugToggle" checked> <?php esc_html_e('پیشنهاد خودکار', 'erfansanat'); ?></label></div>
    </div>
    <div class="es-lm-bulk" id="bulkBar" hidden role="region" aria-label="<?php esc_attr_e('عملیات گروهی', 'erfansanat'); ?>">
        <span class="cnt tnum" id="bulkCnt"></span>
        <button class="es-lm-btn es-lm-btn--sm" type="button" id="bulkCheck"><svg aria-hidden="true"><use href="#es-lm-i-refresh"/></svg><?php esc_html_e('بررسی لینک‌ها', 'erfansanat'); ?></button>
        <button class="es-lm-btn es-lm-btn--sm" type="button" id="bulkSug"><svg aria-hidden="true"><use href="#es-lm-i-spark"/></svg><?php esc_html_e('پذیرش پیشنهادها', 'erfansanat'); ?></button>
        <button class="es-lm-btn es-lm-btn--sm" type="button" id="bulkExport"><svg aria-hidden="true"><use href="#es-lm-i-down"/></svg><?php esc_html_e('خروجی CSV انتخاب‌شده', 'erfansanat'); ?></button>
        <button class="es-lm-btn es-lm-btn--sm" type="button" id="bulkClear"><svg aria-hidden="true"><use href="#es-lm-i-trash"/></svg><?php esc_html_e('پاک کردن لینک‌ها', 'erfansanat'); ?></button>
        <button class="es-lm-btn es-lm-btn--sm x" type="button" id="bulkNone"><?php esc_html_e('لغو انتخاب', 'erfansanat'); ?> <kbd>Esc</kbd></button>
    </div>
    <div class="es-lm-prog" id="prog" hidden>
        <span><span class="spin" aria-hidden="true"></span>&nbsp; <b><?php esc_html_e('در حال بررسی لینک‌ها', 'erfansanat'); ?></b></span>
        <div class="bar" role="progressbar" aria-label="<?php esc_attr_e('پیشرفت بررسی لینک‌ها', 'erfansanat'); ?>" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0" id="progBar"><i id="progFill"></i></div>
        <span class="tnum" id="progText" aria-live="polite"></span>
        <button class="es-lm-btn es-lm-btn--sm" type="button" id="progStop"><?php esc_html_e('توقف', 'erfansanat'); ?></button>
    </div>
    <div class="es-lm-tablewrap">
        <table class="es-lm-table" id="lmTable" aria-describedby="tableCap">
            <caption class="es-lm-sr" id="tableCap"><?php esc_html_e('جدول نقشه زبان‌ها: هر ردیف یک صفحه فارسی و لینک معادل آن در سایت انگلیسی و عربی', 'erfansanat'); ?></caption>
            <colgroup><col class="c-chk"><col class="c-title"><col class="c-type"><col class="c-en"><col class="c-ar"><col class="c-st"></colgroup>
            <thead><tr>
                <th class="c-chk" scope="col"><input type="checkbox" id="chkAll" aria-label="<?php esc_attr_e('انتخاب همه ردیف‌های این صفحه', 'erfansanat'); ?>"></th>
                <th class="c-title" scope="col" data-sort="title" aria-sort="none"><button class="sortb" type="button"><?php esc_html_e('صفحه فارسی', 'erfansanat'); ?> <svg aria-hidden="true"><use href="#es-lm-i-sort"/></svg></button></th>
                <th class="c-type" scope="col" data-sort="type" aria-sort="none"><button class="sortb" type="button"><?php esc_html_e('نوع', 'erfansanat'); ?> <svg aria-hidden="true"><use href="#es-lm-i-sort"/></svg></button></th>
                <th class="c-en" scope="col" data-sort="en" aria-sort="none"><button class="sortb" type="button"><span class="lh" id="hEn"><?php self::columnHead('en'); ?></span><svg aria-hidden="true"><use href="#es-lm-i-sort"/></svg></button></th>
                <th class="c-ar" scope="col" data-sort="ar" aria-sort="none"><button class="sortb" type="button"><span class="lh" id="hAr"><?php self::columnHead('ar'); ?></span><svg aria-hidden="true"><use href="#es-lm-i-sort"/></svg></button></th>
                <th class="c-st" scope="col" data-sort="status" aria-sort="none"><button class="sortb" type="button"><?php esc_html_e('وضعیت', 'erfansanat'); ?> <svg aria-hidden="true"><use href="#es-lm-i-sort"/></svg></button></th>
            </tr></thead>
            <tbody id="rows" aria-busy="true"><?php echo str_repeat('<tr class="row-skel"><td class="c-chk"><span class="skel" style="width:16px;height:16px"></span></td><td><span class="skel w" style="width:70%"></span></td><td class="c-type"><span class="skel w"></span></td><td><span class="skel w"></span></td><td><span class="skel w"></span></td><td class="c-st"><span class="skel w"></span></td></tr>', 6); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static skeleton markup (B-18) ?></tbody>
        </table>
        <div id="loadError" hidden class="es-lm-empty es-lm-loaderr" role="alert">
            <div class="ei"><svg aria-hidden="true"><use href="#es-lm-i-warn"/></svg></div>
            <h3><?php esc_html_e('بارگذاری جدول انجام نشد', 'erfansanat'); ?></h3>
            <p id="loadErrorText"></p>
            <button class="es-lm-btn" type="button" id="loadRetry"><svg aria-hidden="true"><use href="#es-lm-i-refresh"/></svg><?php esc_html_e('تلاش دوباره', 'erfansanat'); ?></button>
        </div>
        <div id="emptyState" hidden class="es-lm-empty">
            <div class="ei"><svg aria-hidden="true"><use href="#es-lm-i-empty"/></svg></div>
            <h3><?php esc_html_e('هیچ ردیفی با این فیلترها پیدا نشد', 'erfansanat'); ?></h3>
            <p id="emptyText"></p>
            <button class="es-lm-btn" type="button" id="clearFilters"><?php esc_html_e('پاک کردن فیلترها', 'erfansanat'); ?></button>
        </div>
    </div>
    <div class="es-lm-pg" id="pager">
        <span class="tnum" id="pgInfo"></span>
        <label class="size"><?php esc_html_e('تعداد در صفحه', 'erfansanat'); ?>
            <select id="pgSize"><?php foreach (RowRepository::PER_PAGE as $esLmPer) : ?><option value="<?php echo esc_attr((string) $esLmPer); ?>"<?php echo $esLmPer === 10 ? ' selected' : ''; ?>><?php echo esc_html(self::localNumber($esLmPer)); ?></option><?php endforeach; ?></select>
        </label>
        <span class="kb"><span><kbd>/</kbd> <?php esc_html_e('جستجو', 'erfansanat'); ?></span><span><kbd>↑</kbd><kbd>↓</kbd> <?php esc_html_e('جابه‌جایی بین خانه‌ها', 'erfansanat'); ?></span><span><kbd>Enter</kbd> <?php esc_html_e('ویرایش', 'erfansanat'); ?></span></span>
        <nav class="pages" id="pgBtns" aria-label="<?php esc_attr_e('صفحه‌بندی', 'erfansanat'); ?>"></nav>
    </div>
</div>

<div class="es-lm-howto">
    <div><h4><?php esc_html_e('ویرایش درجا', 'erfansanat'); ?></h4><p><?php esc_html_e('روی هر خانه کلیک کنید یا Enter بزنید. فقط آدرس روی دامنه سایت همان زبان با پیشوند آن (مثل /en/ یا /ar/) پذیرفته می‌شود.', 'erfansanat'); ?></p></div>
    <div><h4><?php esc_html_e('پیشنهاد خودکار', 'erfansanat'); ?></h4><p><?php esc_html_e('خانه‌های خالی با سایت‌مپ سایت انگلیسی و عربی مقایسه می‌شوند. درصد، شباهت نامک است؛ قبل از پذیرش نگاه کنید.', 'erfansanat'); ?></p></div>
    <div><h4><?php esc_html_e('وضعیت لینک', 'erfansanat'); ?></h4><p><?php esc_html_e('۲۰۰ یعنی سالم. ۴۰۴ و ریدایرکت خراب حساب می‌شوند و سوییچر به‌جای لینک خراب صفحه اصلی آن زبان را نشان می‌دهد.', 'erfansanat'); ?></p></div>
</div>
</div>

<dialog class="es-lm-drawer" id="drawer" aria-labelledby="drTitle">
    <div class="dr-h"><h2><?php esc_html_e('جزئیات صفحه', 'erfansanat'); ?></h2><button class="es-lm-icon-btn" type="button" data-close aria-label="<?php esc_attr_e('بستن', 'erfansanat'); ?>"><svg aria-hidden="true"><use href="#es-lm-i-x"/></svg></button></div>
    <div class="dr-b" id="drBody"><h3 class="dr-title" id="drTitle"></h3></div>
    <div class="dr-f"><a class="es-lm-btn es-lm-btn--primary" id="drOpen" href="#" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#es-lm-i-ext"/></svg><?php esc_html_e('باز کردن در سایت', 'erfansanat'); ?></a><a class="es-lm-btn" id="drEdit" href="#"><svg aria-hidden="true"><use href="#es-lm-i-pen"/></svg><?php esc_html_e('ویرایش در وردپرس', 'erfansanat'); ?></a></div>
</dialog>

<dialog class="es-lm-modal" id="importDlg" aria-labelledby="impTitle">
    <div class="mo-h"><div><h2 id="impTitle"><?php esc_html_e('ورود لینک‌ها از CSV', 'erfansanat'); ?></h2><p><?php esc_html_e('قبل از اعمال، تفاوت‌ها را می‌بینید؛ ردیف‌های نامعتبر رد می‌شوند و خانه خالی یعنی «دست نزن».', 'erfansanat'); ?></p></div><button class="es-lm-icon-btn" type="button" data-close aria-label="<?php esc_attr_e('بستن', 'erfansanat'); ?>"><svg aria-hidden="true"><use href="#es-lm-i-x"/></svg></button></div>
    <div class="steps" aria-hidden="true"><span class="on" id="impStep1"><i>۱</i><?php esc_html_e('انتخاب فایل', 'erfansanat'); ?></span><span id="impStep2"><i>۲</i><?php esc_html_e('بررسی تفاوت‌ها', 'erfansanat'); ?></span></div>
    <div class="mo-b" id="impBody">
        <label class="drop" id="impDrop"><svg aria-hidden="true"><use href="#es-lm-i-up"/></svg><b><?php esc_html_e('فایل CSV را انتخاب کنید یا اینجا رها کنید', 'erfansanat'); ?></b><span><?php esc_html_e('UTF-8، حداکثر ۲ مگابایت', 'erfansanat'); ?></span><input type="file" id="impFile" accept=".csv,text/csv" class="es-lm-sr"></label>
        <div class="fmt"><?php esc_html_e('ستون‌ها: key (اختیاری)، fa_url، en_url، ar_url. همان فایل «خروجی CSV» را می‌توانید ویرایش و دوباره وارد کنید.', 'erfansanat'); ?>
<pre class="code" dir="ltr">key,fa_url,en_url,ar_url
p:123,https://example.com/product/x/,https://example.com/en/product/x/,</pre></div>
        <div id="impDiff" hidden></div>
    </div>
    <div class="mo-f"><span class="sp" id="impMsg"></span><span class="es-lm-sr" id="impLive" role="status"></span><span class="es-lm-sr" id="impAlert" role="alert"></span><button class="es-lm-btn" type="button" id="impBack" hidden><?php esc_html_e('بازگشت', 'erfansanat'); ?></button><button class="es-lm-btn" type="button" data-close><?php esc_html_e('انصراف', 'erfansanat'); ?></button><button class="es-lm-btn es-lm-btn--primary" type="button" id="impApply" disabled><?php esc_html_e('اعمال تغییرات', 'erfansanat'); ?></button></div>
</dialog>

<div class="es-lm-toasts" id="toasts"><div class="es-lm-toast-live" id="toastsPolite" role="status" aria-live="polite"></div><div class="es-lm-toast-live" id="toastsAlert" role="alert"></div></div>
<div class="es-lm-tip" id="tip" role="tooltip" hidden></div>
</div>
        <?php
    }

    /**
     * A language column head: flag, native name and the language home's host + path. Rendered
     * here, not by the script, so the header row has its final size at first paint (B2-6).
     */
    private static function columnHead(string $lang): void {
        $natives = ['en' => 'English', 'ar' => __('العربية', 'erfansanat')];
        $parts   = Settings::baseParts($lang);
        $code    = Settings::flag($lang);
        if ($code === 'none') {
            echo '<span class="flag flag--code" style="--s:22px" aria-hidden="true">' . esc_html(strtoupper($lang)) . '</span>';
        } else {
            echo '<span class="flag" style="--s:22px" aria-hidden="true"><svg viewBox="0 0 60 40" preserveAspectRatio="xMidYMid slice"><use href="#es-lm-f-' . esc_attr($code) . '"/></svg></span>';
        }
        $host = $parts['host'] . ($parts['port'] ? ':' . $parts['port'] : '') . $parts['path'];
        echo '<span><span class="nm" lang="' . esc_attr($lang) . '">' . esc_html($natives[$lang] ?? $lang) . '</span><span class="dm">' . esc_html($host) . '</span></span>';
    }

    /**
     * Placeholder rows with the final rows' height, so the coverage panel does not jump
     * when the first list response fills it (B-18). Replaced by admin-lang-map.js.
     */
    private static function langBarsSkeleton(): void {
        $natives = ['en' => 'English', 'ar' => __('العربية', 'erfansanat')];
        $names   = ['en' => __('انگلیسی', 'erfansanat'), 'ar' => __('عربی', 'erfansanat')];
        foreach (Settings::LANGS as $lang) {
            $code = Settings::flag($lang);
            echo '<div class="lb-row" aria-hidden="true">';
            if ($code === 'none') {
                echo '<span class="flag flag--code" style="--s:24px">' . esc_html(strtoupper($lang)) . '</span>';
            } else {
                echo '<span class="flag" style="--s:24px"><svg viewBox="0 0 60 40" preserveAspectRatio="xMidYMid slice"><use href="#es-lm-f-' . esc_attr($code) . '"/></svg></span>';
            }
            echo '<span class="nm"><span lang="' . esc_attr($lang) . '">' . esc_html($natives[$lang]) . '</span><small>' . esc_html($names[$lang]) . '</small></span>';
            echo '<span class="cnt tnum"><span class="skel" style="width:64px;height:14px"></span></span>';
            echo '<div class="lb-bar"></div></div>';
        }
        echo '<div class="lb-legend" aria-hidden="true">';
        foreach (['var(--accent)' => __('سالم', 'erfansanat'), '#94a3b8' => __('بررسی‌نشده', 'erfansanat'), 'var(--danger)' => __('خراب', 'erfansanat'), '#eef2f6;box-shadow:inset 0 0 0 1px #cbd5e1' => __('خالی', 'erfansanat')] as $bg => $label) {
            echo '<span><i style="background:' . esc_attr($bg) . '"></i>' . esc_html($label) . '</span>';
        }
        echo '</div>';
    }

    /**
     * A number in the admin user's locale: number_format_i18n(), with Persian digits for a
     * Persian (fa*) admin as in the rest of the screen (B-24).
     */
    private static function localNumber(int $n): string {
        $out    = number_format_i18n($n);
        $locale = function_exists('get_user_locale') ? (string) get_user_locale() : (string) determine_locale();
        return str_starts_with($locale, 'fa') && function_exists('es_fa_num') ? es_fa_num($out) : $out;
    }

    /**
     * Icon <symbol>s used by the screen (same drawings as the mockup).
     */
    private static function iconDefs(): string {
        $i = [
            'check'   => '<path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
            'chev-l'  => '<path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'chev-r'  => '<path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'x'       => '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'search'  => '<circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'sort'    => '<path d="M12 5v14M6 13l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
            'pen'     => '<path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
            'warn'    => '<path d="M12 4l9 16H3L12 4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 10v4M12 17v.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'info'    => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 11v5M12 8v.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'spark'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3zM18.5 15.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z" fill="currentColor"/>',
            'clock'   => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
            'up'      => '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'down'    => '<path d="M12 4v12M7 11l5 5 5-5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'refresh' => '<path d="M20 11a8 8 0 00-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0014.3 4.9L20 16M20 20v-4h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'trash'   => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
            'copy'    => '<rect x="8" y="8" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3" fill="none" stroke="currentColor" stroke-width="1.8"/>',
            'ext'     => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'empty'   => '<circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M20 20l-4-4M8.5 11h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
        ];
        $out = '';
        foreach ($i as $id => $body) {
            $out .= '<symbol id="es-lm-i-' . $id . '" viewBox="0 0 24 24">' . $body . '</symbol>';
        }
        return $out;
    }
}
