<?php
/**
 * Template Name: برگه شرایط گارانتی و خدمات (Warranty)
 *
 * Complete, admin-configurable Warranty & After-Sales Service page.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$customWarrantyPhone = trim((string) es_opt('warranty_support_phone', ''));
$phoneSupport        = $customWarrantyPhone !== ''
    ? $customWarrantyPhone
    : (function_exists('es_option') ? (string) es_option('phone_support', '۰۳۱-۹۱۰۹۱۰۱۱') : '۰۳۱-۹۱۰۹۱۰۱۱');
$phoneClean          = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : preg_replace('/[^0-9+]/', '', $phoneSupport);
$phoneDisplay        = function_exists('es_fa_num') ? es_fa_num($phoneSupport) : $phoneSupport;

$mobileWarrantyPhone = trim((string) es_opt('contact_phone_support', ''));
$mobileClean         = $mobileWarrantyPhone !== ''
    ? (function_exists('es_clean_phone') ? es_clean_phone($mobileWarrantyPhone) : preg_replace('/[^0-9+]/', '', $mobileWarrantyPhone))
    : '';
$mobileDisplay       = $mobileWarrantyPhone !== ''
    ? (function_exists('es_fa_num') ? es_fa_num($mobileWarrantyPhone) : $mobileWarrantyPhone)
    : '';

$emailSupport = trim((string) es_opt('email_contact', ''))
    ?: 'info@erfansanat.com';
$supportHours = trim((string) es_opt('warranty_support_hours', ''))
    ?: (string) es_opt('working_hours', __('شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰', 'erfansanat'));
$factoryAddr  = trim((string) es_opt('address_factory', ''))
    ?: trim((string) es_opt('contact_address_factory', __('اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹', 'erfansanat')));

// Section toggles
$showHero     = !function_exists('es_is_on') || es_is_on('warranty_page_hero_enabled', true);
$showCards    = !function_exists('es_is_on') || es_is_on('warranty_page_cards_enabled', true);
$showTerms    = !function_exists('es_is_on') || es_is_on('warranty_page_terms_enabled', true);
$showCoverage = !function_exists('es_is_on') || es_is_on('warranty_page_coverage_enabled', true);
$showSteps    = !function_exists('es_is_on') || es_is_on('warranty_page_steps_enabled', true);
$showFaq      = !function_exists('es_is_on') || es_is_on('warranty_page_faq_enabled', true);
$showCta      = !function_exists('es_is_on') || es_is_on('warranty_page_cta_enabled', true);

$defaultSectionOrder = ['hero', 'cards', 'terms', 'coverage', 'steps', 'faq', 'cta'];
$sectionOrder        = function_exists('es_resolve_section_order')
    ? es_resolve_section_order('warranty_page_sections_order', $defaultSectionOrder)
    : $defaultSectionOrder;

// Hero data
$heroBadge = (string) es_opt('warranty_hero_badge', __('ضمانت‌نامه رسمی کارخانه عرفان صنعت اصفهان', 'erfansanat'));
$heroTitle = (string) es_opt('warranty_hero_title', __('شرایط <span class="text-emerald-700">گارانتی ۲۴ ماهه تعویض</span> و خدمات پس از فروش', 'erfansanat'));
$heroDesc  = (string) es_opt('warranty_hero_desc', __('آرامش خاطر مدیران شهری، شهرداری‌ها، پیمانکاران و خریداران با تعهد رسمی کارخانه عرفان صنعت اصفهان؛ از کنترل کیفیت ۴ مرحله‌ای پیش از ارسال تا تعویض بدون معطلی و ۵ سال تأمین قطعات.', 'erfansanat'));
$defaultHeroStats = [
    ['value' => '۲۴ ماه', 'label' => __('گارانتی تعویض طلایی', 'erfansanat')],
    ['value' => '۵ سال', 'label' => __('تأمین قطعات و خدمات', 'erfansanat')],
    ['value' => '۳۱ استان', 'label' => __('پوشش سراسری پشتیبانی', 'erfansanat')],
    ['value' => '۴ مرحله', 'label' => __('تست کنترل کیفیت (QC)', 'erfansanat')],
];
$heroStats = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_hero_stats', $defaultHeroStats)
    : $defaultHeroStats;

// Cards data
$cardsTitle    = (string) es_opt('warranty_page_cards_title', __('تعهدات اصلی کارخانه عرفان صنعت در قبال مشتریان', 'erfansanat'));
$cardsDesc     = (string) es_opt('warranty_page_cards_desc', __('تمامی تولیدات روشنایی شهری و تجهیزات الکترونیکی با شناسه رهگیری کارخانه و تضمین اصالت قطعه عرضه می‌شوند.', 'erfansanat'));
$defaultWarrantyCards = [
    ['badge' => __('تعویض فوری', 'erfansanat'), 'title' => __('۲۴ ماه گارانتی تعویض طلایی', 'erfansanat'), 'desc' => __('تعویض سریع قطعه معیوب بدون معطلی در خط تعمیر، در برابر نقص تولید، سوختگی ال‌ای‌دی و نفوذ آب در محصولات استاندارد IP68.', 'erfansanat')],
    ['badge' => __('تضمین قطعات', 'erfansanat'), 'title' => __('۵ سال خدمات پس از فروش و تأمین قطعه', 'erfansanat'), 'desc' => __('تضمین دسترسی کامل به چیپ‌های نوری، لنزها، درایورها، پاورها و کنترلرهای اصلی برای پروژه‌های شهرداری‌ها و سازمان‌ها.', 'erfansanat')],
    ['badge' => __('کنترل کیفیت', 'erfansanat'), 'title' => __('کنترل کیفیت ۴ مرحله‌ای (QC)', 'erfansanat'), 'desc' => __('تست غوطه‌وری در آب، تست شوک حرارتی، تست نوسان ولتاژ و پایداری رنگ پیش از بسته‌بندی و ارسال از کارخانه.', 'erfansanat')],
];
$warrantyCards = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_page_cards', $defaultWarrantyCards)
    : $defaultWarrantyCards;

// Terms & product periods data
$termsTitle     = (string) es_opt('warranty_terms_title', __('ضوابط رسمی گارانتی و تعویض قطعات', 'erfansanat'));
$warrantyTerms  = trim((string) es_opt('warranty_terms', __("کلیه محصولات تولیدی شرکت دانش‌بنیان عرفان صنعت اصفهان دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار (مطابق درجه حفاظت IP محصول) و سوختگی ال‌ای‌دی یا نقص ساخت کارخانه می‌باشند.\nتاریخ شروع گارانتی از زمان صدور فاکتور رسمی فروش یا تاریخ تحویل مندرج در صورتجلسه پروژه محاسبه می‌شود. برای پروژه‌های شهرداری‌ها و سازمان‌های دولتی، ضمانت‌نامه کتبی ممهور همراه با شناسه پیگیری کالا صادر می‌گردد.", 'erfansanat')));
$periodsTitle   = (string) es_opt('warranty_product_periods_title', __('مدت و نوع گارانتی به تفکیک گروه محصولات', 'erfansanat'));
$defaultProductPeriods = [
    ['product' => __('المان‌ها، ریسه‌ها و چراغ‌های روشنایی شهری (IP68)', 'erfansanat'), 'period' => __('۲۴ ماه تعویض', 'erfansanat'), 'coverage' => __('تعویض کامل ماژول یا چراغ معیوب', 'erfansanat'), 'note' => __('شامل نفوذ آب، رطوبت و سوختگی LED', 'erfansanat')],
    ['product' => __('درایورها، منابع تغذیه و کنترلرهای هوشمند', 'erfansanat'), 'period' => __('۲۴ ماه ضمانت', 'erfansanat'), 'coverage' => __('تعویض یا تعمیر رایگان در کارخانه', 'erfansanat'), 'note' => __('در صورت نصب مطابق ولتاژ استاندارد', 'erfansanat')],
    ['product' => __('سازه‌های فلزی و پوشش رنگ الکترواستاتیک', 'erfansanat'), 'period' => __('۶۰ ماه پایداری', 'erfansanat'), 'coverage' => __('تضمین کیفیت جوش، استحکام و رنگ کوره‌ای', 'erfansanat'), 'note' => __('ویژه پروژه‌های شهری و فضای باز', 'erfansanat')],
    ['product' => __('درب‌بازکن کارتی و ریموتی آریا (ESE)', 'erfansanat'), 'period' => __('۲۴ ماه تعویض', 'erfansanat'), 'coverage' => __('تعویض برد اصلی و خدمات فنی', 'erfansanat'), 'note' => __('۵ سال پشتیبانی و تأمین قطعات یدکی', 'erfansanat')],
];
$productPeriods = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_product_periods', $defaultProductPeriods)
    : $defaultProductPeriods;

// Included vs Excluded data
$coverageTitle = (string) es_opt('warranty_coverage_title', __('محدوده پوشش گارانتی؛ چه مواردی شامل و چه مواردی خارج از شمول است؟', 'erfansanat'));
$coverageDesc  = (string) es_opt('warranty_coverage_desc', __('شفافیت کامل در شرایط پذیرش کالا جهت تسریع در رسیدگی و جلوگیری از بروز ابهام در پروژه‌ها.', 'erfansanat'));
$includedTitle = (string) es_opt('warranty_included_title', __('موارد تحت پوشش گارانتی تعویض', 'erfansanat'));
$excludedTitle = (string) es_opt('warranty_excluded_title', __('موارد خارج از شمول گارانتی', 'erfansanat'));
$defaultIncludedItems = [
    ['text' => __('سوختگی چیپ‌های ال‌ای‌دی، چشمک‌زدن یا افت غیرعادی شدت نور در شرایط استفاده استاندارد', 'erfansanat')],
    ['text' => __('نفوذ آب، رطوبت یا گردوغبار به داخل محفظه در محصولات دارای استاندارد آب‌بندی IP67 و IP68', 'erfansanat')],
    ['text' => __('بروز نقص فنی در برد الکترونیکی، کنترلر یا درایور ناشی از ایراد مونتاژ و تولید کارخانه', 'erfansanat')],
    ['text' => __('عدم تطابق فنی کالا با مشخصات درج‌شده در پیش‌فاکتور رسمی یا کاتالوگ فنی', 'erfansanat')],
    ['text' => __('آسیب‌دیدگی احتمالی کالا در زمان تحویل اولیه از طریق ارسال مستقیم کارخانه (با گزارش هنگام تحویل)', 'erfansanat')],
];
$includedItems = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_included_items', $defaultIncludedItems)
    : $defaultIncludedItems;
$defaultExcludedItems = [
    ['text' => __('آسیب ناشی از اتصال اشتباه برق، ولتاژ نامناسب یا نوسانات شدید شبکه بدون تجهیزات حفاظتی', 'erfansanat')],
    ['text' => __('ضربه فیزیکی شدید، شکستگی بدنه یا لنز، تصادف، خرابکاری و حوادث غیرمترقبه (صاعقه، سیل و آتش‌سوزی)', 'erfansanat')],
    ['text' => __('باز کردن، دستکاری، لحیم‌کاری یا تعمیر کالا توسط افراد غیرمتخصص و خارج از شبکه خدمات کارخانه', 'erfansanat')],
    ['text' => __('مخدوش بودن، کنده شدن یا ناخوانا بودن برچسب گارانتی، شماره سریال یا کد رهگیری محصول', 'erfansanat')],
    ['text' => __('نصب و بهره‌برداری مغایر با دستورالعمل فنی (مانند غوطه‌ور کردن محصولات غیردائم‌درآب یا برش غیراصولی سیم‌ها)', 'erfansanat')],
];
$excludedItems = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_excluded_items', $defaultExcludedItems)
    : $defaultExcludedItems;

// Process steps data
$stepsTitle = (string) es_opt('warranty_steps_title', __('فرآیند ثبت درخواست و دریافت خدمات گارانتی در ۴ گام ساده', 'erfansanat'));
$stepsDesc  = (string) es_opt('warranty_steps_desc', __('برای صرفه‌جویی در زمان پیمانکاران و شهرداری‌ها، روند بررسی و تعویض قطعات در کوتاه‌ترین زمان انجام می‌شود.', 'erfansanat'));
$defaultStepsList = [
    ['step' => '۰۱', 'title' => __('اعلام درخواست و استعلام سریال', 'erfansanat'), 'desc' => __('با واحد پشتیبانی تماس بگیرید یا تصویر برچسب سریال/شماره فاکتور رسمی و شرح مشکل را ارسال نمایید.', 'erfansanat')],
    ['step' => '۰۲', 'title' => __('بررسی فنی اولیه و صدور کد پذیرش', 'erfansanat'), 'desc' => __('کارشناسان فنی راهنمایی عیب‌یابی اولیه را ارائه کرده و در صورت نیاز به ارسال، کد پذیرش گارانتی صادر می‌کنند.', 'erfansanat')],
    ['step' => '۰۳', 'title' => __('ارسال کالا به واحد خدمات کارخانه', 'erfansanat'), 'desc' => __('قطعه معیوب را با بسته‌بندی ایمن و درج کد پذیرش به نشانی واحد خدمات پس از فروش کارخانه اصفهان ارسال نمایید.', 'erfansanat')],
    ['step' => '۰۴', 'title' => __('تست نهایی، تعویض و ارسال مجدد', 'erfansanat'), 'desc' => __('پس از تأیید کارشناسی، قطعه نو جایگزین یا رفع عیب شده و همراه با گزارش تست به نشانی شما ارسال می‌گردد.', 'erfansanat')],
];
$stepsList = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_process_steps', $defaultStepsList)
    : $defaultStepsList;
$docsTitle    = (string) es_opt('warranty_required_docs_title', __('مدارک و اطلاعات مورد نیاز هنگام ثبت درخواست گارانتی', 'erfansanat'));
$docsRaw      = trim((string) es_opt('warranty_required_docs', __("شماره فاکتور رسمی فروش یا نام سازمان/پروژه خریدار\nتصویر واضح از برچسب سریال یا کد رهگیری درج‌شده روی بدنه محصول\nتوضیح کوتاه یا ویدیوی ۱۰ ثانیه‌ای از ایراد مشاهده‌شده در محل نصب\nنام، شماره تماس هماهنگی و نشانی دقیق جهت بازگشت کالا", 'erfansanat')));
$requiredDocs = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $docsRaw) ?: [])));

// Warranty FAQ data
$faqTitle = (string) es_opt('warranty_faq_title', __('پرسش‌های پرتکرار درباره گارانتی و خدمات پس از فروش', 'erfansanat'));
$faqDesc  = (string) es_opt('warranty_faq_desc', __('پاسخ سریع به رایج‌ترین سوالات مشتریان و پیمانکاران در خصوص شرایط تعویض، ارسال و پشتیبانی.', 'erfansanat'));
$defaultFaqItems = [
    ['question' => __('اگر برگه فیزیکی گارانتی یا فاکتور را گم کرده باشیم، امکان استفاده از گارانتی وجود دارد؟', 'erfansanat'), 'answer' => __('بله؛ تمامی فروش‌های رسمی و پروژه‌ای در سیستم کارخانه با شماره تماس خریدار، نام سازمان و کد سریال محصول ثبت می‌شوند. با ارائه شماره تماس ثبت‌شده در فاکتور یا کد سریال بدنه کالا، استعلام گارانتی انجام می‌شود.', 'erfansanat')],
    ['question' => __('مدت زمان بررسی فنی و تعویض قطعه معیوب چقدر است؟', 'erfansanat'), 'answer' => __('پس از رسیدن کالا به واحد خدمات پس از فروش کارخانه اصفهان، فرآیند تست و تعویض معمولاً ظرف ۲۴ تا ۷۲ ساعت کاری انجام شده و از طریق باربری یا تیپاکس به سراسر کشور ارسال می‌گردد.', 'erfansanat')],
    ['question' => __('پس از اتمام دوره ۲۴ ماهه گارانتی، آیا امکان تعمیر یا تأمین قطعه وجود دارد؟', 'erfansanat'), 'answer' => __('بله؛ عرفان صنعت اصفهان تا ۵ سال پس از تولید هر محصول، تأمین قطعات اصلی (چیپ، لنز، درایور، کنترلر و بدنه) و خدمات تعمیر تخصصی را با تعرفه مصوب کارخانه تضمین می‌کند.', 'erfansanat')],
    ['question' => __('برای پروژه‌های بزرگ شهری و شهرداری‌ها آیا خدمات پشتیبانی در محل هم ارائه می‌شود؟', 'erfansanat'), 'answer' => __('بله؛ برای پروژه‌های سازمانی و شهری، علاوه بر پشتیبانی تلفنی و تصویری رایگان، امکان اعزام تیم فنی جهت عیب‌یابی، راه‌اندازی یا تحویل پروژه با هماهنگی قبلی وجود دارد.', 'erfansanat')],
];
$faqItems = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('warranty_page_faqs', $defaultFaqItems)
    : $defaultFaqItems;

// CTA data
$ctaBadge         = (string) es_opt('warranty_page_cta_badge', __('واحد رسمی خدمات پس از فروش کارخانه', 'erfansanat'));
$ctaTitle         = (string) es_opt('warranty_page_cta_title', __('نیاز به ثبت درخواست گارانتی، استعلام سریال یا راهنمایی نصب دارید؟', 'erfansanat'));
$ctaDesc          = (string) es_opt('warranty_page_cta_desc', __('کارشناسان پشتیبانی فنی کارخانه آماده پاسخگویی، صدور کد پذیرش گارانتی و پیگیری سریع پرونده پروژه‌های شهری و خریداران سراسر کشور هستند.', 'erfansanat'));
$ctaSecondaryText = (string) es_opt('warranty_cta_secondary_text', __('مشاهده سوالات متداول', 'erfansanat'));
$ctaSecondaryUrl  = (string) es_opt('warranty_cta_secondary_url', '/faq/');
$ctaSecondaryUrl  = function_exists('es_resolve_url') ? es_resolve_url($ctaSecondaryUrl) : $ctaSecondaryUrl;
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

<?php
$inContainer      = false;
$hasRenderedFirst = false;
$openContainer    = static function () use (&$inContainer, &$hasRenderedFirst): void {
    if (!$inContainer) {
        $padCls = $hasRenderedFirst ? 'py-12 lg:py-16' : 'pt-28 pb-12 lg:pt-36 lg:pb-16';
        $hasRenderedFirst = true;
        echo '<div class="mx-auto max-w-[1300px] px-5 ' . esc_attr($padCls) . ' lg:px-8 space-y-12 lg:space-y-16">';
        $inContainer = true;
    }
};
$closeContainer = static function () use (&$inContainer): void {
    if ($inContainer) {
        echo '</div>';
        $inContainer = false;
    }
};

$cardIcons = [
    '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg>',
    '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>',
];

foreach ($sectionOrder as $sectionSlug) :
    switch ($sectionSlug) :
        case 'hero':
            $closeContainer();
            if ($showHero) :
                $hasRenderedFirst = true; ?>
    <!-- Hero Banner -->
    <section class="relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-34">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(960px 440px at 80% 0%, rgba(0,177,64,0.09), transparent 62%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-45"></div>
            <div class="absolute -left-24 top-10 h-64 w-64 rounded-full bg-emerald-200/40 blur-[100px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('شرایط گارانتی و خدمات پس از فروش', 'erfansanat')]]]); ?>

            <div class="grid items-end gap-8 pt-6 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <?php if ($heroBadge !== '') : ?>
                        <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                            <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            <span><?php echo esc_html($heroBadge); ?></span>
                        </div>
                    <?php endif; ?>

                    <h1 class="text-[1.85rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.4rem] lg:text-[2.75rem] lg:leading-[1.24]">
                        <?php echo wp_kses_post($heroTitle); ?>
                    </h1>

                    <?php if ($heroDesc !== '') : ?>
                        <p class="mt-4 max-w-3xl border-r-2 border-emerald-500/60 pr-4 text-[14px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">
                            <?php echo esc_html($heroDesc); ?>
                        </p>
                    <?php endif; ?>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-xs font-black text-white shadow-xs transition-colors hover:bg-emerald-800 sm:text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                            <span><?php esc_html_e('پشتیبانی فنی و پذیرش:', 'erfansanat'); ?></span>
                            <span dir="ltr" class="tabular-nums"><?php echo esc_html($phoneDisplay); ?></span>
                        </a>
                        <?php if ($showSteps) : ?>
                            <a href="#warranty-steps" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-xs font-extrabold text-slate-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50/70 sm:text-sm">
                                <span><?php esc_html_e('مراحل ثبت درخواست گارانتی', 'erfansanat'); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($heroStats)) : ?>
                    <div class="grid grid-cols-2 gap-3 lg:col-span-4">
                        <?php foreach ($heroStats as $stat) :
                            $statVal = trim((string) ($stat['value'] ?? ''));
                            $statLbl = trim((string) ($stat['label'] ?? ''));
                            if ($statVal === '' && $statLbl === '') {
                                continue;
                            }
                            ?>
                            <div class="rounded-2xl border border-emerald-100/90 bg-white/95 p-4 shadow-2xs">
                                <div class="text-lg font-black text-emerald-700 tabular-nums sm:text-xl"><?php echo esc_html($statVal); ?></div>
                                <div class="mt-1 text-[11.5px] font-bold leading-5 text-slate-600"><?php echo esc_html($statLbl); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
            <?php endif;
            break;

        case 'cards':
            if ($showCards && !empty($warrantyCards)) :
                $openContainer(); ?>
    <section aria-label="<?php esc_attr_e('تعهدات گارانتی', 'erfansanat'); ?>" class="space-y-6">
        <?php if ($cardsTitle !== '' || $cardsDesc !== '') : ?>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1.5">
                    <?php if ($cardsTitle !== '') : ?>
                        <h2 class="text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($cardsTitle); ?></h2>
                    <?php endif; ?>
                    <?php if ($cardsDesc !== '') : ?>
                        <p class="max-w-2xl text-xs leading-7 text-slate-600 sm:text-sm"><?php echo esc_html($cardsDesc); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($warrantyCards as $idx => $wCard) :
                $cTitle = trim((string) ($wCard['title'] ?? ''));
                $cDesc  = trim((string) ($wCard['desc'] ?? ''));
                $cBadge = trim((string) ($wCard['badge'] ?? ''));
                if ($cTitle === '' && $cDesc === '') {
                    continue;
                }
                $iconSvg = $cardIcons[$idx % count($cardIcons)];
                ?>
                <article class="flex flex-col gap-4 rounded-3xl border border-slate-200/85 bg-white p-6 shadow-xs transition-all hover:border-emerald-200 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50 text-emerald-700" aria-hidden="true">
                            <?php echo $iconSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <?php if ($cBadge !== '') : ?>
                            <span class="rounded-full border border-emerald-200/80 bg-emerald-50/70 px-3 py-1 text-[11px] font-extrabold text-emerald-800">
                                <?php echo esc_html($cBadge); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-base font-black text-slate-900"><?php echo esc_html($cTitle); ?></h3>
                        <?php if ($cDesc !== '') : ?>
                            <p class="text-[13px] leading-7 text-slate-600"><?php echo esc_html($cDesc); ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
            <?php endif;
            break;

        case 'terms':
            if ($showTerms && ($warrantyTerms !== '' || !empty($productPeriods))) :
                $openContainer(); ?>
    <section aria-label="<?php esc_attr_e('ضوابط رسمی گارانتی', 'erfansanat'); ?>" class="space-y-6">
        <?php if ($warrantyTerms !== '') : ?>
            <div class="rounded-3xl border border-emerald-200/85 bg-white p-6 shadow-xs sm:p-8">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="m9 15 2 2 4-4"></path></svg>
                    </span>
                    <h2 class="text-lg font-black text-emerald-950 sm:text-xl">
                        <?php echo esc_html($termsTitle !== '' ? $termsTitle : __('ضوابط رسمی گارانتی و تعویض قطعات', 'erfansanat')); ?>
                    </h2>
                </div>
                <div class="space-y-3 text-sm leading-8 text-slate-700 sm:text-[15px]">
                    <?php echo wp_kses_post(wpautop($warrantyTerms)); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($productPeriods)) : ?>
            <div class="overflow-hidden rounded-3xl border border-slate-200/85 bg-white shadow-xs">
                <div class="border-b border-slate-100 bg-[#f6f8f7] px-6 py-4 sm:px-8">
                    <h3 class="text-base font-black text-slate-900 sm:text-lg">
                        <?php echo esc_html($periodsTitle !== '' ? $periodsTitle : __('مدت و نوع گارانتی به تفکیک گروه محصولات', 'erfansanat')); ?>
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-right text-xs sm:text-sm">
                        <thead class="border-b border-slate-100 bg-slate-50/70 text-[12px] font-extrabold text-slate-600">
                            <tr>
                                <th scope="col" class="px-6 py-3.5"><?php esc_html_e('گروه محصول', 'erfansanat'); ?></th>
                                <th scope="col" class="px-6 py-3.5"><?php esc_html_e('مدت ضمانت', 'erfansanat'); ?></th>
                                <th scope="col" class="px-6 py-3.5"><?php esc_html_e('نوع خدمات', 'erfansanat'); ?></th>
                                <th scope="col" class="px-6 py-3.5"><?php esc_html_e('توضیحات فنی', 'erfansanat'); ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($productPeriods as $row) :
                                $pName = trim((string) ($row['product'] ?? ''));
                                $pDur  = trim((string) ($row['period'] ?? ''));
                                $pCov  = trim((string) ($row['coverage'] ?? ''));
                                $pNote = trim((string) ($row['note'] ?? ''));
                                if ($pName === '' && $pDur === '') {
                                    continue;
                                }
                                ?>
                                <tr class="transition-colors hover:bg-emerald-50/30">
                                    <td class="px-6 py-4 font-bold text-slate-900"><?php echo esc_html($pName); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-black text-emerald-800 tabular-nums">
                                            <?php echo esc_html($pDur); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-700"><?php echo esc_html($pCov); ?></td>
                                    <td class="px-6 py-4 text-slate-500"><?php echo esc_html($pNote); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
            <?php endif;
            break;

        case 'coverage':
            if ($showCoverage && (!empty($includedItems) || !empty($excludedItems))) :
                $openContainer(); ?>
    <section aria-label="<?php esc_attr_e('محدوده پوشش گارانتی', 'erfansanat'); ?>" class="space-y-6">
        <div class="space-y-1.5">
            <?php if ($coverageTitle !== '') : ?>
                <h2 class="text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($coverageTitle); ?></h2>
            <?php endif; ?>
            <?php if ($coverageDesc !== '') : ?>
                <p class="max-w-3xl text-xs leading-7 text-slate-600 sm:text-sm"><?php echo esc_html($coverageDesc); ?></p>
            <?php endif; ?>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <?php if (!empty($includedItems)) : ?>
                <div class="rounded-3xl border border-emerald-200/80 bg-white p-6 shadow-xs sm:p-7">
                    <div class="mb-5 flex items-center gap-3 border-b border-emerald-100 pb-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                        </span>
                        <h3 class="text-base font-black text-emerald-950 sm:text-lg"><?php echo esc_html($includedTitle); ?></h3>
                    </div>
                    <ul class="space-y-3.5">
                        <?php foreach ($includedItems as $item) :
                            $text = trim((string) ($item['text'] ?? ''));
                            if ($text === '') {
                                continue;
                            }
                            ?>
                            <li class="flex items-start gap-3 text-[13.5px] leading-7 text-slate-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="mt-1.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                                <span><?php echo esc_html($text); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($excludedItems)) : ?>
                <div class="rounded-3xl border border-amber-200/80 bg-white p-6 shadow-xs sm:p-7">
                    <div class="mb-5 flex items-center gap-3 border-b border-amber-100 pb-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-700" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>
                        </span>
                        <h3 class="text-base font-black text-slate-900 sm:text-lg"><?php echo esc_html($excludedTitle); ?></h3>
                    </div>
                    <ul class="space-y-3.5">
                        <?php foreach ($excludedItems as $item) :
                            $text = trim((string) ($item['text'] ?? ''));
                            if ($text === '') {
                                continue;
                            }
                            ?>
                            <li class="flex items-start gap-3 text-[13.5px] leading-7 text-slate-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="mt-1.5 h-4 w-4 shrink-0 text-amber-600" aria-hidden="true"><path d="M12 9v4"></path><path d="M12 17h.01"></path><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path></svg>
                                <span><?php echo esc_html($text); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </section>
            <?php endif;
            break;

        case 'steps':
            if ($showSteps && (!empty($stepsList) || !empty($requiredDocs))) :
                $openContainer(); ?>
    <section id="warranty-steps" class="scroll-mt-28 space-y-6">
        <div class="space-y-1.5">
            <?php if ($stepsTitle !== '') : ?>
                <h2 class="text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($stepsTitle); ?></h2>
            <?php endif; ?>
            <?php if ($stepsDesc !== '') : ?>
                <p class="max-w-3xl text-xs leading-7 text-slate-600 sm:text-sm"><?php echo esc_html($stepsDesc); ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($stepsList)) : ?>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($stepsList as $sIdx => $stepRow) :
                    $sNum   = trim((string) ($stepRow['step'] ?? ''));
                    $sTitle = trim((string) ($stepRow['title'] ?? ''));
                    $sDesc  = trim((string) ($stepRow['desc'] ?? ''));
                    if ($sTitle === '' && $sDesc === '') {
                        continue;
                    }
                    if ($sNum === '') {
                        $numStr = str_pad((string) ($sIdx + 1), 2, '0', STR_PAD_LEFT);
                        $sNum   = function_exists('es_fa_num') ? es_fa_num($numStr) : $numStr;
                    }
                    ?>
                    <div class="relative flex flex-col gap-3 rounded-3xl border border-slate-200/85 bg-white p-6 shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-700 text-sm font-black text-white tabular-nums">
                                <?php echo esc_html($sNum); ?>
                            </span>
                            <span class="text-[11px] font-bold text-slate-500">
                                <?php
                                /* translators: %s: step number */
                                echo esc_html(sprintf(__('گام %s', 'erfansanat'), $sNum));
                                ?>
                            </span>
                        </div>
                        <h3 class="text-[15px] font-black text-slate-900"><?php echo esc_html($sTitle); ?></h3>
                        <?php if ($sDesc !== '') : ?>
                            <p class="text-[12.5px] leading-6 text-slate-600"><?php echo esc_html($sDesc); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($requiredDocs)) : ?>
            <div class="rounded-3xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-emerald-50/40 p-6 sm:p-8">
                <div class="grid items-center gap-6 lg:grid-cols-12">
                    <div class="space-y-3 lg:col-span-8">
                        <h3 class="text-base font-black text-slate-900 sm:text-lg"><?php echo esc_html($docsTitle); ?></h3>
                        <ul class="grid gap-2.5 sm:grid-cols-2">
                            <?php foreach ($requiredDocs as $docLine) : ?>
                                <li class="flex items-start gap-2.5 text-[13px] font-semibold leading-6 text-slate-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                                    <span><?php echo esc_html($docLine); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="rounded-2xl border border-emerald-200/80 bg-white p-5 lg:col-span-4">
                        <div class="text-xs font-extrabold text-emerald-800"><?php esc_html_e('نشانی ارسال مرسولات گارانتی (کارخانه)', 'erfansanat'); ?></div>
                        <p class="mt-2 text-xs leading-6 text-slate-600"><?php echo esc_html($factoryAddr); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
            <?php endif;
            break;

        case 'faq':
            if ($showFaq && !empty($faqItems)) :
                $openContainer(); ?>
    <section aria-label="<?php esc_attr_e('سوالات متداول گارانتی', 'erfansanat'); ?>" class="space-y-6">
        <div class="space-y-1.5">
            <?php if ($faqTitle !== '') : ?>
                <h2 class="text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($faqTitle); ?></h2>
            <?php endif; ?>
            <?php if ($faqDesc !== '') : ?>
                <p class="max-w-3xl text-xs leading-7 text-slate-600 sm:text-sm"><?php echo esc_html($faqDesc); ?></p>
            <?php endif; ?>
        </div>

        <div class="space-y-3">
            <?php foreach ($faqItems as $fIdx => $faq) :
                $q = trim((string) ($faq['question'] ?? ''));
                $a = trim((string) ($faq['answer'] ?? ''));
                if ($q === '' || $a === '') {
                    continue;
                }
                ?>
                <details class="group rounded-2xl border border-slate-200/85 bg-white shadow-2xs transition-colors open:border-emerald-300" <?php echo $fIdx === 0 ? 'open' : ''; ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-black text-slate-900 sm:px-6 sm:py-5 sm:text-[15px]">
                        <span><?php echo esc_html($q); ?></span>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600 transition-transform group-open:rotate-180 group-open:bg-emerald-50 group-open:text-emerald-700" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
                        </span>
                    </summary>
                    <div class="border-t border-slate-100 px-5 py-4 text-[13.5px] leading-8 text-slate-600 sm:px-6">
                        <?php echo wp_kses_post(wpautop($a)); ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
            <?php endif;
            break;

        case 'cta':
            if ($showCta) :
                $openContainer(); ?>
    <section aria-label="<?php esc_attr_e('اطلاعات تماس پشتیبانی گارانتی', 'erfansanat'); ?>">
        <div class="overflow-hidden rounded-[2rem] border border-emerald-200 bg-gradient-to-br from-[#064e3b] via-[#065f46] to-[#047857] p-6 text-white shadow-md sm:p-10">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-7">
                    <?php if ($ctaBadge !== '') : ?>
                        <div class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-1.5 text-xs font-extrabold text-emerald-100">
                            <span class="h-2 w-2 rounded-full bg-emerald-300" aria-hidden="true"></span>
                            <span><?php echo esc_html($ctaBadge); ?></span>
                        </div>
                    <?php endif; ?>

                    <h2 class="text-xl font-black leading-snug text-white sm:text-2xl lg:text-[1.75rem]">
                        <?php echo esc_html($ctaTitle); ?>
                    </h2>

                    <?php if ($ctaDesc !== '') : ?>
                        <p class="max-w-2xl text-xs leading-7 text-emerald-50/90 sm:text-sm sm:leading-8">
                            <?php echo esc_html($ctaDesc); ?>
                        </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3.5 text-xs font-black text-emerald-950 transition-colors hover:bg-emerald-50 sm:text-sm">
                            <span><?php esc_html_e('تماس با واحد گارانتی:', 'erfansanat'); ?></span>
                            <span dir="ltr" class="tabular-nums"><?php echo esc_html($phoneDisplay); ?></span>
                        </a>
                        <?php if ($ctaSecondaryText !== '') : ?>
                            <a href="<?php echo esc_url($ctaSecondaryUrl); ?>" class="inline-flex items-center justify-center gap-2 rounded-2xl border border-white/25 bg-white/10 px-5 py-3.5 text-xs font-extrabold text-white transition-colors hover:bg-white/20 sm:text-sm">
                                <span><?php echo esc_html($ctaSecondaryText); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid gap-3 lg:col-span-5">
                    <?php if ($mobileDisplay !== '' && $mobileClean !== '' && $mobileClean !== $phoneClean) : ?>
                        <a href="tel:<?php echo esc_attr($mobileClean); ?>" class="flex items-center justify-between gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 transition-colors hover:bg-white/15">
                            <div>
                                <div class="text-[11px] font-semibold text-emerald-100/85"><?php esc_html_e('خط مستقیم و پیام‌رسان پشتیبانی', 'erfansanat'); ?></div>
                                <div dir="ltr" class="mt-0.5 text-right text-sm font-black text-white tabular-nums sm:text-base"><?php echo esc_html($mobileDisplay); ?></div>
                            </div>
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 text-emerald-100" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                            </span>
                        </a>
                    <?php endif; ?>

                    <div class="flex items-center justify-between gap-4 rounded-2xl border border-white/15 bg-white/10 p-4">
                        <div>
                            <div class="text-[11px] font-semibold text-emerald-100/85"><?php esc_html_e('ساعات پاسخگویی کارخانه', 'erfansanat'); ?></div>
                            <div class="mt-0.5 text-sm font-black text-white tabular-nums"><?php echo esc_html($supportHours); ?></div>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 text-emerald-100" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>
                        </span>
                    </div>

                    <a href="mailto:<?php echo esc_attr($emailSupport); ?>" class="flex items-center justify-between gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 transition-colors hover:bg-white/15">
                        <div class="min-w-0">
                            <div class="text-[11px] font-semibold text-emerald-100/85"><?php esc_html_e('پست الکترونیک پشتیبانی و مستندات', 'erfansanat'); ?></div>
                            <div dir="ltr" class="mt-0.5 truncate text-right text-sm font-black text-white"><?php echo esc_html($emailSupport); ?></div>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 text-emerald-100" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path><rect x="2" y="4" width="20" height="16" rx="2"></rect></svg>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>
            <?php endif;
            break;
    endswitch;
endforeach;
$closeContainer();
?>

</main>

<?php
get_footer();
