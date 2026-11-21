<?php
/**
 * Test: Single Product Container Width Verification.
 *
 * Verifies that all major sections in single-product page adhere to
 * the 1300px container width (matching header, footer, and breadcrumb banner)
 * rather than being constrained to max-w-6xl (1152px).
 */

$singleProductFile = __DIR__ . '/../woocommerce/single-product.php';
$faqFile           = __DIR__ . '/../template-parts/product/faq.php';

$singleContent = file_exists($singleProductFile) ? file_get_contents($singleProductFile) : '';
$faqContent    = file_exists($faqFile) ? file_get_contents($faqFile) : '';

$passed = 0;
$total = 6;

echo "--- RUNNING SINGLE PRODUCT CONTAINER WIDTH TESTS (1300px) ---\n";

// Test 1: Section 1 Hero Banner & Breadcrumbs uses 1300px container
if (preg_match('/<!-- Section 1.*?max-w-(?:\[1300px\]|7xl)/s', $singleContent)) {
    echo "PASS 1: Section 1 (Hero & Breadcrumbs) uses 1300px container.\n";
    $passed++;
} else {
    echo "FAIL 1: Section 1 does not use 1300px container.\n";
}

// Test 2: Section 2 Product Presentation (Gallery & Summary) uses 1300px container and NOT max-w-6xl
if (preg_match('/<!-- Section 2: Product Presentation.*?<section[^>]*class="[^"]*max-w-(?:\[1300px\]|7xl)[^"]*"/s', $singleContent) &&
    !preg_match('/<!-- Section 2: Product Presentation.*?<section[^>]*class="[^"]*max-w-6xl[^"]*"/s', $singleContent)) {
    echo "PASS 2: Section 2 (Gallery & Summary) uses 1300px container without max-w-6xl restriction.\n";
    $passed++;
} else {
    echo "FAIL 2: Section 2 still constrained to max-w-6xl instead of 1300px.\n";
}

// Test 3: Section 3 Product Details & Specifications Tabs uses 1300px container and NOT max-w-6xl
if (preg_match('/<!-- Section 3: Product Details.*?<section[^>]*id="product-details"[^>]*class="[^"]*max-w-(?:\[1300px\]|7xl)[^"]*"/s', $singleContent) &&
    !preg_match('/<!-- Section 3: Product Details.*?<section[^>]*id="product-details"[^>]*class="[^"]*max-w-6xl[^"]*"/s', $singleContent)) {
    echo "PASS 3: Section 3 (Tabs) uses 1300px container without max-w-6xl restriction.\n";
    $passed++;
} else {
    echo "FAIL 3: Section 3 still constrained to max-w-6xl instead of 1300px.\n";
}

// Test 4: Section 4 Related Projects uses 1300px container and NOT max-w-6xl
if (preg_match('/<!-- Section 4: Related Projects.*?<section[^>]*class="[^"]*max-w-(?:\[1300px\]|7xl)[^"]*"/s', $singleContent) &&
    !preg_match('/<!-- Section 4: Related Projects.*?<section[^>]*class="[^"]*max-w-6xl[^"]*"/s', $singleContent)) {
    echo "PASS 4: Section 4 (Related Projects) uses 1300px container without max-w-6xl restriction.\n";
    $passed++;
} else {
    echo "FAIL 4: Section 4 still constrained to max-w-6xl instead of 1300px.\n";
}

// Test 5: Section 5 FAQ Accordion uses 1300px container and NOT max-w-6xl
if (preg_match('/<section[^>]*class="[^"]*max-w-(?:\[1300px\]|7xl)[^"]*"/s', $faqContent) &&
    !preg_match('/<section[^>]*class="[^"]*max-w-6xl[^"]*"/s', $faqContent)) {
    echo "PASS 5: Section 5 (FAQ) uses 1300px container without max-w-6xl restriction.\n";
    $passed++;
} else {
    echo "FAIL 5: Section 5 FAQ still constrained to max-w-6xl instead of 1300px.\n";
}

// Test 6: Section 6 Related Products uses 1300px container and NOT max-w-6xl
if (preg_match('/<!-- Section 6: Related Products.*?<div[^>]*class="[^"]*max-w-(?:\[1300px\]|7xl)[^"]*"/s', $singleContent) &&
    !preg_match('/<!-- Section 6: Related Products.*?<div[^>]*class="[^"]*max-w-6xl[^"]*"/s', $singleContent)) {
    echo "PASS 6: Section 6 (Related Products) uses 1300px container without max-w-6xl restriction.\n";
    $passed++;
} else {
    echo "FAIL 6: Section 6 still constrained to max-w-6xl instead of 1300px.\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
