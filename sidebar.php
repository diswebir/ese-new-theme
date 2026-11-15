<?php
/**
 * Shop / blog sidebar (widget areas registered in Setup).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$isShop = function_exists('is_woocommerce') && is_woocommerce() && !is_product();

if ($isShop) {
    if (!esp_bool('shop.sidebar', false) || !is_active_sidebar('shop')) {
        return;
    }
    echo '<aside id="secondary" class="esp-sidebar" role="complementary">';
    dynamic_sidebar('shop');
    echo '</aside>';
    return;
}

if (!esp_bool('blog.sidebar', true) || !is_active_sidebar('blog')) {
    return;
}

echo '<aside id="secondary" class="esp-sidebar" role="complementary">';
dynamic_sidebar('blog');
echo '</aside>';
