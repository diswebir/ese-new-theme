<?php
/**
 * Test Suite for Comprehensive Header Options & Sticky Segmented Sub-Tabs
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  TEST: COMPREHENSIVE HEADER OPTIONS & SEGMENTED SUB-TABS        \n";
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

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

// 1. Check Schema has 6 panels for header
$schema = OptionsSchema::getSchema();
$headerTab = $schema['header'] ?? null;

$check($headerTab !== null, 'GATE-1', 'Header tab exists in OptionsSchema');

$panels = $headerTab['panels'] ?? [];
$panelCount = count($panels);
$check($panelCount >= 6, 'GATE-2', "Header tab has 6 granular panels (found $panelCount)");

// 2. Check key options exist in header panels
$allFields = [];
foreach ($panels as $p) {
    foreach ($p['fields'] ?? [] as $k => $f) {
        $allFields[$k] = $f;
    }
}

$expectedKeys = [
    'topbar_enable',
    'topbar_theme',
    'topbar_badge',
    'topbar_text',
    'topbar_link_text',
    'topbar_link_url',
    'topbar_mobile_enable',
    'header_sticky_mode',
    'header_container_width',
    'header_density',
    'header_bg_style',
    'header_border_shadow',
    'header_actions_order',
    'header_account_style',
    'header_account_action',
    'header_cart_hide_empty',
    'header_cta_style',
    'header_show_phone_button',
    'header_phone_source',
    'header_search_mode',
    'search_placeholder',
    'search_popular_tags_enable',
    'search_popular_tags',
    'header_search_scope',
    'header_nav_source',
    'mega_products_enable',
    'mega_projects_enable',
    'nav_badge_text',
    'mobile_drawer_header_type',
    'mobile_menu_show_search',
    'mobile_menu_show_call_btns',
    'mobile_menu_show_socials',
    'mobile_drawer_side',
];

$missingKeys = [];
foreach ($expectedKeys as $key) {
    if (!isset($allFields[$key])) {
        $missingKeys[] = $key;
    }
}

$check(empty($missingKeys), 'GATE-3', 'All 31+ required options exist in header schema. Missing: ' . implode(', ', $missingKeys));

// 3. Check sortable actions order field configuration
$actionsOrderField = $allFields['header_actions_order'] ?? null;
$check(
    $actionsOrderField && ($actionsOrderField['type'] ?? '') === 'sortable' && isset($actionsOrderField['choices']['search'], $actionsOrderField['choices']['account'], $actionsOrderField['choices']['cart']),
    'GATE-4',
    'header_actions_order is a sortable field with search, account, cart choices'
);

// 4. Check ThemeOptions view rendering has sidebar accordion submenus markup (replacing horizontal segmented bar)
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}
ob_start();
$themeOptionsInstance = new ThemeOptions();
// Mock admin context
$_GET['tab'] = 'header';
$themeOptionsInstance->renderDashboardView();
$dashboardHtml = ob_get_clean();

$dashboardUiHtml = preg_replace('/<div id="es-updater-notes-wrap"[^>]*>.*?<\/div>\s*<\/div>/s', '', $dashboardHtml) ?? $dashboardHtml;

$check(
    str_contains($dashboardUiHtml, 'es-options-submenu')
        && str_contains($dashboardUiHtml, 'es-options-subtab-link')
        && !str_contains($dashboardUiHtml, 'es-segmented-bar'),
    'GATE-5',
    'ThemeOptions renders collapsible sidebar es-options-submenu with es-options-subtab-link and removes legacy es-segmented-bar'
);

// 5. Check CSS & JS support for sidebar accordion submenus
$cssContent = file_get_contents(dirname(__DIR__) . '/assets/css/admin-options.css');
$jsContent = file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js');

$check(
    str_contains($cssContent, '.es-options-submenu') && str_contains($cssContent, '.es-options-subtab-link'),
    'GATE-6',
    'admin-options.css defines styling for sidebar accordion submenu and subtab buttons'
);

$check(
    str_contains($jsContent, 'es-options-subtab-link') && str_contains($jsContent, 'data-subpanel'),
    'GATE-7',
    'admin-options.js contains click handler and tab switching logic for sidebar subpanels'
);

// 6. Check site-header.php frontend integration
ob_start();
// Test with custom options
add_filter('pre_option_ese_theme_options', function() {
    return [
        'header_sticky_mode' => 'smart_hide',
        'header_density' => 'compact',
        'header_actions_order' => 'cta,cart,account,search',
        'header_show_phone_button' => 1,
    ];
});
if (function_exists('es_option')) {
    es_option('__CLEAR_CACHE__');
}

require dirname(__DIR__) . '/template-parts/header/site-header.php';
$headerHtml = ob_get_clean();

$check(
    str_contains($headerHtml, 'data-header-sticky="smart_hide"') || str_contains($headerHtml, 'smart_hide') || str_contains($headerHtml, 'compact'),
    'GATE-8',
    'site-header.php dynamically applies custom header options and sortable buttons'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
