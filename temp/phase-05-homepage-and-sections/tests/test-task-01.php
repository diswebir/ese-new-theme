<?php
/**
 * Test Runner for Task 5.1: برش ۱۵ سکشن صفحه اصلی به template-parts/home/ و ساخت front-page.php
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-05 task-01 in {$themeDir}...\n";
$passed = true;
$errors = [];

$expectedSections = [
    'section-hero',
    'section-projects-filter',
    'section-projects-grid',
    'section-about-intro',
    'section-features',
    'section-timeline',
    'section-products-featured',
    'section-products-catalog',
    'section-services',
    'section-standards',
    'section-warranty-support',
    'section-clients',
    'section-blog-preview',
    'section-contact-cta',
    'section-branches-info',
];

$homeDir = $themeDir . '/template-parts/home';
$frontPage = $themeDir . '/front-page.php';

// Check 1: تجزیه کامل index.html به ۱۵ فایل قطعه در template-parts/home/
echo "- Checking condition 1 (All 15 section template parts existence & syntax)... ";
$missingFiles = [];
$syntaxErrors = [];

foreach ($expectedSections as $sec) {
    $file = "{$homeDir}/{$sec}.php";
    if (!file_exists($file)) {
        $missingFiles[] = "{$sec}.php";
    } else {
        $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = "{$sec}.php: {$out}";
        }
    }
}

if (empty($missingFiles) && empty($syntaxErrors)) {
    echo "OK\n";
} else {
    $passed = false;
    if (!empty($missingFiles)) {
        $errors[] = "Missing section files: " . implode(', ', $missingFiles);
    }
    if (!empty($syntaxErrors)) {
        $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    }
    echo "FAIL\n";
}

// Check 2: رندر پویای سکشن‌ها در front-page.php از طریق حلقه SectionManager
echo "- Checking condition 2 (front-page.php structure and SectionManager call)... ";
if (file_exists($frontPage)) {
    $fpContent = file_get_contents($frontPage);
    $cmd = 'php -l ' . escapeshellarg($frontPage) . ' 2>&1';
    $out = shell_exec($cmd);

    $hasHeader = str_contains($fpContent, 'get_header()');
    $hasFooter = str_contains($fpContent, 'get_footer()');
    $hasManager = str_contains($fpContent, 'SectionManager::renderAllActive') || str_contains($fpContent, 'renderAllActive');
    $syntaxOk = str_contains($out, 'No syntax errors detected');

    if ($hasHeader && $hasFooter && $hasManager && $syntaxOk) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "front-page.php missing get_header, get_footer, or SectionManager call.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "front-page.php not found.";
    echo "FAIL\n";
}

// Check 3: بررسی شناسه و اتریبیوت‌های حیاتی سکشن‌ها
echo "- Checking condition 3 (Critical section IDs and data-attributes)... ";
$attrChecks = [
    'section-hero.php'            => 'home',
    'section-projects-filter.php' => 'projects',
    'section-timeline.php'        => 'data-history-scroll-track',
    'section-services.php'        => 'data-services-section',
    'section-contact-cta.php'     => 'contact',
];

$attrFailures = [];
foreach ($attrChecks as $fName => $needle) {
    $filePath = "{$homeDir}/{$fName}";
    if (file_exists($filePath)) {
        $content = file_get_contents($filePath);
        if (!str_contains($content, $needle)) {
            $attrFailures[] = "{$fName} missing '{$needle}'";
        }
    } else {
        $attrFailures[] = "{$fName} missing";
    }
}

if (empty($attrFailures)) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Section attribute checks failed: " . implode(', ', $attrFailures);
    echo "FAIL\n";
}

// Check 4: استقلال ماژولار سکشن‌ها (تگ باز و بسته <section>)
echo "- Checking condition 4 (Modular isolation of section tags)... ";
$tagFailures = [];
foreach ($expectedSections as $sec) {
    $file = "{$homeDir}/{$sec}.php";
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $hasOpen = str_contains($content, '<section');
        $hasClose = str_contains($content, '</section>');
        if (!$hasOpen || !$hasClose) {
            $tagFailures[] = "{$sec}.php missing opening/closing <section>";
        }
    }
}

if (empty($tagFailures)) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Tag isolation issues: " . implode(', ', $tagFailures);
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01 in Phase 5!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
