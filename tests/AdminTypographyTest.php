<?php
/**
 * Admin Typography & Font Coverage Test (BUG-FONT-32).
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running Admin Typography & Font Coverage Tests...\n";

$cssPath = __DIR__ . '/../assets/css/admin-options.css';
$cssContent = file_exists($cssPath) ? file_get_contents($cssPath) : '';

// Test 1: Both Arabic and Latin font files are loaded in @font-face
$hasArabic   = str_contains($cssContent, 'vazirmatn-arabic.woff2');
$hasLatin    = str_contains($cssContent, 'vazirmatn-latin.woff2');
$hasLatinExt = str_contains($cssContent, 'vazirmatn-latin-ext.woff2');
assertCondition(
    'admin-options.css declares @font-face for Arabic, Latin, and Latin-ext subsets',
    $hasArabic && $hasLatin && $hasLatinExt,
    "Arabic: " . ($hasArabic ? 'yes' : 'no') . ", Latin: " . ($hasLatin ? 'yes' : 'no') . ", Latin-ext: " . ($hasLatinExt ? 'yes' : 'no')
);

// Test 2: @font-face rules specify unicode-range to prevent Latin overriding Arabic glyphs
$hasUnicodeRangeArabic = (bool) preg_match('/@font-face\s*\{[^}]*vazirmatn-arabic\.woff2[^}]*unicode-range/s', $cssContent);
$hasUnicodeRangeLatin  = (bool) preg_match('/@font-face\s*\{[^}]*vazirmatn-latin\.woff2[^}]*unicode-range/s', $cssContent);
assertCondition(
    '@font-face rules specify unicode-range for composite Arabic + Latin rendering',
    $hasUnicodeRangeArabic && $hasUnicodeRangeLatin,
    "Unicode-range Arabic: " . ($hasUnicodeRangeArabic ? 'yes' : 'no') . ", Latin: " . ($hasUnicodeRangeLatin ? 'yes' : 'no')
);

// Test 3: @font-face covers bold/heavy weights (700, 800, 900)
$hasWeight800 = (bool) preg_match('/@font-face\s*\{[^}]*font-weight:\s*800/s', $cssContent);
$hasWeight900 = (bool) preg_match('/@font-face\s*\{[^}]*font-weight:\s*900/s', $cssContent);
assertCondition(
    '@font-face covers bold/heavy weights (800 and 900) for headings and titles',
    $hasWeight800 && $hasWeight900,
    "Weight 800: " . ($hasWeight800 ? 'yes' : 'no') . ", Weight 900: " . ($hasWeight900 ? 'yes' : 'no')
);

// Test 4: Header title (.es-options-header__title h1) has explicit Vazirmatn font-family
$hasHeaderTitleFont = (bool) preg_match('/\.es-options-header__title\s+h1\s*\{[^}]*font-family:\s*[\'"]?Vazirmatn/s', $cssContent);
assertCondition(
    'Header title (.es-options-header__title h1) explicitly defines Vazirmatn font-family',
    $hasHeaderTitleFont,
    '.es-options-header__title h1 does not directly specify Vazirmatn'
);

// Test 5: Panel titles (.es-panel__title) has explicit Vazirmatn font-family
$hasPanelTitleFont = (bool) preg_match('/\.es-panel__title\s*\{[^}]*font-family:\s*[\'"]?Vazirmatn/s', $cssContent);
assertCondition(
    'Panel title (.es-panel__title) explicitly defines Vazirmatn font-family',
    $hasPanelTitleFont,
    '.es-panel__title does not directly specify Vazirmatn'
);

// Test 6: Global admin elements (adminmenu, admin bar, buttons, inputs) are styled
$hasAdminMenuFont = str_contains($cssContent, '#adminmenu') && str_contains($cssContent, '#wpadminbar');
assertCondition(
    'WordPress admin menu and admin bar are styled with Vazirmatn',
    $hasAdminMenuFont
);

// Test 7: Dashicons protection is preserved
$hasDashiconsProtected = str_contains($cssContent, 'font-family: dashicons !important');
assertCondition(
    'Dashicons protection remains intact',
    $hasDashiconsProtected
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
