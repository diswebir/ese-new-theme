<?php
/**
 * WooCommerce integration: layout wrappers, price formatting, notices.
 *
 * The shop keeps WooCommerce's own logic; this module only removes the markup
 * the theme now provides itself (breadcrumbs, page titles, sidebar) and makes
 * numbers Persian-friendly.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Global shop integration.
 */
final class WooCommerce implements Module {

	/**
	 * Attach hooks (all harmless when WooCommerce is inactive).
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
		remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
		remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );

		add_action( 'woocommerce_before_main_content', array( $this, 'open_wrapper' ), 5 );
		add_action( 'woocommerce_after_main_content', array( $this, 'close_wrapper' ), 50 );

		add_filter( 'woocommerce_show_page_title', '__return_false' );
		add_filter( 'woocommerce_product_loop_start', array( $this, 'loop_start' ) );
		add_filter( 'woocommerce_product_loop_end', array( $this, 'loop_end' ) );

		/* Persian digits for prices and numbers, when enabled. */
		add_filter( 'formatted_woocommerce_price', array( $this, 'persian_price' ), 10, 5 );
		add_filter( 'wc_price_args', array( $this, 'price_args' ) );
		add_filter( 'woocommerce_currency_symbol', array( $this, 'currency_label' ), 10, 2 );

		/* Notices styling hooks. */
		add_filter( 'wc_add_to_cart_message_html', array( $this, 'add_to_cart_message' ), 10 );

		/* Keep the shop catalogue paginated the same way as the archives. */
		add_filter( 'loop_shop_per_page', array( $this, 'per_page' ), 20 );
	}

	/**
	 * Open the theme's content wrapper on shop pages.
	 */
	public function open_wrapper(): void {
		echo '<div class="shell section--tight pt-10">';
	}

	/**
	 * Close the wrapper.
	 */
	public function close_wrapper(): void {
		echo '</div>';
	}

	/**
	 * Replace Woo's `<ul class="products">` with the theme grid.
	 *
	 * @param string $markup Original opener.
	 */
	public function loop_start( string $markup ): string {
		return '<ul class="products products-grid" data-results-grid data-context="product">';
	}

	/**
	 * Close the grid.
	 *
	 * @param string $markup Original closer.
	 */
	public function loop_end( string $markup ): string {
		return '</ul>';
	}

	/**
	 * Convert price digits to Persian when the option is enabled.
	 *
	 * @param string $formatted Formatted price.
	 * @param float  $price     Raw price.
	 * @param int    $decimals  Decimals.
	 * @param string $decimal_separator  Decimal separator.
	 * @param string $thousand_separator Thousands separator.
	 */
	public function persian_price( string $formatted, $price, $decimals, $decimal_separator, $thousand_separator ): string {
		if ( ! erfan_option( 'persian_digits', true ) ) {
			return $formatted;
		}

		return erfan_fa_digits( $formatted );
	}

	/**
	 * Price formatting arguments (Persian separators).
	 *
	 * @param array<string, mixed> $args Price arguments.
	 * @return array<string, mixed>
	 */
	public function price_args( array $args ): array {
		if ( ! erfan_option( 'persian_digits', true ) ) {
			return $args;
		}

		return $args;
	}

	/**
	 * Display "تومان" (or the configured label) instead of the raw symbol.
	 *
	 * @param string $symbol   Currency symbol.
	 * @param string $currency Currency code.
	 */
	public function currency_label( string $symbol, string $currency ): string {
		$label = (string) erfan_option( 'currency_label', __( 'تومان', 'erfansanat' ) );

		if ( '' === $label ) {
			return $symbol;
		}

		$html = wp_strip_all_tags( $symbol );

		/* Only rewrite when the shop is not using a custom HTML symbol. */
		if ( $html === $symbol ) {
			return $label;
		}

		return $symbol;
	}

	/**
	 * Compact "added to cart" message (the drawer shows the details).
	 *
	 * @param string $message Original message.
	 */
	public function add_to_cart_message( string $message ): string {
		return wp_kses_post( $message );
	}

	/**
	 * Products per page, driven by the theme option.
	 *
	 * @param int $per_page Default.
	 */
	public function per_page( int $per_page ): int {
		$configured = (int) erfan_option( 'shop_per_page', 12 );

		return $configured > 0 ? $configured : $per_page;
	}
}
