<?php
/**
 * Field value sanitisation.
 *
 * One method per storage type so that post meta boxes and term meta boxes can
 * never sanitise the same legacy key in two different ways.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

defined('ABSPATH') || exit;

/**
 * Sanitises raw request values into database-ready values.
 */
final class Sanitizer {

	/**
	 * Sanitise a raw request value according to its field definition.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $raw   Raw (slashed) request value.
	 * @return mixed Sanitised value.
	 */
	public static function field( array $field, $raw ) {
		$type = isset($field['type']) ? (string) $field['type'] : 'text';

		switch ($type) {
			case 'textarea':
				return self::rich_text($raw);

			case 'url':
			case 'file':
				return self::url($raw);

			case 'email':
				return self::email($raw);

			case 'number':
				return self::integer($raw);

			case 'select':
				$options = isset($field['options']) && is_array($field['options']) ? $field['options'] : array();

				return self::choice($raw, array_keys($options));

			case 'boolean':
				return self::boolean($raw);

			case 'media':
				return self::integer($raw);

			case 'gallery':
				return self::id_list($raw);

			case 'posts':
			case 'terms':
				return self::ids($raw);

			case 'repeater':
				$subfields = isset($field['subfields']) && is_array($field['subfields']) ? $field['subfields'] : array();

				return self::repeater($raw, $subfields);

			case 'counters':
				return null;

			case 'text':
			default:
				return self::text($raw);
		}
	}

	/**
	 * Single line text.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function text( $value ): string {
		if (is_array($value) || is_object($value)) {
			return '';
		}

		return sanitize_text_field(wp_unslash((string) $value));
	}

	/**
	 * Multi line rich text, restricted to post-safe HTML.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function rich_text( $value ): string {
		if (is_array($value) || is_object($value)) {
			return '';
		}

		return wp_kses_post(wp_unslash((string) $value));
	}

	/**
	 * Absolute http(s) URL, or an empty string.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function url( $value ): string {
		$value = self::text($value);

		if ('' === $value) {
			return '';
		}

		return esc_url_raw($value, array( 'http', 'https' ));
	}

	/**
	 * Email address, or an empty string.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function email( $value ): string {
		$value = self::text($value);

		if ('' === $value) {
			return '';
		}

		$email = sanitize_email($value);

		return is_email($email) ? $email : '';
	}

	/**
	 * Non-negative integer.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function integer( $value ): int {
		if (is_array($value) || is_object($value)) {
			return 0;
		}

		return absint(wp_unslash((string) $value));
	}

	/**
	 * Value constrained to a list of allowed keys.
	 *
	 * @param mixed             $value   Raw value.
	 * @param array<int, mixed> $allowed Allowed values.
	 */
	public static function choice( $value, array $allowed ): string {
		$value = self::text($value);

		return in_array($value, array_map('strval', $allowed), true) ? $value : '';
	}

	/**
	 * Legacy boolean stored as the string `true` or `false`.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function boolean( $value ): string {
		$value = self::text($value);

		if ('true' === $value) {
			return 'true';
		}

		if ('false' === $value) {
			return 'false';
		}

		return '';
	}

	/**
	 * Comma separated attachment ID string (legacy `galerry_produ` format).
	 *
	 * @param mixed $value Raw value.
	 */
	public static function id_list( $value ): string {
		$ids = self::ids($value);

		return array() === $ids ? '' : implode(',', $ids);
	}

	/**
	 * Unique, re-indexed list of non-negative integers.
	 *
	 * @param mixed $value Raw value (array, comma list or scalar).
	 * @return array<int, int>
	 */
	public static function ids( $value ): array {
		if (is_string($value)) {
			$value = wp_parse_id_list($value);
		}

		if (! is_array($value)) {
			return array();
		}

		$value = array_filter($value, static fn($id): bool => is_int($id) || (is_string($id) && ctype_digit($id)));
		$ids = array_map('absint', $value);
		$ids = array_filter($ids, static fn( int $id ): bool => $id > 0);

		return array_values(array_unique($ids));
	}

	/**
	 * Sanitise repeater rows into the legacy JetEngine `item-N` array format.
	 *
	 * Rows that are empty across every subfield are dropped, and the surviving
	 * rows are re-indexed `item-0 … item-N` so ordering is always preserved.
	 *
	 * @param mixed                            $value     Raw rows (`item-N` keyed or a plain list).
	 * @param array<int, array<string, mixed>> $subfields Subfield definitions.
	 * @return array<string, array<string, mixed>>
	 */
	public static function repeater( $value, array $subfields ): array {
		if (! is_array($value)) {
			return array();
		}

		$sanitised = array();
		$index     = 0;

		foreach ($value as $row) {
			if (! is_array($row)) {
				continue;
			}

			$clean_row = array();
			$has_value = false;

			foreach ($subfields as $subfield) {
				if (! isset($subfield['key'])) {
					continue;
				}

				$sub_key = (string) $subfield['key'];
				$raw     = $row[ $sub_key ] ?? '';
				$clean   = self::field($subfield, $raw);

				if (is_array($clean)) {
					$clean = array_map('strval', $clean);
				}

				$clean_row[ $sub_key ] = $clean;

				if (is_array($clean) ? array() !== $clean : '' !== (string) $clean) {
					$has_value = true;
				}
			}

			if (! $has_value) {
				continue;
			}

			$sanitised[ 'item-' . $index ] = $clean_row;
			++$index;
		}

		return $sanitised;
	}
}
