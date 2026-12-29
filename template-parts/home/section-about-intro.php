<?php
/**
 * Home Section: section-about-intro
 *
 * Fully dynamic About Intro section connected to Theme Options:
 * - story_kicker, story_title, story_desc_p1, story_desc_p2
 * - story_highlights repeater
 * - story_btn_text, story_btn_url, story_badge_title, story_badge_subtitle
 * - story_image, story_image_alt, story_image_tag, story_image_kicker, story_image_title
 * - story_stats repeater
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultHighlights = [
    ['text' => __('طراحی، تولید و اجرای صفر تا صد پروژه‌های روشنایی شهری و میادین', 'erfansanat')],
    ['text' => __('دارای گواهینامه بین‌المللی ISO 9001:2015 و ثبت رسمی در سامانه ستاد', 'erfansanat')],
    ['text' => __('۲۴ ماه گارانتی تعویض بی‌قیدوشرط کارخانه + ۵ سال خدمات پس از فروش', 'erfansanat')],
];

// Official E-E-A-T default stats: ۸۵۰+, ۱۴۰+, ۲۸۹+, ۹۰+
$defaultStats = [
    ['value' => '۸۵۰', 'suffix' => '+', 'label' => __('پروژه تکمیل‌شده', 'erfansanat'), 'sublabel' => __('در کلان‌شهرهای ایران و عراق', 'erfansanat')],
    ['value' => '۱۴۰', 'suffix' => '+', 'label' => __('نیروی متخصص', 'erfansanat'), 'sublabel' => __('واحد طراحی، قالب‌سازی و مونتاژ', 'erfansanat')],
    ['value' => '۲۸۹', 'suffix' => '+', 'label' => __('کارفرمای سازمانی', 'erfansanat'), 'sublabel' => __('شهرداری‌ها و سازمان‌های عمرانی', 'erfansanat')],
    ['value' => '۹۰', 'suffix' => '+', 'label' => __('محصول تخصصی', 'erfansanat'), 'sublabel' => __('دارای کد ملی کالا GS1', 'erfansanat')],
];

$rawHighlights = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('story_highlights', $defaultHighlights)
    : $defaultHighlights;
$highlights = array_values(array_filter($rawHighlights, static function (array $row): bool {
    return trim((string) ($row['text'] ?? '')) !== '';
}));

$rawStats = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('story_stats', $defaultStats)
    : $defaultStats;
$statsRows = array_values(array_filter($rawStats, static function (array $row): bool {
    return trim((string) ($row['value'] ?? '')) !== '' || trim((string) ($row['label'] ?? '')) !== '';
}));

$storyKicker   = (string) es_opt('story_kicker', __('بیش از دو دهه تجربه تخصصی', 'erfansanat'));
$storyTitle    = (string) es_opt('story_title', __('عرفان صنعت؛ پیشگام در مهندسی روشنایی و زیبایی شب‌های ایران', 'erfansanat'));
$storyP1       = (string) es_opt('story_desc_p1', __('شرکت دانش‌بنیان عرفان صنعت اصفهان از سال ۱۳۸۲ فعالیت خود را در زمینه الکترونیک، سیستم‌های کنترل دیجیتال و ادوات نورپردازی مدرن آغاز نمود.', 'erfansanat'));
$storyP2       = (string) es_opt('story_desc_p2', __('امروز با تکیه بر تخصص مهندسان جوان و خطوط تولید تمام‌اتوماتیک، بیش از ۵۰ قلم محصول روشنایی مدرن را به شهرداری‌ها و سازمان‌های کشور عرضه می‌نماید.', 'erfansanat'));
$btnText       = trim((string) es_opt('story_btn_text', 'آشنایی با خط تولید کارخانه'));
$btnRawUrl     = trim((string) es_opt('story_btn_url', '/about/'));
$btnUrl        = function_exists('es_resolve_url') ? es_resolve_url($btnRawUrl, es_get_page_url('about')) : es_get_page_url('about');
$badgeTitle    = trim((string) es_opt('story_badge_title', 'ISO 9001:2015'));
$badgeSubtitle = trim((string) es_opt('story_badge_subtitle', 'تضمین کیفیت بین‌المللی'));

$storyImgRaw   = (string) es_opt('story_image', '');
$storyImgAlt   = (string) es_opt('story_image_alt', __('تولیدات تخصصی و المان‌های نوری عرفان صنعت اصفهان', 'erfansanat'));
$storyImgTag   = trim((string) es_opt('story_image_tag', 'ESE ENGINEERING'));
$storyImgKick  = trim((string) es_opt('story_image_kicker', 'طراحی مهندسی و تولید صنعتی · شهرک صنعتی اصفهان'));
$storyImgTitle = trim((string) es_opt('story_image_title', 'سازه‌های نوری مدرن و المان‌های شهری سفارشی'));

$toCounterTarget = static function (string $val): string {
    $persian  = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $ascii    = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $norm     = trim(str_replace($persian, $ascii, $val));
    $stripped = str_replace([',', '٬', ' '], '', $norm);
    if ($stripped === '' || !preg_match('/^[0-9]+$/', $stripped) || (int) $stripped <= 0) {
        return '';
    }
    return $stripped;
};
?>
<section id="about" class="relative z-10 py-12 sm:py-16 lg:py-20" style="scroll-margin-top:5rem">
    <div class="mx-auto grid max-w-[1300px] items-center gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">
        <div class="flex flex-col items-start gap-5 lg:col-span-6">
            <?php if (trim($storyKicker) !== '') : ?>
            <div data-custom="0">
                <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                    <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html($storyKicker); ?></span>
                </div>
            </div>
            <?php endif; ?>
            <?php if (trim($storyTitle) !== '') : ?>
            <div data-custom="0.06">
                <h2 class="text-2xl font-black leading-[1.35] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post($storyTitle); ?></h2>
            </div>
            <?php endif; ?>
            <?php if (trim($storyP1) !== '' || trim($storyP2) !== '') : ?>
            <div data-custom="0.12">
                <?php if (trim($storyP1) !== '') : ?>
                <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($storyP1); ?></p>
                <?php endif; ?>
                <?php if (trim($storyP2) !== '') : ?>
                <p class="mt-2.5 text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($storyP2); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($highlights)) : ?>
            <div class="w-full" data-custom="0.16">
                <ul class="grid gap-2.5">
                    <?php foreach ($highlights as $hlRow) :
                        $hlText = trim((string) ($hlRow['text'] ?? ''));
                        if ($hlText === '') {
                            continue;
                        }
                    ?>
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 text-xs sm:text-[13.5px] font-bold text-slate-800 text-right">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check mt-0.5 h-4.5 w-4.5 shrink-0 text-emerald-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                        <span class="leading-relaxed"><?php echo esc_html($hlText); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            <?php if ($btnText !== '' || $badgeTitle !== '' || $badgeSubtitle !== '') : ?>
            <div class="flex w-full flex-col gap-3 pt-1 sm:w-auto sm:flex-row sm:items-center" data-custom="0.22">
                <?php if ($btnText !== '') : ?>
                <a href="<?php echo esc_url($btnUrl); ?>" class="group inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-3.5 text-xs sm:text-sm font-black text-white transition-colors hover:bg-emerald-800">
                    <span><?php echo esc_html($btnText); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </a>
                <?php endif; ?>
                <?php if ($badgeTitle !== '' || $badgeSubtitle !== '') : ?>
                <div class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200/90 bg-white px-4 py-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-6 w-6 shrink-0 text-emerald-600" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                    <div class="leading-tight">
                        <?php if ($badgeTitle !== '') : ?>
                        <div class="text-xs font-extrabold text-slate-900"><?php echo esc_html($badgeTitle); ?></div>
                        <?php endif; ?>
                        <?php if ($badgeSubtitle !== '') : ?>
                        <div class="text-[11px] font-medium text-slate-500"><?php echo esc_html($badgeSubtitle); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="lg:col-span-6">
            <div data-custom="0.1">
                <div class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-950">
                    <?php
                    if (function_exists('es_render_theme_image')) {
                        echo es_render_theme_image($storyImgRaw, 'images/light-element.jpg', 'large', [
                            'alt'     => $storyImgAlt,
                            'loading' => 'lazy',
                            'class'   => 'h-56 w-full object-cover sm:h-64',
                        ]);
                    } else {
                        echo '<img src="' . esc_url(es_asset('images/light-element.jpg')) . '"' . es_image_size_attributes(es_asset('images/light-element.jpg')) . ' alt="' . esc_attr($storyImgAlt) . '" loading="lazy" class="h-56 w-full object-cover sm:h-64"/>';
                    }
                    ?>
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 flex items-center justify-between p-5">
                        <div>
                            <?php if ($storyImgKick !== '') : ?>
                            <div class="text-xs font-bold text-emerald-300"><?php echo esc_html($storyImgKick); ?></div>
                            <?php endif; ?>
                            <?php if ($storyImgTitle !== '') : ?>
                            <div class="mt-0.5 text-sm sm:text-base font-black text-white"><?php echo esc_html($storyImgTitle); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($storyImgTag !== '') : ?>
                        <span class="hidden rounded-lg bg-white/15 px-2.5 py-1 font-mono text-xs font-black text-white backdrop-blur-md sm:inline-block"><?php echo esc_html($storyImgTag); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($statsRows)) : ?>
            <div class="mt-4 grid grid-cols-2 gap-3.5 sm:gap-4">
                <?php foreach ($statsRows as $sIdx => $stat) :
                    $rawVal     = trim((string) ($stat['value'] ?? ''));
                    $suffix     = (string) ($stat['suffix'] ?? '');
                    $label      = trim((string) ($stat['label'] ?? ''));
                    $sublabel   = trim((string) ($stat['sublabel'] ?? ''));
                    if ($rawVal === '' && $label === '') {
                        continue;
                    }
                    $asciiTarget = $toCounterTarget($rawVal);
                    $displayVal  = function_exists('es_fa_num') ? es_fa_num($rawVal) : $rawVal;
                    $delayVal    = (string) (0.12 + ($sIdx * 0.05));
                ?>
                <div data-custom="<?php echo esc_attr($delayVal); ?>">
                    <div class="card-light flex flex-col justify-between rounded-2xl p-4 sm:p-5">
                        <span<?php if ($asciiTarget !== '') : ?> data-counter-target="<?php echo esc_attr($asciiTarget); ?>" data-counter-suffix="<?php echo esc_attr($suffix); ?>"<?php endif; ?> class="text-2xl sm:text-3xl font-black tracking-tight text-emerald-700 tabular-nums lg:text-4xl"><?php echo esc_html($displayVal . $suffix); ?></span>
                        <div class="mt-2">
                            <?php if ($label !== '') : ?>
                            <div class="text-xs sm:text-[13.5px] font-extrabold text-slate-900"><?php echo esc_html($label); ?></div>
                            <?php endif; ?>
                            <?php if ($sublabel !== '') : ?>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($sublabel); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
