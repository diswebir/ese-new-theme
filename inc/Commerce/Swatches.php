<?php
/**
 * Variation swatches — native replacement for the "Variation Swatches" plugin.
 *
 * Visual swatches (colour / image / label) are rendered next to WooCommerce's
 * real `<select>` fields, which stay in the DOM so WooCommerce keeps owning all
 * price, stock and validation logic. The client-side module mirrors selections
 * and availability.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Renders swatch markup for product attributes.
 */
final class Swatches implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'append_swatches' ), 20, 2 );
		add_filter( 'woocommerce_product_get_attributes', array( $this, 'nothing' ), 10, 2 );
	}

	/**
	 * No-op filter kept for symmetry/documentation of the integration point.
	 *
	 * @param array $attributes Product attributes.
	 * @param mixed $product    Product object.
	 * @return array
	 */
	public function nothing( $attributes, $product ): array {
		return (array) $attributes;
	}

	/**
	 * Append swatch controls after the native dropdown.
	 *
	 * @param string               $html    Dropdown markup.
	 * @param array<string, mixed> $args    Dropdown arguments.
	 */
	public function append_swatches( string $html, array $args ): string {
		$attribute = (string) ( $args['attribute'] ?? '' );
		$product   = $args['product'] ?? null;

		if ( '' === $attribute || ! $product instanceof \WC_Product ) {
			return $html;
		}

		$options = $args['options'] ?? array();

		if ( ! is_array( $options ) || ! $options ) {
			return $html;
		}

		$swatch_type = self::swatch_type( $attribute );
		$markup      = sprintf(
			'<div class="swatches swatches--%1$s mt-2" data-swatches="%2$s" role="group" aria-label="%3$s">',
			esc_attr( $swatch_type ),
			esc_attr( $attribute ),
			esc_attr( wc_attribute_label( $attribute, $product ) )
		);

		$selected = (string) ( $args['selected'] ?? '' );

		foreach ( $options as $option ) {
			$value = (string) $option;

			$term = self::term_for_option( $attribute, $value, $product );

			$label = $term instanceof \WP_Term ? $term->name : $value;

			$content = esc_html( $label );
			$extra   = '';

			if ( 'color' === $swatch_type ) {
				$color = self::color_for( $term, $label );

				if ( '' !== $color ) {
					$content = sprintf(
						'<span class="swatch__color" style="background-color:%s"></span><span class="screen-reader-text">%s</span>',
						esc_attr( $color ),
						esc_html( $label )
					);
				}
			} elseif ( 'image' === $swatch_type && $term instanceof \WP_Term ) {
				$image = erfan_term_thumbnail_url( (int) $term->term_id, 'erfan-product-thumb', $attribute );

				if ( '' !== $image ) {
					$content = sprintf(
						'<img src="%s" alt="%s" width="40" height="40" loading="lazy" decoding="async">',
						esc_url( $image ),
						esc_attr( $label )
					);
					$extra   = ' swatch--image';
				}
			}

			$markup .= sprintf(
				'<button type="button" class="swatch swatch--%1$s%2$s" data-swatch data-attribute="%3$s" data-value="%4$s" data-selected="%5$s" aria-pressed="%5$s" aria-label="%6$s">%7$s</button>',
				esc_attr( $swatch_type ),
				esc_attr( $extra ),
				esc_attr( $attribute ),
				esc_attr( $value ),
				$selected === $value ? 'true' : 'false',
				esc_attr( $label ),
				$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			);
		}

		$markup .= '<span class="screen-reader-text" role="status" data-swatch-status></span></div>';

		/**
		 * Filters the swatch markup.
		 *
		 * @param string $markup    Swatch HTML.
		 * @param string $attribute Attribute name.
		 * @param mixed  $product   Product object.
		 */
		$markup = (string) apply_filters( 'erfan_sanat/swatches/markup', $markup, $attribute, $product );

		return $html . $markup;
	}

	/**
	 * Determine the swatch style for an attribute.
	 *
	 *  • `pa_color`, `pa_colour` or any attribute whose name contains colour →
	 *    colour swatches.
	 *  • Attributes with term thumbnails → image swatches.
	 *  • Everything else → labelled buttons.
	 *
	 * @param string $attribute Attribute name.
	 */
	public static function swatch_type( string $attribute ): string {
		$slug = sanitize_title( $attribute );

		if ( preg_match( '/(color|colour|rang)/i', $slug ) ) {
			return 'color';
		}

		$type = (string) get_option( 'erfan_swatch_type_' . $slug, '' );

		/**
		 * Filters the swatch type for an attribute.
		 *
		 * @param string $type      color|image|label.
		 * @param string $attribute Attribute name.
		 */
		return (string) apply_filters( 'erfan_sanat/swatches/type', '' !== $type ? $type : 'auto', $attribute );
	}

	/**
	 * Resolve the term object behind an option value.
	 *
	 * @param string      $attribute Attribute name.
	 * @param string      $value     Option value.
	 * @param \WC_Product $product   Product.
	 */
	private static function term_for_option( string $attribute, string $value, \WC_Product $product ): ?\WP_Term {
		if ( ! taxonomy_exists( $attribute ) ) {
			return null;
		}

		$term = get_term_by( 'slug', sanitize_title( $value ), $attribute );

		return $term instanceof \WP_Term && ! is_wp_error( $term ) ? $term : null;
	}

	/**
	 * Colour value for a colour swatch: term meta → hex, else a hash of the name.
	 *
	 * @param \WP_Term|null $term  Term.
	 * @param string        $label Option label.
	 */
	private static function color_for( ?\WP_Term $term, string $label ): string {
		if ( $term instanceof \WP_Term ) {
			$hex = (string) get_term_meta( (int) $term->term_id, 'erfan_swatch_color', true );

			if ( preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $hex ) ) {
				return $hex;
			}

			$label = $term->name;
		}

		$map = array(
			'سفید'     => '#ffffff',
			'مشکی'     => '#111827',
			'قرمز'     => '#dc2626',
			'سبز'      => '#16a34a',
			'آبی'      => '#2563eb',
			'زرد'      => '#facc15',
			'نارنجی'   => '#f97316',
			'بنفش'     => '#7c3aed',
			'صورتی'    => '#ec4899',
			'فیروزه‌ای' => '#06b6d4',
			'نقره‌ای'   => '#cbd5e1',
			'طلایی'    => '#eab308',
			'گرافیتی'  => '#374151',
			'هفت رنگ'  => 'linear-gradient(90deg,#ef4444,#f59e0b,#22c55e,#3b82f6,#a855f7)',
			'فول کالر'  => 'linear-gradient(90deg,#ef4444,#f59e0b,#22c55e,#3b82f6,#a855f7)',
		);

		foreach ( $map as $needle => $color ) {
			if ( false !== mb_strpos( $label, $needle ) ) {
				return $color;
			}
		}

		return '';
	}
}
