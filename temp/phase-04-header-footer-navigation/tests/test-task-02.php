<?php
/**
 * Test Runner for Task 4.2: پیاده‌سازی Nav Walkers اختصاصی برای مگامنو دسکتاپ و منوی موبایل
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

if (!class_exists('Walker_Nav_Menu')) {
    class Walker_Nav_Menu {
        public $tree_type = ['post_type', 'taxonomy', 'custom'];
        public $db_fields = ['parent' => 'menu_item_parent', 'id' => 'db_id'];
        public function start_lvl(&$output, $depth = 0, $args = null) {}
        public function end_lvl(&$output, $depth = 0, $args = null) {}
        public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0) {}
        public function end_el(&$output, $data_object, $depth = 0, $args = null) {}
    }
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-04 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$megaWalkerFile   = $themeDir . '/inc/Navigation/MegaMenuWalker.php';
$mobileWalkerFile = $themeDir . '/inc/Navigation/MobileMenuWalker.php';

// Check 1: کلاس‌های MegaMenuWalker و MobileMenuWalker وجود داشته و syntax معتبر باشد
echo "- Checking condition 1 (Walker classes existence and syntax)... ";
$files = [$megaWalkerFile, $mobileWalkerFile];
$allExist = true;

foreach ($files as $f) {
    if (!file_exists($f)) {
        $allExist = false;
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

if ($allExist && empty($errors)) {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    $hasMega = class_exists('\\ErfanSanat\\Theme\\Navigation\\MegaMenuWalker');
    $hasMobile = class_exists('\\ErfanSanat\\Theme\\Navigation\\MobileMenuWalker');
    if ($hasMega && $hasMobile) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Walker classes not loadable via autoloader.";
        echo "FAIL\n";
    }
} else {
    echo "FAIL\n";
}

// Check 2: تولید مارک‌آپ مگامنو منطبق بر کلاس‌ها و اتریبیوت‌های استاتیک
echo "- Checking condition 2 (MegaMenuWalker markup, panel classes & triggers)... ";
if (file_exists($megaWalkerFile)) {
    $content = file_get_contents($megaWalkerFile);
    $reqTerms = [
        'data-desktop-mega-trigger',
        'data-desktop-mega-panel',
        'group-hover',
        'start_el',
        'start_lvl',
    ];
    $missingTerms = [];
    foreach ($reqTerms as $t) {
        if (!str_contains($content, $t)) {
            $missingTerms[] = $t;
        }
    }
    if (empty($missingTerms)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "MegaMenuWalker missing: " . implode(', ', $missingTerms);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "MegaMenuWalker.php not found for condition 2.";
    echo "FAIL\n";
}

// Check 3: مارک‌آپ منوی کشویی موبایل (آکاردئون‌ها، data-mobile-acc-btn, data-mobile-acc-panel)
echo "- Checking condition 3 (MobileMenuWalker accordion attributes)... ";
if (file_exists($mobileWalkerFile)) {
    $content = file_get_contents($mobileWalkerFile);
    $reqMobile = [
        'data-mobile-acc-btn',
        'data-mobile-acc-panel',
        'start_el',
        'start_lvl',
    ];
    $missingMobile = [];
    foreach ($reqMobile as $m) {
        if (!str_contains($content, $m)) {
            $missingMobile[] = $m;
        }
    }
    if (empty($missingMobile)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "MobileMenuWalker missing: " . implode(', ', $missingMobile);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "MobileMenuWalker.php not found for condition 3.";
    echo "FAIL\n";
}

// Check 4: ثبت موقعیت‌های منو در Theme.php
echo "- Checking condition 4 (Menu positions registration in Theme.php)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    $menus = [
        'main-mega-menu',
        'mobile-menu',
        'footer-products-menu',
        'landing-menu',
    ];
    $missingMenus = [];
    foreach ($menus as $menu) {
        if (!str_contains($themeContent, $menu)) {
            $missingMenus[] = $menu;
        }
    }
    if (empty($missingMenus)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Theme.php missing nav menu positions: " . implode(', ', $missingMenus);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Theme.php not found.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 4!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-02:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
