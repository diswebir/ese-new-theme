<?php
/**
 * Frontend performance and output hygiene.
 *
 * The theme natively replaces the usual "optimisation plugin" feature set:
 * emoji/oEmbed/head cruft removal, jQuery Migrate removal on the frontend and
 * block library CSS that is only dropped when the page really has no blocks.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use ErfanSanat\Theme\Contracts\Bootable;

defined('ABSPATH') || exit;

/**
 * Head cleanup and asset tuning.
 */
final class Optimizer implements Bootable {

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		if (! $this->is_enabled()) {
			return;
		}

		$this->clean_head();
		$this->optimize_assets();
	}

	/**
	 * Global switch for every optimisation below.
	 */
	private function is_enabled(): bool {
		/**
		 * Filters whether the theme optimiser runs at all.
		 *
		 * @param bool $enabled Optimiser status.
		 */
		return (bool) apply_filters('erfansanat_pro/optimizer/enabled', true);
	}

	/**
	 * Remove emoji, oEmbed discovery and generator cruft from the document head.
	 */
	private function clean_head(): void {
		remove_action('wp_head', 'print_emoji_detection_script', 7);
		remove_action('wp_print_styles', 'print_emoji_styles');
		remove_action('admin_print_scripts', 'print_emoji_detection_script');
		remove_action('admin_print_styles', 'print_emoji_styles');
		remove_filter('the_content_feed', 'wp_staticize_emoji');
		remove_filter('comment_text_rss', 'wp_staticize_emoji');
		remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
		add_filter('emoji_svg_url', '__return_false');
		add_filter('tiny_mce_plugins', array( $this, 'filter_tinymce_plugins' ));

		remove_action('wp_head', 'wp_oembed_add_discovery_links');
		remove_action('wp_head', 'wp_oembed_add_host_js');
		add_filter('embed_oembed_discover', '__return_false');

		remove_action('wp_head', 'wp_generator');
		remove_action('wp_head', 'rsd_link');
		remove_action('wp_head', 'wlwmanifest_link');
		remove_action('wp_head', 'wp_shortlink_wp_head');
		add_filter('the_generator', '__return_empty_string');
	}

	/**
	 * Asset-level optimisations.
	 */
	private function optimize_assets(): void {
		add_action('wp_enqueue_scripts', array( $this, 'maybe_drop_block_styles' ), 100);
		add_action('wp_default_scripts', array( $this, 'maybe_dequeue_jquery_migrate' ));

		/**
		 * Filters whether `?ver=` query strings are stripped from theme assets.
		 *
		 * @param bool $strip Whether to strip asset version query strings.
		 */
		if ((bool) apply_filters('erfansanat_pro/optimizer/strip_asset_versions', false)) {
			add_filter('style_loader_src', array( $this, 'strip_asset_version' ), 15);
			add_filter('script_loader_src', array( $this, 'strip_asset_version' ), 15);
		}
	}

	/**
	 * Drop the WP Emoji TinyMCE plugin.
	 *
	 * @param array<int, mixed> $plugins TinyMCE plugin list.
	 * @return array<int, mixed>
	 */
	public function filter_tinymce_plugins( $plugins ): array {
		if (! is_array($plugins)) {
			return array();
		}

		return array_values(
			array_filter(
				$plugins,
				static fn( $plugin ): bool => 'wpemoji' !== $plugin
			)
		);
	}

	/**
	 * Remove the WordPress block library CSS on block-free classic content.
	 */
	public function maybe_drop_block_styles(): void {
		if (is_admin() || is_customize_preview()) {
			return;
		}

		$queried = get_queried_object();

		if ($queried instanceof \WP_Post && has_blocks($queried)) {
			return;
		}

		$styles = array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' );

		foreach ($styles as $handle) {
			wp_dequeue_style($handle);
			wp_deregister_style($handle);
		}
	}

	/**
	 * Remove jQuery Migrate on the frontend (admin keeps it for compatibility).
	 *
	 * @param \WP_Scripts $scripts Script registry.
	 */
	public function maybe_dequeue_jquery_migrate( $scripts ): void {
		if (is_admin() || ! $scripts instanceof \WP_Scripts || empty($scripts->registered['jquery'])) {
			return;
		}

		/**
		 * Filters whether jQuery Migrate is removed from the frontend.
		 *
		 * @param bool $remove Whether to remove jQuery Migrate.
		 */
		if (! (bool) apply_filters('erfansanat_pro/optimizer/dequeue_jquery_migrate', true)) {
			return;
		}

		$jquery = $scripts->registered['jquery'];

		if (! empty($jquery->deps)) {
			$jquery->deps = array_values(
				array_filter(
					$jquery->deps,
					static fn( $dep ): bool => 'jquery-migrate' !== $dep
				)
			);
		}
	}

	/**
	 * Strip the `?ver=` query string from theme-owned asset URLs.
	 *
	 * @param string $src Asset URL.
	 */
	public function strip_asset_version( $src ): string {
		if (! is_string($src) || '' === $src) {
			return (string) $src;
		}

		if (false === strpos($src, ERFANSANAT_PRO_URI)) {
			return $src;
		}

		$parts = wp_parse_url($src);

		if (! is_array($parts) || empty($parts['query'])) {
			return $src;
		}

		parse_str($parts['query'], $query);

		unset($query['ver']);

		if (array() === $query) {
			$parts['query'] = null;
		} else {
			$parts['query'] = http_build_query($query);
		}

		return (string) $this->build_url($parts);
	}

	/**
	 * Rebuild a URL from `wp_parse_url()` parts.
	 *
	 * @param array<string, string|null> $parts Parsed URL parts.
	 */
	private function build_url( array $parts ): string {
		$scheme   = isset($parts['scheme']) ? $parts['scheme'] . '://' : '';
		$user     = $parts['user'] ?? '';
		$pass     = isset($parts['pass']) ? ':' . $parts['pass'] : '';
		$auth     = '' !== $user ? $user . $pass . '@' : '';
		$host     = $parts['host'] ?? '';
		$port     = isset($parts['port']) ? ':' . $parts['port'] : '';
		$path     = $parts['path'] ?? '';
		$query    = isset($parts['query']) && '' !== $parts['query'] ? '?' . $parts['query'] : '';
		$fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

		return $scheme . $auth . $host . $port . $path . $query . $fragment;
	}
}
