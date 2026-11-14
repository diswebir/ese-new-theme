<?php
/**
 * Cart subtotal row (fragment target).
 *
 * @package ErfanSanat
 *
 * @var array{cart?: \WC_Cart} $args
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$cart = $cart ?? ( $args['cart'] ?? null );

if ( ! $cart instanceof \WC_Cart ) {
	return;
}
?>
<div class="cart-totals__row flex items-center justify-between" data-cart-subtotal data-fragment-root>
	<span class="cart-totals__label"><?php esc_html_e( 'جمع سبد خرید', 'erfansanat' ); ?></span>
	<strong class="cart-totals__value">
		<?php echo wp_kses_post( $cart->get_cart_subtotal() ); ?>
	</strong>
</div>
