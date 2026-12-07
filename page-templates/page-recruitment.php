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

$openJobs = function_exists('es_rows') ? es_rows('recruit_jobs') : [];
if (empty($openJobs)) {
    $openJobs = [
        [
            'title' => __('مهندس الکترونیک و میکروکنترلر (R&D)', 'erfansanat'),
            'dept'  => __('واحد تحقیق و توسعه', 'erfansanat'),
            'type'  => __('تمام وقت · اصفهان', 'erfansanat'),
            'desc'  => __('تسلط بر طراحی مدارهای دیجیتال، برنامه‌نویسی STM32 / ARM و پروتکل‌های نوری DMX512 و SPI.', 'erfansanat'),
        ],
        [
            'title' => __('کارشناس فروش سازمانی و مناقصات', 'erfansanat'),
            'dept'  => __('واحد بازرگانی و فروش', 'erfansanat'),
            'type'  => __('تمام وقت · اصفهان', 'erfansanat'),
            'desc'  => __('آشنا با سامانه تدارکات الکترونیکی دولت (ستاد)، فرآیندهای مناقصات شهرداری‌ها و روابط عمومی قوی.', 'erfansanat'),
        ],
        [
            'title' => __('تکنسین مونتاژ و کنترل کیفیت (QC)', 'erfansanat'),
            'dept'  => __('خطوط تولید کارخانه', 'erfansanat'),
            'type'  => __('تمام وقت · شهرک صنعتی برق و الکترونیک', 'erfansanat'),
            'desc'  => __('آشنا با مونتاژ بردهای الکترونیکی، آزمون‌های تست عایق IP68 و استانداردسازی صنعتی.', 'erfansanat'),
        ],
    ];
}
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

<?php
$jobsPos             = array_search('jobs', $sectionOrder, true);
$formPos             = array_search('form', $sectionOrder, true);
$jobsAndFormGrouped  = $showJobs && $showForm && $jobsPos !== false && $formPos !== false && abs((int) $jobsPos - (int) $formPos) === 1;
$colSpanClass        = $jobsAndFormGrouped ? 'lg:col-span-6' : 'lg:col-span-12';
$inGrid              = false;
$openGrid            = static function () use (&$inGrid): void {
    if (!$inGrid) {
        echo '<section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16"><div class="grid gap-10 lg:grid-cols-12">';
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
            if ($showHero) : ?>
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
            <!-- Jobs List -->
            <div class="space-y-4 <?php echo esc_attr($colSpanClass); ?>">
                <h2 class="text-lg font-black text-slate-900 mb-4"><?php esc_html_e('موقعیت‌های شغلی فعال', 'erfansanat'); ?></h2>
                <?php foreach ($openJobs as $job) : ?>
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3 hover:border-emerald-300 transition-all">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-0.5 text-xs font-extrabold text-emerald-800"><?php echo esc_html($job['dept'] ?? ''); ?></span>
                            <span class="text-xs text-slate-400 font-bold"><?php echo esc_html($job['type'] ?? ''); ?></span>
                        </div>
                        <h3 class="text-base font-black text-slate-900"><?php echo esc_html($job['title'] ?? ''); ?></h3>
                        <p class="text-xs leading-6 text-slate-600"><?php echo esc_html($job['desc'] ?? ''); ?></p>
                    </div>
                <?php endforeach; ?>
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

                    <form id="recruitment-form" action="#" method="post" enctype="multipart/form-data" class="space-y-4">
                        <?php wp_nonce_field(\ErfanSanat\Theme\Forms\FormHandler::NONCE_ACTION, \ErfanSanat\Theme\Forms\FormHandler::NONCE_FIELD); ?>
                        <input type="text" name="<?php echo esc_attr(\ErfanSanat\Theme\Forms\FormHandler::HONEYPOT_FIELD); ?>" style="display:none !important;" tabindex="-1" autocomplete="off" aria-hidden="true" />
                        <div id="recruitment-form-feedback" role="status" aria-live="polite" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                        <div>
                            <label for="recruit-name" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('نام و نام خانوادگی *', 'erfansanat'); ?></label>
                            <input type="text" id="recruit-name" name="name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="recruit-phone" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('شماره تماس مستقیم *', 'erfansanat'); ?></label>
                                <input type="tel" id="recruit-phone" name="phone" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>
                            <div>
                                <label for="recruit-email" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('پست الکترونیکی (اختیاری)', 'erfansanat'); ?></label>
                                <input type="email" id="recruit-email" name="email" dir="ltr" placeholder="name@example.com" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 text-right focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>
                        </div>

                        <div>
                            <label for="recruit-position" class="block text-xs font-bold text-slate-700 mb-1.5"><?php esc_html_e('موقعیت شغلی درخواستی *', 'erfansanat'); ?></label>
                            <select id="recruit-position" name="position" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                                <option value="<?php esc_attr_e('الکترونیک و R&D', 'erfansanat'); ?>"><?php esc_html_e('مهندس الکترونیک و میکروکنترلر', 'erfansanat'); ?></option>
                                <option value="<?php esc_attr_e('فروش و بازرگانی', 'erfansanat'); ?>"><?php esc_html_e('کارشناس فروش سازمانی', 'erfansanat'); ?></option>
                                <option value="<?php esc_attr_e('مونتاژ و QC', 'erfansanat'); ?>"><?php esc_html_e('تکنسین مونتاژ و کنترل کیفیت', 'erfansanat'); ?></option>
                                <option value="<?php esc_attr_e('سایر', 'erfansanat'); ?>"><?php esc_html_e('سایر تخصص‌ها (رزومه آزاد)', 'erfansanat'); ?></option>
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
