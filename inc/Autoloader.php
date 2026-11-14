<?php
/**
 * PSR-4 style autoloader for the ErfanSanat namespace.
 *
 * Maps `ErfanSanat\Core\Assets` to `inc/Core/Assets.php` and friends, so the
 * theme never needs a Composer runtime in production while still keeping the
 * code organised in one class per file.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat;

defined( 'ABSPATH' ) || exit;

/**
 * Lightweight, dependency-free class loader.
 */
final class Autoloader {

	/**
	 * Namespace prefix owned by the theme.
	 */
	private const PREFIX = 'ErfanSanat\\';

	/**
	 * Absolute path to the `inc/` directory holding the class tree.
	 *
	 * @var string
	 */
	private string $base;

	/**
	 * Register the autoloader with the SPL stack.
	 *
	 * @param string $themeDir Absolute path to the theme root.
	 */
	public static function register( string $themeDir ): void {
		$loader = new self( $themeDir );

		spl_autoload_register( array( $loader, 'load' ) );
	}

	/**
	 * @param string $themeDir Absolute path to the theme root.
	 */
	private function __construct( string $themeDir ) {
		$this->base = rtrim( $themeDir, '/\\' ) . '/inc/';
	}

	/**
	 * Resolve a fully qualified class name to a file on disk.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public function load( string $class ): void {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$relative = str_replace( '\\', '/', $relative );

		/*
		 * Guard against traversal: class names only ever contain namespace
		 * separators, underscores and letters, so anything else is rejected.
		 */
		if ( ! preg_match( '#^[A-Za-z0-9_/]+$#', $relative ) ) {
			return;
		}

		$file = $this->base . $relative . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
