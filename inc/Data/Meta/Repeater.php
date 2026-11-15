<?php
/**
 * Repeater storage — JetEngine-compatible.
 *
 * The production database stores repeaters as associative arrays keyed
 * `item-0`, `item-1`, … with every subfield present on every row. This class is
 * the only place that reads or writes that shape, and it is deliberately
 * forgiving: rows stored as plain lists, as column-first arrays, or as JSON
 * (all of which occur in JetEngine exports) are normalised on read.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes repeater groups.
 */
final class Repeater {

	/**
	 * Rows of a repeater meta key.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      `post` or `term`.
	 * @return array<int, array<string, string>> Rows with all subfields present.
	 */
	public static function all( int $object_id, string $key, string $type = 'post' ): array {
		$raw = 'term' === $type
			? get_term_meta( $object_id, $key, true )
			: get_post_meta( $object_id, $key, true );

		return self::normalize( $raw, $key );
	}

	/**
	 * First non-empty row.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      Object type.
	 * @return array<string, string>|null
	 */
	public static function first( int $object_id, string $key, string $type = 'post' ): ?array {
		$rows = self::all( $object_id, $key, $type );

		return $rows[0] ?? null;
	}

	/**
	 * Whether the repeater has at least one row.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      Object type.
	 */
	public static function has( int $object_id, string $key, string $type = 'post' ): bool {
		return (bool) self::all( $object_id, $key, $type );
	}

	/**
	 * Values of one subfield across all rows.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $subfield  Subfield name.
	 * @param string $type      Object type.
	 * @return string[]
	 */
	public static function column( int $object_id, string $key, string $subfield, string $type = 'post' ): array {
		$values = array();

		foreach ( self::all( $object_id, $key, $type ) as $row ) {
			$value = trim( (string) ( $row[ $subfield ] ?? '' ) );

			if ( '' !== $value ) {
				$values[] = $value;
			}
		}

		return $values;
	}

	/**
	 * Number of rows.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      Object type.
	 */
	public static function count( int $object_id, string $key, string $type = 'post' ): int {
		return count( self::all( $object_id, $key, $type ) );
	}

	/**
	 * Persist rows (empty input deletes the meta row).
	 *
	 * @param int                              $object_id Object ID.
	 * @param string                           $key       Meta key.
	 * @param array<int|string, array<mixed>>  $rows      Rows.
	 * @param string                           $type      Object type.
	 * @return int Stored row count.
	 */
	public static function save( int $object_id, string $key, array $rows, string $type = 'post' ): int {
		$normalized = self::normalize( $rows, $key );

		if ( ! $normalized ) {
			self::delete( $object_id, $key, $type );

			return 0;
		}

		/* Re-key canonically: item-0 … item-N. */
		$canonical = array();

		foreach ( array_values( $normalized ) as $index => $row ) {
			$canonical[ 'item-' . $index ] = $row;
		}

		if ( 'term' === $type ) {
			update_term_meta( $object_id, $key, $canonical );
		} else {
			update_post_meta( $object_id, $key, $canonical );
		}

		/**
		 * Fires after a repeater group has been saved.
		 *
		 * @param int    $object_id Object ID.
		 * @param string $key       Meta key.
		 * @param array  $canonical Stored rows.
		 * @param string $type      Object type.
		 */
		do_action( 'erfan_sanat/repeater/saved', $object_id, $key, $canonical, $type );

		return count( $canonical );
	}

	/**
	 * Delete the whole group.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      Object type.
	 */
	public static function delete( int $object_id, string $key, string $type = 'post' ): void {
		if ( 'term' === $type ) {
			delete_term_meta( $object_id, $key );
		} else {
			delete_post_meta( $object_id, $key );
		}
	}

	/**
	 * Normalise any stored shape into `item-N` rows.
	 *
	 * Accepted inputs:
	 *   • JetEngine associative rows (returned as-is, filled with defaults)
	 *   • numeric lists of rows                 [ ['field' => '…'], … ]
	 *   • column-first arrays                   [ 'field' => ['a','b'] ]
	 *   • JSON strings of any of the above
	 *
	 * @param mixed  $raw    Stored value.
	 * @param string $key    Meta key (used to find the subfield list).
	 * @param bool   $by_key Re-key rows `item-0…` (true) or return a 0-indexed list (false).
	 * @return array<int|string, array<string, string>>
	 */
	public static function normalize( $raw, string $key, bool $by_key = true ): array {
		$subfields = self::subfields( $key );
		$rows      = array();

		/* JSON strings (JetEngine exports). */
		if ( is_string( $raw ) ) {
			$decoded = json_decode( $raw, true );

			$raw = is_array( $decoded ) ? $decoded : array();
		}

		if ( ! is_array( $raw ) || ! $raw ) {
			return array();
		}

		$is_list_of_rows = false;

		foreach ( $raw as $value ) {
			if ( is_array( $value ) ) {
				$is_list_of_rows = true;
				break;
			}
		}

		/* Column-first shape: [ 'subfield' => [ 'a', 'b' ] ]. */
		if ( ! $is_list_of_rows && $subfields ) {
			$columns = array();

			foreach ( $subfields as $subfield ) {
				$column = $raw[ $subfield ] ?? array();

				if ( is_string( $column ) ) {
					$column = array( $column );
				}

				$columns[ $subfield ] = (array) $column;
			}

			$max = 0;

			foreach ( $columns as $column ) {
				$max = max( $max, count( $column ) );
			}

			for ( $index = 0; $index < $max; $index++ ) {
				$row = array();

				foreach ( $subfields as $subfield ) {
					$row[ $subfield ] = (string) ( $columns[ $subfield ][ $index ] ?? '' );
				}

				$rows[] = $row;
			}

			return self::finish( $rows, $subfields, $by_key );
		}

		/* Row shapes. */
		foreach ( $raw as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$row = array();

			foreach ( $subfields as $subfield ) {
				$row[ $subfield ] = is_scalar( $entry[ $subfield ] ?? '' )
					? (string) ( $entry[ $subfield ] ?? '' )
					: '';
			}

			/* Preserve unknown subfields so custom additions never lose data. */
			foreach ( $entry as $extra_key => $extra_value ) {
				if ( isset( $row[ $extra_key ] ) || ! is_scalar( $extra_value ) ) {
					continue;
				}

				$row[ (string) $extra_key ] = (string) $extra_value;
			}

			if ( self::is_empty_row( $row ) ) {
				continue;
			}

			$rows[] = $row;
		}

		return self::finish( $rows, $subfields, $by_key );
	}

	/**
	 * Subfield names of a repeater key.
	 *
	 * @param string $key Meta key.
	 * @return string[]
	 */
	public static function subfields( string $key ): array {
		$definition = Schema::REPEATERS[ $key ] ?? Schema::TERM_REPEATERS[ $key ] ?? array();

		/**
		 * Filters the subfield list of a repeater key.
		 *
		 * @param string[] $subfields Subfields.
		 * @param string   $key       Meta key.
		 */
		return array_values( (array) apply_filters( 'erfan_sanat/repeater/subfields', array_keys( (array) ( $definition['subfields'] ?? array() ) ), $key ) );
	}

	/**
	 * Finalise rows: sanitise each value and optionally re-key.
	 *
	 * @param array<int, array<string, string>> $rows      Normalised rows.
	 * @param string[]                          $subfields Subfield names.
	 * @param bool                              $by_key    Re-key `item-N`.
	 * @return array<int|string, array<string, string>>
	 */
	private static function finish( array $rows, array $subfields, bool $by_key ): array {
		$out = array();

		foreach ( $rows as $index => $row ) {
			$clean = array();

			foreach ( $row as $subfield => $value ) {
				$clean[ (string) $subfield ] = self::clean_value( (string) $subfield, (string) $value );
			}

			$out[ $by_key ? 'item-' . $index : $index ] = $clean;
		}

		return $out;
	}

	/**
	 * Sanitise one repeater value.
	 *
	 * Answer/description subfields keep their line breaks and basic markup;
	 * everything else is plain text.
	 *
	 * @param string $subfield Subfield name.
	 * @param string $value    Raw value.
	 */
	private static function clean_value( string $subfield, string $value ): string {
		if ( preg_match( '/(answer|description|desc|content|متن)/i', $subfield ) ) {
			return trim( wp_kses_post( $value ) );
		}

		return trim( sanitize_text_field( $value ) );
	}

	/**
	 * Whether every provided subfield is empty.
	 *
	 * @param array<string, string> $row Row.
	 */
	private static function is_empty_row( array $row ): bool {
		foreach ( $row as $value ) {
			if ( '' !== trim( (string) $value ) ) {
				return false;
			}
		}

		return true;
	}
}
