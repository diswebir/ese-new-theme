<?php
/**
 * FAQ Page Section: Consultation & Contact CTA
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$customPhone  = trim((string) es_opt('faq_page_cta_phone', ''));
$phoneSupport = $customPhone !== '' ? $customPhone : (string) es_opt('phone_support', '031-91091011');
$phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : preg_replace('/[^0-9+]/', '', $phoneSupport);
$phoneDisplay = function_exists('es_fa_num') ? es_fa_num(str_replace('-', ' - ', $phoneSupport)) : $phoneSupport;
$emailSupport = trim((string) es_opt('email_contact', ''))
    ?: trim((string) es_opt('email_support', ''))
    ?: 'info@erfansanat.com';
$workingHours = (string) es_opt('working_hours', __('شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر', 'erfansanat'));

$kicker        = (string) es_opt('faq_page_cta_kicker', __('پشتیبانی مهندسی و مشاوره فروش کارخانه', 'erfansanat'));
$title         = (string) es_opt('faq_page_cta_title', __('پاسخ سوال خود را نیافتید؟', 'erfansanat'));
$desc          = (string) es_opt('faq_page_cta_desc', __('کارشناسان فنی و فروش عرفان صنعت اصفهان آماده پاسخگویی به پرسش‌های تخصصی، ارائه پیش‌طرح نورپردازی و صدور پیش‌فاکتور رسمی هستند.', 'erfansanat'));
$primaryText   = (string) es_opt('faq_page_cta_primary_text', __('تماس مستقیم با کارشناسان فروش', 'erfansanat'));
$secondaryText = (string) es_opt('faq_page_cta_secondary_text', __('ارسال پیام و درخواست مشاوره', 'erfansanat'));
$secondaryUrl  = (string) es_opt('faq_page_cta_secondary_url', '/contact/');
if ($secondaryUrl !== '' && strpos($secondaryUrl, 'http') !== 0 && strpos($secondaryUrl, '#') !== 0) {
    $secondaryUrl = home_url($secondaryUrl);
}
$showInfoCards = !function_exists('es_is_on') || es_is_on('faq_page_cta_show_info_cards', true);
?>
<section id="faq-contact" class="es-faq-cta relative scroll-mt-24 px-5 pb-14 pt-4 lg:px-8 lg:pb-16">
    <div class="mx-auto max-w-[1300px] overflow-hidden rounded-3xl border border-slate-200/85 bg-white p-6 shadow-xs sm:p-10 lg:p-12">
        <div class="grid items-center gap-8 <?php echo $showInfoCards ? 'lg:grid-cols-12 lg:gap-10' : ''; ?>">
            <div class="flex flex-col items-start gap-4 <?php echo $showInfoCards ? 'lg:col-span-7' : ''; ?>">
                <?php if ($kicker !== '') : ?>
                    <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                        <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                        <span><?php echo esc_html($kicker); ?></span>
                    </div>
                <?php endif; ?>

                <h2 class="text-2xl font-black leading-[1.35] tracking-tight text-slate-900 sm:text-3xl lg:text-[2.1rem]">
                    <?php echo wp_kses_post($title); ?>
                </h2>

                <?php if ($desc !== '') : ?>
                    <p class="max-w-xl text-sm font-medium leading-7 text-slate-600 sm:text-[15px] sm:leading-8">
                        <?php echo esc_html($desc); ?>
                    </p>
                <?php endif; ?>

                <div class="flex w-full flex-col gap-3 pt-2 sm:w-auto sm:flex-row sm:items-center">
                    <?php if ($primaryText !== '' && $phoneClean !== '') : ?>
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-emerald-700 px-6 py-3.5 text-xs font-black text-white transition-colors hover:bg-emerald-800 sm:text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"/><path d="M13 6a5 5 0 0 1 5 5"/><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
                            <span><?php echo esc_html($primaryText); ?></span>
                            <span dir="ltr" class="tabular-nums opacity-90">(<?php echo esc_html($phoneDisplay); ?>)</span>
                        </a>
                    <?php endif; ?>

                    <?php if ($secondaryText !== '' && $secondaryUrl !== '') : ?>
                        <a href="<?php echo esc_url($secondaryUrl); ?>" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-[#f6f8f7] px-5 py-3.5 text-xs font-extrabold text-slate-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50/60 sm:text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <span><?php echo esc_html($secondaryText); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($showInfoCards) : ?>
                <div class="flex flex-col gap-3 lg:col-span-5">
                    <?php if ($phoneClean !== '') : ?>
                        <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"/><path d="M13 6a5 5 0 0 1 5 5"/><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('تماس مستقیم با واحد فروش و مهندسی', 'erfansanat'); ?></div>
                                <a href="tel:<?php echo esc_attr($phoneClean); ?>" dir="ltr" class="mt-0.5 block truncate text-right text-sm font-black text-slate-900 tabular-nums transition-colors hover:text-emerald-700 sm:text-base"><?php echo esc_html($phoneDisplay); ?></a>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php esc_html_e('پاسخگویی مستقیم کارخانه', 'erfansanat'); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('پست الکترونیک سازمانی', 'erfansanat'); ?></div>
                            <a href="mailto:<?php echo esc_attr($emailSupport); ?>" dir="ltr" class="mt-0.5 block truncate text-right text-sm font-black text-slate-900 tabular-nums transition-colors hover:text-emerald-700 sm:text-base"><?php echo esc_html($emailSupport); ?></a>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php esc_html_e('ارسال نقشه پروژه و دریافت پیش‌فاکتور', 'erfansanat'); ?></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 6v6h4"/><circle cx="12" cy="12" r="10"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('ساعات پاسخگویی کارخانه', 'erfansanat'); ?></div>
                            <div class="mt-0.5 text-sm font-black text-slate-900 tabular-nums sm:text-base"><?php echo esc_html($workingHours); ?></div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php esc_html_e('پشتیبانی فنی و راهنمایی مشتریان', 'erfansanat'); ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
