<?php
/**
 * Theme supports, menus and body classes.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Setup;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Registers classic theme features.
 */
final class Theme_Support implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'setup.theme-support';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'add_supports' ), 10 );
		add_action( 'after_setup_theme', array( $this, 'register_menus' ), 10 );
		add_filter( 'body_class', array( $this, 'filter_body_class' ) );
		add_filter( 'excerpt_length', array( $this, 'filter_excerpt_length' ) );
		add_filter( 'excerpt_more', array( $this, 'filter_excerpt_more' ) );
		add_filter( 'the_password_form', array( $this, 'filter_password_form' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing to do at runtime: everything is registered on hooks.
	}

	/**
	 * Declare the theme feature set.
	 *
	 * The theme is a classic PHP theme by design: no `theme.json`, no block
	 * templates. Block editor styles are still declared so that editors see a
	 * faithful preview of content inside the classic templates.
	 */
	public function add_supports(): void {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/app.css' );

		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);

		add_theme_support(
			'custom-logo',
			array(
				'height'               => 64,
				'width'                => 220,
				'flex-height'          => true,
				'flex-width'           => true,
				'unlink-homepage-logo' => false,
				'header-text'          => array( 'site-title', 'site-description' ),
			)
		);

		add_theme_support(
			'post-formats',
			array( 'gallery', 'video' )
		);

		// Keep the classic editor free of layout constraints imposed by themes.
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'custom-spacing' );

		// WooCommerce theme supports are declared by the WooCommerce
		// compatibility service, which is a no-op when WooCommerce is off.
	}

	/**
	 * Register navigation menu locations.
	 *
	 * `primary`      — main header menu (B2B/B2C mega-menu aware).
	 * `footer-shop`  — product categories column in the footer.
	 * `footer-about` — company links column.
	 * `footer-legal` — bottom bar links (terms, privacy, catalogues).
	 */
	public function register_menus(): void {
		register_nav_menus(
			array(
				'primary'      => __( 'منوی اصلی (هدر)', 'erfansanat-pro' ),
				'footer-shop'  => __( 'فوتر: ستون محصولات', 'erfansanat-pro' ),
				'footer-about' => __( 'فوتر: ستون شرکت', 'erfansanat-pro' ),
				'footer-legal' => __( 'فوتر: نوار پایانی', 'erfansanat-pro' ),
			)
		);
	}

	/**
	 * Add contextual classes used by the front-end CSS and JS.
	 *
	 * @param array<string> $classes Existing body classes.
	 *
	 * @return array<string>
	 */
	public function filter_body_class( array $classes ): array {
		$classes[] = 'esp-body';

		if ( is_rtl() ) {
			$classes[] = 'esp-rtl';
		}

		if ( is_singular() ) {
			$classes[] = 'esp-singular';
			$classes[] = 'esp-singular-' . get_post_type();
		}

		if ( is_singular( Schema::POST_TYPE_PROJECT ) ) {
			$classes[] = 'esp-project-single';
		}

		if ( is_post_type_archive( Schema::POST_TYPE_PROJECT ) || is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) ) {
			$classes[] = 'esp-project-archive';
		}

		if ( Theme::has_woocommerce() ) {
			if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
				$classes[] = 'esp-shop';
			}

			if ( function_exists( 'is_product' ) && is_product() ) {
				$classes[] = 'esp-product-single';
			}

			if ( function_exists( 'is_shop' ) && ( is_shop() || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) ) {
				$classes[] = 'esp-product-archive';
			}
		}

		return array_values( array_unique( $classes ) );
	}

	/**
	 * Persian excerpts are short: 28 words reads better in cards.
	 *
	 * @param int $length Default word count.
	 */
	public function filter_excerpt_length( int $length ): int {
		return is_admin() ? $length : 28;
	}

	/**
	 * Replace the default `[...]` suffix with a typographic ellipsis.
	 *
	 * @param string $more Default suffix.
	 */
	public function filter_excerpt_more( string $more ): string {
		return is_admin() ? $more : '…';
	}

	/**
	 * Localised, styled password form for protected content.
	 *
	 * @param string $form Default form markup.
	 */
	public function filter_password_form( string $form ): string {
		$label = 'pwbox-' . wp_unique_id();

		return sprintf(
			'<form class="esp-password-form" action="%1$s" method="post">
				<p class="esp-password-form__text">%2$s</p>
				<label class="esp-field" for="%3$s">
					<span class="esp-field__label">%4$s</span>
					<input class="esp-field__input" id="%3$s" name="post_password" type="password" size="20" autocomplete="current-password" required />
				</label>
				<button class="esp-btn esp-btn--primary" type="submit" name="Submit">%5$s</button>
			</form>',
			esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ),
			esc_html__( 'برای مشاهده این محتوا رمز عبور را وارد کنید.', 'erfansanat-pro' ),
			esc_attr( $label ),
			esc_html__( 'رمز عبور', 'erfansanat-pro' ),
			esc_html__( 'ورود', 'erfansanat-pro' )
		);
	}
}
