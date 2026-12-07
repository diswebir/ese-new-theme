<?php
/**
 * Template Name: برگه شرایط گارانتی و خدمات (Warranty)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSupport  = function_exists('es_option') ? (string) es_option('phone_support', '۰۳۱-۹۱۰۹۱۰۱۱') : '۰۳۱-۹۱۰۹۱۰۱۱';
$phoneClean    = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : '03191091011';
$warrantyTerms = trim((string) es_opt('warranty_terms', __('کلیه محصولات تولیدی عرفان صنعت دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار و سوختگی ال‌ای‌دی می‌باشند.', 'erfansanat')));
$showHero      = !function_exists('es_is_on') || es_is_on('warranty_page_hero_enabled', true);
$showTerms     = !function_exists('es_is_on') || es_is_on('warranty_page_terms_enabled', true);
$showCards     = !function_exists('es_is_on') || es_is_on('warranty_page_cards_enabled', true);
$showCta       = !function_exists('es_is_on') || es_is_on('warranty_page_cta_enabled', true);
$defaultSectionOrder = ['hero', 'terms', 'cards', 'cta'];
$sectionOrder = function_exists('es_resolve_section_order')
    ? es_resolve_section_order('warranty_page_sections_order', $defaultSectionOrder)
    : $defaultSectionOrder;
$warrantyCards = function_exists('es_rows') ? es_rows('warranty_page_cards') : [];
if (empty($warrantyCards)) {
    $warrantyCards = [
        ['title' => __('۲۴ ماه گارانتی تعویض ESE', 'erfansanat'), 'desc' => __('تعویض سریع قطعه معیوب بدون اتلاف وقت و بدون معطلی در خط تعمیر، برای تمامی تولیدات استاندارد کارخانه.', 'erfansanat')],
        ['title' => __('۵ سال تأمین قطعات اصلی', 'erfansanat'), 'desc' => __('تضمین دسترسی کامل به چیپ‌ها، لنزها، درایورها و بردهای الکترونیکی اصلی تا ۵ سال پس از نصب پروژه.', 'erfansanat')],
        ['title' => __('کنترل کیفیت ۴ مرحله‌ای (QC)', 'erfansanat'), 'desc' => __('تست غوطه‌وری در آب، تست شوک حرارتی، تست ولتاژ و تست پایداری رنگ قبل از بسته‌بندی نهایی در خط تولید.', 'erfansanat')],
    ];
}
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

<?php
$inContainer   = false;
$openContainer = static function () use (&$inContainer): void {
    if (!$inContainer) {
        echo '<section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 space-y-12">';
        $inContainer = true;
    }
};
$closeContainer = static function () use (&$inContainer): void {
    if ($inContainer) {
        echo '</section>';
        $inContainer = false;
    }
};

foreach ($sectionOrder as $sectionSlug) :
    switch ($sectionSlug) :
        case 'hero':
            $closeContainer();
            if ($showHero) : ?>
    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('شرایط گارانتی و خدمات', 'erfansanat')]]]); ?>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php echo esc_html(es_opt('warranty_hero_title', __('شرایط گارانتی ۲۴ ماهه تعویض و خدمات پس از فروش', 'erfansanat'))); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php echo esc_html(es_opt('warranty_hero_desc', __('آرامش خاطر مدیران شهری، پیمانکاران و خریداران با تعهد رسمی کارخانه عرفان صنعت اصفهان.', 'erfansanat'))); ?>
                </p>
            </div>
        </div>
    </section>
            <?php endif;
            break;

        case 'terms':
            if ($showTerms && $warrantyTerms !== '') :
                $openContainer(); ?>
            <div class="rounded-3xl border border-emerald-200/80 bg-white p-6 sm:p-8 shadow-xs space-y-3">
                <h2 class="text-base font-black text-emerald-900"><?php esc_html_e('ضوابط رسمی گارانتی و تعویض قطعات', 'erfansanat'); ?></h2>
                <div class="text-sm leading-8 text-slate-700">
                    <?php echo wp_kses_post(wpautop($warrantyTerms)); ?>
                </div>
            </div>
            <?php endif;
            break;

        case 'cards':
            if ($showCards && !empty($warrantyCards)) :
                $openContainer(); ?>
        <div class="grid gap-6 sm:grid-cols-3">
            <?php foreach ($warrantyCards as $wCard) : ?>
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </div>
                <h2 class="text-base font-black text-slate-900"><?php echo esc_html($wCard['title'] ?? ''); ?></h2>
                <p class="text-xs leading-6 text-slate-600"><?php echo esc_html($wCard['desc'] ?? ''); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
            <?php endif;
            break;

        case 'cta':
            if ($showCta) :
                $openContainer(); ?>
        <div class="rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-800 to-emerald-950 p-6 sm:p-10 text-white shadow-md flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-lg font-black sm:text-xl"><?php echo esc_html(es_opt('warranty_page_cta_title', __('نیاز به فعال‌سازی یا استعلام سریال گارانتی دارید؟', 'erfansanat'))); ?></h2>
                <p class="text-xs leading-6 text-emerald-100"><?php echo esc_html(es_opt('warranty_page_cta_desc', __('کارشناسان پشتیبانی فنی کارخانه آماده پاسخگویی و ارائه خدمات به شهرداری‌ها و پیمانکاران هستند.', 'erfansanat'))); ?></p>
            </div>
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3.5 text-xs font-black text-emerald-950 transition-colors hover:bg-emerald-50">
                <span><?php esc_html_e('تماس با واحد گارانتی:', 'erfansanat'); ?></span>
                <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSupport) : $phoneSupport); ?></span>
            </a>
        </div>
            <?php endif;
            break;
    endswitch;
endforeach;
$closeContainer();
?>

</main>

<?php
get_footer();
