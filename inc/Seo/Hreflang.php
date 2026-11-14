<?php
/**
 * hreflang tags.
 *
 * The production data already stores translated URLs in `hrefmeta_en`,
 * `hrefmeta_ar` and `hrefmeta_fa` on posts, pages, products, projects and
 * taxonomy terms — this module turns those rows into valid `<link rel="alternate">`
 * tags with an `x-default`, which is exactly what the previous site used a
 * dedicated plugin for.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Seo;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\TermMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Multilingual link tags.
 */
final class Hreflang implements Module {

	/**
	 * Locales the content model supports.
	 */
	private const LOCALES = array( 'en', 'ar', 'fa' );

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'output' ), 4 );
	}

	/**
	 * Print the alternate links.
	 */
	public function output(): void {
		if ( ! erfan_option( 'enable_hreflang', true ) ) {
			return;
		}

		$links = self::links();

		if ( count( $links ) < 2 ) {
			return;
		}

		foreach ( $links as $locale => $url ) {
			printf(
				'<link rel="alternate" hreflang="%1$s" href="%2$s">' . "\n",
				esc_attr( $locale ),
				esc_url( $url )
			);
		}
	}

	/**
	 * Build the locale => URL map for the current request.
	 *
	 * @return array<string, string>
	 */
	public static function links(): array {
		$urls     = array();
		$current  = self::canonical();

		if ( '' === $current ) {
			return array();
		}

		$stored = self::stored();

		foreach ( $stored as $locale => $url ) {
			if ( '' !== $url ) {
				$urls[ $locale ] = $url;
			}
		}

		if ( ! $urls ) {
			return array();
		}

		/* The current page is always part of the set. */
		$current_locale = 'fa';

		if ( is_singular() || is_tax() || is_category() || is_tag() ) {
			/* Respect the site's own language setting when it is not Persian. */
			$locale = (string) get_locale();

			if ( 0 === strpos( $locale, 'ar' ) ) {
				$current_locale = 'ar';
			} elseif ( 0 === strpos( $locale, 'en' ) ) {
				$current_locale = 'en';
			}
		}

		$urls[ $current_locale ] = $current;

		/* x-default points at the Persian (primary) version. */
		$urls['x-default'] = $urls['fa'] ?? $current;

		/**
		 * Filters the hreflang link map.
		 *
		 * @param array<string, string> $urls    Locale => URL.
		 * @param string                $current Current canonical URL.
		 */
		return (array) apply_filters( 'erfan_sanat/hreflang/links', $urls, $current );
	}

	/**
	 * Read the stored alternate URLs for the current object.
	 *
	 * @return array<string, string>
	 */
	private static function stored(): array {
		$urls = array();

		if ( is_singular() ) {
			$post_id = (int) get_the_ID();

			foreach ( self::LOCALES as $locale ) {
				$url = trim( (string) get_post_meta( $post_id, 'hrefmeta_' . $locale, true ) );

				if ( '' !== $url ) {
					$urls[ $locale ] = esc_url_raw( $url );
				}
			}

			return $urls;
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				return TermMeta::hreflang( (int) $term->term_id );
			}
		}

		/* Home/front page translations are configured as theme options. */
		if ( is_front_page() || is_home() ) {
			foreach ( self::LOCALES as $locale ) {
				$url = trim( (string) erfan_option( 'hrefmeta_home_' . $locale, '' ) );

				if ( '' !== $url ) {
					$urls[ $locale ] = esc_url_raw( $url );
				}
			}
		}

		return $urls;
	}

	/**
	 * Canonical URL of the current request (delegated to the meta module).
	 */
	private static function canonical(): string {
		return Meta::canonical();
	}

}
