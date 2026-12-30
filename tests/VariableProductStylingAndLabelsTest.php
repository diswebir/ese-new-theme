<?php
/**
 * Test Variable Product Add To Cart Persian Labels and Filters.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

if (!function_exists('__')) {
    function __($text, $domain = 'default') { return $text; }
}
require_once __DIR__ . '/../inc/Core/Theme.php';

$theme = new \ErfanSanat\Theme\Core\Theme();

// 1. Test button text
$btnText = $theme->filterSingleAddToCartText();
if (!str_contains($btnText, 'افزودن به سبد خرید')) {
    echo "FAIL: Button text is not Persian: {$btnText}\n";
    exit(1);
}
echo "PASS: Button text is '{$btnText}'\n";

// 2. Test reset variations link
$rawLink = '<a class="reset_variations" href="#">Clear</a>';
$filteredLink = $theme->filterResetVariationsLink($rawLink);
if (!str_contains($filteredLink, 'پاک کردن گزینه‌ها')) {
    echo "FAIL: Reset link not translated: {$filteredLink}\n";
    exit(1);
}
echo "PASS: Reset link translated to: {$filteredLink}\n";

// 3. Test gettext translations
$t1 = $theme->translateWooCommerceStrings('Add to cart', 'Add to cart', 'woocommerce');
$t2 = $theme->translateWooCommerceStrings('Clear', 'Clear', 'woocommerce');
$t3 = $theme->translateWooCommerceStrings('Choose an option', 'Choose an option', 'woocommerce');

if ($t1 !== 'افزودن به سبد خرید' || $t2 !== 'پاک کردن گزینه‌ها' || $t3 !== 'انتخاب گزینه...') {
    echo "FAIL: Translation map failed: t1={$t1}, t2={$t2}, t3={$t3}\n";
    exit(1);
}
echo "PASS: Translations mapped correctly: '{$t1}', '{$t2}', '{$t3}'\n";

echo "SUCCESS: All Variable Product tests passed!\n";
exit(0);
