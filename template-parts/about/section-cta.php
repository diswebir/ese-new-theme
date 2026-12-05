<?php
/**
 * About Page Section: Consultation & Contact CTA
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$phoneSupport = (string) es_opt('phone_support', '031-91091011');
$phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : preg_replace('/[^0-9+]/', '', $phoneSupport);
$phoneDisplay = function_exists('es_fa_num') ? es_fa_num(str_replace('-', ' - ', $phoneSupport)) : $phoneSupport;
$emailSupport = trim((string) es_opt('email_contact', ''))
    ?: trim((string) es_opt('email_support', ''))
    ?: 'info@erfansanat.com';
$workingHours = (string) es_opt('working_hours', __('شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰', 'erfansanat'));

$kicker        = (string) es_opt('about_cta_kicker', __('مشاوره مهندسی و استعلام قیمت مستقیم از کارخانه', 'erfansanat'));
$title         = (string) es_opt('about_cta_title', __('روشنایی و هویت بصری متمایز را به <span class="text-emerald-700">شهر خود</span> دعوت کنید', 'erfansanat'));
$desc          = (string) es_opt('about_cta_desc', __('واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.', 'erfansanat'));
$primaryText   = (string) es_opt('about_cta_primary_text', __('تماس مستقیم با کارشناسان فروش', 'erfansanat'));
$secondaryText = (string) es_opt('about_cta_secondary_text', __('درخواست پیش‌فاکتور رسمی ستاد', 'erfansanat'));
$secondaryUrl  = (string) es_opt('about_cta_secondary_url', '/contact/');
if ($secondaryUrl !== '' && strpos($secondaryUrl, 'http') !== 0 && strpos($secondaryUrl, '#') !== 0) {
    $secondaryUrl = home_url($secondaryUrl);
}
$phoneSub = (string) es_opt('about_cta_phone_sub', __('۱۰ خط ویژه', 'erfansanat'));
$emailSub = (string) es_opt('about_cta_email_sub', __('دریافت استعلام فنی و پیش‌فاکتور رسمی', 'erfansanat'));
$hoursSub = (string) es_opt('about_cta_hours_sub', __('پشتیبانی تلفنی پروژه‌ها در تمام ایام هفته', 'erfansanat'));
?>
<section id="contact" class="relative scroll-mt-24 px-5 pt-8 pb-6 sm:pt-10 sm:pb-8 lg:px-8">
    <div class="mx-auto max-w-7xl overflow-hidden rounded-3xl border border-slate-200/85 bg-white p-5 shadow-xs sm:p-7 lg:p-8">
        <div class="grid items-center gap-6 lg:grid-cols-12 lg:gap-8">
            <div class="flex flex-col items-start gap-4 lg:col-span-7">
                <?php if ($kicker !== '') : ?>
                    <div data-custom="0">
                        <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                            <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                            <span><?php echo esc_html($kicker); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($title !== '') : ?>
                    <div data-custom="0.06">
                        <h2 class="text-2xl font-black leading-[1.35] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">
                            <?php echo wp_kses_post($title); ?>
                        </h2>
                    </div>
                <?php endif; ?>

                <?php if ($desc !== '') : ?>
                    <div data-custom="0.12">
                        <p class="max-w-xl text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">
                            <?php echo esc_html($desc); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="flex w-full flex-col gap-3 pt-2 sm:w-auto sm:flex-row sm:items-center" data-custom="0.18">
                    <?php if ($primaryText !== '') : ?>
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-emerald-700 px-6 py-3.5 text-xs sm:text-sm font-black text-white transition-colors hover:bg-emerald-800">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                            <span><?php echo esc_html($primaryText); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($secondaryText !== '') : ?>
                        <a href="<?php echo esc_url($secondaryUrl); ?>" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-[#f6f8f7] px-5 py-3.5 text-xs sm:text-sm font-extrabold text-slate-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50/60">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-check2 lucide-file-check-2 h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="m3 15 2 2 4-4"></path></svg>
                            <span><?php echo esc_html($secondaryText); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex flex-col gap-3 lg:col-span-5">
                <div data-custom="0.08">
                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-5 w-5" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('تماس مستقیم با واحد فروش و مهندسی', 'erfansanat'); ?></div>
                            <a href="tel:<?php echo esc_attr($phoneClean); ?>" dir="ltr" class="mt-0.5 block truncate text-right text-sm sm:text-base font-black text-slate-900 tabular-nums transition-colors hover:text-emerald-700"><?php echo esc_html($phoneDisplay); ?></a>
                            <?php if ($phoneSub !== '') : ?>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($phoneSub); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div data-custom="0.14">
                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-5 w-5" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path><rect x="2" y="4" width="20" height="16" rx="2"></rect></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('پست الکترونیک سازمانی', 'erfansanat'); ?></div>
                            <a href="mailto:<?php echo esc_attr($emailSupport); ?>" dir="ltr" class="mt-0.5 block truncate text-right text-sm sm:text-base font-black text-slate-900 tabular-nums transition-colors hover:text-emerald-700"><?php echo esc_html($emailSupport); ?></a>
                            <?php if ($emailSub !== '') : ?>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($emailSub); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div data-custom="0.2">
                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock3 lucide-clock-3 h-5 w-5" aria-hidden="true"><path d="M12 6v6h4"></path><circle cx="12" cy="12" r="10"></circle></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('ساعات پاسخگویی کارخانه', 'erfansanat'); ?></div>
                            <div class="mt-0.5 text-sm sm:text-base font-black text-slate-900 tabular-nums"><?php echo esc_html($workingHours); ?></div>
                            <?php if ($hoursSub !== '') : ?>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($hoursSub); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
