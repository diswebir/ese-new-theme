<?php
/**
 * Test for Task 2: Field Renderer Engine & Custom Admin Components
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 4) . '/');
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) { return htmlspecialchars((string)$text, ENT_QUOTES); }
    function esc_html($text) { return htmlspecialchars((string)$text, ENT_QUOTES); }
    function esc_textarea($text) { return htmlspecialchars((string)$text, ENT_QUOTES); }
    function esc_url($text) { return htmlspecialchars((string)$text, ENT_QUOTES); }
}

$themeDir = dirname(__DIR__, 2);
echo "[TEST START] Running tests for Admin Dashboard Task 2 in {$themeDir}...\n";
$passed = true;
$errors = [];

$rendererFile = $themeDir . '/inc/Admin/FieldRenderer.php';

// Check 1: Existence and syntax of FieldRenderer.php
echo "- Checking condition 1 (FieldRenderer file existence and syntax)... ";
if (!file_exists($rendererFile)) {
    $passed = false;
    $errors[] = "FieldRenderer.php does not exist.";
    echo "FAIL\n";
} else {
    $cmd = 'php -l ' . escapeshellarg($rendererFile) . ' 2>&1';
    $out = shell_exec($cmd);
    if (!str_contains($out, 'No syntax errors detected')) {
        $passed = false;
        $errors[] = "FieldRenderer.php has syntax error: {$out}";
        echo "FAIL\n";
    } else {
        echo "OK\n";
    }
}

// Check 2: Method availability and rendering output
echo "- Checking condition 2 (Rendering text, toggle, image, sortable, repeater)... ";
if (file_exists($rendererFile)) {
    require_once $rendererFile;
    if (class_exists('ErfanSanat\Theme\Admin\FieldRenderer')) {
        ob_start();

        // 1. Render text
        \ErfanSanat\Theme\Admin\FieldRenderer::renderField('site_title', ['type' => 'text', 'label' => 'نام سایت'], 'عرفان صنعت');

        // 2. Render toggle
        \ErfanSanat\Theme\Admin\FieldRenderer::renderField('back_to_top', ['type' => 'toggle', 'label' => 'بازگشت به بالا'], 1);

        // 3. Render image
        \ErfanSanat\Theme\Admin\FieldRenderer::renderField('logo_image', ['type' => 'image', 'label' => 'لوگو'], 'http://example.com/logo.png');

        // 4. Render sortable
        \ErfanSanat\Theme\Admin\FieldRenderer::renderSortable('home_sections_order', [
            'type' => 'sortable',
            'choices' => ['hero' => 'هیرو', 'story' => 'داستان'],
            'toggles' => ['hero' => 'section_hero_enabled', 'story' => 'section_story_enabled']
        ], 'hero,story');

        // 5. Render repeater
        \ErfanSanat\Theme\Admin\FieldRenderer::renderRepeater('faq_items', [
            'type' => 'repeater',
            'label' => 'سوالات متداول',
            'fields' => [
                'q' => ['type' => 'text', 'label' => 'پرسش'],
                'a' => ['type' => 'textarea', 'label' => 'پاسخ'],
            ]
        ], [['q' => 'سوال ۱', 'a' => 'پاسخ ۱']]);

        $rendered = ob_get_clean();

        $hasFieldWrapper = str_contains($rendered, 'es-field');
        $hasSortableItem = str_contains($rendered, 'es-sortable__item');
        $hasRepeaterRow  = str_contains($rendered, 'es-repeater__row');
        $hasImagePreview = str_contains($rendered, 'es-image__preview');

        if ($hasFieldWrapper && $hasSortableItem && $hasRepeaterRow && $hasImagePreview) {
            echo "OK\n";
        } else {
            $passed = false;
            $errors[] = "FieldRenderer output missing expected markup classes.";
            echo "FAIL\n";
        }
    } else {
        $passed = false;
        $errors[] = "FieldRenderer class not found.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "FieldRenderer.php missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] Task 2 satisfied 100%!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Errors occurred:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}
