<?php
/**
 * Admin Panel Icons & Dashicons Protection Test.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running Admin Panel Icons & Typography Protection Tests...\n";

$cssPath = __DIR__ . '/../assets/css/admin-options.css';
$cssContent = file_exists($cssPath) ? file_get_contents($cssPath) : '';

$themeOptionsPath = __DIR__ . '/../inc/Admin/ThemeOptions.php';
$themeOptionsContent = file_exists($themeOptionsPath) ? file_get_contents($themeOptionsPath) : '';

$schemaPath = __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once $schemaPath;
$schema = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();

// Test 1: All tabs in OptionsSchema have valid dashicons
$allTabsHaveDashicons = true;
$missingIconTab = '';
foreach ($schema as $key => $tab) {
    if (empty($tab['icon']) || !str_starts_with($tab['icon'], 'dashicons-')) {
        $allTabsHaveDashicons = false;
        $missingIconTab = $key;
        break;
    }
}
assertCondition(
    'All 12 tabs in OptionsSchema define a valid dashicons icon',
    $allTabsHaveDashicons && count($schema) >= 12,
    "Failed on tab: {$missingIconTab}"
);

// Test 2: admin-options.css does NOT contain '#es-theme-options-wrap *' with font-family
$hasUniversalWrapOverride = (bool) preg_match('/#es-theme-options-wrap\s*\*\s*\{[^}]*font-family/s', $cssContent)
    || str_contains($cssContent, '#es-theme-options-wrap *,');
assertCondition(
    'admin-options.css avoids universal selector #es-theme-options-wrap * font-family override',
    !$hasUniversalWrapOverride,
    'Universal selector #es-theme-options-wrap * font override still present'
);

// Test 3: admin-options.css explicitly defines font-family: dashicons !important for .dashicons
$hasDashiconsProtection = (bool) preg_match('/\.dashicons[^{]*\{[^}]*font-family:\s*dashicons\s*!important/s', $cssContent);
assertCondition(
    'admin-options.css protects .dashicons with font-family: dashicons !important',
    $hasDashiconsProtection,
    'font-family: dashicons !important rule is missing'
);

// Test 4: ThemeOptions::enqueueAdminAssets enqueues dashicons dependency
$enqueuesDashiconsDep = str_contains($themeOptionsContent, "['dashicons']") || str_contains($themeOptionsContent, "wp_enqueue_style('dashicons')");
assertCondition(
    'ThemeOptions declares dashicons as style dependency',
    $enqueuesDashiconsDep,
    'dashicons dependency not declared in enqueueAdminAssets'
);

// Test 5: Tab link icons have proper sizing and color styling
$hasTabIconStyles = str_contains($cssContent, '.es-options-tab-link .dashicons');
assertCondition(
    'admin-options.css styles .es-options-tab-link .dashicons',
    $hasTabIconStyles
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
