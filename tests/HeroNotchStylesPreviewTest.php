<?php
/**
 * Test for Hero Notch Styles Preview File.
 */

declare(strict_types=1);

$previewFile = __DIR__ . '/../preview-hero-styles.php';

echo "Running Hero Notch Styles Preview Test...\n";

// Test 1: File existence
if (!file_exists($previewFile)) {
    echo "FAIL: preview-hero-styles.php does not exist.\n";
    exit(1);
}
echo "PASS: File exists.\n";

$content = file_get_contents($previewFile);

// Test 2: Contains 3 distinct style identifiers
$hasStyle1 = strpos($content, 'style-1') !== false;
$hasStyle2 = strpos($content, 'style-2') !== false;
$hasStyle3 = strpos($content, 'style-3') !== false;

if (!$hasStyle1 || !$hasStyle2 || !$hasStyle3) {
    echo "FAIL: Must contain identifiers for style-1, style-2, and style-3.\n";
    exit(1);
}
echo "PASS: Contains 3 style variants.\n";

// Test 3: Essential brand copy in all variations
$requiredPhrases = [
    'شرکت دانش‌بنیان',
    'عرفان صنعت اصفهان',
    'تولیدکننده تجهیزات نورپردازی شهری',
    'ESE',
];

foreach ($requiredPhrases as $phrase) {
    if (strpos($content, $phrase) === false) {
        echo "FAIL: Missing required phrase: {$phrase}\n";
        exit(1);
    }
}
echo "PASS: Contains all required brand elements and typography.\n";

// Test 4: Interactive switcher UI
if (strpos($content, 'data-style-switch') === false && strpos($content, 'data-switch') === false) {
    echo "FAIL: Missing interactive switcher controls for live toggling.\n";
    exit(1);
}
echo "PASS: Contains interactive switcher controls.\n";

// Test 5: PHP Syntax check
$output = [];
$returnCode = 0;
exec("php -l " . escapeshellarg($previewFile), $output, $returnCode);

if ($returnCode !== 0) {
    echo "FAIL: PHP syntax error in preview-hero-styles.php\n";
    echo implode("\n", $output) . "\n";
    exit(1);
}
echo "PASS: PHP syntax is valid.\n";

echo "ALL TESTS PASSED!\n";
exit(0);
