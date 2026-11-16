<?php
/**
 * Test Suite: Header Cart Modal & Minimal Search Animation / Skeleton Loading
 */

$testPassCount = 0;
$testFailCount = 0;

function assertCondition($condition, $message) {
    global $testPassCount, $testFailCount;
    if ($condition) {
        echo " [PASS] " . $message . "\n";
        $testPassCount++;
    } else {
        echo " [FAIL] " . $message . "\n";
        $testFailCount++;
    }
}

echo "\n=================================================================\n";
echo "  TDD TEST: HEADER CART MODAL & MINIMAL SEARCH ANIMATION          \n";
echo "=================================================================\n\n";

$themeDir = dirname(__DIR__);
$cartModalFile = $themeDir . '/template-parts/header/cart-modal.php';
$siteHeaderFile = $themeDir . '/template-parts/header/site-header.php';
$searchHandlerFile = $themeDir . '/inc/Ajax/SearchHandler.php';
$mainJsFile = $themeDir . '/assets/js/main.js';

// 1. Cart Modal template part exists
assertCondition(
    file_exists($cartModalFile),
    'Step 1: cart-modal.php template part exists in template-parts/header/'
);

$siteHeaderContent = file_get_contents($siteHeaderFile);
assertCondition(
    strpos($siteHeaderContent, 'template-parts/header/cart-modal') !== false || strpos($siteHeaderContent, 'data-cart-modal="true"') !== false,
    'Step 2: site-header.php includes cart-modal template part'
);

// 3. Search loading animation in site-header.php
assertCondition(
    strpos($siteHeaderContent, 'data-search-progress-bar="true"') !== false,
    'Step 3a: site-header.php has modern search progress bar indicator (data-search-progress-bar="true")'
);
assertCondition(
    strpos($siteHeaderContent, 'data-search-spinner="true"') === false,
    'Step 3b: Old clunky spinner element (data-search-spinner) is removed'
);

// 4. SearchHandler.php requires at least 3 characters
$searchHandlerContent = file_get_contents($searchHandlerFile);
assertCondition(
    preg_match('/mb_strlen\s*\(\s*\$term\s*\)\s*<\s*3/', $searchHandlerContent) === 1,
    'Step 4: SearchHandler.php requires at least 3 characters (mb_strlen($term) < 3)'
);

// 5. main.js handles debounce (500ms), min 3 chars, and skeleton animation
$mainJsContent = file_get_contents($mainJsFile);
assertCondition(
    strpos($mainJsContent, '500') !== false && (strpos($mainJsContent, 'debounce') !== false || strpos($mainJsContent, 'searchTimer') !== false),
    'Step 5a: main.js implements 500ms debounce timer for live search'
);
assertCondition(
    preg_match('/\.length\s*(?:<|>=)\s*3/', $mainJsContent) === 1,
    'Step 5b: main.js enforces minimum 3 characters before initiating AJAX search'
);
assertCondition(
    strpos($mainJsContent, 'es_live_search') !== false,
    'Step 5c: main.js sends AJAX request with action es_live_search'
);
assertCondition(
    strpos($mainJsContent, 'renderSearchSkeletons') !== false || strpos($mainJsContent, 'animate-pulse') !== false,
    'Step 5d: main.js renders minimal skeleton loading placeholders during search'
);
assertCondition(
    strpos($mainJsContent, 'data-search-progress-bar') !== false,
    'Step 5e: main.js controls search progress bar during AJAX lifecycle'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$testPassCount} PASSED / {$testFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testFailCount > 0) {
    exit(1);
}
