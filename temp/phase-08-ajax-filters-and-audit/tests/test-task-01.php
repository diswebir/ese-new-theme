<?php
/**
 * Test Runner for Task 8.1: پیاده‌سازی موتور جستجوی زنده ایجکس و فیلتر هوشمند محصولات و پروژه‌ها
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-08 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$searchHandlerFile = $themeDir . '/inc/Ajax/SearchHandler.php';
$filterHandlerFile = $themeDir . '/inc/Ajax/FilterHandler.php';
$liveFiltersJsFile = $themeDir . '/assets/js/live-filters.js';

$requiredFiles = [$searchHandlerFile, $filterHandlerFile, $liveFiltersJsFile];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند
echo "- Checking condition 1 (Files existence and PHP syntax)... ";
$missing = [];
$syntaxErrors = [];

foreach ($requiredFiles as $f) {
    if (!file_exists($f)) {
        $missing[] = basename($f);
    } elseif (pathinfo($f, PATHINFO_EXTENSION) === 'php') {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = basename($f) . ": {$out}";
        }
    }
}

if (!empty($missing)) {
    $passed = false;
    $errors[] = "Missing files: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} else {
    // Check product filter logic in FilterHandler
    $filterContent = file_get_contents($filterHandlerFile);
    $hasProductFilter = str_contains($filterContent, 'es_filter_products') || str_contains($filterContent, 'filterProducts');
    $hasCatTax        = str_contains($filterContent, 'product_cat');
    if ($hasProductFilter && $hasCatTax) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "FilterHandler missing es_filter_products or product_cat logic.";
        echo "FAIL\n";
    }
}

// Check 2: فیلتر ایجکس پروژه‌ها بر اساس نوع پروژه و شهر محل اجرا
echo "- Checking condition 2 (Project AJAX filter for project_type and city)... ";
if (file_exists($filterHandlerFile)) {
    $filterContent = file_get_contents($filterHandlerFile);
    $hasProjFilter = str_contains($filterContent, 'es_filter_projects') || str_contains($filterContent, 'filterProjects');
    $hasTypeTax    = str_contains($filterContent, 'project_type');
    $hasCityTax    = str_contains($filterContent, 'city');
    if ($hasProjFilter && $hasTypeTax && $hasCityTax) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "FilterHandler missing project filter or project_type/city taxonomies.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "FilterHandler.php missing.";
    echo "FAIL\n";
}

// Check 3: موتور جستجوی زنده ایجکس SearchHandler با امنیت و بهینه‌سازی
echo "- Checking condition 3 (Live AJAX SearchHandler with sanitization and security)... ";
if (file_exists($searchHandlerFile)) {
    $searchContent = file_get_contents($searchHandlerFile);
    $hasSearchAction = str_contains($searchContent, 'es_live_search');
    $hasSanitize     = str_contains($searchContent, 'sanitize_text_field');
    $hasJsonResp     = str_contains($searchContent, 'wp_send_json');
    if ($hasSearchAction && $hasSanitize && $hasJsonResp) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "SearchHandler missing live search action, sanitization or JSON response.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "SearchHandler.php missing.";
    echo "FAIL\n";
}

// Check 4: به‌روزرسانی خودکار URL مرورگر با History API بدون رفرش صفحه در live-filters.js
echo "- Checking condition 4 (History API and AJAX triggers in live-filters.js)... ";
if (file_exists($liveFiltersJsFile)) {
    $jsContent = file_get_contents($liveFiltersJsFile);
    $hasHistoryApi = str_contains($jsContent, 'history.pushState') || str_contains($jsContent, 'pushState');
    $hasFetchOrXhr = str_contains($jsContent, 'fetch') || str_contains($jsContent, 'XMLHttpRequest');
    if ($hasHistoryApi && $hasFetchOrXhr) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "live-filters.js missing history.pushState or fetch call.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "live-filters.js missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 8!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
