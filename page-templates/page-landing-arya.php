<?php
/**
 * Template Name: لندینگ درب‌بازکن آریا (Arya Landing)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSales   = function_exists('es_option') ? (string) es_option('phone_sales', '۰۹۱۳۷۹۷۶۹۱۵') : '۰۹۱۳۷۹۷۶۹۱۵';
$phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : '03191091011';
$shopUrl      = function_exists('es_wc_page_url') ? es_wc_page_url('shop', home_url('/shop/')) : home_url('/shop/');
$showHero     = !function_exists('es_is_on') || es_is_on('arya_hero_enabled', true);
$showFeatures = !function_exists('es_is_on') || es_is_on('arya_features_enabled', true);
$defaultSectionOrder = ['hero', 'features'];
$sectionOrder = function_exists('es_resolve_section_order')
    ? es_resolve_section_order('arya_sections_order', $defaultSectionOrder)
    : $defaultSectionOrder;
$aryaFallbackImg = function_exists('es_asset') ? es_asset('images/light-sphere.jpg') : '';
$aryaImgOpt      = trim((string) es_opt('arya_image', ''));
$aryaImgId       = 0;
$aryaImage       = $aryaFallbackImg;

if ($aryaImgOpt !== '') {
    if (is_numeric($aryaImgOpt) && (int) $aryaImgOpt > 0) {
        $candidateId = (int) $aryaImgOpt;
        $resolvedAtt = function_exists('wp_get_attachment_image_url')
            ? (string) wp_get_attachment_image_url($candidateId, 'large')
            : '';
        if ($resolvedAtt !== '') {
            $aryaImgId = $candidateId;
            $aryaImage = $resolvedAtt;
        }
    } else {
        $resolvedUrl = function_exists('es_resolve_url')
            ? es_resolve_url($aryaImgOpt, $aryaFallbackImg)
            : $aryaImgOpt;
        if ($resolvedUrl !== '') {
            $aryaImage = $resolvedUrl;
            if (function_exists('attachment_url_to_postid')) {
                $matchedId = (int) attachment_url_to_postid((string) strtok($resolvedUrl, '?#'));
                if ($matchedId > 0) {
                    $aryaImgId = $matchedId;
                }
            }
        }
    }
}
$aryaBadge    = es_opt('arya_model_badge', __('مدل Arya-1000', 'erfansanat'));
$defaultAryaFeatures = [
    ['title' => __('ظرفیت تا ۱۰۰۰ کاربر', 'erfansanat'), 'desc' => __('امکان تعریف ۱۰۰۰ عدد کارت یا تگ اختصاصی برای ساکنین و پرسنل بدون افت سرعت تشخیص.', 'erfansanat')],
    ['title' => __('نصب بدون تعویض قفل', 'erfansanat'), 'desc' => __('به سادگی بر روی انواع آیفون‌های صوتی و تصویری (کوماکس، تابا، سیماران، الکتروپیک) متصل می‌شود.', 'erfansanat')],
    ['title' => __('حذف تک‌کارت مفقودی', 'erfansanat'), 'desc' => __('قابلیت حذف کارت مفقود شده بدون نیاز به ریست کردن کل سیستم و کارت‌های سایر واحدها.', 'erfansanat')],
    ['title' => __('۲۴ ماه گارانتی ESE', 'erfansanat'), 'desc' => __('تولید شرکت دانش‌بنیان عرفان صنعت اصفهان با ۲۴ ماه گارانتی تعویض و پشتیبانی قطعات.', 'erfansanat')],
];
$aryaFeatures = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('arya_features', $defaultAryaFeatures)
    : $defaultAryaFeatures;
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

<?php
foreach ($sectionOrder as $sectionSlug) :
    switch ($sectionSlug) :
        case 'hero':
            if ($showHero) : ?>
    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-16 lg:pt-36 lg:pb-20 border-b border-emerald-100">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.12), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('درب‌بازکن آریا', 'erfansanat')]], 'class' => 'mb-6']); ?>

            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-xs font-black text-emerald-800 shadow-2xs">
                        <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                        <span><?php echo esc_html(es_opt('arya_kicker', __('نسل جدید درب‌بازکن‌های کارتی و ریموتی ESE', 'erfansanat'))); ?></span>
                    </div>

                    <h1 class="text-3xl font-black leading-tight text-slate-950 sm:text-4xl lg:text-5xl">
                        <?php echo wp_kses_post(es_opt('arya_title', __('درب‌بازکن کارتی و ریموتی <span class="text-emerald-700">آریا</span>؛ نهایت امنیت و سهولت', 'erfansanat'))); ?>
                    </h1>

                    <p class="text-sm font-medium leading-8 text-slate-600 sm:text-base">
                        <?php echo esc_html(es_opt('arya_desc', __('بدون نیاز به تعویض قفل یا سیم‌کشی مجدد! درب ساختمان، مجتمع مسکونی یا دفتر کار خود را با کارت RFID، تگ جاسوئیچی یا ریموت کنترل باز کنید.', 'erfansanat'))); ?>
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-7 py-4 text-xs font-black text-white shadow-lg shadow-emerald-700/25 transition-all hover:from-emerald-800 hover:to-emerald-800">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            <span><?php echo esc_html(es_opt('arya_btn_primary', __('سفارش تلفنی مستقیم:', 'erfansanat'))); ?></span>
                            <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSales) : $phoneSales); ?></span>
                        </a>

                        <a href="<?php echo esc_url($shopUrl); ?>" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-6 py-4 text-xs font-black text-slate-700 hover:border-emerald-300 hover:bg-slate-50 transition-colors">
                            <span><?php echo esc_html(es_opt('arya_btn_secondary', __('مشاهده در فروشگاه آنلاین', 'erfansanat'))); ?></span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative mx-auto aspect-square max-w-md overflow-hidden rounded-3xl border border-emerald-100 bg-white p-6 shadow-xl flex items-center justify-center">
                        <?php
                        $aryaAlt = __('درب بازکن کارتی آریا', 'erfansanat');
                        if (function_exists('es_render_image')) {
                            echo es_render_image($aryaImgId, (string) $aryaImage, 'large', [
                                'alt'      => $aryaAlt,
                                'class'    => 'h-full w-full object-contain',
                                'loading'  => 'eager',
                                'decoding' => 'async',
                            ]);
                        } else {
                            $aryaSizeAttrs = function_exists('es_image_size_attributes') ? es_image_size_attributes((string) $aryaImage) : '';
                            echo '<img src="' . esc_url((string) $aryaImage) . '" alt="' . esc_attr($aryaAlt) . '" class="h-full w-full object-contain"' . $aryaSizeAttrs . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only)
                        }
                        ?>
                        <span class="absolute top-4 right-4 rounded-xl bg-emerald-800 px-3 py-1 font-mono text-[11px] font-bold text-white shadow-xs">
                            <?php echo esc_html($aryaBadge); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
            <?php endif;
            break;

        case 'features':
            if ($showFeatures && !empty($aryaFeatures)) : ?>
    <!-- Key Features -->
    <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <h2 class="text-2xl font-black text-slate-900 sm:text-3xl"><?php esc_html_e('ویژگی‌های برجسته درب‌بازکن آریا', 'erfansanat'); ?></h2>
            <p class="text-xs text-slate-500"><?php esc_html_e('طراحی مهندسی شده با سخت‌افزار ضد نویز و مصرف برق بهینه', 'erfansanat'); ?></p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($aryaFeatures as $idx => $feat) : ?>
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($idx + 1) : (string) ($idx + 1)); ?></span>
                <h3 class="text-base font-black text-slate-900"><?php echo esc_html($feat['title'] ?? ''); ?></h3>
                <p class="text-xs leading-6 text-slate-600"><?php echo esc_html($feat['desc'] ?? ''); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
            <?php endif;
            break;
    endswitch;
endforeach;
?>

</main>

<?php
get_footer();
