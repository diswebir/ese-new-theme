<?php
/**
 * Category Description Layout & SEO Read More Test.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running Category Description Layout & SEO Test...\n";

$archivePath = __DIR__ . '/../woocommerce/archive-product.php';
$archiveContent = file_exists($archivePath) ? file_get_contents($archivePath) : '';

// Test 1: Description is not in Hero Section 1
$heroMatch = preg_match('/<!-- Section 1: Hero Banner.*?<!-- Section 2:/s', $archiveContent, $heroParts);
$heroHasPageDesc = $heroMatch && str_contains($heroParts[0], 'wp_kses_post($pageDesc)');
assertCondition(
    'Top Hero section does NOT output full pageDesc',
    !$heroHasPageDesc,
    'wp_kses_post($pageDesc) is still in Section 1'
);

// Test 2: es-cat-description-card is placed AFTER product loop and BEFORE FAQ accordion
$posProductLoop = strpos($archiveContent, 'the_posts_pagination');
$posDescCard    = strpos($archiveContent, 'es-cat-description-card');
$posFaqCard     = strpos($archiveContent, 'data-faq-list');

assertCondition(
    'Description card is positioned AFTER products pagination',
    $posDescCard !== false && $posProductLoop !== false && $posDescCard > $posProductLoop,
    'Description card is not after pagination'
);

assertCondition(
    'Description card is positioned BEFORE FAQ accordion',
    $posDescCard !== false && $posFaqCard !== false && $posDescCard < $posFaqCard,
    'Description card is not before FAQ accordion'
);

// Test 3: Description card contains full wp_kses_post($pageDesc) for full SEO indexability
$descCardMatch = preg_match('/class="[^"]*es-cat-description-card[^"]*".*?<!-- Category FAQ/s', $archiveContent, $cardParts);
$cardHasPageDesc = $descCardMatch && str_contains($cardParts[0], 'wp_kses_post($pageDesc)');
assertCondition(
    'Description card contains full wp_kses_post($pageDesc) for SEO',
    $cardHasPageDesc,
    'Full pageDesc is missing in description card'
);

// Test 4: Description card contains toggle button and wrapper
$hasToggleBtn = str_contains($archiveContent, 'es-cat-desc-toggle');
$hasWrapper   = str_contains($archiveContent, 'es-cat-desc-wrapper');
$hasFade      = str_contains($archiveContent, 'es-cat-desc-fade');
assertCondition(
    'Description card contains wrapper, fade overlay, and toggle button',
    $hasToggleBtn && $hasWrapper && $hasFade,
    'Toggle button or wrapper or fade element missing'
);

// Test 5: the collapse/expand handler lives in the enqueued archive script.
$archiveJs    = (string) @file_get_contents(__DIR__ . '/../assets/js/archive-ui.js');
$hasJsToggle  = (str_contains($archiveContent, 'es-cat-desc-toggle') || str_contains($archiveContent, 'es-cat-desc-btn-wrap'))
    && str_contains($archiveJs, 'scrollHeight');
assertCondition(
    'JS toggle logic for read more/less exists',
    $hasJsToggle,
    'JS toggle handler missing'
);

// Test 6: Category banner thumbnail is proportional and visible on mobile (Fix BUG-WOO-34)
$hasProportionalBanner = str_contains($archiveContent, 'ese-cat-hero-card') || preg_match('/class="[^"]*h-(?:28|36|40|44)\s+w-(?:48|60|64|72|80)[^"]*rounded-(?:xl|2xl|3xl)/', $archiveContent);
$isNotHiddenOnMobile   = !str_contains($archiveContent, 'hidden shrink-0 sm:block');
assertCondition(
    'Category banner image has prominent proportional sizing (h-28..h-44 / w-48..w-80)',
    (bool) $hasProportionalBanner,
    'Banner image still uses tiny h-16 w-16 or lacks responsive dimensions'
);
assertCondition(
    'Category banner image is not hidden on mobile',
    $isNotHiddenOnMobile,
    'Banner image container still has "hidden shrink-0 sm:block"'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
