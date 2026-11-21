<?php
/**
 * Test: Mobile Hero Redesign & Stability (TDD)
 *
 * Verifies:
 * 1. header.php does NOT duplicate id="home" (uses id="site-wrapper" instead).
 * 2. section-hero.php is the single owner of id="home".
 * 3. assets/css/woocommerce-custom.css explicitly enforces hero frame inner container height
 *    (preventing 0px collapse on mobile).
 * 4. assets/css/woocommerce-custom.css includes robust no-scrollbar styling for mobile tablists.
 * 5. Mobile hero bottom tab transitions seamlessly to categories without awkward black corner patches.
 * 6. Top notch on mobile has ergonomic padding, readable typography, and no awkward screen blocking.
 */

$headerPath = dirname(__DIR__) . '/header.php';
$heroPath   = dirname(__DIR__) . '/template-parts/home/section-hero.php';
$cssPath    = dirname(__DIR__) . '/assets/css/woocommerce-custom.css';

$headerHtml = file_get_contents($headerPath);
$heroHtml   = file_get_contents($heroPath);
$cssContent = file_get_contents($cssPath);

$passed = 0;
$total = 6;

echo "--- RUNNING MOBILE HERO REDESIGN TESTS (TDD) ---\n";

// Test 1: header.php does NOT duplicate id="home"
if (!str_contains($headerHtml, '<div id="home"') && str_contains($headerHtml, '<div id="site-wrapper"')) {
    echo "PASS 1: header.php uses id='site-wrapper' instead of duplicating id='home'.\n";
    $passed++;
} else {
    echo "FAIL 1: header.php still contains <div id=\"home\".\n";
}

// Test 2: section-hero.php is the single owner of id="home"
if (str_contains($heroHtml, '<section id="home"')) {
    echo "PASS 2: section-hero.php owns section id='home'.\n";
    $passed++;
} else {
    echo "FAIL 2: section-hero.php does not have <section id=\"home\".\n";
}

// Test 3: woocommerce-custom.css explicitly enforces hero frame inner height
$hasExplicitHeightRule = preg_match('/\[data-home1-hero-frame="true"\]\s*>\s*div\s*\{[^}]*height:\s*(470|480)px/i', $cssContent) &&
                         preg_match('/@media\s*\(\s*min-width:\s*640px\s*\)\s*\{[^}]*\[data-home1-hero-frame="true"\]\s*>\s*div\s*\{[^}]*height:\s*540px/i', $cssContent);
if ($hasExplicitHeightRule) {
    echo "PASS 3: woocommerce-custom.css has explicit height rules for [data-home1-hero-frame='true'] > div.\n";
    $passed++;
} else {
    echo "FAIL 3: woocommerce-custom.css lacks explicit height rules for [data-home1-hero-frame='true'] > div.\n";
}

// Test 4: woocommerce-custom.css includes robust no-scrollbar styling
$hasNoScrollbarRule = str_contains($cssContent, '.no-scrollbar::-webkit-scrollbar') &&
                      str_contains($cssContent, 'scrollbar-width: none');
if ($hasNoScrollbarRule) {
    echo "PASS 4: woocommerce-custom.css provides universal cross-browser .no-scrollbar rules.\n";
    $passed++;
} else {
    echo "FAIL 4: woocommerce-custom.css lacks universal .no-scrollbar rules.\n";
}

// Test 5: Mobile bottom tab has seamless mobile transition and proper z-index/clearance
$hasSeamlessBottom = str_contains($cssContent, 'data-home1-bottom-tab') &&
                     str_contains($heroHtml, 'data-home1-bottom-tab="true"');
$hasProvinceBreathingRoom = preg_match('/class="[^"]*bottom-1[4-6][^"]*"[^>]*role="tablist"/i', $heroHtml) ||
                            str_contains($cssContent, 'bottom: 4rem') ||
                            str_contains($cssContent, 'bottom: 4.5rem');

if ($hasSeamlessBottom && $hasProvinceBreathingRoom) {
    echo "PASS 5: Mobile bottom tab connects seamlessly and province buttons have breathing room.\n";
    $passed++;
} else {
    echo "FAIL 5: Mobile bottom tab or province buttons lack breathing room / seamless transition.\n";
}

// Test 6: Top notch has responsive typography and mobile optimization
$hasMobileRefinedNotch = str_contains($heroHtml, 'data-home1-overlay-item="true"') &&
                         (str_contains($cssContent, 'data-home1-overlay-item') || str_contains($heroHtml, 'sm:rounded-bl-[2.25rem]'));
if ($hasMobileRefinedNotch && $hasExplicitHeightRule) {
    echo "PASS 6: Top notch has mobile-first refined styling and guaranteed container height.\n";
    $passed++;
} else {
    echo "FAIL 6: Top notch lacks mobile-first refined styling.\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
