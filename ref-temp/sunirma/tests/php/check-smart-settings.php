<?php
/**
 * CLI checks for smart settings rendering and sanitization without database writes.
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

$schema = sanirma_options_schema();
$defaults = sanirma_default_options();
$count = 0;
foreach ( array( 'sections', 'smartpage' ) as $tab ) {
	foreach ( $schema[ $tab ]['panels'] as $panel ) {
		foreach ( $panel['fields'] as $key => $field ) {
			if ( 0 !== strpos( $key, 'smart_' ) && 0 !== strpos( $key, 'spage_' ) ) {
				continue;
			}
			ob_start();
			sanirma_render_field( $key, $field, $defaults[ $key ] );
			$html = ob_get_clean();
			if ( false === strpos( $html, 'sanirma[' . $key . ']' ) ) {
				throw new RuntimeException( 'Missing rendered control: ' . $key );
			}
			++$count;
		}
	}
}
$field = sanirma_get_field( 'spage_features' );
ob_start();
sanirma_render_repeater( 'spage_features', $field, wp_json_encode( array( array( 'title' => 'JSON row', 'icon' => 'gauge' ) ) ) );
$html = ob_get_clean();
if ( false === strpos( $html, 'value="JSON row"' ) || false !== strpos( $html, '<p class="snr-sub' ) ) {
	throw new RuntimeException( 'JSON repeater or wrapper regression' );
}

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( ! $admins ) {
	throw new RuntimeException( 'No administrator available for in-process capability check' );
}
wp_set_current_user( $admins[0] );
$before = get_option( SANIRMA_OPTION_KEY );
$captured = null;
$capture = function ( $value, $old ) use ( &$captured ) {
	$captured = $value;
	return $old;
};
add_filter( 'pre_update_option_' . SANIRMA_OPTION_KEY, $capture, 10, 2 );
try {
	$_POST = array(
		'sanirma_nonce' => wp_create_nonce( 'sanirma_save' ),
		'sanirma' => array(
			'spage_features' => array( array( 'title' => 'Test', 'points' => "Line 1\nLine 2", 'icon' => 'globe', 'image' => SANIRMA_URI . '/assets/demo/images/proj2.jpg', 'image_fit' => 'contain', 'kicker' => 'Label' ) ),
			'smart_badge_enable' => '0',
			'spage_cta_btn_icon' => 'phone',
		),
	);
	if ( ! sanirma_handle_save() || 'contain' !== $captured['spage_features'][0]['image_fit'] || "Line 1\nLine 2" !== $captured['spage_features'][0]['points'] || 'phone' !== $captured['spage_cta_btn_icon'] || ! empty( $captured['smart_badge_enable'] ) ) {
		throw new RuntimeException( 'Smart save regression' );
	}
	$_POST['sanirma'] = array();
	$_POST['sanirma_repeaters'] = array( 'spage_features' );
	sanirma_handle_save();
	if ( array() !== $captured['spage_features'] || get_option( SANIRMA_OPTION_KEY ) !== $before ) {
		throw new RuntimeException( 'Empty repeater or no-write regression' );
	}
} finally {
	remove_filter( 'pre_update_option_' . SANIRMA_OPTION_KEY, $capture, 10 );
	$_POST = array();
	wp_set_current_user( 0 );
}
printf( "PASS: %d smart controls rendered; JSON rows, multiline/image/icon values, empty repeater and save sanitization checked; database unchanged.\n", $count );
