<?php
/**
 * Admin Typography & Font Coverage Test (BUG-FONT-32).
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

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

// Test 4: settings controls use the configurable admin font token.
$hasAdminFontToken = str_contains($cssContent, 'var(--es-admin-font, \'Vazirmatn\')');
assertCondition(
    'Theme Options typography follows the configurable admin font token',
    $hasAdminFontToken
);

// Test 5: only theme-owned wrappers are styled by the base admin stylesheet.
$hasScopedSelectors = str_contains($cssContent, '#es-theme-options-wrap')
    && !str_contains($cssContent, '#es-visual-studio-wrap')
    && !str_contains($cssContent, 'body.wp-admin,');
assertCondition(
    'Theme admin typography CSS is scoped exclusively to theme settings wrapper',
    $hasScopedSelectors
);

// Test 6: the admin font and its scope control the generated runtime CSS.
$themeOnlyCss = \ErfanSanat\Theme\Core\FontManager::buildAdminTypographyCss([
    'admin_font_family' => 'Vazirmatn',
    'admin_font_scope'  => 'theme_only',
]);
$allAdminCss = \ErfanSanat\Theme\Core\FontManager::buildAdminTypographyCss([
    'admin_font_family' => 'Vazirmatn',
    'admin_font_scope'  => 'all_admin',
]);
$disabledCss = \ErfanSanat\Theme\Core\FontManager::buildAdminTypographyCss([
    'admin_font_family' => 'Vazirmatn',
    'admin_font_scope'  => 'none',
]);
assertCondition(
    'theme_only limits admin font rules to theme-owned wrappers',
    str_contains($themeOnlyCss, '#es-theme-options-wrap')
        && !str_contains($themeOnlyCss, 'body.wp-admin')
);
assertCondition(
    'all_admin applies admin font rules to WordPress screens',
    str_contains($allAdminCss, 'body.wp-admin') && str_contains($allAdminCss, '#adminmenu')
);
assertCondition(
    'none uses the system stack instead of forcing Vazirmatn',
    str_contains($disabledCss, \ErfanSanat\Theme\Core\FontManager::SYSTEM_FONT_STACK)
        && !str_contains($disabledCss, 'body.wp-admin')
);

// Test 7: Dashicons protection is preserved
$hasDashiconsProtected = str_contains($cssContent, 'font-family: dashicons !important');
assertCondition(
    'Dashicons protection remains intact',
    $hasDashiconsProtected
);

// Test 8: admin options CSS is enqueued only on theme-owned admin screens.
$themeOptions = new \ErfanSanat\Theme\Admin\ThemeOptions();
$themeOptions->enqueueAdminAssets('woocommerce_page_product');
$leakedOnWooCommerce = isset($GLOBALS['__es_styles']['es-admin-options']);
$themeOptions->enqueueAdminAssets('toplevel_page_es-options');
$loadedOnOptions = isset($GLOBALS['__es_styles']['es-admin-options']);
assertCondition(
    'admin-options.css is not enqueued on WooCommerce screens but is enqueued on Theme Options',
    !$leakedOnWooCommerce && $loadedOnOptions
);

unset($GLOBALS['__es_styles']['es-admin-options']);
$themeOptions->enqueueAdminAssets('toplevel_page_es-options-v2');
assertCondition(
    'Removed Visual Studio screen (es-options-v2) no longer enqueues admin-options.css',
    !isset($GLOBALS['__es_styles']['es-admin-options'])
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
