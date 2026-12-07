<?php
/**
 * Regression test for:
 * 1) AssetManager::outputPreloadHints() checking `section_hero_enabled` (not `hero_enabled`)
 *    and resolving numeric attachment IDs in `hero_video_poster`.
 * 2) template-parts/home/section-hero.php `$resolveMedia()` handling numeric attachment IDs
 *    cleanly without falling back to broken `assets/<id>` URLs.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Core\AssetManager;

$passed = 0;
$failed = 0;

function hpm_assert(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

$overrideOptions = [];
add_filter('option_ese_theme_options', static function ($val) use (&$overrideOptions) {
    $base = is_array($val) ? $val : [];
    return array_merge($base, $overrideOptions);
}, 999);

$setTestOptions = static function (array $opts) use (&$overrideOptions): void {
    $overrideOptions = $opts;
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

// Mock front page context cleanly in both live WP and offline shim
$frontPageId = 0;
if (ES_TESTS_WP_LIVE) {
    $frontPageId = (int) get_option('page_on_front', 0);
    if ($frontPageId > 0) {
        $GLOBALS['wp_query'] = new WP_Query(['page_id' => $frontPageId]);
        $GLOBALS['wp_query']->is_front_page = true;
        $GLOBALS['wp_query']->is_page = true;
        $GLOBALS['wp_query']->is_singular = true;
    } else {
        $GLOBALS['wp_query'] = new WP_Query();
        $GLOBALS['wp_query']->is_home = true;
        $GLOBALS['wp_query']->is_front_page = true;
    }
} else {
    if (!isset($GLOBALS['wp_query']) || !is_object($GLOBALS['wp_query'])) {
        $GLOBALS['wp_query'] = new stdClass();
    }
    $GLOBALS['wp_query']->is_front_page = true;
}

hpm_assert(is_front_page(), 'Test environment simulates is_front_page() === true');

// Pick a real attachment ID if live WP has one, or test via wp_get_attachment_image_src filter
$syntheticAttId  = 987654;
$syntheticAttUrl = 'https://cdn.example.com/wp-content/uploads/hero-att-987654.webp';
$missingAttId    = 999999999;

if (ES_TESTS_WP_LIVE) {
    add_filter('wp_get_attachment_image_src', static function ($image, $attachmentId) use ($syntheticAttId, $syntheticAttUrl) {
        if ((int) $attachmentId === $syntheticAttId) {
            return [$syntheticAttUrl, 1600, 900, false];
        }
        return $image;
    }, 10, 2);
}

$assetMgr = new AssetManager();

// 1. When section_hero_enabled = '0' (even if stale hero_enabled = '1'), no LCP image preload is emitted
$setTestOptions([
    'perf_preload_fonts'   => '0',
    'perf_preload_lcp'     => '1',
    'section_hero_enabled' => '0',
    'hero_enabled'         => '1',
    'hero_video_poster'    => 'images/hero.webp',
]);
ob_start();
$assetMgr->outputPreloadHints();
$preloadDisabled = (string) ob_get_clean();
hpm_assert(
    !str_contains($preloadDisabled, 'as="image"'),
    'AssetManager::outputPreloadHints skips LCP image preload when section_hero_enabled is 0'
);

// 2. When section_hero_enabled = '1' (even if stale hero_enabled = '0') with default relative path, LCP preload is emitted
$setTestOptions([
    'perf_preload_fonts'   => '0',
    'perf_preload_lcp'     => '1',
    'section_hero_enabled' => '1',
    'hero_enabled'         => '0',
    'hero_video_poster'    => 'images/hero.webp',
]);
ob_start();
$assetMgr->outputPreloadHints();
$preloadEnabled = (string) ob_get_clean();
hpm_assert(
    str_contains($preloadEnabled, 'rel="preload" as="image"') && str_contains($preloadEnabled, 'hero.webp'),
    'AssetManager::outputPreloadHints emits LCP image preload when section_hero_enabled is 1'
);

// 3. Missing numeric attachment ID in hero_video_poster must NOT emit broken assets/<id> preload
$setTestOptions([
    'perf_preload_fonts'   => '0',
    'perf_preload_lcp'     => '1',
    'section_hero_enabled' => '1',
    'hero_video_poster'    => (string) $missingAttId,
]);
ob_start();
$assetMgr->outputPreloadHints();
$preloadMissingId = (string) ob_get_clean();
hpm_assert(
    !str_contains($preloadMissingId, 'assets/' . $missingAttId),
    'AssetManager::outputPreloadHints never turns missing numeric attachment ID into assets/<id>'
);

// 4. Valid numeric attachment ID in AssetManager::outputPreloadHints (live WP via filter)
if (ES_TESTS_WP_LIVE) {
    $setTestOptions([
        'perf_preload_fonts'   => '0',
        'perf_preload_lcp'     => '1',
        'section_hero_enabled' => '1',
        'hero_video_poster'    => (string) $syntheticAttId,
    ]);
    ob_start();
    $assetMgr->outputPreloadHints();
    $preloadNumeric = (string) ob_get_clean();
    hpm_assert(
        str_contains($preloadNumeric, $syntheticAttUrl) && !str_contains($preloadNumeric, 'assets/' . $syntheticAttId),
        'AssetManager::outputPreloadHints resolves numeric attachment ID to attachment URL'
    );
}

// 5. section-hero.php template rendering with numeric attachment IDs, missing IDs, relative paths, and unsafe URIs
$heroTemplate = dirname(__DIR__) . '/template-parts/home/section-hero.php';
hpm_assert(is_file($heroTemplate), 'section-hero.php exists');

$renderHero = static function (array $opts) use ($setTestOptions, $heroTemplate): string {
    $setTestOptions($opts);
    ob_start();
    include $heroTemplate;
    return (string) ob_get_clean();
};

// 5a. Missing numeric ID in poster & video -> no assets/<missingAttId>, falls back cleanly for poster
$heroMissingHtml = $renderHero([
    'hero_video_poster' => (string) $missingAttId,
    'hero_video_url'    => (string) $missingAttId,
    'hero_scenes'       => [
        [
            'tab_label' => 'اصفهان',
            'title'     => 'تست صحنه',
            'cta_text'  => 'مشاهده',
            'url'       => '/projects/',
            'image'     => (string) $missingAttId,
        ],
    ],
]);
hpm_assert(
    !str_contains($heroMissingHtml, 'assets/' . $missingAttId),
    'section-hero.php never outputs broken assets/<id> for missing numeric attachment IDs'
);
hpm_assert(
    str_contains($heroMissingHtml, 'images/hero'),
    'section-hero.php falls back to default hero image when numeric poster ID cannot be resolved'
);

// 5b. Valid numeric attachment ID in section-hero.php (live WP via filter)
if (ES_TESTS_WP_LIVE) {
    $heroValidIdHtml = $renderHero([
        'hero_video_poster' => (string) $syntheticAttId,
        'hero_video_url'    => '',
        'hero_scenes'       => [
            [
                'tab_label' => 'اصفهان',
                'title'     => 'تست صحنه عددی',
                'cta_text'  => 'مشاهده',
                'url'       => '/projects/',
                'image'     => (string) $syntheticAttId,
            ],
        ],
    ]);
    hpm_assert(
        str_contains($heroValidIdHtml, $syntheticAttUrl) && !str_contains($heroValidIdHtml, 'assets/' . $syntheticAttId),
        'section-hero.php resolves numeric attachment ID in hero_video_poster and hero_scenes to attachment URL'
    );
}

// 5c. Unsafe protocol in hero_video_poster is blocked
$heroUnsafeHtml = $renderHero([
    'hero_video_poster' => 'javascript:alert(1)',
    'hero_video_url'    => 'data:text/html,xss',
]);
hpm_assert(
    !str_contains($heroUnsafeHtml, 'javascript:alert') && !str_contains($heroUnsafeHtml, 'data:text/html'),
    'section-hero.php blocks unsafe URI protocols'
);

// 6. Verify AssetManager source references section_hero_enabled and not stale hero_enabled
$assetMgrSrc = (string) file_get_contents(dirname(__DIR__) . '/inc/Core/AssetManager.php');
hpm_assert(
    str_contains($assetMgrSrc, "es_is_on('section_hero_enabled'") && !preg_match("/es_is_on\s*\(\s*['\"]hero_enabled['\"]/", $assetMgrSrc),
    'AssetManager.php uses section_hero_enabled instead of hero_enabled'
);

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
