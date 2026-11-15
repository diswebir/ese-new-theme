<?php
/**
 * Test Runner for Task 3.1: ثبت Native پست‌تایپ projects و تکسونومی‌های project_type و city
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

if (!function_exists('__')) {
    function __($t, $d = 'default') {
        return $t;
    }
}

if (!function_exists('_x')) {
    function _x($t, $c, $d = 'default') {
        return $t;
    }
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-03 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$projectsFile = $themeDir . '/inc/PostTypes/Projects.php';
$taxonomiesFile = $themeDir . '/inc/Taxonomies/ProjectTaxonomies.php';

// Check 1: فایل‌ها وجود داشته و کلاس‌ها در Autoloader قابل دسترسی باشند
echo "- Checking condition 1 (Classes Projects and ProjectTaxonomies existence)... ";
if (!file_exists($projectsFile) || !file_exists($taxonomiesFile)) {
    $passed = false;
    $errors[] = "Projects.php or ProjectTaxonomies.php does not exist.";
    echo "FAIL: files missing\n";
} else {
    require_once $themeDir . '/inc/Core/Autoloader.php';
    \ErfanSanat\Theme\Core\Autoloader::register();
    $hasProjects = class_exists('\\ErfanSanat\\Theme\\PostTypes\\Projects');
    $hasTax = class_exists('\\ErfanSanat\\Theme\\Taxonomies\\ProjectTaxonomies');
    if ($hasProjects && $hasTax) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Classes \\ErfanSanat\\Theme\\PostTypes\\Projects or ProjectTaxonomies not found.";
        echo "FAIL\n";
    }
}

// Check 2: بررسی آرگومان‌های ثبت CPT projects (slug => projects, with_front => false)
echo "- Checking condition 2 (CPT projects registration parameters)... ";
if (file_exists($projectsFile)) {
    $content = file_get_contents($projectsFile);
    $hasRegister = str_contains($content, 'register_post_type');
    $hasSlug = preg_match("/['\"]slug['\"]\s*=>\s*['\"]projects['\"]/", $content);
    $hasWithFront = preg_match("/['\"]with_front['\"]\s*=>\s*false/", $content);
    $hasSupports = str_contains($content, 'thumbnail') && str_contains($content, 'custom-fields');
    if ($hasRegister && $hasSlug && $hasWithFront && $hasSupports) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Projects.php missing correct register_post_type parameters (slug => projects, with_front => false).";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Projects.php not found for parameter inspection.";
    echo "FAIL\n";
}

// Check 3: بررسی ثبت تکسونومی‌های project_type و city با اسلاگ‌های دقیق
echo "- Checking condition 3 (Taxonomies project_type and city registration)... ";
if (file_exists($taxonomiesFile)) {
    $content = file_get_contents($taxonomiesFile);
    $hasRegisterTax = str_contains($content, 'register_taxonomy');
    $hasProjectType = str_contains($content, 'project_type');
    $hasCity = str_contains($content, 'city');
    $hasHierarchical = str_contains($content, "'hierarchical' => true") || str_contains($content, '"hierarchical" => true');
    if ($hasRegisterTax && $hasProjectType && $hasCity && $hasHierarchical) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "ProjectTaxonomies.php missing project_type or city registration.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "ProjectTaxonomies.php not found for taxonomy checks.";
    echo "FAIL\n";
}

// Check 4: بررسی فیلترهای ادمین و ستون کلید ترجمه same_key_hrefl
echo "- Checking condition 4 (Admin columns and taxonomy filters)... ";
if (file_exists($projectsFile)) {
    $content = file_get_contents($projectsFile);
    $hasColHook = str_contains($content, 'manage_projects_posts_columns');
    $hasHrefl = str_contains($content, 'same_key_hrefl');
    $hasFilterHook = str_contains($content, 'restrict_manage_posts');
    if ($hasColHook && $hasHrefl && $hasFilterHook) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "Projects.php missing manage_projects_posts_columns, same_key_hrefl, or restrict_manage_posts.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "Projects.php not found for admin filter checking.";
    echo "FAIL\n";
}

// Check 5: بررسی اتصال در Theme.php و سینتکس
echo "- Checking condition 5 (Theme.php integration and PHP lint)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$syntaxOk = true;
foreach ([$projectsFile, $taxonomiesFile, $themeFile] as $f) {
    if (file_exists($f)) {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $output = shell_exec($cmd);
        if (!str_contains($output, 'No syntax errors detected')) {
            $syntaxOk = false;
            $passed = false;
            $errors[] = "Syntax error in {$f}: {$output}";
        }
    }
}

if (file_exists($themeFile)) {
    $themeContent = file_get_contents($themeFile);
    if (!str_contains($themeContent, 'Projects::init()') || !str_contains($themeContent, 'ProjectTaxonomies::init()')) {
        $syntaxOk = false;
        $passed = false;
        $errors[] = "Theme.php does not boot Projects::init() or ProjectTaxonomies::init().";
    }
}

if ($syntaxOk) {
    echo "OK\n";
} else {
    echo "FAIL\n";
}

if ($passed && $syntaxOk) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 3!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
