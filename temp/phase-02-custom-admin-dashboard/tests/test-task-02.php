<?php
/**
 * Test Runner for Task 2.2: پیاده‌سازی تب‌های سراسری در داشبورد اختصاصی
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $default;
    }
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-02 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$tabsDir = $themeDir . '/inc/Admin/views/tabs';
$requiredTabs = [
    'tab-general.php',
    'tab-header.php',
    'tab-megamenu.php',
    'tab-footer.php',
    'tab-contact.php',
    'tab-social.php',
    'tab-scripts.php'
];

// Check 1: فایل‌های تب‌های تفکیک‌شده در inc/Admin/views/tabs/ وجود داشته باشند
echo "- Checking condition 1 (Tab view files in inc/Admin/views/tabs/)... ";
$missingTabs = [];
foreach ($requiredTabs as $tab) {
    if (!file_exists($tabsDir . '/' . $tab)) {
        $missingTabs[] = $tab;
    }
}

if (empty($missingTabs)) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Missing tab view files: " . implode(', ', $missingTabs);
    echo "FAIL\n";
}

// Check 2: بررسی فیلدهای تماس، لوگو، نوار اعلان، مگامنو، شبکه‌های اجتماعی و اسکریپت‌ها
echo "- Checking condition 2 (Required option field inputs in tabs)... ";
if (empty($missingTabs)) {
    $allContent = '';
    foreach ($requiredTabs as $tab) {
        $allContent .= file_get_contents($tabsDir . '/' . $tab) . "\n";
    }

    $requiredFields = [
        'site_logo',
        'topbar_text',
        'megamenu_product_cats',
        'footer_about',
        'phone_factory',
        'phone_sales',
        'email_contact',
        'address_factory',
        'social_instagram',
        'custom_head_code'
    ];

    $missingFields = [];
    foreach ($requiredFields as $field) {
        if (!str_contains($allContent, $field)) {
            $missingFields[] = $field;
        }
    }

    if (empty($missingFields)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Missing option inputs in tabs: " . implode(', ', $missingFields);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Cannot check fields due to missing tab files.";
    echo "FAIL\n";
}

// Check 3: مقادیر Fallback پیش‌فرض در توابع یا فرم‌ها
echo "- Checking condition 3 (Default fallbacks matching static template)... ";
require_once $themeDir . '/inc/Helpers.php';
$sampleVal = es_option('non_existent_key_xyz', 'پیش‌فرض عرفان صنعت');
if ($sampleVal === 'پیش‌فرض عرفان صنعت') {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "es_option fallback mechanism not working.";
    echo "FAIL\n";
}

// Check 4: سینتکس تمام تب‌ها بدون خطا باشد
echo "- Checking condition 4 (Syntax check for all tab views)... ";
$syntaxError = false;
if (is_dir($tabsDir)) {
    $files = glob($tabsDir . '/*.php');
    foreach ($files as $file) {
        $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
        $output = shell_exec($cmd);
        if (!str_contains($output, 'No syntax errors detected')) {
            $syntaxError = true;
            $passed = false;
            $errors[] = "Syntax error in {$file}: {$output}";
        }
    }
}
if (!$syntaxError && !empty($files)) {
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
