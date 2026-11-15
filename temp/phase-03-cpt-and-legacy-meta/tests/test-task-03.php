<?php
/**
 * Test Runner for Task 3.3: ساخت متاباکس اختصاصی پروژه‌ها، ترم متای product_cat و متای چندزبانه Hreflang
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

if (!function_exists('__')) {
    function __($t, $d = 'default') {
        return $t;
    }
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-03 task-03 in {$themeDir}...\n";
$passed = true;
$errors = [];

$projectMetaboxesFile  = $themeDir . '/inc/Admin/ProjectMetaboxes.php';
$taxonomyMetaboxesFile = $themeDir . '/inc/Admin/TaxonomyMetaboxes.php';

// Check 1: فایل‌ها وجود داشته و کلاس‌ها بارگذاری شوند
echo "- Checking condition 1 (ProjectMetaboxes & TaxonomyMetaboxes class existence)... ";
if (!file_exists($projectMetaboxesFile) || !file_exists($taxonomyMetaboxesFile)) {
    $passed = false;
    $errors[] = "ProjectMetaboxes.php or TaxonomyMetaboxes.php does not exist.";
    echo "FAIL: files missing\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    $hasPM = class_exists('\\ErfanSanat\\Theme\\Admin\\ProjectMetaboxes');
    $hasTM = class_exists('\\ErfanSanat\\Theme\\Admin\\TaxonomyMetaboxes');
    if ($hasPM && $hasTM) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Classes ProjectMetaboxes or TaxonomyMetaboxes not found.";
        echo "FAIL\n";
    }
}

// Check 2: بررسی کلیدهای گالری پروژه (دقت به foure-image)، finish-pro-time و mortabet_mahsole_2
echo "- Checking condition 2 (Project gallery, finish date and related products keys)... ";
if (file_exists($projectMetaboxesFile)) {
    $content = file_get_contents($projectMetaboxesFile);
    $requiredProjectKeys = [
        'second-image',
        'three-image',
        'foure-image',
        'five-image',
        'six-image',
        'finish-pro-time',
        'mortabet_mahsole_2'
    ];
    $missingKeys = [];
    foreach ($requiredProjectKeys as $k) {
        if (!str_contains($content, $k)) {
            $missingKeys[] = $k;
        }
    }
    if (empty($missingKeys)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProjectMetaboxes.php missing keys: " . implode(', ', $missingKeys);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProjectMetaboxes.php not found for key checks.";
    echo "FAIL\n";
}

// Check 3: بررسی فیلدهای متای product_cat (thumbnail و faq)
echo "- Checking condition 3 (product_cat term meta: thumbnail and faq)... ";
if (file_exists($taxonomyMetaboxesFile)) {
    $content = file_get_contents($taxonomyMetaboxesFile);
    $hasThumb = str_contains($content, 'thumbnail');
    $hasFaq = str_contains($content, 'faq') && str_contains($content, 'name_question') && str_contains($content, 'answer_question');
    $hasProductCat = str_contains($content, 'product_cat');
    if ($hasThumb && $hasFaq && $hasProductCat) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "TaxonomyMetaboxes.php missing thumbnail, faq (name_question/answer_question), or product_cat hook.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "TaxonomyMetaboxes.php not found for taxonomy checks.";
    echo "FAIL\n";
}

// Check 4: بررسی متادیتای چندزبانه Hreflang و شمارنده بازدید
echo "- Checking condition 4 (Hreflang meta keys & views counter)... ";
if (file_exists($projectMetaboxesFile)) {
    $content = file_get_contents($projectMetaboxesFile);
    $hreflangKeys = ['hrefmeta_fa', 'hrefmeta_en', 'hrefmeta_ar', 'same_key_hrefl'];
    $missingHrefl = [];
    foreach ($hreflangKeys as $h) {
        if (!str_contains($content, $h)) {
            $missingHrefl[] = $h;
        }
    }
    if (empty($missingHrefl)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProjectMetaboxes.php missing Hreflang keys: " . implode(', ', $missingHrefl);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProjectMetaboxes.php not found for Hreflang check.";
    echo "FAIL\n";
}

// Check 5: بررسی اتصال در Theme.php و عدم خطای نحو
echo "- Checking condition 5 (Theme.php integration and syntax check)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;

foreach ([$projectMetaboxesFile, $taxonomyMetaboxesFile, $themeFile] as $f) {
    if (file_exists($f)) {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $output = shell_exec($cmd);
        if (!str_contains($output, 'No syntax errors detected')) {
            $syntaxOk = false;
            $passed = false;
            $errors[] = "Syntax error in {$f}: {$output}";
        }
    } else {
        $syntaxOk = false;
    }
}

if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    if (!str_contains($themeContent, 'ProjectMetaboxes::init()') || !str_contains($themeContent, 'TaxonomyMetaboxes::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not boot ProjectMetaboxes::init() or TaxonomyMetaboxes::init().";
    }
}

if ($syntaxOk) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

if ($passed && $syntaxOk) {
    echo "\n[TEST PASSED] All conditions satisfied for task-03 in Phase 3!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-03:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
