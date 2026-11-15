<?php
/**
 * Test Runner for Task 1.1: ساخت اسکلت پایه قالب و معماری OOP با نیم‌اسپیس ErfanSanat\Theme
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

// Check 1: فایل style.css شامل هدر معتبر قالب با نام erfansanat است
echo "- Checking condition 1 (style.css header)... ";
$stylePath = $themeDir . '/style.css';
if (!file_exists($stylePath)) {
    $passed = false;
    $errors[] = "style.css does not exist.";
    echo "FAIL: style.css not found\n";
} else {
    $styleContent = file_get_contents($stylePath);
    $hasThemeName = preg_match('/Theme Name:\s*(Erfan Sanat|erfansanat)/i', $styleContent);
    $hasTextDomain = preg_match('/Text Domain:\s*erfansanat/i', $styleContent);
    if ($hasThemeName && $hasTextDomain) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "style.css header missing valid Theme Name or Text Domain erfansanat.";
        echo "FAIL\n";
    }
}

// Check 2: لود خودکار کلاس‌های OOP با Autoloader استاندارد PSR-4 کار می‌کند
echo "- Checking condition 2 (PSR-4 Autoloader)... ";
$autoloaderPath = $themeDir . '/inc/Core/Autoloader.php';
$themeClassPath = $themeDir . '/inc/Core/Theme.php';
if (!file_exists($autoloaderPath) || !file_exists($themeClassPath)) {
    $passed = false;
    $errors[] = "Autoloader.php or Theme.php not found.";
    echo "FAIL: files not found\n";
} else {
    require_once $autoloaderPath;
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Core\\Theme')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Autoloader failed to load \\ErfanSanat\\Theme\\Core\\Theme.";
        echo "FAIL\n";
    }
}

// Check 3: پاس شدن خطای نحو (php -l) برای تمام فایل‌های ایجادشده
echo "- Checking condition 3 (PHP syntax lint)... ";
$phpFiles = [
    $themeDir . '/functions.php',
    $themeDir . '/index.php',
    $themeDir . '/inc/Core/Autoloader.php',
    $themeDir . '/inc/Core/Theme.php'
];
$syntaxError = false;
foreach ($phpFiles as $file) {
    if (!file_exists($file)) {
        $syntaxError = true;
        $passed = false;
        $errors[] = "Missing PHP file: " . basename($file);
        continue;
    }
    $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
    $output = shell_exec($cmd);
    if (!str_contains($output, 'No syntax errors detected')) {
        $syntaxError = true;
        $passed = false;
        $errors[] = "Syntax error in {$file}: {$output}";
    }
}
if (!$syntaxError) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

// Check 4: ثبت صحیح theme supportها برای title-tag, post-thumbnails, woocommerce, html5
echo "- Checking condition 4 (Theme supports registration)... ";
if (file_exists($themeClassPath)) {
    $themeContent = file_get_contents($themeClassPath);
    $supports = ['title-tag', 'post-thumbnails', 'woocommerce', 'html5'];
    $missingSupports = [];
    foreach ($supports as $s) {
        if (!str_contains($themeContent, $s)) {
            $missingSupports[] = $s;
        }
    }
    if (empty($missingSupports)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Theme.php is missing theme support for: " . implode(', ', $missingSupports);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Theme.php does not exist for checking theme supports.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
