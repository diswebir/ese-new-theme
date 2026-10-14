<?php
/**
 * Footer menu with a graceful fallback to the page tree.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `location`, `variant`.
 */

declare( strict_types = 1 );

$esp_location = (string) ( $args['location'] ?? 'footer-shop' );
$esp_variant  = (string) ( $args['variant'] ?? 'list' );
$esp_class    = 'inline' === $esp_variant ? 'esp-menu esp-menu--inline' : 'esp-menu esp-menu--footer';

if ( has_nav_menu( $esp_location ) ) {
	wp_nav_menu(
		array(
			'theme_location' => $esp_location,
			'menu_class'     => $esp_class,
			'container'      => false,
			'depth'          => 1,
			'fallback_cb'    => false,
		)
	);

	return;
}

$esp_pages = wp_list_pages(
	array(
		'title_li' => '',
		'depth'    => 1,
		'echo'     => false,
		'number'   => 'footer-legal' === $esp_location ? 4 : 6,
	)
);

if ( '' === trim( (string) $esp_pages ) ) {
	return;
}

printf( '<ul class="%1$s">%2$s</ul>', esc_attr( $esp_class ), wp_kses_post( $esp_pages ) );
