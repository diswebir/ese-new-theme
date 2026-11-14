<?php
/**
 * Theme supports, menus, and baseline setup.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

final class Setup {
	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_filter( 'language_attributes', array( $this, 'ensure_rtl_language_attributes' ), 20 );
	}

	/** Configure classic-theme features before the theme is loaded. */
	public function setup(): void {
		load_theme_textdomain( 'erfansanat-pro', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 96,
				'width'       => 320,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'script',
				'style',
			)
		);
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'style.css' );

		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 480,
				'single_image_width'    => 960,
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		add_image_size( 'erfansanat-card', 720, 540, true );
		add_image_size( 'erfansanat-project-hero', 1600, 1000, true );

		register_nav_menus(
			array(
				'primary'        => __( 'فهرست اصلی', 'erfansanat-pro' ),
				'footer'         => __( 'فهرست پایین صفحه', 'erfansanat-pro' ),
				'main-mega-menu' => __( 'مگامنوی اصلی', 'erfansanat-pro' ),
				'mobile-menu'    => __( 'فهرست موبایل', 'erfansanat-pro' ),
				'landing'        => __( 'منوی لندینگ', 'erfansanat-pro' ),
			)
		);
	}

	/**
	 * Ensure Persian and Arabic locales emit an RTL root direction.
	 * Other locales retain WordPress's own language direction.
	 *
	 * @param string $attributes Existing language attributes.
	 * @return string
	 */
	public function ensure_rtl_language_attributes( string $attributes ): string {
		$locale = strtolower( (string) get_locale() );
		if ( 0 !== strpos( $locale, 'fa' ) && 0 !== strpos( $locale, 'ar' ) ) {
			return $attributes;
		}

		$attributes = str_ireplace(
			array( 'dir="ltr"', "dir='ltr'" ),
			array( 'dir="rtl"', "dir='rtl'" ),
			$attributes
		);
		if ( false === stripos( $attributes, 'dir=' ) ) {
			$attributes = trim( $attributes ) . ' dir="rtl"';
		}

		return $attributes;
	}
}
