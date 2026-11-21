<?php
/**
 * Template Name: برگه خدمات و راهکارها (Services)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSales  = function_exists('es_option') ? (string) es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean  = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : '03191091011';
$projectsUrl = get_post_type_archive_link('projects') ?: home_url('/projects/');

$services = [
    [
        'title' => __('نورپردازی میدان و المان‌های شهری', 'erfansanat'),
        'desc'  => __('طراحی و ساخت المان‌های نوری غول‌پیکر، درختان نوری فول‌کالر، گوی‌های نوری و خورشیدنما برای میادین اصلی شهرها.', 'erfansanat'),
        'slug'  => 'square-lighting',
        'icon'  => 'sparkles',
    ],
    [
        'title' => __('نورپردازی خیابان، بلوار و آذین‌بندی درختان', 'erfansanat'),
        'desc'  => __('اجرای ریسه‌های پیکسلی ضدآب IP68، ریسه‌های سوزنی و بلوطی با قابلیت هماهنگ‌سازی (Sync) در طول بلوارها.', 'erfansanat'),
        'slug'  => 'street-lighting',
        'icon'  => 'trees',
    ],
    [
        'title' => __('نورپردازی پل‌ها و تقاطع‌های غیرهمسطح', 'erfansanat'),
        'desc'  => __('نورپردازی دینامیک عرشه، پایه‌ها و قوس پل‌های بتنی و کابلی با پروژکتورهای زاویه‌بسته و والواشرهای پرقدرت.', 'erfansanat'),
        'slug'  => 'bridge-lighting',
        'icon'  => 'cable',
    ],
    [
        'title' => __('نورپردازی نمای ساختمان و مدیا نما (Media Facade)', 'erfansanat'),
        'desc'  => __('تبدیل نمای مجتمع‌های تجاری و اداری به نمایشگرهای نوری بزرگ با پوینت لایت‌های پیکسلی و کنترل هوشمند آنلاین.', 'erfansanat'),
        'slug'  => 'building-lighting',
        'icon'  => 'building',
    ],
    [
        'title' => __('ساخت تونل‌های نوری و سازه‌های حجمی تعاملی', 'erfansanat'),
        'desc'  => __('طراحی، محاسبات فونداسیون، جوشکاری صنعتی و تجهیز تونل‌های نوری کمانی و قلبی با برنامه‌ریزی افکت‌های مناسبتی.', 'erfansanat'),
        'slug'  => 'element-lighting',
        'icon'  => 'arch',
    ],
];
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
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('خدمات مهندسی', 'erfansanat'); ?></span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php esc_html_e('خدمات تخصصی طراحی، ساخت و اجرای نورپردازی شهری', 'erfansanat'); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php esc_html_e('ارائه راهکارهای جامع و کلیدتحویل از مدلسازی ۳ بعدی و شبیه‌سازی Dialux تا ساخت صنعتی سازه و راه‌اندازی نرم‌افزاری در محل پروژه.', 'erfansanat'); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Services Grid -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16 space-y-12">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($services as $srv) : ?>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs flex flex-col justify-between space-y-5 hover:border-emerald-300 transition-all">
                    <div class="space-y-3">
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <h2 class="text-lg font-black text-slate-900"><?php echo esc_html($srv['title']); ?></h2>
                        <p class="text-xs leading-6 text-slate-600"><?php echo esc_html($srv['desc']); ?></p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <a href="<?php echo esc_url($projectsUrl); ?>" class="text-xs font-black text-emerald-700 hover:text-emerald-800 flex items-center gap-1">
                            <span><?php esc_html_e('مشاهده پروژه‌های اجراشده', 'erfansanat'); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Consultation Banner -->
        <div class="rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-800 to-emerald-950 p-6 sm:p-10 text-white shadow-md flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-lg font-black sm:text-xl"><?php esc_html_e('پروژه نورپردازی جدیدی در دست اقدام دارید؟', 'erfansanat'); ?></h2>
                <p class="text-xs leading-6 text-emerald-100"><?php esc_html_e('مهندسان عرفان صنعت در تمام مراحل از برآورد متریال و طراحی اولیه تا راه‌اندازی و گارانتی در کنار شما هستند.', 'erfansanat'); ?></p>
            </div>
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3.5 text-xs font-black text-emerald-950 transition-colors hover:bg-emerald-50">
                <span><?php esc_html_e('مشاوره مهندسی:', 'erfansanat'); ?></span>
                <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSales) : $phoneSales); ?></span>
            </a>
        </div>
    </section>

</main>

<?php
get_footer();
