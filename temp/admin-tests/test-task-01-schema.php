<?php
/**
 * Test for Task 1: Options Schema Engine & Global Accessor Helpers
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 4) . '/');
}

$themeDir = dirname(__DIR__, 2);
echo "[TEST START] Running tests for Admin Dashboard Task 1 in {$themeDir}...\n";
$passed = true;
$errors = [];

$schemaFile  = $themeDir . '/inc/Admin/OptionsSchema.php';
$helpersFile = $themeDir . '/inc/Helpers.php';

// Check 1: Existence and syntax of OptionsSchema.php
echo "- Checking condition 1 (OptionsSchema file existence and syntax)... ";
if (!file_exists($schemaFile)) {
    $passed = false;
    $errors[] = "OptionsSchema.php does not exist.";
    echo "FAIL\n";
} else {
    $cmd = 'php -l ' . escapeshellarg($schemaFile) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "OptionsSchema.php has syntax error: {$out}";
        echo "FAIL\n";
    } else {
        echo "OK\n";
    }
}

// Check 2: 11 Tabs in Schema
echo "- Checking condition 2 (11 required tabs in OptionsSchema)... ";
if (file_exists($schemaFile)) {
    require_once $schemaFile;
    if (class_exists('ErfanSanat\Theme\Admin\OptionsSchema')) {
        $schema = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
        $expectedTabs = [
            'general', 'colors', 'typography', 'header',
            'sections_order', 'home_content', 'woocommerce',
            'projects', 'pages', 'footer', 'seo_scripts'
        ];

        $missingTabs = [];
        foreach ($expectedTabs as $tabKey) {
            if (!isset($schema[$tabKey])) {
                $missingTabs[] = $tabKey;
            }
        }

        if (!empty($missingTabs)) {
            $passed = false;
            $errors[] = "Missing tabs in schema: " . implode(', ', $missingTabs);
            echo "FAIL\n";
        } else {
            echo "OK (All 11 tabs present)\n";
        }
    } else {
        $passed = false;
        $errors[] = "OptionsSchema class not found.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Cannot check schema - file missing.";
    echo "FAIL\n";
}

// Check 3: Helpers es_opt, es_is_on, es_rows, es_row
echo "- Checking condition 3 (Global helper functions in Helpers.php)... ";
if (file_exists($helpersFile)) {
    require_once $helpersFile;
    $hasOpt   = function_exists('es_opt');
    $hasIsOn  = function_exists('es_is_on');
    $hasRows  = function_exists('es_rows');
    $hasRow   = function_exists('es_row');

    if ($hasOpt && $hasIsOn && $hasRows && $hasRow) {
        // Test fallback value
        $testVal = es_opt('non_existent_key_xyz', 'fallback_123');
        if ($testVal === 'fallback_123') {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "es_opt did not return expected fallback value.";
            echo "FAIL\n";
        }
    } else {
        $passed = false;
        $errors[] = "One or more helper functions (es_opt, es_is_on, es_rows, es_row) are missing in Helpers.php.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Helpers.php missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] Task 1 satisfied 100%!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Errors occurred:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}
