<?php
/**
 * Test Suite for 404 Not Found Page UI & Animation
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  TEST: 404 NOT FOUND PAGE MODERN UI & ANIMATION                 \n";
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

$file404 = dirname(__DIR__) . '/404.php';

// 1. File exists
$check(file_exists($file404), 'GATE-1', '404.php exists');

$content = file_get_contents($file404);

// 2. Syntax check
exec('php -l ' . escapeshellarg($file404), $lintOutput, $lintCode);
$check($lintCode === 0, 'GATE-2', '404.php has valid PHP syntax');

// 3. Status indicator / Pill badge for tech/engineering context
$check(
    str_contains($content, 'ese-status-badge') && (str_contains($content, '۴۰۴') && str_contains($content, 'مدار')),
    'GATE-3',
    'Contains status indicator pill (خارج از مدار / سیگنال ۴۰۴)'
);

// 4. Animated element & keyframe styles for smooth float / pulse (externalized to page-404.css)
$css404 = file_exists(__DIR__ . '/../assets/css/page-404.css') ? (file_get_contents(__DIR__ . '/../assets/css/page-404.css') ?: '') : '';
$check(
    str_contains($content, 'ese-404-hero') && str_contains($css404, '@keyframes eseFloatSlow') && !str_contains($content, '<style'),
    'GATE-4',
    'Contains dedicated animation styling for 404 visual centerpiece in external page-404.css'
);

// 5. Verify the recovery search works without JavaScript
$check(
    str_contains($content, 'role="search"') && str_contains($content, 'method="get"') && str_contains($content, 'name="s"'),
    'GATE-5',
    '404 provides a native GET search form'
);

// 6. Action buttons (Home + Catalog)
$check(
    str_contains($content, 'بازگشت به صفحه اصلی') && (str_contains($content, 'فروشگاه') || str_contains($content, 'محصولات')),
    'GATE-6',
    'Contains action buttons for Home and Products'
);

// 7. Quick navigation tags / pills
$check(
    str_contains($content, 'ese-quick-links') && str_contains($content, 'پروژه‌ها') && str_contains($content, 'پشتیبانی'),
    'GATE-7',
    'Contains quick navigation pills for common destinations'
);

// 8. Live execution test (buffer without fatal errors)
ob_start();
// Define simulate 404 query
global $wp_query;
$wp_query->is_404 = true;
try {
    include $file404;
    $output = ob_get_clean();
    $check(
        !empty($output) && str_contains($output, 'ese-404-hero') && str_contains($output, 'id="main-content"'),
        'GATE-8',
        '404.php executes cleanly with get_header and get_footer without fatal errors'
    );
} catch (\Throwable $e) {
    ob_end_clean();
    $check(false, 'GATE-8', 'Execution error: ' . $e->getMessage());
}

// 9. Dynamic fixed-header & topbar clearance (prevents 404 and pages from sliding under fixed header)
$themeSrc     = file_get_contents(dirname(__DIR__) . '/inc/Core/Theme.php') ?: '';
$themeCssSrc  = file_get_contents(dirname(__DIR__) . '/assets/css/src/custom-theme.css') ?: '';
$mainJsSrc    = file_get_contents(dirname(__DIR__) . '/assets/js/main.js') ?: '';
$check(
    str_contains($themeSrc, 'es-fixed-header-active')
    && str_contains($themeSrc, 'es-topbar-active')
    && str_contains($themeCssSrc, '--es-topbar-height')
    && str_contains($themeCssSrc, 'body.error404.es-fixed-header-active #main-content')
    && str_contains($mainJsSrc, '--es-header-height'),
    'GATE-9',
    'Dynamic fixed-header & topbar CSS custom properties keep #main-content and 404 page clear of fixed header'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
