<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * Test Suite: Single Product Attribute Dropdowns & Tactile Quantity Stepper UI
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
echo "  TDD TEST: SINGLE PRODUCT DROPDOWNS, QUANTITY STEPPER & ADMIN HEADER \n";
echo "=================================================================\n\n";

$themeDir = dirname(__DIR__);
$qtyTemplateFile = $themeDir . '/woocommerce/global/quantity-input.php';
$wooCssFile = es_test_storefront_css();
$singleProductJsFile = $themeDir . '/assets/js/single-product.js';
$mainJsFile = $themeDir . '/assets/js/main.js';
$themeOptionsFile = $themeDir . '/inc/Admin/ThemeOptions.php';
$adminCssFile = $themeDir . '/assets/css/admin-options.css';

$wooCssContent = $wooCssFile;
$singleProductJsContent = file_exists($singleProductJsFile) ? file_get_contents($singleProductJsFile) : '';
$mainJsContent = file_exists($mainJsFile) ? file_get_contents($mainJsFile) : '';
$themeOptionsContent = file_exists($themeOptionsFile) ? file_get_contents($themeOptionsFile) : '';
$adminCssContent = file_exists($adminCssFile) ? file_get_contents($adminCssFile) : '';

// 1. Quantity input template exists and contains stepper structure
$qtyTemplateExists = file_exists($qtyTemplateFile);
$qtyContent = $qtyTemplateExists ? file_get_contents($qtyTemplateFile) : '';

assertCondition(
    $qtyTemplateExists &&
    str_contains($qtyContent, 'ese-quantity-stepper') &&
    str_contains($qtyContent, 'ese-qty-minus') &&
    str_contains($qtyContent, 'ese-qty-plus'),
    'Step 1: woocommerce/global/quantity-input.php exists with ese-quantity-stepper, minus, and plus buttons'
);

// 2. Variable product select dropdowns use appearance: none with custom SVG chevron
assertCondition(
    preg_match('/table\.variations\s+td\.value\s+select\s*\{[^}]*appearance:\s*none\s*!important/s', $wooCssContent) === 1 &&
    str_contains($wooCssContent, 'data:image/svg+xml') &&
    str_contains($wooCssContent, 'table.variations th.label label'),
    'Step 2: woocommerce-custom.css styles variations select with appearance: none and custom SVG chevron'
);

// 3. Native number input spin buttons are hidden
assertCondition(
    str_contains($wooCssContent, '-webkit-inner-spin-button') &&
    str_contains($wooCssContent, '-webkit-outer-spin-button') &&
    str_contains($wooCssContent, 'ese-quantity-stepper'),
    'Step 3: woocommerce-custom.css hides default number spin buttons and styles .ese-quantity-stepper'
);

// 4. main.js handles plus and minus clicks globally (for PDP & /cart/) with bounds and events
assertCondition(
    str_contains($mainJsContent, 'ese-qty-plus') &&
    str_contains($mainJsContent, 'ese-qty-minus') &&
    str_contains($mainJsContent, 'trigger') &&
    str_contains($mainJsContent, 'change'),
    'Step 4: main.js implements shared quantity stepper increment/decrement logic'
);

// 5. Admin ThemeOptions has search icon placed AFTER input and eliminates "تیتراژها" typo
assertCondition(
    preg_match('/<div class="es-options-header__search">[\s\S]*?<input[^>]*id="es-options-search-input"[\s\S]*?>[\s\S]*?<span class="dashicons dashicons-search"><\/span>[\s\S]*?<\/div>/s', $themeOptionsContent) === 1 &&
    !str_contains($themeOptionsContent, 'تیتراژها'),
    'Step 5: ThemeOptions.php places dashicons-search after input and eliminates "تیتراژها" typo'
);

// 6. Admin CSS gives dashicons z-index: 2 and protects header save button with high specificity
assertCondition(
    preg_match('/\.es-options-header__search\s+\.dashicons\s*\{[^}]*z-index:\s*2/s', $adminCssContent) === 1 &&
    (
        preg_match('/#es-theme-options-wrap\s+\.es-save-btn--header\s*\{[^}]*background:\s*#ffffff/s', $adminCssContent) === 1 ||
        preg_match('/\.es-options-header\s+\.es-save-btn--header\s*\{[^}]*background:\s*#ffffff/s', $adminCssContent) === 1
    ),
    'Step 6: admin-options.css applies z-index: 2 to search icon and high-contrast specificity for header save button'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$testPassCount} PASSED / {$testFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testFailCount > 0) {
    exit(1);
}
