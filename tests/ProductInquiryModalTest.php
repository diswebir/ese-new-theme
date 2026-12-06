<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * TDD Test Suite: Single Product Gated 2-Step Inquiry Modal Flow.
 */

$passCount = 0;
$failCount = 0;

function eseInquiryAssert(bool $cond, string $name): void {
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
$summaryContent     = file_get_contents($rootDir . '/template-parts/product/summary.php') ?: '';
$modalFile          = $rootDir . '/template-parts/product/inquiry-modal.php';
$modalContent       = file_exists($modalFile) ? (file_get_contents($modalFile) ?: '') : '';
$singleContent      = file_get_contents($rootDir . '/woocommerce/single-product.php') ?: '';
$headerContent      = file_get_contents($rootDir . '/template-parts/header/site-header.php') ?: '';
$authModalContent   = file_get_contents($rootDir . '/template-parts/header/auth-modal.php') ?: '';
$formHandlerContent = file_get_contents($rootDir . '/inc/Forms/FormHandler.php') ?: '';
$subMgrContent      = file_get_contents($rootDir . '/inc/Admin/SubmissionsManager.php') ?: '';
$jsContent          = file_get_contents($rootDir . '/assets/js/single-product.js') ?: '';
$cssContent         = es_test_storefront_css() ?: '';

echo "=== Running Product Inquiry Modal Tests ===\n\n";

// 1. Summary CTA replaced tel: with gated button trigger
eseInquiryAssert(
    str_contains($summaryContent, 'data-ese-inquiry-trigger="true"') &&
    str_contains($summaryContent, 'data-logged-in=') &&
    str_contains($summaryContent, 'id="ese-prod-inquiry-btn"'),
    'Summary renders interactive inquiry trigger button with login state'
);

// 2. Guest auth modal availability & redirect preservation
eseInquiryAssert(
    str_contains($headerContent, 'is_product()') &&
    str_contains($headerContent, 'template-parts/header/auth-modal'),
    'Site header ensures auth-modal is rendered for guests on single product pages'
);

eseInquiryAssert(
    str_contains($authModalContent, 'REQUEST_URI'),
    'Auth modal preserves current page URL for redirect after login'
);

// 3. Dedicated 2-step Inquiry Modal template part included for logged-in users
eseInquiryAssert(
    file_exists($modalFile) &&
    str_contains($modalContent, 'id="ese-prod-inquiry-modal"') &&
    str_contains($modalContent, 'data-inquiry-step="1"') &&
    str_contains($modalContent, 'data-inquiry-step="2"') &&
    str_contains($modalContent, 'name="city"') &&
    str_contains($modalContent, 'name="page_url"') &&
    str_contains($modalContent, 'name="inquiry_type"'),
    '2-step inquiry modal exists with Step 1/Step 2 fields and source page URL'
);

eseInquiryAssert(
    str_contains($singleContent, 'template-parts/product/inquiry-modal'),
    'Single product template loads the 2-step inquiry modal partial'
);

// 4. JS orchestrates guest -> auth modal + sessionStorage resume & logged-in 2-step submit
eseInquiryAssert(
    str_contains($jsContent, 'ese_pending_inquiry_url') &&
    str_contains($jsContent, 'ese-auth-modal') &&
    str_contains($jsContent, 'ese-prod-inquiry-modal') &&
    str_contains($jsContent, 'es_submit_inquiry'),
    'single-product.js handles guest auth gate, post-login resume, 2-step flow, and AJAX submit'
);

// 5. Backend FormHandler + Admin SubmissionsManager store & show city + page_url
eseInquiryAssert(
    str_contains($formHandlerContent, "'product_modal'") &&
    str_contains($formHandlerContent, 'is_user_logged_in()') &&
    str_contains($formHandlerContent, '_es_city') &&
    str_contains($formHandlerContent, '_es_page_url'),
    'FormHandler enforces logged-in gate for product_modal and saves city & page_url'
);

eseInquiryAssert(
    str_contains($subMgrContent, '_es_city') &&
    str_contains($subMgrContent, '_es_page_url'),
    'SubmissionsManager renders city and clickable source page URL'
);

// 6. Custom CSS styles defined cleanly in woocommerce-custom.css
eseInquiryAssert(
    str_contains($cssContent, '.es-inquiry-modal') &&
    str_contains($cssContent, '.es-inquiry-stepper'),
    'woocommerce-custom.css defines modal and 2-step stepper styling'
);

echo "\nTotal Passed: {$passCount}, Failed: {$failCount}\n";
exit($failCount === 0 ? 0 : 1);
