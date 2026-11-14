<?php
/**
 * Quantity controls — native replacement for "WPC Product Quantity".
 *
 * Renders a +/- stepper with unit hints (متر، عدد، بسته) around WooCommerce's
 * real quantity input, plus JS-side min/max/step enforcement and price-per-unit
 * feedback. Bulk pricing tiers are shown when the product defines them.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Quantity stepper for single products and cart lines.
 */
final class Quantity implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		add_filter( 'woocommerce_quantity_input_args', array( $this, 'input_args' ), 10, 2 );
		add_action( 'woocommerce_before_quantity_input_field', array( $this, 'button_minus' ) );
		add_action( 'woocommerce_after_quantity_input_field', array( $this, 'button_plus' ) );

		/* Unit label + bulk tier table under the cart form. */
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'tier_table' ), 20 );
		add_action( 'woocommerce_after_add_to_cart_quantity', array( $this, 'unit_hint' ), 5 );
	}

	/**
	 * Stepper-friendly defaults (step 1, live min/max from stock).
	 *
	 * @param array<string, mixed> $args    Quantity arguments.
	 * @param \WC_Product          $product Product object.
	 * @return array<string, mixed>
	 */
	public function input_args( array $args, $product ): array {
		$args['step']    = 1;
		$args['min_value'] = max( 1, (int) ( $args['min_value'] ?? 1 ) );

		if ( $product instanceof \WC_Product && $product->managing_stock() ) {
			$max = $product->get_max_purchase_quantity();

			if ( $max > 0 ) {
				$args['max_value'] = (int) $max;
			}
		}

		/* Sold individually products cannot be stepped up. */
		if ( $product instanceof \WC_Product && $product->is_sold_individually() ) {
			$args['min_value'] = 1;
			$args['max_value'] = 1;
		}

		$args['classes'] = array_unique( array_merge( (array) ( $args['classes'] ?? array() ), array( 'qty', 'qty__input' ) ) );

		return $args;
	}

	/**
	 * Minus button (JS hooks it up, works as a no-JS-free progressive enhancement).
	 */
	public function button_minus(): void {
		printf(
			'<button type="button" class="qty__btn qty__btn--minus" data-qty-step="-1" aria-label="%s">%s</button>',
			esc_attr__( 'کاهش تعداد', 'erfansanat' ),
			'<span aria-hidden="true">−</span>'
		);
	}

	/**
	 * Plus button.
	 */
	public function button_plus(): void {
		printf(
			'<button type="button" class="qty__btn qty__btn--plus" data-qty-step="1" aria-label="%s">%s</button>',
			esc_attr__( 'افزایش تعداد', 'erfansanat' ),
			'<span aria-hidden="true">+</span>'
		);
	}

	/**
	 * Unit hint next to the quantity field (e.g. «بر اساس متر طول»).
	 */
	public function unit_hint(): void {
		$product_id = (int) get_the_ID();
		$unit       = (string) get_post_meta( $product_id, 'erfan_unit_label', true );

		if ( '' === $unit ) {
			return;
		}

		printf(
			'<span class="qty__unit text-sm text-content-muted">%s</span>',
			esc_html( $unit )
		);
	}

	/**
	 * Bulk pricing tiers, rendered when the product defines them via
	 * `erfan_bulk_tiers` (e.g. `10:850000; 50:790000` — quantity:price).
	 */
	public function tier_table(): void {
		$tiers = self::tiers( (int) get_the_ID() );

		if ( ! $tiers ) {
			return;
		}

		echo '<div class="mt-6 overflow-hidden rounded-lg border border-border">';
		echo '<table class="w-full text-sm"><caption class="bg-surface-muted px-4 py-2 text-right font-bold text-ink-900">' . esc_html__( 'قیمت‌های پلکانی', 'erfansanat' ) . '</caption><tbody>';

		foreach ( $tiers as $tier ) {
			printf(
				'<tr class="border-t border-border"><th scope="row" class="px-4 py-2 text-right font-medium text-content">%s</th><td class="px-4 py-2 text-left font-bold text-ink-900">%s</td></tr>',
				esc_html( $tier['label'] ),
				esc_html( $tier['price'] )
			);
		}

		echo '</tbody></table></div>';
	}

	/**
	 * Parse the bulk tier meta into labels + prices.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{label: string, price: string}>
	 */
	public static function tiers( int $product_id ): array {
		$raw = (string) get_post_meta( $product_id, 'erfan_bulk_tiers', true );

		if ( '' === trim( $raw ) ) {
			return array();
		}

		$tiers = array();

		foreach ( preg_split( '/[;\n]+/', $raw ) ?: array() as $row ) {
			$parts = array_map( 'trim', explode( ':', $row ) );

			if ( 2 !== count( $parts ) || ! is_numeric( $parts[0] ) ) {
				continue;
			}

			$tiers[] = array(
				'label' => sprintf(
					/* translators: %s: minimum quantity. */
					__( 'از %s عدد به بالا', 'erfansanat' ),
					erfan_number( (float) $parts[0] )
				),
				'price' => function_exists( 'wc_price' )
					? wp_strip_all_tags( wc_price( (float) $parts[1] ) )
					: erfan_number( (float) $parts[1] ),
				'qty'   => (float) $parts[0],
			);
		}

		usort(
			$tiers,
			static fn ( array $a, array $b ): int => $a['qty'] <=> $b['qty']
		);

		return $tiers;
	}
}
