<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * TDD Test Suite: Single Product Luminous Bento Sidebar (Template 3 + t2-spec-matrix + -20px width)
 */

$passCount = 0;
$failCount = 0;

function eseAssert(bool $cond, string $name): void {
    global $passCount, $failCount;
    if ($cond) {
        echo " [PASS] {$name}\n";
        $passCount++;
    } else {
        echo " [FAIL] {$name}\n";
        $failCount++;
    }
}

$rootDir = dirname(__DIR__);
$summaryFile = $rootDir . '/template-parts/product/summary.php';
$cssFile     = es_test_storefront_css();
$jsFile      = $rootDir . '/assets/js/single-product.js';

$summaryContent = file_exists($summaryFile) ? file_get_contents($summaryFile) : '';
$cssContent     = $cssFile;
$jsContent      = file_exists($jsFile) ? file_get_contents($jsFile) : '';

echo "=== Running Single Product Bento Sidebar Tests ===\n\n";

// 1. Two-card Bento architecture & 20px width reduction
eseAssert(
    str_contains($summaryContent, 'ese-pdp-bento-stack') &&
    str_contains($summaryContent, 'ese-pdp-bento-main') &&
    str_contains($summaryContent, 'ese-pdp-bento-dock'),
    'Summary uses two-card Bento structure (main + detached guarantee dock)'
);

eseAssert(
    str_contains($summaryContent, 'lg:w-full') &&
    str_contains($cssContent, '.es-prod-main-grid > .ese-pdp-bento-stack'),
    'Summary column aligns flush at full column width inside .es-prod-main-grid'
);

// 2. Spec matrix (t2-spec-matrix equivalent) in inquiry mode
eseAssert(
    str_contains($summaryContent, 'ese-pdp-spec-matrix') &&
    str_contains($summaryContent, 'ese-pdp-spec-cell') &&
    str_contains($summaryContent, 'تیراژ و پروژه‌ای') &&
    // FE-7 (2026-12-29): the standard cell now shows the product's own IP/certifications
    // (es_product_compliance) and is hidden when empty, instead of a fixed "IP67 · ISO 9001" claim.
    str_contains($summaryContent, 'es_product_compliance') &&
    str_contains($summaryContent, 'ستاد و فاکتور رسمی'),
    'Summary includes 3-cell technical spec matrix in inquiry mode (standard cell from product data)'
);

// 3. SKU copy button, discount badge via ShopManager, and unified split capsule
eseAssert(
    str_contains($summaryContent, 'ese-sku-copy-btn') &&
    str_contains($summaryContent, 'data-copy-sku'),
    'Summary includes interactive click-to-copy SKU button'
);

eseAssert(
    str_contains($summaryContent, 'ShopManager::getDiscountPercent'),
    'Summary reuses ShopManager::getDiscountPercent() for sale discount badge'
);

eseAssert(
    str_contains($summaryContent, 'ese-pdp-split-capsule'),
    'Summary includes unified split phone/cart utility capsule'
);

// 4. CSS rules for Bento, Spec Matrix, no <ins> underline, and reduced motion
eseAssert(
    str_contains($cssContent, '.ese-pdp-bento-main') &&
    str_contains($cssContent, '.ese-pdp-spec-matrix') &&
    str_contains($cssContent, '.ese-pdp-split-capsule') &&
    str_contains($cssContent, '.ese-pdp-bento-dock'),
    'woocommerce-custom.css defines Bento sidebar, spec matrix, split capsule, and dock styles'
);

eseAssert(
    preg_match('/\.ese-pdp-price-stage\s+ins\s*\{[^}]*text-decoration:\s*none/s', $cssContent) === 1,
    'woocommerce-custom.css explicitly removes underline from <ins> inside price stage'
);

// 5. JS handles click-to-copy SKU micro-interaction
eseAssert(
    str_contains($jsContent, 'ese-sku-copy-btn') &&
    str_contains($jsContent, 'is-copied') &&
    str_contains($jsContent, 'clipboard'),
    'single-product.js implements click-to-copy SKU interaction'
);

echo "\nTotal Passed: {$passCount}, Failed: {$failCount}\n";
exit($failCount === 0 ? 0 : 1);
