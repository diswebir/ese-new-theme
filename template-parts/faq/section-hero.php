<?php
/**
 * FAQ Page Section: Hero Banner, Stats & Instant Live Search
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$faqData           = function_exists('es_get_faq_page_data') ? es_get_faq_page_data() : ['total_items' => 0, 'total_categories' => 0];
$kicker            = (string) es_opt('faq_page_kicker', __('راهنما و پاسخ به پرسش‌های شما', 'erfansanat'));
$title             = (string) es_opt('faq_page_title', __('سوالات متداول', 'erfansanat'));
$titleHighlight    = (string) es_opt('faq_page_title_highlight', __('مشتریان و کارفرمایان عرفان صنعت', 'erfansanat'));
$desc              = (string) es_opt('faq_page_desc', __('در این بخش، تمامی سوالات پرتکرار مشتریان عرفان صنعت درباره محصولات، خدمات، استانداردهای کیفیت، نحوه خرید و پروژه‌های شهری و صنعتی را پیدا خواهید کرد.', 'erfansanat'));
$searchEnabled     = !function_exists('es_is_on') || es_is_on('faq_page_search_enabled', true);
$statsEnabled      = !function_exists('es_is_on') || es_is_on('faq_page_hero_stats_enabled', true);
$searchPlaceholder = (string) es_opt('faq_page_search_placeholder', __('عبارت یا موضوع مورد نظر خود را جستجو کنید... (مثلاً: گارانتی، IP68، سفارش)', 'erfansanat'));
$badgeHours        = (string) es_opt('faq_page_hero_badge_hours', __('پاسخگویی سریع کارشناسان کارخانه', 'erfansanat'));

$totalItemsFa = function_exists('es_fa_num') ? es_fa_num((string) $faqData['total_items']) : (string) $faqData['total_items'];
$totalCatsFa  = function_exists('es_fa_num') ? es_fa_num((string) $faqData['total_categories']) : (string) $faqData['total_categories'];
?>
<section class="es-faq-hero relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-10 pt-28 lg:pb-12 lg:pt-34">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute inset-0" style="background-image:radial-gradient(960px 440px at 80% 0%, rgba(0,177,64,0.09), transparent 62%)"></div>
        <div class="light-dot-grid absolute inset-0 opacity-45"></div>
        <div class="absolute -left-24 top-10 h-64 w-64 rounded-full bg-emerald-200/40 blur-[100px]"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('سوالات متداول', 'erfansanat')]]]); ?>

        <div class="pt-6">
            <?php if ($kicker !== '') : ?>
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                    <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                    <span><?php echo esc_html($kicker); ?></span>
                </div>
            <?php endif; ?>

            <h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.5rem] lg:text-[2.9rem] lg:leading-[1.24]">
                <?php echo wp_kses_post($title); ?>
                <?php if ($titleHighlight !== '') : ?>
                    <span class="text-emerald-700"><?php echo esc_html($titleHighlight); ?></span>
                <?php endif; ?>
            </h1>

            <?php if ($desc !== '') : ?>
                <p class="mt-4 max-w-3xl border-r-2 border-emerald-500/60 pr-4 text-[14.5px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">
                    <?php echo esc_html($desc); ?>
                </p>
            <?php endif; ?>

            <?php if ($statsEnabled) : ?>
                <div class="es-faq-hero-stats mt-6">
                    <div class="es-faq-stat-pill">
                        <span class="es-faq-stat-dot" aria-hidden="true"></span>
                        <span><?php echo esc_html($totalItemsFa); ?> <?php esc_html_e('پرسش پاسخ‌داده‌شده', 'erfansanat'); ?></span>
                    </div>
                    <div class="es-faq-stat-pill">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h10"/></svg>
                        <span><?php echo esc_html($totalCatsFa); ?> <?php esc_html_e('محور تخصصی', 'erfansanat'); ?></span>
                    </div>
                    <?php if ($badgeHours !== '') : ?>
                        <div class="es-faq-stat-pill es-faq-stat-pill--muted">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <span><?php echo esc_html($badgeHours); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($searchEnabled) : ?>
                <div class="es-faq-search-wrap mt-6">
                    <label for="es-faq-search-input" class="screen-reader-text"><?php esc_html_e('جستجو در سوالات متداول', 'erfansanat'); ?></label>
                    <div class="es-faq-search-box">
                        <span class="es-faq-search-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </span>
                        <input
                            type="search"
                            id="es-faq-search-input"
                            class="es-faq-search-input"
                            placeholder="<?php echo esc_attr($searchPlaceholder); ?>"
                            autocomplete="off"
                        />
                        <button type="button" id="es-faq-search-clear" class="es-faq-search-clear" hidden aria-label="<?php esc_attr_e('پاک کردن جستجو', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <div id="es-faq-search-status" class="es-faq-search-status" aria-live="polite" hidden></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
