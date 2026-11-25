<?php
/**
 * Test: General Tab Subpanels Consolidation (Colors & Typography under General & Branding)
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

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
echo "  TEST: GENERAL TAB CONSOLIDATION (COLORS & TYPOGRAPHY)          \n";
echo "=================================================================\n\n";

$schema = OptionsSchema::getSchema();

// 1. Top-level 'colors' tab should be removed
assertTest('GATE-GEN-01', !isset($schema['colors']), "Top-level 'colors' tab is removed from root schema");

// 2. Top-level 'typography' tab should exist with 4 dedicated subpanels
assertTest('GATE-GEN-02', isset($schema['typography']) && count($schema['typography']['panels'] ?? []) === 4, "Top-level 'typography' tab exists with 4 subpanels");

// 3. 'general' tab must have 3 subpanels (brand, behavior, colors)
$generalPanels = $schema['general']['panels'] ?? [];
assertTest('GATE-GEN-03', count($generalPanels) === 3, "Tab 'general' contains 3 subpanels (found: " . count($generalPanels) . ")");

// 4. Panel 1: Brand & Logo
$pBrand = $generalPanels[0] ?? [];
assertTest('GATE-GEN-04', ($pBrand['id'] ?? '') === 'brand' && !empty($pBrand['icon']), "Subpanel 1 has id 'brand' and valid icon");

// 5. Panel 2: General Behavior
$pBehavior = $generalPanels[1] ?? [];
assertTest('GATE-GEN-05', ($pBehavior['id'] ?? '') === 'behavior' && !empty($pBehavior['icon']), "Subpanel 2 has id 'behavior' and valid icon");

// 6. Panel 3: Colors & Styling
$pColors = $generalPanels[2] ?? [];
$colorFields = array_keys($pColors['fields'] ?? []);
$requiredColorFields = ['color_primary', 'color_primary_dark', 'color_primary_light', 'color_accent_gold', 'color_body_bg', 'color_card_bg'];
$hasAllColors = empty(array_diff($requiredColorFields, $colorFields));
assertTest('GATE-GEN-06', ($pColors['id'] ?? '') === 'colors' && ($pColors['icon'] ?? '') === 'dashicons-art' && $hasAllColors, "Subpanel 3 has id 'colors', dashicons-art, and all required color fields");

// 7. Dedicated Typography tab section_typography panel
$typoPanels = $schema['typography']['panels'] ?? [];
$pTypo = $typoPanels[1] ?? [];
$typoFields = array_keys($pTypo['fields'] ?? []);
$requiredTypoFields = ['font_family', 'base_font_size'];
$hasAllTypo = empty(array_diff($requiredTypoFields, $typoFields));
assertTest('GATE-GEN-07', ($pTypo['id'] ?? '') === 'section_typography' && ($schema['typography']['icon'] ?? '') === 'dashicons-editor-textcolor' && $hasAllTypo, "Typography tab has section_typography panel, dashicons-editor-textcolor, and all required font fields");

// 8. Defaults integrity
$defaults = OptionsSchema::getDefaults();
$allDefaultsPresent = isset($defaults['color_primary']) && isset($defaults['font_family']) && isset($defaults['site_title']);
assertTest('GATE-GEN-08', $allDefaultsPresent, "OptionsSchema::getDefaults() retains color, typography, and general defaults");

// 9. Render check: Segmented pills in ThemeOptions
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

$hasPillBrand = str_contains($output, 'data-subpanel="brand"');
$hasPillBehavior = str_contains($output, 'data-subpanel="behavior"');
$hasPillColors = str_contains($output, 'data-subpanel="colors"');
$hasPillTypo = str_contains($output, 'data-subpanel="section_typography"');
assertTest('GATE-GEN-09', $hasPillBrand && $hasPillBehavior && $hasPillColors && $hasPillTypo, "Dashboard renders segmented pill buttons for general and typography subpanels");

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
if ($failed > 0) {
    exit(1);
}
