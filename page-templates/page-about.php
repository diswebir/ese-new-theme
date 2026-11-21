<?php
/**
 * Template Name: برگه درباره ما (About Us)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSales = function_exists('es_option') ? (string) es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : '03191091011';
$email      = function_exists('es_option') ? (string) es_option('email_contact', 'info@erfansanat.com') : 'info@erfansanat.com';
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
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('درباره ما', 'erfansanat'); ?></span>
                </span>
            </nav>

            <div class="mt-6">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3.5 py-1 text-xs font-extrabold text-emerald-800">
                    <span><?php esc_html_e('شرکت دانش‌بنیان نورپردازی شهری', 'erfansanat'); ?></span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php echo esc_html(es_opt('about_hero_title', __('درباره شرکت عرفان صنعت اصفهان', 'erfansanat'))); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php echo esc_html(es_opt('about_hero_desc', __('بیش از دو دهه پیشگامی در طراحی، نوآوری و تولید صنعتی پیشرفته‌ترین سیستم‌های نورپردازی شهری و سازه‌های معماری در خاورمیانه.', 'erfansanat'))); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Content & Highlights -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12">
            <!-- Left Info (Col 7) -->
            <div class="space-y-6 lg:col-span-7">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs space-y-5">
                    <h2 class="text-xl font-black text-slate-900">
                        <?php esc_html_e('بیش از دو دهه پیشگامی در صنعت روشنایی ایران', 'erfansanat'); ?>
                    </h2>
                    <div class="ese-prose max-w-none text-[14.5px] leading-9 text-slate-600 space-y-4">
                        <?php
                        if (have_posts()) {
                            while (have_posts()) {
                                the_post();
                                $content = get_the_content();
                                if (!empty(trim((string) $content))) {
                                    the_content();
                                    wp_link_pages([
                                        'before'      => '<nav class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 text-xs font-bold text-slate-600" aria-label="' . esc_attr__('صفحه‌بندی برگه', 'erfansanat') . '"><span class="text-slate-400">' . esc_html__('صفحات:', 'erfansanat') . '</span>',
                                        'after'       => '</nav>',
                                        'link_before' => '<span class="rounded-lg border border-slate-200 px-3 py-1 hover:border-emerald-400 hover:text-emerald-700">',
                                        'link_after'  => '</span>',
                                    ]);
                                } else {
                                    echo '<p>' . esc_html__('شرکت عرفان صنعت اصفهان (ESE) از سال ۱۳۸۰ به عنوان یکی از پیشگامان صنعت نورپردازی و مبلمان شهری در ایران، با تکیه بر دانش بومی و تیم مهندسی خلاق، پروژه‌های ماندگاری را در بیش از ۱۰۰ شهر کشور به مرحله اجرا رسانده است.', 'erfansanat') . '</p>';
                                    echo '<p>' . esc_html__('تولیدات این مجموعه شامل انواع ریسه‌های هوشمند پیکسلی، المان‌های حجمی نوری، والواشرها و پوینت لایت‌های دارای درجه حفاظت IP68 است که با گارانتی تعویض ۲۴ ماهه و ۵ سال پشتیبانی قطعات عرضه می‌شوند.', 'erfansanat') . '</p>';
                                }
                            }
                        }
                        ?>
                    </div>
                </div>

                <!-- Core Values -->
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold mb-3"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(1) : '۱'); ?></span>
                        <h3 class="text-sm font-black text-slate-900 mb-1"><?php esc_html_e('تولید تمام‌دانش‌بنیان', 'erfansanat'); ?></h3>
                        <p class="text-xs leading-5 text-slate-500"><?php esc_html_e('طراحی صفر تا صد بردها و نرم‌افزارها در ایران', 'erfansanat'); ?></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold mb-3"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(2) : '۲'); ?></span>
                        <h3 class="text-sm font-black text-slate-900 mb-1"><?php esc_html_e('استاندارد IP68 واقعی', 'erfansanat'); ?></h3>
                        <p class="text-xs leading-5 text-slate-500"><?php esc_html_e('عایق‌بندی رزینی التراسونیک در برابر شدیدترین باران‌ها', 'erfansanat'); ?></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 font-bold mb-3"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num(3) : '۳'); ?></span>
                        <h3 class="text-sm font-black text-slate-900 mb-1"><?php esc_html_e('۲۴ ماه گارانتی تعویض', 'erfansanat'); ?></h3>
                        <p class="text-xs leading-5 text-slate-500"><?php esc_html_e('تعهد بی قید و شرط تعویض قطعه در صورت هرگونه نقص', 'erfansanat'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Right Certs & Numbers (Col 5) -->
            <div class="space-y-6 lg:col-span-5">
                <div class="rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-800 to-emerald-950 p-6 sm:p-8 text-white shadow-md space-y-6">
                    <h2 class="text-lg font-black border-b border-emerald-700/60 pb-3"><?php esc_html_e('عرفان صنعت در یک نگاه', 'erfansanat'); ?></h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-white/10 p-4 backdrop-blur-xs">
                            <span class="font-mono text-2xl font-black text-emerald-300">+۸۵۰</span>
                            <span class="block text-xs text-emerald-100 mt-1"><?php esc_html_e('پروژه موفق شهری', 'erfansanat'); ?></span>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-4 backdrop-blur-xs">
                            <span class="font-mono text-2xl font-black text-emerald-300">+۱۰۰</span>
                            <span class="block text-xs text-emerald-100 mt-1"><?php esc_html_e('شهر تحت پوشش', 'erfansanat'); ?></span>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-4 backdrop-blur-xs">
                            <span class="font-mono text-2xl font-black text-emerald-300">۲۴</span>
                            <span class="block text-xs text-emerald-100 mt-1"><?php esc_html_e('ماه گارانتی تعویض', 'erfansanat'); ?></span>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-4 backdrop-blur-xs">
                            <span class="font-mono text-2xl font-black text-emerald-300">ISO</span>
                            <span class="block text-xs text-emerald-100 mt-1">9001:2015</span>
                        </div>
                    </div>
                    <div class="space-y-3 pt-2">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="flex items-center justify-center gap-2 rounded-2xl bg-white py-3.5 text-xs font-black text-emerald-950 transition-colors hover:bg-emerald-50">
                            <span><?php esc_html_e('تماس با واحد فروش:', 'erfansanat'); ?></span>
                            <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneSales) : $phoneSales); ?></span>
                        </a>
                        <?php if (trim($email) !== '') : ?>
                            <a href="mailto:<?php echo esc_attr(trim($email)); ?>" dir="ltr" class="flex items-center justify-center gap-2 rounded-2xl border border-emerald-600/60 bg-emerald-900/40 py-2.5 text-xs font-bold text-emerald-100 transition-colors hover:bg-emerald-900/70">
                                <span><?php echo esc_html(trim($email)); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php
get_footer();
