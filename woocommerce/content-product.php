<?php
/**
 * Product loop item.
 *
 * `Commerce\Products` removes WooCommerce's default loop actions (thumbnail,
 * title, price, add-to-cart) because the theme renders its own card. This
 * override keeps the `<li>` wrapper Woo expects and delegates the markup to
 * the theme card, so `woocommerce_before_shop_loop_item` /
 * `woocommerce_after_shop_loop_item` still fire for anything hooked there.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product || ! $product->exists() ) {
	return;
}

echo '<li ' . esc_attr( implode( ' ', wc_get_product_class( '', $product ) ) ) . '>';
do_action( 'woocommerce_before_shop_loop_item' );
get_template_part( 'templates/parts/card-product', null, array( 'post_id' => (int) $product->get_id() ) );
do_action( 'woocommerce_after_shop_loop_item' );
echo '</li>';
