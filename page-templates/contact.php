<?php
/**
 * Template Name: Contact Page
 * Description: قالب برگه تماس با ما (منطبق با رفرنس و دارای چیدمان و جابه‌جایی سکشن‌ها)
 */

defined('ABSPATH') || exit;

use ErfanSanat\Theme\Admin\ThemeOptions;
use ErfanSanat\Theme\Forms\FormHandler;

get_header();

// Helper for resolving image options (supports attachment ID, absolute URL, or relative theme path)
$resolveMedia = static function (string $value, string $fallbackAsset): string {
    $value = trim($value);
    if ($value === '') {
        return es_asset($fallbackAsset);
    }
    if (ctype_digit($value)) {
        $url = wp_get_attachment_image_url((int) $value, 'full');
        return $url ?: es_asset($fallbackAsset);
    }
    if (preg_match('#^https?://#i', $value) || str_starts_with($value, '//')) {
        return $value;
    }
    if (str_starts_with($value, 'assets/')) {
        $value = substr($value, strlen('assets/'));
    }
    return es_asset(ltrim($value, '/'));
};

// Hero Texts & Media
$heroBadge  = es_opt('contact_hero_badge', 'مشاوره و استعلام قیمت رایگان');
$heroTitle  = es_opt('contact_hero_title', 'تماس با ما؛ پاسخگوی شما هستیم');
$heroDesc   = es_opt('contact_hero_desc', 'راه‌های ارتباط و ثبت سفارش در شرکت دانش‌بنیان عرفان صنعت اصفهان؛ مشاوره رایگان، استعلام قیمت روز و راهنمایی کامل نصب و اجرا');
$heroImgRaw = (string) es_opt('contact_hero_image', 'images/light-sphere.jpg');
$heroImgId  = ctype_digit(trim($heroImgRaw)) ? (int) trim($heroImgRaw) : 0;
$heroImg    = $resolveMedia($heroImgRaw, 'images/light-sphere.jpg');
$factoryImg = $resolveMedia((string) es_opt('contact_factory_image', 'images/factory.jpg'), 'images/factory.jpg');

// Split H1 cleanly around "؛" to preserve reference gradient second line
$heroTitleParts = preg_split('/\s*؛\s*/u', (string) $heroTitle, 2);
$heroTitleMain  = $heroTitleParts[0] ?? (string) $heroTitle;
$heroTitleSub   = $heroTitleParts[1] ?? '';

// Contact Phones, Email, Addresses & Hours
$phoneOffice      = es_opt('contact_phone_sales', es_opt('phone_support', '۰۳۱-۹۱۰۹۱۰۱۱'));
$phoneOfficeClean = es_clean_phone((string) $phoneOffice);
$phoneFactory     = es_opt('contact_phone_factory', $phoneOffice);
$phoneSupport     = es_opt('contact_phone_support', es_opt('phone_support', '۰۳۱-۹۱۰۹۱۰۱۱'));
$phoneMobile      = es_opt('phone_sales', '۰۹۱۳۷۹۷۶۹۱۵');
$phoneMobileClean = es_clean_phone((string) $phoneMobile);
$email            = sanitize_email((string) es_opt('email_contact', 'info@erfansanat.com')) ?: 'info@erfansanat.com';

$workHours = es_opt('contact_working_hours', '۷ صبح تا ۴:۳۰ بعدازظهر');
$workDays  = es_opt('contact_working_hours_shift', 'شنبه تا پنجشنبه');

$factoryShort  = es_opt('contact_address_factory', 'خمینی‌شهر، شهرک صنعتی برق و الکترونیک');
$factoryFull   = es_opt('address_factory', 'اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹');
$officeAddress = es_opt('contact_address_office', es_opt('address_office', ''));
$postalCode    = es_opt('postal_code_factory', '۸۴۱۸۱۴۸۶۷۸');
$channelsTitle = es_opt('contact_channels_title', 'راه‌های ارتباطی سریع و مستقیم');
$channelsDesc  = es_opt('contact_channels_desc', 'پاسخگویی مستقیم کارشناسان فروش، پشتیبانی فنی و هماهنگی بازدید از کارخانه');

// Stats Bar
$defaultStats = [
    ['value' => '۱۰', 'label' => 'خط ویژه پاسخگویی'],
    ['value' => '۲۸۹+', 'label' => 'مشتری فعال'],
    ['value' => '۲۴', 'label' => 'ماه گارانتی'],
    ['value' => 'رایگان', 'label' => 'مشاوره تخصصی'],
];
$heroStats = es_rows('contact_stats', $defaultStats);

$contactFeatures = es_rows('contact_features', [
    ['title' => 'گارانتی ۲۴ ماهه طلایی', 'desc' => 'ضمانت تعویض و خدمات رسمی کارخانه'],
    ['title' => 'ارسال سریع به سراسر کشور', 'desc' => 'تحویل باربری و اکسپرس پروژه‌ای'],
    ['title' => 'پشتیبانی فنی و مهندسی', 'desc' => 'مشاوره تخصصی روشنایی و طراحی'],
    ['title' => 'مشاوره رایگان پیش از خرید', 'desc' => 'محاسبه لوکس نوری و بهینه‌سازی بودجه'],
]);

// Form & Info Column Texts
$formBadge = es_opt('contact_form_badge', 'فرم درخواست مشاوره رایگان');
$formTitle = es_opt('contact_form_title', 'فرم درخواست مشاوره رایگان');
$formDesc  = es_opt('contact_form_desc', 'اطلاعات پروژه خود را ثبت کنید؛ کارشناسان ما در سریع‌ترین زمان با شما تماس می‌گیرند. اگر طرح خاص و موردنظر خودتان را دارید، می‌توانیم آن را به صورت کامل پیاده‌سازی کنیم.');
$faqTitle  = es_opt('contact_faq_title', 'آیا خدمات طراحی روشنایی هم ارائه می‌دهید؟');
$faqDesc   = es_opt('contact_faq_desc', 'بله، تیم متخصص ما خدمات طراحی روشنایی را برای پروژه‌های مختلف شهری، تجاری و صنعتی ارائه می‌دهد. ما با در نظر گرفتن نیازهای شما و اصول طراحی روشنایی، بهترین راهکارها را پیشنهاد می‌دهیم. البته اگر شما خود نیز طرحی خاص و موردنظرتان را دارید، می‌توانیم به صورت کامل آن طرح را پیاده‌سازی کنیم.');

// Sales Team Section
$teamTitle   = es_opt('contact_sales_team_title', 'کارشناسان و تیم مهندسی فروش');
$teamDesc    = es_opt('contact_sales_team_desc', 'ارتباط مستقیم با کارشناسان فروش جهت استعلام قیمت، مشاوره فنی و پیگیری پروژه‌ها');
$teamMembers = es_rows('contact_sales_team', [
    ['name' => 'آقای مرتضی کامرانی', 'role' => 'پشتیبانی فروش', 'phone' => '09139330097', 'avatar' => 'assets/images/team/kamrani.jpg', 'whatsapp' => '09139330097'],
    ['name' => 'آقای فرزین داستانیان', 'role' => 'کارشناس فروش', 'phone' => '09130559025', 'avatar' => 'assets/images/team/dastanian.jpg', 'whatsapp' => '09130559025'],
    ['name' => 'آقای علی حیدری', 'role' => 'سرپرست فروش', 'phone' => '09130559026', 'avatar' => 'assets/images/team/heidari.jpg', 'whatsapp' => '09130559026'],
    ['name' => 'آقای مصطفی ابراهیم زاده', 'role' => 'کارشناس فروش', 'phone' => '09137976918', 'avatar' => 'assets/images/team/ebrahimzadeh.jpg', 'whatsapp' => '09137976918'],
    ['name' => 'خانم حبیب الهی', 'role' => 'پشتیبانی فروش', 'phone' => '09130559024', 'avatar' => 'assets/images/team/habibolahi.jpg', 'whatsapp' => '09130559024'],
    ['name' => 'خانم قربانی', 'role' => 'حسابدار فروش', 'phone' => '09137976916', 'avatar' => 'assets/images/team/ghorbani.jpg', 'whatsapp' => '09137976916'],
]);

// Interactive Map
$rawMapIframe = (string) es_opt('contact_map_iframe', '');
$mapIframe    = $rawMapIframe !== '' ? ThemeOptions::sanitizeMapIframe($rawMapIframe) : '';

// Sortable Contact Sections Configuration
$defaultSectionOrder = ['hero', 'features', 'channels', 'form-info', 'sales-team', 'map'];
$toggleMap           = [
    'hero'       => 'contact_hero_enabled',
    'features'   => 'contact_features_enabled',
    'channels'   => 'contact_channels_enabled',
    'form-info'  => 'contact_form_info_enabled',
    'sales-team' => 'contact_sales_team_enabled',
    'map'        => 'contact_map_enabled',
];

$rawOrder = es_opt('contact_sections_order', implode(',', $defaultSectionOrder));
$orderArr = is_array($rawOrder)
    ? array_map('sanitize_key', $rawOrder)
    : array_map('sanitize_key', explode(',', (string) $rawOrder));
$orderArr = array_values(array_intersect(array_unique(array_filter($orderArr)), $defaultSectionOrder));
foreach ($defaultSectionOrder as $defaultSlug) {
    if (!in_array($defaultSlug, $orderArr, true)) {
        $orderArr[] = $defaultSlug;
    }
}
?>

<main id="main-content">
<?php
$renderedCount = 0;
foreach ($orderArr as $sectionSlug):
    $toggleKey = $toggleMap[$sectionSlug] ?? '';
    if ($toggleKey !== '' && !es_is_on($toggleKey, true)) {
        continue;
    }
    if ($sectionSlug === 'sales-team' && empty($teamMembers)) {
        continue;
    }
    if ($sectionSlug === 'map' && $mapIframe === '') {
        continue;
    }

    // Ensure non-hero first active section retains clearance below fixed header
    $firstSectionTopPad = ($renderedCount === 0 && $sectionSlug !== 'hero') ? 'pt-28 lg:pt-36' : '';
    $renderedCount++;

    switch ($sectionSlug):
        case 'hero':
?>
    <!-- Section: Hero (Reference Parity) -->
    <section id="contact-hero" class="relative bg-[#f6f8f7] pt-28 lg:pt-36">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 520px at 50% -10%, rgba(0,177,64,0.10), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            <div class="absolute -left-40 top-1/4 h-96 w-96 rounded-full bg-emerald-200/50 blur-[110px]"></div>
            <div class="absolute -right-32 bottom-0 h-80 w-80 rounded-full bg-teal-100/70 blur-[110px]"></div>
            <div class="absolute left-[8%] top-0 h-full w-px bg-gradient-to-b from-transparent via-emerald-300/30 to-transparent"></div>
            <div class="absolute right-[12%] top-0 h-full w-px bg-gradient-to-b from-transparent via-teal-300/25 to-transparent"></div>
            <span class="absolute -bottom-10 left-0 select-none whitespace-nowrap text-[10rem] font-black leading-none text-emerald-950/[0.03] lg:text-[14rem]"><?php esc_html_e('عرفان صنعت', 'erfansanat'); ?></span>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => 'تماس با ما']]]); ?>

            <div class="grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1.02fr_0.98fr] lg:gap-14 lg:pb-20 lg:pt-14">
                <div>
                    <div class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-emerald-200 bg-white py-1.5 pl-5 pr-1.5 shadow-sm">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-700 text-white shadow-[0_0_20px_rgba(0,125,45,0.35)]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4" aria-hidden="true">
                                <path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path>
                                <circle cx="12" cy="8" r="6"></circle>
                            </svg>
                        </span>
                        <span class="text-[13px] font-extrabold text-emerald-800"><?php echo esc_html($heroBadge); ?></span>
                    </div>

                    <h1 class="text-[2.5rem] font-black leading-[1.25] tracking-[-0.015em] text-slate-950 sm:text-[3.3rem] lg:text-[4rem] lg:leading-[1.18]">
                        <?php if ($heroTitleSub !== ''): ?>
                            <?php echo esc_html($heroTitleMain); ?><?php esc_html_e('؛', 'erfansanat'); ?><br/>
                            <span class="bg-gradient-to-l from-emerald-800 via-emerald-600 to-teal-700 bg-clip-text text-transparent"><?php echo esc_html($heroTitleSub); ?></span>
                        <?php else: ?>
                            <?php echo esc_html($heroTitleMain); ?>
                        <?php endif; ?>
                    </h1>

                    <p class="mt-6 max-w-[36rem] border-r-2 border-emerald-500/60 pr-5 text-[15.5px] font-medium leading-9 text-slate-600 lg:text-[16.5px] lg:leading-10">
                        <?php echo esc_html($heroDesc); ?>
                    </p>

                    <div class="mt-8">
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="tel:<?php echo esc_attr($phoneOfficeClean); ?>" class="flex items-center gap-2.5 rounded-full bg-emerald-700 px-7 py-3.5 text-[14.5px] font-black text-white shadow-[0_16px_40px_-12px_rgba(0,125,45,0.45)] transition-all hover:bg-emerald-800">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4.5 w-4.5" aria-hidden="true">
                                    <path d="M13 2a9 9 0 0 1 9 9"></path>
                                    <path d="M13 6a5 5 0 0 1 5 5"></path>
                                    <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                                </svg><?php echo esc_html(es_fa_num($phoneOffice)); ?> <?php esc_html_e('(۱۰ خط ویژه)', 'erfansanat'); ?></a>

                            <a href="tel:<?php echo esc_attr($phoneMobileClean); ?>" class="flex items-center gap-2.5 rounded-full border border-emerald-200 bg-white px-7 py-3.5 text-[14.5px] font-bold text-emerald-800 shadow-sm transition-all hover:border-emerald-400 hover:bg-emerald-50">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-message-circle h-4.5 w-4.5" aria-hidden="true">
                                    <path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"></path>
                                </svg><?php esc_html_e('همراه فروش (', 'erfansanat'); ?><?php echo esc_html(es_fa_num($phoneMobile)); ?>)</a>
                        </div>
                    </div>
                </div>

                <!-- Hero Visual -->
                <div class="relative mx-auto w-full max-w-[32rem]">
                    <div aria-hidden="true" class="absolute -inset-0 translate-x-4 translate-y-4 rounded-[2.25rem] border border-emerald-200/80 bg-emerald-100/35"></div>
                    <div aria-hidden="true" class="absolute left-1/2 top-1/2 h-[70%] w-[70%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-200/50 blur-[80px]"></div>

                    <div class="relative overflow-hidden rounded-[2.25rem] border border-emerald-100 bg-white p-2 shadow-[0_36px_80px_-32px_rgba(0,80,40,0.28)]">
                        <div class="relative overflow-hidden rounded-[1.85rem]">
                            <?php
                            if (function_exists('es_render_image')) {
                                echo es_render_image($heroImgId, $heroImg, 'large', [
                                    'alt'           => $heroTitle,
                                    'loading'       => '',
                                    'fetchpriority' => 'high',
                                    'decoding'      => 'sync',
                                    'sizes'         => '(max-width: 1024px) 100vw, 512px',
                                    'class'         => 'h-[21rem] w-full object-cover sm:h-[24rem] lg:h-[27rem]',
                                ]);
                            } else {
                                echo '<img src="' . esc_url($heroImg) . '" alt="' . esc_attr($heroTitle) . '" width="720" height="540" fetchpriority="high" decoding="sync" class="h-[21rem] w-full object-cover sm:h-[24rem] lg:h-[27rem]" />';
                            }
                            ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/55 via-transparent to-transparent"></div>
                            <div class="absolute inset-x-4 bottom-4 flex items-center justify-between rounded-2xl border border-white/80 bg-white/95 px-4 py-3 shadow-lg backdrop-blur-md">
                                <span class="text-[12.5px] font-bold text-slate-900"><?php esc_html_e('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'); ?></span>
                                <span class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-extrabold text-emerald-800 border border-emerald-200">
                                    <span class="relative flex h-2 w-2">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-600"></span>
                                    </span><?php esc_html_e('از ۱۳۷۸', 'erfansanat'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="absolute -right-3 top-10 sm:-right-7">
                        <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-white/95 px-4 py-3 shadow-[0_20px_44px_-20px_rgba(0,80,40,0.28)] backdrop-blur-md">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-5 w-5" aria-hidden="true">
                                    <path d="M13 2a9 9 0 0 1 9 9"></path>
                                    <path d="M13 6a5 5 0 0 1 5 5"></path>
                                    <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                                </svg>
                            </span>
                            <span class="flex flex-col leading-tight">
                                <span class="text-[13px] font-extrabold text-slate-900"><?php esc_html_e('۱۰ خط ویژه فروش', 'erfansanat'); ?></span>
                                <span class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html(es_fa_num($phoneOffice)); ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="absolute -left-2 bottom-24 sm:-left-6">
                        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-white/95 px-4 py-2.5 shadow-[0_20px_44px_-22px_rgba(0,80,40,0.25)] backdrop-blur-md">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock-3 h-5 w-5" aria-hidden="true">
                                    <path d="M12 6v6h4"></path>
                                    <circle cx="12" cy="12" r="10"></circle>
                                </svg>
                            </span>
                            <span class="flex flex-col leading-tight">
                                <span class="text-[12.5px] font-extrabold text-slate-900"><?php echo esc_html($workDays); ?></span>
                                <span class="mt-0.5 text-[10.5px] font-medium text-slate-500"><?php echo esc_html($workHours); ?></span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($heroStats)): ?>
        <!-- Bottom Stats Bar -->
        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <div class="grid translate-y-1/2 grid-cols-2 gap-y-2 overflow-hidden rounded-3xl border border-emerald-200/80 bg-white/95 shadow-[0_28px_60px_-28px_rgba(0,80,40,0.22)] backdrop-blur-xl sm:grid-cols-4">
                <?php foreach ($heroStats as $idx => $st):
                    $statVal   = (string) ($st['value'] ?? '');
                    $statLabel = (string) ($st['label'] ?? '');
                    $borderCls = $idx === 0 ? '' : 'sm:border-r sm:border-emerald-100' . ($idx % 2 === 1 ? ' border-r border-emerald-100' : '');
                ?>
                    <div class="flex flex-col items-center gap-1.5 px-4 py-6 text-center <?php echo esc_attr($borderCls); ?>">
                        <span class="bg-gradient-to-b from-emerald-600 to-emerald-800 bg-clip-text text-[2rem] font-black leading-none text-transparent lg:text-[2.3rem]"><?php echo esc_html(es_fa_num($statVal)); ?></span>
                        <span class="text-[12.5px] font-bold text-slate-600"><?php echo esc_html($statLabel); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div aria-hidden="true" class="h-16 bg-[#f8faf9] sm:h-[4.5rem]"></div>
        <?php endif; ?>
    </section>
<?php
            break;

        case 'features':
            if (!empty($contactFeatures)):
?>
    <!-- Section: Contact Features & Guarantees -->
    <section class="mx-auto max-w-7xl px-5 pt-10 pb-2 lg:px-8 <?php echo esc_attr($firstSectionTopPad); ?>">
        <h2 class="sr-only"><?php esc_html_e('مزایای تماس و مشاوره تخصصی', 'erfansanat'); ?></h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($contactFeatures as $cf): ?>
            <div class="card-light rounded-2xl p-5 flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                </span>
                <div>
                    <h3 class="text-xs font-black text-slate-900"><?php echo esc_html((string) ($cf['title'] ?? '')); ?></h3>
                    <div class="mt-1 text-[11px] font-medium text-slate-600"><?php echo esc_html((string) ($cf['desc'] ?? '')); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php
            endif;
            break;

        case 'channels':
?>
    <!-- Section: Contact Channel Cards (Executive RTL Layout) -->
    <section id="contact-channels" class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20 <?php echo esc_attr($firstSectionTopPad); ?>">
        <?php if ($channelsTitle !== '' || $channelsDesc !== ''): ?>
            <div class="mb-8 flex flex-col gap-2 text-right">
                <?php if ($channelsTitle !== ''): ?>
                    <h2 class="text-2xl font-black text-slate-900 sm:text-3xl"><?php echo esc_html($channelsTitle); ?></h2>
                <?php endif; ?>
                <?php if ($channelsDesc !== ''): ?>
                    <p class="max-w-2xl text-[14px] leading-8 text-slate-600"><?php echo esc_html($channelsDesc); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Card 1: Sales Phone -->
            <a href="tel:<?php echo esc_attr($phoneOfficeClean); ?>" class="card-light group flex h-full flex-col justify-between rounded-[2rem] p-6 transition-all hover:border-emerald-300">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-5 w-5" aria-hidden="true">
                                <path d="M13 2a9 9 0 0 1 9 9"></path>
                                <path d="M13 6a5 5 0 0 1 5 5"></path>
                                <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                            </svg>
                        </span>
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-800"><?php esc_html_e('۱۰ خط ویژه', 'erfansanat'); ?></span>
                    </div>
                    <div class="mt-5 text-right">
                        <span class="block text-[12px] font-bold text-slate-500"><?php esc_html_e('تماس مستقیم با فروش', 'erfansanat'); ?></span>
                        <span class="mt-1.5 block text-[17px] font-black text-slate-900 transition-colors group-hover:text-emerald-700" dir="ltr"><?php echo esc_html(es_fa_num($phoneOffice)); ?></span>
                    </div>
                </div>
                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-3.5 text-[12px] font-extrabold text-emerald-700">
                    <span><?php esc_html_e('شماره‌گیری مستقیم', 'erfansanat'); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </div>
            </a>

            <!-- Card 2: Email -->
            <a href="mailto:<?php echo esc_attr($email); ?>" class="card-light group flex h-full flex-col justify-between rounded-[2rem] p-6 transition-all hover:border-emerald-300">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-5 w-5" aria-hidden="true">
                                <path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path>
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            </svg>
                        </span>
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-bold text-slate-600"><?php esc_html_e('پاسخ سریع', 'erfansanat'); ?></span>
                    </div>
                    <div class="mt-5 text-right">
                        <span class="block text-[12px] font-bold text-slate-500"><?php esc_html_e('ایمیل رسمی شرکت', 'erfansanat'); ?></span>
                        <span dir="ltr" class="mt-1.5 block truncate text-[15px] font-black text-slate-900 transition-colors group-hover:text-emerald-700"><?php echo esc_html($email); ?></span>
                    </div>
                </div>
                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-3.5 text-[12px] font-extrabold text-emerald-700">
                    <span><?php esc_html_e('ارسال ایمیل', 'erfansanat'); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </div>
            </a>

            <!-- Card 3: Working Hours -->
            <div class="card-light flex h-full flex-col justify-between rounded-[2rem] p-6">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock-3 h-5 w-5" aria-hidden="true">
                                <path d="M12 6v6h4"></path>
                                <circle cx="12" cy="12" r="10"></circle>
                            </svg>
                        </span>
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-800"><?php echo esc_html($workDays); ?></span>
                    </div>
                    <div class="mt-5 text-right">
                        <span class="block text-[12px] font-bold text-slate-500"><?php esc_html_e('ساعات پاسخگویی', 'erfansanat'); ?></span>
                        <span class="mt-1.5 block text-[15px] font-black leading-7 text-slate-900"><?php echo esc_html($workHours); ?></span>
                    </div>
                </div>
                <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-3.5 text-[11.5px] font-bold text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span><?php esc_html_e('ثبت استعلام آنلاین ۲۴ ساعته', 'erfansanat'); ?></span>
                </div>
            </div>

            <!-- Card 4: Factory Address -->
            <div class="card-light flex h-full flex-col justify-between rounded-[2rem] p-6">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin h-5 w-5" aria-hidden="true">
                                <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                        </span>
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-bold text-slate-600"><?php esc_html_e('کدپستی', 'erfansanat'); ?> <?php echo esc_html(es_fa_num($postalCode)); ?></span>
                    </div>
                    <div class="mt-5 text-right">
                        <span class="block text-[12px] font-bold text-slate-500"><?php esc_html_e('آدرس کارخانه', 'erfansanat'); ?></span>
                        <span class="mt-1.5 block text-[14.5px] font-black leading-7 text-slate-900"><?php echo esc_html($factoryShort); ?></span>
                    </div>
                </div>
                <div class="mt-5 border-t border-slate-100 pt-3.5 text-[11.5px] font-semibold leading-6 text-slate-500">
                    <?php esc_html_e('بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹', 'erfansanat'); ?>

                </div>
            </div>
        </div>
    </section>
<?php
            break;

        case 'form-info':
?>
    <!-- Section: Consultation Form & Factory / FAQ Column -->
    <section id="contact-form-section" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 <?php echo esc_attr($firstSectionTopPad); ?>">
        <div class="grid items-stretch gap-8 lg:grid-cols-2 lg:gap-10">
            <!-- Form Card -->
            <div class="h-full">
                <div class="card-light flex h-full flex-col justify-between rounded-[2rem] p-8 lg:p-10">
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900"><?php echo esc_html($formTitle); ?></h2>
                        <p class="mt-3 text-[13.5px] leading-8 text-slate-600"><?php echo esc_html($formDesc); ?></p>
                    </div>

                    <div data-contact-success="true" class="hidden mt-8 flex-col items-center gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-10 text-center">
                        <span class="grid h-16 w-16 place-items-center rounded-full bg-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-send h-7 w-7 text-white" aria-hidden="true">
                                <path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path>
                                <path d="m21.854 2.147-10.94 10.939"></path>
                            </svg>
                        </span>
                        <h3 class="text-lg font-extrabold text-emerald-900"><?php esc_html_e('درخواست شما با موفقیت ثبت شد!', 'erfansanat'); ?></h3>
                        <p class="text-[13.5px] leading-7 text-emerald-800"><?php esc_html_e('کارشناسان فروش عرفان صنعت به‌زودی با شما تماس خواهند گرفت.', 'erfansanat'); ?></p>
                        <button type="button" data-contact-reset="true" class="mt-2 rounded-full border border-emerald-300 bg-white px-5 py-2 text-xs font-extrabold text-emerald-800 transition-colors hover:bg-emerald-100 cursor-pointer"><?php esc_html_e('ارسال پیام جدید', 'erfansanat'); ?></button>
                    </div>

                    <form id="contact-form" data-contact-form="true" class="flex mt-8 flex-col gap-5">
                        <?php wp_nonce_field(FormHandler::NONCE_ACTION, FormHandler::NONCE_FIELD); ?>
                        <div class="hidden" aria-hidden="true">
                            <input type="text" name="<?php echo esc_attr(FormHandler::HONEYPOT_FIELD); ?>" value="" tabindex="-1" autocomplete="off" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <label class="flex flex-col gap-2">
                                <span class="text-[13px] font-bold text-slate-700"><?php esc_html_e('نام و نام خانوادگی *', 'erfansanat'); ?></span>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user absolute right-4 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" aria-hidden="true">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <input id="es_contact_name" name="name" required type="text" placeholder="<?php esc_attr_e('نام شما', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3.5 pr-11 pl-4 text-[14px] text-slate-800 outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10" />
                                </div>
                            </label>

                            <label class="flex flex-col gap-2">
                                <span class="text-[13px] font-bold text-slate-700"><?php esc_html_e('شماره تماس *', 'erfansanat'); ?></span>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call absolute right-4 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" aria-hidden="true">
                                        <path d="M13 2a9 9 0 0 1 9 9"></path>
                                        <path d="M13 6a5 5 0 0 1 5 5"></path>
                                        <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                                    </svg>
                                    <input id="es_contact_phone" name="phone" required type="tel" dir="rtl" placeholder="<?php esc_attr_e('۰۹۱۲ ...', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3.5 pr-11 pl-4 text-[14px] text-slate-800 outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10" />
                                </div>
                            </label>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <label class="flex flex-col gap-2">
                                <span class="text-[13px] font-bold text-slate-700"><?php esc_html_e('سازمان / شهرداری', 'erfansanat'); ?></span>
                                <input id="es_contact_organization" name="organization" type="text" placeholder="<?php esc_attr_e('نام سازمان یا شرکت (اختیاری)', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[14px] text-slate-800 outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10" />
                            </label>

                            <label class="flex flex-col gap-2">
                                <span class="text-[13px] font-bold text-slate-700"><?php esc_html_e('پست الکترونیکی (اختیاری)', 'erfansanat'); ?></span>
                                <input id="es_contact_email" name="email" type="email" dir="ltr" placeholder="name@company.com" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[14px] text-slate-800 outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10" />
                            </label>
                        </div>

                        <label class="flex flex-col gap-2">
                            <span class="text-[13px] font-bold text-slate-700"><?php esc_html_e('توضیحات پروژه *', 'erfansanat'); ?></span>
                            <textarea id="es_contact_message" name="message" required rows="4" placeholder="<?php esc_attr_e('نوع پروژه (میدان، خیابان، تونل نوری و...)، محل اجرا و توضیحات لازم', 'erfansanat'); ?>" class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[14px] leading-7 text-slate-800 outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10"></textarea>
                        </label>

                        <div id="contact-form-feedback" class="hidden" aria-live="polite" role="status"></div>

                        <button type="submit" class="group flex items-center justify-center gap-2.5 rounded-full bg-emerald-600 px-8 py-4 text-[15px] font-extrabold text-white transition-all hover:bg-emerald-700 hover:shadow-[0_10px_36px_-10px_rgba(5,150,105,.6)] cursor-pointer"><?php esc_html_e('ارسال درخواست مشاوره', 'erfansanat'); ?><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-send h-4.5 w-4.5 transition-transform group-hover:-translate-x-1" aria-hidden="true">
                            <path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path>
                            <path d="m21.854 2.147-10.94 10.939"></path>
                        </svg></button>
                    </form>
                </div>
            </div>

            <!-- Left Info Stack (Factory Photo + Lighting Design FAQ) -->
            <div class="flex h-full flex-col gap-6">
                <div class="relative flex-1 overflow-hidden rounded-[2rem] border border-emerald-100 bg-white p-2 shadow-lg">
                    <div class="relative h-72 w-full overflow-hidden rounded-[1.5rem] lg:h-full" style="min-height: 20rem;">
                        <img src="<?php echo esc_url($factoryImg); ?>" alt="<?php echo esc_attr(sprintf(__('کارخانه و خط تولید عرفان صنعت اصفهان — %s', 'erfansanat'), $factoryShort)); ?>" width="960" height="640" loading="lazy" decoding="async" class="h-full w-full object-cover" />
                        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-emerald-950/25 to-transparent"></div>
                        <div class="absolute right-4 top-4 inline-flex items-center gap-2 rounded-full border border-white/80 bg-white/95 px-3.5 py-1.5 text-[11.5px] font-extrabold text-emerald-800 shadow-sm backdrop-blur-md">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            <span><?php esc_html_e('کارخانه و خط تولید عرفان صنعت', 'erfansanat'); ?></span>
                        </div>
                        <div class="absolute inset-x-0 bottom-0 flex items-start gap-3 p-6">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/15 text-emerald-300 backdrop-blur-md">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin h-5 w-5" aria-hidden="true">
                                    <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                            </span>
                            <p class="text-[13.5px] font-semibold leading-7 text-white">
                                <?php echo esc_html($factoryFull); ?>
                                <span class="mt-1 block text-[12px] font-medium text-white/75"><?php esc_html_e('کدپستی:', 'erfansanat'); ?> <?php echo esc_html(es_fa_num($postalCode)); ?></span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-emerald-200/80 bg-emerald-50/70 p-7 lg:p-8">
                    <div class="flex items-center gap-3.5">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-white text-emerald-700 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-5 w-5" aria-hidden="true">
                                <path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path>
                                <path d="M20 3v4"></path>
                                <path d="M22 5h-4"></path>
                                <path d="M4 17v2"></path>
                                <path d="M5 18H3"></path>
                            </svg>
                        </span>
                        <h3 class="text-[16px] font-extrabold leading-7 text-slate-900"><?php echo esc_html($faqTitle); ?></h3>
                    </div>
                    <p class="mt-4 text-[13.5px] leading-8 text-slate-600"><?php echo esc_html($faqDesc); ?></p>
                    <div class="mt-5 flex flex-wrap items-center gap-2.5 border-t border-emerald-200/70 pt-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-3.5 py-1 text-[11.5px] font-bold text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span><?php esc_html_e('طراحی روشنایی رایگان', 'erfansanat'); ?>

                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-3.5 py-1 text-[11.5px] font-bold text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span><?php esc_html_e('اجرای طرح‌های اختصاصی', 'erfansanat'); ?>

                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php
            break;

        case 'sales-team':
?>
    <!-- Section: Sales Team -->
    <section id="contact-sales-team" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 <?php echo esc_attr($firstSectionTopPad); ?>">
        <div class="mb-8 flex flex-col gap-2 text-center">
            <h2 class="text-2xl font-black text-slate-900 sm:text-3xl"><?php echo esc_html($teamTitle); ?></h2>
            <?php if ($teamDesc !== ''): ?>
                <p class="mx-auto max-w-2xl text-[14px] leading-8 text-slate-600"><?php echo esc_html($teamDesc); ?></p>
            <?php endif; ?>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($teamMembers as $member):
                $mName       = trim((string) ($member['name'] ?? ''));
                $mRole       = trim((string) ($member['role'] ?? ''));
                $mPhone      = trim((string) ($member['phone'] ?? ''));
                $mPhoneClean = es_clean_phone($mPhone);
                $mAvatar     = trim((string) ($member['avatar'] ?? ''));
                $mWhatsapp   = trim((string) ($member['whatsapp'] ?? ''));
                if ($mName === '') {
                    continue;
                }
                $waClean = preg_replace('/[^0-9]/', '', es_clean_phone($mWhatsapp));
                $waUrl   = '';
                if ($mWhatsapp !== '') {
                    if (str_starts_with($mWhatsapp, 'http://') || str_starts_with($mWhatsapp, 'https://')) {
                        $waUrl = $mWhatsapp;
                    } elseif ($waClean !== '') {
                        $waInternational = str_starts_with($waClean, '0') ? '98' . substr($waClean, 1) : $waClean;
                        $waUrl           = 'https://wa.me/' . $waInternational;
                    }
                }
            ?>
                <article class="card-light flex flex-col justify-between gap-5 rounded-[2rem] p-6">
                    <div class="flex items-center gap-4">
                        <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full border border-emerald-200 bg-emerald-50">
                            <?php if ($mAvatar !== ''): ?>
                                <?php $mAlt = trim($mName . ($mRole !== '' ? ' - ' . $mRole : '')); ?>
                                <img src="<?php echo esc_url($resolveMedia($mAvatar, 'images/light-sphere.webp')); ?>" alt="<?php echo esc_attr($mAlt); ?>" width="140" height="140" loading="lazy" decoding="async" class="h-full w-full object-cover" style="object-position: center 20%;" />
                            <?php else: ?>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round h-7 w-7 text-emerald-700" aria-hidden="true">
                                    <circle cx="12" cy="8" r="5"></circle>
                                    <path d="M20 21a8 8 0 0 0-16 0"></path>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col gap-1">
                            <h3 class="text-[15.5px] font-extrabold text-slate-900"><?php echo esc_html($mName); ?></h3>
                            <?php if ($mRole !== ''): ?>
                                <span class="inline-flex w-fit items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11.5px] font-bold text-emerald-800"><?php echo esc_html($mRole); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($mPhoneClean !== ''): ?>
                        <div class="flex flex-wrap items-center gap-2 border-t border-emerald-100 pt-4">
                            <a href="tel:<?php echo esc_attr($mPhoneClean); ?>" class="flex flex-1 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-[13px] font-bold text-white transition-colors hover:bg-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true">
                                    <path d="M13 2a9 9 0 0 1 9 9"></path>
                                    <path d="M13 6a5 5 0 0 1 5 5"></path>
                                    <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                                </svg>
                                <span dir="ltr"><?php echo esc_html(es_fa_num($mPhone)); ?></span>
                            </a>
                            <?php if ($waUrl !== ''): ?>
                                <a href="<?php echo esc_url($waUrl); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-[12.5px] font-bold text-emerald-800 transition-colors hover:bg-emerald-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-message-circle h-4 w-4" aria-hidden="true">
                                        <path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"></path>
                                    </svg><?php esc_html_e('پیام‌رسان', 'erfansanat'); ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php
            break;

        case 'map':
?>
    <!-- Section: Interactive Map -->
    <section id="contact-map" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 <?php echo esc_attr($firstSectionTopPad); ?>">
        <div class="card-light overflow-hidden rounded-[2rem] p-4 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 px-2">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-10 w-10 place-items-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin h-5 w-5" aria-hidden="true">
                            <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900"><?php esc_html_e('موقعیت کارخانه روی نقشه', 'erfansanat'); ?></h2>
                        <p class="text-[12.5px] text-slate-500"><?php echo esc_html($factoryShort); ?></p>
                    </div>
                </div>
            </div>
            <div
                data-es-map-facade="true"
                class="[&_iframe]:block [&_iframe]:h-[420px] [&_iframe]:w-full [&_iframe]:border-0 relative flex min-h-[360px] flex-col items-center justify-center overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50/90 via-white to-slate-100"
            >
                <div class="pointer-events-none absolute inset-0 light-dot-grid opacity-60" aria-hidden="true"></div>
                <div class="relative z-10 flex max-w-md flex-col items-center px-6 py-10 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/25 ring-8 ring-emerald-500/15">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    </span>
                    <p class="mt-4 text-sm font-black text-slate-900"><?php esc_html_e('مشاهده موقعیت کارخانه روی نقشه گوگل', 'erfansanat'); ?></p>
                    <p class="mt-1.5 text-xs leading-6 font-medium text-slate-600"><?php echo esc_html($factoryShort); ?></p>
                    <button
                        type="button"
                        data-es-map-load="true"
                        class="mt-5 inline-flex cursor-pointer items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-emerald-900/15 transition hover:bg-emerald-800"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon><line x1="9" x2="9" y1="3" y2="18"></line><line x1="15" x2="15" y1="6" y2="21"></line></svg>
                        <span><?php esc_html_e('نمایش نقشه تعاملی گوگل', 'erfansanat'); ?></span>
                    </button>
                </div>
                <template data-es-map-template="true"><?php echo $mapIframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via ThemeOptions::sanitizeMapIframe() ?></template>
                <noscript><?php echo $mapIframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via ThemeOptions::sanitizeMapIframe() ?></noscript>
            </div>
        </div>
    </section>
<?php
            break;
    endswitch;
endforeach;
?>
</main>

<?php
get_footer();
