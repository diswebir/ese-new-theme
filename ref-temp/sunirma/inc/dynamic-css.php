<?php
/**
 * CSS variables and rules generated from the theme options.
 *
 * Everything the admin can change is emitted here so a setting can never be
 * "present but ineffective".
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shadow presets.
 *
 * @param string $level Level.
 * @return string
 */
function sanirma_shadow_value( $level ) {
	$map = array(
		'none'   => 'none',
		'soft'   => '0 10px 24px -18px rgba(0,0,0,0.55)',
		'medium' => '0 24px 48px -18px rgba(0,0,0,0.55)',
		'strong' => '0 32px 64px -20px rgba(0,0,0,0.75)',
	);
	return isset( $map[ $level ] ) ? $map[ $level ] : $map['medium'];
}

/**
 * Fluid font size between mobile and desktop values.
 *
 * @param int $min Mobile px.
 * @param int $max Desktop px.
 * @return string
 */
function sanirma_fluid( $min, $max ) {
	$min = (float) $min;
	$max = (float) $max;
	if ( $max <= $min ) {
		return $max . 'px';
	}
	/* Scale between 380px and 1280px viewport width. */
	$slope     = ( $max - $min ) / ( 1280 - 380 );
	$intercept = round( $min - $slope * 380, 2 );
	return sprintf( 'clamp(%1$spx, %2$spx + %3$svw, %4$spx)', $min, $intercept, round( $slope * 100, 3 ), $max );
}

/**
 * Inline SVG chevron used by <select> controls, tinted with a palette colour.
 *
 * @param string $color Hex colour.
 * @return string CSS url() value.
 */
function sanirma_select_arrow( $color ) {
	$color = $color ? $color : '#9fb1a4';
	$svg   = "<svg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8' fill='none'><path d='M1 1.5 6 6.5l5-5' stroke='" . $color . "' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'/></svg>";
	return "url(\"data:image/svg+xml," . rawurlencode( $svg ) . "\")";
}

/**
 * The dark (default) palette map.
 *
 * @return array
 */
function sanirma_dark_vars() {
	return array(
		'--color-solar'      => sanirma_opt( 'color_solar' ),
		'--color-solar-deep' => sanirma_opt( 'color_solar_deep' ),
		'--color-gold'       => sanirma_opt( 'color_gold' ),
		'--color-moss'       => sanirma_opt( 'color_moss' ),
		'--color-sage'       => sanirma_opt( 'color_sage' ),
		'--color-night-950'  => sanirma_opt( 'color_night_950' ),
		'--color-night-900'  => sanirma_opt( 'color_night_900' ),
		'--color-night-850'  => sanirma_opt( 'color_night_850' ),
		'--color-night-800'  => sanirma_opt( 'color_night_800' ),
		'--color-night-700'  => sanirma_opt( 'color_night_700' ),
		'--color-cream'      => sanirma_opt( 'color_cream' ),
		'--color-ink'        => sanirma_opt( 'color_ink' ),
		'--color-ink-2'      => sanirma_opt( 'color_ink_2' ),
		/* Derived shades so every Tailwind token follows the palette too. */
		'--snr-section-bg'   => sanirma_opt( 'color_cream' ),
		'--color-night-600'  => 'color-mix(in oklab, ' . sanirma_opt( 'color_night_700' ) . ' 78%, ' . sanirma_opt( 'color_cream' ) . ' 22%)',
		'--color-cream-2'    => 'color-mix(in oklab, ' . sanirma_opt( 'color_cream' ) . ' 78%, ' . sanirma_opt( 'color_night_900' ) . ' 22%)',
	);
}

/**
 * The light palette map (independent from dark mode).
 *
 * @return array
 */
function sanirma_light_vars() {
	return array(
		'--color-solar'      => sanirma_opt( 'lcolor_solar' ),
		'--color-solar-deep' => sanirma_opt( 'lcolor_solar_deep' ),
		'--color-gold'       => sanirma_opt( 'lcolor_gold' ),
		'--color-moss'       => sanirma_opt( 'lcolor_moss' ),
		'--color-sage'       => sanirma_opt( 'lcolor_sage' ),
		'--color-night-950'  => '#ffffff',
		'--color-night-900'  => sanirma_opt( 'lcolor_bg' ),
		'--color-night-850'  => sanirma_opt( 'lcolor_surface' ),
		'--color-night-800'  => sanirma_opt( 'lcolor_surface2' ),
		'--color-night-700'  => sanirma_opt( 'lcolor_border' ),
		'--color-cream'      => sanirma_opt( 'lcolor_text' ),
		'--color-ink'        => sanirma_opt( 'lcolor_section_tx' ),
		'--color-ink-2'      => sanirma_opt( 'lcolor_sage' ),
		'--snr-section-bg'   => sanirma_opt( 'lcolor_section' ),
		'--color-night-600'  => sanirma_opt( 'lcolor_border' ),
		'--color-cream-2'    => sanirma_opt( 'lcolor_sage' ),
		/* Component tokens used by .input in the compiled stylesheet. */
		'--snr-input-bg'       => '#ffffff',
		'--snr-input-bg-solid' => '#ffffff',
		'--snr-input-text'     => sanirma_opt( 'lcolor_text' ),
		'--snr-input-border'   => 'color-mix(in oklab, ' . sanirma_opt( 'lcolor_text' ) . ' 16%, transparent)',
	);
}


/**
 * Readability tokens derived from the active palette.
 *
 * These guarantee that filled brand surfaces, cream sections and muted text
 * always reach the WCAG contrast targets — in every palette and in both modes.
 *
 * @param array $vars Palette variables (output of sanirma_dark_vars/sanirma_light_vars).
 * @return array
 */
function sanirma_contrast_tokens( $vars ) {
	$solar   = $vars['--color-solar'];
	$gold    = $vars['--color-gold'];
	$moss    = $vars['--color-moss'];
	$deep    = $vars['--color-solar-deep'];
	$bg      = $vars['--color-night-900'];
	$surface = $vars['--color-night-800'];
	$sub     = $vars['--color-night-850'];
	$cream   = $vars['--color-cream'];
	$ink     = $vars['--color-ink'];
	$ink2    = $vars['--color-ink-2'];
	$sage    = $vars['--color-sage'];
	$section = isset( $vars['--snr-section-bg'] ) ? $vars['--snr-section-bg'] : '#f4efe4';

	/* Reference inks: the darkest and the lightest tone available in this
	   palette (in light mode both "ink" and "cream" are dark, so a pure white
	   fallback is required). */
	$dark_ref  = sanirma_luminance( $ink ) <= sanirma_luminance( $cream ) ? $ink : $cream;
	if ( sanirma_luminance( $dark_ref ) > 0.25 ) {
		$dark_ref = '#0d1210';
	}
	$light_ref = sanirma_luminance( $cream ) >= 0.75 ? $cream : '#ffffff';

	return array(
		/* text placed on a filled brand surface */
		'--snr-on-solar'    => sanirma_on_color( $solar, $dark_ref, $light_ref ),
		'--snr-on-gold'     => sanirma_on_color( $gold, $dark_ref, $light_ref ),
		'--snr-on-moss'     => sanirma_on_color( $moss, $dark_ref, $light_ref ),
		'--snr-on-deep'     => sanirma_on_color( $deep, $dark_ref, $light_ref ),
		'--snr-on-ink'      => sanirma_on_color( $ink, $dark_ref, $light_ref ),
		'--snr-on-surface'  => sanirma_on_color( $surface, $dark_ref, $light_ref ),
		/* brand colour used as *text* on the different surfaces */
		'--snr-accent-bg'   => sanirma_readable( $solar, $bg ),
		'--snr-accent-card' => sanirma_readable( $gold, $surface ),
		'--snr-accent-sub'  => sanirma_readable( $gold, $sub ),
		'--snr-accent-ink'  => sanirma_readable( $deep, $section ),
		/* success / moss colour used as text on each surface */
		'--snr-moss-bg'     => sanirma_readable( $moss, $bg ),
		'--snr-moss-card'   => sanirma_readable( $moss, $surface ),
		'--snr-moss-ink'    => sanirma_readable( $moss, $section ),
		/* muted text that still passes on each surface */
		'--snr-muted'       => sanirma_readable( $sage, $bg ),
		'--snr-muted-card'  => sanirma_readable( $sage, $surface ),
		'--snr-muted-ink'   => sanirma_readable( $ink2, $section ),
		'--snr-ink'         => sanirma_readable( $ink, $section ),
	);
}

/**
 * Turn a variable map into a CSS declaration block body.
 *
 * @param array $vars Variables.
 * @return string
 */
function sanirma_vars_to_css( $vars ) {
	$css = '';
	foreach ( $vars as $key => $value ) {
		if ( '' === $value || null === $value ) {
			continue;
		}
		$css .= $key . ':' . $value . ';';
	}
	return $css;
}

/**
 * Build the dynamic stylesheet.
 *
 * @return string
 */
function sanirma_dynamic_css() {
	$css = sanirma_font_face_css();

	/* ---------------------------------------------------------- tokens */
	$tokens = array(
		'--font-sans'          => sanirma_font_stack( 'body' ),
		'--font-display'       => sanirma_font_stack( 'display' ),
		'--font-ui'            => sanirma_font_stack( 'ui' ),
		'--radius-xl'          => max( 0, (int) sanirma_opt( 'radius_card', 16 ) - 4 ) . 'px',
		'--radius-2xl'         => (int) sanirma_opt( 'radius_card', 16 ) . 'px',
		'--radius-3xl'         => ( (int) sanirma_opt( 'radius_card', 16 ) + 8 ) . 'px',
		'--snr-radius-btn'     => (int) sanirma_opt( 'radius_btn', 999 ) . 'px',
		'--snr-radius-img'     => (int) sanirma_opt( 'radius_img', 16 ) . 'px',
		'--snr-radius-input'   => (int) sanirma_opt( 'radius_input', 12 ) . 'px',
		'--snr-shadow'         => sanirma_shadow_value( sanirma_opt( 'shadow_level', 'medium' ) ),
		'--snr-anim'           => (int) sanirma_opt( 'anim_speed', 850 ) . 'ms',
		'--snr-marquee'        => (int) sanirma_opt( 'marquee_speed', 30 ) . 's',
		'--snr-cta-overlay'    => ( (int) sanirma_opt( 'cta_overlay', 80 ) / 100 ),
		'--snr-h1'             => sanirma_fluid( sanirma_opt( 'h1_size_mobile', 34 ), sanirma_opt( 'h1_size', 68 ) ),
		'--snr-h2'             => sanirma_fluid( sanirma_opt( 'h2_size_mobile', 28 ), sanirma_opt( 'h2_size', 48 ) ),
		'--snr-h3'             => (int) sanirma_opt( 'h3_size', 22 ) . 'px',
		'--snr-small'          => (int) sanirma_opt( 'small_size', 13 ) . 'px',
		'--snr-btn-size'       => (int) sanirma_opt( 'btn_size', 14 ) . 'px',
		'--snr-menu-size'      => (int) sanirma_opt( 'menu_size', 13 ) . 'px',
		'--snr-menu-weight'    => (int) sanirma_opt( 'menu_weight', 600 ),
		'--snr-submenu-w'      => (int) sanirma_opt( 'submenu_width', 230 ) . 'px',
		'--snr-header-pad'     => (int) sanirma_opt( 'header_height', 16 ) . 'px',
		'--snr-mmenu-w'        => (int) sanirma_opt( 'mmenu_width', 320 ) . 'px',
	);

	$dark_vars = sanirma_dark_vars();
	$css      .= ':root,:host{' . sanirma_vars_to_css( array_merge( $dark_vars, sanirma_contrast_tokens( $dark_vars ), $tokens ) ) . '}';

	/* Light palette (only when the visitor switches, or it is the default). */
	if ( sanirma_is_on( 'light_enable' ) ) {
		$light_vars = sanirma_light_vars();
		$css       .= 'html.light{color-scheme:light;' . sanirma_vars_to_css( array_merge( $light_vars, sanirma_contrast_tokens( $light_vars ) ) ) . '}';
		$css .= 'html.light .bg-cream{background-color:' . sanirma_opt( 'lcolor_section' ) . '!important}';
		$css .= 'html.light .text-ink{color:var(--snr-ink)}';
		$css .= 'html.light .text-ink-2{color:var(--snr-muted-ink)}';
		$css .= 'html.light .bg-night-950{background-color:#fff!important}';
		$css .= 'html.light body{color:' . sanirma_opt( 'lcolor_text' ) . ';background-color:' . sanirma_opt( 'lcolor_bg' ) . '}';
		$css .= 'html.light ::selection{color:' . sanirma_opt( 'lcolor_text' ) . ';background:' . sanirma_opt( 'lcolor_solar' ) . '}';

		/* Components that need light-specific tuning (all palette driven). */
		$css .= 'html.light .tbl thead th{color:var(--snr-accent-ink);background:' . sanirma_opt( 'lcolor_surface2' ) . '}';
		$css .= 'html.light .tbl th,html.light .tbl td{border-bottom-color:color-mix(in oklab,' . sanirma_opt( 'lcolor_text' ) . ' 10%,transparent)}';
		$css .= 'html.light .tbl tbody tr:hover{background:color-mix(in oklab,' . sanirma_opt( 'lcolor_solar' ) . ' 7%,transparent)}';
		$css .= 'html.light .sanirma-prose{color:var(--snr-muted-ink)}';
		$css .= 'html.light .sanirma-prose h1,html.light .sanirma-prose h2,html.light .sanirma-prose h3,html.light .sanirma-prose h4,html.light .sanirma-prose blockquote{color:' . sanirma_opt( 'lcolor_text' ) . '}';
		$css .= 'html.light .card-lift:hover{box-shadow:0 22px 44px -20px color-mix(in oklab,' . sanirma_opt( 'lcolor_text' ) . ' 22%,transparent)}';
		$css .= 'html.light .sanirma-widgets input[type="search"],html.light .sanirma-widgets input[type="text"]{background:#fff;color:' . sanirma_opt( 'lcolor_text' ) . '}';
		$css .= 'html.light .sanirma-comments input,html.light .sanirma-comments textarea{background:#fff;color:' . sanirma_opt( 'lcolor_text' ) . '}';
		$css .= 'html.light .sanirma-form select,html.light .sanirma-cart-form select{background-image:' . sanirma_select_arrow( sanirma_opt( 'lcolor_sage' ) ) . '}';
	}

	/* Select arrow (dark mode) — coloured from the palette. */
	$css .= '.sanirma-form select,.sanirma-cart-form select{background-image:' . sanirma_select_arrow( sanirma_opt( 'color_sage' ) ) . '}';

	/* ---------------------------------------------------------- base */
	$css .= 'html{font-size:' . (int) sanirma_opt( 'font_size', 16 ) . 'px;';
	$css .= sanirma_is_on( 'smooth_scroll' ) ? 'scroll-behavior:smooth' : 'scroll-behavior:auto';
	$css .= '}';

	$css .= 'body{font-family:var(--font-sans);font-weight:' . (int) sanirma_opt( 'body_weight', 400 ) . ';';
	$css .= 'line-height:' . (float) sanirma_opt( 'line_height', 2 ) . ';';
	$css .= 'letter-spacing:' . (float) sanirma_opt( 'letter_space', 0 ) . 'px;';
	if ( sanirma_is_on( 'font_smooth' ) ) {
		$css .= '-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;';
	}
	$css .= '}';

	/* ---------------------------------------------------------- headings */
	$heading_ls    = (float) sanirma_opt( 'heading_ls', 0 );
	$heading_upper = sanirma_is_on( 'heading_upper' ) ? 'text-transform:uppercase;' : '';

	$css .= '.font-display{font-family:var(--font-display)}';
	$css .= '.snr-h1,h1.snr-h1{font-size:var(--snr-h1)!important;font-weight:' . (int) sanirma_opt( 'h1_weight', 400 ) . '!important;line-height:' . (float) sanirma_opt( 'h1_lh', 1.18 ) . '!important;letter-spacing:' . $heading_ls . 'px;' . $heading_upper . '}';
	$css .= '.snr-h2,h2.snr-h2,.snr-section-title{font-size:var(--snr-h2)!important;font-weight:' . (int) sanirma_opt( 'h2_weight', 400 ) . '!important;line-height:' . (float) sanirma_opt( 'h2_lh', 1.25 ) . '!important;letter-spacing:' . $heading_ls . 'px;' . $heading_upper . '}';
	$css .= '.snr-h3{font-size:var(--snr-h3)!important;font-weight:' . (int) sanirma_opt( 'h3_weight', 700 ) . '!important;letter-spacing:' . $heading_ls . 'px}';

	/* ---------------------------------------------------------- components */
	$css .= '.sanirma-btn{border-radius:var(--snr-radius-btn)!important;font-size:var(--snr-btn-size);font-weight:' . (int) sanirma_opt( 'btn_weight', 700 ) . '}';
	$css .= '.snr-media,.snr-media img{border-radius:var(--snr-radius-img)}';
	$css .= '.sanirma-form input,.sanirma-form select,.sanirma-form textarea,.sanirma-cart-form input,.sanirma-cart-form textarea,.sanirma-searchform input{border-radius:var(--snr-radius-input)!important}';
	$css .= '.sanirma-header nav a,.sanirma-navlink{font-size:var(--snr-menu-size)}';
	$css .= '.sanirma-prose{font-size:' . (int) sanirma_opt( 'prose_size', 16 ) . 'px;line-height:' . (float) sanirma_opt( 'prose_lh', 2.1 ) . '}';
	$css .= '.card-lift:hover{box-shadow:var(--snr-shadow)}';
	$css .= '.marquee-track{animation-duration:var(--snr-marquee)}';
	$css .= '.reveal{transition-duration:var(--snr-anim)}';

	if ( ! sanirma_is_on( 'enable_hover' ) ) {
		$css .= '.card-lift:hover{transform:none!important;box-shadow:none!important}';
	}
	if ( ! sanirma_is_on( 'enable_anim' ) ) {
		$css .= '.reveal{opacity:1!important;transform:none!important}.mask-line>span{transform:none!important}';
		$css .= '.kenburns,.animate-floaty,.animate-spin-slow{animation:none!important}';
	}
	if ( ! sanirma_is_on( 'light_enable' ) ) {
		$css .= '.sanirma-theme-toggle{display:none!important}';
	}

	/* ------------------------------------------------- readability layer
	   Foregrounds on filled brand surfaces and on the cream sections are
	   recalculated from the active palette, so no palette can produce
	   low-contrast text. Can be switched off from
	   «تایپوگرافی → تقویت خودکار کنتراست متن‌ها». */
	if ( sanirma_is_on( 'contrast_boost' ) ) {
	$css .= '.bg-solar.text-night-950,.bg-solar .text-night-950,.bg-solar.text-cream,.sanirma-mobile-bar__item.is-primary,'
		. '.sanirma-mobile-menu__cta,.sanirma-sub__promo-btn,.sanirma-filter.is-active,.sanirma-subnav__item.is-active,'
		. '.snr-badge-solar{color:var(--snr-on-solar)!important}';
	$css .= '.bg-gold.text-night-950,.bg-gold .text-night-950,.hover\\:bg-gold:hover,.sanirma-btn.bg-solar:hover,'
		. '.sanirma-mobile-bar__item.is-primary:hover,.sanirma-sub__promo-btn:hover{color:var(--snr-on-gold)!important}';
	$css .= '.bg-moss.text-night-950,.bg-moss .text-night-950,.sanirma-cart-add.is-added.bg-moss{color:var(--snr-on-moss)!important}';
	$css .= '.bg-solar-deep,.bg-solar-deep .text-night-950{color:var(--snr-on-deep)!important}';
	$css .= '.bg-ink,.bg-ink .text-cream{color:var(--snr-on-ink)!important}';

	/* muted / accent text that must stay legible on each surface */
	/* Surface-aware foregrounds: every surface re-declares the three text
	   tokens, so a dark card inside a cream section automatically switches
	   back to the dark-surface values (CSS variable inheritance). */
	$css .= ':root{--snr-brand-text:var(--snr-accent-bg);--snr-muted-fg:var(--snr-muted);--snr-strong-fg:var(--color-cream);--snr-success-fg:var(--snr-moss-bg)}';
	$css .= '.bg-cream,.bg-cream\\/95,.bg-cream\\/90,[class*="bg-cream"]{--snr-brand-text:var(--snr-accent-ink);--snr-muted-fg:var(--snr-muted-ink);--snr-strong-fg:var(--snr-ink);--snr-success-fg:var(--snr-moss-ink)}';
	$css .= '[class*="bg-night-"],.bg-night-950,.bg-night-900,.bg-night-850,.bg-night-800,.bg-night-700{--snr-brand-text:var(--snr-accent-card);--snr-muted-fg:var(--snr-muted-card);--snr-strong-fg:var(--color-cream);--snr-success-fg:var(--snr-moss-card)}';
	$css .= '.text-gold,.text-solar,.text-solar-deep{color:var(--snr-brand-text)}';
	$css .= '.text-moss{color:var(--snr-success-fg)}';
	$css .= '.text-sage,.text-sage\\/70,.text-sage\\/80{color:var(--snr-muted-fg)}';
	$css .= '.snr-on-cream{color:var(--snr-accent-ink)!important}';
	$css .= '.snr-muted-ink{color:var(--snr-muted-ink)!important}';
	$css .= '.text-ink{color:var(--snr-ink)}.text-ink-2{color:var(--snr-muted-ink)}';
	/* hover states must stay readable too */
	$css .= '.hover\\:text-gold:hover,.hover\\:text-solar:hover{color:var(--snr-brand-text)}';
	}

	/* Minimum size for the tiny utility labels (readability floor). */
	$min_text = (int) sanirma_opt( 'min_text', 12 );
	if ( $min_text > 0 ) {
		$tiny = array( '10px', '10.5px', '11px', '11.5px', '12px', '12.5px' );
		$sel  = array();
		foreach ( $tiny as $size ) {
			if ( (float) $size >= $min_text ) {
				continue;
			}
			$sel[] = '[class*="text-[' . $size . ']"]';
		}
		if ( $sel ) {
			$css .= implode( ',', $sel ) . '{font-size:' . $min_text . 'px}';
		}
		$css .= '.text-xs{font-size:max(' . $min_text . 'px,0.75rem)}';
		$css .= '.text-\\[10px\\],.text-\\[10\\.5px\\],.text-\\[11px\\]{line-height:1.9}';
	}

	$custom = sanirma_opt( 'custom_css' );
	if ( $custom ) {
		$css .= wp_strip_all_tags( $custom );
	}

	return $css;
}
