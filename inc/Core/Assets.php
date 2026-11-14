<?php
/**
 * Asset pipeline.
 *
 * Enqueues the compiled, committed bundles (there is no Node.js on the
 * production server), injects runtime data and preloads the self-hosted fonts.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and enqueues styles/scripts.
 */
final class Assets implements Module {

	/**
	 * Front-end stylesheet + bundle handle.
	 */
	public const HANDLE = 'erfan-app';

	/**
	 * Admin stylesheet handle.
	 */
	public const ADMIN_STYLE = 'erfan-admin';

	/**
	 * Admin script handle.
	 */
	public const ADMIN_SCRIPT = 'erfan-admin-script';

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'front' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) );
		add_action( 'after_setup_theme', array( $this, 'editor_styles' ) );
		add_action( 'wp_head', array( $this, 'preload_fonts' ), 1 );
		add_action( 'wp_head', array( $this, 'theme_color' ), 3 );
		add_filter( 'body_class', array( $this, 'body_class' ) );

		/**
		 * Fires once the asset layer is registered.
		 *
		 * @param Assets $assets This instance.
		 */
		do_action( 'erfan_sanat/assets', $this );
	}

	/**
	 * Front-end assets.
	 */
	public function front(): void {
		$theme = erfan_theme();

		wp_enqueue_style(
			self::HANDLE,
			$theme->uri( 'assets/css/app.css' ),
			array(),
			$theme->asset_version( 'assets/css/app.css' )
		);

		wp_enqueue_script(
			self::HANDLE,
			$theme->uri( 'assets/js/app.min.js' ),
			array(),
			$theme->asset_version( 'assets/js/app.min.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script( self::HANDLE, 'ErfanSanatData', $this->js_data() );

		/* Comment reply script: only where the form is actually rendered. */
		if ( is_singular() && comments_open() && (int) get_option( 'thread_comments' ) === 1 ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}

	/**
	 * Admin assets.
	 */
	public function admin(): void {
		$theme = erfan_theme();

		wp_enqueue_style(
			self::ADMIN_STYLE,
			$theme->uri( 'assets/css/admin.css' ),
			array(),
			$theme->asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			self::ADMIN_SCRIPT,
			$theme->uri( 'assets/js/admin.min.js' ),
			array(),
			$theme->asset_version( 'assets/js/admin.min.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			self::ADMIN_SCRIPT,
			'ErfanAdminData',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'erfan_sanat_admin' ),
				'searchAction' => 'erfan_admin_search',
				'maxUploadMb'  => (int) apply_filters( 'erfan_sanat/admin/max_upload_mb', 8 ),
				'postId'       => (int) get_the_ID(),
				'i18n'         => array(
					'searching'   => __( 'در حال جست‌وجو…', 'erfansanat' ),
					'noResults'   => __( 'موردی یافت نشد.', 'erfansanat' ),
					'remove'      => __( 'حذف', 'erfansanat' ),
					'addRow'      => __( 'افزودن ردیف', 'erfansanat' ),
					'selectImage' => __( 'انتخاب تصویر', 'erfansanat' ),
					'selectMedia' => __( 'انتخاب از کتابخانه', 'erfansanat' ),
					'useMedia'    => __( 'استفاده از این تصویر', 'erfansanat' ),
					'copied'      => __( 'در کلیپ‌بورد کپی شد.', 'erfansanat' ),
					'confirm'     => __( 'آیا مطمئن هستید؟', 'erfansanat' ),
					'saved'       => __( 'ذخیره شد.', 'erfansanat' ),
				),
			)
		);

		/* The media frame is needed on every editing screen. */
		if ( function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}
	}

	/**
	 * Editor styles so authored content looks like the front end.
	 */
	public function editor_styles(): void {
		add_editor_style( 'assets/css/editor.css' );
	}

	/**
	 * Preload the primary Persian font (LCP) and the Latin display face.
	 */
	public function preload_fonts(): void {
		$fonts = array(
			'assets/fonts/Vazirmatn-Variable.woff2',
			'assets/fonts/SpaceGrotesk-Latin-Variable.woff2',
		);

		/**
		 * Filters the fonts preloaded in the document head.
		 *
		 * @param string[] $fonts Relative paths.
		 */
		foreach ( (array) apply_filters( 'erfan_sanat/preload_fonts', $fonts ) as $font ) {
			$url = erfan_theme()->uri( (string) $font );

			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( $url )
			);
		}
	}

	/**
	 * Browser chrome colour.
	 */
	public function theme_color(): void {
		echo '<meta name="theme-color" content="#0b1728">' . "\n";
	}

	/**
	 * Body classes used by the stylesheet.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( is_rtl() ) {
			$classes[] = 'is-rtl';
		}

		if ( is_front_page() ) {
			$classes[] = 'is-home';
		}

		if ( is_singular() ) {
			$classes[]   = 'is-singular';
			$classes[]   = 'is-singular-' . sanitize_html_class( (string) get_post_type() );
		}

		if ( is_search() ) {
			$classes[] = 'is-search';
		}

		if ( is_singular( 'projects' ) || is_post_type_archive( 'projects' ) || is_tax( array( 'project_type', 'city' ) ) ) {
			$classes[] = 'is-project-context';
		}

		if ( erfan_is_woocommerce() ) {
			if ( function_exists( 'is_product' ) && is_product() ) {
				$classes[] = 'is-product-single';
			}

			if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
				$classes[] = 'is-shop';
			}
		}

		if ( function_exists( 'is_product' ) && is_product() && erfan_is_inquiry_only( (int) get_the_ID() ) ) {
			$classes[] = 'is-inquiry-only';
		}

		if ( erfan_option( 'enable_content_collapse', true ) ) {
			$classes[] = 'erfan-collapse';
		}

		return $classes;
	}

	/**
	 * Runtime data for `window.ErfanSanatData`.
	 *
	 * @return array<string, mixed>
	 */
	private function js_data(): array {
		$data = array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'erfan_sanat_ajax' ),
			'homeUrl'     => home_url( '/' ),
			'shopUrl'     => erfan_archive_url( 'shop' ),
			'projectsUrl' => erfan_archive_url( 'projects' ),
			'cartUrl'     => erfan_archive_url( 'cart' ),
			'checkoutUrl' => erfan_archive_url( 'checkout' ),
			'accountUrl'  => erfan_archive_url( 'account' ),
			'isWoo'       => erfan_is_woocommerce(),
			'isRtl'       => is_rtl(),
			'cartCount'   => erfan_cart_count(),
			'currency'    => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : 'تومان',
			'popular'     => erfan_popular_searches(),
			'i18n'        => array(
				'addedToCart'      => __( 'محصول به سبد خرید افزوده شد.', 'erfansanat' ),
				'removedFromCart'  => __( 'محصول از سبد خرید حذف شد.', 'erfansanat' ),
				'genericError'     => __( 'خطایی رخ داد. لطفاً دوباره تلاش کنید.', 'erfansanat' ),
				'ajaxUnavailable'  => __( 'ارتباط با سرور برقرار نشد.', 'erfansanat' ),
				'noResults'        => __( 'نتیجه‌ای یافت نشد.', 'erfansanat' ),
				'resultsUpdated'   => __( 'نتایج به‌روزرسانی شد.', 'erfansanat' ),
				'recentSearches'   => __( 'جست‌وجوهای اخیر شما', 'erfansanat' ),
				'popularSearches'  => __( 'جست‌وجوهای پرطرفدار', 'erfansanat' ),
				'requiredField'    => __( 'این فیلد الزامی است.', 'erfansanat' ),
				'invalidEmail'     => __( 'نشانی ایمیل معتبر نیست.', 'erfansanat' ),
				'invalidPhone'     => __( 'شماره تماس معتبر نیست.', 'erfansanat' ),
				'invalidNationalId' => __( 'کد ملی وارد شده معتبر نیست.', 'erfansanat' ),
				'invalidNumber'    => __( 'عدد وارد شده معتبر نیست.', 'erfansanat' ),
				'tooShort'         => __( 'متن وارد شده کوتاه است.', 'erfansanat' ),
				'fileTooLarge'     => __( 'حجم فایل بیش از حد مجاز است.', 'erfansanat' ),
				'fixErrors'        => __( 'لطفاً خطاهای فرم را اصلاح کنید.', 'erfansanat' ),
				'formSuccess'      => __( 'درخواست شما ثبت شد. کارشناسان ما به‌زودی تماس می‌گیرند.', 'erfansanat' ),
				'formTooFast'      => __( 'ارسال بسیار سریع بود؛ لطفاً دوباره تلاش کنید.', 'erfansanat' ),
				'copied'           => __( 'کپی شد.', 'erfansanat' ),
				'copyFailed'       => __( 'کپی انجام نشد.', 'erfansanat' ),
				'loadMore'         => __( 'نمایش بیشتر', 'erfansanat' ),
				'loading'          => __( 'در حال بارگذاری…', 'erfansanat' ),
				'selectProvince'   => __( 'استان را انتخاب کنید', 'erfansanat' ),
			),
		);

		/**
		 * Filters the JavaScript runtime data.
		 *
		 * @param array $data Data passed to `ErfanSanatData`.
		 */
		return (array) apply_filters( 'erfan_sanat/js_data', $data );
	}
}
