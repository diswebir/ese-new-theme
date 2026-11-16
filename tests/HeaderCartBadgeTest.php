<?php
/**
 * Test Suite: Header Cart Button & Badge UI (BUG-HDR-01 to 04)
 */

$testHeaderCartPassCount = 0;
$testHeaderCartFailCount = 0;

function assertHeaderCart($condition, $message) {
    global $testHeaderCartPassCount, $testHeaderCartFailCount;
    if ($condition) {
        echo " [PASS] " . $message . "\n";
        $testHeaderCartPassCount++;
    } else {
        echo " [FAIL] " . $message . "\n";
        $testHeaderCartFailCount++;
    }
}

echo "\n=================================================================\n";
echo "  AUDIT: HEADER CART BUTTON & BADGE (BUG-HDR-01 to 04)           \n";
echo "=================================================================\n\n";

$headerFile = __DIR__ . '/../template-parts/header/site-header.php';
$content = file_get_contents($headerFile);

// Extract the desktop cart button
preg_match('/<button[^>]*data-cart-modal-open=\"true\"[^>]*aria-label=[^>]*>.*?<\/button>/s', $content, $matches);
$desktopCartBtn = $matches[0] ?? '';

// BUG-HDR-01: Desktop cart button is compact/square and does NOT have elongated xl:w-auto
assertHeaderCart(
    !empty($desktopCartBtn) && strpos($desktopCartBtn, 'xl:w-auto') === false && strpos($desktopCartBtn, 'xl:px-') === false,
    'BUG-HDR-01: Desktop cart button is compact/square and removed elongated xl:w-auto classes'
);

// BUG-HDR-02: Desktop cart button does NOT contain the text "سبد خرید"
assertHeaderCart(
    !empty($desktopCartBtn) && !preg_match('/<span[^>]*>[^<]*سبد خرید[^<]*<\/span>/u', $desktopCartBtn),
    'BUG-HDR-02: Desktop cart button has removed "سبد خرید" text, focusing solely on the icon'
);

// BUG-HDR-03: Cart badge is positioned as an absolute badge overlapping the corner on all viewports
assertHeaderCart(
    !empty($desktopCartBtn) &&
    strpos($desktopCartBtn, 'data-header-cart-badge="true"') !== false &&
    strpos($desktopCartBtn, 'xl:static') === false &&
    preg_match('/absolute\s+[^"\']*-(?:top|right)/', $desktopCartBtn) &&
    strpos($desktopCartBtn, 'ring-2') !== false,
    'BUG-HDR-03: Cart badge is positioned as a circular overlapping corner badge with ring on all screen sizes'
);

// BUG-HDR-04: Cart badge dynamically binds $cartCount with Persian digits support
assertHeaderCart(
    !empty($desktopCartBtn) &&
    strpos($desktopCartBtn, '$cartCount') !== false,
    'BUG-HDR-04: Cart badge outputs dynamic $cartCount instead of hardcoded number'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$testHeaderCartPassCount} PASSED / {$testHeaderCartFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testHeaderCartFailCount > 0) {
    exit(1);
}
