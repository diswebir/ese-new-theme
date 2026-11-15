<?php
/**
 * Read / write layer for the legacy post and term meta.
 *
 * Every module goes through this class so that the exact storage shapes
 * described in `rules.md` §2 (repeater `item-N` arrays, comma lists, `true` /
 * `false` strings, term ID arrays) are written identically everywhere.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

defined('ABSPATH') || exit;

/**
 * Typed access to post meta and term meta.
 */
final class MetaStore {

	/**
	 * Field types that must be stored as an array (never as a scalar).
	 *
	 * @var array<int, string>
	 */
	private const ARRAY_TYPES = array( 'repeater', 'posts', 'terms' );

	/**
	 * Field types that are deleted, rather than written, when they end up empty.
	 *
	 * @var array<int, string>
	 */
	private const DELETE_WHEN_EMPTY = array( 'media', 'repeater', 'posts', 'terms' );

	/**
	 * Read a meta value with a default.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Meta key.
	 * @param string $object_type Either `post` or `term`.
	 * @param mixed  $default     Value returned when the meta row is missing.
	 * @return mixed
	 */
	public static function get( int $object_id, string $key, string $object_type = 'post', $default = '' ) {
		$value = 'term' === $object_type
			? get_term_meta($object_id, $key, true)
			: get_post_meta($object_id, $key, true);

		if ('' === $value || null === $value || array() === $value) {
			return $default;
		}

		return $value;
	}

	/**
	 * Read a meta value as a list of IDs.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Meta key.
	 * @param string $object_type Either `post` or `term`.
	 * @return array<int, int>
	 */
	public static function get_ids( int $object_id, string $key, string $object_type = 'post' ): array {
		$value = self::get($object_id, $key, $object_type, array());

		if (is_string($value)) {
			return wp_parse_id_list($value);
		}

		if (is_array($value)) {
			return Sanitizer::ids($value);
		}

		return array();
	}

	/**
	 * Read a meta value as a string.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Meta key.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function get_string( int $object_id, string $key, string $object_type = 'post' ): string {
		$value = self::get($object_id, $key, $object_type, '');

		return is_scalar($value) ? (string) $value : '';
	}

	/**
	 * Read a repeater value as an ordered list of rows.
	 *
	 * Legacy rows that are missing a subfield are normalised to an empty string
	 * so renderers never trigger undefined-index notices on malformed data.
	 *
	 * @param int                              $object_id   Post or term ID.
	 * @param string                           $key         Repeater meta key.
	 * @param array<int, array<string, mixed>> $subfields   Subfield definitions.
	 * @param string                           $object_type Either `post` or `term`.
	 * @return array<int, array<string, mixed>> Ordered rows.
	 */
	public static function get_rows( int $object_id, string $key, array $subfields, string $object_type = 'post' ): array {
		$raw = self::get($object_id, $key, $object_type, array());

		if (! is_array($raw)) {
			return array();
		}

		$rows    = array();
		$sub_ids = array();

		foreach ($subfields as $subfield) {
			if (isset($subfield['key'])) {
				$sub_ids[] = (string) $subfield['key'];
			}
		}

		foreach ($raw as $row) {
			if (! is_array($row)) {
				continue;
			}

			$normalised = array();

			foreach ($sub_ids as $sub_id) {
				$value              = $row[ $sub_id ] ?? '';
				$normalised[ $sub_id ] = is_scalar($value) ? (string) $value : '';
			}

			if ('' === implode('', $normalised)) {
				continue;
			}

			$rows[] = $normalised;
		}

		return $rows;
	}

	/**
	 * Write a meta value.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Meta key.
	 * @param mixed  $value       Value to store.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function update( int $object_id, string $key, $value, string $object_type = 'post' ): void {
		if ('term' === $object_type) {
			update_term_meta($object_id, $key, wp_slash($value));

			return;
		}

		update_post_meta($object_id, $key, wp_slash($value));
	}

	/**
	 * Delete a meta row.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Meta key.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function delete( int $object_id, string $key, string $object_type = 'post' ): void {
		if ('term' === $object_type) {
			delete_term_meta($object_id, $key);

			return;
		}

		delete_post_meta($object_id, $key);
	}

	/**
	 * Sanitise a raw field value and persist it following the legacy rules.
	 *
	 * @param int                  $object_id   Post or term ID.
	 * @param array<string, mixed> $field       Field definition.
	 * @param mixed                $raw         Raw request value.
	 * @param string               $object_type Either `post` or `term`.
	 */
	public static function save_field( int $object_id, array $field, $raw, string $object_type = 'post' ): void {
		if (! isset($field['key']) || ! isset($field['type'])) {
			return;
		}

		$key  = (string) $field['key'];
		$type = (string) $field['type'];

		if ('counters' === $type) {
			return;
		}

		$value = Sanitizer::field($field, $raw);

		/**
		 * Filters a sanitised field value right before it is stored.
		 *
		 * @param mixed                $value       Sanitised value.
		 * @param array<string, mixed> $field       Field definition.
		 * @param int                  $object_id   Post or term ID.
		 * @param string               $object_type Either `post` or `term`.
		 */
		$value = apply_filters('erfansanat_pro/meta/value', $value, $field, $object_id, $object_type);

		if (in_array($type, self::DELETE_WHEN_EMPTY, true) && self::is_empty($value)) {
			self::delete($object_id, $key, $object_type);

			return;
		}

		if (in_array($type, self::ARRAY_TYPES, true) && ! is_array($value)) {
			$value = array();
		}

		self::update($object_id, $key, $value, $object_type);
	}

	/**
	 * Whether a sanitised value counts as empty for storage purposes.
	 *
	 * @param mixed $value Sanitised value.
	 */
	private static function is_empty( $value ): bool {
		if (is_array($value)) {
			return array() === $value;
		}

		if (is_string($value)) {
			return '' === trim($value);
		}

		return null === $value;
	}
}
