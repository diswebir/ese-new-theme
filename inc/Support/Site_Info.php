<?php
/**
 * Site information reader.
 *
 * Values are stored as theme mods (Appearance → Customize) and filtered, so a
 * child theme or a settings plugin can override any of them. Nothing is
 * hard-coded: an empty value is never rendered.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Contact details and site-wide links.
 */
final class Site_Info {

	/**
	 * Theme mod prefix.
	 */
	public const PREFIX = 'erfansanat_';

	/**
	 * Read a theme mod with a filter applied.
	 *
	 * @param string $key      Mod key without prefix.
	 * @param string $default  Default value.
	 */
	public static function get( string $key, string $default = '' ): string {
		$value = (string) get_theme_mod( self::PREFIX . $key, $default );

		/**
		 * Filters a site information value.
		 *
		 * @param string $value Raw value.
		 * @param string $key   Mod key.
		 */
		return trim( (string) apply_filters( 'erfansanat/site_info', $value, $key ) );
	}

	/**
	 * Landline phone number.
	 */
	public static function phone(): string {
		return self::get( 'phone' );
	}

	/**
	 * Mobile phone number.
	 */
	public static function mobile(): string {
		return self::get( 'mobile' );
	}

	/**
	 * Public email address; falls back to the site admin email.
	 */
	public static function email(): string {
		$email = self::get( 'email' );

		if ( '' === $email ) {
			$email = (string) get_option( 'admin_email' );
		}

		return is_email( $email ) ? $email : '';
	}

	/**
	 * Street address of the company.
	 */
	public static function address(): string {
		return self::get( 'address' );
	}

	/**
	 * Working hours (free text, e.g. «شنبه تا چهارشنبه ۸ تا ۱۷»).
	 */
	public static function hours(): string {
		return self::get( 'hours' );
	}

	/**
	 * Social and messenger profiles.
	 *
	 * @return array<string, string> Network key => URL (empty values removed).
	 */
	public static function social(): array {
		$networks = array(
			'instagram' => self::get( 'instagram' ),
			'telegram'  => self::get( 'telegram' ),
			'whatsapp'  => self::get( 'whatsapp' ),
			'linkedin'  => self::get( 'linkedin' ),
			'aparat'    => self::get( 'aparat' ),
			'youtube'   => self::get( 'youtube' ),
		);

		$social = array_filter( $networks, static fn( string $url ): bool => '' !== trim( $url ) );

		/**
		 * Filters the social profile URLs.
		 *
		 * @param array<string, string> $social Network key => URL.
		 */
		return (array) apply_filters( 'erfansanat/site_info/social', $social );
	}

	/**
	 * URL of the inquiry / contact page, or an empty string when the site owner
	 * has not configured one yet.
	 */
	public static function inquiry_url(): string {
		$url = self::get( 'inquiry_url' );

		if ( '' === $url ) {
			$page = get_page_by_path( 'contact' );

			if ( ! $page instanceof \WP_Post ) {
				$page = get_page_by_path( 'تماس-با-ما' );
			}

			$url = $page instanceof \WP_Post ? (string) get_permalink( $page ) : '';
		}

		/**
		 * Filters the inquiry / contact page URL.
		 *
		 * @param string $url Inquiry URL, empty when not configured.
		 */
		return (string) apply_filters( 'erfansanat/site_info/inquiry_url', $url );
	}

	/**
	 * Contact URL that is always usable in a CTA.
	 *
	 * Falls back to the front page so a button never produces a dead link.
	 */
	public static function contact_url(): string {
		$url = self::inquiry_url();

		return '' !== $url ? $url : home_url( '/' );
	}

	/**
	 * Public catalogue page or PDF URL.
	 */
	public static function catalog_url(): string {
		return self::get( 'catalog_url' );
	}

	/**
	 * Google Maps embed URL or iframe markup of the location.
	 */
	public static function map_embed(): string {
		$embed = self::get( 'map_embed' );

		if ( '' === $embed ) {
			return '';
		}

		// Accept either a raw embed URL or a full iframe pasted from Google Maps.
		if ( ! str_contains( $embed, '<iframe' ) ) {
			return sprintf(
				'<iframe src="%s" title="%s" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="esp-map__frame"></iframe>',
				esc_url( $embed ),
				esc_attr__( 'نقشه محل شرکت', 'erfansanat-pro' )
			);
		}

		return wp_kses(
			$embed,
			array(
				'iframe' => array(
					'src'             => true,
					'width'           => true,
					'height'          => true,
					'style'           => true,
					'title'           => true,
					'loading'         => true,
					'allowfullscreen' => true,
					'referrerpolicy'  => true,
				),
			)
		);
	}

	/**
	 * Build a `tel:` link from a displayable phone number.
	 *
	 * Persian digits and separators are normalised so the link always works.
	 *
	 * @param string $number Displayable number.
	 */
	public static function tel_link( string $number ): string {
		$ascii = \ErfanSanatPro\Security\Sanitizer::to_ascii_digits( $number );
		$clean = preg_replace( '/[^0-9+]/', '', $ascii );

		return 'tel:' . ( is_string( $clean ) ? $clean : '' );
	}

	/**
	 * Build a WhatsApp deep link when only a number is configured.
	 *
	 * @param string $number Phone number.
	 */
	public static function whatsapp_link( string $number ): string {
		$ascii = \ErfanSanatPro\Security\Sanitizer::to_ascii_digits( $number );
		$clean = preg_replace( '/[^0-9]/', '', $ascii );
		$clean = is_string( $clean ) ? $clean : '';

		if ( str_starts_with( $clean, '0' ) ) {
			$clean = '98' . substr( $clean, 1 );
		}

		return 'https://wa.me/' . $clean;
	}
}
