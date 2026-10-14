<?php
/**
 * hreflang alternate links and language switcher.
 *
 * Replaces the legacy hreflang plugin: the theme reads the exact `hrefmeta_fa`,
 * `hrefmeta_en` and `hrefmeta_ar` keys that already exist on posts, pages,
 * products, projects and taxonomy terms, prints the alternate tags in the head
 * and exposes the same data to the header language switcher.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Hreflang;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Outputs alternate links and prepares the switcher items.
 */
final class Alternate_Links implements Bootable {

	/**
	 * Native language labels, ordered by priority of the current site.
	 *
	 * @return array<string, string>
	 */
	public static function language_labels(): array {
		return array(
			'fa' => 'فارسی',
			'en' => 'English',
			'ar' => 'العربية',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'hreflang.alternate-links';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'output' ), 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Output happens on `wp_head`.
	}

	/**
	 * Print the alternate link tags of the current request.
	 */
	public function output(): void {
		if ( ! $this->should_output() ) {
			return;
		}

		$links = self::links();

		if ( count( $links ) < 2 ) {
			// A single URL is not a set of alternates: nothing useful to print.
			return;
		}

		foreach ( $links as $lang => $url ) {
			printf(
				'<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n",
				esc_attr( $lang ),
				esc_url( $url )
			);
		}

		$x_default = $links['fa'] ?? reset( $links );

		if ( is_string( $x_default ) && '' !== $x_default ) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url( $x_default )
			);
		}
	}

	/**
	 * Whether the theme should print alternate links itself.
	 *
	 * A dedicated SEO plugin (Yoast, Rank Math, SEOPress) already prints them;
	 * the theme steps aside to avoid duplicate tags.
	 */
	private function should_output(): bool {
		$handled_elsewhere = defined( 'WPSEO_VERSION' )
			|| defined( 'RANK_MATH_VERSION' )
			|| defined( 'SEOPRESS_VERSION' )
			|| function_exists( 'rank_math' )
			|| function_exists( 'wpseo_init' );

		/**
		 * Filters whether the theme prints its own hreflang tags.
		 *
		 * @param bool $should_output Whether to print the tags.
		 */
		return (bool) apply_filters( 'erfansanat/hreflang/output', ! $handled_elsewhere );
	}

	/**
	 * Alternate URLs of the current request, keyed by language code.
	 *
	 * The URL of the current language is always present: it is either the
	 * stored `hrefmeta_{lang}` value or the canonical permalink when the page
	 * itself is the Persian (default) version.
	 *
	 * @param int|null    $object_id Object ID; defaults to the queried object.
	 * @param string|null $type      `post` or `term`; detected automatically.
	 *
	 * @return array<string, string> Language code => absolute URL.
	 */
	public static function links( ?int $object_id = null, ?string $type = null ): array {
		$context = null === $object_id ? self::context() : array(
			'id'   => $object_id,
			'type' => $type ?? 'post',
		);

		if ( null === $context ) {
			return array();
		}

		$urls = Meta::hreflang( $context['id'], $context['type'] );

		$current_url = self::canonical_url( $context['id'], $context['type'] );

		// The Persian tree is the site's default language tree.
		if ( '' !== $current_url && ! isset( $urls['fa'] ) ) {
			$urls['fa'] = $current_url;
		}

		$ordered = array();

		foreach ( array_keys( self::language_labels() ) as $lang ) {
			if ( isset( $urls[ $lang ] ) && '' !== $urls[ $lang ] ) {
				$ordered[ $lang ] = $urls[ $lang ];
			}
		}

		// Any additional language key found in the database is preserved.
		foreach ( $urls as $lang => $url ) {
			if ( ! isset( $ordered[ $lang ] ) && '' !== $url ) {
				$ordered[ $lang ] = $url;
			}
		}

		/**
		 * Filters the alternate URLs of the current request.
		 *
		 * @param array<string, string> $ordered Language code => URL.
		 * @param int                   $object_id Object ID.
		 * @param string                $type    Object type.
		 */
		return (array) apply_filters( 'erfansanat/hreflang/links', $ordered, $context['id'], $context['type'] );
	}

	/**
	 * Items for the header language switcher.
	 *
	 * @return list<array{lang: string, label: string, url: string, current: bool}>
	 */
	public static function switcher_items(): array {
		$links  = self::links();
		$items  = array();
		$labels = self::language_labels();

		$site_locale = strtolower( substr( (string) get_locale(), 0, 2 ) );
		$current_url = self::canonical_url();

		foreach ( $links as $lang => $url ) {
			$items[] = array(
				'lang'    => $lang,
				'label'   => $labels[ $lang ] ?? strtoupper( $lang ),
				'url'     => $url,
				'current' => $lang === $site_locale || untrailingslashit( $url ) === untrailingslashit( $current_url ),
			);
		}

		/**
		 * Filters the language switcher items.
		 *
		 * @param list<array{lang: string, label: string, url: string, current: bool}> $items Switcher items.
		 */
		return (array) apply_filters( 'erfansanat/hreflang/switcher_items', $items );
	}

	/* ---------------------------------------------------------------------
	 * Internals
	 * ------------------------------------------------------------------ */

	/**
	 * Queried object of the current request.
	 *
	 * @return array{id: int, type: string}|null
	 */
	private static function context(): ?array {
		if ( is_singular() || is_page() ) {
			$object_id = (int) get_queried_object_id();

			return $object_id > 0 ? array(
				'id'   => $object_id,
				'type' => 'post',
			) : null;
		}

		if ( is_tax() || is_category() || is_tag() ) {
			$object_id = (int) get_queried_object_id();

			return $object_id > 0 ? array(
				'id'   => $object_id,
				'type' => 'term',
			) : null;
		}

		if ( is_front_page() ) {
			$front_id = (int) get_option( 'page_on_front' );

			return $front_id > 0 ? array(
				'id'   => $front_id,
				'type' => 'post',
			) : null;
		}

		if ( is_home() ) {
			$blog_id = (int) get_option( 'page_for_posts' );

			return $blog_id > 0 ? array(
				'id'   => $blog_id,
				'type' => 'post',
			) : null;
		}

		return null;
	}

	/**
	 * Canonical URL of an object.
	 *
	 * @param int|null    $object_id Object ID; defaults to the queried object.
	 * @param string|null $type      `post` or `term`.
	 */
	private static function canonical_url( ?int $object_id = null, ?string $type = null ): string {
		$context = null === $object_id ? self::context() : array(
			'id'   => $object_id,
			'type' => $type ?? 'post',
		);

		if ( null === $context ) {
			return '';
		}

		if ( 'term' === $context['type'] ) {
			$term = get_term( $context['id'] );

			if ( ! $term instanceof \WP_Term ) {
				return '';
			}

			$link = get_term_link( $term );

			return is_wp_error( $link ) ? '' : (string) $link;
		}

		$permalink = get_permalink( $context['id'] );

		return is_string( $permalink ) ? $permalink : '';
	}
}
