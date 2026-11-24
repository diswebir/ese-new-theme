<?php
/**
 * Test Suite for Dashboard Metric Cards Interactivity, Clean Hover, & Quick Actions Heading
 *
 * @package ErfanSanat\Theme\Tests
 */

require dirname(__DIR__, 4) . '/wp-load.php';

echo "\n=================================================================\n";
echo "  AUDIT: DASHBOARD METRIC INTERACTIVITY & CLEAN HOVER STYLING    \n";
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

$dashboardPath = dirname(__DIR__) . '/woocommerce/myaccount/dashboard.php';
$content = file_exists($dashboardPath) ? file_get_contents($dashboardPath) : '';
$wcCssPath = dirname(__DIR__) . '/assets/css/woocommerce-custom.css';
$wcCss = file_exists($wcCssPath) ? file_get_contents($wcCssPath) : '';

// 1. Metric card 1 (Orders) is a clickable link
$m1Clickable = (bool) preg_match('/<a[^>]+ordersUrl[^>]+>.*?سفارش‌های خرید آنلاین/su', $content);
$check(
    $m1Clickable,
    'GATE-1',
    "Metric Card 1 (سفارش‌های خرید آنلاین) is a clickable link (<a>) pointing to orders endpoint"
);

// 2. Metric card 2 (Inquiries RFQ) is a clickable tab jump button
$m2Clickable = (bool) preg_match('/<button[^>]+data-account-jump-tab="inquiries"[^>]*>.*?استعلام‌ها و پیش‌فاکتور/su', $content);
$check(
    $m2Clickable,
    'GATE-2',
    "Metric Card 2 (استعلام‌ها و پیش‌فاکتور) is an interactive tab jump button"
);

// 3. Metric card 3 (Warranty) is a clickable tab jump button
$m3Clickable = (bool) preg_match('/<button[^>]+data-account-jump-tab="warranty"[^>]*>.*?ضمانت‌نامه و سریال/su', $content);
$check(
    $m3Clickable,
    'GATE-3',
    "Metric Card 3 (ضمانت‌نامه و سریال) is an interactive tab jump button"
);

// 4. Metric card 4 (Shipping Destination) is a clickable link
$m4Clickable = (bool) preg_match('/<a[^>]+addressUrl[^>]+>.*?مقصد تحویل بار/su', $content);
$check(
    $m4Clickable,
    'GATE-4',
    "Metric Card 4 (مقصد تحویل بار) is a clickable link (<a>) pointing to edit-address endpoint"
);

// 5. Reference 4-step factory order tracker exists
$hasQuickAccessTitle = str_contains($content, 'رهگیری لحظه‌ای آخرین سفارش در کارخانه') && !str_contains($content, 'دسترسی‌های سریع مهندسی و بازرگانی');
$check(
    $hasQuickAccessTitle,
    'GATE-5',
    "Dashboard renders reference 4-step factory order tracker heading"
);

// 6. Elimination of uncompiled Tailwind classes (border-sky-100, border-teal-100, hover:bg-slate-900)
$hasNoBrokenClasses = !str_contains($content, 'border-sky-100') &&
                      !str_contains($content, 'border-teal-100') &&
                      !str_contains($content, 'hover:bg-slate-900') &&
                      str_contains($content, 'es-account-metrics');
$check(
    $hasNoBrokenClasses,
    'GATE-6',
    "Dashboard eliminates uncompiled Tailwind utility classes and uses .es-account-metrics"
);

// 7. Dedicated explicit CSS in woocommerce-custom.css for quick action cards
$hasDedicatedCss = str_contains($wcCss, '.es-quick-action-card') &&
                   str_contains($wcCss, '.es-quick-icon') &&
                   str_contains($wcCss, '.es-quick-action-card:hover');
$check(
    $hasDedicatedCss,
    'GATE-7',
    "assets/css/woocommerce-custom.css defines dedicated, cross-browser hover and icon styling for .es-quick-action-card"
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
