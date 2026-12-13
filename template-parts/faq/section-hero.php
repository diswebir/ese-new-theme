<?php
/**
 * FAQ Page Section: Hero Banner, Bento Stats Card, Instant Search & Quick Chips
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

$phoneSupport = (string) es_opt('phone_support', '031-91091011');
$phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : preg_replace('/[^0-9+]/', '', $phoneSupport);
$phoneDisplay = function_exists('es_fa_num') ? es_fa_num(str_replace('-', ' - ', $phoneSupport)) : $phoneSupport;

$totalItemsFa = function_exists('es_fa_num') ? es_fa_num((string) $faqData['total_items']) : (string) $faqData['total_items'];
$totalCatsFa  = function_exists('es_fa_num') ? es_fa_num((string) $faqData['total_categories']) : (string) $faqData['total_categories'];

$quickChips = [
    __('گارانتی', 'erfansanat'),
    __('IP68', 'erfansanat'),
    __('ثبت سفارش', 'erfansanat'),
    __('پیش‌فاکتور', 'erfansanat'),
    __('شهرداری', 'erfansanat'),
];
?>
<section class="es-faq-hero relative overflow-hidden border-b border-emerald-200/70 bg-[#f5f8f6] pb-12 pt-28 lg:pb-14 lg:pt-36">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="es-faq-hero-glow"></div>
        <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        <div class="absolute -left-28 top-6 h-72 w-72 rounded-full bg-emerald-200/45 blur-[110px]"></div>
        <div class="absolute right-[10%] top-0 h-full w-px bg-gradient-to-b from-transparent via-emerald-300/25 to-transparent"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('سوالات متداول', 'erfansanat')]]]); ?>

        <div class="mt-6 grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <!-- Right Column: Headline, Description & Live Search -->
            <div class="min-w-0 lg:col-span-7">
                <?php if ($kicker !== '') : ?>
                    <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200/90 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                        <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                        <span><?php echo esc_html($kicker); ?></span>
                    </div>
                <?php endif; ?>

                <h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.45rem] lg:text-[2.85rem] lg:leading-[1.22]">
                    <?php echo wp_kses_post($title); ?>
                    <?php if ($titleHighlight !== '') : ?>
                        <span class="block text-emerald-700 sm:inline"><?php echo esc_html($titleHighlight); ?></span>
                    <?php endif; ?>
                </h1>

                <?php if ($desc !== '') : ?>
                    <p class="mt-4 max-w-2xl border-r-2 border-emerald-600/70 pr-4 text-[14.5px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">
                        <?php echo esc_html($desc); ?>
                    </p>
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

                        <div class="es-faq-quick-chips" aria-label="<?php esc_attr_e('جستجوهای پرتکرار', 'erfansanat'); ?>">
                            <span class="es-faq-quick-chips__label"><?php esc_html_e('جستجوی سریع:', 'erfansanat'); ?></span>
                            <?php foreach ($quickChips as $chip) : ?>
                                <button type="button" class="es-faq-quick-chip" data-faq-quick-search="<?php echo esc_attr($chip); ?>">
                                    <?php echo esc_html($chip); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div id="es-faq-search-status" class="es-faq-search-status" aria-live="polite" hidden></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Left Column: Architectural Bento Summary Card -->
            <div class="min-w-0 lg:col-span-5">
                <div class="es-faq-hero-bento">
                    <div class="es-faq-hero-bento__head">
                        <span class="es-faq-hero-bento__badge">
                            <span class="es-faq-stat-dot" aria-hidden="true"></span>
                            <?php esc_html_e('پایگاه دانش و پاسخگویی مشتریان', 'erfansanat'); ?>
                        </span>
                        <span class="es-faq-hero-bento__brand" dir="ltr">ESE SUPPORT</span>
                    </div>

                    <?php if ($statsEnabled) : ?>
                        <div class="es-faq-hero-bento__stats">
                            <div class="es-faq-hero-stat-card">
                                <span class="es-faq-hero-stat-card__num tabular-nums"><?php echo esc_html($totalItemsFa); ?></span>
                                <span class="es-faq-hero-stat-card__lbl"><?php esc_html_e('پرسش پاسخ‌داده‌شده', 'erfansanat'); ?></span>
                            </div>
                            <div class="es-faq-hero-stat-card">
                                <span class="es-faq-hero-stat-card__num tabular-nums"><?php echo esc_html($totalCatsFa); ?></span>
                                <span class="es-faq-hero-stat-card__lbl"><?php esc_html_e('محور تخصصی', 'erfansanat'); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="es-faq-hero-bento__footer">
                        <?php if ($statsEnabled && $badgeHours !== '') : ?>
                            <div class="es-faq-hero-bento__note">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                <span><?php echo esc_html($badgeHours); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="es-faq-hero-bento__actions">
                            <?php if ($phoneClean !== '') : ?>
                                <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="es-faq-hero-bento__call">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                    <span dir="ltr" class="tabular-nums"><?php echo esc_html($phoneDisplay); ?></span>
                                </a>
                            <?php endif; ?>
                            <a href="#faq-contact" class="es-faq-hero-bento__link">
                                <span><?php esc_html_e('ارسال پرسش جدید', 'erfansanat'); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
