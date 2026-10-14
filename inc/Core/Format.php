<?php
/**
 * Display formatting helpers.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

/**
 * Formats numbers for the Persian RTL interface.
 */
final class Format {

	/** Persian numerals indexed by their Latin counterpart. */
	private const PERSIAN_DIGITS = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );

	/**
	 * Format a number with thousands separators and optional Persian numerals.
	 *
	 * @param int  $number         Number to format.
	 * @param bool $persian_digits Whether to convert digits to Persian numerals.
	 */
	public static function number( int $number, bool $persian_digits = true ): string {
		$formatted = number_format(max(0, $number));

		/**
		 * Filters whether numbers are printed with Persian numerals.
		 *
		 * @param bool $persian_digits Whether to use Persian digits.
		 */
		$persian_digits = (bool) apply_filters('erfansanat_pro/format/persian_digits', $persian_digits);

		return $persian_digits ? self::digits($formatted) : $formatted;
	}

	/**
	 * Convert every Latin digit inside a string to its Persian numeral.
	 *
	 * @param string $value Source value.
	 */
	public static function digits( string $value ): string {
		return strtr(
			$value,
			array(
				'0' => self::PERSIAN_DIGITS[0],
				'1' => self::PERSIAN_DIGITS[1],
				'2' => self::PERSIAN_DIGITS[2],
				'3' => self::PERSIAN_DIGITS[3],
				'4' => self::PERSIAN_DIGITS[4],
				'5' => self::PERSIAN_DIGITS[5],
				'6' => self::PERSIAN_DIGITS[6],
				'7' => self::PERSIAN_DIGITS[7],
				'8' => self::PERSIAN_DIGITS[8],
				'9' => self::PERSIAN_DIGITS[9],
			)
		);
	}
}
