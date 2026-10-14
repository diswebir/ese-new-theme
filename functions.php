<?php
/**
 * Theme bootstrap.
 *
 * Intentionally thin: it guards the runtime requirements, registers the
 * autoloader and hands control to the theme kernel. All features live in
 * `inc/` as OOP services declared in `inc/config/services.php`.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Runtime guard.
 *
 * The theme source targets PHP 8.0+ syntax (typed properties, `match`,
 * constructor promotion), so a graceful admin notice must be produced before
 * any namespaced class is parsed. This block deliberately uses PHP 7.x-safe
 * syntax only.
 */
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version */
						__( 'قالب «عرفان صنعت پرو» به PHP نسخه %1$s یا بالاتر نیاز دارد. نسخه فعلی: %2$s', 'erfansanat-pro' ),
						'8.0',
						PHP_VERSION
					)
				)
			);
		}
	);

	return;
}

require_once __DIR__ . '/inc/Support/Autoloader.php';

( new ErfanSanatPro\Support\Autoloader( __DIR__ . '/inc' ) )->register();

ErfanSanatPro\Theme::instance()->bootstrap();
