<?php
/**
 * Low-risk WordPress head and emoji optimizations.
 *
 * This class deliberately leaves the REST API, core scripts, and WooCommerce
 * assets intact so editor and storefront functionality remain compatible.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

final class Optimizer {
	public function __construct() {
		add_action( 'init', array( $this, 'remove_unneeded_head_metadata' ), 20 );
		add_action( 'init', array( $this, 'disable_emoji_assets' ), 20 );
		add_filter( 'emoji_svg_url', '__return_empty_string' );
		add_filter( 'wp_resource_hints', array( $this, 'remove_emoji_dns_prefetch' ), 10, 2 );
	}

	/** Remove legacy discovery output that is not required by this theme. */
	public function remove_unneeded_head_metadata(): void {
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
	}

	/** Remove core emoji scripts/styles without deregistering other dependencies. */
	public function disable_emoji_assets(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'tiny_mce_plugins', array( $this, 'remove_tinymce_emoji_plugin' ) );
	}

	/**
	 * Remove the emoji CDN from DNS prefetch hints.
	 *
	 * @param array  $urls          Resource hints.
	 * @param string $relation_type Hint relation type.
	 * @return array
	 */
	public function remove_emoji_dns_prefetch( array $urls, string $relation_type ): array {
		if ( 'dns-prefetch' !== $relation_type ) {
			return $urls;
		}

		return array_values(
			array_filter(
				$urls,
				static function ( $url ): bool {
					if ( is_array( $url ) ) {
						$href = isset( $url['href'] ) && is_string( $url['href'] ) ? $url['href'] : '';
					} elseif ( is_string( $url ) ) {
						$href = $url;
					} else {
						return true;
					}

					return false === strpos( $href, 'https://s.w.org/images/core/emoji/' );
				}
			)
		);
	}

	/**
	 * Remove only the TinyMCE emoji plugin, if present.
	 *
	 * @param array $plugins TinyMCE plugin names.
	 * @return array
	 */
	public function remove_tinymce_emoji_plugin( array $plugins ): array {
		return array_values( array_diff( $plugins, array( 'wpemoji' ) ) );
	}
}
