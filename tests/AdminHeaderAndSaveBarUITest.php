<?php
/**
 * Test Suite: Admin Options Top Header & Sticky Save Bar UI Enhancements
 */

require_once __DIR__ . '/bootstrap.php';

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

// 1. Render ThemeOptions View as administrator
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}
ob_start();
$themeOptionsInstance = new ThemeOptions();
$themeOptionsInstance->renderDashboardView();
$dashboardHtml = ob_get_clean();

// Verify Top Header & Options Search are cleanly removed
assertGate(
    !str_contains($dashboardHtml, 'class="es-options-header"')
        && !str_contains($dashboardHtml, 'class="es-options-header__')
        && !str_contains($dashboardHtml, 'es-options-search-input'),
    'GATE-UI-01',
    'Legacy top .es-options-header and options search bar are completely removed from dashboard HTML'
);

assertGate(
    str_contains($dashboardHtml, 'es-panel-breadcrumb') && str_contains($dashboardHtml, 'es-save-bar'),
    'GATE-UI-02',
    'Dashboard renders clean compact .es-panel-breadcrumb and sticky .es-save-bar'
);

assertGate(
    str_contains($dashboardHtml, 'es-save-btn--footer'),
    'GATE-UI-03',
    'Sticky save bar renders .es-save-btn--footer button cleanly'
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
    !str_contains($css, '.es-options-header') && !str_contains($css, '.es-search-results-bar'),
    'GATE-CSS-01',
    'admin-options.css removes unused .es-options-header and .es-search-results-bar CSS rules'
);

assertGate(
    (bool) preg_match('/\.es-options-sidebar\s*\{[^}]*border-top-right-radius:\s*15px/s', $css)
        && (bool) preg_match('/\.es-options-main\s*\{[^}]*border-top-left-radius:\s*15px/s', $css),
    'GATE-CSS-02',
    'admin-options.css applies clean top rounded corners to .es-options-sidebar and .es-options-main'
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
    (bool) preg_match('/\.es-save-btn\s*\{[^}]*height:\s*46px\s*!important/s', $css),
    'GATE-CSS-05',
    'admin-options.css defines explicit height: 46px !important on main save button'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";
exit($fail > 0 ? 1 : 0);
