<?php
/**
 * Test Runner for Task 6.3: تطبیق استایل‌های سبد خرید، تسویه حساب و حساب کاربری با پوسته استاتیک
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-06 task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

$cartFile      = $themeDir . '/woocommerce/cart/cart.php';
$cartEmptyFile = $themeDir . '/woocommerce/cart/cart-empty.php';
$checkoutFile  = $themeDir . '/woocommerce/checkout/form-checkout.php';
$myAccountFile = $themeDir . '/woocommerce/myaccount/my-account.php';

$requiredFiles = [$cartFile, $cartEmptyFile, $checkoutFile, $myAccountFile];

// Check 1: استایل‌دهی کامل برگه سبد خرید cart.php و cart-empty.php
echo "- Checking condition 1 (Cart files existence, syntax and static mirror classes)... ";
$missing = [];
$syntaxErrors = [];

foreach ($requiredFiles as $f) {
    if (!file_exists($f)) {
        $missing[] = basename($f);
    } else {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = basename($f) . ": {$out}";
        }
    }
}

if (!empty($missing)) {
    $passed = false;
    $errors[] = "Missing files: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} else {
    // Check cart content
    $cartContent = file_get_contents($cartFile);
    $hasCartTable = str_contains($cartContent, 'woocommerce-cart-form') || str_contains($cartContent, 'cart_item');
    $hasTailwind  = str_contains($cartContent, 'rounded-') && str_contains($cartContent, 'emerald');
    if ($hasCartTable && $hasTailwind) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Cart template is missing cart table or Tailwind styling.";
        echo "FAIL\n";
    }
}

// Check 2: استایل‌دهی فرم تسویه حساب checkout.php منطبق بر checkout.html
echo "- Checking condition 2 (Checkout form styling and structure)... ";
if (file_exists($checkoutFile)) {
    $checkoutContent = file_get_contents($checkoutFile);
    $hasForm = str_contains($checkoutContent, 'checkout') && str_contains($checkoutContent, 'customer_details');
    $hasTailwind = str_contains($checkoutContent, 'rounded-') && str_contains($checkoutContent, 'emerald');
    if ($hasForm && $hasTailwind) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Checkout template missing customer_details or Tailwind classes.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Checkout template file missing.";
    echo "FAIL\n";
}

// Check 3: ادغام بدون نقص با افزونه‌های voorodak (ورودک) و fl-panel در حساب کاربری
echo "- Checking condition 3 (My Account compatibility hooks for voorodak and fl-panel)... ";
if (file_exists($myAccountFile)) {
    $accountContent = file_get_contents($myAccountFile);
    $hasNav     = str_contains($accountContent, 'woocommerce_account_navigation');
    $hasContent = str_contains($accountContent, 'woocommerce_account_content');
    if ($hasNav && $hasContent) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "My Account template missing woocommerce_account_navigation or woocommerce_account_content hooks.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "My Account template file missing.";
    echo "FAIL\n";
}

// Check 4: تضمین عملکرد صحیح هوک‌های استاندارد پرداخت و درگاه بانکی
echo "- Checking condition 4 (Payment gateways and standard hooks in checkout)... ";
if (file_exists($checkoutFile)) {
    $checkoutContent = file_get_contents($checkoutFile);
    $hasPaymentHook = str_contains($checkoutContent, 'woocommerce_checkout_payment') || str_contains($checkoutContent, 'woocommerce_checkout_order_review');
    $hasBeforeAfter = str_contains($checkoutContent, 'woocommerce_before_checkout_form') || str_contains($checkoutContent, 'woocommerce_after_checkout_form');
    if ($hasPaymentHook && $hasBeforeAfter) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Checkout template missing woocommerce_checkout_payment/order_review or before/after checkout hooks.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Checkout template missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-03 in Phase 6!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
