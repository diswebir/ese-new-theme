<?php
/**
 * Test: Hero Section UI & Responsiveness Improvements
 *
 * Verifies:
 * 1. showcase_title option is updated to "محصولات نورپردازی شهری".
 * 2. Bottom tab container has compact responsive padding fitting the text without excessive sm:px-14.
 * 3. Province switcher buttons do not have "استان " prefix.
 * 4. Top-right notch has enhanced responsive width and clean typography layout.
 * 5. Hero section uses proven compiled padding classes (pt-28 sm:pt-32) and CSS fallback preventing header overlap.
 * 6. Hero frame height uses comfortable mobile-first scaling (h-[480px] or h-[470px] sm:h-[540px] lg:h-[590px]).
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';
require_once dirname(__DIR__) . '/functions.php';

$heroTemplatePath = dirname(__DIR__) . '/template-parts/home/section-hero.php';
$cssPath          = dirname(__DIR__) . '/assets/css/woocommerce-custom.css';

$heroHtml   = file_get_contents($heroTemplatePath);
$cssContent = file_get_contents($cssPath);

$passed = 0;
$total = 6;

echo "--- RUNNING HERO SECTION UI & RESPONSIVE TESTS ---\n";

// Test 1: showcase_title option & default fallback
$showcaseTitle = es_opt('showcase_title');
if ($showcaseTitle === 'محصولات نورپردازی شهری' && str_contains($heroHtml, "'showcase_title', 'محصولات نورپردازی شهری'")) {
    echo "PASS 1: showcase_title is set to 'محصولات نورپردازی شهری' in options and template default.\n";
    $passed++;
} else {
    echo "FAIL 1: showcase_title is '$showcaseTitle', expected 'محصولات نورپردازی شهری'.\n";
}

// Test 2: Bottom tab container has compact padding
if (!str_contains($heroHtml, 'sm:px-14') && preg_match('/data-home1-bottom-tab="true"[^>]*class="[^"]*(px-[56]|sm:px-8)/', $heroHtml)) {
    echo "PASS 2: Bottom tab container has compact responsive padding fitting text width.\n";
    $passed++;
} else {
    echo "FAIL 2: Bottom tab container still has oversized padding (e.g. sm:px-14).\n";
}

// Test 3: Province buttons no longer have "استان " prefix
ob_start();
include $heroTemplatePath;
$renderedHero = ob_get_clean();

$hasOstan = str_contains($renderedHero, '<span>استان البرز</span>') ||
            str_contains($renderedHero, '<span>استان اصفهان</span>') ||
            str_contains($renderedHero, '<span>استان خراسان رضوی</span>') ||
            str_contains($renderedHero, '<span>استان خوزستان</span>');
$hasShortProvinces = str_contains($renderedHero, '<span>البرز</span>') &&
                     str_contains($renderedHero, '<span>اصفهان</span>') &&
                     str_contains($renderedHero, '<span>خراسان رضوی</span>') &&
                     str_contains($renderedHero, '<span>خوزستان</span>');

if (!$hasOstan && $hasShortProvinces) {
    echo "PASS 3: Province buttons are shortened (البرز, اصفهان, خراسان رضوی, خوزستان) without 'استان'.\n";
    $passed++;
} else {
    echo "FAIL 3: Province buttons still contain 'استان' prefix or miss shortened names.\n";
}

// Test 4: Top-right notch has wider responsive width and prevents text orphan break
$hasOldCrampedWidth = str_contains($heroHtml, 'w-[240px] max-w-[74vw] rounded-bl-[1.75rem] bg-[#f6f8f7] px-3.5 pt-2.5 pb-3.5 sm:w-[295px]');
$hasNewResponsiveWidth = preg_match('/w-\[28[0-9]px\]|sm:w-\[38[0-9]px\]|lg:w-\[42[0-9]px\]/', $heroHtml);
$hasNoWrapOrProperFit = str_contains($heroHtml, 'whitespace-nowrap') || str_contains($heroHtml, 'shrink-0');

if (!$hasOldCrampedWidth && $hasNewResponsiveWidth && $hasNoWrapOrProperFit) {
    echo "PASS 4: Top-right notch has enhanced responsive width and clean typography layout.\n";
    $passed++;
} else {
    echo "FAIL 4: Top-right notch still has cramped fixed widths causing awkward wrapping.\n";
}

// Test 5: Section padding uses proven compiled class (pt-28) and CSS header clearance
$hasCompiledPadding = str_contains($heroHtml, 'pt-28') && str_contains($heroHtml, 'sm:pt-32');
$hasCssFallback     = str_contains($cssContent, '#home') && str_contains($cssContent, 'padding-top');
if ($hasCompiledPadding && $hasCssFallback) {
    echo "PASS 5: Hero section has compiled pt-28 padding and CSS fallback preventing mobile header overlap.\n";
    $passed++;
} else {
    echo "FAIL 5: Hero section lacks compiled pt-28 padding or CSS fallback (compiled=" . ($hasCompiledPadding ? 'true' : 'false') . ", css=" . ($hasCssFallback ? 'true' : 'false') . ").\n";
}

// Test 6: Frame height has professional mobile-first scaling
$hasResponsiveHeight = (str_contains($heroHtml, 'h-[480px]') || str_contains($heroHtml, 'h-[470px]')) && str_contains($heroHtml, 'sm:h-[540px]') && str_contains($heroHtml, 'lg:h-[590px]');
if ($hasResponsiveHeight) {
    echo "PASS 6: Hero frame height scales comfortably for mobile viewports.\n";
    $passed++;
} else {
    echo "FAIL 6: Hero frame height lacks professional mobile-first scaling.\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
