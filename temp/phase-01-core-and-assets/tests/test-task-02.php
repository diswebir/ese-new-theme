<?php
/**
 * Test Runner for Task 1.2: ماژول DeBloat برای حذف کامل استایل‌ها و اسکریپت‌های گوتنبرگ و کش اضافی
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$debloatFile = $themeDir . '/inc/Core/DeBloat.php';

// Check 1: فایل DeBloat.php وجود داشته و کلاس DeBloat تعریف شده باشد
echo "- Checking condition 1 (DeBloat class exists)... ";
if (!file_exists($debloatFile)) {
    $passed = false;
    $errors[] = "inc/Core/DeBloat.php does not exist.";
    echo "FAIL: file not found\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Core\\DeBloat')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Class \\ErfanSanat\\Theme\\Core\\DeBloat not found.";
        echo "FAIL\n";
    }
}

// Check 2: متدهای حذف بلوک‌ها و ایموجی‌ها در DeBloat وجود داشته باشند
echo "- Checking condition 2 (Block styles & Emoji cleanup hooks)... ";
if (file_exists($debloatFile)) {
    $content = file_get_contents($debloatFile);
    $requiredStrings = [
        'wp-block-library',
        'global-styles',
        'classic-theme-styles',
        'print_emoji_detection_script',
        'print_emoji_styles'
    ];
    $missing = [];
    foreach ($requiredStrings as $str) {
        if (!str_contains($content, $str)) {
            $missing[] = $str;
        }
    }
    if (empty($missing)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "DeBloat.php is missing removals for: " . implode(', ', $missing);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "DeBloat.php not found for hook checking.";
    echo "FAIL\n";
}

// Check 3: پاکسازی تگ‌های اضافی از هدر وردپرس
echo "- Checking condition 3 (wp_head bloat cleanup)... ";
if (file_exists($debloatFile)) {
    $content = file_get_contents($debloatFile);
    $headRemovals = ['rsd_link', 'wlwmanifest_link', 'wp_generator', 'wp_shortlink_wp_head'];
    $missingHead = [];
    foreach ($headRemovals as $h) {
        if (!str_contains($content, $h)) {
            $missingHead[] = $h;
        }
    }
    if (empty($missingHead)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "DeBloat.php is missing head cleanups for: " . implode(', ', $missingHead);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "DeBloat.php not found for head cleanup checking.";
    echo "FAIL\n";
}

// Check 4: اتصال DeBloat در هسته Theme.php و سینتکس صحیح
echo "- Checking condition 4 (Theme.php integration and lint)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;
foreach ([$debloatFile, $themeFile] as $f) {
    if (!file_exists($f)) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "File does not exist: {$f}";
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
    if (!str_contains($themeContent, 'DeBloat::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not call DeBloat::init().";
    }
}

if ($syntaxOk) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-02:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
