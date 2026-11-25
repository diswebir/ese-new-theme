<?php
/**
 * Test: Corner Notch S-Curve Geometry & Tangent Continuity (TDD)
 *
 * Verifies that all 4 architectural corner notches in section-features.php
 * and section-warranty-support.php use tangent-matched S-curve classes
 * and satisfy the mathematical invariant: R_corner + R_h_fillet <= H_visible (H_box - 2px)
 * in both mobile and desktop breakpoints.
 */

$themeDir     = dirname(__DIR__);
$featuresPath = $themeDir . '/template-parts/home/section-features.php';
$warrantyPath = $themeDir . '/template-parts/home/section-warranty-support.php';
$cssPath      = $themeDir . '/assets/css/woocommerce-custom.css';

$featuresHtml = file_get_contents($featuresPath);
$warrantyHtml = file_get_contents($warrantyPath);
$cssContent   = file_get_contents($cssPath);

$passed = 0;
$total  = 5;

function assertNotchTest(bool $condition, string $label, int &$passed): void
{
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
    }
}

echo "\n--- RUNNING CORNER NOTCH GEOMETRY TESTS (TDD) ---\n";

// 1. section-features.php top-right & bottom-left notch classes
$featuresHasTr = str_contains($featuresHtml, 'ese-corner-notch ese-corner-notch--tr')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--left')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--bottom');
$featuresHasBl = str_contains($featuresHtml, 'ese-corner-notch ese-corner-notch--bl')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--top')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--right');

assertNotchTest(
    $featuresHasTr && $featuresHasBl,
    'CNG-01: section-features.php has semantic S-curve notch & fillet classes on both TR and BL notches',
    $passed
);

// 2. section-warranty-support.php top-right & bottom-left notch classes
$warrantyHasTr = str_contains($warrantyHtml, 'ese-corner-notch ese-corner-notch--tr')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--left')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--bottom');
$warrantyHasBl = str_contains($warrantyHtml, 'ese-corner-notch ese-corner-notch--bl')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--top')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--right');

assertNotchTest(
    $warrantyHasTr && $warrantyHasBl,
    'CNG-02: section-warranty-support.php has semantic S-curve notch & fillet classes on both TR and BL notches',
    $passed
);

// 3. CSS defines .ese-corner-notch custom properties and preserves overflow-hidden on parents
$hasCssTokens = str_contains($cssContent, '.ese-corner-notch')
    && str_contains($cssContent, '--ese-cn-h:')
    && str_contains($cssContent, '--ese-cn-r:')
    && str_contains($cssContent, '--ese-cn-fh:')
    && str_contains($cssContent, '--ese-cn-fv:');

assertNotchTest(
    $hasCssTokens,
    'CNG-03: woocommerce-custom.css defines .ese-corner-notch with --ese-cn-h/r/fh/fv custom properties',
    $passed
);

// 4. Mathematical invariant on mobile (<640px): R_corner + R_h_fillet <= H_box - 2
$mobileOk = false;
if (preg_match('/\.ese-corner-notch\s*\{([^}]*)\}/s', $cssContent, $mMobile)) {
    $block = $mMobile[1];
    if (
        preg_match('/--ese-cn-h:\s*(\d+)px/', $block, $mh) &&
        preg_match('/--ese-cn-r:\s*(\d+)px/', $block, $mr) &&
        preg_match('/--ese-cn-fh:\s*(\d+)px/', $block, $mfh) &&
        preg_match('/--ese-cn-fv:\s*(\d+)px/', $block, $mfv)
    ) {
        $h  = (int) $mh[1];
        $r  = (int) $mr[1];
        $fh = (int) $mfh[1];
        $fv = (int) $mfv[1];
        $mobileOk = ($h > 2) && ($r + $fh <= $h - 2) && ($r === $fh) && ($fh === $fv) && ($r <= 20);
    }
}

assertNotchTest(
    $mobileOk,
    'CNG-04: Mobile .ese-corner-notch uses uniform gentle radius (R === fh === fv <= 20) and R + fh <= H_visible',
    $passed
);

// 5. Mathematical invariant on desktop (>=640px): R_corner + R_h_fillet <= H_box - 2 and uniform gentle radius
$desktopOk = false;
if (preg_match('/@media\s*\(\s*min-width:\s*640px\s*\)\s*\{\s*\.ese-corner-notch\s*\{([^}]*)\}/s', $cssContent, $mDesktop)) {
    $block = $mDesktop[1];
    if (
        preg_match('/--ese-cn-h:\s*(\d+)px/', $block, $mh) &&
        preg_match('/--ese-cn-r:\s*(\d+)px/', $block, $mr) &&
        preg_match('/--ese-cn-fh:\s*(\d+)px/', $block, $mfh) &&
        preg_match('/--ese-cn-fv:\s*(\d+)px/', $block, $mfv)
    ) {
        $h  = (int) $mh[1];
        $r  = (int) $mr[1];
        $fh = (int) $mfh[1];
        $fv = (int) $mfv[1];
        $desktopOk = ($h > 2) && ($r + $fh <= $h - 2) && ($r === $fh) && ($fh === $fv) && ($r <= 20);
    }
}

assertNotchTest(
    $desktopOk,
    'CNG-05: Desktop (>=640px) .ese-corner-notch uses uniform gentle radius (R === fh === fv <= 20) and R + fh <= H_visible',
    $passed
);

echo "\nResult: {$passed} / {$total} passed.\n";
exit($passed === $total ? 0 : 1);
