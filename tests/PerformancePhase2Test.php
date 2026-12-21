<?php
/**
 * Phase 2 Performance Optimization Regression Test Suite.
 *
 * Verifies:
 * 1. section-projects-grid.php & section-products-featured.php bulk-prime posts/terms/thumbnails via _prime_post_caches().
 * 2. es_compute_urban_projects_counts() uses persistent transient caching & no-meta/term flags on ID queries.
 * 3. SiteBugFixer::resolveBestTerm() memoizes get_terms() per taxonomy.
 * 4. es_get_page_url() uses persistent es_page_urls_map_v1 transient + es_clear_page_url_cache() clears it.
 * 5. MenuRegistry::getTaxonomyGroups() uses single flat product_cat query & es_menu_tax_groups_v1 transient.
 * 6. es_render_project_video() caches wp_oembed_get() results & es_get_product_cat_image_url() caches lookups.
 * 7. es_get_post_rating_stats() uses single SQL COUNT/AVG & SchemaManager caps get_comments() with meta priming.
 * 8. FilterHandler deduplicates invalidation, filters option changes, trims search_text, and guards rebuilds.
 * 9. ShopManager::filterOutOfStockLast() prefers wc_product_meta_lookup & ProductMetaboxes::projectOptions() uses lightweight SQL.
 * 10. NavMenuMetaBox::saveFields() decodes compact single-field es_menu_meta_json cleanly.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$themeDir = dirname(__DIR__);
$passed   = 0;
$failed   = 0;

function p2_assert(string $id, bool $cond, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$id}: {$msg}\n";
    }
}

echo "Running Phase 2 Performance Optimization Tests...\n";

$projGridSrc  = (string) file_get_contents($themeDir . '/template-parts/home/section-projects-grid.php');
$prodFeatSrc  = (string) file_get_contents($themeDir . '/template-parts/home/section-products-featured.php');
$helpersSrc   = (string) file_get_contents($themeDir . '/inc/Helpers.php');
$bugFixerSrc  = (string) file_get_contents($themeDir . '/inc/Admin/SiteBugFixer.php');
$menuRegSrc   = (string) file_get_contents($themeDir . '/inc/Navigation/MenuRegistry.php');
$filterSrc    = (string) file_get_contents($themeDir . '/inc/Ajax/FilterHandler.php');
$shopMgrSrc   = (string) file_get_contents($themeDir . '/inc/WooCommerce/ShopManager.php');
$pmbSrc       = (string) file_get_contents($themeDir . '/inc/Admin/ProductMetaboxes.php');
$schemaSrc    = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
$metaSrc      = (string) file_get_contents($themeDir . '/inc/SEO/MetaManager.php');
$subMgrSrc    = (string) file_get_contents($themeDir . '/inc/Admin/SubmissionsManager.php');
$salesExpSrc  = (string) file_get_contents($themeDir . '/inc/Admin/SalesExpertManager.php');
$navBoxSrc    = (string) file_get_contents($themeDir . '/inc/Navigation/NavMenuMetaBox.php');
$navJsSrc     = (string) file_get_contents($themeDir . '/assets/js/admin-nav-menus.js');
$themeSrc     = (string) file_get_contents($themeDir . '/inc/Core/Theme.php');

// 1. Bulk cache priming on homepage grids
p2_assert(
    'P2-01',
    substr_count($projGridSrc, '_prime_post_caches(') >= 2
        && str_contains($prodFeatSrc, '_prime_post_caches('),
    'section-projects-grid.php & section-products-featured.php bulk-prime posts, terms, and thumbnails'
);

// 2. Urban projects persistent transient + light ID queries
p2_assert(
    'P2-02',
    str_contains($helpersSrc, 'es_urban_counts_v1')
        && str_contains($helpersSrc, 'function es_clear_urban_projects_cache(')
        && str_contains($helpersSrc, "'update_post_meta_cache' => false")
        && str_contains($themeSrc, 'es_clear_urban_projects_cache'),
    'es_compute_urban_projects_counts() caches results in es_urban_counts_v1 with post/term invalidation'
);

// 3. SiteBugFixer::resolveBestTerm memoization
p2_assert(
    'P2-03',
    str_contains($bugFixerSrc, '$taxonomyTermsCache')
        && str_contains($bugFixerSrc, '$resolvedTermCache')
        && str_contains($bugFixerSrc, 'function clearTermCache(): void'),
    'SiteBugFixer::resolveBestTerm() memoizes get_terms() per taxonomy and resolved terms per request'
);

// 4. es_get_page_url persistent transient map + invalidation
p2_assert(
    'P2-04',
    str_contains($helpersSrc, 'es_page_urls_map_v1')
        && str_contains($helpersSrc, "delete_transient('es_page_urls_map_v1')")
        && str_contains($themeSrc, 'es_clear_page_url_cache'),
    'es_get_page_url() caches resolved permalinks in es_page_urls_map_v1 and flushes on page/option changes'
);

// 5. MenuRegistry single-query taxonomy groups + transient
p2_assert(
    'P2-05',
    str_contains($menuRegSrc, 'TAX_GROUPS_TRANSIENT')
        && str_contains($menuRegSrc, '$childrenByPar')
        && str_contains($menuRegSrc, 'function clearTaxonomyCache(): void'),
    'MenuRegistry::getTaxonomyGroups() builds product_cat hierarchy in 1 query and caches in transient'
);

// 6. oEmbed & product_cat image caches
p2_assert(
    'P2-06',
    str_contains($helpersSrc, "'es_oembed_' . md5(")
        && str_contains($helpersSrc, 'es_cat_img_map_v1')
        && str_contains($helpersSrc, 'function es_clear_product_cat_image_cache('),
    'es_render_project_video() caches wp_oembed_get() and es_get_product_cat_image_url() caches category thumbnails'
);

// 7. Rating stats single SQL aggregate & SchemaManager bounded comments
p2_assert(
    'P2-07',
    str_contains($helpersSrc, 'AVG(CAST(cm.meta_value AS UNSIGNED))')
        && str_contains($schemaSrc, "'number'  => 20")
        && str_contains($schemaSrc, "'update_comment_meta_cache' => true"),
    'es_get_post_rating_stats() uses single SQL COUNT/AVG and SchemaManager caps & primes product reviews'
);

// 8. FilterHandler dedup, scoped options invalidation, slim search_text, rebuild lock
p2_assert(
    'P2-08',
    str_contains($filterSrc, '$invalidatedThisRequest')
        && str_contains($filterSrc, 'invalidateProductIndexOnOptionsChange')
        && str_contains($filterSrc, 'PRODUCT_INDEX_LOCK')
        && str_contains($filterSrc, 'mb_substr('),
    'FilterHandler deduplicates invalidation, scopes option invalidation, trims search_text, and locks rebuilds'
);

// 9. ShopManager lookup table + ProductMetaboxes lightweight SQL + P2 micro-optimizations
p2_assert(
    'P2-09',
    str_contains($shopMgrSrc, 'wc_product_meta_lookup')
        && str_contains($pmbSrc, 'SELECT ID, post_title FROM')
        && str_contains($subMgrSrc, 'SELECT COUNT(DISTINCT p.ID)')
        && str_contains($metaSrc, 'evaluateNoindexRequest')
        && str_contains($salesExpSrc, '$allExpertsCache'),
    'ShopManager, ProductMetaboxes, SubmissionsManager, MetaManager, and SalesExpertManager apply Phase 2 SQL/memo optimizations'
);

// 10. NavMenuMetaBox compact es_menu_meta_json functional test
if (!defined('ABSPATH')) {
    define('ABSPATH', $themeDir . '/');
}
$GLOBALS['__p2_nav_meta'] = [];
if (!function_exists('__')) {
    function __(string $t, string $d = 'default'): string { return $t; }
}
if (!function_exists('current_user_can')) {
    function current_user_can(string $c): bool { return true; }
}
if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce(string $n, string $a = ''): bool { return $n === 'ok-nonce'; }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($v) { return is_string($v) ? stripslashes($v) : $v; }
}
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field(string $s): string { return trim(strip_tags($s)); }
}
if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field(string $s): string { return trim(strip_tags($s)); }
}
if (!function_exists('sanitize_key')) {
    function sanitize_key(string $k): string { return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($k)); }
}
if (!function_exists('esc_url_raw')) {
    function esc_url_raw(string $u): string { return trim($u); }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta(int $id, string $k = '', bool $s = false) {
        return $k === '' ? ($GLOBALS['__p2_nav_meta'][$id] ?? []) : ($GLOBALS['__p2_nav_meta'][$id][$k][0] ?? '');
    }
}
if (!function_exists('update_post_meta')) {
    function update_post_meta(int $id, string $k, $v): bool {
        $GLOBALS['__p2_nav_meta'][$id][$k] = [$v];
        return true;
    }
}
if (!function_exists('delete_post_meta')) {
    function delete_post_meta(int $id, string $k): bool {
        unset($GLOBALS['__p2_nav_meta'][$id][$k]);
        return true;
    }
}

require_once $themeDir . '/inc/Navigation/MenuRegistry.php';
require_once $themeDir . '/inc/Navigation/NavMenuMetaBox.php';

$_POST = [
    \ErfanSanat\Theme\Navigation\NavMenuMetaBox::NONCE_FIELD => 'ok-nonce',
    'es_menu_meta_json' => addslashes((string) json_encode([
        '555' => [
            \ErfanSanat\Theme\Navigation\MenuRegistry::META_LAYOUT => 'tabbed_mega',
            \ErfanSanat\Theme\Navigation\MenuRegistry::META_BADGE  => 'جدید',
        ],
    ], JSON_UNESCAPED_UNICODE)),
];
$box = new \ErfanSanat\Theme\Navigation\NavMenuMetaBox();
$box->saveFields(1, 555, []);
$savedLayout = $GLOBALS['__p2_nav_meta'][555][\ErfanSanat\Theme\Navigation\MenuRegistry::META_LAYOUT][0] ?? '';
$savedBadge  = $GLOBALS['__p2_nav_meta'][555][\ErfanSanat\Theme\Navigation\MenuRegistry::META_BADGE][0] ?? '';

p2_assert(
    'P2-10',
    str_contains($navJsSrc, 'es_menu_meta_json')
        && str_contains($navBoxSrc, 'es_menu_meta_json')
        && $savedLayout === 'tabbed_mega'
        && $savedBadge === 'جدید',
    'NavMenuMetaBox & admin-nav-menus.js pack & save touched menu items via compact es_menu_meta_json'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
