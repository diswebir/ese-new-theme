<?php
/**
 * Test Suite: Admin Options Top Header & Sticky Save Bar UI Enhancements
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

use ErfanSanat\Theme\Admin\ThemeOptions;

echo "\n=================================================================\n";
echo "  TEST: ADMIN OPTIONS TOP HEADER & STICKY SAVE BAR UI ENHANCE   \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

function assertGate(bool $cond, string $gateId, string $desc) {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo " [PASS] {$gateId}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$gateId}: {$desc}\n";
    }
}

// 1. Render ThemeOptions View
ob_start();
$themeOptionsInstance = new ThemeOptions();
$themeOptionsInstance->renderDashboardView();
$dashboardHtml = ob_get_clean();

// Check Top Header Markup
assertGate(
    str_contains($dashboardHtml, 'es-options-header__icon'),
    'GATE-UI-01',
    'Top header contains dedicated .es-options-header__icon wrapper for glassmorphic icon badge'
);

assertGate(
    str_contains($dashboardHtml, 'es-options-header__badge') || str_contains($dashboardHtml, 'نسخه'),
    'GATE-UI-02',
    'Top header contains corporate version badge next to title'
);

assertGate(
    str_contains($dashboardHtml, 'es-save-btn--header'),
    'GATE-UI-03',
    'Top header save button has .es-save-btn--header class for high-contrast white styling'
);

// Check Save Bar Markup
assertGate(
    str_contains($dashboardHtml, 'es-save-bar__shortcut') || str_contains($dashboardHtml, 'Ctrl + S'),
    'GATE-UI-04',
    'Save bar includes shortcut hint (Ctrl + S) for quick saving'
);

// Check CSS rules in admin-options.css
$cssPath = dirname(__DIR__) . '/assets/css/admin-options.css';
$css = file_get_contents($cssPath);

assertGate(
    (bool) preg_match('/\.es-options-header__icon\s*\{[^}]*background:\s*rgba\(/s', $css),
    'GATE-CSS-01',
    'admin-options.css defines glassmorphic background for .es-options-header__icon'
);

assertGate(
    (bool) preg_match('/\.es-save-btn--header\s*\{[^}]*background:\s*#ffffff/s', $css),
    'GATE-CSS-02',
    'admin-options.css defines high-contrast white background for .es-save-btn--header'
);

assertGate(
    (bool) preg_match('/\.es-save-bar\s*\{[^}]*backdrop-filter:\s*blur/s', $css),
    'GATE-CSS-03',
    'admin-options.css applies backdrop-filter blur for sticky save bar'
);

assertGate(
    (bool) preg_match('/\.es-save-bar__status\s*\{[^}]*border-radius:/s', $css),
    'GATE-CSS-04',
    'admin-options.css styles .es-save-bar__status as a modern status pill/chip'
);

assertGate(
    (bool) preg_match('/\.es-options-header__search\s+input\s*\{[^}]*height:\s*42px\s*!important/s', $css),
    'GATE-CSS-05',
    'admin-options.css defines explicit height: 42px !important on header search input'
);

assertGate(
    (bool) preg_match('/\.es-save-btn--header\s*\{[^}]*height:\s*42px\s*!important/s', $css),
    'GATE-CSS-06',
    'admin-options.css defines explicit height: 42px !important on header save button to match search input'
);

assertGate(
    (bool) preg_match('/\.es-save-btn--header\s*\{[^}]*border:\s*2px/s', $css),
    'GATE-CSS-07',
    'admin-options.css defines strong 2px border on header save button for distinct button affordance'
);

assertGate(
    (bool) preg_match('/\.es-save-btn\s*\{[^}]*height:\s*46px\s*!important/s', $css),
    'GATE-CSS-08',
    'admin-options.css defines explicit height: 46px !important on main save button'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";
exit($fail > 0 ? 1 : 0);
