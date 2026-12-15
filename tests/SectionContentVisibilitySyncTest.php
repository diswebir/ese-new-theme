<?php
/**
 * Test: Dynamic Visibility Sync Between Section Layout Toggles & Section Content Panels (TDD).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function assertSyncTest(string $gate, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$gate}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$gate}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "Running Section Layout & Content Visibility Sync Tests...\n\n";

$schema = OptionsSchema::getSchema();

// 1. All 15 home_content panels have id + depends_on_toggle matching sections_order toggles
$homeToggles   = $schema['sections_order']['panels'][0]['fields']['home_sections_order']['toggles'] ?? [];
$homePanels    = $schema['home_content']['panels'] ?? [];
$expectedSlugs = array_keys($homeToggles);
$actualPanelIds = [];
$missingLinks  = [];

foreach ($homePanels as $idx => $panel) {
    $pid = (string) ($panel['id'] ?? '');
    $dep = (string) ($panel['depends_on_toggle'] ?? '');
    $actualPanelIds[] = $pid;
    if ($pid === '' || $dep === '' || ($homeToggles[$pid] ?? '') !== $dep) {
        $missingLinks[] = "#{$idx} (id={$pid}, dep={$dep})";
    }
}

assertSyncTest(
    'SCVS-01: All 15 home_content panels define id and depends_on_toggle matching home_sections_order',
    count($homePanels) === 15 && $actualPanelIds === $expectedSlugs && empty($missingLinks),
    empty($missingLinks) ? '' : 'Mismatches: ' . implode(', ', $missingLinks)
);

// 2. About and Licenses section panels also map depends_on_toggle
$aboutToggles  = $schema['about_page']['panels'][0]['fields']['about_sections_order']['toggles'] ?? [];
$aboutPanels   = array_slice($schema['about_page']['panels'] ?? [], 1);
$aboutLinked   = true;
foreach ($aboutPanels as $panel) {
    $pid = (string) ($panel['id'] ?? '');
    $dep = (string) ($panel['depends_on_toggle'] ?? '');
    if ($pid === '' || ($aboutToggles[$pid] ?? '') !== $dep) {
        $aboutLinked = false;
        break;
    }
}

$licToggles = $schema['licenses_page']['panels'][0]['fields']['licenses_sections_order']['toggles'] ?? [];
$licPanels  = array_slice($schema['licenses_page']['panels'] ?? [], 1);
$licLinked  = true;
foreach ($licPanels as $panel) {
    $pid = (string) ($panel['id'] ?? '');
    $dep = (string) ($panel['depends_on_toggle'] ?? '');
    if ($pid === '' || ($licToggles[$pid] ?? '') !== $dep) {
        $licLinked = false;
        break;
    }
}

assertSyncTest(
    'SCVS-02: about_page and licenses_page section panels also define matching depends_on_toggle keys',
    $aboutLinked && $licLinked && count($aboutPanels) === 5 && count($licPanels) === 4,
    'about=' . ($aboutLinked ? 'Y' : 'N') . ' lic=' . ($licLinked ? 'Y' : 'N')
);

// Ensure admin capability for renderDashboardView()
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}

// 3. Server-side rendering hides disabled sections and activates first enabled section
$filterDisabled = static fn(): array => [
    'section_hero_enabled'              => '0',
    'section_timeline_enabled'          => '0',
    'about_section_iso_enabled'         => '0',
    'licenses_section_grid_enabled'     => '0',
];
add_filter('pre_option_ese_theme_options', $filterDisabled);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$prevGetTab = $_GET['tab'] ?? null;
$_GET['tab'] = 'home_content';
ob_start();
$themeOptions = new ThemeOptions();
$themeOptions->renderDashboardView();
$htmlPartial = (string) ob_get_clean();
if ($prevGetTab === null) {
    unset($_GET['tab']);
} else {
    $_GET['tab'] = $prevGetTab;
}

remove_filter('pre_option_ese_theme_options', $filterDisabled);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

// Extract home_content tab pane HTML and sidebar submenu HTML specifically
$homeTabHtml = '';
if (preg_match('/id="es-tab-home_content".*?(?=id="es-tab-singles")/s', $htmlPartial, $homeMatch)) {
    $homeTabHtml = $homeMatch[0];
}
$homeSubmenuHtml = '';
if (preg_match('/id="es-submenu-home_content".*?<\/ul>\s*<\/div>/s', $htmlPartial, $subMatch)) {
    $homeSubmenuHtml = $subMatch[0];
}

$heroPillDisabled = (bool) preg_match('/<button\b(?=[^>]*data-tab="home_content")(?=[^>]*data-subpanel="hero")(?=[^>]*\bis-section-disabled\b)[^>]*>/s', $homeSubmenuHtml);
$heroPillNotActive = !(bool) preg_match('/<button\b(?=[^>]*data-tab="home_content")(?=[^>]*data-subpanel="hero")(?=[^>]*\bis-active\b)[^>]*>/s', $homeSubmenuHtml);
$heroPanelDisabled = (bool) preg_match('/<div\b(?=[^>]*class="[^"]*es-subpanel[^"]*\bis-section-disabled\b[^"]*")(?=[^>]*data-subpanel-id="hero")[^>]*>/s', $homeTabHtml);
$timelinePanelDisabled = (bool) preg_match('/<div\b(?=[^>]*class="[^"]*es-subpanel[^"]*\bis-section-disabled\b[^"]*")(?=[^>]*data-subpanel-id="timeline")[^>]*>/s', $homeTabHtml);
$secondPillActive = (bool) preg_match('/<button\b(?=[^>]*data-tab="home_content")(?=[^>]*data-subpanel="projects-filter")(?=[^>]*\bis-active\b)[^>]*>/s', $homeSubmenuHtml);
$secondPanelActive = (bool) preg_match('/<div\b(?=[^>]*class="[^"]*es-subpanel[^"]*\bis-active\b[^"]*")(?=[^>]*data-subpanel-id="projects-filter")[^>]*>/s', $homeTabHtml);
$aboutIsoDisabled = (bool) preg_match('/<div\b(?=[^>]*class="[^"]*es-subpanel[^"]*\bis-section-disabled\b[^"]*")(?=[^>]*data-depends-toggle="about_section_iso_enabled")[^>]*>/s', $htmlPartial);
$licGridDisabled = (bool) preg_match('/<div\b(?=[^>]*class="[^"]*es-subpanel[^"]*\bis-section-disabled\b[^"]*")(?=[^>]*data-depends-toggle="licenses_section_grid_enabled")[^>]*>/s', $htmlPartial);

assertSyncTest(
    'SCVS-03: Disabled sections receive is-section-disabled and first enabled section becomes active',
    $heroPillDisabled && $heroPillNotActive && $heroPanelDisabled && $timelinePanelDisabled && $secondPillActive && $secondPanelActive,
    "heroPillDis=" . ($heroPillDisabled ? 'Y' : 'N')
        . " heroNotAct=" . ($heroPillNotActive ? 'Y' : 'N')
        . " heroPanDis=" . ($heroPanelDisabled ? 'Y' : 'N')
        . " tlDis=" . ($timelinePanelDisabled ? 'Y' : 'N')
        . " secPillAct=" . ($secondPillActive ? 'Y' : 'N')
        . " secPanAct=" . ($secondPanelActive ? 'Y' : 'N')
);

assertSyncTest(
    'SCVS-04: about_page and licenses_page disabled sections also render with is-section-disabled',
    $aboutIsoDisabled && $licGridDisabled,
    "aboutIso=" . ($aboutIsoDisabled ? 'Y' : 'N') . " licGrid=" . ($licGridDisabled ? 'Y' : 'N')
);

// 4. Empty state notice when all 15 home sections are disabled
$allDisabledMap = [];
foreach ($homeToggles as $toggleKey) {
    $allDisabledMap[$toggleKey] = '0';
}
$filterAllDisabled = static fn(): array => $allDisabledMap;
add_filter('pre_option_ese_theme_options', $filterAllDisabled);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

ob_start();
$themeOptions->renderDashboardView();
$htmlAllOff = (string) ob_get_clean();

remove_filter('pre_option_ese_theme_options', $filterAllDisabled);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$hasVisibleNotice = (bool) preg_match('/<div[^>]*id="es-home-empty-sections"[^>]*class="es-empty-sections-notice"/s', $htmlAllOff);

assertSyncTest(
    'SCVS-05: Empty state notice is visible in home_content when all 15 sections are disabled',
    $hasVisibleNotice && str_contains($htmlAllOff, 'data-jump-tab="sections_order"'),
    'Empty notice missing or hidden when all 15 sections disabled'
);

// 5. CSS and JS live sync rules
$themeDir = dirname(__DIR__);
$css = (string) file_get_contents($themeDir . '/assets/css/admin-options.css');
$js  = (string) file_get_contents($themeDir . '/assets/js/admin-options.js');

assertSyncTest(
    'SCVS-06: admin-options.css defines .is-section-disabled { display: none !important } and empty notice styles',
    (bool) preg_match('/\.is-section-disabled\s*\{[^}]*display:\s*none\s*!important/s', $css)
        && str_contains($css, '.es-empty-sections-notice'),
    'Missing CSS rules'
);

assertSyncTest(
    'SCVS-07: admin-options.js syncs sortable toggle changes with depends-toggle elements and guards live search',
    str_contains($js, 'data-depends-toggle')
        && str_contains($js, 'is-section-disabled')
        && str_contains($js, 'syncSectionDependencyVisibility')
        && str_contains($js, 'jump-tab'),
    'Missing JS live sync logic'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
