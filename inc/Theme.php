<?php
/**
 * Theme kernel.
 *
 * Classic PHP theme (no block theme / no FSE): every template in the theme
 * hierarchy is a PHP file, and every feature is an OOP service registered here.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Autoloader;
use ErfanSanatPro\Support\Container;

defined( 'ABSPATH' ) || exit;

/**
 * Boots the theme: constants, autoloader, service container and lifecycle.
 */
final class Theme {

	/**
	 * Theme slug — also the text domain and the deployment folder name.
	 */
	public const SLUG = 'erfansanat-pro';

	/**
	 * Theme version. Bump on every release; used for asset cache busting.
	 */
	public const VERSION = '1.0.0';

	/**
	 * Minimum WordPress version supported by the theme.
	 */
	public const MIN_WP = '6.4';

	/**
	 * Minimum PHP version required by the theme source.
	 */
	public const MIN_PHP = '8.0';

	/**
	 * Namespace root of every theme class.
	 */
	public const NAMESPACE_ROOT = 'ErfanSanatPro';

	/**
	 * Single instance.
	 */
	private static ?self $instance = null;

	/**
	 * Service container.
	 */
	private Container $container;

	/**
	 * Services that implement the Bootable contract, in registration order.
	 *
	 * @var list<Bootable>
	 */
	private array $bootables = array();

	/**
	 * Whether services have been booted already.
	 */
	private bool $booted = false;

	/**
	 * Private constructor: use `Theme::instance()`.
	 */
	private function __construct() {
		$this->container = new Container();
	}

	/**
	 * Retrieve the single theme instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Boot the theme. Called once from `functions.php`.
	 */
	public function bootstrap(): void {
		$this->define_constants();

		add_action( 'after_setup_theme', array( $this, 'load_services' ), 0 );
		add_action( 'after_setup_theme', array( $this, 'load_textdomain' ), 5 );
		add_action( 'init', array( $this, 'boot_services' ), 0 );
	}

	/**
	 * Instance of the service container.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Resolve a service from the container.
	 *
	 * @param string $id Service id, e.g. `post-types.projects`.
	 */
	public function service( string $id ): mixed {
		return $this->container->get( $id );
	}

	/**
	 * Whether the service lifecycle has been booted.
	 */
	public function is_booted(): bool {
		return $this->booted;
	}

	/* ---------------------------------------------------------------------
	 * Lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Load `inc/config/services.php`, build the service graph and register
	 * every service hook. Runs on `after_setup_theme` priority 0 so plugins
	 * and child themes can still interact with everything afterwards.
	 */
	public function load_services(): void {
		$config = ERFANSANAT_DIR . 'inc/config/services.php';

		if ( ! is_readable( $config ) ) {
			return;
		}

		/**
		 * Filters the theme service map.
		 *
		 * @param array<string, class-string|callable> $services Service id => class name or factory.
		 */
		$services = (array) apply_filters( 'erfansanat/services', require $config );

		foreach ( $services as $id => $definition ) {
			if ( ! is_string( $id ) || '' === $id ) {
				continue;
			}

			if ( is_string( $definition ) ) {
				if ( ! class_exists( $definition ) ) {
					$this->debug_notice( sprintf( 'Service class "%s" for id "%s" could not be autoloaded.', $definition, $id ) );

					continue;
				}

				$this->container->set(
					$id,
					static fn(): object => new $definition()
				);

				continue;
			}

			if ( is_callable( $definition ) ) {
				$this->container->set( $id, $definition );

				continue;
			}

			$this->debug_notice( sprintf( 'Service id "%s" has an invalid definition.', $id ) );
		}

		$this->bootables = $this->container->register_many( array_keys( $services ) );
	}

	/**
	 * Boot every registered service on `init`, once.
	 */
	public function boot_services(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;
		$this->container->boot( $this->bootables );

		/**
		 * Fires once the theme has fully booted on `init`.
		 *
		 * @param Theme $theme Theme kernel instance.
		 */
		do_action( 'erfansanat/booted', $this );
	}

	/**
	 * Load the theme text domain from `languages/`.
	 */
	public function load_textdomain(): void {
		load_theme_textdomain( self::SLUG, ERFANSANAT_DIR . 'languages' );
	}

	/* ---------------------------------------------------------------------
	 * Helpers used by templates
	 * ------------------------------------------------------------------ */

	/**
	 * Cache-busted URL of an asset inside `assets/`.
	 *
	 * @param string $relative Path relative to `assets/`, e.g. `css/app.css`.
	 */
	public static function asset( string $relative ): string {
		$relative = ltrim( $relative, '/' );
		$path     = ERFANSANAT_DIR . 'assets/' . $relative;
		$version  = self::VERSION;

		if ( is_readable( $path ) ) {
			$mtime = filemtime( $path );

			if ( false !== $mtime ) {
				$version = (string) $mtime;
			}
		}

		return ERFANSANAT_ASSETS_URI . $relative . '?ver=' . rawurlencode( $version );
	}

	/**
	 * Absolute filesystem path of a theme file.
	 *
	 * @param string $relative Path relative to the theme root.
	 */
	public static function path( string $relative ): string {
		return ERFANSANAT_DIR . ltrim( $relative, '/' );
	}

	/**
	 * Render a template part from `template-parts/` with prepared arguments.
	 *
	 * @param string               $slug Template part slug, e.g. `projects/card`.
	 * @param array<string, mixed> $args Arguments exposed to the part as `$args`.
	 * @param string               $name Optional specialised part name.
	 */
	public static function render( string $slug, array $args = array(), string $name = '' ): void {
		get_template_part( 'template-parts/' . trim( $slug, '/' ), $name, $args );
	}

	/**
	 * Capture a template part into a string instead of echoing it.
	 *
	 * @param string               $slug Template part slug.
	 * @param array<string, mixed> $args Arguments exposed to the part as `$args`.
	 * @param string               $name Optional specialised part name.
	 */
	public static function render_to_string( string $slug, array $args = array(), string $name = '' ): string {
		ob_start();
		self::render( $slug, $args, $name );

		return (string) ob_get_clean();
	}

	/**
	 * Whether WooCommerce is active. WooCommerce files are never loaded by the
	 * theme itself; every integration is behind this check.
	 */
	public static function has_woocommerce(): bool {
		return class_exists( '\WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * Whether the current request is a block theme / FSE request context.
	 *
	 * The theme is intentionally classic, so `theme.json` support is disabled
	 * and this helper exists for defensive checks in integrations.
	 */
	public static function is_classic(): bool {
		return ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme();
	}

	/* ---------------------------------------------------------------------
	 * Internals
	 * ------------------------------------------------------------------ */

	/**
	 * Raise a developer-only notice; never fatal on production.
	 *
	 * @param string $message Human readable diagnostic message.
	 */
	private function debug_notice( string $message ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && function_exists( '_doing_it_wrong' ) ) {
			_doing_it_wrong( esc_html( self::NAMESPACE_ROOT . '\Theme' ), esc_html( $message ), esc_html( self::VERSION ) );
		}
	}

	/**
	 * Define the constants every other theme file relies on.
	 */
	private function define_constants(): void {
		$constants = array(
			'ERFANSANAT_VERSION'     => self::VERSION,
			'ERFANSANAT_SLUG'        => self::SLUG,
			'ERFANSANAT_DIR'         => trailingslashit( get_template_directory() ),
			'ERFANSANAT_URI'         => trailingslashit( get_template_directory_uri() ),
			'ERFANSANAT_INC_DIR'     => trailingslashit( get_template_directory() ) . 'inc/',
			'ERFANSANAT_ASSETS_URI'  => trailingslashit( get_template_directory_uri() ) . 'assets/',
			'ERFANSANAT_TEMPLATE_DIR' => trailingslashit( get_template_directory() ) . 'templates/',
		);

		foreach ( $constants as $name => $value ) {
			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}
	}
}
