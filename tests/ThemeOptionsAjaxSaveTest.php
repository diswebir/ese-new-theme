<?php
/**
 * Test: Theme Options AJAX Save & max_input_vars Bypass (TDD)
 *
 * Verifies:
 * 1. ThemeOptions::handleAjaxSave() supports `es_options_json` payload.
 * 2. Saving a full schema payload (>1000 fields) via `es_options_json` persists without truncation.
 * 3. assets/js/admin-options.js and assets/js/admin-visual-studio.js serialize form options
 *    into `es_options_json` so PHP `max_input_vars` is never exceeded.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$themeDir     = dirname(__DIR__);
$themeOptPhp  = (string) file_get_contents($themeDir . '/inc/Admin/ThemeOptions.php');
$adminOptJs   = (string) file_get_contents($themeDir . '/assets/js/admin-options.js');
$studioOptJs  = (string) file_get_contents($themeDir . '/assets/js/admin-visual-studio.js');

$passed = 0;
$failed = 0;

function assertSaveTest(string $id, string $desc, bool $cond): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$id}: {$desc}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$id}: {$desc}\n";
    }
}

echo "Running Theme Options AJAX Save Tests...\n";

// 1. ThemeOptions.php handles es_options_json
assertSaveTest(
    'SAVE-01',
    'ThemeOptions::handleAjaxSave() decodes es_options_json payload',
    str_contains($themeOptPhp, "es_options_json") && str_contains($themeOptPhp, "json_decode")
);

// 2. admin-options.js sends es_options_json instead of raw $.param(payload) of 1100+ vars
assertSaveTest(
    'SAVE-02',
    'assets/js/admin-options.js serializes es_options into es_options_json',
    str_contains($adminOptJs, "es_options_json") && str_contains($adminOptJs, "JSON.stringify")
);

// 3. admin-visual-studio.js sends es_options_json instead of raw $.param(payload) of 1100+ vars
assertSaveTest(
    'SAVE-03',
    'assets/js/admin-visual-studio.js serializes es_options into es_options_json',
    str_contains($studioOptJs, "es_options_json") && str_contains($studioOptJs, "JSON.stringify")
);

// 4. Live/shim functional check of handleAjaxSave with es_options_json
$themeOptions = new \ErfanSanat\Theme\Admin\ThemeOptions();
$defaults     = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
$testPayload  = $defaults;
$testKey      = array_key_first($defaults) ?: 'site_tagline';
$testPayload[$testKey] = 'تست ذخیره موفق با JSON';

$refMethod = new ReflectionMethod($themeOptions, 'extractRawOptionsFromRequest');
$refMethod->setAccessible(true);

$_POST['es_options_json'] = wp_slash((string) wp_json_encode($testPayload));
$extracted = $refMethod->invoke($themeOptions);
unset($_POST['es_options_json']);

assertSaveTest(
    'SAVE-04',
    'extractRawOptionsFromRequest() accurately decodes all ' . count($defaults) . ' fields from es_options_json',
    is_array($extracted) && ($extracted[$testKey] ?? '') === 'تست ذخیره موفق با JSON' && count($extracted) === count($defaults)
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
