<?php
/**
 * Test for Task 4: ThemeOptions Controller, AJAX Save & Admin Menu Integration
 */

$themeDir = dirname(__DIR__, 2);
echo "[TEST START] Running tests for Admin Dashboard Task 4 in {$themeDir}...\n";
$passed = true;
$errors = [];

$controllerFile = $themeDir . '/inc/Admin/ThemeOptions.php';

// Check 1: Existence and syntax of ThemeOptions.php
echo "- Checking condition 1 (ThemeOptions file existence and syntax)... ";
if (!file_exists($controllerFile)) {
    $passed = false;
    $errors[] = "ThemeOptions.php does not exist.";
    echo "FAIL\n";
} else {
    $cmd = 'php -l ' . escapeshellarg($controllerFile) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "ThemeOptions.php has syntax error: {$out}";
        echo "FAIL\n";
    } else {
        echo "OK\n";
    }
}

// Check 2: Methods and hooks in ThemeOptions.php
echo "- Checking condition 2 (AJAX save hook and asset enqueues in ThemeOptions.php)... ";
if (file_exists($controllerFile)) {
    $content = file_get_contents($controllerFile);

    $hasAjaxHook  = str_contains($content, 'wp_ajax_es_save_theme_options');
    $hasNonceCheck= str_contains($content, 'wp_verify_nonce') || str_contains($content, 'check_ajax_referer');
    $hasSchemaUse = str_contains($content, 'OptionsSchema::getSchema');
    $hasFieldUse  = str_contains($content, 'FieldRenderer::renderField');
    $hasCssEnqueue= str_contains($content, 'admin-options.css');
    $hasJsEnqueue = str_contains($content, 'admin-options.js');

    if ($hasAjaxHook && $hasNonceCheck && $hasSchemaUse && $hasFieldUse && $hasCssEnqueue && $hasJsEnqueue) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ThemeOptions.php missing one or more required features (AJAX save hook, Nonce check, OptionsSchema, FieldRenderer, or CSS/JS enqueue).";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ThemeOptions.php missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] Task 4 satisfied 100%!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Errors occurred:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}
