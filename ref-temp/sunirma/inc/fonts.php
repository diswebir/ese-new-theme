<?php
/**
 * Self-hosted webfonts.
 *
 * The theme ships Vazirmatn (9 weights) and Lalezar so the site never depends
 * on Google Fonts — which is often blocked or slow for Iranian visitors.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bundled font definitions.
 *
 * @return array
 */
function sanirma_bundled_fonts() {
	return array(
		'Vazirmatn' => array(
			array( 'file' => 'Vazirmatn-Thin.woff2', 'weight' => 100 ),
			array( 'file' => 'Vazirmatn-ExtraLight.woff2', 'weight' => 200 ),
			array( 'file' => 'Vazirmatn-Light.woff2', 'weight' => 300 ),
			array( 'file' => 'Vazirmatn-Regular.woff2', 'weight' => 400 ),
			array( 'file' => 'Vazirmatn-Medium.woff2', 'weight' => 500 ),
			array( 'file' => 'Vazirmatn-SemiBold.woff2', 'weight' => 600 ),
			array( 'file' => 'Vazirmatn-Bold.woff2', 'weight' => 700 ),
			array( 'file' => 'Vazirmatn-ExtraBold.woff2', 'weight' => 800 ),
			array( 'file' => 'Vazirmatn-Black.woff2', 'weight' => 900 ),
		),
		'Lalezar'   => array(
			array( 'file' => 'Lalezar-arabic.woff2', 'weight' => 400 ),
			array( 'file' => 'Lalezar-latin.woff2', 'weight' => 400 ),
		),
	);
}

/**
 * Build the @font-face declarations for the fonts actually in use.
 *
 * @return string
 */
function sanirma_font_face_css() {
	$needed = array();
	foreach ( array( sanirma_opt( 'font_body' ), sanirma_opt( 'font_display' ), sanirma_opt( 'font_ui' ) ) as $family ) {
		if ( $family && ! in_array( $family, array( 'system', 'custom' ), true ) ) {
			$needed[ $family ] = true;
		}
	}
	// Vazirmatn is always used as the UI fallback stack.
	$needed['Vazirmatn'] = true;

	$bundled = sanirma_bundled_fonts();
	$uri     = SANIRMA_URI . '/assets/fonts/';
	$css     = '';

	foreach ( array_keys( $needed ) as $family ) {
		if ( ! isset( $bundled[ $family ] ) ) {
			continue;
		}
		foreach ( $bundled[ $family ] as $font ) {
			$path = SANIRMA_DIR . '/assets/fonts/' . $font['file'];
			if ( ! file_exists( $path ) ) {
				continue;
			}
			$css .= sprintf(
				'@font-face{font-family:"%1$s";font-style:normal;font-weight:%2$d;font-display:swap;src:url("%3$s") format("woff2");}',
				$family,
				$font['weight'],
				esc_url( $uri . $font['file'] )
			);
		}
	}

	return $css;
}

/**
 * Preload the most important font files.
 *
 * @return void
 */
function sanirma_preload_fonts() {
	$files = array( 'Vazirmatn-Regular.woff2', 'Vazirmatn-Bold.woff2' );
	if ( 'Lalezar' === sanirma_opt( 'font_display' ) ) {
		$files[] = 'Lalezar-arabic.woff2';
	}
	foreach ( $files as $file ) {
		if ( ! file_exists( SANIRMA_DIR . '/assets/fonts/' . $file ) ) {
			continue;
		}
		printf(
			'<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin />' . "\n",
			esc_url( SANIRMA_URI . '/assets/fonts/' . $file )
		);
	}
}
add_action( 'wp_head', 'sanirma_preload_fonts', 1 );

/**
 * Resolve the CSS font stack for a role.
 *
 * @param string $role body|display.
 * @return string
 */
function sanirma_font_stack( $role = 'body' ) {
	$keys   = array( 'body' => 'font_body', 'display' => 'font_display', 'ui' => 'font_ui' );
	$key    = isset( $keys[ $role ] ) ? $keys[ $role ] : 'font_body';
	$family = sanirma_opt( $key, 'Vazirmatn' );
	$base   = '"Vazirmatn", "Segoe UI", Tahoma, system-ui, sans-serif';

	if ( 'inherit' === $family || ! $family ) {
		return 'var(--font-sans)';
	}
	if ( 'system' === $family ) {
		return '"Segoe UI", Tahoma, system-ui, sans-serif';
	}
	if ( 'custom' === $family ) {
		$custom = sanirma_opt( 'body' === $role ? 'font_custom_body' : 'font_custom_display' );
		return $custom ? '"' . $custom . '", ' . $base : $base;
	}
	return '"' . $family . '", ' . $base;
}

/**
 * Load the bundled Vazirmatn font (and brand colours) inside wp-admin so the
 * dashboard matches the site — with zero external requests.
 *
 * @return void
 */
function sanirma_admin_font_css() {
	if ( ! sanirma_is_on( 'font_admin' ) && ! sanirma_is_on( 'admin_colors' ) ) {
		return;
	}

	$css = '';

	if ( sanirma_is_on( 'font_admin' ) ) {
		$uri  = SANIRMA_URI . '/assets/fonts/';
		$face = '';
		foreach ( sanirma_bundled_fonts()['Vazirmatn'] as $font ) {
			if ( ! file_exists( SANIRMA_DIR . '/assets/fonts/' . $font['file'] ) ) {
				continue;
			}
			$face .= sprintf(
				'@font-face{font-family:"Vazirmatn";font-style:normal;font-weight:%1$d;font-display:swap;src:url("%2$s") format("woff2");}',
				$font['weight'],
				esc_url( $uri . $font['file'] )
			);
		}

		$css .= $face;
		$css .= 'body,.wp-admin,#wpadminbar *,#adminmenu *,.wp-core-ui,.wp-core-ui .button,.wp-core-ui .button-primary,
			#wpbody-content,.wrap,.form-table th,.form-table td,input,select,textarea,.notice,.postbox,.editor-styles-wrapper,
			.block-editor-writing-flow,.components-button,.media-frame,.media-modal,.attachment-info,#adminmenu .wp-submenu a{
			font-family:"Vazirmatn","Segoe UI",Tahoma,sans-serif!important;}';
		$css .= '#wpadminbar{font-size:13px}';
	}

	if ( sanirma_is_on( 'admin_colors' ) ) {
		$solar = sanirma_opt( 'color_solar', '#f2a31b' );
		$deep  = sanirma_opt( 'color_solar_deep', '#d9880b' );
		$night = sanirma_opt( 'color_night_900', '#0b110e' );

		$cream = sanirma_opt( 'color_cream', '#f4efe4' );
		$moss  = sanirma_opt( 'color_moss', '#2f9e6a' );
		/* Readable foreground for the brand-filled admin buttons: the button uses a
		   gradient that ends 30% darker, so the darker end is the reference. */
		/* A solid action colour dark enough for white text (AA) in every palette. */
		$btn_bg   = function_exists( 'sanirma_readable' ) ? sanirma_readable( $solar, '#ffffff', 4.8 ) : $deep;
		$on_brand = '#ffffff';
		$on_deep  = function_exists( 'sanirma_on_color' ) ? sanirma_on_color( $deep ) : '#ffffff';
		/* Brand colour used as *text* on white admin surfaces. */
		/* Reference is the lightest admin surface (list tables use #f6f7f7); a small
		   safety margin keeps hover/striped rows compliant too. */
		$deep_text = function_exists( 'sanirma_readable' ) ? sanirma_readable( $deep, '#f6f7f7', 4.8 ) : $deep;

		$css .= ':root{--snr-admin-solar:' . $solar . ';--snr-admin-deep:' . $deep . ';--snr-admin-night:' . $night . ';--snr-admin-cream:' . $cream . ';--snr-admin-moss:' . $moss . ';--snr-admin-on:' . $on_brand . ';--snr-admin-on-deep:' . $on_deep . ';--snr-admin-btn:' . $btn_bg . ';--snr-admin-deep-text:' . $deep_text . ';}';
		/* Menu + focus states follow the brand colour. */
		$css .= '#adminmenu li.current a.menu-top,#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu{background:' . $night . ';color:' . $solar . '}';
		$css .= '#adminmenu .wp-submenu li.current a,#adminmenu a:focus{color:' . $solar . '}';
		$css .= '.wp-core-ui .button-primary{background:' . $btn_bg . ';border-color:' . $btn_bg . ';color:#fff}';
		$css .= '#adminmenu li.menu-top:hover>a.menu-top{color:' . $solar . '}';
		$css .= '.wp-core-ui .button-primary{background:' . $deep . ';border-color:' . $deep . ';color:' . $on_deep . ';text-shadow:none}';
		$css .= '.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus{background:' . $solar . ';border-color:' . $solar . ';color:' . sanirma_on_color( $solar ) . '}';
		$css .= '.wp-core-ui .button-link,a{color:' . $deep_text . '}';
		$css .= 'input:focus,select:focus,textarea:focus{border-color:' . $solar . '!important;box-shadow:0 0 0 1px ' . $solar . '!important}';
		$css .= '#wpadminbar .ab-item:hover{color:' . $solar . '}';
	}

	wp_register_style( 'sanirma-admin-font', false, array(), SANIRMA_VERSION ); // phpcs:ignore
	wp_enqueue_style( 'sanirma-admin-font' );
	wp_add_inline_style( 'sanirma-admin-font', $css );
}
add_action( 'admin_enqueue_scripts', 'sanirma_admin_font_css', 99 );
add_action( 'login_enqueue_scripts', 'sanirma_admin_font_css', 99 );

/**
 * Same treatment for the block editor iframe.
 *
 * @return void
 */
function sanirma_block_editor_font() {
	if ( ! sanirma_is_on( 'font_admin' ) ) {
		return;
	}
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'admin_init', 'sanirma_block_editor_font', 5 );
