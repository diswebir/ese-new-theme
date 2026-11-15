<?php
/**
 * Test Runner for Task 1.3: انتقال دارایی‌های استاتیک و ساخت کلاس AssetManager با Enqueue شرطی و filemtime
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

// Check 1: فایل‌های Assets در پوشه assets/ به درستی منتقل شده باشند
echo "- Checking condition 1 (Assets files existence)... ";
$requiredAssets = [
    $themeDir . '/assets/css/styles.css',
    $themeDir . '/assets/js/main.js',
    $themeDir . '/assets/fonts/vazirmatn-arabic.woff2',
    $themeDir . '/assets/fonts/vazirmatn-latin.woff2',
    $themeDir . '/assets/fonts/vazirmatn-latin-ext.woff2',
    $themeDir . '/assets/images/hero.jpg',
    $themeDir . '/assets/images/light-tree.jpg'
];

$missingAssets = [];
foreach ($requiredAssets as $asset) {
    if (!file_exists($asset)) {
        $missingAssets[] = str_replace($themeDir . '/', '', $asset);
    }
}

if (empty($missingAssets)) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Missing assets: " . implode(', ', $missingAssets);
    echo "FAIL\n";
}

// Check 2: کلاس AssetManager وجود داشته و Autoload شود
echo "- Checking condition 2 (AssetManager class)... ";
$assetManagerFile = $themeDir . '/inc/Core/AssetManager.php';
if (!file_exists($assetManagerFile)) {
    $passed = false;
    $errors[] = "inc/Core/AssetManager.php does not exist.";
    echo "FAIL: file not found\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Core\\AssetManager')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Class \\ErfanSanat\\Theme\\Core\\AssetManager not found.";
        echo "FAIL\n";
    }
}

// Check 3: بررسی استانداردهای Enqueue، نسخه filemtime و wp_localize_script
echo "- Checking condition 3 (Enqueue implementation & filemtime versioning)... ";
if (file_exists($assetManagerFile)) {
    $content = file_get_contents($assetManagerFile);
    $requiredMethods = ['wp_enqueue_style', 'wp_enqueue_script', 'filemtime', 'wp_localize_script', 'erfanSanatData'];
    $missingTokens = [];
    foreach ($requiredMethods as $t) {
        if (!str_contains($content, $t)) {
            $missingTokens[] = $t;
        }
    }
    if (empty($missingTokens)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "AssetManager.php missing required features: " . implode(', ', $missingTokens);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "AssetManager.php not found for method verification.";
    echo "FAIL\n";
}

// Check 4: اتصال AssetManager در Theme.php و بررسی نحو بدون خطا
echo "- Checking condition 4 (Theme.php integration and syntax lint)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;
foreach ([$assetManagerFile, $themeFile] as $f) {
    if (!file_exists($f)) {
        $syntaxOk = false;
        $passed = false;
        continue;
    }
    $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
    $output = shell_exec($cmd);
    if (!str_contains($output, 'No syntax errors detected')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Syntax error in {$f}: {$output}";
    }
}

if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    if (!str_contains($themeContent, 'AssetManager::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not invoke AssetManager::init().";
    }
}

if ($syntaxOk) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-03!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-03:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
