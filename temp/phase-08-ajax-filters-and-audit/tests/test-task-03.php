<?php
/**
 * Test Runner for Task 8.3: ممیزی نهایی کدها، سئو، پرفورمنس و اجرای سوئیت آزمون سرتاسری
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-08 task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

// Check 1: عدم وجود هرگونه خطا یا هشدار نحو در تمامی فایل‌های PHP تم
echo "- Checking condition 1 (Full PHP syntax lint for theme files)... ";
$themeDirs = [
    $themeDir . '/inc',
    $themeDir . '/page-templates',
    $themeDir . '/template-parts',
    $themeDir . '/woocommerce',
];

$phpFiles = glob($themeDir . '/*.php');
foreach ($themeDirs as $dir) {
    if (is_dir($dir)) {
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iter as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $phpFiles[] = $file->getPathname();
            }
        }
    }
}

$lintErrors = [];
foreach ($phpFiles as $f) {
    $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $lintErrors[] = basename($f) . ": {$out}";
    }
}

if (!empty($lintErrors)) {
    $passed = false;
    $errors[] = "Syntax errors in files: " . implode('; ', $lintErrors);
    echo "FAIL\n";
} else {
    echo "OK (" . count($phpFiles) . " PHP files verified)\n";
}

// Check 2: سازگاری کامل با SEOPress، تگ‌های Hreflang و JSON-LD Schema
echo "- Checking condition 2 (SEOPress & Hreflang tags & JSON-LD Schema)... ";
$headerFile = $themeDir . '/header.php';
$schemaFile = $themeDir . '/inc/SEO/SchemaManager.php';
$themeFile  = $themeDir . '/inc/Core/Theme.php';

$headerContent = file_exists($headerFile) ? file_get_contents($headerFile) : '';
$schemaContent = file_exists($schemaFile) ? file_get_contents($schemaFile) : '';
$themeContent  = file_exists($themeFile) ? file_get_contents($themeFile) : '';

$hasHreflangTags = str_contains($headerContent, 'hreflang="fa"') && str_contains($headerContent, 'hreflang="en"') && str_contains($headerContent, 'hreflang="ar"');
$hasSchemaOrg    = str_contains($schemaContent, 'Organization') && str_contains($schemaContent, 'BreadcrumbList');
$hasSchemaBoot   = str_contains($themeContent, 'SchemaManager::init');

if ($hasHreflangTags && $hasSchemaOrg && $hasSchemaBoot) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "SEO verification failed: missing hreflang tags in header, or SchemaManager not complete/booted.";
    echo "FAIL\n";
}

// Check 3: Escaping تمام خروجی‌ها و Sanitization ورودی‌ها
echo "- Checking condition 3 (Escaping and Sanitization standards)... ";
$searchHandler = file_get_contents($themeDir . '/inc/Ajax/SearchHandler.php');
$formHandler   = file_get_contents($themeDir . '/inc/Forms/FormHandler.php');
$footerTpl     = file_get_contents($themeDir . '/template-parts/footer/site-footer.php');

$searchClean = str_contains($searchHandler, 'sanitize_text_field');
$formsClean  = str_contains($formHandler, 'sanitize_text_field') && str_contains($formHandler, 'sanitize_textarea_field');
$footerClean = str_contains($footerTpl, 'esc_html') && str_contains($footerTpl, 'esc_url');

if ($searchClean && $formsClean && $footerClean) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Escaping/Sanitization standards not strictly met.";
    echo "FAIL\n";
}

// Check 4: وجود اسکریپت آزمون جامع سرتاسری
echo "- Checking condition 4 (End-to-end all phases test runner)... ";
$e2eRunner = $themeDir . '/temp/run-all-phases-e2e.php';
if (!file_exists($e2eRunner)) {
    $passed = false;
    $errors[] = "run-all-phases-e2e.php missing.";
    echo "FAIL\n";
} else {
    echo "OK (Runner exists)\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-03 in Phase 8!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
