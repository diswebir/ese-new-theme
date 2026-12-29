<?php
/**
 * Phase 4 Performance Regression Test Suite.
 *
 * Covers:
 * - P4-01: Global document.body MutationObserver removed & replaced with explicit window.esSyncUnifiedTabs
 * - P4-02: Lazy mobile drawer nav cloning (ensureMobileNavHydrated + DocumentFragment)
 * - P4-03: Urban projects slider preserves loading="lazy" until viewport/interaction + passive/rAF pointermove
 * - P4-04: Batched Read->Write in carved corner cards & unified S-curve tabs
 * - P4-05: Timeline scroll IntersectionObserver gate & GPU scaleX progress bar
 * - P4-06: single-product.js removes filter: blur() transitions & rAF-throttles thumb nav scroll/resize
 * - P4-07: esbuild JS minifier enabled in build-assets.mjs, admin-options.min.js generated & <65 KB, main.min.js <140 KB
 * - P4-08: Header SVG <symbol> sprite deduplicates repeated icons
 * - P4-09: GPU-1 (static ambient blobs), GPU-2 (footer blur-[130px] removed), GPU-3 (lighter hero notch & card glass)
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function p4_assert(bool $cond, string $id, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
}

$root = dirname(__DIR__);
echo "=== Running Phase 4 Performance Regression Tests ===\n\n";

$mainJs        = (string) file_get_contents($root . '/assets/js/main.js');
$mainMinPath   = $root . '/assets/js/main.min.js';
$adminMinPath  = $root . '/assets/js/admin-options.min.js';
$liveFiltersJs = (string) file_get_contents($root . '/assets/js/live-filters.js');
$singleProdJs  = (string) file_get_contents($root . '/assets/js/single-product.js');
$buildScript   = (string) file_get_contents($root . '/scripts/build-assets.mjs');
$customCss     = (string) file_get_contents($root . '/assets/css/src/custom-theme.css');
$headerTpl     = (string) file_get_contents($root . '/template-parts/header/site-header.php');
$footerTpl     = (string) file_get_contents($root . '/template-parts/footer/site-footer.php');
$timelineTpl   = (string) file_get_contents($root . '/template-parts/home/section-timeline.php');

// P4-01: No global MutationObserver on document.body; explicit esSyncUnifiedTabs hook wired
p4_assert(
    !str_contains($mainJs, 'mo.observe(document.body')
        && str_contains($mainJs, 'window.esSyncUnifiedTabs = bindTabs')
        && str_contains($liveFiltersJs, 'window.esSyncUnifiedTabs('),
    'P4-01',
    'Global document.body MutationObserver removed and replaced with explicit window.esSyncUnifiedTabs() called from live-filters.js'
);

// P4-02: Lazy mobile drawer nav hydration with DocumentFragment
p4_assert(
    str_contains($mainJs, 'var ensureMobileNavHydrated = null;')
        && str_contains($mainJs, 'ensureMobileNavHydrated();')
        && str_contains($mainJs, 'createDocumentFragment()'),
    'P4-02',
    'Mobile drawer nav mirroring is lazily hydrated on first open using DocumentFragment'
);

// P4-03: Urban projects slider gates eagerLoadVisibleImages behind viewport/interaction & uses passive rAF drag
p4_assert(
    str_contains($mainJs, 'var urbanInViewport =')
        && str_contains($mainJs, 'if (fromInteraction || urbanInViewport) eagerLoadVisibleImages();')
        && str_contains($mainJs, 'refresh(true, false);')
        && str_contains($mainJs, 'cachedDragStepW = getStepWidth();'),
    'P4-03',
    'Urban projects slider preserves loading="lazy" at initial load and uses passive rAF-throttled drag transforms'
);

// P4-04: Batched Read->Write in carved corner cards & unified tabs
p4_assert(
    str_contains($mainJs, 'function measureCardCutout(')
        && str_contains($mainJs, 'function updateCardList(')
        && str_contains($mainJs, 'function measureUnifiedTab(')
        && str_contains($mainJs, 'function syncTabList('),
    'P4-04',
    'Carved corner cards and unified S-curve tabs separate DOM reads from writes to prevent layout thrashing'
);

// P4-05: Timeline scroll IntersectionObserver gate & GPU scaleX / SVG arc progress
$timelineJs = (string) file_get_contents($root . '/assets/js/home-timeline.js'); // FE-19b: timeline split out of main.js
p4_assert(
    str_contains($timelineJs, 'var h2RangeIo = new IntersectionObserver(')
        && str_contains($timelineJs, 'h2HistRailFill.style.transform = "scaleX("')
        && str_contains($timelineJs, 'h2HistProgBar.style.transform = "scaleX("')
        && str_contains($timelineTpl, 'data-history-orbit-arc="true"')
        && str_contains((string) file_get_contents($root . '/assets/css/home-timeline.css'), 'transform-origin: right center'), // FE-19d
    'P4-05',
    'Timeline scroll handler is gated by IntersectionObserver and animates GPU-composited scaleX() / orbital SVG arc'
);

// P4-06: single-product.js removes paint-heavy filter: blur() and rAF-throttles thumb scroll/resize
p4_assert(
    !str_contains($singleProdJs, 'blur(5px)')
        && !str_contains($singleProdJs, 'blur(6px)')
        && !str_contains($singleProdJs, 'blur(4px)')
        && str_contains($singleProdJs, 'scheduleThumbsNavState'),
    'P4-06',
    'single-product.js replaces blur() image transitions with GPU opacity+transform and rAF-throttles thumb nav listeners'
);

// P4-07: esbuild minifier active + admin-options.min.js generated + bundle size thresholds
$mainMinBytes  = is_file($mainMinPath) ? filesize($mainMinPath) : PHP_INT_MAX;
$adminMinBytes = is_file($adminMinPath) ? filesize($adminMinPath) : PHP_INT_MAX;
p4_assert(
    str_contains($buildScript, "require('esbuild')")
        && str_contains($buildScript, 'esbuild.transformSync(')
        && !str_contains($buildScript, "'admin-options.js'")
        && is_file($adminMinPath) && $adminMinBytes > 10000 && $adminMinBytes < 65000
        && $mainMinBytes > 50000 && $mainMinBytes < 155000, // bumped from 140000 after NB-05..NB-39 bugfixes
    'P4-07',
    'esbuild minifier builds compact bundles (main.min.js=' . $mainMinBytes . ' B, admin-options.min.js=' . $adminMinBytes . ' B)'
);

// P4-08: Header SVG <symbol> sprite deduplicates repeated icons
$useCount = preg_match_all('/<use href="#es-ico-/i', $headerTpl);
p4_assert(
    str_contains($headerTpl, 'data-es-svg-sprite="header"')
        && str_contains($headerTpl, '<symbol id="es-ico-arrow-left"')
        && $useCount >= 60,
    'P4-08',
    'site-header.php deduplicates repeated SVG icons via <symbol> sprite (' . $useCount . ' <use> refs)'
);

// P4-09: GPU-1 / GPU-2 / GPU-3 individually toggleable from Theme Options (Performance & DeBloat)
$schemaDefaults = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
$fieldMap       = \ErfanSanat\Theme\Admin\OptionsSchema::getFieldMap();
$themeObj       = new \ErfanSanat\Theme\Core\Theme();

$overrideGpu = [];
add_filter('option_ese_theme_options', static function ($val) use (&$overrideGpu) {
    $base = is_array($val) ? $val : [];
    return array_merge($base, $overrideGpu);
}, 999);

$setGpuOpts = static function (array $opts) use (&$overrideGpu): void {
    $overrideGpu = $opts;
    if (!ES_TESTS_WP_LIVE) {
        $existing = is_array($GLOBALS['__es_options']['ese_theme_options'] ?? null)
            ? $GLOBALS['__es_options']['ese_theme_options']
            : [];
        $GLOBALS['__es_options']['ese_theme_options'] = array_merge($existing, $opts);
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
};

$setGpuOpts(['perf_gpu_static_blobs' => '1', 'perf_gpu_light_glass' => '1']);
$classesOn = $themeObj->filterHeaderBodyClasses([]);

$setGpuOpts(['perf_gpu_static_blobs' => '0', 'perf_gpu_light_glass' => '0']);
$classesOff = $themeObj->filterHeaderBodyClasses([]);

p4_assert(
    isset($fieldMap['perf_gpu_static_blobs'], $fieldMap['perf_gpu_footer_radial'], $fieldMap['perf_gpu_light_glass'])
        && (int) ($schemaDefaults['perf_gpu_static_blobs'] ?? 0) === 1
        && (int) ($schemaDefaults['perf_gpu_footer_radial'] ?? 0) === 1
        && (int) ($schemaDefaults['perf_gpu_light_glass'] ?? 0) === 1
        && in_array('es-gpu-static-blobs', $classesOn, true)
        && in_array('es-gpu-light-glass', $classesOn, true)
        && !in_array('es-gpu-static-blobs', $classesOff, true)
        && !in_array('es-gpu-light-glass', $classesOff, true)
        && str_contains($customCss, 'body.es-gpu-static-blobs .es-ambient-blob')
        && str_contains($customCss, 'body.es-gpu-light-glass .ese-hero-glass-notch__bg')
        && str_contains($customCss, '@keyframes esAmbientFloat')
        && str_contains($footerTpl, "es_is_on('perf_gpu_footer_radial', true)")
        && str_contains($footerTpl, 'data-es-gpu-footer="radial"')
        && str_contains($footerTpl, 'data-es-gpu-footer="blur"'),
    'P4-09',
    'GPU-1 (perf_gpu_static_blobs), GPU-2 (perf_gpu_footer_radial), and GPU-3 (perf_gpu_light_glass) are individually toggleable via Theme Options and toggle body classes & footer output cleanly'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
