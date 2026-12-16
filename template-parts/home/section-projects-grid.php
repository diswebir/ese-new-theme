<?php
/**
 * Home Section: section-projects-grid
 *
 * Fully configurable showcase gallery connected to Theme Options:
 * - urban_kicker, urban_title, urban_desc, home_projects_card_style
 * - urban_show_all_tab, urban_all_tab_label, urban_projects_limit, urban_orderby
 * - urban_tabs repeater (custom tab label, project_type term_id, term_slugs, manual project_ids, limit, empty_hide)
 * - urban_cta_text, urban_cta_url
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$toFaDigits = static fn (int $n): string => function_exists('es_fa_num') ? es_fa_num((string) $n) : (string) $n;

$homeProjCardStyle = function_exists('es_resolve_card_style')
    ? es_resolve_card_style('home_projects_card_style', 'project_card_style', 'card-1')
    : 'card-1';

$showAllTab  = function_exists('es_is_on') ? es_is_on('urban_show_all_tab', true) : true;
$allTabLabel = function_exists('es_opt') ? trim((string) es_opt('urban_all_tab_label', 'همه سازه‌های نوری')) : 'همه سازه‌های نوری';
if ($allTabLabel === '') {
    $allTabLabel = 'همه سازه‌های نوری';
}
$allLimitRaw = function_exists('es_opt') ? (int) es_opt('urban_projects_limit', 5) : 5;
$allLimit    = max(1, min(20, $allLimitRaw ?: 5));

$orderbyOpt = function_exists('es_opt') ? (string) es_opt('urban_orderby', 'date') : 'date';
$queryOrder = match ($orderbyOpt) {
    'date_asc'   => ['orderby' => 'date', 'order' => 'ASC'],
    'title'      => ['orderby' => 'title', 'order' => 'ASC'],
    'menu_order' => ['orderby' => 'menu_order date', 'order' => 'ASC'],
    'rand'       => ['orderby' => 'rand', 'order' => 'DESC'],
    default      => ['orderby' => 'date', 'order' => 'DESC'],
};

$defaultTabs = [
    [
        'label'       => 'تونل و درخت نوری',
        'term_id'     => '0',
        'term_slugs'  => 'light-tunnel,تونل-نوری,تونل-کمانی,تونل-نوری-قلبی,تونل-نیم-ارک,light-tree,درخت-نوری',
        'project_ids' => '',
        'limit'       => 5,
        'empty_hide'  => '0',
    ],
    [
        'label'       => 'میادین و بلوار',
        'term_id'     => '0',
        'term_slugs'  => 'square-lighting,field-lighting,urban-lighting,luminous-elements,street-lighting,bridge-lighting,illuminated-ceiling,pole-lighting,sun-facing,نورپردازی-المان-شهری,نورپردازی-پارک,نورپردازی-معابر',
        'project_ids' => '',
        'limit'       => 5,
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

// Build fast lookup tables for `project_type` taxonomy terms (handles URL-encoded Persian slugs cleanly)
$termLookup = [];
$termsList  = function_exists('get_terms')
    ? get_terms(['taxonomy' => 'project_type', 'hide_empty' => false])
    : [];
if (is_array($termsList) && !is_wp_error($termsList)) {
    foreach ($termsList as $termObj) {
        if (!isset($termObj->term_id)) {
            continue;
        }
        $tid         = (int) $termObj->term_id;
        $rawSlug     = mb_strtolower(trim((string) ($termObj->slug ?? '')));
        $decodedSlug = mb_strtolower(trim(urldecode((string) ($termObj->slug ?? ''))));
        $termName    = mb_strtolower(trim((string) ($termObj->name ?? '')));
        foreach ([$rawSlug, $decodedSlug, $termName, (string) $tid] as $lookupKey) {
            if ($lookupKey !== '' && !isset($termLookup[$lookupKey])) {
                $termLookup[$lookupKey] = $tid;
            }
        }
    }
}

$parseCsvIds = static function (string $csv): array {
    $parts = preg_split('/[\s,]+/', trim($csv)) ?: [];
    $ids   = [];
    foreach ($parts as $part) {
        $id = (int) $part;
        if ($id > 0 && !in_array($id, $ids, true)) {
            $ids[] = $id;
        }
    }
    return $ids;
};

$resolveTabTermIds = static function (array $tabRow) use ($termLookup): array {
    $resolved = [];
    $primaryId = (int) ($tabRow['term_id'] ?? 0);
    if ($primaryId > 0) {
        $resolved[] = $primaryId;
    }
    $rawSlugs = trim((string) ($tabRow['term_slugs'] ?? ''));
    if ($rawSlugs !== '') {
        foreach (explode(',', $rawSlugs) as $tok) {
            $norm = mb_strtolower(trim(urldecode($tok)));
            if ($norm === '') {
                continue;
            }
            if (ctype_digit($norm) && (int) $norm > 0) {
                $tid = (int) $norm;
                if (!in_array($tid, $resolved, true)) {
                    $resolved[] = $tid;
                }
            } elseif (isset($termLookup[$norm])) {
                $tid = (int) $termLookup[$norm];
                if (!in_array($tid, $resolved, true)) {
                    $resolved[] = $tid;
                }
            }
        }
    }
    return $resolved;
};

$fetchProjectIds = static function (array $extraArgs): array {
    $baseArgs = [
        'post_type'      => 'projects',
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'no_found_rows'  => true,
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
    $tabBuckets = [];
    foreach ($configuredTabs as $tIdx => $tabRow) {
        if (!is_array($tabRow)) {
            continue;
        }
        $tabLabel = trim((string) ($tabRow['label'] ?? ''));
        if ($tabLabel === '') {
            continue;
        }
        $tabKey     = 'tab-' . $tIdx;
        $tabLimit   = max(1, min(20, (int) ($tabRow['limit'] ?? 5) ?: 5));
        $emptyHide  = !empty($tabRow['empty_hide']) && (string) $tabRow['empty_hide'] !== '0';
        $manualIds  = $parseCsvIds((string) ($tabRow['project_ids'] ?? ''));
        $termIds    = $resolveTabTermIds($tabRow);

        $matchedIds = [];
        if (!empty($manualIds)) {
            $matchedIds = $fetchProjectIds([
                'post__in'       => $manualIds,
                'posts_per_page' => min($tabLimit, count($manualIds)),
                'orderby'        => 'post__in',
            ]);
        } elseif (!empty($termIds)) {
            $matchedIds = $fetchProjectIds([
                'posts_per_page' => $tabLimit,
                'orderby'        => $queryOrder['orderby'],
                'order'          => $queryOrder['order'],
                'tax_query'      => [
                    [
                        'taxonomy'         => 'project_type',
                        'field'            => 'term_id',
                        'terms'            => $termIds,
                        'include_children' => true,
                    ],
                ],
            ]);
        }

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

    // Build balanced `"all"` pool (round-robin across configured tabs first, then fill with latest published projects)
    $allPoolIds = [];
    if ($showAllTab) {
        $bucketQueues = array_values($tabBuckets);
        $cursor       = 0;
        while (count($allPoolIds) < $allLimit) {
            $pickedInPass = false;
            foreach ($bucketQueues as $queue) {
                if (isset($queue[$cursor])) {
                    $cand = (int) $queue[$cursor];
                    if ($cand > 0 && !in_array($cand, $allPoolIds, true)) {
                        $allPoolIds[] = $cand;
                        $pickedInPass = true;
                        if (count($allPoolIds) >= $allLimit) {
                            break;
                        }
                    } else {
                        $pickedInPass = true;
                    }
                }
            }
            if (!$pickedInPass) {
                break;
            }
            $cursor++;
        }

        if (count($allPoolIds) < $allLimit) {
            $generalIds = $fetchProjectIds([
                'posts_per_page' => $allLimit * 2,
                'orderby'        => $queryOrder['orderby'],
                'order'          => $queryOrder['order'],
            ]);
            foreach ($generalIds as $gid) {
                if (!in_array($gid, $allPoolIds, true)) {
                    $allPoolIds[] = $gid;
                    if (count($allPoolIds) >= $allLimit) {
                        break;
                    }
                }
            }
        }
    }

    $addMembership = static function (int $pid, string $catKey) use (&$itemsByKey): void {
        if ($pid <= 0) {
            return;
        }
        $mapKey = 'p_' . $pid;
        if (!isset($itemsByKey[$mapKey])) {
            $itemsByKey[$mapKey] = [
                'id'   => $pid,
                'cats' => [],
            ];
        }
        if (!in_array($catKey, $itemsByKey[$mapKey]['cats'], true)) {
            $itemsByKey[$mapKey]['cats'][] = $catKey;
        }
    };

    foreach ($allPoolIds as $pid) {
        $addMembership($pid, 'all');
    }
    foreach ($tabBuckets as $tabKey => $ids) {
        foreach ($ids as $pid) {
            $addMembership((int) $pid, $tabKey);
        }
    }
    $portfolioItems = array_values($itemsByKey);
    $countAll       = count($allPoolIds);
} else {
    $fallbackPool = [
        [
            'id' => 0, 'slugs' => ['urban', 'square-lighting', 'luminous-elements'], 'title' => 'اجرای پروژه نیم هرم نوری اهواز', 'type' => 'المان‌های نورانی', 'city' => 'اهواز', 'finish_time' => '۱۴۰۳', 'image' => es_asset('images/light-element.webp'), 'permalink' => home_url('/projects/ahvaz-semi-pyramid-light/'),
        ],
        [
            'id' => 0, 'slugs' => ['urban', 'field-lighting', 'square-lighting'], 'title' => 'نورپردازی میدان شهدای جهان اسلام اصفهان', 'type' => 'نورپردازی میدان', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۱', 'image' => es_asset('images/light-sphere.webp'), 'permalink' => home_url('/projects/esfahan-shohada-square/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tunnel', 'تونل-نوری'], 'title' => 'تونل نوری نیم‌آرک استان البرز', 'type' => 'تونل نوری', 'city' => 'استان البرز', 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/half-arch-tunnel-alborz/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tunnel', 'تونل-نوری'], 'title' => 'تونل نوری ۹۰ درجه استان البرز', 'type' => 'تونل نوری', 'city' => 'استان البرز', 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/tunnel-90-alborz/'),
        ],
        [
            'id' => 0, 'slugs' => ['tunnel', 'light-tree', 'درخت-نوری'], 'title' => 'المان درخت نوری آرتام دو طبقه', 'type' => 'درخت نوری', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۴', 'image' => es_asset('images/light-tree.webp'), 'permalink' => home_url('/projects/artam-tree-midan/'),
        ],
    ];

    foreach ($fallbackPool as $fIdx => &$fItem) {
        $fItem['cats'] = ($showAllTab && $fIdx < $allLimit) ? ['all'] : [];
    }
    unset($fItem);

    foreach ($configuredTabs as $tIdx => $tabRow) {
        if (!is_array($tabRow)) {
            continue;
        }
        $tabLabel = trim((string) ($tabRow['label'] ?? ''));
        if ($tabLabel === '') {
            continue;
        }
        $tabKey    = 'tab-' . $tIdx;
        $slugToks  = array_filter(array_map(static fn ($s) => mb_strtolower(trim(urldecode($s))), explode(',', (string) ($tabRow['term_slugs'] ?? ''))));
        $tabLimit  = max(1, min(20, (int) ($tabRow['limit'] ?? 5) ?: 5));
        $emptyHide = !empty($tabRow['empty_hide']) && (string) $tabRow['empty_hide'] !== '0';
        $matched   = 0;

        foreach ($fallbackPool as &$fItem) {
            if ($matched >= $tabLimit) {
                break;
            }
            if (!empty($slugToks) && array_intersect($fItem['slugs'], $slugToks)) {
                $fItem['cats'][] = $tabKey;
                $matched++;
            }
        }
        unset($fItem);

        if ($emptyHide && $matched === 0) {
            continue;
        }

        $renderedTabs[] = [
            'key'   => $tabKey,
            'label' => $tabLabel,
            'count' => $matched,
        ];
    }

    $portfolioItems = $showAllTab ? array_slice($fallbackPool, 0, $allLimit) : $fallbackPool;
    $countAll       = min($allLimit, count($fallbackPool));
}

$activeTabKey = $showAllTab ? 'all' : ($renderedTabs[0]['key'] ?? '');
$ctaText      = function_exists('es_opt') ? trim((string) es_opt('urban_cta_text', 'مشاهده آرشیو کامل پروژه‌ها')) : 'مشاهده آرشیو کامل پروژه‌ها';
$ctaRawUrl    = function_exists('es_opt') ? trim((string) es_opt('urban_cta_url', '')) : '';
$ctaUrl       = $ctaRawUrl !== '' && function_exists('es_resolve_url')
    ? es_resolve_url($ctaRawUrl, es_get_page_url('projects'))
    : es_get_page_url('projects');
?>
<section aria-label="گالری نمونه‌کارها و پروژه‌های اجراشده عرفان صنعت" class="relative z-10 mx-auto max-w-[1300px] px-4 pt-2 pb-12 sm:px-6 sm:pb-16 lg:px-8">
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200/85 bg-white p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-700">
                <span aria-hidden="true" class="h-3 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html(function_exists('es_opt') ? es_opt('urban_kicker') : 'المان‌های نمادین میادین'); ?></span>
            </div>
            <h2 class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('urban_title') : 'طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند'); ?>
            </h2>
            <?php $urbanDesc = function_exists('es_opt') ? es_opt('urban_desc') : 'المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.'; if (!empty($urbanDesc)) : ?>
            <p class="mt-1 text-xs font-medium text-slate-600"><?php echo esc_html($urbanDesc); ?></p>
            <?php endif; ?>
        </div>
        <?php if ($showAllTab || !empty($renderedTabs)) : ?>
        <div role="tablist" aria-label="دسته‌بندی نمونه‌کارها" class="inline-flex flex-nowrap items-center gap-1.5 overflow-x-auto no-scrollbar rounded-2xl border border-slate-200/85 bg-[#f6f8f7] p-1.5 max-w-full">
            <?php if ($showAllTab) : ?>
            <button type="button" role="tab" aria-selected="<?php echo $activeTabKey === 'all' ? 'true' : 'false'; ?>" data-home2-port-tab="all" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo $activeTabKey === 'all' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'; ?>">
                <span><?php echo esc_html($allTabLabel); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums <?php echo $activeTabKey === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200/75 text-slate-600'; ?>"><?php echo esc_html($toFaDigits($countAll)); ?></span>
            </button>
            <?php endif; ?>
            <?php foreach ($renderedTabs as $rTab) :
                $isActiveTab = ($activeTabKey === $rTab['key']);
            ?>
            <button type="button" role="tab" aria-selected="<?php echo $isActiveTab ? 'true' : 'false'; ?>" data-home2-port-tab="<?php echo esc_attr($rTab['key']); ?>" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo $isActiveTab ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'; ?>">
                <span><?php echo esc_html($rTab['label']); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums <?php echo $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-200/75 text-slate-600'; ?>"><?php echo esc_html($toFaDigits((int) $rTab['count'])); ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Single Deduplicated Filterable Projects Grid (No hidden duplicate panels) -->
    <div data-home2-port-grid="true" class="grid mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        global $post;
        $prevPost = $post ?? null;
        foreach ($portfolioItems as $pItem) :
            $itemCats      = is_array($pItem['cats'] ?? null) ? $pItem['cats'] : [];
            $catAttr       = implode(' ', $itemCats);
            $isInitVisible = ($activeTabKey === '' || in_array($activeTabKey, $itemCats, true));
            $visClass      = $isInitVisible ? 'flex' : 'hidden';
            echo '<div data-home2-port-item="' . esc_attr($catAttr) . '" class="' . $visClass . ' flex-col [&>*]:h-full">';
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

    <?php if ($ctaText !== '') : ?>
    <div class="mt-6 flex justify-center">
        <a href="<?php echo esc_url($ctaUrl); ?>" class="group inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200/90 bg-white px-6 py-3 text-xs sm:text-sm font-extrabold text-slate-800 transition-colors hover:border-emerald-400 hover:text-emerald-800">
            <span><?php echo esc_html($ctaText); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 text-emerald-700 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
        </a>
    </div>
    <?php endif; ?>
</section>
