<?php
/**
 * AJAX router.
 *
 * One place that owns every endpoint the front-end talks to, so nonce checks,
 * error shapes and capability handling stay consistent:
 *
 *   erfan_live_search      → LiveSearch::ajax()
 *   erfan_filter           → ArchiveFilters::ajax()
 *   erfan_tab_content      → render a whitelisted post/page fragment
 *   erfan_add_to_cart      → cart + fragments
 *   erfan_remove_cart_item → cart + fragments
 *   erfan_update_cart_item → cart + fragments
 *   erfan_contact          → Forms::ajax()
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Commerce\MiniCart;
use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and guards the theme's AJAX endpoints.
 */
final class Ajax implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		$routes = array(
			'erfan_live_search'      => array( LiveSearch::class, 'ajax' ),
			'erfan_filter'           => array( ArchiveFilters::class, 'ajax' ),
			'erfan_tab_content'      => array( $this, 'tab_content' ),
			'erfan_add_to_cart'      => array( $this, 'add_to_cart' ),
			'erfan_remove_cart_item' => array( $this, 'remove_cart_item' ),
			'erfan_update_cart_item' => array( $this, 'update_cart_item' ),
			'erfan_contact'          => array( Forms::class, 'ajax' ),
		);

		foreach ( $routes as $action => $callback ) {
			add_action( 'wp_ajax_' . $action, $callback );
			add_action( 'wp_ajax_nopriv_' . $action, $callback );
		}
	}

	/**
	 * Verify the theme nonce for every request.
	 */
	private function guard(): void {
		check_ajax_referer( 'erfan_sanat_ajax', 'nonce' );
	}

	/**
	 * Lazily render a tab panel from a same-site URL.
	 */
	public function tab_content(): void {
		$this->guard();

		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$id  = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';

		if ( '' === $url ) {
			wp_send_json_error( array( 'message' => __( 'نشانی نامعتبر است.', 'erfansanat' ) ), 400 );
		}

		/* Only same-host requests are allowed (SSRF guard). */
		$host    = (string) wp_parse_url( $url, PHP_URL_HOST );
		$allowed = array_unique(
			array_filter(
				array(
					(string) wp_parse_url( home_url(), PHP_URL_HOST ),
					(string) wp_parse_url( site_url(), PHP_URL_HOST ),
				)
			)
		);

		if ( '' === $host || ! in_array( $host, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسی به این نشانی مجاز نیست.', 'erfansanat' ) ), 403 );
		}

		$response = wp_safe_remote_get( $url, array( 'timeout' => 8 ) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => __( 'دریافت محتوا ممکن نشد.', 'erfansanat' ) ), 502 );
		}

		$html = (string) wp_remote_retrieve_body( $response );

		/* Extract the main content region when the remote page is a full document. */
		if ( preg_match( '#<div[^>]+class="[^"]*erfan-tab-source[^"]*"[^>]*>(.*?)</div>#is', $html, $matches ) ) {
			$html = $matches[1];
		}

		/* Strip scripts/forms before returning fragments. */
		$html = wp_kses_post( $html );
		$html = (string) preg_replace( '#<(script|form)\b[^>]*>.*?</\1>#is', '', $html );

		wp_send_json_success(
			array(
				'html' => $html,
				'id'   => $id,
			)
		);
	}

	/**
	 * Add a product (or variation) to the cart.
	 */
	public function add_to_cart(): void {
		$this->guard();

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'فروشگاه در دسترس نیست.', 'erfansanat' ) ), 400 );
		}

		$product_id   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? max( 1, (int) wp_unslash( $_POST['quantity'] ) ) : 1;

		if ( $product_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'محصول یافت نشد.', 'erfansanat' ) ), 400 );
		}

		if ( erfan_is_inquiry_only( $product_id ) ) {
			wp_send_json_error(
				array(
					'message'  => __( 'این محصول نیازمند استعلام قیمت است. فرم استعلام را تکمیل کنید.', 'erfansanat' ),
					'quoteUrl' => erfan_quote_url( $product_id ),
				),
				409
			);
		}

		$variation = array();

		if ( isset( $_POST['variation'] ) && is_array( $_POST['variation'] ) ) {
			foreach ( (array) wp_unslash( $_POST['variation'] ) as $key => $value ) {
				$variation[ sanitize_text_field( (string) $key ) ] = sanitize_text_field( (string) $value );
			}
		}

		$key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );

		if ( ! $key ) {
			$notices = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();
			$notice  = is_array( $notices ) && $notices ? (string) ( $notices[0]['notice'] ?? '' ) : '';

			if ( function_exists( 'wc_clear_notices' ) ) {
				wc_clear_notices();
			}

			wp_send_json_error(
				array(
					'message' => '' !== $notice ? wp_strip_all_tags( $notice ) : __( 'افزودن به سبد خرید ممکن نشد.', 'erfansanat' ),
				),
				409
			);
		}

		WC()->cart->calculate_totals();

		wp_send_json_success(
			array(
				'message'    => __( 'محصول به سبد خرید افزوده شد.', 'erfansanat' ),
				'fragments'  => MiniCart::fragments(),
				'cartCount'  => (int) WC()->cart->get_cart_contents_count(),
				'cartTotal'  => wp_strip_all_tags( (string) WC()->cart->get_cart_subtotal() ),
				'openDrawer' => (bool) erfan_option( 'open_mini_cart', true ),
			)
		);
	}

	/**
	 * Remove a line item.
	 */
	public function remove_cart_item(): void {
		$this->guard();

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'فروشگاه در دسترس نیست.', 'erfansanat' ) ), 400 );
		}

		$key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';

		if ( '' === $key ) {
			wp_send_json_error( array( 'message' => __( 'شناسهٔ سبد خرید نامعتبر است.', 'erfansanat' ) ), 400 );
		}

		WC()->cart->remove_cart_item( $key );
		WC()->cart->calculate_totals();

		wp_send_json_success(
			array(
				'message'   => __( 'محصول از سبد خرید حذف شد.', 'erfansanat' ),
				'fragments' => MiniCart::fragments(),
				'cartCount' => (int) WC()->cart->get_cart_contents_count(),
			)
		);
	}

	/**
	 * Update the quantity of one line item.
	 */
	public function update_cart_item(): void {
		$this->guard();

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'فروشگاه در دسترس نیست.', 'erfansanat' ) ), 400 );
		}

		$key      = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
		$quantity = isset( $_POST['quantity'] ) ? (int) wp_unslash( $_POST['quantity'] ) : 1;

		if ( '' === $key || $quantity < 0 ) {
			wp_send_json_error( array( 'message' => __( 'درخواست نامعتبر است.', 'erfansanat' ) ), 400 );
		}

		WC()->cart->set_quantity( $key, max( 0, $quantity ), true );
		WC()->cart->calculate_totals();

		wp_send_json_success(
			array(
				'message'   => __( 'سبد خرید به‌روزرسانی شد.', 'erfansanat' ),
				'fragments' => MiniCart::fragments(),
				'cartCount' => (int) WC()->cart->get_cart_contents_count(),
			)
		);
	}
}
