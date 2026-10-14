<?php
/**
 * PSR-4 style autoloader for the theme namespace.
 *
 * Maps `ErfanSanatPro\Sub\Namespace\Class_Name` to
 * `inc/Sub/Namespace/Class-Name.php`, which matches the WordPress file naming
 * convention used across the theme (`class-*.php` is also accepted as a
 * fallback so both conventions resolve).
 *
 * Composer is not required on the production server; this autoloader is the
 * single source of truth for loading theme classes.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and resolves theme classes on demand.
 */
final class Autoloader {

	/**
	 * Root namespace handled by this autoloader.
	 */
	public const ROOT_NAMESPACE = 'ErfanSanatPro';

	/**
	 * Absolute path of the `inc/` directory (with trailing slash).
	 */
	private string $base_dir;

	/**
	 * Classes already resolved, used for diagnostics and de-duplication.
	 *
	 * @var array<string, string>
	 */
	private array $loaded = array();

	/**
	 * Classes that could not be resolved, so we never stat the filesystem twice.
	 *
	 * @var array<string, true>
	 */
	private array $misses = array();

	/**
	 * @param string $base_dir Absolute path containing the namespaced folders.
	 */
	public function __construct( string $base_dir ) {
		$this->base_dir = trailingslashit( $base_dir );
	}

	/**
	 * Attach the autoloader to the SPL stack, prepended so theme classes always
	 * win over any same-named class another plugin might try to load first.
	 */
	public function register(): void {
		spl_autoload_register( array( $this, 'autoload' ), true, true );
	}

	/**
	 * Resolve a fully qualified class name into a file and require it.
	 *
	 * @param string $class_name Fully qualified class name being loaded.
	 */
	public function autoload( string $class_name ): void {
		$class_name = ltrim( $class_name, '\\' );

		if ( isset( $this->misses[ $class_name ] ) ) {
			return;
		}

		$prefix = self::ROOT_NAMESPACE . '\\';

		if ( 0 !== strncmp( $class_name, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$relative = str_replace( '\\', '/', $relative );

		$file = $this->base_dir . $relative . '.php';

		if ( ! is_readable( $file ) ) {
			$file = $this->base_dir . $this->kebab_case_path( $relative ) . '.php';
		}

		if ( ! is_readable( $file ) ) {
			$this->misses[ $class_name ] = true;

			return;
		}

		require_once $file;

		if ( class_exists( $class_name, false ) || interface_exists( $class_name, false ) || trait_exists( $class_name, false ) ) {
			$this->loaded[ $class_name ] = $file;
		}
	}

	/**
	 * Namespace path resolved into the WordPress file naming convention.
	 *
	 * `Setup\Theme_Support` becomes `setup/class-theme-support`.
	 *
	 * @param string $relative Namespace path relative to the root namespace.
	 */
	private function kebab_case_path( string $relative ): string {
		$parts         = explode( '/', $relative );
		$class         = array_pop( $parts );
		$class_kebab   = strtolower( str_replace( '_', '-', $class ) );
		$parts_mapped  = array_map(
			static function ( string $part ): string {
				return strtolower( str_replace( '_', '-', $part ) );
			},
			$parts
		);

		return implode( '/', array_merge( $parts_mapped, array( 'class-' . $class_kebab ) ) );
	}

	/**
	 * Map of class => file for everything resolved so far.
	 *
	 * @return array<string, string>
	 */
	public function loaded_classes(): array {
		return $this->loaded;
	}
}
