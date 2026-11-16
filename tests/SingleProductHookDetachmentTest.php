<?php
/**
 * Test Single Product Hook Detachment.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

// Mock WordPress functions
$GLOBALS['wp_actions'] = [];
$GLOBALS['wp_removed_actions'] = [];

function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {
    $GLOBALS['wp_actions'][$tag][] = ['callback' => $callback, 'priority' => $priority];
}

function remove_action($tag, $callback, $priority = 10) {
    $GLOBALS['wp_removed_actions'][$tag][] = ['callback' => $callback, 'priority' => $priority];
}

function is_product() {
    return true;
}

require_once __DIR__ . '/../inc/Core/Theme.php';

$theme = new \ErfanSanat\Theme\Core\Theme();
$theme->unhookSingleProductSummary();

$removed = $GLOBALS['wp_removed_actions'];

$expected = [
    'woocommerce_before_single_product_summary' => [
        ['callback' => 'woocommerce_show_product_sale_flash', 'priority' => 10],
        ['callback' => 'woocommerce_show_product_images', 'priority' => 20],
    ],
    'woocommerce_single_product_summary' => [
        ['callback' => 'woocommerce_template_single_title', 'priority' => 5],
        ['callback' => 'woocommerce_template_single_rating', 'priority' => 10],
        ['callback' => 'woocommerce_template_single_price', 'priority' => 10],
        ['callback' => 'woocommerce_template_single_excerpt', 'priority' => 20],
        ['callback' => 'woocommerce_template_single_add_to_cart', 'priority' => 30],
        ['callback' => 'woocommerce_template_single_meta', 'priority' => 40],
        ['callback' => 'woocommerce_template_single_sharing', 'priority' => 50],
    ],
    'woocommerce_after_single_product_summary' => [
        ['callback' => 'woocommerce_output_product_data_tabs', 'priority' => 10],
        ['callback' => 'woocommerce_upsell_display', 'priority' => 15],
        ['callback' => 'woocommerce_output_related_products', 'priority' => 20],
    ],
];

$failed = false;
foreach ($expected as $hook => $actions) {
    if (!isset($removed[$hook])) {
        echo "FAIL: Hook {$hook} has no actions removed.\n";
        $failed = true;
        continue;
    }
    foreach ($actions as $act) {
        $found = false;
        foreach ($removed[$hook] as $rem) {
            if ($rem['callback'] === $act['callback'] && $rem['priority'] === $act['priority']) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            echo "FAIL: Action {$act['callback']} at priority {$act['priority']} was not removed from {$hook}.\n";
            $failed = true;
        }
    }
}

if (!$failed) {
    echo "SUCCESS: All 12 default visual WooCommerce hooks were correctly unhooked!\n";
    exit(0);
} else {
    exit(1);
}
