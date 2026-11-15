<?php
/**
 * Test Runner for Task 7.2: پیاده‌سازی وبلاگ، تک‌نوشته single.php، دسته‌ها و صفحات 404 و جستجو
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-07 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$homeFile     = $themeDir . '/home.php';
$singleFile   = $themeDir . '/single.php';
$categoryFile = $themeDir . '/category.php';
$searchFile   = $themeDir . '/search.php';
$notFoundFile = $themeDir . '/404.php';

$requiredFiles = [$homeFile, $singleFile, $categoryFile, $searchFile, $notFoundFile];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند
echo "- Checking condition 1 (Files existence, syntax and TOC in single.php)... ";
$missing = [];
$syntaxErrors = [];

foreach ($requiredFiles as $f) {
    if (!file_exists($f)) {
        $missing[] = basename($f);
    } else {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = basename($f) . ": {$out}";
        }
    }
}

if (!empty($missing)) {
    $passed = false;
    $errors[] = "Missing blog/single files: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} else {
    $singleContent = file_get_contents($singleFile);
    $hasToc        = str_contains($singleContent, 'سرفصل') || str_contains($singleContent, 'toc') || str_contains($singleContent, 'Table of Contents');
    $hasShare      = str_contains($singleContent, 'اشتراک') || str_contains($singleContent, 'share') || str_contains($singleContent, 'whatsapp');

    if ($hasToc && $hasShare) {
        echo "OK\n";
    } else {
        $passed = false;
        $missingParts = [];
        if (!$hasToc)   $missingParts[] = 'TOC (Table of Contents)';
        if (!$hasShare) $missingParts[] = 'Share buttons';
        $errors[] = "single.php missing: " . implode(', ', $missingParts);
        echo "FAIL\n";
    }
}

// Check 2: ثبت خودکار و افزایش شمارنده بازدید number2-viewc در هر بازدید یکتا
echo "- Checking condition 2 (Automatic increment of number2-viewc view counter)... ";
if (file_exists($singleFile)) {
    $singleContent = file_get_contents($singleFile);
    $hasCounter    = str_contains($singleContent, 'number2-viewc');
    if ($hasCounter) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "single.php missing view counter meta number2-viewc.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "single.php missing.";
    echo "FAIL\n";
}

// Check 3: صفحه 404 شکیل و صفحه نتایج جستجوی استاندارد
echo "- Checking condition 3 (404 and search templates)... ";
if (file_exists($notFoundFile) && file_exists($searchFile)) {
    $notContent = file_get_contents($notFoundFile);
    $seaContent = file_get_contents($searchFile);

    $has404    = str_contains($notContent, '404') || str_contains($notContent, 'یافت نشد');
    $hasSearch = str_contains($seaContent, 'get_search_query') || str_contains($seaContent, 'have_posts');

    if ($has404 && $hasSearch) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "404 or search template missing standard elements.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "404.php or search.php missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 7!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
