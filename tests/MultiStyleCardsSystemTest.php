<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * Test Suite: Multi-Style Product & Project Cards System
 *
 * Verifies the 6 selected card styles (card-1, card-2, card-3, card-6, card-9, card-10),
 * per-section Theme Options in OptionsSchema, CSS definitions, AssetManager enqueue rules,
 * and call-site wiring across all listing templates.
 *
 * @package ErfanSanat\Theme\Tests
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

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
if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default') {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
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
        return 202;
    }
}
if (!function_exists('get_the_title')) {
    function get_the_title($id = 0) {
        return 'نمونه کارت تست عرفان صنعت';
    }
}
if (!function_exists('get_permalink')) {
    function get_permalink($id = 0) {
        return 'http://ese-new-theme.test/sample-item/';
    }
}
if (!function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($id = 0, $size = 'large') {
        return 'http://ese-new-theme.test/wp-content/uploads/sample.jpg';
    }
}
if (!function_exists('get_the_excerpt')) {
    function get_the_excerpt($id = 0) {
        return 'توضیح کوتاه نمونه برای بررسی رندر کارت.';
    }
}
if (!function_exists('get_the_date')) {
    function get_the_date($format = '', $id = 0) {
        return '1403';
    }
}
if (!function_exists('get_the_terms')) {
    function get_the_terms($id, $tax) {
        if ($tax === 'city') {
            return [(object) ['name' => 'اصفهان']];
        }
        if ($tax === 'project_type') {
            return [(object) ['name' => 'نورپردازی خیابان']];
        }
        return [];
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return false;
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
if (!function_exists('es_is_on')) {
    function es_is_on($key = '', $default = false) {
        $val = es_opt($key, $default);
        return $val === true || $val === 1 || $val === '1' || $val === 'true';
    }
}
if (!function_exists('es_fa_num')) {
    function es_fa_num($str) {
        return strtr((string) $str, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
    }
}
if (!function_exists('wc_get_product')) {
    function wc_get_product($id = 0) {
        return new class {
            public function get_attribute($name) { return $name === 'pa_ip-rating' ? 'IP68' : ''; }
            public function is_purchasable() { return true; }
            public function is_in_stock() { return true; }
            public function get_price() { return '18500000'; }
            public function get_regular_price() { return '18500000'; }
            public function get_sale_price() { return ''; }
            public function get_price_html() { return '۱۸,۵۰۰,۰۰۰ تومان'; }
            public function get_sku() { return 'ESE-1042'; }
            public function get_average_rating() { return 4.9; }
            public function get_short_description() { return 'توضیح کوتاه محصول صنعتی.'; }
        };
    }
}

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/ProductMetaboxes.php';
use ErfanSanat\Theme\Admin\OptionsSchema;

class MultiStyleCardsSystemTest {
    protected int $passed = 0;
    protected int $failed = 0;
    protected array $slugs = ['card-1', 'card-2', 'card-3', 'card-6', 'card-9', 'card-10'];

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
        echo "  TEST SUITE: MULTI-STYLE PRODUCT & PROJECT CARDS SYSTEM         \n";
        echo "=================================================================\n\n";

        $this->testMsc01OptionsSchemaAllSelectors();
        $this->testMsc02ProductCardRendersAll6Styles();
        $this->testMsc03ProjectCardRendersAll6Styles();
        $this->testMsc04CssDefinesAll6CardStyles();
        $this->testMsc05CallSitesPassResolvedStyles();
        $this->testMsc06AssetManagerEnqueuesOnAllCardPages();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function collectFields(array $schema): array {
        $all = [];
        foreach ($schema as $tab) {
            foreach (($tab['panels'] ?? []) as $panel) {
                foreach (($panel['fields'] ?? []) as $k => $v) {
                    $all[$k] = $v;
                }
            }
        }
        return $all;
    }

    protected function testMsc01OptionsSchemaAllSelectors(): void {
        $fields = $this->collectFields(OptionsSchema::getSchema());
        $requiredKeys = [
            'product_card_style',
            'project_card_style',
            'home_products_card_style',
            'home_projects_card_style',
            'shop_archive_product_card_style',
            'projects_archive_card_style',
            'sp_related_products_card_style',
            'sp_projects_card_style',
            'spr_used_products_card_style',
            'spr_related_projects_card_style',
            'archive_search_product_card_style',
            'archive_search_project_card_style',
        ];

        $allValid = true;
        foreach ($requiredKeys as $key) {
            if (!isset($fields[$key]['choices']) || ($fields[$key]['type'] ?? '') !== 'select') {
                $allValid = false;
                break;
            }
            foreach ($this->slugs as $slug) {
                if (!isset($fields[$key]['choices'][$slug])) {
                    $allValid = false;
                    break 2;
                }
            }
        }

        $this->assert(
            $allValid,
            'MSC-01',
            'OptionsSchema defines all 12 product/project card style selectors with all 6 card slugs'
        );
    }

    protected function testMsc02ProductCardRendersAll6Styles(): void {
        $themeDir = dirname(__DIR__);
        $ok = true;
        foreach ($this->slugs as $slug) {
            $num = str_replace('card-', '', $slug);
            $args = ['style' => $slug, 'id' => 202];
            ob_start();
            include $themeDir . '/template-parts/cards/card-product.php';
            $html = ob_get_clean();

            if (
                strpos($html, "ese-card--{$num}") === false
                || strpos($html, 'data-product-item="true"') === false
                || strpos($html, 'data-product-price') === false
                || strpos($html, 'نمونه کارت تست عرفان صنعت') === false
            ) {
                $ok = false;
                break;
            }
        }

        $this->assert(
            $ok,
            'MSC-02',
            'card-product.php renders all 6 styles with .ese-card--{num}, filter data attributes, and product content'
        );
    }

    protected function testMsc03ProjectCardRendersAll6Styles(): void {
        $themeDir = dirname(__DIR__);
        $ok = true;
        foreach ($this->slugs as $slug) {
            $num = str_replace('card-', '', $slug);
            $args = [
                'style' => $slug,
                'id' => 0,
                'title' => 'سقف نوری مکعبی',
                'type' => 'نورپردازی خیابان',
                'city' => 'اصفهان',
                'finish_time' => '1403/02',
                'permalink' => 'http://ese-new-theme.test/projects/cube/',
                'image' => 'http://ese-new-theme.test/wp-content/themes/ese-new-theme/assets/images/light-tunnel.jpg',
            ];
            ob_start();
            include $themeDir . '/template-parts/cards/card-project.php';
            $html = ob_get_clean();

            if (
                strpos($html, "ese-card--{$num}") === false
                || strpos($html, 'سقف نوری مکعبی') === false
                || strpos($html, 'اصفهان') === false
                || strpos($html, 'نورپردازی خیابان') === false
            ) {
                $ok = false;
                break;
            }
            if (
                $slug === 'card-3'
                && (strpos($html, 'ese-card--3__bottom-fillet--left') === false
                    || strpos($html, 'ese-card--3__bottom-fillet--right') === false)
            ) {
                $ok = false;
                break;
            }
        }

        $this->assert(
            $ok,
            'MSC-03',
            'card-project.php renders all 6 styles with .ese-card--{num}, city, project type, and title'
        );
    }

    protected function testMsc04CssDefinesAll6CardStyles(): void {
        $css = es_test_storefront_css();
        $ok = true;
        foreach (['1', '2', '3', '6', '9', '10'] as $num) {
            if (strpos($css, ".ese-card--{$num}") === false) {
                $ok = false;
                break;
            }
        }
        $this->assert(
            $ok,
            'MSC-04',
            'woocommerce-custom.css defines semantic classes for all 6 card styles'
        );
    }

    protected function testMsc05CallSitesPassResolvedStyles(): void {
        $themeDir = dirname(__DIR__);
        $checks = [
            '/template-parts/home/section-products-featured.php' => 'home_products_card_style',
            '/template-parts/home/section-projects-grid.php' => 'home_projects_card_style',
            '/woocommerce/archive-product.php' => 'shop_archive_product_card_style',
            '/archive-projects.php' => 'projects_archive_card_style',
            '/woocommerce/single-product.php' => 'sp_related_products_card_style',
            '/single-projects.php' => 'spr_used_products_card_style',
            '/archive.php' => 'archive_search_product_card_style',
            '/search.php' => 'archive_search_project_card_style',
            '/inc/Ajax/FilterHandler.php' => 'es_resolve_card_style',
        ];
        $ok = true;
        foreach ($checks as $rel => $needle) {
            $src = file_get_contents($themeDir . $rel);
            if (strpos($src, $needle) === false) {
                $ok = false;
                break;
            }
        }
        $this->assert(
            $ok,
            'MSC-05',
            'All 9 listing templates and FilterHandler resolve and pass per-section card style options'
        );
    }

    protected function testMsc06AssetManagerEnqueuesOnAllCardPages(): void {
        $src = file_get_contents(dirname(__DIR__) . '/inc/Core/AssetManager.php');
        $ok = strpos($src, "is_singular('projects')") !== false
            && strpos($src, 'is_search()') !== false
            && strpos($src, 'is_archive()') !== false;
        $this->assert(
            $ok,
            'MSC-06',
            'AssetManager enqueues woocommerce-custom.css on single projects, search, and archive pages'
        );
    }
}

$test = new MultiStyleCardsSystemTest();
$test->run();
