<?php
/**
 * Typed, defensive access to every legacy meta value.
 *
 * The production database was written by Elementor Pro + JetEngine, so the
 * same logical value can be stored in more than one physical shape. This class
 * reads all known shapes and always writes the canonical JetEngine-compatible
 * one, which keeps the data readable for any legacy code that may still be
 * active while the theme is being rolled out.
 *
 * Supported object types: `post` (any post type), `term`, `user`.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Meta value reader / writer for posts, terms and users.
 */
final class Meta {

	/**
	 * Meta values are cached per request to avoid repeated lookups when a
	 * template renders the same object more than once.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $cache = array();

	/* ---------------------------------------------------------------------
	 * Raw access
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the given object type is supported.
	 *
	 * @param string $type One of `post`, `term`, `user`.
	 */
	public static function is_supported_type( string $type ): bool {
		return in_array( $type, array( 'post', 'term', 'user' ), true );
	}

	/**
	 * Read a single meta value.
	 *
	 * @param int    $object_id Post, term or user ID.
	 * @param string $key       Meta key.
	 * @param string $type      One of `post`, `term`, `user`.
	 * @param mixed  $default   Returned when the value is missing or empty.
	 *
	 * @return mixed Raw value, or `$default` when absent.
	 */
	public static function get( int $object_id, string $key, string $type = 'post', mixed $default = '' ): mixed {
		if ( $object_id <= 0 || '' === $key || ! self::is_supported_type( $type ) ) {
			return $default;
		}

		$value = match ( $type ) {
			'term'  => get_term_meta( $object_id, $key, true ),
			'user'  => get_user_meta( $object_id, $key, true ),
			default => get_post_meta( $object_id, $key, true ),
		};

		if ( null === $value || '' === $value || array() === $value ) {
			return $default;
		}

		return $value;
	}

	/**
	 * Every meta value of an object, keyed by meta key.
	 *
	 * Values are normalised to single values (the first row) because the theme
	 * never writes duplicate rows for the same key.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $type      One of `post`, `term`, `user`.
	 *
	 * @return array<string, mixed>
	 */
	public static function all( int $object_id, string $type = 'post' ): array {
		if ( $object_id <= 0 || ! self::is_supported_type( $type ) ) {
			return array();
		}

		$cache_key = $type . ':' . $object_id;

		if ( isset( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}

		$raw = match ( $type ) {
			'term'  => get_term_meta( $object_id ),
			'user'  => get_user_meta( $object_id ),
			default => get_post_meta( $object_id ),
		};

		$meta = array();

		foreach ( (array) $raw as $meta_key => $rows ) {
			$rows          = is_array( $rows ) ? $rows : array( $rows );
			$meta[ $meta_key ] = maybe_unserialize( reset( $rows ) );
		}

		self::$cache[ $cache_key ] = $meta;

		return $meta;
	}

	/**
	 * Write a single meta value (canonical storage format) and refresh cache.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param mixed  $value     Value to persist.
	 * @param string $type      One of `post`, `term`, `user`.
	 */
	public static function update( int $object_id, string $key, mixed $value, string $type = 'post' ): void {
		if ( $object_id <= 0 || '' === $key || ! self::is_supported_type( $type ) ) {
			return;
		}

		match ( $type ) {
			'term'  => update_term_meta( $object_id, $key, $value ),
			'user'  => update_user_meta( $object_id, $key, $value ),
			default => update_post_meta( $object_id, $key, $value ),
		};

		unset( self::$cache[ $type . ':' . $object_id ] );
	}

	/**
	 * Delete a meta value.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      One of `post`, `term`, `user`.
	 */
	public static function delete( int $object_id, string $key, string $type = 'post' ): void {
		if ( $object_id <= 0 || '' === $key || ! self::is_supported_type( $type ) ) {
			return;
		}

		match ( $type ) {
			'term'  => delete_term_meta( $object_id, $key ),
			'user'  => delete_user_meta( $object_id, $key ),
			default => delete_post_meta( $object_id, $key ),
		};

		unset( self::$cache[ $type . ':' . $object_id ] );
	}

	/**
	 * Flush the per-request cache (used after bulk writes and in tests).
	 */
	public static function flush_cache(): void {
		self::$cache = array();
	}

	/* ---------------------------------------------------------------------
	 * Typed helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Read a value and cast it to a trimmed string.
	 */
	public static function string( int $object_id, string $key, string $type = 'post', string $default = '' ): string {
		$value = self::get( $object_id, $key, $type, $default );

		if ( is_array( $value ) ) {
			$value = reset( $value );
		}

		if ( ! is_scalar( $value ) ) {
			return $default;
		}

		return trim( (string) $value );
	}

	/**
	 * Read a value and cast it to an integer.
	 */
	public static function int( int $object_id, string $key, string $type = 'post', int $default = 0 ): int {
		$value = self::string( $object_id, $key, $type, (string) $default );

		return is_numeric( $value ) ? (int) $value : $default;
	}

	/**
	 * Read a value and cast it to a float.
	 */
	public static function float( int $object_id, string $key, string $type = 'post', float $default = 0.0 ): float {
		$value = self::string( $object_id, $key, $type, (string) $default );

		return is_numeric( $value ) ? (float) $value : $default;
	}

	/**
	 * Read a Y/N style flag.
	 *
	 * `true`, `1`, `yes`, `on` (case insensitive) are truthy.
	 */
	public static function flag( int $object_id, string $key, string $type = 'post', bool $default = false ): bool {
		$value = self::string( $object_id, $key, $type, '' );

		if ( '' === $value ) {
			return $default;
		}

		return in_array( strtolower( $value ), array( 'true', '1', 'yes', 'on' ), true );
	}

	/**
	 * Read the `true_sale` purchasability flag of a product.
	 *
	 * Legacy data stores the literal strings `true` / `false`. An absent value
	 * is treated as purchasable so no product silently leaves the shop while
	 * the store is being migrated.
	 */
	public static function is_purchasable_flag( int $product_id ): bool {
		$value = strtolower( self::string( $product_id, Schema::M_PRODUCT_TRUE_SALE, 'post', 'true' ) );

		return 'false' !== $value;
	}

	/**
	 * Read a list of integer IDs from any legacy storage shape.
	 *
	 * Handles: PHP arrays (of IDs or of strings), comma separated strings,
	 * JSON encoded arrays, serialized arrays, single scalar IDs and JetEngine
	 * "array of arrays" values.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      One of `post`, `term`, `user`.
	 *
	 * @return list<int> Unique, positive IDs in stored order.
	 */
	public static function ids( int $object_id, string $key, string $type = 'post' ): array {
		$value = self::get( $object_id, $key, $type, array() );

		return self::to_ids( $value );
	}

	/**
	 * Normalise any legacy value into a list of positive integer IDs.
	 *
	 * @param mixed $value Raw meta value.
	 *
	 * @return list<int>
	 */
	public static function to_ids( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = trim( $value );

			if ( '' === $value ) {
				return array();
			}

			$decoded = json_decode( $value, true );

			if ( is_array( $decoded ) ) {
				$value = $decoded;
			} else {
				$maybe = maybe_unserialize( $value );

				$value = is_array( $maybe ) ? $maybe : preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
			}
		}

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$ids = array();

		array_walk_recursive(
			$value,
			static function ( mixed $item ) use ( &$ids ): void {
				if ( is_array( $item ) ) {
					return;
				}

				if ( is_string( $item ) && preg_match_all( '/\d+/', $item, $matches ) ) {
					foreach ( $matches[0] as $number ) {
						$ids[] = (int) $number;
					}

					return;
				}

				if ( is_scalar( $item ) && is_numeric( $item ) ) {
					$ids[] = (int) $item;
				}
			}
		);

		$ids = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );

		return $ids;
	}

	/**
	 * Read the `galerry_produ` comma separated attachment ID string.
	 *
	 * @return list<int>
	 */
	public static function product_gallery_ids( int $product_id ): array {
		return self::to_ids( self::get( $product_id, Schema::M_PRODUCT_GALLERY, 'post', array() ) );
	}

	/* ---------------------------------------------------------------------
	 * JetEngine compatible repeaters
	 * ------------------------------------------------------------------ */

	/**
	 * Read a repeater and return a normalised list of rows.
	 *
	 * Canonical storage (JetEngine):
	 *     [ 'item-0' => [ 'add-new-feature' => 'text' ], 'item-1' => [ ... ] ]
	 *
	 * Also reads the flattened legacy storage, where every subfield lives in
	 * its own meta row:
	 *     'product-feature_item-0_add-new-feature' => 'text'
	 *
	 * Rows where every subfield is empty are dropped.
	 *
	 * @param int                 $object_id Object ID.
	 * @param string              $key       Repeater meta key.
	 * @param array<string>|null  $subfields Subfields to keep; defaults to the schema.
	 * @param string              $type      One of `post`, `term`, `user`.
	 *
	 * @return list<array<string, string>> Rows keyed by subfield name.
	 */
	public static function repeater( int $object_id, string $key, ?array $subfields = null, string $type = 'post' ): array {
		if ( $object_id <= 0 || '' === $key ) {
			return array();
		}

		$subfields ??= 'term' === $type
			? ( Schema::TERM_REPEATERS[ $key ] ?? array() )
			: ( Schema::REPEATERS[ $key ] ?? array() );

		if ( array() === $subfields ) {
			return array();
		}

		$all    = self::all( $object_id, $type );
		$stored = $all[ $key ] ?? null;

		$raw_rows = array();

		if ( is_array( $stored ) ) {
			$raw_rows = $stored;
		} else {
			// Flattened legacy storage: rebuild rows from prefixed meta keys.
			$prefix = $key . '_';

			foreach ( $all as $meta_key => $meta_value ) {
				if ( ! is_string( $meta_key ) || ! str_starts_with( $meta_key, $prefix ) ) {
					continue;
				}

				$suffix = substr( $meta_key, strlen( $prefix ) );

				foreach ( $subfields as $subfield ) {
					$needle = '_' . $subfield;

					if ( str_ends_with( $suffix, $needle ) ) {
						$item = substr( $suffix, 0, -strlen( $needle ) );

						$raw_rows[ '' !== $item ? $item : 'item-0' ][ $subfield ] = $meta_value;
					}
				}
			}
		}

		$rows = array();

		foreach ( $raw_rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$normalised = array();

			foreach ( $subfields as $subfield ) {
				$normalised[ $subfield ] = self::flatten_scalar( $row[ $subfield ] ?? '' );
			}

			if ( '' !== implode( '', $normalised ) ) {
				$rows[] = $normalised;
			}
		}

		/**
		 * Filters the rows of a repeater field before it is rendered.
		 *
		 * @param list<array<string, string>> $rows      Normalised rows.
		 * @param string                      $key       Repeater meta key.
		 * @param int                         $object_id Object ID.
		 * @param string                      $type      Object type.
		 */
		return (array) apply_filters( 'erfansanat_repeater_rows', $rows, $key, $object_id, $type );
	}

	/**
	 * Read one subfield of a repeater as a flat list of strings.
	 *
	 * Useful for `usage_product` (one subfield per row) and for building usage
	 * badges without caring about the row wrapper.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Repeater meta key.
	 * @param string $subfield  Subfield name.
	 * @param string $type      One of `post`, `term`, `user`.
	 *
	 * @return list<string> Non-empty values in stored order.
	 */
	public static function repeater_column( int $object_id, string $key, string $subfield, string $type = 'post' ): array {
		$values = array();

		foreach ( self::repeater( $object_id, $key, null, $type ) as $row ) {
			$value = $row[ $subfield ] ?? '';

			if ( '' !== $value ) {
				$values[] = $value;
			}
		}

		return array_values( array_unique( $values ) );
	}

	/**
	 * Persist a repeater in the canonical JetEngine format.
	 *
	 * @param int                          $object_id Object ID.
	 * @param string                       $key       Repeater meta key.
	 * @param list<array<string, string>>  $rows      Rows to store.
	 * @param string                       $type      One of `post`, `term`, `user`.
	 */
	public static function update_repeater( int $object_id, string $key, array $rows, string $type = 'post' ): void {
		$subfields = 'term' === $type
			? ( Schema::TERM_REPEATERS[ $key ] ?? array() )
			: ( Schema::REPEATERS[ $key ] ?? array() );

		if ( array() === $subfields ) {
			return;
		}

		$stored = array();
		$index  = 0;

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean = array();

			foreach ( $subfields as $subfield ) {
				$clean[ $subfield ] = self::flatten_scalar( $row[ $subfield ] ?? '' );
			}

			if ( '' === implode( '', $clean ) ) {
				continue;
			}

			$stored[ 'item-' . $index ] = $clean;
			++$index;
		}

		if ( array() === $stored ) {
			self::delete( $object_id, $key, $type );

			return;
		}

		self::update( $object_id, $key, $stored, $type );
	}

	/**
	 * Reduce any nested value to a plain string without losing data.
	 *
	 * JetEngine can wrap values as `[ 'value' => 'x' ]`, `[ 0 => 'x' ]` or
	 * deeper. Multi-value arrays are joined with a separator rather than
	 * truncated so nothing is silently dropped.
	 *
	 * @param mixed $value Raw subfield value.
	 */
	public static function flatten_scalar( mixed $value ): string {
		if ( is_scalar( $value ) ) {
			return trim( (string) $value );
		}

		if ( ! is_array( $value ) ) {
			return '';
		}

		if ( isset( $value['value'] ) && is_scalar( $value['value'] ) ) {
			return trim( (string) $value['value'] );
		}

		$parts = array();

		array_walk_recursive(
			$value,
			static function ( mixed $item ) use ( &$parts ): void {
				if ( is_scalar( $item ) && '' !== trim( (string) $item ) ) {
					$parts[] = trim( (string) $item );
				}
			}
		);

		return implode( ' ', array_unique( $parts ) );
	}

	/* ---------------------------------------------------------------------
	 * Shared helpers used by the templates
	 * ------------------------------------------------------------------ */

	/**
	 * All hreflang URLs of an object, keyed by language code.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $type      One of `post`, `term`, `user`.
	 *
	 * @return array<string, string> Language code => URL (empty values removed).
	 */
	public static function hreflang( int $object_id, string $type = 'post' ): array {
		$urls = array();

		foreach ( Schema::HREFLANG_KEYS as $lang => $key ) {
			$url = self::string( $object_id, $key, $type, '' );

			if ( '' !== $url ) {
				$urls[ $lang ] = $url;
			}
		}

		return $urls;
	}

	/**
	 * Gallery of a project: featured image first, then `second-image` …
	 * `six-image` in order, as an ordered list of attachment IDs.
	 *
	 * @param int $project_id Project post ID.
	 *
	 * @return list<int>
	 */
	public static function project_gallery_ids( int $project_id ): array {
		$ids = array();

		$thumbnail = (int) get_post_thumbnail_id( $project_id );

		if ( $thumbnail > 0 ) {
			$ids[] = $thumbnail;
		}

		foreach ( Schema::PROJECT_IMAGE_KEYS as $key ) {
			foreach ( self::ids( $project_id, $key ) as $image_id ) {
				$ids[] = $image_id;
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * View counter value of an object.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Counter meta key; defaults to `number-viewc`.
	 * @param string $type      One of `post`, `term`, `user`.
	 */
	public static function views( int $object_id, string $key = Schema::M_VIEWS, string $type = 'post' ): int {
		return max( 0, self::int( $object_id, $key, $type, 0 ) );
	}

	/**
	 * Increment the view counters of an object.
	 *
	 * Both legacy counters are incremented together so that every ordered-by
	 * view query or Elementor loop still pointing at `number2-viewc` keeps
	 * working. Use the `erfansanat_view_counter_keys` filter to change that.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $type      One of `post`, `term`, `user`.
	 */
	public static function record_view( int $object_id, string $type = 'post' ): void {
		if ( $object_id <= 0 ) {
			return;
		}

		/**
		 * Filters which counters are incremented for a single view.
		 *
		 * @param list<string> $keys      Counter meta keys.
		 * @param int          $object_id Object ID.
		 * @param string       $type      Object type.
		 */
		$keys = (array) apply_filters(
			'erfansanat_view_counter_keys',
			array( Schema::M_VIEWS, Schema::M_VIEWS_2 ),
			$object_id,
			$type
		);

		foreach ( array_unique( $keys ) as $key ) {
			$current = self::int( $object_id, (string) $key, $type, 0 );

			self::update( $object_id, (string) $key, $current + 1, $type );
		}
	}
}
