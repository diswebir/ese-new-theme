<?php
/**
 * Test Runner for Task 2.1: ساخت پنل تنظیمات قالب در پیشخوان وردپرس با ذخیره AJAX و Nonce
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-02 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$themeOptionsFile = $themeDir . '/inc/Admin/ThemeOptions.php';
$helpersFile = $themeDir . '/inc/Helpers.php';
$viewsFile = $themeDir . '/inc/Admin/views/options-page.php';

// Check 1: فایل‌های لازم وجود داشته و کلاس ThemeOptions در Autoloader بارگذاری شود
echo "- Checking condition 1 (ThemeOptions class & view existence)... ";
if (!file_exists($themeOptionsFile) || !file_exists($viewsFile)) {
    $passed = false;
    $errors[] = "ThemeOptions.php or views/options-page.php does not exist.";
    echo "FAIL: files missing\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Admin\\ThemeOptions')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Class \\ErfanSanat\\Theme\\Admin\\ThemeOptions not found.";
        echo "FAIL\n";
    }
}

// Check 2: بررسی متدهای امنیت Nonce و Capability (manage_options) در ThemeOptions
echo "- Checking condition 2 (Security check: manage_options & Nonce)... ";
if (file_exists($themeOptionsFile)) {
    $content = file_get_contents($themeOptionsFile);
    $hasCap = str_contains($content, 'manage_options');
    $hasNonce = str_contains($content, 'check_ajax_referer') || str_contains($content, 'wp_verify_nonce');
    $hasAjax = str_contains($content, 'wp_ajax_');
    if ($hasCap && $hasNonce && $hasAjax) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ThemeOptions.php missing security checks (manage_options, nonce, or ajax hook).";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ThemeOptions.php not found for security check.";
    echo "FAIL\n";
}

// Check 3: ذخیره در آپشن واحد erfansanat_theme_options
echo "- Checking condition 3 (Option name erfansanat_theme_options)... ";
if (file_exists($themeOptionsFile)) {
    $content = file_get_contents($themeOptionsFile);
    if (str_contains($content, 'erfansanat_theme_options')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ThemeOptions.php does not use option erfansanat_theme_options.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ThemeOptions.php not found for option name check.";
    echo "FAIL\n";
}

// Check 4: تابع کمکی es_option($key, $default) در Helpers.php با کش استاتیک
echo "- Checking condition 4 (Helper function es_option with static cache)... ";
if (!file_exists($helpersFile)) {
    $passed = false;
    $errors[] = "inc/Helpers.php does not exist.";
    echo "FAIL: Helpers.php missing\n";
} else {
    require_once $helpersFile;
    if (function_exists('es_option')) {
        $helpersContent = file_get_contents($helpersFile);
        if (str_contains($helpersContent, 'erfansanat_theme_options') && str_contains($helpersContent, 'static')) {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "es_option does not implement static cache or erfansanat_theme_options.";
            echo "FAIL: static cache missing\n";
        }
    } else {
        $passed = false;
        $errors[] = "Function es_option does not exist in Helpers.php.";
        echo "FAIL: function missing\n";
    }
}

// Check Syntax
$syntaxOk = true;
foreach ([$themeOptionsFile, $helpersFile, $viewsFile] as $f) {
    if (file_exists($f)) {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $output = shell_exec($cmd);
        if (!str_contains($output, 'No syntax errors detected')) {
            $syntaxOk = false;
            $passed = false;
            $errors[] = "Syntax error in {$f}: {$output}";
        }
    }
}

if ($passed && $syntaxOk) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
