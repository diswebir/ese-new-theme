<?php
/**
 * Theme supports.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Setup;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Declares what the theme supports.
 */
final class ThemeSupports implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
	}

	/**
	 * Register theme features.
	 */
	public function setup(): void {
		load_theme_textdomain( 'erfansanat', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );

		add_theme_support(
			'html5',
			array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
		);

		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 320,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		add_theme_support(
			'editor-color-palette',
			array(
				array(
					'name'  => __( 'سرمه‌ای صنعتی', 'erfansanat' ),
					'slug'  => 'ink',
					'color' => '#0b1728',
				),
				array(
					'name'  => __( 'کهربایی روشنایی', 'erfansanat' ),
					'slug'  => 'accent',
					'color' => '#f28c14',
				),
				array(
					'name'  => __( 'استیل روشن', 'erfansanat' ),
					'slug'  => 'steel',
					'color' => '#f7f8f9',
				),
				array(
					'name'  => __( 'گرافیتی', 'erfansanat' ),
					'slug'  => 'graphite',
					'color' => '#323f4b',
				),
				array(
					'name'  => __( 'سفید', 'erfansanat' ),
					'slug'  => 'white',
					'color' => '#ffffff',
				),
			)
		);

		add_theme_support( 'disable-custom-colors' );
		add_theme_support( 'disable-custom-gradients' );

		/* WooCommerce — the theme renders the gallery itself. */
		if ( erfan_is_woocommerce() ) {
			add_theme_support(
				'woocommerce',
				array(
					'thumbnail_image_width' => 640,
					'single_image_width'    => 1400,
					'product_grid'          => array(
						'default_columns' => 4,
						'default_rows'    => 3,
						'min_columns'     => 2,
						'max_columns'     => 4,
					),
				)
			);

			add_theme_support( 'wc-product-gallery-zoom' );
			add_theme_support( 'wc-product-gallery-lightbox' );
			add_theme_support( 'wc-product-gallery-slider' );
		}

		/**
		 * Fires after the theme has declared its supports.
		 *
		 * @param ThemeSupports $supports This instance.
		 */
		do_action( 'erfan_sanat/theme_supports', $this );
	}
}
