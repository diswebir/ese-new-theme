<?php
/**
 * 404 Not Found Template (404.php).
 *
 * Modern, animated & minimal 404 page for Erfan Sanat theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('single')) :

$shopUrl     = function_exists('es_get_page_url') ? es_get_page_url('shop') : (function_exists('es_wc_page_url') ? es_wc_page_url('shop', home_url('/shop/')) : home_url('/shop/'));
$projectsUrl = es_get_page_url('projects');
$contactUrl  = function_exists('es_get_page_url') ? es_get_page_url('contact') : (function_exists('es_get_page_url_by_template')
    ? es_get_page_url_by_template('page-templates/page-contact.php', ['تماس-با-ما', 'contact-us', 'contact'], 'contact')
    : home_url('/contact/'));
$aboutUrl    = function_exists('es_get_page_url') ? es_get_page_url('about') : (function_exists('es_get_page_url_by_template')
    ? es_get_page_url_by_template('page-templates/page-about.php', ['درباره-ما', 'about-us', 'about'], 'about')
    : home_url('/about/'));
$blogUrl     = function_exists('es_get_page_url') ? es_get_page_url('blog') : (function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/'));
?>

<style>
/* Scoped 404 Animations */
@keyframes eseFloatSlow {
    0%, 100% {
        transform: translateY(0px) rotate(0deg);
    }
    50% {
        transform: translateY(-12px) rotate(0.6deg);
    }
}

@keyframes esePulseGlow {
    0%, 100% {
        opacity: 0.35;
        transform: scale(0.96);
    }
    50% {
        opacity: 0.75;
        transform: scale(1.04);
    }
}

@keyframes eseCircuitPulse {
    0%, 100% {
        stroke-dashoffset: 120;
        opacity: 0.3;
    }
    50% {
        stroke-dashoffset: 0;
        opacity: 0.9;
    }
}

@keyframes eseSparkle {
    0%, 100% {
        transform: scale(0.85);
        opacity: 0.4;
    }
    50% {
        transform: scale(1.15);
        opacity: 1;
        filter: drop-shadow(0 0 8px rgba(16, 185, 129, 0.7));
    }
}

.ese-404-hero {
    animation: eseFloatSlow 6s ease-in-out infinite;
}

.ese-pulse-ambient {
    animation: esePulseGlow 4s ease-in-out infinite;
}

.ese-sparkle-node {
    animation: eseSparkle 3s ease-in-out infinite;
}

.ese-circuit-line {
    stroke-dasharray: 60;
    animation: eseCircuitPulse 4s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
    .ese-404-hero,
    .ese-pulse-ambient,
    .ese-sparkle-node,
    .ese-circuit-line {
        animation: none !important;
    }
}
</style>

<main id="main-content" class="relative min-h-[75vh] flex items-center justify-center px-4 py-16 sm:py-24 lg:py-28 overflow-hidden">

    <!-- Ambient background light effects -->
    <div class="pointer-events-none absolute inset-0 -z-10 flex items-center justify-center" aria-hidden="true">
        <div class="ese-pulse-ambient h-[28rem] w-[28rem] sm:h-[34rem] sm:w-[34rem] rounded-full bg-gradient-to-tr from-emerald-200/30 via-teal-100/40 to-emerald-50/20 blur-3xl"></div>
    </div>

    <div class="relative z-10 w-full max-w-xl mx-auto text-center space-y-8">

        <?php if (!function_exists('es_is_on') || es_is_on('p404_badge_enabled', true)) : ?>
        <!-- 404 Status Pill -->
        <div class="inline-flex items-center justify-center">
            <div class="ese-status-badge inline-flex items-center gap-2.5 rounded-full border border-emerald-500/20 bg-emerald-50/80 px-4 py-1.5 text-xs font-bold text-emerald-900 shadow-xs backdrop-blur-sm">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                </span>
                <span><?php echo esc_html(function_exists('es_opt') ? es_opt('p404_badge_text', __('کد وضعیت ۴۰۴ • سیگنال یافت نشد (خارج از مدار)', 'erfansanat')) : __('کد وضعیت ۴۰۴ • سیگنال یافت نشد (خارج از مدار)', 'erfansanat')); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!function_exists('es_is_on') || es_is_on('p404_graphic_enabled', true)) : ?>
        <!-- 404 Graphic & Visual Centerpiece -->
        <div class="ese-404-hero relative mx-auto w-56 h-48 sm:w-64 sm:h-52 flex items-center justify-center select-none">
            <!-- Background Decorative Rings -->
            <div class="absolute inset-0 rounded-full border border-dashed border-emerald-300/40 opacity-70"></div>
            <div class="absolute inset-4 rounded-full border border-emerald-200/60 bg-gradient-to-b from-white/90 via-emerald-50/50 to-white/70 shadow-xl shadow-emerald-500/5 backdrop-blur-md"></div>

            <!-- Animated Tech Graphic (SVG Circuit / Plug Break) -->
            <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 240 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <!-- Circuit lines -->
                <path d="M20 100 H70 L95 65 H145 L170 100 H220" stroke="currentColor" stroke-width="1.5" class="text-emerald-500/30" />
                <path d="M20 100 H70 L95 65 H145 L170 100 H220" stroke="currentColor" stroke-width="2" class="text-emerald-500 ese-circuit-line" stroke-linecap="round" />
                
                <path d="M50 140 H85 L105 110 H135 L155 140 H190" stroke="currentColor" stroke-width="1" class="text-slate-300/60" stroke-dasharray="4 4" />
                
                <!-- Glowing Node Dots -->
                <circle cx="70" cy="100" r="3.5" class="fill-emerald-600 ese-sparkle-node" />
                <circle cx="170" cy="100" r="3.5" class="fill-emerald-600 ese-sparkle-node" />
                <circle cx="120" cy="40" r="3" class="fill-teal-500/80" />
            </svg>

            <!-- Big 404 Typography with Emerald Metallic Gradient -->
            <div class="relative z-10 flex items-center justify-center gap-1.5" dir="ltr" aria-hidden="true">
                <span class="text-6xl sm:text-7xl font-black tracking-tighter text-transparent bg-clip-text bg-gradient-to-br from-emerald-800 via-emerald-600 to-teal-700 drop-shadow-sm font-sans">
                    ۴
                </span>
                
                <!-- Disconnected Signal Icon instead of zero -->
                <div class="relative mx-1 flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white shadow-lg shadow-emerald-600/30 ese-sparkle-node">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-7 h-7 sm:w-8 sm:h-8" aria-hidden="true">
                        <path d="M2 2l20 20"></path>
                        <path d="M8.5 16.5a5 5 0 0 1 7 0"></path>
                        <path d="M5 12.5a10 10 0 0 1 4-2.5"></path>
                        <path d="M19 12.5a10 10 0 0 0-4-2.5"></path>
                        <line x1="12" y1="20" x2="12.01" y2="20"></line>
                    </svg>
                </div>

                <span class="text-6xl sm:text-7xl font-black tracking-tighter text-transparent bg-clip-text bg-gradient-to-br from-emerald-800 via-emerald-600 to-teal-700 drop-shadow-sm font-sans">
                    ۴
                </span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Headings and Description -->
        <div class="space-y-3">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight">
                <?php echo esc_html(function_exists('es_opt') ? es_opt('p404_title', __('صفحه مورد نظر در مدار نیست!', 'erfansanat')) : __('صفحه مورد نظر در مدار نیست!', 'erfansanat')); ?>
            </h1>
            <p class="text-xs sm:text-sm font-normal text-slate-500 leading-relaxed max-w-md mx-auto">
                <?php echo esc_html(function_exists('es_opt') ? es_opt('p404_desc', __('آدرسی که وارد کرده‌اید یافت نشد؛ ممکن است نشانی تغییر کرده یا موقتاً در دسترس نباشد. با پیوندهای زیر می‌توانید سریع به مقصد برسید.', 'erfansanat')) : __('آدرسی که وارد کرده‌اید یافت نشد؛ ممکن است نشانی تغییر کرده یا موقتاً در دسترس نباشد. با پیوندهای زیر می‌توانید سریع به مقصد برسید.', 'erfansanat')); ?>
            </p>
        </div>

        <?php if (!function_exists('es_is_on') || es_is_on('p404_actions_enabled', true)) : ?>
        <!-- Primary & Secondary Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs sm:text-sm font-black text-white shadow-md shadow-emerald-700/20 transition-all hover:from-emerald-800 hover:to-emerald-800 hover:shadow-lg hover:shadow-emerald-700/25 hover:-translate-y-0.5 active:translate-y-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                    <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path>
                    <path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                <span><?php esc_html_e('بازگشت به صفحه اصلی', 'erfansanat'); ?></span>
            </a>

            <a href="<?php echo esc_url($shopUrl); ?>" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs sm:text-sm font-black text-slate-700 shadow-2xs transition-all hover:border-emerald-300 hover:bg-slate-50 hover:text-emerald-800 hover:-translate-y-0.5 active:translate-y-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-600" aria-hidden="true">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                    <path d="M3 6h18"></path>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span><?php esc_html_e('فروشگاه محصولات', 'erfansanat'); ?></span>
            </a>
        </div>
        <?php endif; ?>

        <?php if (!function_exists('es_is_on') || es_is_on('p404_quick_links_enabled', true)) : ?>
        <!-- Quick Navigation Links (مسیریابی سریع) -->
        <div class="ese-quick-links pt-6 border-t border-slate-200/70 max-w-md mx-auto">
            <span class="block text-[11px] font-bold text-slate-400 mb-3">
                <?php esc_html_e('دسته‌بندی‌های پرکاربرد برای مسیریابی سریع:', 'erfansanat'); ?>
            </span>
            <div class="flex flex-wrap items-center justify-center gap-2">
                <a href="<?php echo esc_url($projectsUrl); ?>" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-slate-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                    <span><?php esc_html_e('پروژه‌ها و نمونه‌کارها', 'erfansanat'); ?></span>
                </a>

                <a href="<?php echo esc_url($blogUrl); ?>" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-slate-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"></path><path d="M6 6h10"></path><path d="M6 10h10"></path></svg>
                    <span><?php esc_html_e('مقالات و وبلاگ', 'erfansanat'); ?></span>
                </a>

                <a href="<?php echo esc_url($aboutUrl); ?>" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-slate-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span><?php esc_html_e('درباره ما', 'erfansanat'); ?></span>
                </a>

                <a href="<?php echo esc_url($contactUrl); ?>" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-slate-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <span><?php esc_html_e('تماس با پشتیبانی', 'erfansanat'); ?></span>
                </a>
            </div>
        </div>
        <?php endif; ?>

    </div>
</main>

<?php
endif;
get_footer();
