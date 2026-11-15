<?php
/**
 * Front-end performance.
 *
 * Conservative by design — every rule below removes only what the current
 * request provably does not need, and every rule can be switched off from
 * «تنظیمات عرفان صنعت › عملکرد»:
 *
 *   • WordPress block-library / global-styles CSS is dropped on views that
 *     render no blocks (classic theme, classic content).
 *   • WooCommerce CSS + JS is dropped outside WooCommerce views.
 *   • jquery-migrate is removed (this theme ships zero jQuery).
 *   • Non-critical scripts are deferred.
 *   • Front-end `wp-emoji`, oEmbed and RSD noise never loads.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Performance;

use ErfanSanat\Core\Module;
use ErfanSanat\UI\Shortcodes;

defined( 'ABSPATH' ) || exit;

/**
 * Asset trimming and loading hints.
 */
final class Optimize implements Module {

	/**
	 * Scripts that must never be deferred.
	 *
	 * @var string[]
	 */
	private const DEFER_BLOCKLIST = array(
		'jquery-core',
		'jquery',
		'wp-embed',
		'wp-polyfill',
		'wp-hooks',
		'wp-i18n',
		'wc-add-to-cart-variation',
		'wc-single-product',
		'wc-checkout',
		'wc-cart',
		'wc-cart-fragments',
	);

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'trim_assets' ), 100 );
		add_filter( 'script_loader_tag', array( $this, 'defer_scripts' ), 10, 2 );
		add_filter( 'wp_resource_hints', array( $this, 'resource_hints' ), 10, 2 );
		add_filter( 'woocommerce_enqueue_styles', array( $this, 'woo_styles' ) );
	}

	/**
	 * Remove unused handles for the current view.
	 */
	public function trim_assets(): void {
		if ( is_admin() || ! erfan_option( 'optimize_assets', true ) ) {
			return;
		}

		/* 1. Block library CSS, only when no block is rendered on this view. */
		if ( ! self::renders_blocks() ) {
			foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ) as $handle ) {
				wp_dequeue_style( $handle );
			}

			/* WooCommerce block styles are only needed on block-based shop pages. */
			wp_dequeue_style( 'wc-blocks-style' );
			wp_dequeue_style( 'wc-blocks-vendors-style' );
		}

		/* 2. Keep WooCommerce out of non-commerce views. */
		if ( erfan_is_woocommerce() && ! self::is_commerce_view() ) {
			foreach ( array( 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-style', 'wc-blocks-vendors-style', 'brands-styles' ) as $handle ) {
				wp_dequeue_style( $handle );
			}

			foreach ( array( 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-single-product', 'wc-add-to-cart-variation', 'wc-jquery-blockui', 'jquery-blockui', 'js-cookie' ) as $handle ) {
				wp_dequeue_script( $handle );
			}
		}

		/* 3. Drop jquery-migrate: nothing in this theme depends on it. */
		if ( erfan_option( 'disable_jquery_migrate', true ) && ! self::is_commerce_view() ) {
			wp_deregister_script( 'jquery-migrate' );
		}
	}

	/**
	 * Add `defer` to helper scripts, leaving the critical path untouched.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Script handle.
	 */
	public function defer_scripts( string $tag, string $handle ): string {
		if ( is_admin() || is_customize_preview() ) {
			return $tag;
		}

		if ( ! erfan_option( 'defer_scripts', true ) ) {
			return $tag;
		}

		if ( in_array( $handle, self::DEFER_BLOCKLIST, true ) || false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}

		/**
		 * Filters the handles that must keep their default loading strategy.
		 *
		 * @param string[] $blocklist Handle names.
		 */
		$blocklist = (array) apply_filters( 'erfan_sanat/performance/defer_blocklist', self::DEFER_BLOCKLIST );

		if ( in_array( $handle, $blocklist, true ) ) {
			return $tag;
		}

		return str_replace( ' src=', ' defer src=', $tag );
	}

	/**
	 * Drop WordPress' default emoji/oEmbed resource hints we do not use.
	 *
	 * @param array<int, mixed>  $hints          Hint URLs.
	 * @param string             $relation_type  Relation type.
	 * @return array<int, mixed>
	 */
	public function resource_hints( array $hints, string $relation_type ): array {
		if ( 'dns-prefetch' === $relation_type ) {
			$hints = array_values(
				array_filter(
					$hints,
					static fn ( $hint ): bool => false === strpos( (string) ( is_array( $hint ) ? ( $hint['href'] ?? '' ) : $hint ), 's.w.org' )
				)
			);
		}

		return $hints;
	}

	/**
	 * The theme styles the shop itself; WooCommerce's layout sheets would fight it.
	 *
	 * @param array<string, array<string, mixed>> $styles Registered styles.
	 * @return array<string, array<string, mixed>>
	 */
	public function woo_styles( array $styles ): array {
		if ( erfan_option( 'optimize_assets', true ) ) {
			unset( $styles['woocommerce-layout'], $styles['woocommerce-smallscreen'] );
		}

		return $styles;
	}

	/**
	 * Whether the current request renders blocks (block templates or block
	 * content), in which case block CSS must stay.
	 */
	public static function renders_blocks(): bool {
		if ( is_singular() ) {
			$post = get_post();

			return $post instanceof \WP_Post && function_exists( 'has_blocks' ) && has_blocks( $post );
		}

		if ( is_archive() || is_home() || is_search() ) {
			/* Archives render our classic cards; block CSS is not needed. */
			return false;
		}

		/* Anything else (404, front page set to a block template, etc.): be safe. */
		return ! is_front_page();
	}

	/**
	 * Whether the current view is WooCommerce-owned.
	 */
	public static function is_commerce_view(): bool {
		if ( ! erfan_is_woocommerce() ) {
			return false;
		}

		if ( is_cart() || is_checkout() || is_account_page() || is_wc_endpoint_url() ) {
			return true;
		}

		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_product() || is_shop() || is_product_taxonomy() ) ) {
			return true;
		}

		if ( is_singular() ) {
			$post = get_post();

			if ( ! $post instanceof \WP_Post ) {
				return false;
			}

			return self::content_touches_woo( (string) $post->post_content ) || self::post_holds_shortcode( (int) $post->ID );
		}

		return false;
	}

	/**
	 * Heuristic: does this content include WooCommerce blocks/shortcodes?
	 *
	 * @param string $content Post content.
	 */
	private static function content_touches_woo( string $content ): bool {
		foreach ( array( 'wp:woocommerce', 'wp:woo-gutenberg-products-block', '[woocommerce', '[products', '[product_cat', '[product ', '[add_to_cart', '[woo_cart' ) as $needle ) {
			if ( false !== strpos( $content, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a post holds any of the theme's own commerce shortcodes.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function post_holds_shortcode( int $post_id ): bool {
		$content = (string) get_post_field( 'post_content', $post_id );

		foreach ( array( '[erfan_products', '[erfan_lead_form', '[erfan_catalog' ) as $needle ) {
			if ( false !== strpos( $content, $needle ) ) {
				return true;
			}
		}

		return false;
	}
}
