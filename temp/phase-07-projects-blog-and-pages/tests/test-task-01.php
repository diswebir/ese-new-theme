<?php
/**
 * Test Runner for Task 7.1: پیاده‌سازی صفحه تک‌پروژه single-projects.php و آرشیوهای پروژه
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-07 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$singleProjFile = $themeDir . '/single-projects.php';
$archiveProj    = $themeDir . '/archive-projects.php';
$taxTypeFile    = $themeDir . '/taxonomy-project_type.php';
$taxCityFile    = $themeDir . '/taxonomy-city.php';

$requiredFiles = [$singleProjFile, $archiveProj, $taxTypeFile, $taxCityFile];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند + نمایش گالری، شهر، نوع و سال اجرا در single-projects.php
echo "- Checking condition 1 (Files existence, syntax, gallery keys & project metadata)... ";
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
    $errors[] = "Missing project files: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} else {
    $singleContent = file_get_contents($singleProjFile);
    $hasGalleryKeys = str_contains($singleContent, 'second-image') || str_contains($singleContent, 'foure-image');
    $hasYear        = str_contains($singleContent, 'finish-pro-time');
    $hasTaxonomies  = str_contains($singleContent, 'project_type') && str_contains($singleContent, 'city');

    if ($hasGalleryKeys && $hasYear && $hasTaxonomies) {
        echo "OK\n";
    } else {
        $passed = false;
        $missingMeta = [];
        if (!$hasGalleryKeys) $missingMeta[] = 'gallery keys (second-image/foure-image)';
        if (!$hasYear)        $missingMeta[] = 'finish-pro-time';
        if (!$hasTaxonomies)  $missingMeta[] = 'taxonomies project_type/city';
        $errors[] = "single-projects.php missing: " . implode(', ', $missingMeta);
        echo "FAIL\n";
    }
}

// Check 2: نمایش لیست محصولات ووکامرس استفاده‌شده در پروژه با لینک به محصول (mortabet_mahsole_2)
echo "- Checking condition 2 (Used products mortabet_mahsole_2 linking to products)... ";
if (file_exists($singleProjFile)) {
    $singleContent = file_get_contents($singleProjFile);
    $hasUsedProducts = str_contains($singleContent, 'mortabet_mahsole_2');
    $hasCardOrLink   = str_contains($singleContent, 'card-product') || str_contains($singleContent, 'get_permalink');
    if ($hasUsedProducts && $hasCardOrLink) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "single-projects.php missing mortabet_mahsole_2 or product linking.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "single-projects.php does not exist.";
    echo "FAIL\n";
}

// Check 3: کارکرد بی‌نقص آرشیوهای پروژه‌ها، نوع پروژه و شهرها با کارت اختصاصی
echo "- Checking condition 3 (Project archives with card-project and pagination)... ";
$allArchiveContent = '';
foreach ([$archiveProj, $taxTypeFile, $taxCityFile] as $f) {
    if (file_exists($f)) {
        $allArchiveContent .= file_get_contents($f) . "\n";
    }
}

$hasCardProj   = str_contains($allArchiveContent, 'card-project') || str_contains($allArchiveContent, 'archive-projects');
$hasPagination = str_contains($allArchiveContent, 'the_posts_pagination') || str_contains($allArchiveContent, 'paginate_links');

if ($hasCardProj && $hasPagination) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Project archives missing card-project or pagination.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 7!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
