<?php
/**
 * Test Suite for Product Card Switchable Styles & Streamlined Style 2
 * (BUG-CARD-01 to BUG-CARD-06)
 *
 * @package ErfanSanat\Theme\Tests
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

// Global stubs
global $mock_post_meta, $mock_theme_options;
$mock_post_meta = [];
$mock_theme_options = [];

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return (string) $text;
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($text) {
        return (string) $text;
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($text) {
        return (string) $text;
    }
}
if (!function_exists('get_the_ID')) {
    function get_the_ID() {
        return 101;
    }
}
if (!function_exists('get_the_title')) {
    function get_the_title($id = 0) {
        return 'ریسه فندقی هفت رنگ برنامه پذیر فول کالر ضد آب';
    }
}
if (!function_exists('get_permalink')) {
    function get_permalink($id = 0) {
        return 'http://ese-new-theme.test/product/pixel-hazelnut/';
    }
}
if (!function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($id = 0, $size = 'large') {
        return 'http://ese-new-theme.test/wp-content/uploads/pixel.jpg';
    }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        global $mock_post_meta;
        if ($key !== '') {
            return $mock_post_meta[$post_id][$key] ?? '';
        }
        return $mock_post_meta[$post_id] ?? [];
    }
}
if (!function_exists('es_asset')) {
    function es_asset($path = '') {
        return 'http://ese-new-theme.test/wp-content/themes/ese-new-theme/assets/' . ltrim($path, '/');
    }
}
if (!function_exists('es_opt')) {
    function es_opt($key = '', $default = '') {
        global $mock_theme_options;
        return $mock_theme_options[$key] ?? $default;
    }
}
if (!function_exists('wc_get_product')) {
    function wc_get_product($id = 0) {
        return new class {
            public function get_attribute($name) {
                if ($name === 'pa_ip-rating') {
                    return 'IP67';
                }
                return '';
            }
            public function is_purchasable() {
                return false;
            }
            public function get_price() {
                return 0;
            }
            public function get_price_html() {
                return '';
            }
        };
    }
}

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/ProductMetaboxes.php';
use ErfanSanat\Theme\Admin\OptionsSchema;

class ProductCardStyleTest {
    protected int $passed = 0;
    protected int $failed = 0;

    protected function assert(bool $condition, string $code, string $message): void {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$code}: {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$code}: {$message}\n";
        }
    }

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  AUDIT: STREAMLINED PRODUCT CARD STYLE 2 (BUG-CARD-01 to 06)    \n";
        echo "=================================================================\n\n";

        $this->testBugCard01OptionsSchemaHasCardSettings();
        $this->testBugCard02OptionsSchemaExcludesUnneededFooterMeta();
        $this->testBugCard03Style1RendersIpRatingAndBadge();
        $this->testBugCard04Style2HidesIpRatingAndTruncatesTitle();
        $this->testBugCard05Style2CompletelyExcludesFooterTextRow();
        $this->testBugCard06Style2GlassmorphicLayoutAndArrowNextToTitle();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    /**
     * BUG-CARD-01: OptionsSchema has product_card_style with choices style-1 and style-2.
     */
    protected function testBugCard01OptionsSchemaHasCardSettings(): void {
        $schema = OptionsSchema::getSchema();
        $wcPanels = $schema['woocommerce']['panels'] ?? [];

        $hasCardStyleField = false;

        foreach ($wcPanels as $panel) {
            $fields = $panel['fields'] ?? [];
            if (isset($fields['product_card_style'])) {
                $hasCardStyleField = ($fields['product_card_style']['type'] === 'select')
                    && isset($fields['product_card_style']['choices']['style-1'])
                    && isset($fields['product_card_style']['choices']['style-2']);
            }
        }

        $this->assert(
            $hasCardStyleField,
            'BUG-CARD-01',
            'OptionsSchema provides product_card_style with choices style-1 and style-2'
        );
    }

    /**
     * BUG-CARD-02: OptionsSchema cleanly excludes unneeded product_card_meta_key and default footer.
     */
    protected function testBugCard02OptionsSchemaExcludesUnneededFooterMeta(): void {
        $schema = OptionsSchema::getSchema();
        $wcPanels = $schema['woocommerce']['panels'] ?? [];

        $hasUnneededFields = false;

        foreach ($wcPanels as $panel) {
            $fields = $panel['fields'] ?? [];
            if (isset($fields['product_card_meta_key']) || isset($fields['product_card_default_footer'])) {
                $hasUnneededFields = true;
                break;
            }
        }

        $this->assert(
            !$hasUnneededFields,
            'BUG-CARD-02',
            'OptionsSchema cleanly excludes product_card_meta_key and product_card_default_footer'
        );
    }

    /**
     * BUG-CARD-03: card-product.php in Style 1 shows IP rating badge and footer text.
     */
    protected function testBugCard03Style1RendersIpRatingAndBadge(): void {
        global $mock_theme_options;
        $mock_theme_options['product_card_style'] = 'style-1';

        $args = ['style' => 'style-1'];
        ob_start();
        include __DIR__ . '/../template-parts/cards/card-product.php';
        $html = ob_get_clean();

        $hasIpRating = strpos($html, 'IP67') !== false || strpos($html, 'IP68') !== false;
        $hasFooterText = strpos($html, 'تولید کارخانه با عایق‌بندی') !== false;

        $this->assert(
            $hasIpRating && $hasFooterText,
            'BUG-CARD-03',
            'Style 1 renders IP rating badge and footer factory text on card'
        );
    }

    /**
     * BUG-CARD-04: card-product.php in Style 2 hides IP rating and applies single-line title truncation.
     */
    protected function testBugCard04Style2HidesIpRatingAndTruncatesTitle(): void {
        global $mock_theme_options;
        $mock_theme_options['product_card_style'] = 'style-2';

        $args = ['style' => 'style-2'];
        ob_start();
        include __DIR__ . '/../template-parts/cards/card-product.php';
        $html = ob_get_clean();

        $hidesIpRating = strpos($html, 'IP67') === false && strpos($html, 'IP68') === false;
        $hasSingleLineTitle = (strpos($html, 'truncate') !== false || strpos($html, 'line-clamp-1') !== false)
            && strpos($html, 'card-product--style-2') !== false;

        $this->assert(
            $hidesIpRating && $hasSingleLineTitle,
            'BUG-CARD-04',
            'Style 2 completely hides IP rating badge and truncates product title to single line with ellipsis'
        );
    }

    /**
     * BUG-CARD-05: card-product.php in Style 2 completely excludes the footer text row to minimize card height.
     */
    protected function testBugCard05Style2CompletelyExcludesFooterTextRow(): void {
        global $mock_theme_options;
        $mock_theme_options['product_card_style'] = 'style-2';

        $args = ['style' => 'style-2', 'id' => 101];
        ob_start();
        include __DIR__ . '/../template-parts/cards/card-product.php';
        $html = ob_get_clean();

        // Footer factory text and divider must be absent in Style 2
        $hasNoFooterText = strpos($html, 'تولید کارخانه با عایق‌بندی') === false;

        $this->assert(
            $hasNoFooterText,
            'BUG-CARD-05',
            'Style 2 completely removes the footer factory text row and divider for a compact low-profile card'
        );
    }

    /**
     * BUG-CARD-06: Style 2 uses crystal-clear transparent top gradient, glassmorphism panel, and arrow icon beside title.
     */
    protected function testBugCard06Style2GlassmorphicLayoutAndArrowNextToTitle(): void {
        global $mock_theme_options;
        $mock_theme_options['product_card_style'] = 'style-2';

        $args = ['style' => 'style-2', 'id' => 101];
        ob_start();
        include __DIR__ . '/../template-parts/cards/card-product.php';
        $html = ob_get_clean();

        // 1. Transparent gradient to prevent dark overlay over product image
        $hasClearGradient = strpos($html, 'to-transparent') !== false;

        // 2. Glassmorphism styling (backdrop-blur)
        $hasGlassmorphism = strpos($html, 'backdrop-blur') !== false;

        // 3. Arrow icon placed inside the title row (not lonely top row)
        $hasArrowNextToTitle = strpos($html, 'lucide-arrow-up-left') !== false
            && strpos($html, 'es-card-title-row') !== false;

        $this->assert(
            $hasClearGradient && $hasGlassmorphism && $hasArrowNextToTitle,
            'BUG-CARD-06',
            'Style 2 features crystal-clear image with to-transparent overlay, glassmorphism, and arrow button beside title'
        );
    }
}

$test = new ProductCardStyleTest();
$test->run();
