<?php
/**
 * Taxonomy Template for product_cat.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

// Forward to the master WooCommerce archive-product template when WooCommerce is active
if (function_exists('wc_get_template') && (!function_exists('es_is_wc_active') || es_is_wc_active())) {
    wc_get_template('archive-product.php');
    return;
}

require get_theme_file_path('archive.php');
