<?php
/**
 * Test Runner for Task 2.3: ساخت موتور مدیریت سکشن‌های صفحات (SectionManager)
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

if (!function_exists('__')) {
    function __($t, $d = 'default') {
        return $t;
    }
}

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $default;
    }
}

if (!function_exists('locate_template')) {
    function locate_template($templates) {
        return '';
    }
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-02 task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

$sectionManagerFile = $themeDir . '/inc/Admin/SectionManager.php';

// Check 1: کلاس SectionManager وجود داشته و Autoload شود
echo "- Checking condition 1 (SectionManager class existence)... ";
if (!file_exists($sectionManagerFile)) {
    $passed = false;
    $errors[] = "inc/Admin/SectionManager.php does not exist.";
    echo "FAIL: file not found\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Class \\ErfanSanat\\Theme\\Admin\\SectionManager not found.";
        echo "FAIL\n";
    }
}

// Check 2: متد getDefaultSections شامل تمامی ۱۵ سکشن صفحه اصلی استاتیک باشد
echo "- Checking condition 2 (Default 15 sections definition)... ";
if (class_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager')) {
    $defaults = \ErfanSanat\Theme\Admin\SectionManager::getDefaultSections('home');
    $expectedKeys = [
        'hero',
        'projects-filter',
        'projects-grid',
        'about-intro',
        'features',
        'timeline',
        'products-featured',
        'products-catalog',
        'services',
        'standards',
        'warranty-support',
        'clients',
        'blog-preview',
        'contact-cta',
        'branches-info'
    ];

    $missing = [];
    foreach ($expectedKeys as $key) {
        if (!isset($defaults[$key])) {
            $missing[] = $key;
        }
    }

    if (empty($missing) && count($defaults) === 15) {
        echo "OK (15 sections matched)\n";
    } else {
        $passed = false;
        $errors[] = "Default sections missing: " . implode(', ', $missing) . " (Count: " . count($defaults) . ")";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "SectionManager not available to check default sections.";
    echo "FAIL\n";
}

// Check 3: متدهای renderSection و getActiveSections تعریف شده باشند
echo "- Checking condition 3 (renderSection & getActiveSections methods)... ";
if (class_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager')) {
    $hasGetActive = method_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager', 'getActiveSections');
    $hasRender = method_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager', 'renderSection');
    $hasRenderAll = method_exists('\\ErfanSanat\\Theme\\Admin\\SectionManager', 'renderAllActive');

    if ($hasGetActive && $hasRender && $hasRenderAll) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Missing required methods in SectionManager.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "SectionManager not available for method checks.";
    echo "FAIL\n";
}

// Check 4: اتصال در Theme.php و بررسی نحو
echo "- Checking condition 4 (Theme.php integration and syntax lint)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;

if (file_exists($sectionManagerFile)) {
    $cmd = 'php -l ' . escapeshellarg($sectionManagerFile) . ' 2>&1';
    $output = shell_exec($cmd);
    if (!str_contains($output, 'No syntax errors detected')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Syntax error in SectionManager.php: {$output}";
    }
} else {
    $syntaxOk = false;
}

if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    if (!str_contains($themeContent, 'SectionManager::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not boot SectionManager::init().";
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
