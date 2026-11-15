<?php
/**
 * Global template helpers.
 *
 * Thin, escape-first wrappers used across templates and classes. Every function
 * is wrapped in a `function_exists()` guard so a child theme (or a legacy
 * snippet copy-pasted from the old site) can never trigger a fatal error.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'erfan_theme' ) ) {
	/**
	 * The booted theme instance.
	 */
	function erfan_theme(): \ErfanSanat\Core\Theme {
		return \ErfanSanat\Core\Theme::instance();
	}
}

if ( ! function_exists( 'erfan_container' ) ) {
	/**
	 * The theme service container.
	 */
	function erfan_container(): \ErfanSanat\Core\Container {
		return erfan_theme()->container();
	}
}

if ( ! function_exists( 'erfan_view' ) ) {
	/**
	 * Render a template part from `templates/`.
	 *
	 * @param string               $template Template name, e.g. `parts/card-project`.
	 * @param array<string, mixed> $context  Variables made available to the template.
	 */
	function erfan_view( string $template, array $context = array() ): void {
		\ErfanSanat\Core\View::display( $template, $context );
	}
}

if ( ! function_exists( 'erfan_render' ) ) {
	/**
	 * Render a template part and return the markup.
	 *
	 * @param string               $template Template name.
	 * @param array<string, mixed> $context  Variables made available to the template.
	 */
	function erfan_render( string $template, array $context = array() ): string {
		return \ErfanSanat\Core\View::render( $template, $context );
	}
}

if ( ! function_exists( 'erfan_view_exists' ) ) {
	/**
	 * Whether a template part exists.
	 *
	 * @param string $template Template name.
	 */
	function erfan_view_exists( string $template ): bool {
		return \ErfanSanat\Core\View::exists( $template );
	}
}

if ( ! function_exists( 'erfan_attr' ) ) {
	/**
	 * Build a safe, escaped HTML attribute string.
	 *
	 * Boolean true renders a bare attribute, null/false is skipped, and arrays
	 * are joined with spaces (handy for class lists).
	 *
	 * @param array<string, mixed> $attributes Attribute map.
	 */
	function erfan_attr( array $attributes ): string {
		$parts = array();

		foreach ( $attributes as $name => $value ) {
			$name = trim( (string) $name );

			if ( '' === $name || ! preg_match( '/^[A-Za-z_:][-A-Za-z0-9_:.]*$/', $name ) ) {
				continue;
			}

			if ( null === $value || false === $value ) {
				continue;
			}

			if ( true === $value ) {
				$parts[] = $name;
				continue;
			}

			if ( is_array( $value ) ) {
				$value = implode( ' ', array_filter( array_map( 'strval', $value ), static fn ( string $item ): bool => '' !== trim( $item ) ) );

				if ( '' === $value ) {
					continue;
				}
			} elseif ( is_object( $value ) && method_exists( $value, '__toString' ) ) {
				$value = (string) $value;
			} elseif ( ! is_scalar( $value ) ) {
				continue;
			}

			$parts[] = sprintf( '%s="%s"', $name, esc_attr( (string) $value ) );
		}

		return $parts ? ' ' . implode( ' ', $parts ) : '';
	}
}

if ( ! function_exists( 'erfan_classes' ) ) {
	/**
	 * Conditionally join CSS classes.
	 *
	 * Accepts any mix of strings, arrays and associative "class => condition"
	 * maps; empty values are dropped.
	 *
	 * @param mixed ...$classes Class fragments.
	 */
	function erfan_classes( ...$classes ): string {
		$collected = array();

		$flatten = static function ( $value ) use ( &$flatten, &$collected ): void {
			if ( is_array( $value ) ) {
				foreach ( $value as $key => $item ) {
					if ( is_string( $key ) && is_bool( $item ) ) {
						if ( $item ) {
							$collected[] = $key;
						}

						continue;
					}

					$flatten( $item );
				}

				return;
			}

			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$collected[] = trim( $value );
			}
		};

		foreach ( $classes as $fragment ) {
			$flatten( $fragment );
		}

		return implode( ' ', array_unique( $collected ) );
	}
}

if ( ! function_exists( 'erfan_icon' ) ) {
	/**
	 * Inline an SVG icon from the theme's curated icon set.
	 *
	 * @param string               $name       Icon name, e.g. `phone`.
	 * @param array<string, mixed> $attributes Extra attributes (`size`, `class`, …).
	 */
	function erfan_icon( string $name, array $attributes = array() ): string {
		return \ErfanSanat\UI\Icons::render( $name, $attributes );
	}
}

if ( ! function_exists( 'erfan_fa_digits' ) ) {
	/**
	 * Convert Latin digits to Persian ones (۰-۹).
	 *
	 * Only digits are touched, so it is safe to run over mixed strings such as
	 * telephone numbers and model codes.
	 *
	 * @param string|int|float $value Raw value.
	 */
	function erfan_fa_digits( $value ): string {
		return strtr(
			(string) $value,
			array(
				'0' => '۰',
				'1' => '۱',
				'2' => '۲',
				'3' => '۳',
				'4' => '۴',
				'5' => '۵',
				'6' => '۶',
				'7' => '۷',
				'8' => '۸',
				'9' => '۹',
			)
		);
	}
}

if ( ! function_exists( 'erfan_jalali_parts' ) ) {
	/**
	 * Convert a Gregorian date to Jalali (Solar Hijri) parts.
	 *
	 * Uses the standard algorithm shared by the `jdf` library, so dates match
	 * what Iranian visitors see in their calendar apps.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month.
	 * @param int $gd Gregorian day.
	 * @return array{0: int, 1: int, 2: int} [year, month, day]
	 */
	function erfan_jalali_parts( int $gy, int $gm, int $gd ): array {
		$days_in_month = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );

		$gy2  = $gm > 2 ? $gy + 1 : $gy;
		$days = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 )
			+ intdiv( $gy2 + 399, 400 ) + $gd + ( $days_in_month[ max( 0, $gm - 1 ) ] ?? 0 );

		$jy = -1595 + ( 33 * intdiv( $days, 12053 ) );
		$days %= 12053;

		$jy   += 4 * intdiv( $days, 1461 );
		$days %= 1461;

		if ( $days > 365 ) {
			$jy   += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}

		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}

		return array( (int) $jy, (int) $jm, (int) $jd );
	}
}

if ( ! function_exists( 'erfan_jalali_month_name' ) ) {
	/**
	 * Jalali month name.
	 *
	 * @param int $month Month number (1–12).
	 */
	function erfan_jalali_month_name( int $month ): string {
		$months = array(
			1  => 'فروردین',
			2  => 'اردیبهشت',
			3  => 'خرداد',
			4  => 'تیر',
			5  => 'مرداد',
			6  => 'شهریور',
			7  => 'مهر',
			8  => 'آبان',
			9  => 'آذر',
			10 => 'دی',
			11 => 'بهمن',
			12 => 'اسفند',
		);

		return $months[ $month ] ?? '';
	}
}

if ( ! function_exists( 'erfan_jalali_date' ) ) {
	/**
	 * Format a date as a Jalali string with Persian digits.
	 *
	 * Supported tokens: `Y` (year), `m` (zero-padded month), `n` (month number),
	 * `F` (month name), `d` (zero-padded day), `j` (day number).
	 *
	 * @param string|int $date   MySQL date, timestamp, or empty for "now".
	 * @param string     $format Output format.
	 */
	function erfan_jalali_date( $date = '', string $format = 'j F Y' ): string {
		if ( is_numeric( $date ) && (int) $date > 100000 ) {
			$timestamp = (int) $date;
		} elseif ( '' === (string) $date ) {
			$timestamp = time();
		} else {
			$timestamp = (int) strtotime( (string) $date );
		}

		if ( $timestamp <= 0 ) {
			return '';
		}

		list( $jy, $jm, $jd ) = erfan_jalali_parts(
			(int) gmdate( 'Y', $timestamp ),
			(int) gmdate( 'n', $timestamp ),
			(int) gmdate( 'j', $timestamp )
		);

		$replacements = array(
			'Y' => (string) $jy,
			'm' => str_pad( (string) $jm, 2, '0', STR_PAD_LEFT ),
			'n' => (string) $jm,
			'F' => erfan_jalali_month_name( $jm ),
			'd' => str_pad( (string) $jd, 2, '0', STR_PAD_LEFT ),
			'j' => (string) $jd,
		);

		$out = strtr( $format, $replacements );

		/**
		 * Filters the formatted Jalali date.
		 *
		 * @param string $out       Formatted date.
		 * @param int    $timestamp Source timestamp.
		 * @param string $format    Requested format.
		 */
		$out = (string) apply_filters( 'erfan_sanat/jalali_date', $out, $timestamp, $format );

		return erfan_fa_digits( $out );
	}
}

if ( ! function_exists( 'erfan_jalali_year' ) ) {
	/**
	 * Current Jalali year.
	 */
	function erfan_jalali_year(): string {
		list( $year ) = erfan_jalali_parts( (int) gmdate( 'Y' ), (int) gmdate( 'n' ), (int) gmdate( 'j' ) );

		return (string) $year;
	}
}

if ( ! function_exists( 'erfan_fa_digits_to_latin' ) ) {
	/**
	 * Convert Persian/Arabic-Indic digits back to Latin (for validation, APIs).
	 *
	 * @param string|int|float $value Raw value.
	 */
	function erfan_fa_digits_to_latin( $value ): string {
		return strtr(
			(string) $value,
			array(
				'۰' => '0',
				'۱' => '1',
				'۲' => '2',
				'۳' => '3',
				'۴' => '4',
				'۵' => '5',
				'۶' => '6',
				'۷' => '7',
				'۸' => '8',
				'۹' => '9',
				'٠' => '0',
				'١' => '1',
				'٢' => '2',
				'٣' => '3',
				'٤' => '4',
				'٥' => '5',
				'٦' => '6',
				'٧' => '7',
				'٨' => '8',
				'٩' => '9',
			)
		);
	}
}

if ( ! function_exists( 'erfan_number' ) ) {
	/**
	 * Format a number with Persian separators and digits.
	 *
	 * @param string|int|float     $value    Raw number.
	 * @param int                  $decimals Decimal places.
	 * @param array<string, mixed> $args     Optional `thousands_sep` / `decimal_sep`.
	 */
	function erfan_number( $value, int $decimals = 0, array $args = array() ): string {
		/* Accept values that were already formatted with Persian digits/separators. */
		if ( is_string( $value ) ) {
			$value = str_replace(
				array( '٫', '٬' ),
				array( '.', ',' ),
				erfan_fa_digits_to_latin( $value )
			);
		}

		$thousands_sep = isset( $args['thousands_sep'] )
			? (string) $args['thousands_sep']
			: (string) apply_filters( 'erfan_sanat/number/thousands_separator', '٬' );

		$decimal_sep = isset( $args['decimal_sep'] )
			? (string) $args['decimal_sep']
			: (string) apply_filters( 'erfan_sanat/number/decimal_separator', '٫' );

		$formatted = number_format( (float) $value, max( 0, $decimals ), $decimal_sep, $thousands_sep );

		return erfan_fa_digits( $formatted );
	}
}

if ( ! function_exists( 'erfan_price' ) ) {
	/**
	 * Format a price for display in Persian, honouring WooCommerce separators
	 * and decimals when the shop is active.
	 *
	 * @param string|int|float     $amount Raw amount.
	 * @param array<string, mixed> $args   `decimals`, `with_currency`, `currency`, `prefix`, `suffix`.
	 */
	function erfan_price( $amount, array $args = array() ): string {
		$amount = (float) $amount;

		$args = wp_parse_args(
			$args,
			array(
				'decimals'      => null,
				'with_currency' => true,
				'currency'      => null,
				'prefix'        => '',
				'suffix'        => '',
			)
		);

		if ( null === $args['decimals'] ) {
			$args['decimals'] = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 0;
		}

		$separators = array();

		if ( function_exists( 'wc_get_price_thousand_separator' ) ) {
			$separators['thousands_sep'] = wc_get_price_thousand_separator();
		}

		if ( function_exists( 'wc_get_price_decimal_separator' ) ) {
			$separators['decimal_sep'] = wc_get_price_decimal_separator();
		}

		$number = erfan_number( $amount, (int) $args['decimals'], $separators );

		if ( ! $args['with_currency'] ) {
			return (string) $args['prefix'] . $number . (string) $args['suffix'];
		}

		$currency = null !== $args['currency']
			? (string) $args['currency']
			: (string) apply_filters(
				'erfan_sanat/price/currency_label',
				(string) erfan_option( 'currency_label', __( 'تومان', 'erfansanat' ) )
			);

		/**
		 * Filters the final price markup.
		 *
		 * @param string $markup Formatted price.
		 * @param float  $amount Raw amount.
		 * @param array  $args   Resolved arguments.
		 */
		return (string) apply_filters(
			'erfan_sanat/price/markup',
			sprintf(
				'%s<span class="erfan-price__value">%s</span>%s<span class="erfan-price__currency">%s</span>',
				(string) $args['prefix'],
				esc_html( $number ),
				( '' === $currency ? '' : ' ' ),
				esc_html( $currency )
			),
			$amount,
			$args
		);
	}
}

if ( ! function_exists( 'erfan_option' ) ) {
	/**
	 * Read a Customizer/theme option.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Fallback when the option is empty.
	 *
	 * @return mixed
	 */
	function erfan_option( string $key, $default = '' ) {
		$value = get_theme_mod( 'erfan_' . $key, $default );

		if ( '' === $value || null === $value ) {
			$value = $default;
		}

		/**
		 * Filters a resolved theme option.
		 *
		 * @param mixed  $value Resolved value.
		 * @param string $key   Option key.
		 */
		return apply_filters( 'erfan_sanat/option', $value, $key );
	}
}

if ( ! function_exists( 'erfan_option_list' ) ) {
	/**
	 * Read an option that holds a list, accepting arrays, comma-separated or
	 * newline-separated strings (the Customizer stores plain text).
	 *
	 * @param string              $key     Option key.
	 * @param array<int|string, mixed> $default Fallback list.
	 * @return array<int, string>
	 */
	function erfan_option_list( string $key, array $default = array() ): array {
		$value = erfan_option( $key, $default );

		if ( is_string( $value ) ) {
			$value = preg_split( '/[,\n]+/', $value ) ?: array();
		}

		if ( ! is_array( $value ) ) {
			return array_values( array_map( 'strval', $default ) );
		}

		return array_values( array_filter( array_map( 'trim', array_map( 'strval', $value ) ), static fn ( $item ): bool => '' !== $item ) );
	}
}

if ( ! function_exists( 'erfan_meta' ) ) {
	/**
	 * Read a single post meta value with a default.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param mixed  $default Fallback.
	 *
	 * @return mixed
	 */
	function erfan_meta( int $post_id, string $key, $default = '' ) {
		$value = get_post_meta( $post_id, $key, true );

		if ( '' === $value || null === $value || array() === $value || false === $value ) {
			$value = $default;
		}

		return $value;
	}
}

if ( ! function_exists( 'erfan_image' ) ) {
	/**
	 * Render an attachment image with sane defaults.
	 *
	 * @param int                  $attachment_id Attachment ID.
	 * @param string               $size          Registered image size.
	 * @param array<string, mixed> $attributes    Extra attributes.
	 */
	function erfan_image( int $attachment_id, string $size = 'large', array $attributes = array() ): string {
		if ( $attachment_id <= 0 || 'attachment' !== get_post_type( $attachment_id ) ) {
			return '';
		}

		$attributes = wp_parse_args(
			$attributes,
			array(
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);

		if ( '' === (string) $attributes['alt'] ) {
			$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

			if ( '' === $alt ) {
				$alt = (string) get_the_title( $attachment_id );
			}

			$attributes['alt'] = $alt;
		}

		return (string) wp_get_attachment_image( $attachment_id, $size, false, $attributes );
	}
}

if ( ! function_exists( 'erfan_excerpt' ) ) {
	/**
	 * Trim text to a word count, keeping Persian text intact.
	 *
	 * @param string $text  Raw text (HTML allowed).
	 * @param int    $words Number of words.
	 */
	function erfan_excerpt( string $text, int $words = 24 ): string {
		$text = wp_strip_all_tags( strip_shortcodes( $text ) );

		if ( '' === trim( $text ) ) {
			return '';
		}

		return wp_trim_words( $text, max( 1, $words ), '…' );
	}
}

if ( ! function_exists( 'erfan_archive_url' ) ) {
	/**
	 * Resolve a site route to a URL without hard-coding permalinks in templates.
	 *
	 * Supported keys: `projects`, `shop`, `blog`, `cart`, `checkout`, `account`,
	 * `catalog`, plus any page slug as a fallback.
	 *
	 * @param string $key Route key or page slug.
	 */
	function erfan_archive_url( string $key ): string {
		$url = '';

		switch ( $key ) {
			case 'projects':
				$url = (string) get_post_type_archive_link( 'projects' );
				break;

			case 'shop':
				$url = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '';
				break;

			case 'cart':
				$url = function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '';
				break;

			case 'checkout':
				$url = function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : '';
				break;

			case 'account':
				$url = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : '';
				break;

			case 'blog':
				$page_for_posts = (int) get_option( 'page_for_posts' );
				$url            = $page_for_posts > 0 ? (string) get_permalink( $page_for_posts ) : '';
				break;
		}

		if ( '' === $url ) {
			$page = get_page_by_path( $key );

			if ( $page instanceof WP_Post ) {
				$url = (string) get_permalink( $page );
			}
		}

		$url = '' !== $url ? $url : home_url( '/' );

		/**
		 * Filters a resolved archive/route URL.
		 *
		 * @param string $url Resolved URL.
		 * @param string $key Route key.
		 */
		return (string) apply_filters( 'erfan_sanat/archive_url', $url, $key );
	}
}

if ( ! function_exists( 'erfan_is_woocommerce' ) ) {
	/**
	 * Whether WooCommerce is active.
	 */
	function erfan_is_woocommerce(): bool {
		return class_exists( 'WooCommerce' );
	}
}

if ( ! function_exists( 'erfan_is_projects_archive' ) ) {
	/**
	 * Whether the current request is the projects archive (or a project taxonomy).
	 */
	function erfan_is_projects_archive(): bool {
		return is_post_type_archive( 'projects' ) || is_tax( array( 'project_type', 'city' ) );
	}
}

if ( ! function_exists( 'erfan_breadcrumbs' ) ) {
	/**
	 * Render breadcrumbs.
	 *
	 * @param array<string, mixed> $args Overrides forwarded to the breadcrumb renderer.
	 */
	function erfan_breadcrumbs( array $args = array() ): void {
		if ( class_exists( '\ErfanSanat\UI\Breadcrumbs' ) ) {
			\ErfanSanat\UI\Breadcrumbs::render( $args );
		}
	}
}

if ( ! function_exists( 'erfan_thumbnail_id' ) ) {
	/**
	 * Resolve a thumbnail/attachment ID for a post, with a per-post-type fallback.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $meta_hint Optional meta key holding an attachment ID.
	 */
	function erfan_thumbnail_id( int $post_id, string $meta_hint = '' ): int {
		$thumbnail_id = (int) get_post_thumbnail_id( $post_id );

		if ( $thumbnail_id > 0 ) {
			return $thumbnail_id;
		}

		if ( '' !== $meta_hint ) {
			$candidate = (int) erfan_meta( $post_id, $meta_hint, 0 );

			if ( $candidate > 0 ) {
				return $candidate;
			}
		}

		return 0;
	}
}

if ( ! function_exists( 'erfan_reading_time' ) ) {
	/**
	 * Estimated reading time in minutes for a post.
	 *
	 * @param int|null $post_id Post ID (defaults to the current post).
	 */
	function erfan_reading_time( ?int $post_id = null ): int {
		$post = get_post( $post_id );

		if ( ! $post instanceof WP_Post ) {
			return 1;
		}

		$words = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );

		if ( $words <= 0 ) {
			/*
			 * str_word_count() is unreliable for Persian text; fall back to a
			 * character heuristic (avg. 5.5 chars per word, 200 wpm).
			 */
			$characters = mb_strlen( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );

			return max( 1, (int) ceil( ( $characters / 5.5 ) / 200 ) );
		}

		return max( 1, (int) ceil( $words / 200 ) );
	}
}
