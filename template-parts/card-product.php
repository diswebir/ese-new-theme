<?php
/**
 * Product card.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\WooCommerce\ProductDisplay;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$post = get_post($id);
if (!$post instanceof WP_Post) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$thumb     = get_the_post_thumbnail($id, 'esp-card');
$product   = function_exists('wc_get_product') ? wc_get_product($id) : null;
$sub       = esp_bool('shop.show_subtitle', true) ? (string) Meta::get($id, 'zireonvan') : '';
$before    = (string) Meta::get($id, 'before-sale-c');
?>
<article class="esp-card-item">
    <a class="esp-card-item__media" href="<?php echo esc_url((string) $permalink); ?>">
        <?php
        echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (esp_bool('shop.sale_badge', true) && ProductDisplay::isSale($product, $id)) {
            echo '<span class="onsale">' . esc_html(esp_string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'))) . '</span>';
        }
        ?>
    </a>
    <div class="esp-card-item__body">
        <h3><a href="<?php echo esc_url((string) $permalink); ?>"><?php echo esc_html($title); ?></a></h3>
        <?php if ($sub !== '') : ?>
            <p class="esp-card-item__sub"><?php echo esc_html($sub); ?></p>
        <?php endif; ?>
        <?php
        if ($product && !esp_bool('shop.catalog_mode', false)) {
            echo '<div class="esp-card-item__price">';
            if ($before !== '') {
                echo '<s class="esp-price-before">' . esc_html($before) . '</s> ';
            }
            echo wp_kses_post($product->get_price_html());
            echo '</div>';
            if ($product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock()) {
                echo '<a class="esp-card-item__cart add_to_cart_button ajax_add_to_cart" href="' . esc_url($product->add_to_cart_url()) . '" data-quantity="1" data-product_id="' . esc_attr((string) $id) . '" data-product_sku="' . esc_attr((string) $product->get_sku()) . '" rel="nofollow">';
                echo esc_html($product->add_to_cart_text());
                echo '</a>';
            }
        } elseif (esp_bool('shop.catalog_mode', false) && esp_bool('shop.inquiry_enable', false)) {
            $url  = esp_string('header.cta_url');
            $text = esp_string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
            echo '<a class="esp-inquiry-btn" href="' . esc_url($url !== '' ? $url : home_url('/contact')) . '">' . esc_html($text) . '</a>';
        }
        ?>
    </div>
</article>
