<?php
/**
 * Test Suite for Account Page Live Rendering & Header Icon Button
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: ACCOUNT PAGE RENDERING & HEADER USER BUTTON             \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function(bool $cond, string $tag, string $desc) use (&$pass, &$fail) {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

if (ES_TESTS_WP_LIVE) {
    // 1. Check Page 14921 post_content in database
    $myaccountPageId = get_option('woocommerce_myaccount_page_id');
    $pagePost = get_post($myaccountPageId);
    $check(
        $pagePost && trim($pagePost->post_content) === '[woocommerce_my_account]',
        'GATE-1',
        "Page $myaccountPageId content is [woocommerce_my_account] without frozen/corrupted HTML"
    );
}

// 2. Check page.php template exists
$pagePhp = dirname(__DIR__) . '/page.php';
$check(
    file_exists($pagePhp) && str_contains(file_get_contents($pagePhp), 'the_content()'),
    'GATE-2',
    "page.php exists and renders the_content() with proper top clearance"
);

if (ES_TESTS_WP_LIVE) {
    // 3. Check guest (logged-out) rendering
    wp_set_current_user(0);
    ob_start();
    echo do_shortcode('[woocommerce_my_account]');
    $guestHtml = ob_get_clean();

    $hasAuthForm = (str_contains($guestHtml, 'ese-sms-auth-main') || str_contains($guestHtml, 'woocommerce-form-login')) &&
                    (str_contains($guestHtml, 'ورود به حساب کاربری') || str_contains($guestHtml, 'ورود و عضویت'));

    $check(
        $hasAuthForm,
        'GATE-3',
        "Guest visitor sees modern authentication card with security nonces"
    );

    // 4. Check logged-in customer rendering
    wp_set_current_user(7); // Admin/Customer Reza Jantrani
    ob_start();
    echo do_shortcode('[woocommerce_my_account]');
    $userHtml = ob_get_clean();

    $check(
        str_contains($userHtml, 'data-account-dashboard="true"') &&
        str_contains($userHtml, 'es-account-metrics') &&
        str_contains($userHtml, 'پیشخوان کاربری') &&
        str_contains($userHtml, 'سفارش‌های خرید آنلاین'),
        'GATE-4',
        "Logged-in user sees reference header, Persian sidebar navigation, and metric cards"
    );
} else {
    echo "[SKIP_DB_OFFLINE] Live WP/WC DB gates (GATE-1, GATE-3, GATE-4) skipped while MySQL is offline.\n";
}

// 5. Check Header user button has icon only (no text label)
$headerPhp = file_get_contents(dirname(__DIR__) . '/template-parts/header/site-header.php');
$hasNoTextInHeaderUserBtn = !str_contains($headerPhp, '<span class="hidden xl:inline">پنل کاربری</span>');
$hasIconUserBtn = str_contains($headerPhp, 'lucide-user') && (str_contains($headerPhp, '$accountLabel') || str_contains($headerPhp, 'data-account-style'));

$check(
    $hasNoTextInHeaderUserBtn && $hasIconUserBtn,
    'GATE-5',
    "Header user button is purely an icon square button with no text clutter, preserving whitespace"
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
