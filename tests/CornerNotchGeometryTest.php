<?php
/**
 * Test: Corner Notch & Bottom Tab Sweeping Elliptical S-Curve Geometry (TDD)
 *
 * Verifies that all 4 architectural corner notches in section-features.php
 * and section-warranty-support.php plus the hero bottom showcase tab use
 * sweeping elliptical S-curves matching the hero glass notch (--ese-f: 36px),
 * with preserveAspectRatio="none" on fillet SVGs and exact tangent continuity
 * (2 * ry <= H_visible).
 */

$themeDir     = dirname(__DIR__);
$featuresPath = $themeDir . '/template-parts/home/section-features.php';
$warrantyPath = $themeDir . '/template-parts/home/section-warranty-support.php';
$heroPath     = $themeDir . '/template-parts/home/section-hero.php';
$cssPath      = $themeDir . '/assets/css/woocommerce-custom.css';

$featuresHtml = file_get_contents($featuresPath);
$warrantyHtml = file_get_contents($warrantyPath);
$heroHtml     = file_get_contents($heroPath);
$cssContent   = file_get_contents($cssPath);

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

echo "\n--- RUNNING CORNER NOTCH GEOMETRY TESTS (TDD) ---\n";

// 1. section-features.php top-right & bottom-left notch classes + preserveAspectRatio="none"
$featuresHasTr = str_contains($featuresHtml, 'ese-corner-notch ese-corner-notch--tr')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--left')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--bottom');
$featuresHasBl = str_contains($featuresHtml, 'ese-corner-notch ese-corner-notch--bl')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--top')
    && str_contains($featuresHtml, 'ese-corner-notch__fillet--right');
$featuresHasAspect = substr_count($featuresHtml, 'preserveAspectRatio="none"') >= 4;

assertNotchTest(
    $featuresHasTr && $featuresHasBl && $featuresHasAspect,
    'CNG-01: section-features.php has semantic S-curve classes and preserveAspectRatio="none" on all 4 fillets',
    $passed
);

// 2. section-warranty-support.php top-right & bottom-left notch classes + preserveAspectRatio="none"
$warrantyHasTr = str_contains($warrantyHtml, 'ese-corner-notch ese-corner-notch--tr')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--left')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--bottom');
$warrantyHasBl = str_contains($warrantyHtml, 'ese-corner-notch ese-corner-notch--bl')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--top')
    && str_contains($warrantyHtml, 'ese-corner-notch__fillet--right');
$warrantyHasAspect = substr_count($warrantyHtml, 'preserveAspectRatio="none"') >= 4;

assertNotchTest(
    $warrantyHasTr && $warrantyHasBl && $warrantyHasAspect,
    'CNG-02: section-warranty-support.php has semantic S-curve classes and preserveAspectRatio="none" on all 4 fillets',
    $passed
);

// 3. section-hero.php bottom fillets have preserveAspectRatio="none"
$heroHasAspect = substr_count($heroHtml, 'data-home1-bottom-fillet="true"') === 2
    && substr_count($heroHtml, 'preserveAspectRatio="none"') >= 2;

assertNotchTest(
    $heroHasAspect,
    'CNG-03: section-hero.php bottom showcase tab fillets have preserveAspectRatio="none"',
    $passed
);

// 4. CSS defines .ese-corner-notch with elliptical custom properties (--ese-cn-h/rx/ry/fv)
$hasCssTokens = str_contains($cssContent, '.ese-corner-notch')
    && str_contains($cssContent, '--ese-cn-h:')
    && str_contains($cssContent, '--ese-cn-rx:')
    && str_contains($cssContent, '--ese-cn-ry:')
    && str_contains($cssContent, '--ese-cn-fv:');

assertNotchTest(
    $hasCssTokens,
    'CNG-04: woocommerce-custom.css defines .ese-corner-notch with --ese-cn-h/rx/ry/fv custom properties',
    $passed
);

// 5. Mathematical invariant on mobile (<640px): sweeping width (rx >= 28), fv === rx, and 2*ry <= h - 2
$mobileOk = false;
if (preg_match('/\.ese-corner-notch\s*\{([^}]*)\}/s', $cssContent, $mMobile)) {
    $block = $mMobile[1];
    if (
        preg_match('/--ese-cn-h:\s*(\d+)px/', $block, $mh) &&
        preg_match('/--ese-cn-rx:\s*(\d+)px/', $block, $mrx) &&
        preg_match('/--ese-cn-ry:\s*(\d+)px/', $block, $mry) &&
        preg_match('/--ese-cn-fv:\s*(\d+)px/', $block, $mfv)
    ) {
        $h  = (int) $mh[1];
        $rx = (int) $mrx[1];
        $ry = (int) $mry[1];
        $fv = (int) $mfv[1];
        $mobileOk = ($h > 2) && ($rx >= 28) && ($fv === $rx) && (2 * $ry <= $h - 2);
    }
}

assertNotchTest(
    $mobileOk,
    'CNG-05: Mobile .ese-corner-notch uses sweeping elliptical S-curve (rx >= 28, fv === rx, 2*ry <= H_visible)',
    $passed
);

// 6. Mathematical invariant on desktop (>=640px): sweeping width (rx >= 36), fv === rx, and 2*ry <= h - 2
$desktopOk = false;
if (preg_match('/@media\s*\(\s*min-width:\s*640px\s*\)\s*\{\s*\.ese-corner-notch\s*\{([^}]*)\}/s', $cssContent, $mDesktop)) {
    $block = $mDesktop[1];
    if (
        preg_match('/--ese-cn-h:\s*(\d+)px/', $block, $mh) &&
        preg_match('/--ese-cn-rx:\s*(\d+)px/', $block, $mrx) &&
        preg_match('/--ese-cn-ry:\s*(\d+)px/', $block, $mry) &&
        preg_match('/--ese-cn-fv:\s*(\d+)px/', $block, $mfv)
    ) {
        $h  = (int) $mh[1];
        $rx = (int) $mrx[1];
        $ry = (int) $mry[1];
        $fv = (int) $mfv[1];
        $desktopOk = ($h > 2) && ($rx >= 36) && ($fv === $rx) && (2 * $ry <= $h - 2);
    }
}

assertNotchTest(
    $desktopOk,
    'CNG-06: Desktop (>=640px) .ese-corner-notch uses sweeping 36px elliptical S-curve (rx >= 36, fv === rx, 2*ry <= H_visible)',
    $passed
);

echo "\nResult: {$passed} / {$total} passed.\n";
exit($passed === $total ? 0 : 1);
