<?php
/**
 * Test Runner for Task 4.1: پیاده‌سازی header.php و footer.php با حفظ ۱۰۰٪ ساختار DOM استاتیک
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-04 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$headerFile      = $themeDir . '/header.php';
$footerFile      = $themeDir . '/footer.php';
$siteHeaderFile  = $themeDir . '/template-parts/header/site-header.php';
$siteFooterFile  = $themeDir . '/template-parts/footer/site-footer.php';

// Check 1: وجود فایل‌ها و عدم خطای نحو
echo "- Checking condition 1 (Files existence and PHP syntax)... ";
$files = [$headerFile, $footerFile, $siteHeaderFile, $siteFooterFile];
$allFilesExist = true;

foreach ($files as $f) {
    if (!file_exists($f)) {
        $allFilesExist = false;
        $passed = false;
        $errors[] = "Missing file: " . basename($f);
    } else {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $output = shell_exec($cmd);
        if (!str_contains($output, 'No syntax errors detected')) {
            $passed = false;
            $errors[] = "Syntax error in " . basename($f) . ": {$output}";
        }
    }
}

if ($allFilesExist && empty($errors)) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

// Check 2: فراخوانی استاندارد wp_head(), body_class(), wp_body_open(), wp_footer()
echo "- Checking condition 2 (Standard WordPress hooks in header & footer)... ";
if (file_exists($headerFile) && file_exists($footerFile)) {
    $hContent = file_get_contents($headerFile);
    $fContent = file_get_contents($footerFile);

    $hasWpHead     = str_contains($hContent, 'wp_head()');
    $hasBodyClass  = str_contains($hContent, 'body_class(');
    $hasWpBodyOpen = str_contains($hContent, 'wp_body_open()');
    $hasWpFooter   = str_contains($fContent, 'wp_footer()');

    if ($hasWpHead && $hasBodyClass && $hasWpBodyOpen && $hasWpFooter) {
        echo "OK\n";
    } else {
        $passed = false;
        $missingHooks = [];
        if (!$hasWpHead) $missingHooks[] = 'wp_head()';
        if (!$hasBodyClass) $missingHooks[] = 'body_class()';
        if (!$hasWpBodyOpen) $missingHooks[] = 'wp_body_open()';
        if (!$hasWpFooter) $missingHooks[] = 'wp_footer()';
        $errors[] = "Missing core WP hooks: " . implode(', ', $missingHooks);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Header or footer file missing for hook check.";
    echo "FAIL\n";
}

// Check 3: حفظ اتریبیوت‌ها، کلاس‌های تیل‌ویند و شناسه‌های استاتیک در هدر و فوتر
echo "- Checking condition 3 (Exact DOM classes and data-attributes from static mirror)... ";
if (file_exists($siteHeaderFile) && file_exists($siteFooterFile)) {
    $shContent = file_get_contents($siteHeaderFile);
    $sfContent = file_get_contents($siteFooterFile);

    $requiredHeaderAttrs = [
        'data-navbar-header',
        'data-mega-menu-products',
        'data-desktop-mega-trigger="products"',
        'data-desktop-mega-panel="products"',
        'data-mega-menu-projects',
        'data-desktop-mega-trigger="projects"',
        'data-desktop-mega-panel="projects"',
        'data-search-modal-open',
        'data-search-modal',
        'data-mobile-menu',
        'data-mobile-sidebar',
    ];

    $missingHeaderAttrs = [];
    foreach ($requiredHeaderAttrs as $attr) {
        if (!str_contains($shContent, $attr)) {
            $missingHeaderAttrs[] = $attr;
        }
    }

    $requiredFooterAttrs = [
        'grid-Floor',
        'data-scroll-top',
        'ISO 9001:2015',
        'GS1',
    ];

    $missingFooterAttrs = [];
    foreach ($requiredFooterAttrs as $attr) {
        if (!str_contains($sfContent, $attr)) {
            $missingFooterAttrs[] = $attr;
        }
    }

    if (empty($missingHeaderAttrs) && empty($missingFooterAttrs)) {
        echo "OK\n";
    } else {
        $passed = false;
        if (!empty($missingHeaderAttrs)) {
            $errors[] = "Header missing attrs: " . implode(', ', $missingHeaderAttrs);
        }
        if (!empty($missingFooterAttrs)) {
            $errors[] = "Footer missing attrs: " . implode(', ', $missingFooterAttrs);
        }
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Site header or footer missing for DOM check.";
    echo "FAIL\n";
}

// Check 4: اتصال به es_option() و تزریق تگ‌های Hreflang
echo "- Checking condition 4 (Theme options integration & dynamic Hreflang tags)... ";
if (file_exists($headerFile) && file_exists($siteFooterFile)) {
    $hContent  = file_get_contents($headerFile);
    $sfContent = file_get_contents($siteFooterFile);

    $hasHreflang = str_contains($hContent, 'hreflang') || str_contains($hContent, 'hrefmeta_');
    $hasOptions  = str_contains($sfContent, 'es_option(');

    if ($hasHreflang && $hasOptions) {
        echo "OK\n";
    } else {
        $passed = false;
        if (!$hasHreflang) $errors[] = "header.php missing dynamic Hreflang meta tags.";
        if (!$hasOptions)  $errors[] = "site-footer.php missing es_option() calls.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Files missing for options/hreflang check.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 4!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
