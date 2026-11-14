<?php
/**
 * Mini-cart drawer (header) with AJAX fragments.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;
use ErfanSanat\Core\View;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the cart drawer and its AJAX fragments.
 */
final class MiniCart implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp_footer', array( $this, 'render_drawer' ), 20 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'woo_fragments' ) );
	}

	/**
	 * Drawer markup, printed once in the footer.
	 */
	public function render_drawer(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		View::display( 'parts/mini-cart', array( 'cart' => WC()->cart ) );
	}

	/**
	 * Fragments keyed by CSS selector (the front-end swaps them 1:1).
	 *
	 * @return array<string, string>
	 */
	public static function fragments(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}

		$cart = WC()->cart;

		return array(
			'[data-cart-count]'       => (string) View::render( 'parts/cart-count', array( 'count' => (int) $cart->get_cart_contents_count() ) ),
			'[data-mini-cart-body]'   => (string) View::render( 'parts/mini-cart-body', array( 'cart' => $cart ) ),
			'[data-mini-cart-footer]' => (string) View::render( 'parts/mini-cart-footer', array( 'cart' => $cart ) ),
			'[data-cart-subtotal]'    => (string) View::render( 'parts/cart-subtotal', array( 'cart' => $cart ) ),
		);
	}

	/**
	 * WooCommerce's own AJAX hooks (used by third-party buttons) get fragments too.
	 *
	 * @param array<string, string> $fragments Existing fragments.
	 * @return array<string, string>
	 */
	public function woo_fragments( array $fragments ): array {
		return array_merge( $fragments, self::fragments() );
	}
}
