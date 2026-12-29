<?php
/**
 * About Page Section: Overview, History & Factory Stats
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$overviewImageRaw = es_opt('about_overview_image', '');
$overviewImgId    = (is_numeric($overviewImageRaw) && (int) $overviewImageRaw > 0) ? (int) $overviewImageRaw : 0;
$overviewImageUrl = '';
if ($overviewImgId > 0) {
    $overviewImageUrl = (string) wp_get_attachment_image_url($overviewImgId, 'large');
} elseif (is_string($overviewImageRaw) && trim($overviewImageRaw) !== '') {
    $overviewImageUrl = trim($overviewImageRaw);
}
if ($overviewImageUrl === '') {
    $overviewImageUrl = get_theme_file_uri('assets/images/factory.webp');
}

$logoUrl    = get_theme_file_uri('assets/images/ese-logo.svg');
$badgeTitle = (string) es_opt('about_overview_badge_title', __('تأسیس ۱۳۷۸', 'erfansanat'));
$badgeSub   = (string) es_opt('about_overview_badge_sub', __('اولین تولیدکننده ریسه و تزئینات شهری در ایران', 'erfansanat'));
$kicker     = (string) es_opt('about_overview_kicker', __('شرکت دانش‌بنیان', 'erfansanat'));
$title      = (string) es_opt('about_overview_title', __('بیش از دو دهه پیشگامی در <span class="text-emerald-700">صنعت روشنایی ایران</span>', 'erfansanat'));
$p1         = (string) es_opt('about_overview_p1', __('<strong class="text-slate-900">شرکت دانش‌بنیان عرفان صنعت اصفهان</strong> با بیش از دو دهه سابقه فعالیت، یکی از شرکت‌های پیشرو در حوزه طراحی، تولید و اجرای پروژه‌های نورپردازی شهری و المان‌های نوری در کشور به‌شمار می‌رود. ما با تکیه بر دانش فنی نیروهای متخصص، بهره‌گیری از فناوری‌های نوین و استفاده از متریال باکیفیت، در مسیر ارتقاء کیفیت بصری فضاهای شهری و ایجاد محیط‌هایی جذاب، ایمن و ماندگار گام برداشته‌ایم.', 'erfansanat'));
$p2         = (string) es_opt('about_overview_p2', __('حوزه فعالیت عرفان صنعت شامل طراحی و ساخت المان‌های نوری تزئینی، اجرای پروژه‌های نورپردازی محوطه‌ای، پارکی، خیابانی و میدانی، تولید تجهیزات تعاملی نوری و ارائه راهکارهای خلاقانه برای زیباسازی محیط‌های عمومی است.', 'erfansanat'));

$defaultStats = [
    ['value' => '۲۵+', 'label' => __('سال تجربه درخشان', 'erfansanat')],
    ['value' => '۸۵۰+', 'label' => __('پروژه تکمیل‌شده', 'erfansanat')],
    ['value' => '۲۸۹+', 'label' => __('مشتری فعال', 'erfansanat')],
    ['value' => '۱۴۰+', 'label' => __('نیروی متخصص', 'erfansanat')],
];
$stats = es_opt('about_overview_stats', $defaultStats);
if (!is_array($stats) || empty($stats)) {
    $stats = $defaultStats;
}
?>
<section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
    <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
        <div data-custom="0">
            <div class="relative">
                <div class="relative overflow-hidden rounded-[1.75rem] border border-emerald-100 shadow-xl">
                    <?php
                    if (function_exists('es_render_image')) {
                        echo es_render_image($overviewImgId, $overviewImageUrl, 'large', [
                            'alt'      => __('نمای بیرونی کارخانه عرفان صنعت اصفهان', 'erfansanat'),
                            'class'    => 'h-80 w-full object-cover lg:h-[26rem]',
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ]);
                    } else {
                    ?>
                        <img src="<?php echo esc_url($overviewImageUrl); ?>"<?php echo es_image_size_attributes((string) $overviewImageUrl); ?> alt="<?php esc_attr_e('نمای بیرونی کارخانه عرفان صنعت اصفهان', 'erfansanat'); ?>" class="h-80 w-full object-cover lg:h-[26rem]" loading="lazy" decoding="async"/>
                    <?php } ?>
                    <div class="absolute left-5 top-5 px-3.5 py-2">
                        <img src="<?php echo esc_url($logoUrl); ?>"<?php echo es_image_size_attributes((string) $logoUrl); ?> alt="ESE ERFAN" class="h-10 w-28 object-contain" loading="lazy" decoding="async"/>
                    </div>
                </div>
                <?php if ($badgeTitle !== '' || $badgeSub !== '') : ?>
                    <div class="absolute -bottom-6 right-6 flex items-center gap-3 rounded-2xl border border-emerald-100 bg-white px-5 py-4 shadow-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-factory h-8 w-8 text-emerald-600" aria-hidden="true"><path d="M12 16h.01"></path><path d="M16 16h.01"></path><path d="M3 19a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.5a.5.5 0 0 0-.769-.422l-4.462 2.844A.5.5 0 0 1 15 10.5v-2a.5.5 0 0 0-.769-.422L9.77 10.922A.5.5 0 0 1 9 10.5V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2z"></path><path d="M8 16h.01"></path></svg>
                        <span class="flex flex-col leading-tight">
                            <span class="text-[14px] font-extrabold text-slate-900"><?php echo esc_html($badgeTitle); ?></span>
                            <span class="text-[11.5px] text-slate-500"><?php echo esc_html($badgeSub); ?></span>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-col items-start gap-6">
            <?php if ($kicker !== '') : ?>
                <div data-custom="0">
                    <span class="inline-flex items-center gap-2.5 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1.5 text-[13px] font-bold text-emerald-800">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4 w-4" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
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

            <?php if ($p1 !== '') : ?>
                <div data-custom="0.14">
                    <p class="text-[15px] leading-9 text-slate-600 lg:leading-10">
                        <?php echo wp_kses_post($p1); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($p2 !== '') : ?>
                <div data-custom="0.2">
                    <p class="text-[15px] leading-9 text-slate-600">
                        <?php echo wp_kses_post($p2); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-20 grid grid-cols-2 gap-5 lg:grid-cols-4">
        <?php foreach (array_values($stats) as $idx => $stat) :
            $delay = 0.05 + ($idx * 0.07);
            ?>
            <div data-custom="<?php echo esc_attr((string) $delay); ?>">
                <div class="card-light flex flex-col items-center gap-2 rounded-3xl p-7 text-center">
                    <span class="text-4xl font-black text-emerald-700"><?php echo esc_html((string) ($stat['value'] ?? '')); ?></span>
                    <span class="text-[13.5px] font-semibold text-slate-600"><?php echo esc_html((string) ($stat['label'] ?? '')); ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
