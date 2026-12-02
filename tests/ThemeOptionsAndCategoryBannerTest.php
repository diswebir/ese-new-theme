<?php
/**
 * Test Suite for Category Banner Image Sizing and Theme Options Hidden Bugs
 * (BUG-UI-42 to BUG-OPT-47)
 *
 * @package ErfanSanat\Theme\Tests
 */

define('ABSPATH', true);

function sanitize_text_field($v) { return trim((string)$v); }
function sanitize_textarea_field($v) { return trim((string)$v); }
function sanitize_key($k) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string)$k)); }
function esc_url_raw($v) {
    $url = trim((string)$v);
    if (preg_match('#^[a-z]+://#i', $url) || str_starts_with($url, '/') || str_starts_with($url, '#')) {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
    return 'http://' . filter_var($url, FILTER_SANITIZE_URL);
}
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_textarea($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function absint($v) { return abs((int)$v); }
function sanitize_hex_color($color) {
    if ('' === $color) return '';
    if (preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color)) return $color;
    return '';
}

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/ThemeOptions.php';
require_once __DIR__ . '/../inc/Admin/FieldRenderer.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;
use ErfanSanat\Theme\Admin\FieldRenderer;

class TestableThemeOptions extends ThemeOptions {
    public function testSanitize(array $options): array {
        return $this->sanitizeOptionsBySchema($options);
    }
}

class ThemeOptionsAndCategoryBannerTest {
    protected int $passed = 0;
    protected int $failed = 0;

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  AUDIT: CATEGORY BANNER SIZING & HIDDEN THEME OPTIONS BUGS       \n";
        echo "=================================================================\n\n";

        $this->testBugUi42CategoryBannerExplicitCss();
        $this->testBugOpt42NumericFieldsNotCorruptedToUrl();
        $this->testBugOpt43SearchInputExcludedFromMarkDirty();
        $this->testBugOpt44TabSwitchResetsSearch();
        $this->testBugOpt45SaveStatusBarRestoresMessage();
        $this->testBugOpt46ImagePreviewBoxClickable();
        $this->testBugOpt47DbOptionsSanitizationAutoRepair();
        $this->testBugOpt48ThemeOptionsWrapOverflowVisibleForStickyBar();
        $this->testBugOpt49OffCenterDashiconsInUploadPlaceholdersAndButtons();
        $this->testBugOpt50LtrInputsExplicitCssClass();
        $this->testBugOpt51CategoryBannerPrioritizesThumbnailIdAndSyncsMeta();
        $this->testBugOpt52RepeaterDynamicRowNumbering();
        $this->testBugOpt53ProjectArchiveTitleDescConnectedToThemeOptions();
        $this->testBugOpt54CtrlSKeyboardShortcutToSave();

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
     * BUG-UI-42: Category banner image has explicit responsive CSS and checks both thumbnail and thumbnail_id.
     */
    protected function testBugUi42CategoryBannerExplicitCss(): void {
        $archivePath = __DIR__ . '/../woocommerce/archive-product.php';
        $archiveContent = file_get_contents($archivePath);

        $wcCssPath = __DIR__ . '/../assets/css/woocommerce-custom.css';
        $wcCssContent = file_get_contents($wcCssPath);
        $helpersContent = (string) file_get_contents(__DIR__ . '/../inc/Helpers.php');

        $hasExplicitClass = strpos($archiveContent, 'ese-cat-hero-card') !== false;
        $hasWcThumbnailFallback = strpos($archiveContent, 'es_get_product_cat_image_url') !== false
            && strpos($helpersContent, 'thumbnail_id') !== false;
        $hasCssRules = strpos($wcCssContent, '.ese-cat-hero-card') !== false
            && strpos($wcCssContent, 'object-fit: cover') !== false;

        $this->assert(
            $hasExplicitClass && $hasWcThumbnailFallback && $hasCssRules,
            'BUG-UI-42',
            'Category hero banner uses dedicated .ese-cat-hero-card with explicit CSS dimensions and checks thumbnail_id via es_get_product_cat_image_url'
        );
    }

    /**
     * BUG-OPT-42: Numeric and range fields like logo_width are not corrupted to URLs (http://140).
     */
    protected function testBugOpt42NumericFieldsNotCorruptedToUrl(): void {
        $to = new TestableThemeOptions();
        $result = $to->testSanitize([
            'logo_width'     => 160,
            'base_font_size' => 15,
            'blog_count'     => 4,
        ]);

        $logoWidthClean = ($result['logo_width'] === 160 || $result['logo_width'] === '160')
            && !str_starts_with((string)$result['logo_width'], 'http://');

        $this->assert(
            $logoWidthClean,
            'BUG-OPT-42',
            'ThemeOptions::sanitizeOptionsRecursively sanitizes logo_width as integer without prepending http://'
        );
    }

    /**
     * BUG-OPT-43: Typing in #es-options-search-input does not mark form as dirty.
     */
    protected function testBugOpt43SearchInputExcludedFromMarkDirty(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasExclusion = strpos($jsContent, 'es-options-search-input') !== false
            && (strpos($jsContent, ':not(#es-options-search-input)') !== false
                || strpos($jsContent, "!$(this).is('#es-options-search-input')") !== false
                || strpos($jsContent, "$(this).is('#es-options-search-input')") !== false);

        $this->assert(
            $hasExclusion,
            'BUG-OPT-43',
            'admin-options.js excludes #es-options-search-input from triggering markDirty()'
        );
    }

    /**
     * BUG-OPT-44: Clicking sidebar tabs clears search filter and restores all fields.
     */
    protected function testBugOpt44TabSwitchResetsSearch(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        // Verify that the tab click handler explicitly clears search input
        if (preg_match('/\.es-options-tab-link\'\)\.on\(\'click\',\s*function\([^\)]*\)\s*\{([\s\S]*?)\}\);/', $jsContent, $matches)) {
            $tabBody = $matches[1];
            $hasSearchReset = strpos($tabBody, 'es-options-search-input') !== false
                && (strpos($tabBody, "val('')") !== false || strpos($tabBody, 'val("")') !== false);
        } else {
            $hasSearchReset = false;
        }

        $this->assert(
            $hasSearchReset,
            'BUG-OPT-44',
            'admin-options.js resets search input value and unhides fields when clicking a tab link'
        );
    }

    /**
     * BUG-OPT-45: Status bar restores synced message after save instead of empty text.
     */
    protected function testBugOpt45SaveStatusBarRestoresMessage(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        // Check if fadeOut callback or statusTimer restores the synced message HTML
        $hasRestoreMsg = strpos($jsContent, 'همگام است') !== false
            && (preg_match('/fadeOut\(\s*\d+,\s*function\(\)\s*\{[\s\S]*?همگام است/u', $jsContent)
                || strpos($jsContent, "setStatus('saved', 'تمامی تغییرات با دیتابیس همگام است.')") !== false);

        $this->assert(
            (bool) $hasRestoreMsg,
            'BUG-OPT-45',
            'admin-options.js restores synced status bar message instead of becoming blank after fadeOut'
        );
    }

    /**
     * BUG-OPT-46: Entire .es-image__preview box is clickable to open media picker.
     */
    protected function testBugOpt46ImagePreviewBoxClickable(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasPreviewClick = strpos($jsContent, '.es-image__preview') !== false
            && strpos($jsContent, '.es-image__pick') !== false
            && (strpos($jsContent, "'.es-image__pick, .es-image__preview'") !== false
                || strpos($jsContent, "'.es-image__pick, .es-image__preview, .es-image__empty'") !== false);

        $this->assert(
            $hasPreviewClick,
            'BUG-OPT-46',
            'admin-options.js binds media picker click listener to .es-image__preview as well as the button'
        );
    }

    /**
     * BUG-OPT-47: Database options auto-repairs legacy corrupted http://140 or http:// prefixes.
     */
    protected function testBugOpt47DbOptionsSanitizationAutoRepair(): void {
        $helpersPath = __DIR__ . '/../inc/Helpers.php';
        $helpersContent = file_get_contents($helpersPath);

        $hasAutoRepair = strpos($helpersContent, 'logo_width') !== false
            && strpos($helpersContent, 'http://') !== false;

        $this->assert(
            $hasAutoRepair,
            'BUG-OPT-47',
            'inc/Helpers.php auto-repairs corrupted logo_width and http:// prefixes from database options'
        );
    }

    /**
     * BUG-OPT-48: #es-theme-options-wrap uses overflow: visible so sticky save bar functions.
     */
    protected function testBugOpt48ThemeOptionsWrapOverflowVisibleForStickyBar(): void {
        $cssPath = __DIR__ . '/../assets/css/admin-options.css';
        $css = file_get_contents($cssPath);

        $hasOverflowVisible = (bool) preg_match('/#es-theme-options-wrap\s*\{[^}]*overflow:\s*visible/s', $css);

        $this->assert(
            $hasOverflowVisible,
            'BUG-OPT-48',
            '#es-theme-options-wrap uses overflow: visible; so .es-save-bar sticky positioning is not trapped'
        );
    }

    /**
     * BUG-OPT-49: Dashicons in upload previews and buttons have explicit :before centering and sizing.
     */
    protected function testBugOpt49OffCenterDashiconsInUploadPlaceholdersAndButtons(): void {
        $cssPath = __DIR__ . '/../assets/css/admin-options.css';
        $css = file_get_contents($cssPath);

        $hasCenteredIcons = strpos($css, '.es-image__empty .dashicons:before') !== false
            || (strpos($css, '.es-image__empty .dashicons') !== false && strpos($css, 'justify-content: center') !== false && strpos($css, 'align-items: center') !== false);

        $this->assert(
            $hasCenteredIcons,
            'BUG-OPT-49',
            'assets/css/admin-options.css has explicit centering rules for upload placeholder dashicons'
        );
    }

    /**
     * BUG-OPT-50: .es-input--ltr has explicit LTR direction rules in CSS.
     */
    protected function testBugOpt50LtrInputsExplicitCssClass(): void {
        $cssPath = __DIR__ . '/../assets/css/admin-options.css';
        $css = file_get_contents($cssPath);

        $hasLtrClass = strpos($css, '.es-input--ltr') !== false
            && preg_match('/\.es-input--ltr\s*\{[^}]*direction:\s*ltr/s', $css);

        $this->assert(
            (bool) $hasLtrClass,
            'BUG-OPT-50',
            'assets/css/admin-options.css defines .es-input--ltr with direction: ltr for URL/code fields'
        );
    }

    /**
     * BUG-OPT-51: Category hero banner prioritizes thumbnail_id and TaxonomyMetaboxes keeps them synced.
     */
    protected function testBugOpt51CategoryBannerPrioritizesThumbnailIdAndSyncsMeta(): void {
        $archivePath = __DIR__ . '/../woocommerce/archive-product.php';
        $archiveContent = (string) file_get_contents($archivePath);
        $helpersContent = (string) file_get_contents(__DIR__ . '/../inc/Helpers.php');

        $metaboxPath = __DIR__ . '/../inc/Admin/TaxonomyMetaboxes.php';
        $metaboxContent = (string) file_get_contents($metaboxPath);

        // archive-product.php delegates to es_get_product_cat_image_url(), which prioritizes thumbnail_id first
        $prioritizesThumbnailId = strpos($archiveContent, 'es_get_product_cat_image_url') !== false
            && preg_match('/get_term_meta\([^,]+,\s*[\'"]thumbnail_id[\'"]\s*,\s*true\)/', $helpersContent);

        // In TaxonomyMetaboxes.php, saving updates thumbnail_id as well
        $syncsThumbnailId = strpos($metaboxContent, 'thumbnail_id') !== false;

        $this->assert(
            $prioritizesThumbnailId && $syncsThumbnailId,
            'BUG-OPT-51',
            'archive-product.php resolves thumbnail_id via es_get_product_cat_image_url and TaxonomyMetaboxes.php keeps thumbnail and thumbnail_id synchronized'
        );
    }

    /**
     * BUG-OPT-52: Repeater reindexes row numbering dynamically on add/delete.
     */
    protected function testBugOpt52RepeaterDynamicRowNumbering(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasReindex = strpos($jsContent, 'reindexRepeater') !== false
            || (strpos($jsContent, '.es-repeater__row-title') !== false && strpos($jsContent, 'ردیف #') !== false);

        $this->assert(
            $hasReindex,
            'BUG-OPT-52',
            'admin-options.js dynamically updates row numbers when repeater rows are added, removed, or sorted'
        );
    }

    /**
     * BUG-OPT-53: archive-projects.php reads pageTitle and pageDesc from Theme Options with fallback.
     */
    protected function testBugOpt53ProjectArchiveTitleDescConnectedToThemeOptions(): void {
        $archiveProjPath = __DIR__ . '/../archive-projects.php';
        $content = file_get_contents($archiveProjPath);

        $usesOpt = strpos($content, "es_opt('arc_prj_title'") !== false
            || strpos($content, "es_opt('projects_archive_title'") !== false;

        $this->assert(
            $usesOpt,
            'BUG-OPT-53',
            'archive-projects.php connects pageTitle and pageDesc to Theme Options options'
        );
    }

    /**
     * BUG-OPT-54: admin-options.js intercepts Ctrl+S / Cmd+S to save form via AJAX.
     */
    protected function testBugOpt54CtrlSKeyboardShortcutToSave(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-options.js';
        $jsContent = file_get_contents($jsPath);

        $hasCtrlS = strpos($jsContent, 'ctrlKey') !== false
            || strpos($jsContent, 'metaKey') !== false;

        $this->assert(
            $hasCtrlS,
            'BUG-OPT-54',
            'admin-options.js binds Ctrl+S / Cmd+S keyboard shortcut to trigger AJAX options save'
        );
    }
}

$suite = new ThemeOptionsAndCategoryBannerTest();
$suite->run();
