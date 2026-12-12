<?php
/**
 * Test: More Settings Tab — Dedicated Elementor Compatibility & DB Diagnostics Subpanel
 */

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function assertTest(string $gate, bool $condition, string $msg): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$gate}: {$msg}\n";
        $passed++;
    } else {
        echo " [FAIL] {$gate}: {$msg}\n";
        $failed++;
    }
}

echo "=================================================================\n";
echo "  TEST: MORE SETTINGS — ELEMENTOR COMPATIBILITY SUBPANEL         \n";
echo "=================================================================\n\n";

$schema = OptionsSchema::getSchema();
$morePanels = $schema['more_settings']['panels'] ?? [];

// 1. Schema defines 5 subpanels under more_settings
assertTest(
    'GATE-MORE-01',
    count($morePanels) === 5,
    "Tab 'more_settings' defines 5 subpanels (found: " . count($morePanels) . ')'
);

// 2. Third subpanel is panel-elementor-compat, fourth is panel-theme-pages, fifth is panel-bug-fixer
$panelIds = array_column($morePanels, 'id');
$elPanel  = $morePanels[2] ?? [];
assertTest(
    'GATE-MORE-02',
    $panelIds === ['panel-backup-restore', 'panel-reset-maintenance', 'panel-elementor-compat', 'panel-theme-pages', 'panel-bug-fixer']
        && !empty($elPanel['title'])
        && !empty($elPanel['icon']),
    "Subpanels match expected order including panel-elementor-compat, panel-theme-pages, and panel-bug-fixer"
);

// 3. Render dashboard HTML and verify pill + isolated subpanel markup
if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}
ob_start();
$themeOptions = new ThemeOptions();
$themeOptions->renderDashboardView();
$output = ob_get_clean();

assertTest(
    'GATE-MORE-03',
    str_contains($output, 'data-subpanel="panel-elementor-compat"'),
    'Dashboard renders segmented pill button for panel-elementor-compat'
);

$hasElementorSubpanel = (bool) preg_match(
    '/<div[^>]*id="es-elementor-diagnostics"[^>]*class="[^"]*\bes-panel\b[^"]*\bes-subpanel\b[^"]*\bis-hidden\b[^"]*"[^>]*data-subpanel-id="panel-elementor-compat"[^>]*>/i',
    $output
);
assertTest(
    'GATE-MORE-04',
    $hasElementorSubpanel,
    '#es-elementor-diagnostics is rendered as an isolated hidden .es-subpanel with data-subpanel-id="panel-elementor-compat"'
);

// 4. Deep-link support in admin-options.js for hash targeting a subpanel (e.g. #es-elementor-diagnostics)
$adminJs = file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js') ?: '';
assertTest(
    'GATE-MORE-05',
    str_contains($adminJs, 'window.location.hash') && str_contains($adminJs, 'data-subpanel-id'),
    'admin-options.js resolves URL hash targets to activate their parent/matching subpanel'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
if ($failed > 0) {
    exit(1);
}
