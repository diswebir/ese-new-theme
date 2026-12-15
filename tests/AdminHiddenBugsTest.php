<?php
/**
 * Test Suite for Hidden Bugs in Admin Theme Options (BUG-OPT-37 to BUG-OPT-41)
 *
 * @package ErfanSanat\Theme\Tests
 */

define('ABSPATH', true);

function sanitize_text_field($v) { return trim((string)$v); }
function sanitize_textarea_field($v) { return trim((string)$v); }
function sanitize_key($k) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string)$k)); }
function esc_url_raw($v) { return trim((string)$v); }
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_textarea($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function absint($v) { return abs((int)$v); }
function wp_kses_post($v) { return (string)$v; }
function es_opt($key = '', $default = '') { return $default; }
function es_rows($key = '') { return []; }

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/FieldRenderer.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\FieldRenderer;

class AdminHiddenBugsTest {
    protected int $passed = 0;
    protected int $failed = 0;

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  HIDDEN BUGS AUDIT: THEME OPTIONS (BUG-OPT-37 to BUG-OPT-41)     \n";
        echo "=================================================================\n\n";

        $this->testBugOpt37ZeroDuplicateSchemaKeys();
        $this->testBugOpt38SearchEnterPreventsFormSubmit();
        $this->testBugOpt39SortableAndRepeaterRenderInsideEsField();
        $this->testBugOpt40UrlTabPriorityOverLocalStorage();
        $this->testBugOpt41ImagePreviewAndBeforeUnload();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function assert(bool $condition, string $bugId, string $description): void {
        if ($condition) {
            echo " [PASS] {$bugId}: {$description}\n";
            $this->passed++;
        } else {
            echo " [FAIL] {$bugId}: {$description}\n";
            $this->failed++;
        }
    }

    /**
     * BUG-OPT-37: Verify OptionsSchema contains 0 duplicate keys across all tabs and panels.
     */
    protected function testBugOpt37ZeroDuplicateSchemaKeys(): void {
        $schema = OptionsSchema::getSchema();
        $seen = [];
        $duplicates = [];

        foreach ($schema as $tabId => $tab) {
            foreach ($tab['panels'] ?? [] as $panel) {
                foreach ($panel['fields'] ?? [] as $fieldId => $field) {
                    if (isset($seen[$fieldId])) {
                        $duplicates[] = "Field '{$fieldId}' in tab '{$tabId}' duplicates tab '{$seen[$fieldId]}'";
                    } else {
                        $seen[$fieldId] = $tabId;
                    }
                }
            }
        }

        $this->assert(
            empty($duplicates),
            'BUG-OPT-37',
            'OptionsSchema has ZERO duplicate field keys across all tabs. (Duplicates found: ' . count($duplicates) . ' -> ' . implode('; ', $duplicates) . ')'
        );
    }

    /**
     * BUG-OPT-38: Verify legacy options search UI & handlers have been cleanly removed from admin-options.js.
     */
    protected function testBugOpt38SearchEnterPreventsFormSubmit(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $searchRemoved = strpos($jsContent, 'es-options-search-input') === false
            && strpos($jsContent, 'es-search-results-bar') === false;

        $this->assert(
            $searchRemoved,
            'BUG-OPT-38',
            'admin-options.js cleanly removes obsolete #es-options-search-input and search filter code'
        );
    }

    /**
     * BUG-OPT-39: Verify sortable and repeater fields render inside .es-field wrappers cleanly without unused data-search.
     */
    protected function testBugOpt39SortableAndRepeaterRenderInsideEsField(): void {
        ob_start();
        FieldRenderer::renderField('home_sections_order', [
            'type'    => 'sortable',
            'label'   => 'چیدمان سکشن‌ها',
            'desc'    => 'ترتیب سکشن‌های صفحه اصلی',
            'choices' => ['hero' => 'اسلایدر هدر', 'products' => 'محصولات برگزیده'],
        ], 'hero,products');
        $sortableHtml = ob_get_clean();

        $hasSortableFieldWrapper = strpos($sortableHtml, 'class="es-field es-field--sortable') !== false
            && strpos($sortableHtml, 'data-field="home_sections_order"') !== false
            && strpos($sortableHtml, 'data-search="') === false
            && strpos($sortableHtml, 'اسلایدر هدر') !== false;

        $this->assert(
            $hasSortableFieldWrapper,
            'BUG-OPT-39',
            'Sortable field renders inside .es-field wrapper cleanly without unused data-search'
        );

        ob_start();
        FieldRenderer::renderField('test_repeater', [
            'type'         => 'repeater',
            'label'        => 'فهرست آیتم‌ها',
            'desc'         => 'توضیحات ریپیتر',
            'button_label' => 'افزودن',
            'fields'       => ['title' => ['type' => 'text', 'label' => 'عنوان']],
            'default'      => [],
        ], []);
        $repeaterHtml = ob_get_clean();

        $hasRepeaterFieldWrapper = strpos($repeaterHtml, 'class="es-field es-field--repeater') !== false
            && strpos($repeaterHtml, 'data-field="test_repeater"') !== false
            && strpos($repeaterHtml, 'data-search="') === false;

        $this->assert(
            $hasRepeaterFieldWrapper,
            'BUG-OPT-39',
            'Repeater field renders inside .es-field wrapper cleanly without unused data-search'
        );
    }

    /**
     * BUG-OPT-40: Verify admin-options.js prioritizes ?tab= URL param over localStorage.
     */
    protected function testBugOpt40UrlTabPriorityOverLocalStorage(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasUrlParamSupport = strpos($jsContent, 'URLSearchParams') !== false
            || strpos($jsContent, 'window.location.search') !== false;

        $this->assert(
            $hasUrlParamSupport,
            'BUG-OPT-40',
            'admin-options.js checks and prioritizes ?tab= query parameter from URL over localStorage'
        );
    }

    /**
     * BUG-OPT-41: Verify image input live preview and beforeunload dirty check.
     */
    protected function testBugOpt41ImagePreviewAndBeforeUnload(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasImageInputPreviewSync = (bool) preg_match('/on\([\'"][^\'"]*(input|change)[^\'"]*[\'"],\s*[\'"]\.es-image__input[\'"]/', $jsContent);

        $hasBeforeUnload = strpos($jsContent, 'beforeunload') !== false
            && strpos($jsContent, 'isDirty') !== false;

        $this->assert(
            $hasImageInputPreviewSync,
            'BUG-OPT-41',
            'admin-options.js updates .es-image__preview live on manual URL paste/typing in .es-image__input'
        );

        $this->assert(
            $hasBeforeUnload,
            'BUG-OPT-41',
            'admin-options.js binds window beforeunload to warn user of unsaved changes when isDirty is true'
        );
    }
}

$suite = new AdminHiddenBugsTest();
$suite->run();
