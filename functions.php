<?php
/**
 * Erfan Sanat Pro — theme bootstrap.
 *
 * 100% classic (non-block) WordPress theme: no theme.json, no HTML templates,
 * just the classic PHP template hierarchy plus PSR-4 style classes in `inc/`.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme version — also used as the fallback asset cache-buster.
 */
define( 'ERFAN_SANAT_VERSION', '1.0.0' );

/**
 * Absolute path to the theme root (parent theme when a child theme is active).
 */
define( 'ERFAN_SANAT_DIR', rtrim( get_template_directory(), '/\\' ) );

/**
 * Public URL of the theme root.
 */
define( 'ERFAN_SANAT_URI', rtrim( get_template_directory_uri(), '/\\' ) );

/**
 * Text domain used by every translatable string in the theme.
 */
define( 'ERFAN_SANAT_TEXTDOMAIN', 'erfansanat' );

/**
 * Minimum PHP version. Kept in its own constant so ancestors can check it
 * without loading any of the theme classes.
 */
define( 'ERFAN_SANAT_MIN_PHP', '8.1.0' );

/*
 * ---------------------------------------------------------------------------
 * Environment guard.
 *
 * This runs before a single class file is loaded, so a legacy server gets a
 * readable admin notice instead of a white screen. The guard itself is written
 * in syntax that parses on PHP 7.x for that reason.
 * ---------------------------------------------------------------------------
 */
if ( version_compare( PHP_VERSION, ERFAN_SANAT_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version. */
						__( 'قالب عرفان صنعت به PHP نسخهٔ %1$s یا بالاتر نیاز دارد؛ نسخهٔ فعلی سرور %2$s است. تا زمان ارتقای PHP، قالب غیرفعال می‌ماند.', 'erfansanat' ),
						ERFAN_SANAT_MIN_PHP,
						PHP_VERSION
					)
				)
			);
		},
		1
	);

	return;
}

require_once ERFAN_SANAT_DIR . '/inc/Autoloader.php';
require_once ERFAN_SANAT_DIR . '/inc/helpers.php';
require_once ERFAN_SANAT_DIR . '/inc/template-tags.php';

\ErfanSanat\Autoloader::register( ERFAN_SANAT_DIR );

\ErfanSanat\Core\Theme::instance()->boot();
