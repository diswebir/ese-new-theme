<?php
/**
 * Performance / Core Web Vitals optimisations.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resource hints for faster first paint.
 *
 * @param array  $hints Hints.
 * @param string $relation Relation type.
 * @return array
 */
function sanirma_resource_hints( $hints, $relation ) {
	if ( 'preconnect' === $relation && sanirma_opt( 'font_url' ) ) {
		$host = wp_parse_url( sanirma_opt( 'font_url' ), PHP_URL_SCHEME ) . '://' . wp_parse_url( sanirma_opt( 'font_url' ), PHP_URL_HOST );
		$hints[] = array( 'href' => $host, 'crossorigin' );
	}
	return $hints;
}
add_filter( 'wp_resource_hints', 'sanirma_resource_hints', 10, 2 );

/**
 * Trim the WordPress head of things a marketing site does not need.
 *
 * @return void
 */
function sanirma_clean_head() {
	if ( ! sanirma_is_on( 'perf_clean_head' ) ) {
		return;
	}
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
}
add_action( 'init', 'sanirma_clean_head' );

/**
 * Disable the emoji scripts (saves ~15KB and two requests).
 *
 * @return void
 */
function sanirma_disable_emojis() {
	if ( ! sanirma_is_on( 'perf_no_emoji' ) ) {
		return;
	}

	/* Front-end. */
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );

	/* Admin — this is what pulls twemoji images from an external CDN. */
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'embed_head', 'print_emoji_detection_script' );

	/* Feeds and mail. */
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

	/* Never rewrite an emoji into a remote <img>. */
	add_filter( 'emoji_svg_url', '__return_false' );
	add_filter( 'option_use_smilies', '__return_zero' );
	add_filter(
		'tiny_mce_plugins',
		function ( $plugins ) {
			return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
		}
	);
	add_filter(
		'wp_resource_hints',
		function ( $urls, $relation ) {
			if ( 'dns-prefetch' !== $relation ) {
				return $urls;
			}
			return array_filter(
				$urls,
				function ( $url ) {
					$url = is_array( $url ) && isset( $url['href'] ) ? $url['href'] : $url;
					return is_string( $url ) ? ( false === strpos( $url, 'twemoji' ) && false === strpos( $url, 's.w.org' ) ) : true;
				}
			);
		},
		20,
		2
	);
}
add_action( 'init', 'sanirma_disable_emojis' );

/**
 * Keep avatars local: Gravatar is an external request (and blocked in Iran).
 *
 * @param string $avatar Avatar HTML.
 * @return string
 */
function sanirma_local_avatar( $avatar ) {
	if ( ! sanirma_is_on( 'perf_local_avatar' ) ) {
		return $avatar;
	}
	$local = SANIRMA_URI . '/assets/img/avatar.svg';
	return preg_replace( '/src=("|\')[^"\']*("|\')/', 'src="' . esc_url( $local ) . '"', (string) $avatar );
}
add_filter( 'get_avatar', 'sanirma_local_avatar', 20 );

/**
 * Stop WordPress from asking gravatar.com for the URL as well.
 *
 * @param string $url Avatar URL.
 * @return string
 */
function sanirma_local_avatar_url( $url ) {
	if ( ! sanirma_is_on( 'perf_local_avatar' ) ) {
		return $url;
	}
	return SANIRMA_URI . '/assets/img/avatar.svg';
}
add_filter( 'get_avatar_url', 'sanirma_local_avatar_url', 20 );

/**
 * Remove the oEmbed discovery + wp-embed script.
 *
 * @return void
 */
function sanirma_disable_embeds() {
	if ( ! sanirma_is_on( 'perf_no_embeds' ) ) {
		return;
	}
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	wp_deregister_script( 'wp-embed' );
}
add_action( 'wp_footer', 'sanirma_disable_embeds' );

/**
 * Defer the theme script so it never blocks rendering.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function sanirma_defer_scripts( $tag, $handle ) {
	if ( is_admin() || ! sanirma_is_on( 'perf_defer_js' ) ) {
		return $tag;
	}
	$defer = array( 'sanirma-theme' );
	if ( in_array( $handle, $defer, true ) && false === strpos( $tag, 'defer' ) ) {
		$tag = str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'sanirma_defer_scripts', 10, 2 );

/**
 * Give the LCP hero image a high priority and skip lazy-loading it.
 *
 * @param string|bool $value   Loading attribute value.
 * @param string      $image   Image markup.
 * @param string      $context Context.
 * @return string|bool
 */
function sanirma_skip_lazy_first_image( $value, $image, $context ) {
	if ( 'the_content' !== $context ) {
		return $value;
	}
	static $first = true;
	if ( $first ) {
		$first = false;
		return false;
	}
	return $value;
}
add_filter( 'wp_img_tag_add_loading_attr', 'sanirma_skip_lazy_first_image', 10, 3 );

/**
 * Preload the hero image on the front page (largest contentful paint).
 *
 * @return void
 */
function sanirma_preload_hero() {
	if ( ! is_front_page() || ! sanirma_is_on( 'perf_preload_lcp' ) ) {
		return;
	}
	$hero = sanirma_image_url( sanirma_opt( 'hero_image' ) );
	if ( ! $hero || 0 === strpos( $hero, 'data:' ) ) {
		return;
	}
	echo '<link rel="preload" as="image" href="' . esc_url( $hero ) . '" fetchpriority="high" />' . "\n";
}
add_action( 'wp_head', 'sanirma_preload_hero', 1 );

/**
 * Limit heavy revisions on the custom types (keeps the DB lean).
 *
 * @param int     $num  Number.
 * @param WP_Post $post Post.
 * @return int
 */
function sanirma_limit_revisions( $num, $post ) {
	if ( $post && 0 === strpos( (string) $post->post_type, 'sanirma_' ) ) {
		return 5;
	}
	return $num;
}
add_filter( 'wp_revisions_to_keep', 'sanirma_limit_revisions', 10, 2 );

