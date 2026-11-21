<?php
/**
 * Test: Product FAQ Answer Box Styling
 *
 * Verifies that:
 * 1. template-parts/product/faq.php has removed the border from the FAQ answer container.
 * 2. An explicit class (.es-faq-ans-box) is applied to the answer card.
 * 3. assets/css/woocommerce-custom.css explicitly enforces border: none and distinctive background tint.
 */

$templatePath = dirname(__DIR__) . '/template-parts/product/faq.php';
$cssPath      = dirname(__DIR__) . '/assets/css/woocommerce-custom.css';

$templateContent = file_get_contents($templatePath);
$cssContent      = file_get_contents($cssPath);

$passed = 0;
$total = 4;

echo "--- RUNNING PRODUCT FAQ ANSWER BOX STYLING TESTS ---\n";

// Test 1: Border removed from template
$hasOldBorder = str_contains($templateContent, 'border border-emerald-100/60') ||
                preg_match('/es-faq-ans[^>]+border /', $templateContent);
if (!$hasOldBorder) {
    echo "PASS 1: Old border (border border-emerald-100/60) removed from template.\n";
    $passed++;
} else {
    echo "FAIL 1: Old border is still present in template-parts/product/faq.php.\n";
}

// Test 2: es-faq-ans-box class added
if (str_contains($templateContent, 'es-faq-ans-box')) {
    echo "PASS 2: Class 'es-faq-ans-box' is applied to FAQ answer wrapper.\n";
    $passed++;
} else {
    echo "FAIL 2: Class 'es-faq-ans-box' not found in template-parts/product/faq.php.\n";
}

// Test 3: CSS defines border: none for .es-faq-ans-box
if (preg_match('/\.es-faq-ans-box\s*\{[^}]*border\s*:\s*(none|0)/i', $cssContent)) {
    echo "PASS 3: CSS explicitly removes borders from .es-faq-ans-box.\n";
    $passed++;
} else {
    echo "FAIL 3: CSS does not define border: none for .es-faq-ans-box.\n";
}

// Test 4: CSS defines distinct background color for .es-faq-ans-box
if (preg_match('/\.es-faq-ans-box\s*\{[^}]*background(-color)?\s*:\s*([^;]+);/i', $cssContent)) {
    echo "PASS 4: CSS defines distinct background color for .es-faq-ans-box.\n";
    $passed++;
} else {
    echo "FAIL 4: CSS does not define background color for .es-faq-ans-box.\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
