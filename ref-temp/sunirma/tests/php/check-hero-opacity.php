<?php
/**
 * CLI check for the hero image opacity option (render + save) without DB writes.
 *
 * @package Sanirma
 */
defined( 'ABSPATH' ) || exit;
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once SANIRMA_DIR . '/inc/admin/fields.php';
require_once SANIRMA_DIR . '/inc/admin/dashboard.php';

$field = sanirma_get_field( 'hero_image_opacity' );
if ( ! $field || 'range' !== $field['type'] ) {
	throw new RuntimeException( 'hero_image_opacity missing from schema' );
}
ob_start();
sanirma_render_field( 'hero_image_opacity', $field, sanirma_opt( 'hero_image_opacity', 20 ) );
$html = ob_get_clean();
if ( false === strpos( $html, 'name="sanirma[hero_image_opacity]"' ) ) {
	throw new RuntimeException( 'Range control not rendered' );
}

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( ! $admins ) {
	throw new RuntimeException( 'No administrator available for in-process capability check' );
}
wp_set_current_user( $admins[0] );
$captured = null;
$capture  = function ( $value, $old ) use ( &$captured ) {
	$captured = $value;
	return $old;
};
add_filter( 'pre_update_option_' . SANIRMA_OPTION_KEY, $capture, 10, 2 );
try {
	$_POST = array(
		'sanirma_nonce' => wp_create_nonce( 'sanirma_save' ),
		'sanirma'       => array( 'hero_image_opacity' => '85' ),
	);
	if ( ! sanirma_handle_save() || 85 !== $captured['hero_image_opacity'] ) {
		throw new RuntimeException( 'Opacity save regression' );
	}
	$_POST['sanirma']['hero_image_opacity'] = '500';
	sanirma_handle_save();
	if ( 100 !== $captured['hero_image_opacity'] ) {
		throw new RuntimeException( 'Max clamp regression' );
	}
	$_POST['sanirma']['hero_image_opacity'] = '-3';
	sanirma_handle_save();
	if ( 5 !== $captured['hero_image_opacity'] ) {
		throw new RuntimeException( 'Min clamp regression' );
	}
} finally {
	remove_filter( 'pre_update_option_' . SANIRMA_OPTION_KEY, $capture, 10 );
	$_POST = array();
	wp_set_current_user( 0 );
}
printf( "PASS: hero_image_opacity rendered as range; save clamps -3→5 and 500→100; database unchanged.\n" );
