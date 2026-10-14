<?php
/**
 * Primary navigation with a resilient fallback.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `context` => desktop|mobile.
 */

declare( strict_types = 1 );

$esp_context  = (string) ( $args['context'] ?? 'desktop' );
$esp_location = 'primary';
$esp_id       = 'mobile' === $esp_context ? 'esp-nav-mobile' : 'esp-nav-desktop';

if ( has_nav_menu( $esp_location ) ) {
	wp_nav_menu(
		array(
			'theme_location' => $esp_location,
			'menu_id'        => $esp_id,
			'menu_class'     => 'mobile' === $esp_context ? 'esp-menu esp-menu--mobile' : 'esp-menu',
			'container'      => false,
			'depth'          => 3,
			'fallback_cb'    => false,
		)
	);

	return;
}

// No menu assigned yet: render the page tree so the header is never empty.
$esp_pages = wp_list_pages(
	array(
		'title_li' => '',
		'depth'    => 1,
		'echo'     => false,
		'number'   => 6,
	)
);

if ( '' === trim( (string) $esp_pages ) ) {
	return;
}

printf(
	'<ul id="%1$s" class="%2$s">%3$s</ul>',
	esc_attr( $esp_id ),
	esc_attr( 'mobile' === $esp_context ? 'esp-menu esp-menu--mobile' : 'esp-menu' ),
	wp_kses_post( $esp_pages )
);
