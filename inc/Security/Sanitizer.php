<?php
/**
 * Schema aware sanitisation.
 *
 * Every legacy meta key has exactly one sanitisation strategy, declared in
 * `meta_value()`. Anything that is not explicitly known falls back to a plain
 * text field, and view counters can never be written through this path.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Security;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitises request data before it reaches the database.
 */
final class Sanitizer implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'security.sanitizer';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Sanitisation is invoked explicitly by the meta save handler.
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing to boot.
	}

	/* ---------------------------------------------------------------------
	 * Scalar helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Single line plain text.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function text( mixed $value ): string {
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_text_field( (string) $value );
	}

	/**
	 * Multi line plain text without HTML.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function textarea( mixed $value ): string {
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Rich text limited to what a post may contain.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function html( mixed $value ): string {
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return wp_kses_post( (string) $value );
	}

	/**
	 * Absolute URL.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function url( mixed $value ): string {
		$value = self::text( $value );

		if ( '' === $value ) {
			return '';
		}

		return esc_url_raw( $value );
	}

	/**
	 * Numeric string that may contain a decimal separator (prices, sizes).
	 *
	 * Persian/Arabic digits are normalised to ASCII first so a value typed on
	 * a Persian keyboard still stores as a number.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function numeric( mixed $value ): string {
		$value = self::text( $value );

		if ( '' === $value ) {
			return '';
		}

		$value = self::to_ascii_digits( $value );
		$value = str_replace( array( ',', '٫' ), '', $value );

		if ( ! preg_match( '/-?\d+(?:\.\d+)?/', $value, $matches ) ) {
			return '';
		}

		return $matches[0];
	}

	/**
	 * Convert Persian and Arabic-Indic digits to ASCII digits.
	 *
	 * @param string $value Input string.
	 */
	public static function to_ascii_digits( string $value ): string {
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$latin   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

		return str_replace( array_merge( $persian, $arabic ), array_merge( $latin, $latin ), $value );
	}

	/**
	 * Strict `true` / `false` flag used by `true_sale`.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function true_false( mixed $value ): string {
		$value = strtolower( self::text( $value ) );

		return in_array( $value, Schema::TRUE_SALE_VALUES, true ) ? $value : 'true';
	}

	/* ---------------------------------------------------------------------
	 * ID collections
	 * ------------------------------------------------------------------ */

	/**
	 * Unique positive integers from any shape.
	 *
	 * @param mixed $value Raw value.
	 *
	 * @return list<int>
	 */
	public static function int_list( mixed $value ): array {
		return \ErfanSanatPro\Support\Meta::to_ids( $value );
	}

	/**
	 * Comma separated list of integers, used by `galerry_produ`.
	 *
	 * Legacy storage is a string, so the string is preserved.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function csv_ints( mixed $value ): string {
		$ids = self::int_list( $value );

		return implode( ',', $ids );
	}

	/**
	 * Integers that must reference an existing post of a given type.
	 *
	 * Stored as an array, exactly like the legacy JetEngine relation field.
	 *
	 * @param mixed  $value     Raw value.
	 * @param string $post_type Expected post type of the referenced posts.
	 *
	 * @return list<int>
	 */
	public static function post_ids( mixed $value, string $post_type ): array {
		$ids = array();

		foreach ( self::int_list( $value ) as $id ) {
			if ( $post_type === get_post_type( $id ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * Integers that must reference an existing term of a given taxonomy.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $taxonomy Expected taxonomy of the referenced terms.
	 *
	 * @return list<int>
	 */
	public static function term_ids( mixed $value, string $taxonomy ): array {
		$ids = array();

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return $ids;
		}

		foreach ( self::int_list( $value ) as $id ) {
			$term = get_term( $id, $taxonomy );

			if ( $term instanceof \WP_Term ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return $ids;
	}

	/* ---------------------------------------------------------------------
	 * Meta keys
	 * ------------------------------------------------------------------ */

	/**
	 * Sanitise a value for a known meta key.
	 *
	 * View counters are intentionally absent: they are written exclusively by
	 * the view counter service and can never be overwritten by a form post.
	 *
	 * @param string $key   Meta key.
	 * @param mixed  $value Raw value.
	 * @param string $type  Object type: `post`, `term` or `user`.
	 *
	 * @return mixed Sanitised value ready for `update_*_meta()`.
	 */
	public static function meta_value( string $key, mixed $value, string $type = 'post' ): mixed {
		if ( Schema::is_repeater( $key ) ) {
			return self::repeater_rows( $key, $value, $type );
		}

		if ( in_array( $key, Schema::PROJECT_IMAGE_KEYS, true ) ) {
			$ids = self::int_list( $value );

			return $ids[0] ?? '';
		}

		if ( in_array( $key, array_values( Schema::HREFLANG_KEYS ), true ) ) {
			return self::url( $value );
		}

		/**
		 * Filters the sanitised value of a meta key.
		 *
		 * @param mixed  $sanitised Sanitised value.
		 * @param mixed  $value     Raw value.
		 * @param string $key       Meta key.
		 * @param string $type      Object type.
		 */
		return apply_filters(
			'erfansanat/sanitize_meta_value',
			match ( $key ) {
				Schema::M_PROJECT_RELATED_PRODUCTS => self::post_ids( $value, Schema::POST_TYPE_PRODUCT ),
				Schema::M_PROJECT_FINISH_TIME      => self::text( $value ),
				Schema::M_PRODUCT_PROJECT_IDS      => self::post_ids( $value, Schema::POST_TYPE_PROJECT ),
				Schema::M_PRODUCT_USAGE_COUNTRY    => self::term_ids( $value, Schema::TAX_PROJECT_TYPE ),
				Schema::M_PRODUCT_GALLERY          => self::csv_ints( $value ),
				Schema::M_PRODUCT_CATALOG_FILE     => self::url( $value ),
				Schema::M_PRODUCT_BEFORE_SALE      => self::numeric( $value ),
				Schema::M_PRODUCT_TRUE_SALE        => self::true_false( $value ),
				Schema::M_PRODUCT_SUBTITLE         => self::text( $value ),
				Schema::M_PRODUCT_EN_TITLE         => self::text( $value ),
				Schema::M_PRODUCT_GS1,
				Schema::M_PRODUCT_NATIONAL_CODE,
				Schema::M_PRODUCT_HS,
				Schema::M_PRODUCT_ISIC,
				Schema::M_PRODUCT_CPC,
				Schema::M_PRODUCT_PRODUCT_ID        => self::text( $value ),
				default                            => self::text( $value ),
			},
			$value,
			$key,
			$type
		);
	}

	/**
	 * Sanitise submitted repeater rows into the canonical JetEngine shape.
	 *
	 * Accepts a JSON string (repeatable field posted as JSON by the admin JS)
	 * or an already decoded array of rows.
	 *
	 * @param string $key   Repeater meta key.
	 * @param mixed  $value Raw value.
	 * @param string $type  Object type.
	 *
	 * @return list<array<string, string>>
	 */
	public static function repeater_rows( string $key, mixed $value, string $type = 'post' ): array {
		$subfields = 'term' === $type
			? ( Schema::TERM_REPEATERS[ $key ] ?? array() )
			: ( Schema::REPEATERS[ $key ] ?? array() );

		if ( array() === $subfields ) {
			return array();
		}

		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );

			if ( is_array( $decoded ) ) {
				$value = $decoded;
			} else {
				// `name=value&name=value` fallback (non-JS admin submission).
				parse_str( wp_unslash( $value ), $parsed );
				$value = is_array( $parsed ) ? $parsed : array();
			}
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$rows = array();

		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean = array();

			foreach ( $subfields as $subfield ) {
				$raw = $row[ $subfield ] ?? '';

				$clean[ $subfield ] = Schema::SF_ANSWER === $subfield
					? self::html( $raw )
					: self::textarea( $raw );
			}

			if ( '' !== trim( implode( '', $clean ) ) ) {
				$rows[] = $clean;
			}
		}

		return $rows;
	}
}
