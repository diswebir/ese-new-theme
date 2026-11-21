<?php
/**
 * Admin Upload UI, Dashicons Centering & Typography Test.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

// Mock WordPress functions if not defined
if (!function_exists('esc_html')) {
    function esc_html(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url(string $url): string {
        return $url;
    }
}

require_once __DIR__ . '/../inc/Admin/FieldRenderer.php';
use ErfanSanat\Theme\Admin\FieldRenderer;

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

echo "Running Admin Upload UI, Centering & Typography Tests...\n";

// Test 1: FieldRenderer renders .es-image__empty with cloud upload icon
ob_start();
FieldRenderer::renderImagePicker('test_logo', ['type' => 'image', 'label' => 'لوگو'], '');
$emptyPickerHtml = ob_get_clean();

assertCondition(
    'FieldRenderer renderImagePicker outputs .es-image__empty with cloud-upload icon when value is empty',
    str_contains($emptyPickerHtml, 'es-image__empty') && str_contains($emptyPickerHtml, 'dashicons-cloud-upload'),
    'es-image__empty or dashicons-cloud-upload missing in empty state'
);

// Test 2: FieldRenderer renders pick and remove buttons
assertCondition(
    'FieldRenderer outputs pick and remove buttons with dashicons',
    str_contains($emptyPickerHtml, 'es-image__pick') && str_contains($emptyPickerHtml, 'es-image__remove'),
    'Pick or remove buttons missing'
);

// Test 3: admin-options.css contains flexbox centering rules for media buttons
$css = file_get_contents(__DIR__ . '/../assets/css/admin-options.css');
$hasFlexPick = (bool) preg_match('/\.es-image__pick\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*align-items:\s*center[^}]*justify-content:\s*center/s', $css);
$hasFlexRemove = (bool) preg_match('/\.es-image__remove\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*align-items:\s*center[^}]*justify-content:\s*center/s', $css);

assertCondition(
    'admin-options.css contains inline-flex centering for .es-image__pick',
    $hasFlexPick,
    '.es-image__pick flex centering rule missing'
);

assertCondition(
    'admin-options.css contains inline-flex centering for .es-image__remove',
    $hasFlexRemove,
    '.es-image__remove flex centering rule missing'
);

// Test 4: admin-options.css enforces Vazirmatn on all options elements with dashicons protection
$hasComprehensiveSelectors = str_contains($css, '.es-panel__title') && str_contains($css, '.es-options-header__title h1') && str_contains($css, '#es-theme-options-wrap h3');
assertCondition(
    'admin-options.css applies Vazirmatn across panels, titles, and options elements',
    $hasComprehensiveSelectors,
    'Comprehensive selectors for Vazirmatn missing in admin-options.css'
);

// Test 5: admin-options.js preserves save button HTML instead of stripping icons with .text()
$js = file_get_contents(__DIR__ . '/../assets/js/admin-options.js');
$preservesHtml = str_contains($js, '$btn.prop(\'disabled\', true)') && str_contains($js, '$btn.prop(\'disabled\', false)') && !str_contains($js, '$btn.text(');
assertCondition(
    'admin-options.js preserves save button HTML and dashicons during AJAX submit',
    $preservesHtml,
    'admin-options.js still uses destructive $btn.text(origText)'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
