<?php
/**
 * About Page Section: ISO 9001:2015 Certification
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$kicker    = (string) es_opt('about_iso_kicker', __('گواهینامه بین‌المللی', 'erfansanat'));
$title     = (string) es_opt('about_iso_title', __('گواهینامه ISO 9001:2015؛ <span class="text-emerald-700">نشانه تعهد ما به کیفیت</span>', 'erfansanat'));
$desc      = (string) es_opt('about_iso_desc', __('شرکت ما با افتخار موفق به اخذ گواهینامه ISO 9001:2015 شده است. این گواهینامه بین‌المللی، مهر تأییدی است بر سیستم مدیریت کیفیت پیاده‌سازی‌شده در تمامی فرآیندهای سازمان ما؛ از طراحی و تولید تا ارائه خدمات پس از فروش، با رویکردی مشتری‌مدار و تمرکز بر بهبود مستمر.', 'erfansanat'));
$cardCode  = (string) es_opt('about_iso_card_code', 'ISO 9001:2015');
$cardSubFa = (string) es_opt('about_iso_card_sub_fa', __('سیستم مدیریت کیفیت بین‌المللی', 'erfansanat'));
$cardSubEn = (string) es_opt('about_iso_card_sub_en', 'Quality Management System');
$cardBadge = (string) es_opt('about_iso_card_badge', __('دارای اعتبار رسمی', 'erfansanat'));

$defaultBullets = [
    ['text' => __('سیستم مدیریت کیفیت در تمامی فرآیندها', 'erfansanat')],
    ['text' => __('رویکرد مشتری‌مدار و بهبود مستمر', 'erfansanat')],
    ['text' => __('انطباق با الزامات و استانداردهای جهانی', 'erfansanat')],
];
$bullets = es_opt('about_iso_bullets', $defaultBullets);
if (!is_array($bullets) || empty($bullets)) {
    $bullets = $defaultBullets;
}
?>
<section class="border-y border-emerald-100 bg-white py-16 lg:py-20">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 lg:grid-cols-2 lg:px-8">
        <div class="flex flex-col items-start gap-6">
            <?php if ($kicker !== '') : ?>
                <div data-custom="0">
                    <span class="inline-flex items-center gap-2.5 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1.5 text-[13px] font-bold text-emerald-800">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                        <?php echo esc_html($kicker); ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($title !== '') : ?>
                <div data-custom="0.08">
                    <h2 class="text-2xl font-extrabold leading-[1.4] text-slate-900 lg:text-3xl">
                        <?php echo wp_kses_post($title); ?>
                    </h2>
                </div>
            <?php endif; ?>

            <?php if ($desc !== '') : ?>
                <div data-custom="0.14">
                    <p class="text-[15px] leading-9 text-slate-600">
                        <?php echo esc_html($desc); ?>
                    </p>
                </div>
            <?php endif; ?>

            <div data-custom="0.2">
                <ul class="flex flex-col gap-3.5">
                    <?php foreach ($bullets as $item) :
                        $text = (string) ($item['text'] ?? '');
                        if ($text === '') {
                            continue;
                        }
                        ?>
                        <li class="flex items-center gap-3 text-[14.5px] font-semibold text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-5 w-5 shrink-0 text-emerald-600" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            <?php echo esc_html($text); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div data-custom="0.12">
            <div class="relative mx-auto max-w-md">
                <div class="absolute -inset-4 rounded-[2rem] bg-emerald-100/60 blur-2xl"></div>
                <div class="card-light relative flex flex-col items-center gap-5 rounded-[2rem] p-10 text-center">
                    <span class="grid h-24 w-24 place-items-center rounded-full border-4 border-emerald-200 bg-emerald-50">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-12 w-12 text-emerald-700" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                    </span>
                    <span class="text-2xl font-black text-slate-900"><?php echo esc_html($cardCode); ?></span>
                    <span class="text-[13.5px] leading-7 text-slate-600">
                        <?php echo esc_html($cardSubFa); ?>
                        <?php if ($cardSubEn !== '') : ?>
                            <br/><?php echo esc_html($cardSubEn); ?>
                        <?php endif; ?>
                    </span>
                    <?php if ($cardBadge !== '') : ?>
                        <span class="rounded-full bg-emerald-600 px-5 py-2 text-[12px] font-bold text-white"><?php echo esc_html($cardBadge); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
