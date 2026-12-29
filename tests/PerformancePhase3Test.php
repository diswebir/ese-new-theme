<?php
/**
 * Phase 3 Performance Regression Test Suite.
 *
 * Covers:
 * - P3-01: Elementor compat CSS guard & enqueued-only dependency check
 * - P3-02: Pure blog views skip 67 KB theme-components.min.css
 * - P3-03: Inline Vazirmatn @font-face builder + Vazirmatn-fallback stack
 * - P3-04: DeBloat non-blocking block cleanup, expanded WC debloat, jquery-migrate removal, Speculation Rules
 * - P3-05: Dead WooCommerce gallery theme supports removed
 * - P3-06: Tailwind v4 admin exclusions + custom-theme.css duplicate My Account/print removal
 * - P3-07: Hero LCP sizes harmonization, deferred hero video, re-encoded hero-1280w.webp
 * - P3-08: Lazy data-src/data-tl-src on inactive slides, factory.webp, logo size attrs, es_render_image loading=false, video preload=metadata
 * - P3-09: ThemeOptions::sanitizeMapIframe() injects loading="lazy"
 * - P3-10: Interactive Google Maps Facade (separate revertable unit 3B)
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Core\DeBloat;
use ErfanSanat\Theme\Core\FontManager;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function p3_assert(bool $cond, string $id, string $msg): void {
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
echo "=== Running Phase 3 Performance Regression Tests ===\n\n";

// P3-01: Elementor compat guard & enqueued-only dependency check
$assetMgrSrc = (string) file_get_contents($root . '/inc/Core/AssetManager.php');
p3_assert(
    str_contains($assetMgrSrc, 'function shouldLoadElementorCompat(')
        && str_contains($assetMgrSrc, 'if (!$this->shouldLoadElementorCompat())')
        && str_contains($assetMgrSrc, "if (wp_style_is('elementor-frontend', 'enqueued')) {")
        && !str_contains($assetMgrSrc, "wp_style_is('elementor-frontend', 'registered')"),
    'P3-01',
    'AssetManager guards elementor-compat.css behind shouldLoadElementorCompat() and only depends on enqueued Elementor handles'
);

// P3-02: Pure blog views skip theme-components.min.css while preserving search/shop/projects/front
p3_assert(
    str_contains($assetMgrSrc, '$isPureBlogArchive = is_home() || is_category() || is_tag() || is_author() || is_date();')
        && str_contains($assetMgrSrc, 'if ($isWc || $isProjects || is_front_page() || is_search() || (is_archive() && !$isPureBlogArchive))'),
    'P3-02',
    'AssetManager excludes pure blog views from loading duplicate theme-components.min.css'
);

// P3-03: Inline Vazirmatn @font-face builder + Vazirmatn-fallback stack
$builtinCssSwap = FontManager::buildBuiltinFontsCss(['font_display_mode' => 'optional']);
$stackDefault   = FontManager::resolveFontStack('Vazirmatn');
$stackCustom    = FontManager::resolveFontStack('IRANSansXV');
p3_assert(
    str_contains($builtinCssSwap, "font-family:'Vazirmatn'")
        && str_contains($builtinCssSwap, "font-family:'Vazirmatn-fallback'")
        && str_contains($builtinCssSwap, 'font-display:optional')
        && str_contains($builtinCssSwap, 'vazirmatn-arabic.woff2')
        && !str_contains($builtinCssSwap, '?v=')
        && str_contains($stackDefault, '"Vazirmatn", "Vazirmatn-fallback"')
        && str_contains($stackCustom, '"IRANSansXV", "Vazirmatn", "Vazirmatn-fallback"')
        && str_contains($assetMgrSrc, 'FontManager::buildBuiltinFontsCss()'),
    'P3-03',
    'FontManager builds inline Vazirmatn CSS with dynamic font-display and includes Vazirmatn-fallback in font stacks'
);

// P3-04: DeBloat improvements (has_blocks non-early-return, expanded WC, jquery-migrate, Speculation Rules)
$debloatSrc = (string) file_get_contents($root . '/inc/Core/DeBloat.php');
$debloat    = new DeBloat();

$mockScripts = (object) [
    'registered' => [
        'jquery' => (object) ['deps' => ['jquery-core', 'jquery-migrate']],
    ],
];
$debloat->removeJqueryMigrate($mockScripts);
$specCfg  = $debloat->filterSpeculationRulesConfig(['mode' => 'prefetch', 'eagerness' => 'conservative']);
$specNull = $debloat->filterSpeculationRulesConfig(null);
$specExcl = $debloat->filterSpeculationRulesExclusions(['/wp-login.php']);

p3_assert(
    $mockScripts->registered['jquery']->deps === ['jquery-core']
        && $specCfg === ['mode' => 'prefetch', 'eagerness' => 'moderate']
        && $specNull === null
        && in_array('/cart/*', $specExcl, true)
        && in_array('/checkout/*', $specExcl, true)
        && in_array('/my-account/*', $specExcl, true)
        && in_array('/*add-to-cart=*', $specExcl, true)
        && str_contains($debloatSrc, "wp_dequeue_style('brands-styles')")
        && str_contains($debloatSrc, "wp_dequeue_script('wc-cart-fragments')")
        && str_contains($debloatSrc, 'if (!$hasGutenbergBlocks) {'),
    'P3-04',
    'DeBloat strips jquery-migrate, configures Speculation Rules prefetch/exclusions, expands WC debloat, and avoids early return on has_blocks()'
);

// P3-05: Dead WC gallery supports removed from Theme.php
$themeSrc = (string) file_get_contents($root . '/inc/Core/Theme.php');
p3_assert(
    str_contains($themeSrc, "add_theme_support('woocommerce')")
        && !str_contains($themeSrc, 'wc-product-gallery-zoom')
        && !str_contains($themeSrc, 'wc-product-gallery-lightbox')
        && !str_contains($themeSrc, 'wc-product-gallery-slider'),
    'P3-05',
    'Theme::setupTheme() retains WooCommerce support without loading unused default gallery zoom/lightbox/slider assets'
);

// P3-06: Tailwind v4 admin exclusions & custom-theme.css dead My Account/print block removed
$inputCss       = (string) file_get_contents($root . '/assets/css/src/input.css');
$customThemeCss = (string) file_get_contents($root . '/assets/css/src/custom-theme.css');
p3_assert(
    str_contains($inputCss, '@source not "../../../inc/Admin";')
        && str_contains($inputCss, '@source not "../../../assets/js/admin-*.js";')
        && str_contains($inputCss, '"Vazirmatn-fallback"')
        && !str_contains($customThemeCss, '.es-view-order-card')
        && !str_contains($customThemeCss, '.es-account-metric-card'),
    'P3-06',
    'Tailwind input.css excludes admin paths + adds Vazirmatn-fallback, and custom-theme.css removes duplicated My Account/print rules'
);

// P3-07: Hero LCP sizes harmonized, deferred hero video, hero-1280w.webp compressed
$heroSrc      = (string) file_get_contents($root . '/template-parts/home/section-hero.php');
$hero1280Path = $root . '/assets/images/hero-1280w.webp';
$hero1280Size = is_file($hero1280Path) ? filesize($hero1280Path) : PHP_INT_MAX;
$hero1280Dims = is_file($hero1280Path) ? @getimagesize($hero1280Path) : false;
$expectedSizes = '(max-width: 1300px) calc(100vw - 2rem), 1236px';
p3_assert(
    str_contains($assetMgrSrc, $expectedSizes)
        && str_contains($heroSrc, $expectedSizes)
        && str_contains($heroSrc, 'preload="none"')
        && !preg_match('/<video\b[^>]*\bsrc=/i', $heroSrc)
        && $hero1280Size < 155000
        && is_array($hero1280Dims) && (int) $hero1280Dims[0] === 1280 && (int) $hero1280Dims[1] === 853,
    'P3-07',
    'Hero LCP sizes harmonized, background video deferred via data-default-video, and hero-1280w.webp optimized (' . $hero1280Size . ' B)'
);

// P3-08: Lazy inactive slides, factory.webp, logo size attrs, es_render_image loading=false, video preload=metadata
$homePhp     = (string) file_get_contents($root . '/home.php');
$shopPhp     = (string) file_get_contents($root . '/woocommerce/archive-product.php');
$projPhp     = (string) file_get_contents($root . '/archive-projects.php');
$svcPhp      = (string) file_get_contents($root . '/template-parts/home/section-services.php');
$tlPhp       = (string) file_get_contents($root . '/template-parts/home/section-timeline.php');
$aboutPhp    = (string) file_get_contents($root . '/template-parts/about/section-overview.php');
$headerPhp   = (string) file_get_contents($root . '/template-parts/header/site-header.php');
$footerPhp   = (string) file_get_contents($root . '/template-parts/footer/site-footer.php');
$archiveJs   = (string) file_get_contents($root . '/assets/js/archive-ui.js');
$mainJs      = (string) file_get_contents($root . '/assets/js/main.js');
$mainMinJs   = (string) file_get_contents($root . '/assets/js/main.min.js');

$lcpRendered = es_render_image(0, get_template_directory_uri() . '/assets/images/hero.webp', '1536x1536', [
    'loading'       => '',
    'fetchpriority' => 'high',
    'alt'           => 'Hero',
]);
$vidHtml = es_render_project_video('https://example.test/demo.mp4', '', 'Demo');

p3_assert(
    str_contains($homePhp, "data-src=\"") && str_contains($homePhp, 'images/light-tunnel.webp')
        && str_contains($shopPhp, "data-src=\"")
        && str_contains($projPhp, "data-src=\"")
        && str_contains($svcPhp, "data-src=\"")
        && str_contains($tlPhp, 'data-tl-src=')
        && str_contains($aboutPhp, 'assets/images/factory.webp') && !str_contains($aboutPhp, 'factory.jpg')
        && str_contains($headerPhp, 'es_image_size_attributes(')
        && str_contains($footerPhp, 'es_image_size_attributes(')
        && str_contains($archiveJs, 'hydrateSlideImg(')
        && str_contains((string) file_get_contents($root . '/assets/js/home-timeline.js'), 'hydrateTimelinePanelImgs') // FE-19b: timeline split out of main.js
        && str_contains($mainJs, 'bHydrateSlide')
        && !str_contains($lcpRendered, 'loading=') && str_contains($lcpRendered, 'fetchpriority="high"')
        && str_contains($vidHtml, 'preload="metadata"'),
    'P3-08',
    'Inactive slides use lazy data-src/data-tl-src with JS hydration, factory.webp & logo dimensions applied, LCP loading=false & video preload=metadata verified'
);

// P3-09: ThemeOptions::sanitizeMapIframe() auto-injects loading="lazy"
$sanitizedMap = ThemeOptions::sanitizeMapIframe('<iframe src="https://maps.google.com/maps?q=isfahan&output=embed" allowfullscreen></iframe>');
p3_assert(
    str_contains($sanitizedMap, 'loading="lazy"') && str_contains($sanitizedMap, 'maps.google.com'),
    'P3-09',
    'ThemeOptions::sanitizeMapIframe() automatically adds loading="lazy" when omitted'
);

// P3-10: Interactive Google Maps Facade (Part 3B separate revertable unit)
$branchesPhp = (string) file_get_contents($root . '/template-parts/home/section-branches-info.php');
$contactPhp  = (string) file_get_contents($root . '/page-templates/contact.php');
p3_assert(
    str_contains($branchesPhp, 'data-es-map-facade="true"')
        && str_contains($branchesPhp, '<template data-es-map-template="true">')
        && str_contains($branchesPhp, '<noscript>')
        && str_contains($contactPhp, 'data-es-map-facade="true"')
        && str_contains($contactPhp, '<template data-es-map-template="true">')
        && str_contains($mainJs, 'initLazyMapFacades')
        && str_contains($mainMinJs, 'data-es-map-facade'),
    'P3-10',
    'Google Maps interactive click-to-load facade with <template> + <noscript> fallback is wired in branches, contact, main.js, and main.min.js'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
