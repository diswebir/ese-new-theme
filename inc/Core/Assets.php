<?php
/**
 * Front-end and editor asset registration.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

final class Assets {
	private const ADMIN_POST_TYPES = array( 'post', 'page', 'product', 'projects' );
	private const ADMIN_TAXONOMIES = array( 'city', 'project_type', 'product_cat', 'product_tag', 'category', 'post_tag' );

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	/** Enqueue the theme's classic stylesheet and compiled front-end assets. */
	public function enqueue_frontend(): void {
		wp_enqueue_style(
			'erfansanat-pro-style',
			get_stylesheet_uri(),
			array(),
			$this->asset_version( 'style.css' )
		);

		$tailwind_css = 'assets/css/app.css';
		if ( $this->theme_file_exists( $tailwind_css ) ) {
			wp_enqueue_style(
				'erfansanat-pro-app',
				get_theme_file_uri( '/' . $tailwind_css ),
				array( 'erfansanat-pro-style' ),
				$this->asset_version( $tailwind_css )
			);
		}

		$swiper_css = 'assets/vendor/swiper/swiper-bundle.min.css';
		$swiper_js  = 'assets/vendor/swiper/swiper-bundle.min.js';
		if ( $this->theme_file_exists( $swiper_css ) ) {
			wp_enqueue_style(
				'erfansanat-pro-swiper',
				get_theme_file_uri( '/' . $swiper_css ),
				array( 'erfansanat-pro-style' ),
				$this->asset_version( $swiper_css )
			);
		}
		if ( $this->theme_file_exists( $swiper_js ) ) {
			wp_enqueue_script(
				'erfansanat-pro-swiper',
				get_theme_file_uri( '/' . $swiper_js ),
				array(),
				$this->asset_version( $swiper_js ),
				true
			);
		}

		$app_script = 'assets/js/app.js';
		if ( $this->theme_file_exists( $app_script ) ) {
			$dependencies = $this->theme_file_exists( $swiper_js ) ? array( 'erfansanat-pro-swiper' ) : array();
			wp_enqueue_script(
				'erfansanat-pro-app',
				get_theme_file_uri( '/' . $app_script ),
				$dependencies,
				$this->asset_version( $app_script ),
				true
			);
		}
	}

	/** Enqueue native media controls and theme metadata UI on relevant screens only. */
	public function enqueue_admin(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! $this->is_metadata_screen( $screen ) ) {
			return;
		}

		$css = 'assets/css/admin.css';
		$js  = 'assets/js/admin.js';

		if ( $this->theme_file_exists( $css ) ) {
			wp_enqueue_style(
				'erfansanat-pro-admin',
				get_theme_file_uri( '/' . $css ),
				array(),
				$this->asset_version( $css )
			);
		}

		if ( $this->theme_file_exists( $js ) && $this->needs_admin_interactions( $screen ) ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'erfansanat-pro-admin',
				get_theme_file_uri( '/' . $js ),
				array( 'media-editor' ),
				$this->asset_version( $js ),
				true
			);

			wp_localize_script(
				'erfansanat-pro-admin',
				'ErfanSanatAdmin',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'es_relationship_search' ),
					'messages' => array(
						'loading'     => __( 'در حال جستجو…', 'erfansanat-pro' ),
						'noResults'   => __( 'موردی پیدا نشد.', 'erfansanat-pro' ),
						'loadError'   => __( 'جستجو انجام نشد؛ دوباره تلاش کنید.', 'erfansanat-pro' ),
						'remove'      => __( 'حذف', 'erfansanat-pro' ),
						'chooseImage' => __( 'انتخاب تصویر', 'erfansanat-pro' ),
						'chooseFile'  => __( 'انتخاب فایل', 'erfansanat-pro' ),
					)
				)
			);
		}
	}

	/**
	 * Determine whether the current administration screen can contain our fields.
	 *
	 * @param object $screen Current WP_Screen instance.
	 */
	private function is_metadata_screen( object $screen ): bool {
		if ( in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return in_array( $screen->post_type, self::ADMIN_POST_TYPES, true );
		}

		if ( in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
			return in_array( $screen->taxonomy, self::ADMIN_TAXONOMIES, true );
		}

		return false;
	}

	/** Only load media APIs and interactive metadata JS where those controls appear. */
	private function needs_admin_interactions( object $screen ): bool {
		if ( in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return in_array( $screen->post_type, array( 'product', 'projects' ), true );
		}

		return in_array( $screen->base, array( 'edit-tags', 'term' ), true ) && 'product_cat' === $screen->taxonomy;
	}

	private function theme_file_exists( string $relative_path ): bool {
		return is_file( get_theme_file_path( '/' . ltrim( $relative_path, '/' ) ) );
	}

	private function asset_version( string $relative_path ): string {
		$file = get_theme_file_path( '/' . ltrim( $relative_path, '/' ) );
		if ( is_file( $file ) ) {
			$modified = filemtime( $file );
			if ( false !== $modified ) {
				return (string) $modified;
			}
		}

		$theme_version = wp_get_theme()->get( 'Version' );
		return is_string( $theme_version ) && '' !== $theme_version ? $theme_version : '1.0.0';
	}
}
