<?php
/**
 * Test Runner for Task 5.2: اتصال سکشن‌های داینامیک به کوئری‌های بهینه و ساخت کارت‌های مشترک
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-05 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$cardsDir = $themeDir . '/template-parts/cards';
$homeDir  = $themeDir . '/template-parts/home';

$cardProduct = $cardsDir . '/card-product.php';
$cardProject = $cardsDir . '/card-project.php';
$cardPost    = $cardsDir . '/card-post.php';

// Check 1: کارت محصول card-product.php و اتصال ویترین به ووکامرس
echo "- Checking condition 1 (card-product.php and dynamic products query)... ";
if (file_exists($cardProduct)) {
    $cmd = 'php -l ' . escapeshellarg($cardProduct) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "Syntax error in card-product.php: {$out}";
        echo "FAIL\n";
    } else {
        $secProdFile = $homeDir . '/section-products-featured.php';
        $secContent = file_get_contents($secProdFile);
        $hasCardOrQuery = str_contains($secContent, 'card-product') || str_contains($secContent, 'WP_Query') || str_contains($secContent, 'get_template_part');
        if ($hasCardOrQuery) {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "section-products-featured.php not integrated with card-product or dynamic query.";
            echo "FAIL\n";
        }
    }
} else {
    $passed = false;
    $errors[] = "card-product.php does not exist.";
    echo "FAIL\n";
}

// Check 2: کارت پروژه card-project.php و اتصال گرید به پست‌تایپ projects
echo "- Checking condition 2 (card-project.php and dynamic projects query)... ";
if (file_exists($cardProject)) {
    $cmd = 'php -l ' . escapeshellarg($cardProject) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "Syntax error in card-project.php: {$out}";
        echo "FAIL\n";
    } else {
        $secProjFile = $homeDir . '/section-projects-grid.php';
        $secContent = file_get_contents($secProjFile);
        $hasCardOrQuery = str_contains($secContent, 'card-project') || str_contains($secContent, 'WP_Query') || str_contains($secContent, 'get_template_part');
        if ($hasCardOrQuery) {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "section-projects-grid.php not integrated with card-project or dynamic query.";
            echo "FAIL\n";
        }
    }
} else {
    $passed = false;
    $errors[] = "card-project.php does not exist.";
    echo "FAIL\n";
}

// Check 3: کارت نوشته وبلاگ card-post.php و اتصال به پست‌های آموزشی
echo "- Checking condition 3 (card-post.php and dynamic blog posts query)... ";
if (file_exists($cardPost)) {
    $cmd = 'php -l ' . escapeshellarg($cardPost) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "Syntax error in card-post.php: {$out}";
        echo "FAIL\n";
    } else {
        $secBlogFile = $homeDir . '/section-blog-preview.php';
        $secContent = file_get_contents($secBlogFile);
        $hasCardOrQuery = str_contains($secContent, 'card-post') || str_contains($secContent, 'WP_Query') || str_contains($secContent, 'get_template_part');
        if ($hasCardOrQuery) {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "section-blog-preview.php not integrated with card-post or dynamic query.";
            echo "FAIL\n";
        }
    }
} else {
    $passed = false;
    $errors[] = "card-post.php does not exist.";
    echo "FAIL\n";
}

// Check 4: اتصال اسلایدر هیرو، آمار و متن‌ها به تنظیمات داشبورد ادمین
echo "- Checking condition 4 (Theme options in section-hero and home sections)... ";
$heroFile = $homeDir . '/section-hero.php';
if (file_exists($heroFile)) {
    $heroContent = file_get_contents($heroFile);
    $hasOptions = str_contains($heroContent, 'es_option(') || str_contains($heroContent, 'es_asset(');
    if ($hasOptions) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "section-hero.php does not use es_option or es_asset.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "section-hero.php not found.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 5!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-02:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
