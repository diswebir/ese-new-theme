<?php
/**
 * Licenses Page Section: Tenders & Setad Readiness Box
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$phoneSupport = (string) es_opt('phone_support', '031-91091011');
$phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneSupport) : preg_replace('/[^0-9+]/', '', $phoneSupport);
$phoneDisplay = function_exists('es_fa_num') ? es_fa_num(str_replace('-', ' - ', $phoneSupport)) : $phoneSupport;

$badge    = (string) es_opt('licenses_tender_badge', __('ویژه شهرداری‌ها، دهیاری‌ها و دستگاه‌های اجرایی', 'erfansanat'));
$title    = (string) es_opt('licenses_tender_title', __('آمادگی کامل جهت عقد قراردادهای رسمی و عرضه در سامانه تدارکات الکترونیکی دولت (ستاد)', 'erfansanat'));
$desc     = (string) es_opt('licenses_tender_desc', __('تمامی محصولات تولیدی شرکت دانش‌بنیان عرفان صنعت اصفهان دارای کد ملی کالا، کد بین‌المللی GS1 (GTIN)، کد HS گمرکی و کد ISIC صنعتی بوده و مستندات آزمایشگاهی آن‌ها جهت پیوست در اسناد مناقصه و خریدهای دولتی آماده ارائه به کارفرمایان محترم است.', 'erfansanat'));
$boxTitle = (string) es_opt('licenses_tender_box_title', __('دریافت مستندات و کاتالوگ رسمی', 'erfansanat'));
$boxDesc  = (string) es_opt('licenses_tender_box_desc', __('جهت دریافت فایل PDF گواهینامه‌ها و استعلام بهای محصولات با واحد فروش کارخانه تماس بگیرید:', 'erfansanat'));
$btnText  = (string) es_opt('licenses_tender_btn_text', __('مشاهده محصولات دارای شناسه رسمی', 'erfansanat'));
$btnUrl   = (string) es_opt('licenses_tender_btn_url', '/shop/');
if ($btnUrl !== '' && strpos($btnUrl, 'http') !== 0 && strpos($btnUrl, '#') !== 0) {
    $btnUrl = home_url($btnUrl);
}

$defaultBullets = [
    ['text' => __('ارائه پیش‌فاکتور رسمی ممهور در کمتر از ۲ ساعت کاری', 'erfansanat')],
    ['text' => __('پیوست برگه‌های آنالیز فنی و گواهی‌های آزمایشگاهی IP67 / IP68', 'erfansanat')],
    ['text' => __('امکان بازدید حضوری هیئت‌های کارشناسی از خطوط تولید کارخانه', 'erfansanat')],
    ['text' => __('ضمانت‌نامه معتبر ۲۴ ماهه تعویض و ۵ سال خدمات پس از فروش', 'erfansanat')],
];
$bullets = es_opt('licenses_tender_bullets', $defaultBullets);
if (!is_array($bullets) || empty($bullets)) {
    $bullets = $defaultBullets;
}
?>
<section class="mx-auto max-w-[1300px] px-5 pt-12 pb-6 lg:px-8" style="padding-top:3.5rem;">
    <div data-custom="0.12">
        <div class="rounded-[2rem] border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-emerald-50/40 p-7 sm:p-10">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-8">
                    <?php if ($badge !== '') : ?>
                        <div class="inline-flex items-center gap-2 rounded-xl bg-emerald-800 px-3.5 py-1.5 text-[12px] font-extrabold text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-4 w-4" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>
                            <span><?php echo esc_html($badge); ?></span>
                        </div>
                    <?php endif; ?>

                    <h2 class="text-xl font-black text-slate-950 sm:text-2xl"><?php echo esc_html($title); ?></h2>
                    <p class="text-[14.5px] leading-8 text-slate-600"><?php echo esc_html($desc); ?></p>

                    <div class="grid gap-2.5 pt-2 sm:grid-cols-2">
                        <?php foreach ($bullets as $b) :
                            $text = (string) ($b['text'] ?? '');
                            if ($text === '') {
                                continue;
                            }
                            ?>
                            <div class="flex items-center gap-2 text-[13px] font-bold text-slate-800">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                                <span><?php echo esc_html($text); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm lg:col-span-4">
                    <div class="flex items-center gap-2.5 text-[14px] font-black text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                        <span><?php echo esc_html($boxTitle); ?></span>
                    </div>
                    <p class="text-[12.5px] leading-6 text-slate-600"><?php echo esc_html($boxDesc); ?></p>
                    <a href="tel:<?php echo esc_attr($phoneClean); ?>" dir="ltr" class="mt-2 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-3.5 text-[13.5px] font-black text-white transition-colors hover:bg-emerald-900 whitespace-nowrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                        <span><?php echo esc_html($phoneDisplay); ?></span>
                    </a>
                    <?php if ($btnText !== '') : ?>
                        <a href="<?php echo esc_url($btnUrl); ?>" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-5 py-3 text-[13px] font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900 whitespace-nowrap">
                            <?php echo esc_html($btnText); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
