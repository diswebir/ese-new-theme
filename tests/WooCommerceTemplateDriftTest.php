<?php
/**
 * WooCommerce Template @version Drift & Hook Integrity Verification Suite.
 *
 * Compares all theme overrides in woocommerce/ against installed WooCommerce core
 * templates when present, and validates against the audited version baseline in CI.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$themeRoot  = dirname(__DIR__);
$themeWcDir = $themeRoot . '/woocommerce';
$wcCoreDir  = dirname($themeRoot, 2) . '/plugins/woocommerce/templates';

$expectedVersions = [
    'archive-product.php'                => '8.6.0',
    'cart/cart-empty.php'                => '7.0.1',
    'cart/cart.php'                      => '11.4.0',
    'checkout/form-checkout.php'         => '9.4.0',
    'global/quantity-input.php'          => '11.4.0',
    'myaccount/dashboard.php'            => '4.4.0',
    'myaccount/downloads.php'            => '7.8.0',
    'myaccount/form-edit-account.php'    => '11.0.0',
    'myaccount/form-edit-address.php'    => '9.3.0',
    'myaccount/form-login.php'           => '9.9.0',
    'myaccount/form-lost-password.php'   => '9.2.0',
    'myaccount/form-reset-password.php'  => '9.2.0',
    'myaccount/my-account.php'           => '3.5.0',
    'myaccount/my-address.php'           => '11.4.0',
    'myaccount/navigation.php'           => '9.3.0',
    'myaccount/orders.php'               => '9.5.0',
    'myaccount/view-order.php'           => '10.6.0',
    'order/order-details-customer.php'   => '8.7.0',
    'single-product.php'                 => '1.6.4',
];

$passed = 0;
$failed = 0;

$assertDrift = static function (bool $cond, string $gate, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$gate}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gate}: {$msg}\n";
    }
};

$hasCoreTemplates = is_dir($wcCoreDir);

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeWcDir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($themeWcDir) + 1));
    $src = file_get_contents($file->getPathname()) ?: '';
    preg_match('/@version\s+([0-9.]+)/', $src, $m);
    $themeVer = $m[1] ?? '';

    $expected = $expectedVersions[$rel] ?? '';
    $assertDrift(
        $themeVer !== '' && ($expected === '' || version_compare($themeVer, $expected, '>=')),
        'WC-VER-' . strtoupper(str_replace(['/', '.', '-'], '_', $rel)),
        "Override {$rel} @version ({$themeVer}) meets baseline ({$expected})"
    );

    if ($hasCoreTemplates && is_file($wcCoreDir . '/' . $rel)) {
        $coreSrc = file_get_contents($wcCoreDir . '/' . $rel) ?: '';
        preg_match('/@version\s+([0-9.]+)/', $coreSrc, $cm);
        $coreVer = $cm[1] ?? '';
        $assertDrift(
            $coreVer === '' || version_compare($themeVer, $coreVer, '>='),
            'WC-CORE-' . strtoupper(str_replace(['/', '.', '-'], '_', $rel)),
            "Override {$rel} ({$themeVer}) matches installed WooCommerce core ({$coreVer})"
        );
    }
}

$cartSrc = file_get_contents($themeWcDir . '/cart/cart.php') ?: '';
$assertDrift(
    str_contains($cartSrc, 'get_item_product_name')
    && str_contains($cartSrc, 'woocommerce_cart_item_name')
    && str_contains($cartSrc, 'woocommerce_cart_item_backorder_notification'),
    'WC-CART-113',
    'cart/cart.php includes WC 11.3.0 product name and backorder notification filters'
);

$editAccSrc = file_get_contents($themeWcDir . '/myaccount/form-edit-account.php') ?: '';
$assertDrift(
    str_contains($editAccSrc, 'woocommerce_edit_account_form_fields')
    && str_contains($editAccSrc, 'account_display_name_description')
    && str_contains($editAccSrc, 'save-account-details-nonce'),
    'WC-ACC-110',
    'myaccount/form-edit-account.php preserves WC 11.0.0 hooks, aria-describedby, and security nonces'
);

echo "\nSummary: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
