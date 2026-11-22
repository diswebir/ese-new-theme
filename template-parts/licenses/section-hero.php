<?php
/**
 * Licenses Page Section: Hero Banner
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$badge = (string) es_opt('licenses_hero_badge', __('گواهینامه‌ها، استانداردها و تاییدیه‌های رسمی', 'erfansanat'));
$title = (string) es_opt('licenses_hero_title', __('مجوزها و افتخارات <span class="text-emerald-700">شرکت دانش‌بنیان عرفان صنعت اصفهان</span>', 'erfansanat'));
$desc  = (string) es_opt('licenses_hero_desc', __('پشتوانه بیش از دو دهه تولید صنعتی؛ از گواهی دانش‌بنیان معاونت علمی ریاست جمهوری و استاندارد مدیریت کیفیت ISO 9001:2015 تا گواهی‌های آزمایشگاهی IP67 / IP68 و کدهای بین‌المللی GS1', 'erfansanat'));
?>
<section class="relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-10 pt-28 lg:pb-12 lg:pt-34">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute inset-0" style="background-image:radial-gradient(900px 420px at 80% 0%, rgba(0,177,64,0.09), transparent 62%)"></div>
        <div class="light-dot-grid absolute inset-0 opacity-45"></div>
        <div class="absolute -left-24 top-10 h-64 w-64 rounded-full bg-emerald-200/40 blur-[100px]"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('مجوزها و افتخارات', 'erfansanat')]]]); ?>

        <div class="pt-6">
            <?php if ($badge !== '') : ?>
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html($badge); ?></span>
                </div>
            <?php endif; ?>

            <h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.5rem] lg:text-[2.9rem] lg:leading-[1.24]">
                <?php echo wp_kses_post($title); ?>
            </h1>

            <?php if ($desc !== '') : ?>
                <p class="mt-4 max-w-3xl border-r-2 border-emerald-500/60 pr-4 text-[14.5px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">
                    <?php echo esc_html($desc); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>
