<?php
/**
 * CLI fixture: renders one product template part for a product with no SKU and no
 * product_id meta, so tests can assert on real output. Usage:
 *   ES_ROOT=<theme> ES_TPL=<relative template> php tests/fixtures/render-product-part.php
 * Optional: ES_STYLE=<card style> sets $args['style']; ES_SKU=<code> gives the product a real SKU.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once getenv('ES_ROOT') . '/tests/bootstrap.php';
if (!class_exists('WC_Product')) {
    class WC_Product {
        public function get_id() { return 77; }
        public function get_sku() { return (string) getenv('ES_SKU'); }
        public function get_rating_count() { return 0; }
        public function get_average_rating() { return 0; }
        public function is_in_stock() { return true; }
        public function is_purchasable() { return false; }
        public function is_type($t) { return false; }
        public function get_price_html() { return ''; }
        public function get_attributes() { return []; }
        public function __call($n, $a) { return null; }
    }
}
if (!function_exists('get_the_ID')) { function get_the_ID() { return 77; } }
if (!function_exists('wc_get_product')) { function wc_get_product($id = 0) { return new WC_Product(); } }
if (!function_exists('wc_get_cart_url')) { function wc_get_cart_url() { return '/cart/'; } }
if (getenv('ES_STYLE')) { $args = ['style' => (string) getenv('ES_STYLE')]; }
ob_start();
include getenv('ES_ROOT') . '/' . getenv('ES_TPL');
echo ob_get_clean();
