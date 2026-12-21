<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * Test: Smooth Cubic Bezier S-Curve Wings & Halo-Free Corner Notches (TDD)
 *
 * Verifies:
 * 1. section-features.php & section-warranty-support.php isolate the dark-green
 *    gradient inside an inner overflow-hidden layer (preventing outer 1px green halo)
 *    and render full-height Cubic Bezier S-curve wings on horizontal notch ends.
 * 2. section-hero.php bottom showcase tab renders symmetric Cubic Bezier S-curve wings
 *    that smoothly connect 0° top to 0° bottom without a 90° vertical wall.
 * 3. woocommerce-custom.css zeroes the inner corner radius on the rectangular body
 *    where the full-height S-curve wing attaches, and sizes mobile bottom-tab wings
 *    compactly so they never collide with the hero frame's rounded bottom corners.
 */

$themeDir     = dirname(__DIR__);
$featuresPath = $themeDir . '/template-parts/home/section-features.php';
$warrantyPath = $themeDir . '/template-parts/home/section-warranty-support.php';
$heroPath     = $themeDir . '/template-parts/home/section-hero.php';
$cssPath      = es_test_storefront_css();

$featuresHtml = file_get_contents($featuresPath);
$warrantyHtml = file_get_contents($warrantyPath);
$heroHtml     = file_get_contents($heroPath);
$cssContent   = $cssPath;

$passed = 0;
$total  = 6;

function assertNotchTest(bool $condition, string $label, int &$passed): void
{
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
    }
}

echo "\n--- RUNNING CUBIC BEZIER S-CURVE NOTCH TESTS (TDD) ---\n";

// 1. section-features.php: inner bg layer + Cubic Bezier S-curve paths on TR left & BL right wings
$featuresOk = str_contains($featuresHtml, 'ese-card-bg-layer')
    && str_contains($featuresHtml, 'ese-corner-notch-wrap--tr')
    && str_contains($featuresHtml, 'ese-corner-notch-wrap--bl')
    && str_contains($featuresHtml, 'M 100 0 L 0 0 C 48 0, 52 100, 100 100 Z')
    && str_contains($featuresHtml, 'M 0 100 L 100 100 C 52 100, 48 0, 0 0 Z');

assertNotchTest(
    $featuresOk,
    'CNG-01: section-features.php uses inner bg layer, wrapper classes, and cosine Bezier S-curve wings on TR & BL notches',
    $passed
);

// 2. section-warranty-support.php: inner bg layer + Cubic Bezier S-curve paths on TR left & BL right wings
$warrantyOk = str_contains($warrantyHtml, 'ese-card-bg-layer')
    && str_contains($warrantyHtml, 'ese-corner-notch-wrap--tr')
    && str_contains($warrantyHtml, 'ese-corner-notch-wrap--bl')
    && str_contains($warrantyHtml, 'M 100 0 L 0 0 C 48 0, 52 100, 100 100 Z')
    && str_contains($warrantyHtml, 'M 0 100 L 100 100 C 52 100, 48 0, 0 0 Z');

assertNotchTest(
    $warrantyOk,
    'CNG-02: section-warranty-support.php uses inner bg layer, wrapper classes, and cosine Bezier S-curve wings on TR & BL notches',
    $passed
);

// 3. section-hero.php bottom showcase tab uses symmetric cosine Cubic Bezier S-curve wings
$heroOk = str_contains($heroHtml, 'M 100 0 C 52 0, 48 100, 0 100 L 100 100 Z')
    && str_contains($heroHtml, 'M 0 0 C 48 0, 52 100, 100 100 L 0 100 Z');

assertNotchTest(
    $heroOk,
    'CNG-03: section-hero.php bottom showcase tab uses symmetric Cubic Bezier S-curve wings',
    $passed
);

// 4. CSS zeroes inner corner radius where full-height Bezier wings attach (eliminating 90-deg vertical step)
$cssZeroRadiusOk = preg_match('/\.ese-corner-notch--tr\s*\{[^}]*border-bottom-left-radius:\s*0\s*!important/s', $cssContent)
    && preg_match('/\.ese-corner-notch--bl\s*\{[^}]*border-top-right-radius:\s*0\s*!important/s', $cssContent)
    && preg_match('/\[data-home1-bottom-tab="true"\]\s*\{[^}]*border-top-left-radius:\s*0\s*!important/s', $cssContent);

assertNotchTest(
    (bool) $cssZeroRadiusOk,
    'CNG-04: woocommerce-custom.css zeroes box corner radius at full-height S-curve wing junctions',
    $passed
);

// 5. CSS sets full-height Bezier wings (height: 100% !important) and explicit BL left: 0 positioning
$cssWingOk = str_contains($cssContent, '--ese-cn-wing:')
    && str_contains($cssContent, '.ese-corner-notch-wrap--bl')
    && preg_match('/\.ese-corner-notch__fillet--left\s*\{[^}]*height:\s*100%\s*!important/s', $cssContent)
    && preg_match('/\[data-home1-bottom-fillet="true"\]\s*\{[^}]*height:\s*100%\s*!important/s', $cssContent);

assertNotchTest(
    (bool) $cssWingOk,
    'CNG-05: woocommerce-custom.css spans S-curve wings across 100% of tab/notch height',
    $passed
);

// 6. Hero top-right background & atmosphere layers must use border-top-right-radius: 0 !important
// so the parent frame's clip-path shapes the corner cleanly with no white crescent behind the frosted notch.
$heroNotchCornerOk = str_contains($cssContent, '[data-home1-hero-frame="true"]:not(.is-full-video) > div > .overflow-hidden:first-child')
    && str_contains($cssContent, '[data-home1-hero-frame="true"]:not(.is-full-video) [data-home1-atmosphere="true"]')
    && (bool) preg_match('/\[data-home1-hero-frame="true"\]:not\(\.is-full-video\)\s*>\s*div\s*>\s*\.overflow-hidden:first-child\s*,\s*\[data-home1-hero-frame="true"\]:not\(\.is-full-video\)\s*\[data-home1-atmosphere="true"\]\s*\{[^}]*border-top-right-radius:\s*0\s*!important/s', $cssContent)
    && !str_contains($cssContent, 'border-top-right-radius: 3.75rem')
    && !str_contains($cssContent, 'border-top-right-radius: calc(2.25rem + 5px)');

assertNotchTest(
    $heroNotchCornerOk,
    'CNG-06: hero background & atmosphere layers zero top-right radius so no white crescent appears behind the glass notch',
    $passed
);

echo "\nResult: {$passed} / {$total} passed.\n";
exit($passed === $total ? 0 : 1);
