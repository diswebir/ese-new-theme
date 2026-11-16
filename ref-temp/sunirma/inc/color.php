<?php
/**
 * Colour maths used to guarantee readable text on every palette.
 *
 * The theme never ships "magic" text colours: foregrounds are derived from the
 * active palette and automatically adjusted until they satisfy the WCAG 2.1
 * contrast targets, so switching palette (or light/dark mode) can never create
 * an unreadable combination.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hex to rgb array.
 *
 * @param string $hex Hex colour.
 * @return array{0:int,1:int,2:int}
 */
function sanirma_hex_rgb( $hex ) {
	$hex = ltrim( trim( (string) $hex ), '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 8 === strlen( $hex ) ) {
		$hex = substr( $hex, 0, 6 );
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return array( 0, 0, 0 );
	}
	return array(
		hexdec( substr( $hex, 0, 2 ) ),
		hexdec( substr( $hex, 2, 2 ) ),
		hexdec( substr( $hex, 4, 2 ) ),
	);
}

/**
 * Rgb array to hex.
 *
 * @param array $rgb Rgb.
 * @return string
 */
function sanirma_rgb_hex( $rgb ) {
	return sprintf(
		'#%02x%02x%02x',
		max( 0, min( 255, (int) round( $rgb[0] ) ) ),
		max( 0, min( 255, (int) round( $rgb[1] ) ) ),
		max( 0, min( 255, (int) round( $rgb[2] ) ) )
	);
}

/**
 * Relative luminance (WCAG).
 *
 * @param string $hex Colour.
 * @return float
 */
function sanirma_luminance( $hex ) {
	$rgb  = sanirma_hex_rgb( $hex );
	$vals = array();
	foreach ( $rgb as $channel ) {
		$c      = $channel / 255;
		$vals[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $vals[0] + 0.7152 * $vals[1] + 0.0722 * $vals[2];
}

/**
 * Contrast ratio between two colours.
 *
 * @param string $a Colour a.
 * @param string $b Colour b.
 * @return float
 */
function sanirma_contrast( $a, $b ) {
	$la = sanirma_luminance( $a );
	$lb = sanirma_luminance( $b );
	$hi = max( $la, $lb );
	$lo = min( $la, $lb );
	return ( $hi + 0.05 ) / ( $lo + 0.05 );
}

/**
 * Mix two colours (0 = a, 1 = b).
 *
 * @param string $a      Colour a.
 * @param string $b      Colour b.
 * @param float  $amount Amount of b.
 * @return string
 */
function sanirma_mix( $a, $b, $amount ) {
	$ra = sanirma_hex_rgb( $a );
	$rb = sanirma_hex_rgb( $b );
	return sanirma_rgb_hex(
		array(
			$ra[0] + ( $rb[0] - $ra[0] ) * $amount,
			$ra[1] + ( $rb[1] - $ra[1] ) * $amount,
			$ra[2] + ( $rb[2] - $ra[2] ) * $amount,
		)
	);
}

/**
 * Best foreground (dark or light) for a filled surface.
 *
 * @param string $bg    Background colour.
 * @param string $dark  Preferred dark ink.
 * @param string $light Preferred light ink.
 * @return string
 */
function sanirma_on_color( $bg, $dark = '#0d1210', $light = '#ffffff' ) {
	$cd = sanirma_contrast( $dark, $bg );
	$cl = sanirma_contrast( $light, $bg );
	if ( $cd >= 4.5 || $cl >= 4.5 ) {
		return $cd >= $cl ? $dark : $light;
	}
	/* Neither passes: push the winner further until it does. */
	$winner = $cd >= $cl ? $dark : $light;
	$towards = $cd >= $cl ? '#000000' : '#ffffff';
	for ( $i = 1; $i <= 20; $i++ ) {
		$candidate = sanirma_mix( $winner, $towards, $i / 20 );
		if ( sanirma_contrast( $candidate, $bg ) >= 4.5 ) {
			return $candidate;
		}
	}
	return $towards;
}

/**
 * Adjust a colour until it is readable on a given background.
 *
 * Keeps the hue of the original colour and only moves it towards black or
 * white — whichever direction the background allows.
 *
 * @param string $color  Colour to adjust.
 * @param string $bg     Background.
 * @param float  $target Contrast target.
 * @return string
 */
function sanirma_readable( $color, $bg, $target = 4.5 ) {
	if ( sanirma_contrast( $color, $bg ) >= $target ) {
		return $color;
	}
	$towards = sanirma_luminance( $bg ) > 0.35 ? '#000000' : '#ffffff';
	for ( $i = 1; $i <= 24; $i++ ) {
		$candidate = sanirma_mix( $color, $towards, $i / 24 );
		if ( sanirma_contrast( $candidate, $bg ) >= $target ) {
			return $candidate;
		}
	}
	return $towards;
}
