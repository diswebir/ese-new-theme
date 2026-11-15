<?php
/**
 * Test Runner for Task 7.3: پیاده‌سازی قالب‌های برگه درباره ما، تماس، خدمات، استخدام، گارانتی و لندینگ‌ها
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-07 task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

$pageTemplatesDir = $themeDir . '/page-templates';

$templates = [
    'page-about.php'        => 'درباره ما',
    'page-contact.php'      => 'تماس با ما',
    'page-licenses.php'     => 'مجوزها و افتخارات',
    'page-faq.php'          => 'سوالات متداول',
    'page-recruitment.php'  => 'فرصت‌های شغلی و استخدام',
    'page-warranty.php'     => 'شرایط گارانتی و خدمات',
    'page-landing-arya.php' => 'لندینگ درب‌بازکن آریا',
    'page-services.php'     => 'خدمات و راهکارهای مهندسی',
];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند + دارا بودن Template Name
echo "- Checking condition 1 (8 Page Templates existence and syntax)... ";
$missing = [];
$syntaxErrors = [];
$missingTemplateName = [];

foreach ($templates as $file => $label) {
    $path = $pageTemplatesDir . '/' . $file;
    if (!file_exists($path)) {
        $missing[] = $file;
    } else {
        $cmd = 'php -l ' . escapeshellarg($path) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = "{$file}: {$out}";
        }
        $content = file_get_contents($path);
        if (!str_contains($content, 'Template Name:')) {
            $missingTemplateName[] = $file;
        }
    }
}

if (!empty($missing)) {
    $passed = false;
    $errors[] = "Missing page templates: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors in templates: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} elseif (!empty($missingTemplateName)) {
    $passed = false;
    $errors[] = "Missing 'Template Name:' header in: " . implode(', ', $missingTemplateName);
    echo "FAIL\n";
} else {
    echo "OK\n";
}

// Check 2: لندینگ آریا و خدمات دارای ساختار کامل سکشن‌ها باشند
echo "- Checking condition 2 (Landing Arya and Services templates structure)... ";
$aryaPath     = $pageTemplatesDir . '/page-landing-arya.php';
$servicesPath = $pageTemplatesDir . '/page-services.php';

if (file_exists($aryaPath) && file_exists($servicesPath)) {
    $aryaContent     = file_get_contents($aryaPath);
    $servicesContent = file_get_contents($servicesPath);

    $hasAryaFeatures = str_contains($aryaContent, 'آریا') || str_contains($aryaContent, 'arya');
    $hasServicesList = str_contains($servicesContent, 'خدمات') || str_contains($servicesContent, 'نورپردازی');

    if ($hasAryaFeatures && $hasServicesList) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Arya or Services template missing core content structure.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Arya or Services template file missing.";
    echo "FAIL\n";
}

// Check 3: اتصال به هدر و فوتر و گزینه‌های پویا es_option
echo "- Checking condition 3 (Header, Footer and dynamic es_option connections)... ";
$allTemplateContent = '';
foreach ($templates as $file => $label) {
    $path = $pageTemplatesDir . '/' . $file;
    if (file_exists($path)) {
        $allTemplateContent .= file_get_contents($path) . "\n";
    }
}

$hasHeaderFooter = str_contains($allTemplateContent, 'get_header') && str_contains($allTemplateContent, 'get_footer');
$hasOptions      = str_contains($allTemplateContent, 'es_option');

if ($hasHeaderFooter && $hasOptions) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Templates must connect to get_header(), get_footer() and es_option().";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-03 in Phase 7!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
