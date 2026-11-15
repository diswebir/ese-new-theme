<?php
/**
 * Template Name: برگه فرصت‌های شغلی و استخدام (Recruitment)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$openJobs = [
    [
        'title' => 'مهندس الکترونیک و میکروکنترلر (R&D)',
        'dept' => 'واحد تحقیق و توسعه',
        'type' => 'تمام وقت · اصفهان',
        'desc' => 'تسلط بر طراحی مدارهای دیجیتال، برنامه‌نویسی STM32 / ARM و پروتکل‌های نوری DMX512 و SPI.',
    ],
    [
        'title' => 'کارشناس فروش سازمانی و مناقصات',
        'dept' => 'واحد بازرگانی و فروش',
        'type' => 'تمام وقت · اصفهان',
        'desc' => 'آشنا با سامانه تدارکات الکترونیکی دولت (ستاد)، فرآیندهای مناقصات شهرداری‌ها و روابط عمومی قوی.',
    ],
    [
        'title' => 'تکنسین مونتاژ و کنترل کیفیت (QC)',
        'dept' => 'خطوط تولید کارخانه',
        'type' => 'تمام وقت · شهرک صنعتی دولت‌آباد',
        'desc' => 'آشنا با مونتاژ بردهای الکترونیکی، آزمون‌های تست عایق IP68 و استانداردسازی صنعتی.',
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
            <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    صفحه اصلی
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800">فرصت‌های شغلی</span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php echo esc_html(es_opt('recruitment_hero_title', 'فرصت‌های شغلی و استخدام در شرکت دانش‌بنیان عرفان صنعت')); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php echo esc_html(es_opt('recruitment_hero_desc', 'به خانواده متخصصان و مهندسان پیشگام نورپردازی کشور بپیوندید. محیطی پویا، پژوهش‌محور و رو به رشد.')); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Jobs List & Application Form -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12">

            <!-- Jobs List (Col 6) -->
            <div class="space-y-4 lg:col-span-6">
                <h2 class="text-lg font-black text-slate-900 mb-4">موقعیت‌های شغلی فعال</h2>
                <?php foreach ($openJobs as $job) : ?>
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-3 hover:border-emerald-300 transition-all">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-0.5 text-xs font-extrabold text-emerald-800"><?php echo esc_html($job['dept']); ?></span>
                            <span class="text-xs text-slate-400 font-bold"><?php echo esc_html($job['type']); ?></span>
                        </div>
                        <h3 class="text-base font-black text-slate-900"><?php echo esc_html($job['title']); ?></h3>
                        <p class="text-xs leading-6 text-slate-600"><?php echo esc_html($job['desc']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Application Form (Col 6) -->
            <div class="lg:col-span-6">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs space-y-5">
                    <h2 class="text-lg font-black text-slate-900 border-b border-slate-100 pb-3">ارسال رزومه و درخواست همکاری</h2>

                    <form id="recruitment-form" action="#" method="post" enctype="multipart/form-data" class="space-y-4">
                        <?php wp_nonce_field(\ErfanSanat\Theme\Forms\FormHandler::NONCE_ACTION, \ErfanSanat\Theme\Forms\FormHandler::NONCE_FIELD); ?>
                        <input type="text" name="<?php echo esc_attr(\ErfanSanat\Theme\Forms\FormHandler::HONEYPOT_FIELD); ?>" style="display:none !important;" tabindex="-1" autocomplete="off" />
                        <div id="recruitment-form-feedback" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                        <div>
                            <label for="recruit-name" class="block text-xs font-bold text-slate-700 mb-1.5">نام و نام خانوادگی *</label>
                            <input type="text" id="recruit-name" name="name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="recruit-phone" class="block text-xs font-bold text-slate-700 mb-1.5">شماره تماس مستقیم *</label>
                                <input type="tel" id="recruit-phone" name="phone" required class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>
                            <div>
                                <label for="recruit-position" class="block text-xs font-bold text-slate-700 mb-1.5">موقعیت شغلی درخواستی *</label>
                                <select id="recruit-position" name="position" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                                    <option value="الکترونیک و R&D">مهندس الکترونیک و میکروکنترلر</option>
                                    <option value="فروش و بازرگانی">کارشناس فروش سازمانی</option>
                                    <option value="مونتاژ و QC">تکنسین مونتاژ و کنترل کیفیت</option>
                                    <option value="سایر">سایر تخصص‌ها (رزومه آزاد)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="recruit-resume" class="block text-xs font-bold text-slate-700 mb-1.5">فایل رزومه کاری (PDF حداکثر ۵ مگابایت)</label>
                            <input type="file" id="recruit-resume" name="resume" accept=".pdf,.doc,.docx" class="w-full text-xs text-slate-500 file:mr-0 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer" />
                        </div>

                        <div>
                            <label for="recruit-notes" class="block text-xs font-bold text-slate-700 mb-1.5">توضیحات تکمیلی یا پیام شما</label>
                            <textarea id="recruit-notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none"></textarea>
                        </div>

                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                            <span>ارسال رزومه کاری</span>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </section>

</main>

<?php
get_footer();
