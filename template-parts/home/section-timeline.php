<?php
/**
 * Home Section: section-timeline
 * Interactive Sticky Scrollytelling History Timeline connected to Theme Options:
 * - timeline_kicker, timeline_title, timeline_desc
 * - timeline_nav_heading, timeline_nav_hint, timeline_prev_text, timeline_next_text, timeline_scroll_cue_text
 * - timeline_milestones repeater
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$timelineKicker        = function_exists('es_opt') ? (string) es_opt('timeline_kicker', __('مسیر رشد و بالندگی', 'erfansanat')) : __('مسیر رشد و بالندگی', 'erfansanat');
$timelineTitle         = function_exists('es_opt') ? (string) es_opt('timeline_title', __('دو دهه افتخار و پیشگامی در روشنایی شهری', 'erfansanat')) : __('دو دهه افتخار و پیشگامی در روشنایی شهری', 'erfansanat');
$timelineDesc          = function_exists('es_opt') ? (string) es_opt('timeline_desc', __('مروری بر مهم‌ترین ایستگاه‌های رشد، توسعه کارخانه و بومی‌سازی تجهیزات در کشور.', 'erfansanat')) : __('مروری بر مهم‌ترین ایستگاه‌های رشد، توسعه کارخانه و بومی‌سازی تجهیزات در کشور.', 'erfansanat');
$timelineNavHeading    = function_exists('es_opt') ? trim((string) es_opt('timeline_nav_heading', 'مسیر تکامل صنعتی شرکت')) : __('مسیر تکامل صنعتی شرکت', 'erfansanat');
$timelineNavHint       = function_exists('es_opt') ? trim((string) es_opt('timeline_nav_hint', 'با اسکرول یا کلیک بین سال‌ها حرکت کنید')) : __('با اسکرول یا کلیک بین سال‌ها حرکت کنید', 'erfansanat');
$timelinePrevText      = function_exists('es_opt') ? trim((string) es_opt('timeline_prev_text', 'قبلی')) : __('قبلی', 'erfansanat');
$timelineNextText      = function_exists('es_opt') ? trim((string) es_opt('timeline_next_text', 'بعدی')) : __('بعدی', 'erfansanat');
$timelineScrollCueText = function_exists('es_opt') ? trim((string) es_opt('timeline_scroll_cue_text', 'برای مشاهده سال بعدی اسکرول کنید')) : __('برای مشاهده سال بعدی اسکرول کنید', 'erfansanat');

$defaultMilestones = [
    [
        'year'       => '۱۳۷۸',
        'step'       => '۱',
        'badge'      => __('فاز تاسیس صنعتی', 'erfansanat'),
        'title'      => __('تاسیس مجموعه و آغاز تولید صنعتی', 'erfansanat'),
        'subtitle'   => __('شروع یک حرکت مهندسی هدفمند در صنعت روشنایی اصفهان', 'erfansanat'),
        'desc'       => __('شرکت عرفان صنعت اصفهان فعالیت تخصصی خود را با هدف بومی‌سازی تجهیزات روشنایی و سازه‌های نوری شهری آغاز کرد. تمرکز بر کیفیت عایق‌بندی و طول عمر بالا از همان روز نخست، پایه‌گذار اعتماد شهرداری‌های سراسر کشور به محصولات ESE شد.', 'erfansanat'),
        'kpi1_label' => __('ظرفیت خط تولید', 'erfansanat'),
        'kpi1_value' => __('فاز نخست صنعتی', 'erfansanat'),
        'kpi2_label' => __('حوزه تخصصی', 'erfansanat'),
        'kpi2_value' => __('المان‌های نوری شهری', 'erfansanat'),
        'footer'     => __('با اسکرول به پایین سال بعد را ببینید', 'erfansanat'),
        'img_main'   => 'images/hero.jpg',
        'img_top'    => 'images/light-tunnel.jpg',
        'img_bottom' => 'images/light-tree.jpg',
        'caption'    => __('دستاوردهای اجرایی سال ۱۳۷۸', 'erfansanat'),
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۳۹۲',
        'step'       => '۲',
        'badge'      => __('استاندارد IP68', 'erfansanat'),
        'title'      => __('راه‌اندازی خط تزریق مستقیم ریسه‌های IP68', 'erfansanat'),
        'subtitle'   => __('تولید انبوه ریسه‌های سوزنی، بلوطی و فندقی ضدآب', 'erfansanat'),
        'desc'       => __('با تجهیز کارخانه به ماشین‌آلات تمام‌اتوماتیک تزریق PVC و پلی‌کربنات، تولید ریسه‌های ال‌ای‌دی با استاندارد واقعی IP68 آغاز گردید تا مشکل نفوذ آب و سوختن لامپ‌ها در فضای باز شهری برای همیشه برطرف شود.', 'erfansanat'),
        'kpi1_label' => __('درجه حفاظت', 'erfansanat'),
        'kpi1_value' => __('استاندارد واقعی IP68', 'erfansanat'),
        'kpi2_label' => __('تکنولوژی ساخت', 'erfansanat'),
        'kpi2_value' => __('تزریق مستقیم پلیمری', 'erfansanat'),
        'footer'     => __('با اسکرول به پایین سال بعد را ببینید', 'erfansanat'),
        'img_main'   => 'images/light-tunnel.jpg',
        'img_top'    => 'images/hero.jpg',
        'img_bottom' => 'images/light-sphere.jpg',
        'caption'    => __('دستاوردهای اجرایی سال ۱۳۹۲', 'erfansanat'),
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۳۹۷',
        'step'       => '۳',
        'badge'      => __('هوشمندسازی NRF', 'erfansanat'),
        'title'      => __('تولید درختان نوری هوشمند و پوینت‌لایت پیکسلی', 'erfansanat'),
        'subtitle'   => __('ورود به عرصه نورپردازی هوشمند فول‌کالر (RGB / DMX)', 'erfansanat'),
        'desc'       => __('طراحی و ساخت درختان نوری هوشمند مدل دلسا و آرتام با تنه کامپوزیت نشکن و بردهای کنترل مرکزی بی‌سیم (NRF)، تحولی بزرگ در زیباسازی میادین و پارک‌های شهری ایجاد نمود.', 'erfansanat'),
        'kpi1_label' => __('کنترلر مرکزی', 'erfansanat'),
        'kpi1_value' => __('همگام‌سازی بی‌سیم NRF', 'erfansanat'),
        'kpi2_label' => __('طول عمر مفید', 'erfansanat'),
        'kpi2_value' => __('بیش از ۵۰,۰۰۰ ساعت', 'erfansanat'),
        'footer'     => __('با اسکرول به پایین سال بعد را ببینید', 'erfansanat'),
        'img_main'   => 'images/light-tree.jpg',
        'img_top'    => 'images/light-sphere.jpg',
        'img_bottom' => 'images/light-tunnel.jpg',
        'caption'    => __('دستاوردهای اجرایی سال ۱۳۹۷', 'erfansanat'),
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۱',
        'step'       => '۴',
        'badge'      => __('گواهینامه‌های رسمی', 'erfansanat'),
        'title'      => __('اخذ گواهینامه ISO 9001:2015 و کدهای GS1', 'erfansanat'),
        'subtitle'   => __('تثبیت جایگاه دانش‌بنیان و تامین‌کننده رسمی سامانه ستاد', 'erfansanat'),
        'desc'       => __('دریافت گواهینامه‌های بین‌المللی مدیریت کیفیت، ثبت ملی کالاها در سامانه ایران‌کد (GS1) و حضور فعال در سامانه تدارکات الکترونیکی دولت (ستاد) جهت تسهیل خریدهای سازمانی شهرداری‌ها.', 'erfansanat'),
        'kpi1_label' => __('استاندارد کیفیت', 'erfansanat'),
        'kpi1_value' => 'ISO 9001:2015',
        'kpi2_label' => __('شناسه کالا', 'erfansanat'),
        'kpi2_value' => __('ثبت رسمی ایران‌کد GS1', 'erfansanat'),
        'footer'     => __('با اسکرول به پایین سال بعد را ببینید', 'erfansanat'),
        'img_main'   => 'images/light-sphere.jpg',
        'img_top'    => 'images/light-tree.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => __('دستاوردهای اجرایی سال ۱۴۰۱', 'erfansanat'),
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۴',
        'step'       => '۵',
        'badge'      => __('+۸۵۰ پروژه شهری', 'erfansanat'),
        'title'      => __('عبور از مرز ۸۵۰ پروژه موفق در ایران و عراق', 'erfansanat'),
        'subtitle'   => __('توسعه سبد محصولات به بیش از ۹۰ تجهیز تخصصی نوری', 'erfansanat'),
        'desc'       => __('عرفان صنعت اصفهان به عنوان مرجع نخست طراحی و تولید المان‌های نوری شهری، علاوه بر پوشش کامل کلان‌شهرهای ایران، اجرای پروژه‌های شاخص نورپردازی در شهرهای مذهبی و تجاری عراق را نیز در کارنامه خود ثبت کرد.', 'erfansanat'),
        'kpi1_label' => __('پروژه‌های اجرا شده', 'erfansanat'),
        'kpi1_value' => __('+۸۵۰ پروژه شهری', 'erfansanat'),
        'kpi2_label' => __('تنوع محصولات', 'erfansanat'),
        'kpi2_value' => __('+۹۰ محصول تخصصی', 'erfansanat'),
        'footer'     => __('با اسکرول به پایین سال بعد را ببینید', 'erfansanat'),
        'img_main'   => 'images/light-tunnel.jpg',
        'img_top'    => 'images/light-tree.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => __('دستاوردهای اجرایی سال ۱۴۰۴', 'erfansanat'),
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۵',
        'step'       => '۶',
        'badge'      => __('برند سانیرما (Sunirma)', 'erfansanat'),
        'title'      => __('ورود به حوزه تولید نیروگاه‌های خورشیدی با برند سانیرما', 'erfansanat'),
        'subtitle'   => __('توسعه زیرساخت‌های انرژی پاک و سامانه‌های فتوولتائیک صنعتی', 'erfansanat'),
        'desc'       => __('در سال ۱۴۰۵، شرکت دانش‌بنیان عرفان صنعت اصفهان با راه‌اندازی برند تخصصی «سانیرما» (Sunirma) وارد عرصه طراحی، تولید سازه‌ها و احداث نیروگاه‌های خورشیدی و سامانه‌های روشنایی سولار شد تا تجربه دو دهه مهندسی برق و سازه را در خدمت تولید انرژی تجدیدپذیر قرار دهد.', 'erfansanat'),
        'kpi1_label' => __('برند تخصصی انرژی خورشیدی', 'erfansanat'),
        'kpi1_value' => __('سانیرما (Sunirma)', 'erfansanat'),
        'kpi2_label' => __('حوزه فعالیت جدید', 'erfansanat'),
        'kpi2_value' => __('تولید و احداث نیروگاه خورشیدی', 'erfansanat'),
        'footer'     => __('آخرین دستاورد (۱۴۰۵ — برند سانیرما)', 'erfansanat'),
        'img_main'   => 'images/sun-light.jpg',
        'img_top'    => 'images/factory.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => __('نیروگاه‌های خورشیدی برند سانیرما — ۱۴۰۵', 'erfansanat'),
        'icon'       => 'sun',
        'theme'      => 'solar',
    ],
];

$rawMilestones = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('timeline_milestones', $defaultMilestones)
    : $defaultMilestones;
$milestones = array_values(array_filter($rawMilestones, static function (array $row): bool {
    return trim((string) ($row['year'] ?? '')) !== ''
        || trim((string) ($row['title'] ?? '')) !== ''
        || trim((string) ($row['subtitle'] ?? '')) !== ''
        || trim((string) ($row['desc'] ?? '')) !== ''
        || trim((string) ($row['kpi1_value'] ?? '')) !== ''
        || trim((string) ($row['kpi2_value'] ?? '')) !== ''
        || trim((string) ($row['img_main'] ?? '')) !== ''
        || trim((string) ($row['img_top'] ?? '')) !== ''
        || trim((string) ($row['img_bottom'] ?? '')) !== '';
}));

$totalMilestones = count($milestones);
if ($totalMilestones === 0) {
    return;
}

$assetFn   = function_exists('es_asset') ? 'es_asset' : static fn(string $p): string => $p;
$toFaNum   = static fn(int $n): string => function_exists('es_fa_num') ? es_fa_num((string) $n) : (string) $n;
$tlBlankPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
$renderImg = static function (string $raw, string $alt, int $w, int $h, string $cls, string $size = 'medium_large', bool $defer = false) use ($assetFn, $tlBlankPx): string {
    if ($raw === '') {
        return '';
    }
    if (function_exists('es_render_theme_image')) {
        $html = es_render_theme_image($raw, '', $size, [
            'alt'      => $alt,
            'width'    => $w,
            'height'   => $h,
            'class'    => $cls,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]);
    } else {
        $src  = $assetFn($raw);
        $html = '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" width="' . esc_attr((string) $w) . '" height="' . esc_attr((string) $h) . '" class="' . esc_attr($cls) . '" loading="lazy" decoding="async" />';
    }
    if ($defer && $html !== '') {
        $html = (string) preg_replace('/\bsrcset="([^"]*)"/i', 'data-tl-srcset="$1"', $html, 1);
        $html = (string) preg_replace('/\bsrc="([^"]+)"/i', 'src="' . $tlBlankPx . '" data-tl-src="$1"', $html, 1);
    }
    return $html;
};

$firstYear    = (string) ($milestones[0]['year'] ?? '');
$firstStep    = trim((string) ($milestones[0]['step'] ?? '')) ?: $toFaNum(1);
$firstBadge   = (string) ($milestones[0]['badge'] ?? '');
$firstTheme   = (($milestones[0]['theme'] ?? 'emerald') === 'solar') ? 'solar' : 'emerald';
$initialScale = number_format(max(0.1, min(1.0, 1 / max(1, $totalMilestones))), 4, '.', '');
$orbitStepDeg = $totalMilestones > 0 ? (360 / $totalMilestones) : 360;
$arcDashTotal = 2 * M_PI * 176; // r=176 SVG orbital ring circumference (~1105.84)
$arcDashInit  = number_format($arcDashTotal * (1 - ($totalMilestones > 1 ? 0 : 1)), 2, '.', '');
?>
<section id="company-history" data-history-scroll-track="true" data-history-total="<?php echo esc_attr((string) $totalMilestones); ?>" data-active-theme="<?php echo esc_attr($firstTheme); ?>" aria-label="<?php esc_attr_e('تاریخچه شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'); ?>" class="es-tl-section es-tl-orbital-section relative mx-auto max-w-[1300px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-4">
    <div data-history-runway="true" class="es-tl-runway<?php echo $totalMilestones <= 1 ? ' es-tl-runway--single' : ''; ?>">
        <div data-history-sticky="true" data-history-stage="true" class="es-tl-sticky">
            <div class="es-tl-orbital-shell">
                <div class="es-tl-orbital-aura" aria-hidden="true"></div>

                <!-- Header -->
                <div class="relative z-10 mx-auto flex max-w-2xl flex-col items-center gap-1.5 text-center">
                    <?php if (trim($timelineKicker) !== '') : ?>
                    <div data-history-reveal="0">
                        <div class="es-tl-kicker inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[12.5px]">
                            <span aria-hidden="true" class="es-tl-kicker-bar h-3.5 w-1 rounded-full bg-emerald-600"></span>
                            <span><?php echo esc_html($timelineKicker); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (trim($timelineTitle) !== '') : ?>
                    <div data-history-reveal="1">
                        <h2 class="text-2xl font-black leading-[1.28] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[1.9rem]"><?php echo wp_kses_post($timelineTitle); ?></h2>
                    </div>
                    <?php endif; ?>
                    <?php if (trim($timelineDesc) !== '') : ?>
                    <div data-history-reveal="2">
                        <p class="text-[13px] leading-6 font-medium text-slate-600 sm:text-sm sm:leading-6"><?php echo esc_html($timelineDesc); ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Main Orbital Stage: Rotating Solar Dial + Editorial Story Deck -->
                <div data-history-reveal="3" class="es-tl-orbital-grid relative z-10 mt-6">

                    <!-- Right Column (in RTL): Solar Orbital Dial -->
                    <div class="es-tl-orbit-col">
                        <div class="es-tl-orbit" data-history-orbit="true" data-orbit-count="<?php echo esc_attr((string) $totalMilestones); ?>">
                            <span class="es-tl-orbit-reticle" aria-hidden="true"></span>
                            <span class="es-tl-orbit-ring-dashed" aria-hidden="true"></span>

                            <!-- SVG Progress Halo Arc -->
                            <svg class="es-tl-orbit-svg" viewBox="0 0 380 380" fill="none" aria-hidden="true">
                                <circle cx="190" cy="190" r="176" stroke="currentColor" stroke-width="2" class="es-tl-orbit-track"></circle>
                                <circle cx="190" cy="190" r="176" stroke="currentColor" stroke-width="4" stroke-linecap="round"
                                    class="es-tl-orbit-arc"
                                    data-history-orbit-arc="true"
                                    stroke-dasharray="<?php echo esc_attr(number_format($arcDashTotal, 2, '.', '')); ?>"
                                    stroke-dashoffset="<?php echo esc_attr($arcDashInit); ?>"
                                    transform="rotate(-90 190 190)"></circle>
                            </svg>

                            <!-- Rotating Ring of Year Nodes -->
                            <div class="es-tl-orbit-rotator" data-history-orbit-rotator="true" style="transform:rotate(0deg)" role="tablist" aria-label="<?php esc_attr_e('سال‌های شاخص تاریخچه شرکت', 'erfansanat'); ?>">
                                <?php foreach ($milestones as $idx => $m) :
                                    $isFirst  = ($idx === 0);
                                    $state    = $isFirst ? 'active' : 'upcoming';
                                    $mYear    = (string) ($m['year'] ?? '');
                                    $mStep    = trim((string) ($m['step'] ?? '')) ?: $toFaNum($idx + 1);
                                    $mBadge   = (string) ($m['badge'] ?? '');
                                    $mTheme   = (($m['theme'] ?? 'emerald') === 'solar') ? 'solar' : 'emerald';
                                    $angDeg   = $idx * $orbitStepDeg - 90;
                                    $angRad   = deg2rad($angDeg);
                                    $pctX     = number_format(50 + cos($angRad) * 46.3, 3, '.', '');
                                    $pctY     = number_format(50 + sin($angRad) * 46.3, 3, '.', '');
                                ?>
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected="<?php echo $isFirst ? 'true' : 'false'; ?>"
                                    aria-label="<?php echo esc_attr(__('سال ', 'erfansanat') . $mYear . ($mBadge !== '' ? ' - ' . $mBadge : '')); ?>"
                                    title="<?php echo esc_attr($mYear . ($mBadge !== '' ? ' · ' . $mBadge : '')); ?>"
                                    data-home2-history-btn="<?php echo esc_attr((string) $idx); ?>"
                                    aria-controls="es-tl-panel-<?php echo esc_attr((string) $idx); ?>"
                                    data-state="<?php echo esc_attr($state); ?>"
                                    data-theme="<?php echo esc_attr($mTheme); ?>"
                                    data-badge="<?php echo esc_attr($mBadge); ?>"
                                    data-step="<?php echo esc_attr($mStep); ?>"
                                    style="left:<?php echo esc_attr($pctX); ?>%;top:<?php echo esc_attr($pctY); ?>%;transform:rotate(0deg) scale(<?php echo $isFirst ? '1.14' : '1'; ?>)"
                                    class="es-tl-tab es-tl-orbit-node cursor-pointer"
                                >
                                    <span class="es-tl-tab-year font-black tabular-nums"><?php echo esc_html($mYear); ?></span>
                                    <span class="es-tl-tab-step sr-only"><span class="es-tl-step-num"><?php echo esc_html($mStep); ?></span></span>
                                    <span class="es-tl-node-check" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                    <span class="es-tl-tab-badge sr-only"><?php echo esc_html($mBadge); ?></span>
                                </button>
                                <?php endforeach; ?>
                            </div>

                            <!-- Central Frosted Compass Core -->
                            <div class="es-tl-orbit-core">
                                <span class="es-tl-core-step tabular-nums" data-history-core-step="true"><?php esc_html_e('گام', 'erfansanat'); ?> <?php echo esc_html($firstStep); ?> <?php esc_html_e('از', 'erfansanat'); ?> <?php echo esc_html($toFaNum($totalMilestones)); ?></span>
                                <span class="sr-only" aria-live="polite" data-history-step-label="true"><?php esc_html_e('گام', 'erfansanat'); ?> <?php echo esc_html($firstStep); ?> <?php esc_html_e('از', 'erfansanat'); ?> <?php echo esc_html($toFaNum($totalMilestones)); ?> <?php esc_html_e('(سال', 'erfansanat'); ?> <?php echo esc_html($firstYear); ?>)</span>
                                <div class="es-tl-core-year tabular-nums" data-history-core-year="true"><?php echo esc_html($firstYear); ?></div>
                                <div class="es-tl-core-badge" data-history-core-badge="true"><?php echo esc_html($firstBadge); ?></div>
                                <?php if ($totalMilestones > 1) : ?>
                                <div class="es-tl-core-nav">
                                    <button type="button" data-home2-history-prev="true" aria-label="<?php esc_attr_e('سال قبل', 'erfansanat'); ?>" class="es-tl-core-btn cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                    </button>
                                    <button type="button" data-home2-history-next="true" aria-label="<?php esc_attr_e('سال بعد', 'erfansanat'); ?>" class="es-tl-core-btn es-tl-core-btn--primary cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Left Column (in RTL): Editorial Milestone Story Deck -->
                    <div class="es-tl-deck-col">
                        <div class="es-tl-deck" data-dir="next">
                            <?php foreach ($milestones as $idx => $m) :
                                $isFirst    = ($idx === 0);
                                $mYear      = (string) ($m['year'] ?? '');
                                $mStep      = trim((string) ($m['step'] ?? '')) ?: $toFaNum($idx + 1);
                                $mBadge     = (string) ($m['badge'] ?? '');
                                $mTitle     = (string) ($m['title'] ?? '');
                                $mSubtitle  = (string) ($m['subtitle'] ?? '');
                                $mDesc      = (string) ($m['desc'] ?? '');
                                $mKpi1Lbl   = (string) ($m['kpi1_label'] ?? '');
                                $mKpi1Val   = (string) ($m['kpi1_value'] ?? '');
                                $mKpi2Lbl   = (string) ($m['kpi2_label'] ?? '');
                                $mKpi2Val   = (string) ($m['kpi2_value'] ?? '');
                                $mFooter    = (string) ($m['footer'] ?? '');
                                $mCaption   = (string) ($m['caption'] ?? '');
                                $mTheme     = (($m['theme'] ?? 'emerald') === 'solar') ? 'solar' : 'emerald';
                                $mIcon      = (($m['icon'] ?? 'award') === 'sun') ? 'sun' : 'award';
                                $panelClass = 'es-tl-panel es-tl-story-card rounded-3xl p-4 sm:p-5';
                                if ($isFirst) {
                                    $panelClass .= ' is-active';
                                }
                                $isSolar       = ($mTheme === 'solar');
                                $milestoneImgs = [];
                                foreach ([
                                    // The <h3> already carries the title: the main photo gets the caption (or year),
                                    // the two side photos are decorative, so the title is not repeated in alt text.
                                    ['key' => 'img_main',   'alt' => $mCaption !== '' ? $mCaption : __('سال ', 'erfansanat') . $mYear, 'w' => 640, 'h' => 420],
                                    ['key' => 'img_top',    'alt' => '', 'w' => 320, 'h' => 240],
                                    ['key' => 'img_bottom', 'alt' => '', 'w' => 320, 'h' => 240],
                                ] as $imgDef) {
                                    $rawImgSrc = trim((string) ($m[$imgDef['key']] ?? ''));
                                    if ($rawImgSrc !== '') {
                                        $milestoneImgs[] = [
                                            'src' => $rawImgSrc,
                                            'alt' => $imgDef['alt'],
                                            'w'   => $imgDef['w'],
                                            'h'   => $imgDef['h'],
                                        ];
                                    }
                                }
                                $imgCount       = count($milestoneImgs);
                                $deferPanelImgs = ($idx > 0);
                            ?>
                            <div
                                id="es-tl-panel-<?php echo esc_attr((string) $idx); ?>"
                                data-home2-history-panel="<?php echo esc_attr((string) $idx); ?>"
                                data-history-theme="<?php echo esc_attr($mTheme); ?>"
                                class="<?php echo esc_attr($panelClass); ?>"
                            >
                                <span class="es-tl-watermark tabular-nums" aria-hidden="true"><?php echo esc_html($mYear); ?></span>

                                <?php if ($imgCount > 0) : ?>
                                <div class="es-tl-story-media relative z-10">
                                    <?php if ($imgCount === 1) :
                                        $onlyImg = $milestoneImgs[0];
                                    ?>
                                    <div class="es-tl-gallery" data-tl-gallery-count="1">
                                        <div class="es-tl-img-main relative h-44 w-full overflow-hidden rounded-2xl bg-slate-900 sm:h-48 lg:h-[172px]">
                                            <?php echo $renderImg($onlyImg['src'], $onlyImg['alt'], 640, 420, 'h-full w-full object-cover', 'large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/10 to-transparent"></div>
                                            <?php if ($mCaption !== '') : ?>
                                            <div class="es-tl-caption absolute right-3 bottom-3 rounded-xl px-3 py-1.5 text-[11px] font-bold text-white"><?php echo esc_html($mCaption); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php elseif ($imgCount === 2) : ?>
                                    <div class="es-tl-gallery grid grid-cols-12 gap-2.5" data-tl-gallery-count="2">
                                        <div class="es-tl-img-main relative col-span-7 h-40 overflow-hidden rounded-2xl bg-slate-900 sm:h-44 lg:h-[164px]">
                                            <?php echo $renderImg($milestoneImgs[0]['src'], $milestoneImgs[0]['alt'], 640, 420, 'h-full w-full object-cover', 'medium_large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/10 to-transparent"></div>
                                            <?php if ($mCaption !== '') : ?>
                                            <div class="es-tl-caption absolute right-2.5 bottom-2.5 rounded-xl px-2.5 py-1 text-[10.5px] font-bold text-white"><?php echo esc_html($mCaption); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="es-tl-img-sub relative col-span-5 h-40 overflow-hidden rounded-2xl bg-slate-900 sm:h-44 lg:h-[164px]">
                                            <?php echo $renderImg($milestoneImgs[1]['src'], $milestoneImgs[1]['alt'], 420, 420, 'h-full w-full object-cover', 'medium_large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                        </div>
                                    </div>
                                    <?php else : ?>
                                    <div class="es-tl-gallery grid grid-cols-12 gap-2.5" data-tl-gallery-count="3">
                                        <div class="es-tl-img-main relative col-span-7 h-40 overflow-hidden rounded-2xl bg-slate-900 sm:h-44 lg:h-[164px]">
                                            <?php echo $renderImg($milestoneImgs[0]['src'], $milestoneImgs[0]['alt'], 640, 420, 'h-full w-full object-cover', 'medium_large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/10 to-transparent"></div>
                                            <?php if ($mCaption !== '') : ?>
                                            <div class="es-tl-caption absolute right-2.5 bottom-2.5 rounded-xl px-2.5 py-1 text-[10.5px] font-bold text-white"><?php echo esc_html($mCaption); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-span-5 flex flex-col gap-2.5">
                                            <div class="es-tl-img-sub h-[75px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[83px] lg:h-[77px]">
                                                <?php echo $renderImg($milestoneImgs[1]['src'], $milestoneImgs[1]['alt'], 320, 240, 'h-full w-full object-cover', 'medium_large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                            </div>
                                            <div class="es-tl-img-sub h-[75px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[83px] lg:h-[77px]">
                                                <?php echo $renderImg($milestoneImgs[2]['src'], $milestoneImgs[2]['alt'], 320, 240, 'h-full w-full object-cover', 'medium_large', $deferPanelImgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from $renderImg(), built with esc_url()/esc_attr() ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>

                                <div class="relative z-10 text-right<?php echo $imgCount === 0 ? ' lg:col-span-12' : ''; ?>">
                                    <div class="es-tl-stagger es-tl-stagger-1 flex flex-wrap items-center gap-2">
                                        <span class="es-tl-year-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-black tabular-nums">
                                            <?php if ($mIcon === 'sun') : ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="text-amber-500" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>
                                            <?php else : ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                                            <?php endif; ?>
                                            <span><?php esc_html_e('سال', 'erfansanat'); ?> <?php echo esc_html($mYear); ?> <?php esc_html_e('خورشیدی', 'erfansanat'); ?></span>
                                        </span>
                                        <?php if ($mBadge !== '') : ?>
                                        <span class="es-tl-phase-pill rounded-full px-3 py-1 text-[11px] font-extrabold"><?php echo esc_html($mBadge); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="es-tl-stagger es-tl-stagger-2">
                                        <h3 class="mt-2 text-lg font-black text-slate-900 sm:text-xl lg:text-[1.32rem] leading-snug"><?php echo esc_html($mTitle); ?></h3>
                                        <?php if ($mSubtitle !== '') : ?>
                                        <div class="mt-0.5 text-xs font-extrabold <?php echo $isSolar ? 'text-amber-700' : 'text-emerald-700'; ?> sm:text-[12.5px]"><?php echo esc_html($mSubtitle); ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="es-tl-stagger es-tl-stagger-3">
                                        <?php if ($mDesc !== '') : ?>
                                        <p class="mt-2 text-right text-xs leading-6 font-medium text-slate-600 sm:text-[13px] sm:leading-[1.7]"><?php echo esc_html($mDesc); ?></p>
                                        <?php endif; ?>

                                        <?php if ($mKpi1Lbl !== '' || $mKpi1Val !== '' || $mKpi2Lbl !== '' || $mKpi2Val !== '') : ?>
                                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            <?php if ($mKpi1Lbl !== '' || $mKpi1Val !== '') : ?>
                                            <div class="es-tl-kpi rounded-2xl px-3.5 py-2">
                                                <div class="flex items-center gap-1.5 text-[10.5px] font-semibold text-slate-500">
                                                    <span class="es-tl-kpi-dot" aria-hidden="true"></span>
                                                    <span><?php echo esc_html($mKpi1Lbl); ?></span>
                                                </div>
                                                <div class="mt-0.5 text-xs font-black text-slate-900 sm:text-[13px]"><?php echo esc_html($mKpi1Val); ?></div>
                                            </div>
                                            <?php endif; ?>
                                            <?php if ($mKpi2Lbl !== '' || $mKpi2Val !== '') : ?>
                                            <div class="es-tl-kpi rounded-2xl px-3.5 py-2">
                                                <div class="flex items-center gap-1.5 text-[10.5px] font-semibold text-slate-500">
                                                    <span class="es-tl-kpi-dot" aria-hidden="true"></span>
                                                    <span><?php echo esc_html($mKpi2Lbl); ?></span>
                                                </div>
                                                <div class="mt-0.5 text-xs font-black text-slate-900 sm:text-[13px]"><?php echo esc_html($mKpi2Val); ?></div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="es-tl-stagger es-tl-stagger-4 mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-2.5">
                                        <span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php esc_html_e('مرحله', 'erfansanat'); ?> <?php echo esc_html($mStep); ?> <?php esc_html_e('از', 'erfansanat'); ?> <?php echo esc_html($toFaNum($totalMilestones)); ?><?php if ($mFooter !== '') : ?> · <span class="<?php echo $isSolar ? 'text-amber-700' : 'text-emerald-700'; ?>"><?php echo esc_html($mFooter); ?></span><?php endif; ?></span>
                                        <?php if ($totalMilestones > 1) : ?>
                                        <div class="flex items-center gap-2 lg:hidden">
                                            <button type="button" data-home2-history-prev="true" aria-label="<?php esc_attr_e('سال قبل', 'erfansanat'); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                                <span><?php echo esc_html($timelinePrevText); ?></span>
                                            </button>
                                            <button type="button" data-home2-history-next="true" aria-label="<?php esc_attr_e('سال بعد', 'erfansanat'); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
                                                <span><?php echo esc_html($timelineNextText); ?></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                            </button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if ($totalMilestones > 1) : ?>
                <div data-history-scroll-cue="true" data-is-last="false" class="es-tl-scroll-cue relative z-10 mt-2.5 hidden lg:flex items-center justify-center gap-2 text-xs font-bold text-slate-500">
                    <span data-history-scroll-cue-text="true" data-default-cue="<?php echo esc_attr($timelineScrollCueText); ?>"><?php echo esc_html($timelineScrollCueText); ?></span>
                    <span class="es-tl-cue-arrow inline-flex h-6 w-6 items-center justify-center rounded-full border border-slate-200/80 bg-white/85 text-emerald-700" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
