<?php
/**
 * Test Runner for Task 6.2: پیاده‌سازی آرشیو فروشگاه و صفحات دسته‌بندی محصولات (product_cat)
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-06 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$archiveFile  = $themeDir . '/woocommerce/archive-product.php';
$taxCatFile   = $themeDir . '/taxonomy-product_cat.php';

$requiredFiles = [$archiveFile, $taxCatFile];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند
echo "- Checking condition 1 (Files existence and PHP syntax)... ";
$missingFiles = [];
$syntaxErrors = [];

foreach ($requiredFiles as $f) {
    if (!file_exists($f)) {
        $missingFiles[] = basename($f);
    } else {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = basename($f) . ": {$out}";
        }
    }
}

if (empty($missingFiles) && empty($syntaxErrors)) {
    echo "OK\n";
} else {
    $passed = false;
    if (!empty($missingFiles)) $errors[] = "Missing archive files: " . implode(', ', $missingFiles);
    if (!empty($syntaxErrors)) $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
}

// Read content of both files
$allContent = '';
foreach ($requiredFiles as $f) {
    if (file_exists($f)) {
        $allContent .= file_get_contents($f) . "\n";
    }
}

// Check 2: رندر هدر دسته‌بندی شامل بنر، تیتر و توضیحات سئو
echo "- Checking condition 2 (Header, title, breadcrumbs and term description)... ";
$hasTitle = str_contains($allContent, 'single_term_title') || str_contains($allContent, 'woocommerce_page_title') || str_contains($allContent, 'get_the_archive_title');
$hasDesc  = str_contains($allContent, 'term_description') || str_contains($allContent, 'the_archive_description');
$hasBread = str_contains($allContent, 'مسیر صفحه') || str_contains($allContent, 'breadcrumb');

if ($hasTitle && $hasDesc && $hasBread) {
    echo "OK\n";
} else {
    $passed = false;
    $missingHeader = [];
    if (!$hasTitle) $missingHeader[] = 'title function';
    if (!$hasDesc)  $missingHeader[] = 'term_description';
    if (!$hasBread) $missingHeader[] = 'breadcrumbs';
    $errors[] = "Missing header items: " . implode(', ', $missingHeader);
    echo "FAIL\n";
}

// Check 3: نمایش کارت‌های استاندارد محصول و صفحه‌بندی اختصاصی
echo "- Checking condition 3 (Card product template and pagination)... ";
$hasCard       = str_contains($allContent, 'card-product');
$hasPagination = str_contains($allContent, 'the_posts_pagination') || str_contains($allContent, 'paginate_links') || str_contains($allContent, 'woocommerce_pagination');

if ($hasCard && $hasPagination) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Missing card-product template part call or pagination.";
    echo "FAIL\n";
}

// Check 4: رندر آکاردئون سوالات متداول اختصاصی هر دسته‌بندی (term meta faq)
echo "- Checking condition 4 (Category FAQ accordion from term meta)... ";
$hasTermFaq = str_contains($allContent, 'get_term_meta') && (str_contains($allContent, 'faq') || str_contains($allContent, 'name_question'));

if ($hasTermFaq) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Missing category FAQ from term meta (get_term_meta with faq).";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 6!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
