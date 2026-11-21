<?php
/**
 * Test for Hero Section Style 1 Implementation.
 */

declare(strict_types=1);

$heroFile = __DIR__ . '/../template-parts/home/section-hero.php';

echo "Running Hero Section Style 1 Implementation Test...\n";

// Test 1: File existence
if (!file_exists($heroFile)) {
    echo "FAIL: section-hero.php does not exist.\n";
    exit(1);
}
echo "PASS: section-hero.php exists.\n";

$content = file_get_contents($heroFile);

// Test 2: PHP Syntax check
$output = [];
$returnCode = 0;
exec("php -l " . escapeshellarg($heroFile), $output, $returnCode);

if ($returnCode !== 0) {
    echo "FAIL: PHP syntax error in section-hero.php\n";
    echo implode("\n", $output) . "\n";
    exit(1);
}
echo "PASS: PHP syntax is valid.\n";

// Test 3: Style 1 elements in section-hero.php
$requiredTokens = [
    'CERTIFIED', // Certified tag from Style 1
    'border-slate-300', // Crisp engineering border on sub-bar
    'شرکت دانش‌بنیان',
    'عرفان صنعت اصفهان',
    'تولیدکننده تجهیزات نورپردازی شهری',
    'ESE',
];

$failed = false;
foreach ($requiredTokens as $token) {
    if (strpos($content, $token) === false) {
        echo "FAIL: Missing required Style 1 token: {$token}\n";
        $failed = true;
    }
}

if ($failed) {
    exit(1);
}
echo "PASS: All Style 1 tokens present in section-hero.php.\n";

// Test 4: Corner fillet SVGs preserved
if (strpos($content, '<svg viewBox="0 0 36 36"') === false) {
    echo "FAIL: Corner fillet SVGs are missing.\n";
    exit(1);
}
echo "PASS: Corner fillet SVGs preserved.\n";

echo "ALL TESTS PASSED!\n";
exit(0);
