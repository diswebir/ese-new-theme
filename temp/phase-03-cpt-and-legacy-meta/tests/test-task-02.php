<?php
/**
 * Test Runner for Task 3.2: ساخت متاباکس اختصاصی محصولات سازگار ۱۰۰٪ با کلیدهای دیتابیس زنده JetEngine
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
echo "[TEST START] Running tests for phase-03 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$productMetaboxesFile = $themeDir . '/inc/Admin/ProductMetaboxes.php';

// Check 1: فایل ProductMetaboxes.php وجود داشته و کلاس ProductMetaboxes لود شود
echo "- Checking condition 1 (ProductMetaboxes class existence)... ";
if (!file_exists($productMetaboxesFile)) {
    $passed = false;
    $errors[] = "inc/Admin/ProductMetaboxes.php does not exist.";
    echo "FAIL: file missing\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    if (class_exists('\\ErfanSanat\\Theme\\Admin\\ProductMetaboxes')) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Class \\ErfanSanat\\Theme\\Admin\\ProductMetaboxes not found.";
        echo "FAIL\n";
    }
}

// Check 2: بررسی کلیدهای متای صنعتی، کاتالوگ و فروش (با املای دقیق دیتابیس)
echo "- Checking condition 2 (Industrial & commercial exact meta keys)... ";
if (file_exists($productMetaboxesFile)) {
    $content = file_get_contents($productMetaboxesFile);
    $requiredKeys = [
        'gs1_id',
        'national_code',
        'hs_id',
        'isic_id',
        'cpc_id',
        'product_id',
        'zireonvan',
        'english_titl',
        'true_sale',
        'before-sale-c',
        'product-catalog-file',
        'galerry_produ'
    ];
    $missingKeys = [];
    foreach ($requiredKeys as $k) {
        if (!str_contains($content, $k)) {
            $missingKeys[] = $k;
        }
    }
    if (empty($missingKeys)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProductMetaboxes.php missing meta keys: " . implode(', ', $missingKeys);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProductMetaboxes.php not found for meta keys check.";
    echo "FAIL\n";
}

// Check 3: بررسی فیلدهای تکرارشونده و روابط (vaule_of_variable, product-feature, project-ids, usage_countr)
echo "- Checking condition 3 (Repeaters and Relations keys)... ";
if (file_exists($productMetaboxesFile)) {
    $content = file_get_contents($productMetaboxesFile);
    $requiredRepeaters = [
        'product-feature',
        'product-feature2_copy',
        'vaule_of_variable',
        'usage_product',
        'project-ids',
        'usage_countr'
    ];
    $missingRepeaters = [];
    foreach ($requiredRepeaters as $r) {
        if (!str_contains($content, $r)) {
            $missingRepeaters[] = $r;
        }
    }
    if (empty($missingRepeaters)) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProductMetaboxes.php missing repeaters/relations: " . implode(', ', $missingRepeaters);
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProductMetaboxes.php not found for repeaters check.";
    echo "FAIL\n";
}

// Check 4: بررسی متد ذخیره امن و Nonce
echo "- Checking condition 4 (Security: Nonce check and capability)... ";
if (file_exists($productMetaboxesFile)) {
    $content = file_get_contents($productMetaboxesFile);
    $hasNonce = str_contains($content, 'wp_verify_nonce');
    $hasCap = str_contains($content, 'edit_post');
    $hasSaveHook = str_contains($content, 'save_post');
    if ($hasNonce && $hasCap && $hasSaveHook) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProductMetaboxes.php missing security in saving (wp_verify_nonce, edit_post, or save_post).";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProductMetaboxes.php not found for security verification.";
    echo "FAIL\n";
}

// Check 5: یکپارچگی با Theme.php و عدم خطای نحو
echo "- Checking condition 5 (Theme.php integration and syntax check)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;

if (file_exists($productMetaboxesFile)) {
    $cmd = 'php -l ' . escapeshellarg($productMetaboxesFile) . ' 2>&1';
    $output = shell_exec($cmd);
    if (!str_contains($output, 'No syntax errors detected')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Syntax error in ProductMetaboxes.php: {$output}";
    }
} else {
    $syntaxOk = false;
}

if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    if (!str_contains($themeContent, 'ProductMetaboxes::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not boot ProductMetaboxes::init().";
    }
}

if ($syntaxOk) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

if ($passed && $syntaxOk) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 3!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-02:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
