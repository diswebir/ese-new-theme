<?php
/**
 * Home Section: section-projects-grid
 *
 * Fully configurable showcase gallery connected to Theme Options:
 * - urban_kicker, urban_title, urban_desc, home_projects_card_style
 * - urban_show_all_tab, urban_all_tab_label, urban_projects_limit, urban_orderby
 * - urban_tabs repeater (custom tab label, project_type term_id, term_slugs, manual project_ids, orderby, auto limit, empty_hide)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$toFaDigits = static fn (int $n): string => function_exists('es_fa_num') ? es_fa_num((string) $n) : (string) $n;

$homeProjCardStyle = function_exists('es_resolve_card_style')
    ? es_resolve_card_style('home_projects_card_style', 'project_card_style', 'card-1')
    : 'card-1';

$showAllTab  = function_exists('es_is_on') ? es_is_on('urban_show_all_tab', true) : true;
$allTabLabel = function_exists('es_opt') ? trim((string) es_opt('urban_all_tab_label', 'همه سازه‌های نوری')) : __('همه سازه‌های نوری', 'erfansanat');
if ($allTabLabel === '') {
    $allTabLabel = __('همه سازه‌های نوری', 'erfansanat');
}
$allLimitRaw = function_exists('es_opt') ? (int) es_opt('urban_projects_limit', 0) : 0;
$allLimit    = max(0, $allLimitRaw); // Auto-counted from categories + slugs + manual IDs (kept referenced for schema parity).

$orderbyOpt = function_exists('es_opt') ? (string) es_opt('urban_orderby', 'date') : 'date';

$defaultTabs = [
    [
        'label'       => __('تونل و درخت نوری', 'erfansanat'),
        'term_id'     => '0',
        'term_slugs'  => __('light-tunnel,تونل-نوری,تونل-کمانی,تونل-نوری-قلبی,تونل-نیم-ارک,light-tree,درخت-نوری', 'erfansanat'),
        'project_ids' => '',
        'orderby'     => 'inherit',
        'limit'       => 0,
        'empty_hide'  => '0',
    ],
    [
        'label'       => __('میادین و بلوار', 'erfansanat'),
        'term_id'     => '0',
        'term_slugs'  => __('square-lighting,field-lighting,urban-lighting,luminous-elements,street-lighting,bridge-lighting,illuminated-ceiling,pole-lighting,sun-facing,نورپردازی-المان-شهری,نورپردازی-پارک,نورپردازی-معابر', 'erfansanat'),
        'project_ids' => '',
        'orderby'     => 'inherit',
        'limit'       => 0,
        'empty_hide'  => '0',
    ],
];

$allOptions        = function_exists('es_option') ? es_option() : [];
$tabsExplicitlySet = is_array($allOptions) && array_key_exists('urban_tabs', $allOptions);
$configuredTabs    = function_exists('es_opt') ? es_opt('urban_tabs', null) : $defaultTabs;
if (is_string($configuredTabs)) {
    $decodedTabs    = json_decode($configuredTabs, true);
    $configuredTabs = is_array($decodedTabs) ? $decodedTabs : [];
}
if (!is_array($configuredTabs)) {
    $configuredTabs = [];
}
if (!$tabsExplicitlySet && empty($configuredTabs)) {
    $configuredTabs = $defaultTabs;
}

$fetchProjectIds = static function (array $extraArgs): array {
    $baseArgs = [
        'post_type'              => 'projects',
        'post_status'            => 'publish',
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ];
    $q = new \WP_Query(array_merge($baseArgs, $extraArgs));
    $ids = is_array($q->posts) ? array_values(array_unique(array_map('intval', $q->posts))) : [];
    wp_reset_postdata();
    return $ids;
};

$hasLiveProjects = !empty($fetchProjectIds(['posts_per_page' => 1]));

// Normalized tab definitions for rendering & per-item membership
$renderedTabs   = [];
$itemsByKey     = []; // key => ['id' => int, 'cats' => string[], 'fallback' => array|null]

if ($hasLiveProjects) {
    $computed   = function_exists('es_compute_urban_projects_counts')
        ? es_compute_urban_projects_counts($configuredTabs, $orderbyOpt)
        : ['tabs' => [], 'all_ids' => [], 'all_total' => 0];
    $tabBuckets = [];
    foreach (array_values($configuredTabs) as $tIdx => $tabRow) {
        if (!is_array($tabRow)) {
            continue;
        }
        $tabLabel = trim((string) ($tabRow['label'] ?? ''));
        if ($tabLabel === '') {
            continue;
        }
        $tabKey     = 'tab-' . $tIdx;
        $emptyHide  = !empty($tabRow['empty_hide']) && (string) $tabRow['empty_hide'] !== '0';
        $matchedIds = isset($computed['tabs'][$tIdx]['ids']) && is_array($computed['tabs'][$tIdx]['ids'])
            ? $computed['tabs'][$tIdx]['ids']
            : [];

        if ($emptyHide && empty($matchedIds)) {
            continue;
        }

        $renderedTabs[] = [
            'key'   => $tabKey,
            'label' => $tabLabel,
            'count' => count($matchedIds),
            'ids'   => $matchedIds,
        ];
        $tabBuckets[$tabKey] = $matchedIds;
    }

    // Combined unique union across all tabs' categories + slugs + manual IDs (round-robin ordered).
    $allPoolIds = $showAllTab && is_array($computed['all_ids'] ?? null)
        ? array_values(array_unique(array_map('intval', $computed['all_ids'])))
        : [];

    $addMembership = static function (int $pid, string $catKey, int $position) use (&$itemsByKey): void {
        if ($pid <= 0) {
            return;
        }
        $mapKey = 'p_' . $pid;
        if (!isset($itemsByKey[$mapKey])) {
            $itemsByKey[$mapKey] = [
                'id'       => $pid,
                'cats'     => [],
                'orderMap' => [],
            ];
        }
        if (!in_array($catKey, $itemsByKey[$mapKey]['cats'], true)) {
            $itemsByKey[$mapKey]['cats'][] = $catKey;
        }
        $itemsByKey[$mapKey]['orderMap'][$catKey] = $position;
    };

    foreach (array_values($allPoolIds) as $pos => $pid) {
        $addMembership($pid, 'all', $pos);
    }
    foreach ($tabBuckets as $tabKey => $ids) {
        foreach (array_values($ids) as $pos => $pid) {
            $addMembership((int) $pid, $tabKey, $pos);
        }
    }
    $portfolioItems = array_values($itemsByKey);
    $countAll       = count($allPoolIds);
} else {
    $fallbackPool = [
        [
            'id' => 0, 'slugs' => ['urban', 'square-lighting', 'luminous-elements'], 'title' => __('اجرای پروژه نیم هرم نوری اهواز', 'erfansanat'), 'type' => __('المان‌های نورانی', 'erfansanat'), 'city' => __('اهواز', 'erfansanat'), 'finish_time' => '۱۴۰۳', 'image' => es_asset('images/light-element.webp'), 'permalink' => home_url('/projects/ahvaz-semi-pyramid-light/'),
        ],
        [
            'id' => 0, 'slugs' => ['urban', 'field-lighting', 'square-lighting'], 'title' => __('نورپردازی میدان شهدای جهان اسلام اصفهان', 'erfansanat'), 'type' => __('نورپردازی میدان', 'erfansanat'), 'city' => __('اصفهان', 'erfansanat'), 'finish_time' => '۱۴۰۱', 'image' => es_asset('images/light-sphere.webp'), 'permalink' => home_url('/projects/esfahan-shohada-square/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tunnel', 'تونل-نوری'], 'title' => __('تونل نوری نیم‌آرک استان البرز', 'erfansanat'), 'type' => __('تونل نوری', 'erfansanat'), 'city' => __('استان البرز', 'erfansanat'), 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/half-arch-tunnel-alborz/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tunnel', 'تونل-نوری'], 'title' => __('تونل نوری ۹۰ درجه استان البرز', 'erfansanat'), 'type' => __('تونل نوری', 'erfansanat'), 'city' => __('استان البرز', 'erfansanat'), 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/tunnel-90-alborz/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tree', 'درخت-نوری'], 'title' => __('المان درخت نوری آرتام دو طبقه', 'erfansanat'), 'type' => __('درخت نوری', 'erfansanat'), 'city' => __('اصفهان', 'erfansanat'), 'finish_time' => '۱۴۰۴', 'image' => es_asset('images/light-tree.webp'), 'permalink' => home_url('/projects/artam-tree-midan/'),
        ],
    ];

    foreach ($fallbackPool as $fIdx => &$fItem) {
        $fItem['cats']     = $showAllTab ? ['all'] : [];
        $fItem['orderMap'] = $showAllTab ? ['all' => $fIdx] : [];
    }
    unset($fItem);

    foreach (array_values($configuredTabs) as $tIdx => $tabRow) {
        if (!is_array($tabRow)) {
            continue;
        }
        $tabLabel = trim((string) ($tabRow['label'] ?? ''));
        if ($tabLabel === '') {
            continue;
        }
        $tabKey      = 'tab-' . $tIdx;
        $slugToks    = array_filter(array_map(static fn ($s) => mb_strtolower(trim(urldecode($s))), explode(',', (string) ($tabRow['term_slugs'] ?? ''))));
        $emptyHide   = !empty($tabRow['empty_hide']) && (string) $tabRow['empty_hide'] !== '0';
        $rawTabOrder = trim((string) ($tabRow['orderby'] ?? 'inherit'));
        $tabOrderKey = ($rawTabOrder === '' || $rawTabOrder === 'inherit') ? $orderbyOpt : $rawTabOrder;
        $matchedIdxs = [];

        foreach ($fallbackPool as $fIdx => $fItem) {
            if (!empty($slugToks) && array_intersect($fItem['slugs'], $slugToks)) {
                $matchedIdxs[] = $fIdx;
            }
        }

        if ($tabOrderKey === 'date_asc') {
            $matchedIdxs = array_reverse($matchedIdxs);
        } elseif ($tabOrderKey === 'title') {
            usort($matchedIdxs, static fn (int $a, int $b): int => strcmp((string) ($fallbackPool[$a]['title'] ?? ''), (string) ($fallbackPool[$b]['title'] ?? '')));
        } elseif ($tabOrderKey === 'rand') {
            shuffle($matchedIdxs);
        }

        $matched = count($matchedIdxs);

        foreach ($matchedIdxs as $pos => $fIdx) {
            $fallbackPool[$fIdx]['cats'][]            = $tabKey;
            $fallbackPool[$fIdx]['orderMap'][$tabKey] = $pos;
        }

        if ($emptyHide && $matched === 0) {
            continue;
        }

        $renderedTabs[] = [
            'key'   => $tabKey,
            'label' => $tabLabel,
            'count' => $matched,
        ];
    }

    $portfolioItems = $fallbackPool;
    $countAll       = count($fallbackPool);
}

$activeTabKey = $showAllTab ? 'all' : ($renderedTabs[0]['key'] ?? '');
if ($activeTabKey !== '' && !empty($portfolioItems)) {
    usort($portfolioItems, static function (array $a, array $b) use ($activeTabKey): int {
        $aMap = is_array($a['orderMap'] ?? null) ? $a['orderMap'] : [];
        $bMap = is_array($b['orderMap'] ?? null) ? $b['orderMap'] : [];
        $aPos = array_key_exists($activeTabKey, $aMap) ? (int) $aMap[$activeTabKey] : PHP_INT_MAX;
        $bPos = array_key_exists($activeTabKey, $bMap) ? (int) $bMap[$activeTabKey] : PHP_INT_MAX;
        return $aPos <=> $bPos;
    });
}

$sliderStyleRaw = function_exists('es_opt') ? (string) es_opt('urban_slider_style', 'glass_dock') : 'glass_dock';
$sliderStyle    = in_array($sliderStyleRaw, ['glass_dock', 'matrix_2row'], true) ? $sliderStyleRaw : 'glass_dock';
$sliderLoop     = function_exists('es_is_on') ? es_is_on('urban_slider_loop', true) : true;
$sliderAutoplay = function_exists('es_is_on') ? es_is_on('urban_slider_autoplay', false) : false;
$sliderInterval = max(2, min(15, (int) (function_exists('es_opt') ? es_opt('urban_slider_interval', 4) : 4) ?: 4));

$initVisibleCount = 0;
foreach ($portfolioItems as $pCountItem) {
    $catsForCount = is_array($pCountItem['cats'] ?? null) ? $pCountItem['cats'] : [];
    if ($activeTabKey === '' || in_array($activeTabKey, $catsForCount, true)) {
        $initVisibleCount++;
    }
}
$initSliderActive = $initVisibleCount > 5;
$initModeAttr     = $initSliderActive ? $sliderStyle : 'grid';
$sectionClasses   = 'es-urban-port relative z-10 mx-auto max-w-[1300px] px-4 pt-2 pb-12 sm:px-6 sm:pb-16 lg:px-8';
if ($initSliderActive) {
    $sectionClasses .= ' es-urban-port--slider ' . ($sliderStyle === 'matrix_2row' ? 'es-urban-port--matrix' : 'es-urban-port--dock');
}
?>
<section
    aria-label="<?php esc_attr_e('گالری نمونه‌کارها و پروژه‌های اجراشده عرفان صنعت', 'erfansanat'); ?>"
    class="<?php echo esc_attr($sectionClasses); ?>"
    data-urban-slider-root="true"
    data-urban-slider-style="<?php echo esc_attr($sliderStyle); ?>"
    data-urban-slider-loop="<?php echo $sliderLoop ? '1' : '0'; ?>"
    data-urban-slider-autoplay="<?php echo $sliderAutoplay ? '1' : '0'; ?>"
    data-urban-slider-interval="<?php echo esc_attr((string) $sliderInterval); ?>"
    data-urban-slider-mode="<?php echo esc_attr($initModeAttr); ?>"
>
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200/85 bg-white p-5 lg:flex-row lg:items-center sm:p-6">
        <div class="min-w-0 flex-1">
            <div class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-700">
                <span aria-hidden="true" class="h-3 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html(function_exists('es_opt') ? es_opt('urban_kicker') : __('المان‌های نمادین میادین', 'erfansanat')); ?></span>
            </div>
            <h2 class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('urban_title') : __('طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند', 'erfansanat')); ?>
            </h2>
            <?php $urbanDesc = function_exists('es_opt') ? es_opt('urban_desc') : __('المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.', 'erfansanat'); if (!empty($urbanDesc)) : ?>
            <p class="mt-1 text-xs font-medium text-slate-600"><?php echo esc_html($urbanDesc); ?></p>
            <?php endif; ?>
        </div>
        <div class="flex w-full flex-col items-stretch gap-2.5 max-w-full sm:w-auto sm:flex-row sm:flex-nowrap sm:items-center lg:shrink-0">
            <?php if ($showAllTab || !empty($renderedTabs)) : ?>
            <div role="tablist" aria-label="<?php esc_attr_e('دسته‌بندی نمونه‌کارها', 'erfansanat'); ?>" class="inline-flex min-w-0 flex-nowrap items-center gap-1 sm:gap-1.5 overflow-x-auto no-scrollbar scroll-px-1.5 rounded-2xl border border-slate-200/85 bg-[#f6f8f7] p-1 sm:p-1.5 w-full sm:w-auto max-w-full after:content-[''] after:block after:w-0 after:shrink-0 sm:after:hidden">
                <?php if ($showAllTab) : ?>
                <button type="button" role="tab" aria-controls="es-home2-port-grid" aria-selected="<?php echo $activeTabKey === 'all' ? 'true' : 'false'; ?>" data-home2-port-tab="all" class="inline-flex shrink-0 items-center gap-1 sm:gap-1.5 rounded-xl px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 text-[11px] sm:text-xs font-extrabold transition-colors duration-150 cursor-pointer whitespace-nowrap <?php echo $activeTabKey === 'all' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'; ?>">
                    <span><?php echo esc_html($allTabLabel); ?></span>
                    <span class="rounded-md px-1.5 py-0.5 text-[9.5px] sm:text-[10px] font-black tabular-nums <?php echo $activeTabKey === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200/75 text-slate-600'; ?>"><?php echo esc_html($toFaDigits($countAll)); ?></span>
                </button>
                <?php endif; ?>
                <?php foreach ($renderedTabs as $rTab) :
                    $isActiveTab = ($activeTabKey === $rTab['key']);
                ?>
                <button type="button" role="tab" aria-controls="es-home2-port-grid" aria-selected="<?php echo $isActiveTab ? 'true' : 'false'; ?>" data-home2-port-tab="<?php echo esc_attr($rTab['key']); ?>" class="inline-flex shrink-0 items-center gap-1 sm:gap-1.5 rounded-xl px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 text-[11px] sm:text-xs font-extrabold transition-colors duration-150 cursor-pointer whitespace-nowrap <?php echo $isActiveTab ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'; ?>">
                    <span><?php echo esc_html($rTab['label']); ?></span>
                    <span class="rounded-md px-1.5 py-0.5 text-[9.5px] sm:text-[10px] font-black tabular-nums <?php echo $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-200/75 text-slate-600'; ?>"><?php echo esc_html($toFaDigits((int) $rTab['count'])); ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="es-urban-matrix-ctrl self-center sm:self-auto<?php echo ($initSliderActive && $sliderStyle === 'matrix_2row') ? '' : ' hidden'; ?>" data-urban-matrix-ctrl="true">
                <span class="es-urban-counter tabular-nums" data-urban-counter="matrix"><?php echo esc_html($toFaDigits($initVisibleCount)); ?> <?php esc_html_e('پروژه', 'erfansanat'); ?></span>
                <?php if ($sliderAutoplay) : ?>
                <button type="button" class="es-urban-nav-btn es-urban-nav-btn--sq" data-urban-autoplay-toggle="true" aria-label="<?php esc_attr_e('توقف یا پخش خودکار اسلایدر', 'erfansanat'); ?>" aria-pressed="false" title="<?php esc_attr_e('توقف / پخش خودکار', 'erfansanat'); ?>">
                    <svg class="es-urban-ico-pause" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>
                    <svg class="es-urban-ico-play" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                </button>
                <?php endif; ?>
                <button type="button" class="es-urban-nav-btn es-urban-nav-btn--sq" data-urban-prev="true" aria-label="<?php esc_attr_e('پروژه‌های قبلی', 'erfansanat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
                <button type="button" class="es-urban-nav-btn es-urban-nav-btn--sq" data-urban-next="true" aria-label="<?php esc_attr_e('پروژه‌های بعدی', 'erfansanat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Single Deduplicated Filterable Projects Grid / Slider Viewport -->
    <div class="es-urban-viewport" data-urban-viewport="true">
        <div id="es-home2-port-grid" data-home2-port-grid="true" class="es-urban-track grid mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        // Bulk-prime all project posts, postmeta, taxonomy terms (city/project_type), and featured thumbnails
        // before rendering cards to eliminate ~340 per-card N+1 SQL queries on the homepage.
        $liveProjectIds = [];
        foreach ($portfolioItems as $primeItem) {
            $primePid = (int) ($primeItem['id'] ?? 0);
            if ($primePid > 0) {
                $liveProjectIds[$primePid] = $primePid;
            }
        }
        if (!empty($liveProjectIds) && function_exists('_prime_post_caches')) {
            $liveProjectIds = array_values($liveProjectIds);
            _prime_post_caches($liveProjectIds, true, true);
            $primeThumbIds = [];
            foreach ($liveProjectIds as $primePid) {
                $primeTid = function_exists('get_post_thumbnail_id') ? (int) get_post_thumbnail_id($primePid) : 0;
                if ($primeTid > 0) {
                    $primeThumbIds[$primeTid] = $primeTid;
                }
            }
            if (!empty($primeThumbIds)) {
                _prime_post_caches(array_values($primeThumbIds), false, true);
            }
        }

        global $post;
        $prevPost = $post ?? null;
        foreach ($portfolioItems as $pItem) :
            $itemCats      = is_array($pItem['cats'] ?? null) ? $pItem['cats'] : [];
            $itemOrderMap  = is_array($pItem['orderMap'] ?? null) ? $pItem['orderMap'] : [];
            $catAttr       = implode(' ', $itemCats);
            $orderJson     = wp_json_encode($itemOrderMap);
            $initOrderVal  = ($activeTabKey !== '' && array_key_exists($activeTabKey, $itemOrderMap)) ? (int) $itemOrderMap[$activeTabKey] : 999;
            $isInitVisible = ($activeTabKey === '' || in_array($activeTabKey, $itemCats, true));
            $visClass      = $isInitVisible ? 'flex' : 'hidden';
            echo '<div data-home2-port-item="' . esc_attr($catAttr) . '" data-home2-port-order="' . esc_attr($orderJson ?: '{}') . '" style="order:' . esc_attr((string) $initOrderVal) . '" class="' . esc_attr($visClass) . ' flex-col [&>*]:h-full">';
            if ((int) ($pItem['id'] ?? 0) > 0) {
                $itemPost = get_post((int) $pItem['id']);
                if ($itemPost instanceof \WP_Post) {
                    $post = $itemPost;
                    setup_postdata($post);
                    get_template_part('template-parts/cards/card-project', null, [
                        'id'    => (int) $pItem['id'],
                        'style' => $homeProjCardStyle,
                    ]);
                }
            } else {
                $pItem['style'] = $homeProjCardStyle;
                get_template_part('template-parts/cards/card-project', null, $pItem);
            }
            echo '</div>';
        endforeach;
        if ($prevPost instanceof \WP_Post) {
            $post = $prevPost;
            setup_postdata($post);
        } else {
            wp_reset_postdata();
        }
        ?>
        </div>
    </div>

    <!-- Model 6: Floating Glass Control Dock (shown automatically when visible projects > 5 & style=glass_dock) -->
    <div class="es-urban-dock-wrap<?php echo ($initSliderActive && $sliderStyle === 'glass_dock') ? '' : ' hidden'; ?>" data-urban-dock="true">
        <div class="es-urban-glass-dock">
            <button type="button" class="es-urban-nav-btn" data-urban-prev="true" aria-label="<?php esc_attr_e('پروژه‌های قبلی', 'erfansanat'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <span class="es-urban-counter tabular-nums" data-urban-counter="dock"><?php esc_html_e('۱–۵ از', 'erfansanat'); ?> <?php echo esc_html($toFaDigits($initVisibleCount)); ?></span>
            <div class="es-urban-dock-track" aria-hidden="true">
                <div class="es-urban-dock-fill" data-urban-progress="true"></div>
            </div>
            <?php if ($sliderAutoplay) : ?>
            <button type="button" class="es-urban-nav-btn" data-urban-autoplay-toggle="true" aria-label="<?php esc_attr_e('توقف یا پخش خودکار اسلایدر', 'erfansanat'); ?>" aria-pressed="false" title="<?php esc_attr_e('توقف / پخش خودکار', 'erfansanat'); ?>">
                <svg class="es-urban-ico-pause" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>
                <svg class="es-urban-ico-play" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
            </button>
            <?php endif; ?>
            <button type="button" class="es-urban-nav-btn" data-urban-next="true" aria-label="<?php esc_attr_e('پروژه‌های بعدی', 'erfansanat'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
        </div>
    </div>
</section>
