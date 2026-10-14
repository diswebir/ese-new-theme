<?php
/**
 * Front-end asset pipeline.
 *
 * All styles and scripts are local: Tailwind compiled at build time, Swiper
 * self-hosted, Vazirmatn self-hosted. No CDN, no jQuery dependency in theme
 * code, no build step on the production server.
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
 * Registers and conditionally enqueues theme assets.
 */
final class Assets implements Bootable {

	/**
	 * Handle of the main theme stylesheet / script.
	 */
	public const HANDLE = 'esp-app';

	/**
	 * Handle of the vendored Swiper slider bundle.
	 */
	public const SWIPER = 'esp-swiper';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'setup.assets';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
		add_action( 'wp_head', array( $this, 'print_head_meta' ), 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Assets are enqueued on `wp_enqueue_scripts`.
	}

	/**
	 * Enqueue the theme bundle and, when the request renders sliders, Swiper.
	 */
	public function enqueue_frontend(): void {
		wp_enqueue_style(
			self::HANDLE,
			Theme::asset( 'css/app.css' ),
			array(),
			null
		);

		if ( $this->request_needs_slider() ) {
			wp_enqueue_style(
				self::SWIPER,
				Theme::asset( 'vendor/swiper/swiper.min.css' ),
				array(),
				null
			);

			wp_enqueue_script(
				self::SWIPER,
				Theme::asset( 'vendor/swiper/swiper.min.js' ),
				array(),
				null,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		wp_enqueue_script(
			self::HANDLE,
			Theme::asset( 'js/app.js' ),
			$this->request_needs_slider() ? array( self::SWIPER ) : array(),
			null,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script( self::HANDLE, $this->inline_settings(), 'before' );

		if ( is_singular() && comments_open() && (bool) get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}

	/**
	 * Whether the current request renders a Swiper powered slider.
	 *
	 * Keeps the slider bundle off pages that never use it (LCP friendly).
	 * Templates may opt in early by filtering this flag.
	 */
	private function request_needs_slider(): bool {
		$needs = is_front_page() || is_home() || is_singular( Schema::POST_TYPE_PROJECT ) || is_post_type_archive( Schema::POST_TYPE_PROJECT ) || is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) || is_search();

		if ( Theme::has_woocommerce() ) {
			$needs = $needs
				|| ( function_exists( 'is_product' ) && is_product() )
				|| ( function_exists( 'is_shop' ) && is_shop() )
				|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
		}

		/**
		 * Filters whether the Swiper bundle is enqueued for this request.
		 *
		 * @param bool $needs Whether the request renders a slider.
		 */
		return (bool) apply_filters( 'erfansanat/enqueue_swiper', $needs );
	}

	/**
	 * Inline configuration object consumed by `assets/js/app.js`.
	 */
	private function inline_settings(): string {
		$settings = array(
			'restUrl'   => esc_url_raw( rest_url( 'esp/v1/' ) ),
			'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'ajaxNonce' => wp_create_nonce( 'esp_ajax' ),
			'homeUrl'   => esc_url_raw( home_url( '/' ) ),
			'dir'       => is_rtl() ? 'rtl' : 'ltr',
			'locale'    => str_replace( '_', '-', get_locale() ),
			'shop'      => array(
				'isShop' => Theme::has_woocommerce() && function_exists( 'is_woocommerce' ) && is_woocommerce(),
			),
			'strings'   => array(
				'loading'     => __( 'در حال بارگذاری…', 'erfansanat-pro' ),
				'noResults'   => __( 'موردی یافت نشد.', 'erfansanat-pro' ),
				'viewAll'     => __( 'مشاهده همه', 'erfansanat-pro' ),
				'addToCart'   => __( 'افزودن به سبد خرید', 'erfansanat-pro' ),
				'addedToCart' => __( 'به سبد خرید افزوده شد', 'erfansanat-pro' ),
				'inquiry'     => __( 'استعلام قیمت', 'erfansanat-pro' ),
				'error'       => __( 'خطایی رخ داد. لطفاً دوباره تلاش کنید.', 'erfansanat-pro' ),
				'results'     => __( '%s پروژه یافت شد', 'erfansanat-pro' ),
			),
		);

		/**
		 * Filters the inline settings object passed to the front-end bundle.
		 *
		 * @param array<string, mixed> $settings Settings exposed as `window.ESP`.
		 */
		$settings = (array) apply_filters( 'erfansanat/js_settings', $settings );

		return 'window.ESP = ' . wp_json_encode( $settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';';
	}

	/**
	 * Preload the Persian variable font and declare the theme colour so the
	 * first paint is already styled.
	 */
	public function print_head_meta(): void {
		printf( '<meta name="theme-color" content="%s" />' . "\n", esc_attr( '#0b0e11' ) );
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin="anonymous" />' . "\n",
			esc_url( Theme::asset( 'fonts/vazirmatn/vazirmatn-arabic-wght-normal.woff2' ) )
		);
	}
}
