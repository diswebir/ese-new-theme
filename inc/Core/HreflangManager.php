<?php
/**
 * Native hreflang manager.
 *
 * Reads the shared `hrefmeta_en` / `hrefmeta_ar` / `hrefmeta_fa` meta values
 * from posts, pages, products, projects and from the project/blog/shop
 * taxonomies, then prints standards-compliant `<link rel="alternate">` tags in
 * `wp_head`. Replaces the site's custom hreflang plugin with zero dependencies.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;

defined('ABSPATH') || exit;

/**
 * Emits `<link rel="alternate" hreflang="…">` tags for the queried object.
 */
final class HreflangManager implements Bootable {

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('wp_head', array( $this, 'render' ), 2);
	}

	/**
	 * Post types carrying the shared hreflang meta keys.
	 *
	 * @return array<int, string>
	 */
	public static function supported_post_types(): array {
		$post_types = array_filter(
			Keys::shared_post_types(),
			static fn( string $post_type ): bool => post_type_exists($post_type)
		);

		/**
		 * Filters the post types that emit hreflang tags.
		 *
		 * @param array<int, string> $post_types Post type slugs.
		 */
		return array_values((array) apply_filters('erfansanat_pro/hreflang/post_types', array_values($post_types)));
	}

	/**
	 * Taxonomies carrying the shared hreflang meta keys.
	 *
	 * @return array<int, string>
	 */
	public static function supported_taxonomies(): array {
		$taxonomies = array_filter(
			Keys::shared_taxonomies(),
			static fn( string $taxonomy ): bool => taxonomy_exists($taxonomy)
		);

		/**
		 * Filters the taxonomies that emit hreflang tags.
		 *
		 * @param array<int, string> $taxonomies Taxonomy slugs.
		 */
		return array_values((array) apply_filters('erfansanat_pro/hreflang/taxonomies', array_values($taxonomies)));
	}

	/**
	 * Build the language => URL map for a post-like object.
	 *
	 * @param int $object_id Post ID.
	 * @return array<string, string>
	 */
	public static function get_links_for_post( int $object_id ): array {
		$object_id = absint($object_id);

		if ($object_id <= 0) {
			return array();
		}

		$links = array();

		foreach (Keys::hreflang_map() as $language => $meta_key) {
			$url = self::normalize_url(get_post_meta($object_id, $meta_key, true));

			if ('' !== $url) {
				$links[ $language ] = $url;
			}
		}

		return $links;
	}

	/**
	 * Build the language => URL map for a term.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Optional taxonomy slug used for filtering.
	 * @return array<string, string>
	 */
	public static function get_links_for_term( int $term_id, string $taxonomy = '' ): array {
		$term_id = absint($term_id);

		if ($term_id <= 0) {
			return array();
		}

		if ('' !== $taxonomy && ! in_array($taxonomy, self::supported_taxonomies(), true)) {
			return array();
		}

		$links = array();

		foreach (Keys::hreflang_map() as $language => $meta_key) {
			$url = self::normalize_url(get_term_meta($term_id, $meta_key, true));

			if ('' !== $url) {
				$links[ $language ] = $url;
			}
		}

		return $links;
	}

	/**
	 * Print the hreflang tags for the currently queried object.
	 */
	public function render(): void {
		if (! $this->should_render()) {
			return;
		}

		$links = $this->resolve_links();

		/**
		 * Filters the emitted hreflang links before they are printed.
		 *
		 * @param array<string, string> $links Language code => absolute URL.
		 */
		$links = (array) apply_filters('erfansanat_pro/hreflang/links', $links);

		if (array() === $links) {
			return;
		}

		foreach ($links as $language => $url) {
			$language = sanitize_key((string) $language);
			$url      = self::normalize_url($url);

			if ('' === $language || '' === $url) {
				continue;
			}

			printf(
				'<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n",
				esc_attr($language),
				esc_url($url)
			);
		}

		/*
		 * Persian is the primary site language: it doubles as `x-default` for
		 * visitors whose locale matches none of the declared alternates.
		 */
		if (isset($links['fa'])) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url(self::normalize_url($links['fa']))
			);
		}
	}

	/**
	 * Whether hreflang output applies to the current request.
	 */
	private function should_render(): bool {
		if (is_admin() || is_feed() || is_robots() || is_trackback() || is_404() || is_preview()) {
			return false;
		}

		/**
		 * Filters whether hreflang tags are printed for the current request.
		 *
		 * @param bool $enabled Whether to print hreflang tags.
		 */
		return (bool) apply_filters('erfansanat_pro/hreflang/enabled', true);
	}

	/**
	 * Resolve the hreflang map for the queried object.
	 *
	 * @return array<string, string>
	 */
	private function resolve_links(): array {
		if (is_singular()) {
			$queried = get_queried_object();

			if ($queried instanceof \WP_Post && in_array($queried->post_type, self::supported_post_types(), true)) {
				return self::get_links_for_post((int) $queried->ID);
			}

			return array();
		}

		if (is_tax() || is_category() || is_tag()) {
			$queried = get_queried_object();

			if ($queried instanceof \WP_Term) {
				return self::get_links_for_term((int) $queried->term_id, (string) $queried->taxonomy);
			}

			return array();
		}

		if (function_exists('is_shop') && is_shop()) {
			$shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;

			return $shop_id > 0 ? self::get_links_for_post($shop_id) : array();
		}

		/*
		 * The blog index and the WooCommerce shop page are both "virtual"
		 * archives pointing at a real page; that page owns the meta values.
		 */
		$page_id = 0;

		if (is_home()) {
			$page_id = (int) get_option('page_for_posts');
		}

		if ($page_id > 0) {
			return self::get_links_for_post($page_id);
		}

		return array();
	}

	/**
	 * Normalise a stored hreflang value into an absolute, safe URL.
	 *
	 * Accepts absolute URLs, protocol-relative URLs and site-relative paths.
	 * Anything that is not an http(s) URL after normalisation is discarded.
	 *
	 * @param mixed $value Raw meta value.
	 */
	public static function normalize_url( $value ): string {
		if (! is_string($value)) {
			return '';
		}

		$value = trim($value);

		if ('' === $value) {
			return '';
		}

		if (str_starts_with($value, '//')) {
			$value = (is_ssl() ? 'https:' : 'http:') . $value;
		} elseif (str_starts_with($value, '/')) {
			$value = home_url($value);
		} elseif (! preg_match('#^https?://#i', $value)) {
			$value = home_url('/' . ltrim($value, '/'));
		}

		$url = esc_url_raw($value, array( 'http', 'https' ));

		if ('' === $url) {
			return '';
		}

		$scheme = wp_parse_url($url, PHP_URL_SCHEME);

		if (! is_string($scheme) || ! in_array(strtolower($scheme), array( 'http', 'https' ), true)) {
			return '';
		}

		return $url;
	}
}
