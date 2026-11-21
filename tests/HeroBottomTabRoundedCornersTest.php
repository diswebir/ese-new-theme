<?php
/**
 * Test to verify bottom tab top corners are smooth & rounded on desktop and mobile.
 */

$templatePath = __DIR__ . '/../template-parts/home/section-hero.php';
$cssPath      = __DIR__ . '/../assets/css/woocommerce-custom.css';
$stylesPath   = __DIR__ . '/../assets/css/styles.css';

$templateContent = file_get_contents($templatePath);
$cssContent      = file_get_contents($cssPath);
$stylesContent   = file_get_contents($stylesPath);

$passed = 0;
$total = 4;

echo "--- RUNNING HERO BOTTOM TAB ROUNDED CORNERS TESTS ---\n";

// Test 1: Template contains compiled rounded classes for bottom tab
if (strpos($templateContent, 'rounded-t-[1.85rem]') !== false && strpos($templateContent, 'sm:rounded-t-[2.25rem]') !== false) {
    echo "PASS 1: Template uses compiled rounded-t-[1.85rem] and sm:rounded-t-[2.25rem] classes.\n";
    $passed++;
} else {
    echo "FAIL 1: Template does not have rounded-t-[1.85rem] or sm:rounded-t-[2.25rem].\n";
}

// Test 2: styles.css contains .rounded-t-\[1\.85rem\] and .sm\:rounded-t-\[2\.25rem\]
if (strpos($stylesContent, 'rounded-t-\[1\.85rem\]') !== false && strpos($stylesContent, 'sm\:rounded-t-\[2\.25rem\]') !== false) {
    echo "PASS 2: styles.css contains compiled definitions for rounded-t-[1.85rem] and sm:rounded-t-[2.25rem].\n";
    $passed++;
} else {
    echo "FAIL 2: styles.css missing compiled classes.\n";
}

// Test 3: woocommerce-custom.css has explicit desktop fallback rule for data-home1-bottom-tab
if (strpos($cssContent, '[data-home1-bottom-tab="true"]') !== false &&
    strpos($cssContent, 'border-top-left-radius: 2.25rem !important;') !== false &&
    strpos($cssContent, 'border-top-right-radius: 2.25rem !important;') !== false) {
    echo "PASS 3: woocommerce-custom.css explicitly enforces 2.25rem rounded corners on desktop with !important.\n";
    $passed++;
} else {
    echo "FAIL 3: woocommerce-custom.css missing desktop 2.25rem enforcement.\n";
}

// Test 4: woocommerce-custom.css has mobile rule (1.25rem)
if (strpos($cssContent, 'max-width: 639.98px') !== false &&
    strpos($cssContent, 'border-top-left-radius: 1.25rem !important;') !== false) {
    echo "PASS 4: woocommerce-custom.css preserves responsive mobile rounding (1.25rem).\n";
    $passed++;
} else {
    echo "FAIL 4: woocommerce-custom.css missing mobile 1.25rem rounding.\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
