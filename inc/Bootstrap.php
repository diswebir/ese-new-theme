<?php
/**
 * Lightweight PSR-4-style autoloader and service bootstrapper.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme;

use ErfanSanat\Theme\Admin\RelationshipSearch;
use ErfanSanat\Theme\Core\Assets;
use ErfanSanat\Theme\Core\HreflangManager;
use ErfanSanat\Theme\Core\Optimizer;
use ErfanSanat\Theme\Core\Setup;
use ErfanSanat\Theme\Core\ViewCounter;
use ErfanSanat\Theme\WooCommerce\ProductDetails;
use ErfanSanat\Theme\CPT\ProductMetaBoxes;
use ErfanSanat\Theme\CPT\ProjectMetaBoxes;
use ErfanSanat\Theme\CPT\ProjectsCPT;
use ErfanSanat\Theme\CPT\TermMetaBoxes;

final class Bootstrap {
	private const NAMESPACE_PREFIX = __NAMESPACE__ . '\\';

	/** @var list<object> Keeps hook-owning services alive for the request. */
	private static array $services = array();

	private static bool $booted = false;

	private function __construct() {}

	/** Register the project autoloader and initialize theme services once. */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		spl_autoload_register( array( self::class, 'autoload' ) );

		self::$services = array(
			new Setup(),
			new Assets(),
			new Optimizer(),
			new HreflangManager(),
			new ViewCounter(),
			new ProjectsCPT(),
			new ProjectMetaBoxes(),
			new ProductMetaBoxes(),
			new TermMetaBoxes(),
			new RelationshipSearch(),
		);

		if ( class_exists( 'WooCommerce' ) ) {
			self::$services[] = new ProductDetails();
		}

		self::$booted = true;
	}

	/**
	 * Resolve ErfanSanat\Theme\Foo\Bar to inc/Foo/Bar.php.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$file           = __DIR__ . '/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_file( $file ) && is_readable( $file ) ) {
			require_once $file;
		}
	}
}
