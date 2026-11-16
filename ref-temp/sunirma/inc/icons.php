<?php
/**
 * Icon helpers.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

require_once get_template_directory() . '/inc/icons-data.php';


/**
 * Build an inline SVG icon.
 *
 * @param string $name  Icon name.
 * @param string $class CSS classes.
 * @param array  $args  Extra attributes.
 * @return string
 */
function sanirma_get_icon( $name, $class = 'w-5 h-5', $args = array() ) {
	$lib = sanirma_icon_library();
	if ( ! isset( $lib[ $name ] ) ) {
		$name = 'bolt';
	}
	$i     = $lib[ $name ];
	$extra = '';
	foreach ( $args as $k => $v ) {
		$extra .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}

	return sprintf(
		'<svg viewBox="%1$s" fill="%2$s" stroke="%3$s" stroke-width="%4$s" stroke-linecap="%5$s" stroke-linejoin="%6$s" class="%7$s" aria-hidden="true"%8$s>%9$s</svg>',
		esc_attr( $i['vb'] ),
		esc_attr( $i['fill'] ),
		esc_attr( $i['stroke'] ),
		esc_attr( $i['sw'] ),
		esc_attr( $i['lc'] ),
		esc_attr( $i['lj'] ),
		esc_attr( $class ),
		$extra,
		$i['p']
	);
}

/**
 * Echo an inline SVG icon.
 *
 * @param string $name  Icon name.
 * @param string $class CSS classes.
 * @param array  $args  Extra attributes.
 * @return void
 */
function sanirma_icon( $name, $class = 'w-5 h-5', $args = array() ) {
	echo sanirma_get_icon( $name, $class, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
