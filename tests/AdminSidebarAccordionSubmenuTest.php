<?php
/**
 * Test Suite: Admin Dashboard Sidebar Accordion Submenus (Phase 1 & Phase 2).
 *
 * Verifies:
 * - Phase 1: Visual sidebar grouping, removal of legacy .es-segmented-bar, collapsible accordion submenus,
 *   compact breadcrumb bar, mobile drawer trigger, and server-side ?tab=&subpanel= deep-linking.
 * - Phase 2: Sibling menu consolidation (header + menus_mega, sections_order + home_content)
 *   with 100% OptionsSchema & legacy URL backwards compatibility.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

$check = static function (string $gate, bool $cond, string $detail = '') use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo "  [PASS] {$gate}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$gate}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
};

echo "Running Admin Dashboard Sidebar Accordion Submenu Tests (Phase 1 & 2)...\n\n";

$schema = OptionsSchema::getSchema();

// 1. OptionsSchema preserves all 15 raw tab keys untouched
$check(
    'ACC-01: OptionsSchema keeps all 15 raw tab keys intact for full backwards compatibility',
    count($schema) === 15
        && isset($schema['header'], $schema['menus_mega'], $schema['sections_order'], $schema['home_content']),
    'Schema tab count=' . count($schema)
);

// 2. Phase 1 navigation structure (unconsolidated) preserves 15 items in 4 visual groups covering all 84 panels
$phase1Groups = ThemeOptions::getNavigationStructure($schema, [], false);
$p1ItemCount  = 0;
$p1ChildCount = 0;
foreach ($phase1Groups as $g) {
    $p1ItemCount += count($g['items']);
    foreach ($g['items'] as $it) {
        $p1ChildCount += count($it['children']);
    }
}
$totalSchemaPanels = 0;
foreach ($schema as $tabDef) {
    $totalSchemaPanels += count($tabDef['panels'] ?? []);
}
$check(
    'ACC-02: Phase 1 navigation structure maps all 15 tabs across 4 groups and covers every schema panel',
    count($phase1Groups) === 4 && $p1ItemCount === 15 && $p1ChildCount === $totalSchemaPanels,
    "groups=" . count($phase1Groups) . " items={$p1ItemCount} children={$p1ChildCount} schemaPanels={$totalSchemaPanels}"
);

// 3. Phase 2 consolidated navigation structure merges header+menus_mega and sections_order+home_content into 13 items
$phase2Groups   = ThemeOptions::getNavigationStructure($schema, [], true);
$p2ItemCount    = 0;
$p2ChildCount   = 0;
$headerNavItem  = null;
$homeNavItem    = null;
foreach ($phase2Groups as $g) {
    $p2ItemCount += count($g['items']);
    foreach ($g['items'] as $it) {
        $p2ChildCount += count($it['children']);
        if ($it['nav_id'] === 'header') {
            $headerNavItem = $it;
        }
        if ($it['nav_id'] === 'home_content') {
            $homeNavItem = $it;
        }
    }
}
$check(
    'ACC-03: Phase 2 consolidated structure has 4 groups, 13 top-level menus, and covers all 84 panels',
    count($phase2Groups) === 4 && $p2ItemCount === 13 && $p2ChildCount === $totalSchemaPanels,
    "groups=" . count($phase2Groups) . " items={$p2ItemCount} children={$p2ChildCount}"
);

$check(
    'ACC-04: Phase 2 merges header (6) + menus_mega (4) into 10-child header nav item with subgroups',
    $headerNavItem !== null
        && $headerNavItem['tabs'] === ['header', 'menus_mega']
        && count($headerNavItem['children']) === 10
        && ($headerNavItem['children'][0]['subgroup'] ?? '') !== ''
        && ($headerNavItem['children'][6]['subgroup'] ?? '') !== '',
    'Header merged item mismatch'
);

$check(
    'ACC-05: Phase 2 merges sections_order (3) + home_content (15) into 18-child homepage nav item',
    $homeNavItem !== null
        && $homeNavItem['tabs'] === ['sections_order', 'home_content']
        && count($homeNavItem['children']) === 18
        && ($homeNavItem['children'][0]['tab'] ?? '') === 'sections_order'
        && ($homeNavItem['children'][1]['tab'] ?? '') === 'sections_order'
        && ($homeNavItem['children'][2]['tab'] ?? '') === 'sections_order'
        && ($homeNavItem['children'][3]['tab'] ?? '') === 'home_content',
    'Homepage merged item mismatch'
);

// Ensure administrator user for rendering dashboard view
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}

$themeOptions = new ThemeOptions();

// 4. Default render: no .es-segmented-bar, has accordion markup, breadcrumb, mobile toggle, search bar, hidden subpanel input
$prevTab = $_GET['tab'] ?? null;
$prevSub = $_GET['subpanel'] ?? null;
unset($_GET['tab'], $_GET['subpanel']);
ob_start();
$themeOptions->renderDashboardView();
$defaultHtml = (string) ob_get_clean();

$defaultUiHtml = preg_replace('/<div id="es-updater-notes-wrap"[^>]*>.*?<\/div>\s*<\/div>/s', '', $defaultHtml) ?? $defaultHtml;

$check(
    'ACC-06: Rendered HTML eliminates legacy .es-segmented-bar and .es-pill-btn completely',
    !str_contains($defaultUiHtml, 'es-segmented-bar') && !str_contains($defaultUiHtml, 'es-pill-btn'),
    'Legacy horizontal segmented bar markup still present'
);

$check(
    'ACC-07: Rendered HTML includes grouped accordion sidebar, breadcrumb, mobile toggle, and subpanel input, with options header and search removed',
    str_contains($defaultUiHtml, 'es-nav-group-label')
        && str_contains($defaultUiHtml, 'es-options-submenu-wrap')
        && str_contains($defaultUiHtml, 'es-options-submenu__divider')
        && str_contains($defaultUiHtml, 'id="es-panel-breadcrumb"')
        && str_contains($defaultUiHtml, 'id="es-mobile-nav-toggle"')
        && str_contains($defaultUiHtml, 'id="es-active-subpanel-input"')
        && !str_contains($defaultUiHtml, 'class="es-options-header"')
        && !str_contains($defaultUiHtml, 'es-options-search-input')
        && !str_contains($defaultUiHtml, 'id="es-search-results-bar"'),
    'Missing required accordion/breadcrumb/mobile DOM elements or obsolete header/search still rendered'
);

// 5. Legacy deep-link ?tab=menus_mega opens merged header nav item and activates menu_locations
$_GET['tab']      = 'menus_mega';
$_GET['subpanel'] = 'mega_appearance';
ob_start();
$themeOptions->renderDashboardView();
$menusHtml = (string) ob_get_clean();

$headerNavOpen = (bool) preg_match('/<li[^>]*class="[^"]*es-options-nav-item[^"]*is-active[^"]*is-open[^"]*"[^>]*data-nav="header"[^>]*>/s', $menusHtml);
$megaSubActive = (bool) preg_match('/<button[^>]*class="[^"]*es-options-subtab-link[^"]*is-active[^"]*"[^>]*data-tab="menus_mega"[^>]*data-subpanel="mega_appearance"[^>]*>/s', $menusHtml);
$megaPanelActive = (bool) preg_match('/<div[^>]*id="panel-menus_mega-mega_appearance"[^>]*class="[^"]*es-subpanel[^"]*is-active[^"]*"[^>]*>/s', $menusHtml);
$check(
    'ACC-08: Deep-link ?tab=menus_mega&subpanel=mega_appearance opens merged header accordion and activates exact subpanel',
    $headerNavOpen && $megaSubActive && $megaPanelActive,
    "headerOpen=" . ($headerNavOpen ? 'Y' : 'N') . " subBtn=" . ($megaSubActive ? 'Y' : 'N') . " panel=" . ($megaPanelActive ? 'Y' : 'N')
);

// 6. Legacy deep-link ?tab=sections_order opens merged home_content nav item
$_GET['tab'] = 'sections_order';
unset($_GET['subpanel']);
ob_start();
$themeOptions->renderDashboardView();
$sectionsOrderHtml = (string) ob_get_clean();

$homeNavOpen = (bool) preg_match('/<li[^>]*class="[^"]*es-options-nav-item[^"]*is-active[^"]*is-open[^"]*"[^>]*data-nav="home_content"[^>]*>/s', $sectionsOrderHtml);
$orderPaneActive = (bool) preg_match('/<div[^>]*class="es-tab-pane is-active"[^>]*id="es-tab-sections_order"[^>]*>/s', $sectionsOrderHtml);
$check(
    'ACC-09: Legacy deep-link ?tab=sections_order opens merged homepage accordion and shows sections_order pane',
    $homeNavOpen && $orderPaneActive,
    "homeOpen=" . ($homeNavOpen ? 'Y' : 'N') . " paneActive=" . ($orderPaneActive ? 'Y' : 'N')
);

// 7. Deep-link ?tab=more_settings&subpanel=panel-bug-fixer activates exact custom subpanel server-side
$_GET['tab']      = 'more_settings';
$_GET['subpanel'] = 'panel-bug-fixer';
ob_start();
$themeOptions->renderDashboardView();
$moreSubHtml = (string) ob_get_clean();

$bugFixerActive = (bool) preg_match('/<div[^>]*id="panel-more_settings-panel-bug-fixer"[^>]*class="[^"]*es-subpanel[^"]*is-active[^"]*"[^>]*>/s', $moreSubHtml);
$backupHidden   = (bool) preg_match('/<div[^>]*id="panel-more_settings-panel-backup-restore"[^>]*class="[^"]*es-subpanel[^"]*is-hidden[^"]*"[^>]*>/s', $moreSubHtml);
$check(
    'ACC-10: Deep-link ?tab=more_settings&subpanel=panel-bug-fixer renders exact active more_settings subpanel',
    $bugFixerActive && $backupHidden,
    "bugFixerActive=" . ($bugFixerActive ? 'Y' : 'N') . " backupHidden=" . ($backupHidden ? 'Y' : 'N')
);

// Restore $_GET
if ($prevTab === null) {
    unset($_GET['tab']);
} else {
    $_GET['tab'] = $prevTab;
}
if ($prevSub === null) {
    unset($_GET['subpanel']);
} else {
    $_GET['subpanel'] = $prevSub;
}

// 8. CSS & JS verification for smooth grid accordion, mobile drawer, breadcrumb, and live counts
$css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/admin-options.css');
$js  = (string) file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js');

$check(
    'ACC-11: admin-options.css defines smooth grid-template-rows accordion, breadcrumb, and responsive mobile drawer styles',
    str_contains($css, 'grid-template-rows: 0fr')
        && str_contains($css, 'grid-template-rows: 1fr')
        && str_contains($css, '.es-panel-breadcrumb')
        && str_contains($css, '.es-options-sidebar.is-mobile-open'),
    'Missing required CSS rules'
);

$check(
    'ACC-12: admin-options.js implements activateSection, accordion collapse, updateNavCounts, breadcrumb sync, scrollNavItemIntoView, and mobile drawer toggle',
    str_contains($js, 'function activateSection(')
        && str_contains($js, 'function collapseOtherNavItems(')
        && str_contains($js, 'function updateNavCounts(')
        && str_contains($js, 'function updateBreadcrumb(')
        && str_contains($js, 'function scrollNavItemIntoView(')
        && str_contains($js, '#es-mobile-nav-toggle')
        && str_contains($js, '.es-breadcrumb-step-btn'),
    'Missing required JS navigation functions'
);

// 9. Refined sidebar polish: concise labels without noisy parentheticals, icon badges, step chips, and non-overlapping sticky nav
$hasConciseHeaderLabel = str_contains($menusHtml, '<span class="es-options-subtab-link__text">ابعاد، رفتار و ظاهر هدر</span>');
$keepsFullPanelHeader  = str_contains($menusHtml, '<h3 class="es-panel__title">ابعاد، رفتار و ظاهر هدر (Layout &amp; Behavior)</h3>');
$check(
    'ACC-13: Rendered sidebar includes icon badges, step chips, trailing arrows, and concise labels while preserving full panel headings',
    str_contains($defaultHtml, 'es-options-tab-link__icon')
        && str_contains($defaultHtml, 'es-options-subtab-link__step')
        && str_contains($defaultHtml, 'es-options-subtab-link__arrow')
        && str_contains($defaultHtml, 'هیرو و اسلایدر اصلی')
        && $hasConciseHeaderLabel
        && $keepsFullPanelHeader,
    "concise=" . ($hasConciseHeaderLabel ? 'Y' : 'N') . " fullPanel=" . ($keepsFullPanelHeader ? 'Y' : 'N')
);

$check(
    'ACC-14: admin-options.css prevents sticky save bar overlap (.es-options-nav max-height) and uses crisp ::before indicators instead of curved border-right/inset shadows',
    str_contains($css, '.es-options-nav')
        && str_contains($css, 'calc(100vh - 130px)')
        && str_contains($css, '.es-options-tab-link::before')
        && str_contains($css, '.es-options-subtab-link::before')
        && !str_contains($css, 'inset -2px 0 0 #047857'),
    'Missing sticky clearance or clean ::before indicator CSS'
);

$hoverSubHasMatchingBorder = (bool) preg_match('/\.es-options-subtab-link:hover\s*\{[^}]*box-shadow:\s*inset\s+0\s+0\s+0\s+1px\s+#a7f3d0/s', $css);
$hoverSubNoOuterShift     = !(bool) preg_match('/\.es-options-subtab-link:hover\s*\{[^}]*transform:\s*translateX/s', $css);
$activeSubHasMatchingBorder = (bool) preg_match('/\.es-options-subtab-link\.is-active\s*\{[^}]*box-shadow:\s*inset\s+0\s+0\s+0\s+1px\s+#a7f3d0/s', $css);
$check(
    'ACC-15: Submenu hover border matches active border (#a7f3d0) without shifting outer button past overflow bounds',
    $hoverSubHasMatchingBorder && $hoverSubNoOuterShift && $activeSubHasMatchingBorder,
    'hover=' . ($hoverSubHasMatchingBorder ? 'Y' : 'N') . ' noShift=' . ($hoverSubNoOuterShift ? 'Y' : 'N') . ' active=' . ($activeSubHasMatchingBorder ? 'Y' : 'N')
);

$breadcrumbHasLeftSvg = (bool) preg_match('/id="es-breadcrumb-sep"[^>]*>\s*<svg[^>]*><path d="m15 18-6-6 6-6"/s', $defaultHtml);
$check(
    'ACC-16: Breadcrumb separator renders an explicit left-pointing SVG chevron immune to RTL Bidi mirroring',
    $breadcrumbHasLeftSvg && !str_contains($defaultHtml, 'id="es-breadcrumb-sep" aria-hidden="true">‹'),
    'Breadcrumb separator missing explicit left-pointing SVG'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
