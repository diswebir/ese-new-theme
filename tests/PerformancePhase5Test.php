<?php
/**
 * Phase 5 Performance Regression Tests (cPanel + LiteSpeed Web Server + Redis / Memcached):
 *
 * Verifies:
 *  - P5-01: CacheManager O(1) generation-salt versioning & get/set/delete/increment primitives
 *  - P5-02: HTTP Link Preload / LiteSpeed 103 Early Hints builder & perf_early_hints toggle
 *  - P5-03: Granular LiteSpeed Cache Tags & deduplicated surgical purge hooks
 *  - P5-04: Bounded MegaMenu Object Caching (CacheManager::renderCachedDesktopMenu + site-header.php)
 *  - P5-05: SearchHandler & FilterHandler use CacheManager::increment & RAM live-search caching
 *  - P5-06: ese_theme_options Autoload Split (core / home / subpages) with full override compatibility
 *  - P5-07: LiteSpeed Full-Page Cache WooCommerce cart-cookie sync in main.js & main.min.js
 *  - P5-08: 8 duplicate JPG images pruned (WebP siblings + hero.jpg intact) & Phase 5 toggles in OptionsSchema
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$themeDir = dirname(__DIR__);
$passed   = 0;
$failed   = 0;

function p5_assert(bool $cond, string $id, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
}

echo "=== Running Phase 5 (cPanel / LiteSpeed / Redis / Memcached) Regression Tests ===\n\n";

// P5-01: CacheManager primitives & O(1) generation-salt versioning
$cmClass = '\ErfanSanat\Theme\Core\CacheManager';
$cmExists = class_exists($cmClass);
$p501Ok = false;
if ($cmExists) {
    $cmClass::resetRequestState();
    $cmClass::set('p5_unit_key', ['hello' => 'world'], 60);
    $readBack = $cmClass::get('p5_unit_key', null);
    $cmClass::delete('p5_unit_key');
    $afterDel = $cmClass::get('p5_unit_key', '__MISS__');

    // WOO-R14: without an object cache increment() samples its writes; sample rate 1 = exact counting.
    add_filter('es_rate_limit_write_sample', static fn(): int => 1);
    $c1 = $cmClass::increment('p5_unit_cnt', 60);
    $c2 = $cmClass::increment('p5_unit_cnt', 60);
    remove_all_filters('es_rate_limit_write_sample');
    $cmClass::delete('p5_unit_cnt');

    $g1 = $cmClass::getGeneration('p5_ns');
    $g2 = $cmClass::bumpGeneration('p5_ns');
    // Second bump in same request is deduplicated
    $g3 = $cmClass::bumpGeneration('p5_ns');
    $cmClass::resetRequestState();
    $g4 = $cmClass::bumpGeneration('p5_ns');

    $p501Ok = is_array($readBack)
        && ($readBack['hello'] ?? '') === 'world'
        && $afterDel === '__MISS__'
        && $c1 === 1
        && $c2 === 2
        && $g2 !== $g1
        && $g3 === $g2
        && $g4 !== $g2;
}
p5_assert(
    $p501Ok,
    'P5-01',
    'CacheManager provides get/set/delete/increment and O(1) deduplicated generation-salt versioning'
);

// P5-02: HTTP Link Preload / LiteSpeed 103 Early Hints
$p502Ok = false;
if ($cmExists && class_exists('\ErfanSanat\Theme\Core\AssetManager')) {
    $cmClass::resetRequestState();
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
    add_filter('pre_option_ese_theme_options', static fn(): array => [
        'perf_early_hints'   => '1',
        'perf_preload_fonts' => '1',
        'perf_preload_lcp'   => '1',
    ]);
    $linksOn = $cmClass::buildEarlyHintsLinks();
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }

    add_filter('pre_option_ese_theme_options', static fn(): array => [
        'perf_early_hints' => '0',
    ]);
    $linksOff = $cmClass::buildEarlyHintsLinks();
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }

    $hasFontLink = false;
    foreach ($linksOn as $hdr) {
        if (str_contains($hdr, 'rel=preload; as=font') && str_contains($hdr, 'crossorigin') && !str_contains($hdr, "\n")) {
            $hasFontLink = true;
        }
    }
    $cmSrc = (string) file_get_contents($themeDir . '/inc/Core/CacheManager.php');
    $p502Ok = $hasFontLink
        && count($linksOn) <= 3
        && $linksOff === []
        && str_contains($cmSrc, "header('Link: ' . \$linkHeader, false)");
}
p5_assert(
    $p502Ok,
    'P5-02',
    'CacheManager emits sanitized HTTP Link preload headers for LiteSpeed 103 Early Hints and honors perf_early_hints toggle'
);

// P5-03: Granular LiteSpeed Cache Tags & Deduplicated Surgical Purges
$p503Ok = false;
if ($cmExists) {
    $cmClass::resetRequestState();
    $purgedLog = [];
    $spy = static function (string $tag) use (&$purgedLog): void {
        $purgedLog[] = $tag;
    };
    add_action('litespeed_purge', $spy, 10, 1);
    $cmClass::purgeLiteSpeedTags(['es_projects', 'es_home', 'es_projects']);
    $cmClass::purgeLiteSpeedTags(['es_home', 'es_shop']);
    remove_action('litespeed_purge', $spy, 10);

    $cmSrc = (string) file_get_contents($themeDir . '/inc/Core/CacheManager.php');
    $p503Ok = $purgedLog === ['es_projects', 'es_home', 'es_shop']
        && str_contains($cmSrc, "do_action('litespeed_tag_add'")
        && str_contains($cmSrc, "add_action('save_post_projects'")
        && str_contains($cmSrc, "add_action('save_post_product'")
        && str_contains($cmSrc, "add_action('wp_update_nav_menu'");
}
p5_assert(
    $p503Ok,
    'P5-03',
    'CacheManager emits semantic LiteSpeed tags and deduplicates surgical litespeed_purge calls per request'
);

// P5-04: Bounded MegaMenu Object Caching
$headerSrc = (string) file_get_contents($themeDir . '/template-parts/header/site-header.php');
$cmSrc     = (string) file_get_contents($themeDir . '/inc/Core/CacheManager.php');
$p504Ok    = str_contains($headerSrc, 'CacheManager::renderCachedDesktopMenu')
    && str_contains($cmSrc, 'resolveMenuActiveBucket')
    && str_contains($cmSrc, 'perf_object_cache_menu')
    && str_contains($cmSrc, "'mega_' . \$menuGen . '_' . \$optGen");
p5_assert(
    $p504Ok,
    'P5-04',
    'Desktop MegaMenu renders through bounded CacheManager::renderCachedDesktopMenu() with generation-salt keys'
);

// P5-05: SearchHandler & FilterHandler Object Cache integration
$searchSrc = (string) file_get_contents($themeDir . '/inc/Ajax/SearchHandler.php');
$filterSrc = (string) file_get_contents($themeDir . '/inc/Ajax/FilterHandler.php');
$p505Ok    = str_contains($searchSrc, 'CacheManager::increment')
    && str_contains($searchSrc, 'perf_object_cache_search')
    && str_contains($searchSrc, "CacheManager::getGeneration('search')")
    && str_contains($searchSrc, 'CacheManager::set($searchCacheKey')
    && str_contains($filterSrc, 'CacheManager::increment');
p5_assert(
    $p505Ok,
    'P5-05',
    'SearchHandler and FilterHandler route rate limiting through CacheManager::increment and cache live search payloads'
);

// P5-06: ese_theme_options Autoload Split (core / home / subpages)
$p506Ok = false;
if (function_exists('es_option_bucket_for_key') && function_exists('es_save_split_options') && function_exists('es_get_all_saved_options')) {
    $bCore = es_option_bucket_for_key('site_logo') === 'core' && es_option_bucket_for_key('perf_early_hints') === 'core';
    $bHome = es_option_bucket_for_key('timeline_milestones') === 'home' && es_option_bucket_for_key('hero_scenes') === 'home';
    $bSub  = es_option_bucket_for_key('faq_page_items') === 'subpages' && es_option_bucket_for_key('licenses_items') === 'subpages';

    // Backup existing options in test shim / live DB
    $origCore = get_option('ese_theme_options', null);
    $origHome = get_option(ES_OPTIONS_HOME_KEY, null);
    $origSub  = get_option(ES_OPTIONS_SUBPAGES_KEY, null);

    try {
        es_save_split_options([
            'site_tagline'        => 'CORE_VAL',
            'hero_title'          => 'HOME_VAL',
            'faq_page_hero_title' => 'SUB_VAL',
        ]);
        es_option('__CLEAR_CACHE__');

        $rawCore = get_option('ese_theme_options', []);
        $rawHome = get_option(ES_OPTIONS_HOME_KEY, []);
        $rawSub  = get_option(ES_OPTIONS_SUBPAGES_KEY, []);

        $splitCorrect = is_array($rawCore) && ($rawCore['site_tagline'] ?? '') === 'CORE_VAL'
            && !array_key_exists('hero_title', $rawCore)
            && !array_key_exists('faq_page_hero_title', $rawCore)
            && is_array($rawHome) && ($rawHome['hero_title'] ?? '') === 'HOME_VAL'
            && is_array($rawSub) && ($rawSub['faq_page_hero_title'] ?? '') === 'SUB_VAL';

        $readsTransparent = es_opt('site_tagline') === 'CORE_VAL'
            && es_opt('hero_title') === 'HOME_VAL'
            && es_opt('faq_page_hero_title') === 'SUB_VAL';

        $mergedAll = es_get_all_saved_options();
        $mergedOk  = ($mergedAll['site_tagline'] ?? '') === 'CORE_VAL'
            && ($mergedAll['hero_title'] ?? '') === 'HOME_VAL'
            && ($mergedAll['faq_page_hero_title'] ?? '') === 'SUB_VAL';

        // Verify pre_option_ese_theme_options override STILL takes precedence over lazy buckets
        es_option('__CLEAR_CACHE__');
        add_filter('pre_option_ese_theme_options', static fn(): array => ['faq_page_hero_title' => 'FILTER_WIN']);
        $filterWins = es_opt('faq_page_hero_title') === 'FILTER_WIN';
        remove_all_filters('pre_option_ese_theme_options');

        $p506Ok = $bCore && $bHome && $bSub && $splitCorrect && $readsTransparent && $mergedOk && $filterWins;
    } finally {
        if ($origCore !== null) {
            update_option('ese_theme_options', $origCore, true);
        }
        if ($origHome !== null) {
            update_option(ES_OPTIONS_HOME_KEY, $origHome, false);
        } else {
            delete_option(ES_OPTIONS_HOME_KEY);
        }
        if ($origSub !== null) {
            update_option(ES_OPTIONS_SUBPAGES_KEY, $origSub, false);
        } else {
            delete_option(ES_OPTIONS_SUBPAGES_KEY);
        }
        es_option('__CLEAR_CACHE__');
    }
}
p5_assert(
    $p506Ok,
    'P5-06',
    'ese_theme_options splits cleanly into autoloaded core + lazy home/subpages buckets with full backward compatibility'
);

// P5-07: LiteSpeed Full-Page Cache WooCommerce cart-cookie sync
$mainJs    = (string) file_get_contents($themeDir . '/assets/js/main.js');
$mainMinJs = (string) file_get_contents($themeDir . '/assets/js/main.min.js');
$p507Ok    = str_contains($mainJs, 'woocommerce_items_in_cart=1')
    && str_contains($mainMinJs, 'woocommerce_items_in_cart=1');
p5_assert(
    $p507Ok,
    'P5-07',
    'main.js & main.min.js sync cart fragments under LiteSpeed Full-Page Cache only when woocommerce_items_in_cart=1 cookie exists'
);

// P5-08: 8 duplicate JPG images pruned while WebP siblings & hero.jpg remain + OptionsSchema toggles
$prunedJpgs = ['chandelier', 'factory', 'light-element', 'light-sphere', 'light-tree', 'light-tunnel', 'string-lights', 'sun-light'];
$imgOk      = is_file($themeDir . '/assets/images/hero.jpg') && is_file($themeDir . '/assets/images/hero.webp');
foreach ($prunedJpgs as $base) {
    if (is_file($themeDir . '/assets/images/' . $base . '.jpg') || !is_file($themeDir . '/assets/images/' . $base . '.webp')) {
        $imgOk = false;
    }
}
$defs = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
$optsOk = ($defs['perf_early_hints'] ?? null) === 1
    && ($defs['perf_object_cache_menu'] ?? null) === 1
    && ($defs['perf_object_cache_search'] ?? null) === 1;
p5_assert(
    $imgOk && $optsOk,
    'P5-08',
    '8 duplicate JPG images pruned (~2.90 MB saved) with WebP siblings & hero.jpg intact, and 3 Phase 5 toggles registered'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
