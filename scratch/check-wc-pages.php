<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$pages = [
    'shop' => get_option('woocommerce_shop_page_id'),
    'cart' => get_option('woocommerce_cart_page_id'),
    'checkout' => get_option('woocommerce_checkout_page_id'),
    'myaccount' => get_option('woocommerce_myaccount_page_id'),
];

foreach ($pages as $k => $id) {
    $p = get_post($id);
    echo "$k (ID $id): " . ($p ? $p->post_content : 'NOT FOUND') . "\n-------------------\n";
}
