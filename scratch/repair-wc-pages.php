<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$pageId = get_option('woocommerce_myaccount_page_id');
echo "Updating page $pageId content to [woocommerce_my_account]...\n";

wp_update_post([
    'ID' => $pageId,
    'post_content' => '[woocommerce_my_account]',
]);

// Also check cart and checkout pages if they have corrupted frozen HTML
$cartId = get_option('woocommerce_cart_page_id');
if ($cartId) {
    $cartPost = get_post($cartId);
    if ($cartPost && str_contains($cartPost->post_content, 'ریسه بلوطی')) {
        echo "Repairing cart page (ID $cartId) to [woocommerce_cart]...\n";
        wp_update_post([
            'ID' => $cartId,
            'post_content' => '[woocommerce_cart]',
        ]);
    }
}

$checkoutId = get_option('woocommerce_checkout_page_id');
if ($checkoutId) {
    $checkoutPost = get_post($checkoutId);
    if ($checkoutPost && str_contains($checkoutPost->post_content, 'ریسه بلوطی')) {
        echo "Repairing checkout page (ID $checkoutId) to [woocommerce_checkout]...\n";
        wp_update_post([
            'ID' => $checkoutId,
            'post_content' => '[woocommerce_checkout]',
        ]);
    }
}

echo "Done!\n";
