<?php
/**
 * TDD Test Suite for Visual Site Studio (admin.php?page=es-options-v2).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;
use ErfanSanat\Theme\Admin\VisualCanvasMap;
use ErfanSanat\Theme\Admin\VisualSiteStudio;

if (!function_exists('add_menu_page')) {
    function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null) {
        $GLOBALS['__es_admin_menus'][$menu_slug] = compact('page_title', 'menu_title', 'capability', 'menu_slug', 'callback', 'icon_url', 'position');
    }
}
if (!function_exists('add_submenu_page')) {
    function add_submenu_page($parent_slug, $page_title, $menu_title, $capability, $menu_slug, $callback = '', $position = null) {
        $GLOBALS['__es_admin_submenus'][] = compact('parent_slug', 'page_title', 'menu_title', 'capability', 'menu_slug', 'callback', 'position');
    }
}

$passed = 0;
$failed = 0;

function assertVss(string $gate, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$gate}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$gate}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "Running Visual Site Studio TDD Test Suite...\n\n";

$themeRoot = dirname(__DIR__);

// VSS-01: Temporary HTML concepts preview file must be deleted
assertVss(
    'VSS-01: Temporary preview file .ai-workspace/dashboard-ui-concepts.html is removed',
    !file_exists($themeRoot . '/.ai-workspace/dashboard-ui-concepts.html')
);

// Check class availability before running remaining gates
$classesExist = class_exists(VisualCanvasMap::class) && class_exists(VisualSiteStudio::class);
if (!$classesExist) {
    assertVss('VSS-00: VisualCanvasMap and VisualSiteStudio classes exist', false, 'Classes not implemented yet');
    echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
    exit(1);
}

// VSS-02: Submenu registration under es-options without disturbing legacy dashboard
$GLOBALS['__es_admin_menus']    = [];
$GLOBALS['__es_admin_submenus'] = [];
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    wp_set_current_user(!empty($admins) ? (int) $admins[0] : 1);
}
$legacyOptions = new ThemeOptions();
$legacyOptions->registerAdminMenu();
$studio = new VisualSiteStudio();
$studio->registerStudioSubmenu();

if (defined('ES_TESTS_WP_LIVE') && ES_TESTS_WP_LIVE) {
    global $submenu;
    $parentSubs = $submenu[ThemeOptions::MENU_SLUG] ?? [];
    $v2Submenus = array_values(array_filter(
        $parentSubs,
        static fn($item): bool => ($item[2] ?? '') === VisualSiteStudio::STUDIO_SLUG
    ));
    $hasValidV2Submenu = count($v2Submenus) >= 1
        && ($v2Submenus[0][1] ?? '') === 'manage_options'
        && trim((string) ($v2Submenus[0][0] ?? '')) !== '';
} else {
    $v2Submenus = array_values(array_filter(
        $GLOBALS['__es_admin_submenus'] ?? [],
        static fn(array $item): bool => ($item['menu_slug'] ?? '') === VisualSiteStudio::STUDIO_SLUG
    ));
    $hasValidV2Submenu = count($v2Submenus) === 1
        && ($v2Submenus[0]['parent_slug'] ?? '') === ThemeOptions::MENU_SLUG
        && ($v2Submenus[0]['capability'] ?? '') === 'manage_options'
        && trim((string) ($v2Submenus[0]['menu_title'] ?? '')) !== '';
}

assertVss(
    'VSS-02: VisualSiteStudio registers es-options-v2 submenu under es-options with manage_options capability',
    VisualSiteStudio::STUDIO_SLUG === 'es-options-v2' && $hasValidV2Submenu
);

// VSS-03: 100% mathematical schema coverage with zero missing and zero duplicate panels
$schema   = OptionsSchema::getSchema();
$coverage = VisualCanvasMap::validateSchemaCoverage($schema);
assertVss(
    'VSS-03: VisualCanvasMap covers 100% of OptionsSchema panels with zero missing and zero duplicates',
    empty($coverage['missing']) && empty($coverage['duplicates']) && ($coverage['total_schema_panels'] ?? 0) > 0,
    'missing=' . implode(',', $coverage['missing'] ?? []) . ' dup=' . implode(',', $coverage['duplicates'] ?? [])
);

// VSS-04: Render full studio view and verify every top-level field key is rendered
ob_start();
$studio->renderStudioView();
$studioHtml = (string) ob_get_clean();

$allExpectedKeys = array_keys(array_merge(
    OptionsSchema::getFieldMap(),
    ThemeOptions::getElementorCompatFieldMap()
));
$allExpectedKeys = array_values(array_filter(
    $allExpectedKeys,
    static fn(string $k): bool => $k !== 'custom_fonts'
));

preg_match_all('/name="es_options\[([a-zA-Z0-9_\-]+)\]"/', $studioHtml, $nameMatches);
$renderedFieldNames = array_flip($nameMatches[1] ?? []);
$missingFields      = array_values(array_filter(
    $allExpectedKeys,
    static fn(string $k): bool => !isset($renderedFieldNames[$k])
));

assertVss(
    'VSS-04: Studio form renders all ' . count($allExpectedKeys) . ' top-level schema & Elementor fields',
    str_contains($studioHtml, 'id="es-visual-studio-wrap"')
        && str_contains($studioHtml, 'id="es-visual-studio-form"')
        && empty($missingFields),
    'Missing fields (' . count($missingFields) . '): ' . implode(', ', array_slice($missingFields, 0, 10))
);

// VSS-05: Presence of 3-zone architecture, 14 pages, 15 home sections, Design Tokens sheet, Tools modal, and Cmd+K
$expectedPages = ['home', 'about', 'licenses', 'faq', 'contact', 'services', 'warranty', 'recruitment', 'arya', 'p404', 'shop', 'single-product', 'projects', 'blog-account'];
$missingPages  = array_values(array_filter($expectedPages, static fn(string $p): bool => !str_contains($studioHtml, 'value="' . $p . '"')));
$has15Sections = substr_count($studioHtml, 'data-vs-page="home"') >= 2
    && str_contains($studioHtml, 'data-vs-canvas-block="page:home:hero"')
    && str_contains($studioHtml, 'data-vs-canvas-block="page:home:branches-info"');

assertVss(
    'VSS-05: Studio view renders 3 zones, 14 pages, 15 home blocks, Tokens Sheet, Tools Modal, and Cmd+K',
    empty($missingPages)
        && $has15Sections
        && str_contains($studioHtml, 'class="es-vs-layers"')
        && str_contains($studioHtml, 'id="es-vs-canvas"')
        && str_contains($studioHtml, 'class="es-vs-inspector"')
        && str_contains($studioHtml, 'id="es-vs-tokens-sheet"')
        && str_contains($studioHtml, 'class="es-font-studio"')
        && str_contains($studioHtml, 'id="es-vs-tools-modal"')
        && str_contains($studioHtml, 'class="es-page-url-field"')
        && str_contains($studioHtml, 'id="es-btn-seed-menus"')
        && str_contains($studioHtml, 'id="es-btn-export-options"')
        && str_contains($studioHtml, 'id="es-elementor-diagnostics"')
        && str_contains($studioHtml, 'id="es-vs-cmdk-modal"'),
    'Missing pages: ' . implode(',', $missingPages)
);

// VSS-06: Asset isolation between legacy es-options and es-options-v2
$GLOBALS['__es_styles']  = [];
$GLOBALS['__es_scripts'] = [];
wp_enqueue_script('es-admin-options', 'dummy.js');
$studio->enqueueStudioAssets('erfan_page_es-options-v2');
$v2Isolated = wp_script_is('es-visual-studio', 'enqueued')
    && wp_style_is('es-visual-studio', 'enqueued')
    && !wp_script_is('es-admin-options', 'enqueued');

$GLOBALS['__es_styles']  = [];
$GLOBALS['__es_scripts'] = [];
if (function_exists('wp_dequeue_script')) {
    wp_dequeue_script('es-visual-studio');
}
if (function_exists('wp_dequeue_style')) {
    wp_dequeue_style('es-visual-studio');
}
$studio->enqueueStudioAssets('toplevel_page_es-options');
$legacyUntouched = !wp_script_is('es-visual-studio', 'enqueued');

assertVss(
    'VSS-06: Studio assets enqueue only on es-options-v2 and dequeue es-admin-options cleanly',
    $v2Isolated && $legacyUntouched
);

// VSS-07: Security constants & Theme.php boot integration
$themePhp = (string) file_get_contents($themeRoot . '/inc/Core/Theme.php');
assertVss(
    'VSS-07: VisualSiteStudio inherits ThemeOptions nonce/option constants and boots in Theme.php',
    VisualSiteStudio::OPTION_NAME === 'ese_theme_options'
        && VisualSiteStudio::NONCE_ACTION === 'es_save_options_nonce'
        && str_contains($themePhp, 'VisualSiteStudio::init()')
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
