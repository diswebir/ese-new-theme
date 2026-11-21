<?php
/**
 * Template Name: برگه مجوزها و افتخارات (Licenses & Honors)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$contactUrl = function_exists('es_get_page_url_by_template')
    ? es_get_page_url_by_template('page-templates/page-contact.php', ['تماس-با-ما', 'contact-us', 'contact'], 'contact')
    : home_url('/contact/');

$licenses = [
    [
        'title' => __('گواهی شرکت دانش‌بنیان', 'erfansanat'),
        'issuer' => __('معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری', 'erfansanat'),
        'desc' => __('تأییدیه سطح فناوری در حوزه طراحی و تولید تجهیزات پیشرفته الکترونیک و سیستم‌های کنترل هوشمند نورپردازی شهری.', 'erfansanat'),
        'badge' => __('دانش‌بنیان', 'erfansanat'),
    ],
    [
        'title' => __('گواهینامه بین‌المللی ISO 9001:2015', 'erfansanat'),
        'issuer' => __('سیستم مدیریت کیفیت بین‌المللی (QMS)', 'erfansanat'),
        'desc' => __('استقرار کامل نظام مدیریت کیفیت در تمامی فرآیندهای طراحی، مهندسی، تأمین قطعات، خطوط تولید و خدمات پس از فروش.', 'erfansanat'),
        'badge' => 'ISO 9001',
    ],
    [
        'title' => __('گواهی آزمون درجه حفاظت نفوذپذیری IP67 و IP68', 'erfansanat'),
        'issuer' => __('آزمایشگاه‌های مرجع و همکار استاندارد ایران', 'erfansanat'),
        'desc' => __('تأییدیه مقاومت کامل در برابر غوطه‌وری مداوم در آب، نفوذ گرد و غبار، اشعه UV و شوک‌های حرارتی در شرایط اقلیمی سخت.', 'erfansanat'),
        'badge' => 'IP68 Certified',
    ],
    [
        'title' => __('پروانه بهره‌برداری صنعتی', 'erfansanat'),
        'issuer' => __('وزارت صنعت، معدن و تجارت', 'erfansanat'),
        'desc' => __('مجوز رسمی تولید صنعتی انواع ریسه، پوینت لایت، پروژکتور و المان‌های نورپردازی شهری در شهرک صنعتی برق و الکترونیک اصفهان.', 'erfansanat'),
        'badge' => __('صمت', 'erfansanat'),
    ],
    [
        'title' => __('عضویت در سامانه تدارکات الکترونیکی دولت (ستاد)', 'erfansanat'),
        'issuer' => __('مرکز توسعه تجارت الکترونیکی', 'erfansanat'),
        'desc' => __('ثبت رسمی در سامانه ستاد ایران با کد اختصاصی جهت شرکت در مناقصات، استعلام‌ها و معاملات رسمی شهرداری‌ها و سازمان‌های دولتی.', 'erfansanat'),
        'badge' => __('سامانه ستاد', 'erfansanat'),
    ],
    [
        'title' => __('عضویت رسمی در سامانه بین‌المللی GS1 و ایران‌کد', 'erfansanat'),
        'issuer' => __('مرکز ملی شماره‌گذاری کالا و خدمات', 'erfansanat'),
        'desc' => __('دارای کدهای اختصاصی GTIN و ایران‌کد برای تمامی خطوط تولید جهت درج در فاکتورهای رسمی و بارنامه‌های صادراتی.', 'erfansanat'),
        'badge' => 'GS1 & IranCode',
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
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('مجوزها و افتخارات', 'erfansanat'); ?></span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php esc_html_e('مجوزها، استانداردها و افتخارات ملی عرفان صنعت', 'erfansanat'); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php esc_html_e('اسناد رسمی اعتبار، گواهینامه‌های بین‌المللی کیفیت و آزمون‌های آزمایشگاهی محصولات ESE جهت درج در اسناد مناقصات و قراردادهای دولتی.', 'erfansanat'); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Licenses Grid -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($licenses as $lic) : ?>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs flex flex-col justify-between space-y-4 hover:border-emerald-300 transition-all">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1 font-mono text-[11px] font-black text-emerald-800">
                                <?php echo esc_html($lic['badge']); ?>
                            </span>
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-50 text-emerald-700" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                            </span>
                        </div>

                        <h2 class="text-base font-black text-slate-900 mb-1">
                            <?php echo esc_html($lic['title']); ?>
                        </h2>
                        <span class="block text-xs font-bold text-slate-400 mb-3">
                            <?php esc_html_e('مرجع صادرکننده:', 'erfansanat'); ?> <?php echo esc_html($lic['issuer']); ?>
                        </span>
                        <p class="text-xs leading-6 text-slate-600">
                            <?php echo esc_html($lic['desc']); ?>
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-emerald-800">
                        <span><?php esc_html_e('دارای اصالت و استعلام معتبر', 'erfansanat'); ?></span>
                        <span><?php esc_html_e('✓ فعال', 'erfansanat'); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-12 rounded-3xl border border-emerald-200/80 bg-emerald-50/50 p-6 sm:p-8 text-center max-w-3xl mx-auto space-y-3">
            <h2 class="text-base font-black text-emerald-950"><?php esc_html_e('نیاز به دریافت تصویر برابر اصل اسناد و گواهینامه‌ها دارید؟', 'erfansanat'); ?></h2>
            <p class="text-xs leading-6 text-slate-600"><?php esc_html_e('جهت ارائه مدارک در مناقصات شهرداری‌ها و سازمان‌های دولتی، با دفتر حقوقی و بازرگانی کارخانه تماس حاصل فرمایید.', 'erfansanat'); ?></p>
            <a href="<?php echo esc_url($contactUrl); ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800">
                <?php esc_html_e('درخواست مدارک رسمی ←', 'erfansanat'); ?>
            </a>
        </div>
    </section>

</main>

<?php
get_footer();
