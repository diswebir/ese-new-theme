<?php
/**
 * TDD Regression Tests for MetaManager Bugs:
 * 1. filterRobotsTxt() query-param matching (?param= and &param=) + placement before Sitemap:
 * 2. outputRelPrevNext() & outputMetaAndOpenGraph() suppressing canonical/prev/next on noindex requests
 * 3. Product OG price currency normalization (IRT/IRHT/IRR -> IRR, foreign currencies preserved)
 * 4. getCanonicalUrl() array post_type guard on post type archives
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function mm_assert(bool $cond, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running MetaManager Bugs TDD Suite ===\n\n";

$meta = new \ErfanSanat\Theme\SEO\MetaManager();

// Ensure theme meta is enabled regardless of third-party SEO plugins
add_filter('erfansanat_enable_meta', '__return_true', 999);

// -----------------------------------------------------------------------------
// 1. filterRobotsTxt(): both ?param= and &param= rules, inserted before Sitemap:
// -----------------------------------------------------------------------------
$sampleRobots = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: http://ese-new-theme.test/wp-sitemap.xml\n";
$filteredRobots = $meta->filterRobotsTxt($sampleRobots, true);

$expectedParams = ['s=', 'orderby=', 'min_price=', 'max_price=', 'purchasable=', 'filter_'];
$allFirstAndNextPresent = true;
$missingRules = [];
foreach ($expectedParams as $param) {
    $qRule = 'Disallow: /*?' . $param;
    $aRule = 'Disallow: /*&' . $param;
    if (!str_contains($filteredRobots, $qRule)) {
        $allFirstAndNextPresent = false;
        $missingRules[] = $qRule;
    }
    if (!str_contains($filteredRobots, $aRule)) {
        $allFirstAndNextPresent = false;
        $missingRules[] = $aRule;
    }
}
mm_assert(
    $allFirstAndNextPresent,
    'filterRobotsTxt() emits both /*?param and /*&param Disallow rules',
    $missingRules ? ('Missing: ' . implode(', ', $missingRules)) : ''
);

$sitemapPos = strpos($filteredRobots, 'Sitemap:');
$lastDisallowPos = strrpos($filteredRobots, 'Disallow:');
mm_assert(
    $sitemapPos !== false && $lastDisallowPos !== false && $lastDisallowPos < $sitemapPos,
    'filterRobotsTxt() places all Disallow rules before Sitemap:',
    "lastDisallowPos={$lastDisallowPos}, sitemapPos={$sitemapPos}"
);

mm_assert(
    $meta->filterRobotsTxt($sampleRobots, false) === $sampleRobots,
    'filterRobotsTxt() does not modify output when blog_public is false'
);

// -----------------------------------------------------------------------------
// 2. Noindex suppression for canonical + rel="prev"/rel="next"
// -----------------------------------------------------------------------------
$origGet     = $_GET;
$origWpQuery = $GLOBALS['wp_query'] ?? null;

$_GET = ['orderby' => 'price'];
$mockQuery = ES_TESTS_WP_LIVE
    ? new WP_Query()
    : new class extends WP_Query {
        public bool $is_archive = false;
        public bool $is_search = false;
        /** @var array<string, mixed> */
        public array $query_vars = [];
    };
$mockQuery->is_home = true;
$mockQuery->is_singular = false;
$mockQuery->max_num_pages = 3;
$mockQuery->query_vars['paged'] = 2;
$GLOBALS['wp_query'] = $mockQuery;

ob_start();
$meta->outputMetaAndOpenGraph();
$metaHeadNoindex = (string) ob_get_clean();

ob_start();
$meta->outputRelPrevNext();
$relNoindex = (string) ob_get_clean();

mm_assert(
    !str_contains($metaHeadNoindex, 'rel="canonical"'),
    'outputMetaAndOpenGraph() omits rel="canonical" when isNoindexRequest() is true (?orderby=price)'
);
mm_assert(
    !str_contains($relNoindex, 'rel="prev"') && !str_contains($relNoindex, 'rel="next"'),
    'outputRelPrevNext() omits rel="prev" and rel="next" when isNoindexRequest() is true (?orderby=price)'
);

// Indexable paginated archive should still emit canonical and prev/next
$_GET = [];
if (ES_TESTS_WP_LIVE) {
    ob_start();
    $meta->outputMetaAndOpenGraph();
    $metaHeadIndexable = (string) ob_get_clean();

    ob_start();
    $meta->outputRelPrevNext();
    $relIndexable = (string) ob_get_clean();

    mm_assert(
        str_contains($metaHeadIndexable, 'rel="canonical"'),
        'outputMetaAndOpenGraph() emits rel="canonical" on indexable paginated archive'
    );
    mm_assert(
        str_contains($relIndexable, 'rel="prev"') && str_contains($relIndexable, 'rel="next"'),
        'outputRelPrevNext() emits rel="prev" and rel="next" on indexable paginated archive'
    );
}

// -----------------------------------------------------------------------------
// 3. og:price currency normalization (IRT/IRHT/IRR -> IRR; USD/EUR kept as-is)
// -----------------------------------------------------------------------------
mm_assert(
    method_exists(\ErfanSanat\Theme\SEO\MetaManager::class, 'normalizeProductOgPrice'),
    'MetaManager::normalizeProductOgPrice() helper exists'
);

if (method_exists(\ErfanSanat\Theme\SEO\MetaManager::class, 'normalizeProductOgPrice')) {
    $irt = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(150000.0, 'IRT');
    mm_assert(
        ($irt['amount'] ?? '') === '1500000' && ($irt['currency'] ?? '') === 'IRR',
        'IRT 150000 converts to 1500000 IRR'
    );

    $irht = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(150.0, 'IRHT');
    mm_assert(
        ($irht['amount'] ?? '') === '1500000' && ($irht['currency'] ?? '') === 'IRR',
        'IRHT 150 converts to 1500000 IRR'
    );

    $irr = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(1500000.0, 'IRR');
    mm_assert(
        ($irr['amount'] ?? '') === '1500000' && ($irr['currency'] ?? '') === 'IRR',
        'IRR 1500000 stays 1500000 IRR'
    );

    $usd = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(249.5, 'USD');
    mm_assert(
        ($usd['amount'] ?? '') === '249.5' && ($usd['currency'] ?? '') === 'USD',
        'Foreign currency USD 249.5 stays 249.5 USD (never relabeled IRR)',
        'Got: ' . json_encode($usd)
    );

    $eur = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(99.0, 'eur');
    mm_assert(
        ($eur['amount'] ?? '') === '99' && ($eur['currency'] ?? '') === 'EUR',
        'Lowercase foreign currency eur 99 normalizes to 99 EUR',
        'Got: ' . json_encode($eur)
    );
}

// -----------------------------------------------------------------------------
// 4. getCanonicalUrl() handles array post_type query var without TypeError
// -----------------------------------------------------------------------------
if (ES_TESTS_WP_LIVE) {
    $ptQuery = new WP_Query();
    $ptQuery->is_post_type_archive = true;
    $ptQuery->is_singular = false;
    $ptQuery->is_search = false;
    $ptQuery->is_404 = false;
    $ptQuery->query_vars['post_type'] = ['projects', 'product'];
    $GLOBALS['wp_query'] = $ptQuery;

    $threw = false;
    $canonicalResult = null;
    try {
        $canonicalResult = $meta->getCanonicalUrl();
    } catch (\Throwable $e) {
        $threw = true;
        $detail = get_class($e) . ': ' . $e->getMessage();
    }
    mm_assert(
        !$threw && is_string($canonicalResult) && str_contains($canonicalResult, '/projects/'),
        'getCanonicalUrl() handles array post_type without TypeError and resolves first post type archive',
        $threw ? ($detail ?? 'threw') : ('Got: ' . var_export($canonicalResult, true))
    );

    $ptQuery->query_vars['post_type'] = [];
    $emptyResult = $meta->getCanonicalUrl();
    mm_assert(
        $emptyResult === trailingslashit(home_url('/')),
        'getCanonicalUrl() falls back cleanly to home_url("/") for empty array post_type',
        'Got: ' . var_export($emptyResult, true)
    );
}

// Restore globals
$_GET = $origGet;
if ($origWpQuery !== null) {
    $GLOBALS['wp_query'] = $origWpQuery;
}

echo "\n=== MetaManagerBugsTest Summary: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
