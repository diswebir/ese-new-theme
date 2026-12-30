<?php
/**
 * Template Name: برگه فرصت‌های شغلی و استخدام (Recruitment)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$showHero     = !function_exists('es_is_on') || es_is_on('recruit_hero_enabled', true);
$showJobs     = !function_exists('es_is_on') || es_is_on('recruit_jobs_enabled', true);
$showForm     = !function_exists('es_is_on') || es_is_on('recruit_form_enabled', true);
$defaultSectionOrder = ['hero', 'jobs', 'form'];
$sectionOrder = function_exists('es_resolve_section_order')
    ? es_resolve_section_order('recruit_sections_order', $defaultSectionOrder)
    : $defaultSectionOrder;

$recruitPerks = array_values(array_filter([
    trim((string) es_opt('recruit_perk1', __('بیمه تامین اجتماعی، بیمه تکمیلی و مزایای رفاهی', 'erfansanat'))),
    trim((string) es_opt('recruit_perk2', __('محیط پویا، دانش‌بنیان و امکان ارتقای شغلی', 'erfansanat'))),
    trim((string) es_opt('recruit_perk3', __('حقوق منظم و پاداش مبتنی بر عملکرد', 'erfansanat'))),
]));

$defaultOpenJobs = [
    [
        'title'            => __('مهندس الکترونیک و میکروکنترلر (R&D)', 'erfansanat'),
        'dept'             => __('واحد تحقیق و توسعه', 'erfansanat'),
        'type'             => __('تمام وقت', 'erfansanat'),
        'location'         => __('اصفهان', 'erfansanat'),
        'experience'       => __('حداقل ۲ سال سابقه مرتبط', 'erfansanat'),
        'salary'           => __('توافقی + بیمه تکمیلی و پاداش', 'erfansanat'),
        'desc'             => __('تسلط بر طراحی مدارهای دیجیتال، برنامه‌نویسی STM32 / ARM و پروتکل‌های نوری DMX512 و SPI.', 'erfansanat'),
        'responsibilities' => '',
        'requirements'     => '',
        'benefits'         => '',
    ],
    [
        'title'            => __('کارشناس فروش سازمانی و مناقصات', 'erfansanat'),
        'dept'             => __('واحد بازرگانی و فروش', 'erfansanat'),
        'type'             => __('تمام وقت', 'erfansanat'),
        'location'         => __('اصفهان', 'erfansanat'),
        'experience'       => __('حداقل ۲ سال سابقه فروش B2B', 'erfansanat'),
        'salary'           => __('حقوق ثابت + پورسانت فروش', 'erfansanat'),
        'desc'             => __('آشنا با سامانه تدارکات الکترونیکی دولت (ستاد)، فرآیندهای مناقصات شهرداری‌ها و روابط عمومی قوی.', 'erfansanat'),
        'responsibilities' => '',
        'requirements'     => '',
        'benefits'         => '',
    ],
    [
        'title'            => __('تکنسین مونتاژ و کنترل کیفیت (QC)', 'erfansanat'),
        'dept'             => __('خطوط تولید کارخانه', 'erfansanat'),
        'type'             => __('تمام وقت', 'erfansanat'),
        'location'         => __('شهرک صنعتی برق و الکترونیک اصفهان', 'erfansanat'),
        'experience'       => __('حداقل ۱ سال سابقه فنی', 'erfansanat'),
        'salary'           => __('حقوق ثابت + پاداش تولید + بیمه تکمیلی', 'erfansanat'),
        'desc'             => __('آشنا با مونتاژ بردهای الکترونیکی، آزمون‌های تست عایق IP68 و استانداردسازی صنعتی.', 'erfansanat'),
        'responsibilities' => '',
        'requirements'     => '',
        'benefits'         => '',
    ],
];
$openJobs = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('recruit_jobs', $defaultOpenJobs)
    : $defaultOpenJobs;

$accordionAutoplay   = !function_exists('es_is_on') || es_is_on('recruit_accordion_autoplay', true);
$accordionIntervalS  = max(3, min(20, (int) es_opt('recruit_accordion_interval', 6)));
$accordionAutoplayMs = ($accordionAutoplay && count($openJobs) > 1) ? ($accordionIntervalS * 1000) : 0;

$splitMultilineItems = static function (string $raw): array {
    $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
    $items = [];
    foreach ($lines as $line) {
        $clean = trim(preg_replace('/^[\-\•\*\x{2022}\x{25CF}\s]+/u', '', $line) ?? $line);
        if ($clean !== '') {
            $items[] = $clean;
        }
    }
    return $items;
};

$isUserLoggedIn = function_exists('is_user_logged_in')
    && is_user_logged_in()
    && function_exists('get_current_user_id')
    && (int) get_current_user_id() > 0;

$currentRecruitUrl = function_exists('get_permalink') ? (string) get_permalink() : home_url('/recruitment/');
$myAccountBaseUrl  = function_exists('es_get_page_url') ? (string) es_get_page_url('myaccount') : home_url('/my-account/');
$recruitAuthUrl    = function_exists('add_query_arg')
    ? add_query_arg('redirect_to', rawurlencode($currentRecruitUrl), $myAccountBaseUrl)
    : $myAccountBaseUrl;

$prefillName  = '';
$prefillEmail = '';
$prefillPhone = '';
if ($isUserLoggedIn && function_exists('wp_get_current_user')) {
    $u = wp_get_current_user();
    if (is_object($u)) {
        $prefillName  = trim((string) ($u->display_name ?? ''));
        $prefillEmail = trim((string) ($u->user_email ?? ''));
        if (function_exists('get_user_meta') && !empty($u->ID)) {
            $prefillPhone = trim((string) get_user_meta((int) $u->ID, 'billing_phone', true));
        }
    }
}

// Resolve dynamic job position choices for the recruitment form from Theme Options
// (falls back to open jobs titles if recruit_form_positions is left empty).
$rawFormPositions = function_exists('es_rows') ? es_rows('recruit_form_positions') : [];
$formPositions    = [];
$seenValues       = [];

$appendPosition = static function (string $label, string $value = '') use (&$formPositions, &$seenValues): void {
    $label = trim($label);
    $value = trim($value);
    if ($label === '') {
        return;
    }
    if ($value === '') {
        $value = $label;
    }
    $dedupeKey = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    if (isset($seenValues[$dedupeKey])) {
        return;
    }
    $seenValues[$dedupeKey] = true;
    $formPositions[]        = [
        'label' => $label,
        'value' => $value,
    ];
};

foreach ($rawFormPositions as $posRow) {
    if (!is_array($posRow)) {
        continue;
    }
    $appendPosition((string) ($posRow['title'] ?? ''), (string) ($posRow['value'] ?? ''));
}

if (empty($formPositions)) {
    foreach ($openJobs as $jobRow) {
        if (!is_array($jobRow)) {
            continue;
        }
        $appendPosition((string) ($jobRow['title'] ?? ''));
    }
}

$allowOtherPosition = !function_exists('es_is_on') || es_is_on('recruit_form_allow_other', true);
if ($allowOtherPosition) {
    $otherLabel = trim((string) es_opt('recruit_form_other_label', __('سایر تخصص‌ها (رزومه آزاد)', 'erfansanat')));
    if ($otherLabel === '') {
        $otherLabel = __('سایر تخصص‌ها (رزومه آزاد)', 'erfansanat');
    }
    $appendPosition($otherLabel, __('سایر', 'erfansanat'));
}
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

<?php
$jobsPos             = array_search('jobs', $sectionOrder, true);
$formPos             = array_search('form', $sectionOrder, true);
$jobsAndFormGrouped  = $showJobs && $showForm && $jobsPos !== false && $formPos !== false && abs((int) $jobsPos - (int) $formPos) === 1;
$colSpanClass        = $jobsAndFormGrouped ? 'lg:col-span-6' : 'lg:col-span-12';
$inGrid              = false;
$hasRenderedFirst    = false;
$openGrid            = static function () use (&$inGrid, &$hasRenderedFirst): void {
    if (!$inGrid) {
        $padCls = $hasRenderedFirst ? 'py-12 lg:py-16' : 'pt-28 pb-12 lg:pt-36 lg:pb-16';
        $hasRenderedFirst = true;
        echo '<section class="mx-auto max-w-7xl px-5 ' . esc_attr($padCls) . ' lg:px-8"><div class="grid gap-10 lg:grid-cols-12">';
        $inGrid = true;
    }
};
$closeGrid = static function () use (&$inGrid): void {
    if ($inGrid) {
        echo '</div></section>';
        $inGrid = false;
    }
};

foreach ($sectionOrder as $sectionSlug) :
    switch ($sectionSlug) :
        case 'hero':
            $closeGrid();
            if ($showHero) :
                $hasRenderedFirst = true; ?>
    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('فرصت‌های شغلی', 'erfansanat')]]]); ?>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php echo esc_html(es_opt('recruit_title', __('پیوستن به تیم مهندسی و بازرگانی عرفان صنعت', 'erfansanat'))); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php echo esc_html(es_opt('recruit_desc', __('ما مشتاق همکاری با متخصصان خلاق در زمینه الکترونیک، فروش و کنترل کیفیت هستیم.', 'erfansanat'))); ?>
                </p>

                <?php if (!empty($recruitPerks)) : ?>
                    <ul class="mt-5 flex flex-wrap gap-2.5">
                        <?php foreach ($recruitPerks as $perk) : ?>
                            <li class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-900 shadow-2xs">
                                <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                <span><?php echo esc_html($perk); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </section>
            <?php endif;
            break;

        case 'jobs':
            if ($showJobs) :
                $openGrid(); ?>
            <!-- Jobs List (Auto-Advancing Accordion) -->
            <div class="space-y-4 <?php echo esc_attr($colSpanClass); ?>">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="text-lg font-black text-slate-900"><?php esc_html_e('موقعیت‌های شغلی فعال', 'erfansanat'); ?></h2>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-extrabold text-emerald-800">
                            <?php echo esc_html(sprintf(__('%d فرصت فعال', 'erfansanat'), count($openJobs))); ?>
                        </span>
                    </div>
                </div>
                <div class="space-y-3.5" data-recruit-accordion="true" data-autoplay-ms="<?php echo esc_attr((string) $accordionAutoplayMs); ?>">
                <?php foreach (array_values($openJobs) as $jobIdx => $job) :
                    $jobTitle      = trim((string) ($job['title'] ?? ''));
                    $jobDept       = trim((string) ($job['dept'] ?? ''));
                    $jobType       = trim((string) ($job['type'] ?? ''));
                    $jobLocation   = trim((string) ($job['location'] ?? ''));
                    $jobExperience = trim((string) ($job['experience'] ?? ''));
                    $jobSalary     = trim((string) ($job['salary'] ?? ''));
                    $jobDesc       = trim((string) ($job['desc'] ?? ''));
                    $jobRespList   = $splitMultilineItems((string) ($job['responsibilities'] ?? ''));
                    $jobReqList    = $splitMultilineItems((string) ($job['requirements'] ?? ''));
                    $jobBenList    = $splitMultilineItems((string) ($job['benefits'] ?? ''));
                    $isFirstJob    = ($jobIdx === 0);
                    $panelId       = 'recruit-job-panel-' . $jobIdx;
                    ?>
                    <article
                        data-recruit-accordion-item="true"
                        data-open="<?php echo $isFirstJob ? 'true' : 'false'; ?>"
                        class="rounded-3xl border bg-white shadow-xs overflow-hidden"
                    >
                        <button
                            type="button"
                            data-recruit-accordion-trigger="true"
                            aria-expanded="<?php echo $isFirstJob ? 'true' : 'false'; ?>"
                            aria-controls="<?php echo esc_attr($panelId); ?>"
                            class="w-full text-right p-5 sm:p-6 flex items-start justify-between gap-4 cursor-pointer focus:outline-none"
                        >
                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <?php if ($jobDept !== '') : ?>
                                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-0.5 text-[11px] font-extrabold text-emerald-800"><?php echo esc_html($jobDept); ?></span>
                                    <?php endif; ?>
                                    <?php if ($jobType !== '') : ?>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600"><?php echo esc_html($jobType); ?></span>
                                    <?php endif; ?>
                                    <?php if ($jobLocation !== '') : ?>
                                        <span class="text-[11px] font-bold text-slate-500"><?php echo esc_html($jobLocation); ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-base font-black text-slate-900 leading-snug"><?php echo esc_html($jobTitle); ?></h3>
                            </div>
                            <span data-recruit-accordion-chevron="true" aria-hidden="true" class="mt-1 grid h-8 w-8 shrink-0 place-items-center rounded-xl border">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </span>
                        </button>

                        <div
                            id="<?php echo esc_attr($panelId); ?>"
                            data-recruit-accordion-panel="true"
                        >
                            <div data-recruit-accordion-panel-inner="true">
                                <div class="px-5 sm:px-6 pb-6 pt-4 border-t border-slate-100 space-y-4">
                                    <?php if ($jobExperience !== '' || $jobSalary !== '') : ?>
                                        <div class="grid gap-2.5 sm:grid-cols-2">
                                            <?php if ($jobExperience !== '') : ?>
                                                <div class="rounded-2xl border border-slate-200/70 bg-slate-50/70 px-3.5 py-2.5">
                                                    <div class="text-[10px] font-bold text-slate-500"><?php esc_html_e('سابقه کار مورد نیاز', 'erfansanat'); ?></div>
                                                    <div class="mt-0.5 text-xs font-extrabold text-slate-800"><?php echo esc_html($jobExperience); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($jobSalary !== '') : ?>
                                                <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50/50 px-3.5 py-2.5">
                                                    <div class="text-[10px] font-bold text-emerald-700"><?php esc_html_e('حقوق و مزایا', 'erfansanat'); ?></div>
                                                    <div class="mt-0.5 text-xs font-extrabold text-emerald-950"><?php echo esc_html($jobSalary); ?></div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($jobDesc !== '') : ?>
                                        <p class="text-xs sm:text-[13px] leading-6 text-slate-600"><?php echo nl2br(esc_html($jobDesc)); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($jobRespList)) : ?>
                                        <div class="space-y-1.5">
                                            <h4 class="text-xs font-black text-slate-800"><?php esc_html_e('شرح وظایف کلیدی', 'erfansanat'); ?></h4>
                                            <ul class="space-y-1.5">
                                                <?php foreach ($jobRespList as $item) : ?>
                                                    <li class="flex items-start gap-2 text-xs leading-6 text-slate-600">
                                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                                        <span><?php echo esc_html($item); ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($jobReqList)) : ?>
                                        <div class="space-y-1.5">
                                            <h4 class="text-xs font-black text-slate-800"><?php esc_html_e('شرایط احراز و مهارت‌های مورد نیاز', 'erfansanat'); ?></h4>
                                            <ul class="space-y-1.5">
                                                <?php foreach ($jobReqList as $item) : ?>
                                                    <li class="flex items-start gap-2 text-xs leading-6 text-slate-600">
                                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-slate-500" aria-hidden="true"></span>
                                                        <span><?php echo esc_html($item); ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($jobBenList)) : ?>
                                        <div class="space-y-1.5">
                                            <h4 class="text-xs font-black text-emerald-900"><?php esc_html_e('مزایا و تسهیلات این جایگاه', 'erfansanat'); ?></h4>
                                            <ul class="flex flex-wrap gap-2">
                                                <?php foreach ($jobBenList as $item) : ?>
                                                    <li class="rounded-full border border-emerald-200 bg-emerald-50/70 px-3 py-1 text-[11px] font-bold text-emerald-800"><?php echo esc_html($item); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($showForm && $jobTitle !== '') : ?>
                                        <div class="pt-2">
                                            <button type="button" data-recruit-apply-position="<?php echo esc_attr($jobTitle); ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 text-xs font-extrabold text-emerald-800 transition-colors hover:bg-emerald-600 hover:text-white hover:border-emerald-600 cursor-pointer">
                                                <span><?php esc_html_e('انتخاب و ارسال رزومه', 'erfansanat'); ?></span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($accordionAutoplayMs > 0) : ?>
                            <div data-recruit-accordion-progress-track="true" class="h-1 w-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                <div data-recruit-accordion-progress="true" class="h-full bg-emerald-600" style="width:0%"></div>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                </div>
            </div>
            <?php endif;
            break;

        case 'form':
            if ($showForm) :
                $openGrid(); ?>
            <!-- Application Form -->
            <div class="<?php echo esc_attr($colSpanClass); ?>">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs space-y-5">
                    <h2 class="text-lg font-black text-slate-900 border-b border-slate-100 pb-3"><?php esc_html_e('ارسال رزومه و درخواست همکاری', 'erfansanat'); ?></h2>

                    <?php if (!$isUserLoggedIn) : ?>
                        <div id="recruitment-form" data-recruitment-auth-gate="true" class="rounded-2xl border border-emerald-200/90 bg-emerald-50/40 p-6 sm:p-7 text-center space-y-4">
                            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl border border-emerald-200 bg-white text-emerald-700 shadow-2xs" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                            </div>
                            <div class="space-y-2">
                                <h3 class="text-base font-black text-slate-900"><?php esc_html_e('برای ارسال رزومه ابتدا در سایت ثبت‌نام یا وارد شوید', 'erfansanat'); ?></h3>
                                <p class="mx-auto max-w-md text-xs leading-6 text-slate-600">
                                    <?php esc_html_e('جهت ثبت رسمی درخواست همکاری، حفظ امنیت اطلاعات رزومه و امکان پیگیری از طریق پنل کاربری، تکمیل فرم استخدام تنها برای اعضای سایت امکان‌پذیر است.', 'erfansanat'); ?>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                                <a href="<?php echo esc_url($recruitAuthUrl); ?>" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800">
                                    <span><?php esc_html_e('ثبت‌نام یا ورود به حساب کاربری', 'erfansanat'); ?></span>
                                </a>
                                <button type="button" data-auth-modal-open="true" data-auth-fallback-url="<?php echo esc_url($recruitAuthUrl); ?>" class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-xs font-extrabold text-slate-700 shadow-2xs transition-colors hover:border-emerald-300 hover:text-emerald-800 cursor-pointer">
                                    <span><?php esc_html_e('ورود سریع', 'erfansanat'); ?></span>
                                </button>
                            </div>
                        </div>
                    <?php else : ?>
                        <form id="recruitment-form" action="#" method="post" enctype="multipart/form-data" class="space-y-4">
                            <?php wp_nonce_field(\ErfanSanat\Theme\Forms\FormHandler::NONCE_ACTION, \ErfanSanat\Theme\Forms\FormHandler::NONCE_FIELD); ?>
                            <input type="text" name="<?php echo esc_attr(\ErfanSanat\Theme\Forms\FormHandler::HONEYPOT_FIELD); ?>" style="display:none !important;" tabindex="-1" autocomplete="off" aria-hidden="true" />
                            <div id="recruitment-form-feedback" role="status" aria-live="polite" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                            <div>
                                <label for="recruit-name" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('نام و نام خانوادگی *', 'erfansanat'); ?></label>
                                <input type="text" id="recruit-name" name="name" value="<?php echo esc_attr($prefillName); ?>" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="recruit-phone" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('شماره تماس مستقیم *', 'erfansanat'); ?></label>
                                    <input type="tel" id="recruit-phone" name="phone" value="<?php echo esc_attr($prefillPhone); ?>" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                                </div>
                                <div>
                                    <label for="recruit-email" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('پست الکترونیکی (اختیاری)', 'erfansanat'); ?></label>
                                    <input type="email" id="recruit-email" name="email" value="<?php echo esc_attr($prefillEmail); ?>" dir="ltr" placeholder="name@example.com" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 text-right focus:border-emerald-500 focus:bg-white focus:outline-none" />
                                </div>
                            </div>

                            <div>
                                <label for="recruit-position" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('جایگاه شغلی درخواستی *', 'erfansanat'); ?></label>
                                <select id="recruit-position" name="position" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                                    <?php foreach ($formPositions as $posItem) : ?>
                                        <option value="<?php echo esc_attr($posItem['value']); ?>"><?php echo esc_html($posItem['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="recruit-resume" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('فایل رزومه کاری (PDF، DOC یا DOCX — حداکثر ۵ مگابایت)', 'erfansanat'); ?></label>
                                <input type="file" id="recruit-resume" name="resume" accept=".pdf,.doc,.docx" class="w-full text-xs text-slate-500 file:mr-0 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer" />
                            </div>

                            <div>
                                <label for="recruit-notes" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('توضیحات تکمیلی یا پیام شما', 'erfansanat'); ?></label>
                                <textarea id="recruit-notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none"></textarea>
                            </div>

                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                                <span><?php esc_html_e('ارسال رزومه کاری', 'erfansanat'); ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif;
            break;
    endswitch;
endforeach;
$closeGrid();
?>

</main>

<?php
get_footer();
