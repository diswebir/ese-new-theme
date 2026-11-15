<?php
/**
 * Test Runner for Task 6.1: پیاده‌سازی صفحه تک‌محصول single-product.php با تمام متادیتاها و فرمت استعلامی
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-06 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$singleProductFile = $themeDir . '/woocommerce/single-product.php';
$prodPartsDir      = $themeDir . '/template-parts/product';

$requiredParts = [
    $singleProductFile,
    $prodPartsDir . '/gallery.php',
    $prodPartsDir . '/summary.php',
    $prodPartsDir . '/specs-table.php',
    $prodPartsDir . '/faq.php',
];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند
echo "- Checking condition 1 (Files existence and PHP syntax)... ";
$missingFiles = [];
$syntaxErrors = [];

foreach ($requiredParts as $f) {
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
    if (!empty($missingFiles)) $errors[] = "Missing product files: " . implode(', ', $missingFiles);
    if (!empty($syntaxErrors)) $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
}

// Check 2: نمایش گالری تصویر، عنوان انگلیسی english_titl و زیرعنوان zireonvan
echo "- Checking condition 2 (Gallery, english_titl and zireonvan)... ";
$allContent = '';
foreach ($requiredParts as $f) {
    if (file_exists($f)) {
        $allContent .= file_get_contents($f) . "\n";
    }
}

$hasEnglishTitle = str_contains($allContent, 'english_titl');
$hasSubtitle     = str_contains($allContent, 'zireonvan');
$hasGallery      = str_contains($allContent, 'galerry_produ') || str_contains($allContent, 'get_gallery_image_ids');

if ($hasEnglishTitle && $hasSubtitle && $hasGallery) {
    echo "OK\n";
} else {
    $passed = false;
    $missingMeta = [];
    if (!$hasEnglishTitle) $missingMeta[] = 'english_titl';
    if (!$hasSubtitle)     $missingMeta[] = 'zireonvan';
    if (!$hasGallery)      $missingMeta[] = 'gallery (galerry_produ / get_gallery_image_ids)';
    $errors[] = "Missing meta checks: " . implode(', ', $missingMeta);
    echo "FAIL\n";
}

// Check 3: پشتیبانی از حالت خرید آنلاین و استعلام قیمت (true_sale)
echo "- Checking condition 3 (true_sale and online purchase / inquiry toggle)... ";
$hasTrueSale = str_contains($allContent, 'true_sale');
$hasInquiry  = str_contains($allContent, 'استعلام') || str_contains($allContent, 'inquiry');

if ($hasTrueSale && $hasInquiry) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Missing true_sale check or inquiry support.";
    echo "FAIL\n";
}

// Check 4: جدول ۱۸ ویژگی فنی pa_*، مشخصات کلیدی product-feature، کاتالوگ PDF و FAQ
echo "- Checking condition 4 (pa_* attributes, product-feature, catalog PDF & FAQ)... ";
$hasAttributes = str_contains($allContent, 'pa_') || str_contains($allContent, 'get_attributes');
$hasFeatures   = str_contains($allContent, 'product-feature');
$hasCatalog    = str_contains($allContent, 'product-catalog-file') || str_contains($allContent, 'کاتالوگ');
$hasFaq        = str_contains($allContent, 'faq') && str_contains($allContent, 'name_question');

if ($hasAttributes && $hasFeatures && $hasCatalog && $hasFaq) {
    echo "OK\n";
} else {
    $passed = false;
    $missing = [];
    if (!$hasAttributes) $missing[] = 'pa_* / get_attributes';
    if (!$hasFeatures)   $missing[] = 'product-feature';
    if (!$hasCatalog)    $missing[] = 'product-catalog-file';
    if (!$hasFaq)        $missing[] = 'faq (name_question)';
    $errors[] = "Missing components: " . implode(', ', $missing);
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 6!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
