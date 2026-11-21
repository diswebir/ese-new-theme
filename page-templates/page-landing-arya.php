<?php
/**
 * Template Name: لندینگ درب‌بازکن آریا (Arya Landing)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSales = function_exists('es_option') ? (string) es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : '03191091011';
$shopUrl    = function_exists('es_wc_page_url') ? es_wc_page_url('shop', home_url('/shop/')) : home_url('/shop/');
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-16 lg:pt-36 lg:pb-20 border-b border-emerald-100">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.12), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="mb-6 inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    <?php esc_html_e('صفحه اصلی', 'erfansanat'); ?>
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('درب‌بازکن آریا', 'erfansanat'); ?></span>
                </span>
            </nav>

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
                            <span><?php esc_html_e('سفارش تلفنی مستقیم:', 'erfansanat'); ?></span>
                            <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSales) : $phoneSales); ?></span>
                        </a>

                        <a href="<?php echo esc_url($shopUrl); ?>" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-6 py-4 text-xs font-black text-slate-700 hover:border-emerald-300 hover:bg-slate-50 transition-colors">
                            <span><?php esc_html_e('مشاهده در فروشگاه آنلاین', 'erfansanat'); ?></span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative mx-auto aspect-square max-w-md overflow-hidden rounded-3xl border border-emerald-100 bg-white p-6 shadow-xl flex items-center justify-center">
                        <img src="<?php echo esc_url(es_asset('images/light-sphere.jpg')); ?>" alt="<?php esc_attr_e('درب بازکن کارتی آریا', 'erfansanat'); ?>" class="h-full w-full object-contain" />
                        <span class="absolute top-4 right-4 rounded-xl bg-emerald-800 px-3 py-1 font-mono text-[11px] font-bold text-white shadow-xs">
                            <?php esc_html_e('مدل Arya-1000', 'erfansanat'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Key Features -->
    <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <h2 class="text-2xl font-black text-slate-900 sm:text-3xl"><?php esc_html_e('ویژگی‌های برجسته درب‌بازکن آریا', 'erfansanat'); ?></h2>
            <p class="text-xs text-slate-500"><?php esc_html_e('طراحی مهندسی شده با سخت‌افزار ضد نویز و مصرف برق بهینه', 'erfansanat'); ?></p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(1) : '۱'); ?></span>
                <h3 class="text-base font-black text-slate-900"><?php esc_html_e('ظرفیت تا ۱۰۰۰ کاربر', 'erfansanat'); ?></h3>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('امکان تعریف ۱۰۰۰ عدد کارت یا تگ اختصاصی برای ساکنین و پرسنل بدون افت سرعت تشخیص.', 'erfansanat'); ?></p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(2) : '۲'); ?></span>
                <h3 class="text-base font-black text-slate-900"><?php esc_html_e('نصب بدون تعویض قفل', 'erfansanat'); ?></h3>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('به سادگی بر روی انواع آیفون‌های صوتی و تصویری (کوماکس، تابا، سیماران، الکتروپیک) متصل می‌شود.', 'erfansanat'); ?></p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(3) : '۳'); ?></span>
                <h3 class="text-base font-black text-slate-900"><?php esc_html_e('حذف تک‌کارت مفقودی', 'erfansanat'); ?></h3>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('قابلیت حذف کارت مفقود شده بدون نیاز به ریست کردن کل سیستم و کارت‌های سایر واحدها.', 'erfansanat'); ?></p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(4) : '۴'); ?></span>
                <h3 class="text-base font-black text-slate-900"><?php esc_html_e('۲۴ ماه گارانتی ESE', 'erfansanat'); ?></h3>
                <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('تولید شرکت دانش‌بنیان عرفان صنعت اصفهان با ۲۴ ماه گارانتی تعویض و پشتیبانی قطعات.', 'erfansanat'); ?></p>
            </div>
        </div>
    </section>

</main>

<?php
get_footer();
