<?php
/**
 * Performance trimming for a classic theme.
 *
 * Only unambiguously safe removals are performed: nothing here can change the
 * rendered content of a post, a project or a product.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Setup;

use ErfanSanatPro\Contracts\Bootable;

defined( 'ABSPATH' ) || exit;

/**
 * Removes front-end weight that the theme replaces natively.
 */
final class Performance implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'setup.performance';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'disable_emojis' ) );
		add_action( 'wp_footer', array( $this, 'deregister_embed_script' ), 1 );
		add_filter( 'the_content_feed', array( $this, 'filter_feed_content' ) );
		add_action( 'wp_head', array( $this, 'remove_head_noise' ), 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing further.
	}

	/**
	 * Drop the emoji detection script and styles.
	 *
	 * Emoji still render: they are plain Unicode characters in the content.
	 */
	public function disable_emojis(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter( 'tiny_mce_plugins', array( $this, 'filter_tinymce_plugins' ) );
	}

	/**
	 * Remove the emoji TinyMCE plugin.
	 *
	 * @param array<int|string, mixed> $plugins Editor plugins.
	 *
	 * @return array<int|string, mixed>
	 */
	public function filter_tinymce_plugins( array $plugins ): array {
		return array_values( array_diff( $plugins, array( 'wpemoji' ) ) );
	}

	/**
	 * The theme does not use WordPress oEmbed auto-discovery on the front end;
	 * embeds inserted in content keep working because `wp-embed.js` is only the
	 * discovery helper.
	 */
	public function deregister_embed_script(): void {
		wp_deregister_script( 'wp-embed' );
	}

	/**
	 * Keep feed content clean of emoji <img> replacements.
	 *
	 * @param string $content Feed content.
	 */
	public function filter_feed_content( string $content ): string {
		return function_exists( 'wp_staticize_emoji' ) ? wp_staticize_emoji( $content ) : $content;
	}

	/**
	 * Remove legacy head tags that add weight or leak information.
	 *
	 * Handled elsewhere: `wp_generator` (Hardening), `wlwmanifest` and `rsd_link`
	 * are removed by the security service.
	 */
	public function remove_head_noise(): void {
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	}
}
