<?php
/**
 * Template Name: برگه شرایط گارانتی و خدمات (Warranty)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSupport  = function_exists('es_option') ? (string) es_option('phone_support', '031-91091011') : '031-91091011';
$phoneClean    = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : '03191091011';
$warrantyTerms = trim((string) es_opt('warranty_terms', __('کلیه محصولات تولیدی عرفان صنعت دارای ۲۴ ماه گارانتی تعویض بدون قید و شرط در برابر نفوذ آب، گرد و غبار و سوختگی ال‌ای‌دی می‌باشند.', 'erfansanat')));
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    <?php esc_html_e('صفحه اصلی', 'erfansanat'); ?>
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('شرایط گارانتی و خدمات', 'erfansanat'); ?></span>
                </span>
            </nav>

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

    <!-- Warranty Terms & Support -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 space-y-12">
        <?php if ($warrantyTerms !== '') : ?>
            <div class="rounded-3xl border border-emerald-200/80 bg-white p-6 sm:p-8 shadow-xs space-y-3">
                <h2 class="text-base font-black text-emerald-900"><?php esc_html_e('ضوابط رسمی گارانتی و تعویض قطعات', 'erfansanat'); ?></h2>
                <div class="text-sm leading-8 text-slate-700">
                    <?php echo wp_kses_post(wpautop($warrantyTerms)); ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid gap-6 sm:grid-cols-3">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </div>
                <h2 class="text-base font-black text-slate-900"><?php esc_html_e('۲۴ ماه گارانتی تعویض ESE', 'erfansanat'); ?></h2>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('تعویض سریع قطعه معیوب بدون اتلاف وقت و بدون معطلی در خط تعمیر، برای تمامی تولیدات استاندارد کارخانه.', 'erfansanat'); ?></p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                </div>
                <h2 class="text-base font-black text-slate-900"><?php esc_html_e('۵ سال تأمین قطعات اصلی', 'erfansanat'); ?></h2>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('تضمین دسترسی کامل به چیپ‌ها، لنزها، درایورها و بردهای الکترونیکی اصلی تا ۵ سال پس از نصب پروژه.', 'erfansanat'); ?></p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                </div>
                <h2 class="text-base font-black text-slate-900"><?php esc_html_e('کنترل کیفیت ۴ مرحله‌ای (QC)', 'erfansanat'); ?></h2>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('تست غوطه‌وری در آب، تست شوک حرارتی، تست ولتاژ و تست پایداری رنگ قبل از بسته‌بندی نهایی در خط تولید.', 'erfansanat'); ?></p>
            </div>
        </div>

        <div class="rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-800 to-emerald-950 p-6 sm:p-10 text-white shadow-md flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-lg font-black sm:text-xl"><?php esc_html_e('نیاز به فعال‌سازی یا استعلام سریال گارانتی دارید؟', 'erfansanat'); ?></h2>
                <p class="text-xs leading-6 text-emerald-100"><?php esc_html_e('کارشناسان پشتیبانی فنی کارخانه آماده پاسخگویی و ارائه خدمات به شهرداری‌ها و پیمانکاران هستند.', 'erfansanat'); ?></p>
            </div>
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3.5 text-xs font-black text-emerald-950 transition-colors hover:bg-emerald-50">
                <span><?php esc_html_e('تماس با واحد گارانتی:', 'erfansanat'); ?></span>
                <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSupport) : $phoneSupport); ?></span>
            </a>
        </div>
    </section>

</main>

<?php
get_footer();
