<?php
/**
 * Theme bootstrapper.
 *
 * Owns the module registry, the service container and the filesystem/URL
 * helpers every other class relies on.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

defined( 'ABSPATH' ) || exit;

/**
 * The theme application.
 */
final class Theme {

	/**
	 * Theme version. Bumped on every release; also used as the fallback asset
	 * cache-buster when a built file has no mtime (should not happen in prod).
	 */
	public const VERSION = '1.0.0';

	/**
	 * Translation domain used by every translatable string.
	 */
	public const TEXT_DOMAIN = 'erfansanat';

	/**
	 * PHP version the theme requires (typed properties, named args, readonly…).
	 */
	public const MIN_PHP = '8.1.0';

	/**
	 * Lowest supported WordPress release.
	 */
	public const MIN_WP = '6.5';

	/**
	 * Single instance.
	 */
	private static ?Theme $instance = null;

	/**
	 * Service container.
	 */
	private Container $container;

	/**
	 * Guard so boot() is idempotent.
	 */
	private bool $booted = false;

	/**
	 * Modules referenced by the registry but missing from disk.
	 *
	 * @var string[]
	 */
	private array $missing = array();

	/**
	 * Modules that threw while registering.
	 *
	 * @var array<string, string>
	 */
	private array $failed = array();

	/**
	 * Retrieve the singleton.
	 */
	public static function instance(): Theme {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor: use instance().
	 */
	private function __construct() {
		$this->container = new Container();
	}

	/**
	 * The service container.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Boot the theme: environment guard, container wiring, module registration.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		$this->container->set( self::class, fn (): Theme => $this );
		$this->container->set( Container::class, fn (): Container => $this->container );

		foreach ( $this->modules() as $module ) {
			$this->register_module( $module );
		}

		if ( ( $this->missing || $this->failed ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			add_action( 'admin_notices', array( $this, 'render_diagnostics_notice' ) );
		}

		/**
		 * Fires once every theme module has been registered.
		 *
		 * @param Theme $theme The booted theme instance.
		 */
		do_action( 'erfan_sanat/booted', $this );
	}

	/**
	 * The ordered module registry.
	 *
	 * Order is deliberate: infrastructure first, then theme setup, then the
	 * data layer, then admin UI, front-end features, commerce, SEO and finally
	 * performance tweaks (which must not be able to interfere with anything
	 * registered after them).
	 *
	 * @return string[] Fully qualified module class names.
	 */
	private function modules(): array {
		$modules = array(
			// Infrastructure.
			\ErfanSanat\Core\Assets::class,
			\ErfanSanat\Core\TemplateLoader::class,
			\ErfanSanat\Core\TemplateTags::class,

			// WordPress setup.
			\ErfanSanat\Setup\ThemeSupports::class,
			\ErfanSanat\Setup\Menus::class,
			\ErfanSanat\Setup\ImageSizes::class,
			\ErfanSanat\Setup\Sidebars::class,
			\ErfanSanat\Setup\Cleanup::class,

			// Data blueprint (CPTs, taxonomies, meta).
			\ErfanSanat\Data\PostTypes::class,
			\ErfanSanat\Data\Taxonomies::class,
			\ErfanSanat\Data\Meta\Views::class,
			\ErfanSanat\Data\Meta\TermMeta::class,
			\ErfanSanat\Data\Meta\ProjectMeta::class,
			\ErfanSanat\Data\Meta\ProductMeta::class,

			// Admin experience.
			\ErfanSanat\Admin\Dashboard::class,
			\ErfanSanat\Admin\MetaBoxes\ProjectMetaBox::class,
			\ErfanSanat\Admin\MetaBoxes\ProductMetaBox::class,
			\ErfanSanat\Admin\MetaBoxes\TermMetaBox::class,
			\ErfanSanat\Data\Tools\Integrity::class,

			// Front-end feature areas.
			\ErfanSanat\Content\Ajax::class,
			\ErfanSanat\Content\FrontPage::class,
			\ErfanSanat\Content\Projects::class,
			\ErfanSanat\Content\Single::class,
			\ErfanSanat\Content\LiveSearch::class,
			\ErfanSanat\Content\ArchiveFilters::class,
			\ErfanSanat\Content\Forms::class,
			\ErfanSanat\UI\Shortcodes::class,
			\ErfanSanat\UI\Breadcrumbs::class,

			// Commerce (no-ops when WooCommerce is inactive).
			\ErfanSanat\Commerce\WooCommerce::class,
			\ErfanSanat\Commerce\Products::class,
			\ErfanSanat\Commerce\Swatches::class,
			\ErfanSanat\Commerce\Quantity::class,
			\ErfanSanat\Commerce\Tabs::class,
			\ErfanSanat\Commerce\MiniCart::class,
			\ErfanSanat\Commerce\Related::class,
			\ErfanSanat\Commerce\Checkout::class,
			\ErfanSanat\Commerce\Catalog::class,

			// SEO & discovery.
			\ErfanSanat\Seo\Meta::class,
			\ErfanSanat\Seo\Schema::class,
			\ErfanSanat\Seo\Hreflang::class,

			// Performance hardening.
			\ErfanSanat\Performance\Optimize::class,
		);

		/**
		 * Filters the module registry.
		 *
		 * Allows a child theme or a site-specific plugin to add, remove or
		 * reorder theme modules without patching the theme.
		 *
		 * @param string[] $modules Module class names.
		 */
		return array_values( array_unique( (array) apply_filters( 'erfan_sanat/modules', $modules ) ) );
	}

	/**
	 * Instantiate and register a single module, never letting a broken module
	 * take down the whole site.
	 *
	 * @param string $class Fully qualified module class name.
	 */
	private function register_module( string $class ): void {
		if ( ! class_exists( $class ) ) {
			$this->missing[] = $class;

			return;
		}

		if ( ! is_subclass_of( $class, Module::class ) ) {
			$this->failed[ $class ] = 'does not implement ' . Module::class;

			return;
		}

		try {
			$module = $this->container->make( $class );

			if ( $module instanceof Module ) {
				$module->register();
			}
		} catch ( \Throwable $exception ) {
			$this->failed[ $class ] = $exception->getMessage();

			if ( function_exists( 'error_log' ) ) {
				error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Production diagnostics.
					sprintf( '[erfansanat] module %s failed: %s', $class, $exception->getMessage() )
				);
			}
		}
	}

	/**
	 * Developer-only diagnostics: surfaces missing or failing modules instead of
	 * silently hiding them.
	 */
	public function render_diagnostics_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$lines = array();

		foreach ( $this->missing as $class ) {
			$lines[] = sprintf( '• %s — فایل ماژول پیدا نشد.', $class );
		}

		foreach ( $this->failed as $class => $message ) {
			$lines[] = sprintf( '• %s — %s', $class, $message );
		}

		if ( ! $lines ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p><strong>%s</strong></p><p style="font-family:monospace;direction:ltr;text-align:left">%s</p></div>',
			esc_html__( 'قالب عرفان صنعت: ماژول‌های بارگذاری‌نشده', 'erfansanat' ),
			implode( '<br>', array_map( 'esc_html', $lines ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
	}

	/**
	 * Absolute filesystem path inside the theme.
	 *
	 * Uses the parent theme directory on purpose: every shipped asset lives
	 * there, even when a child theme is active.
	 *
	 * @param string $relative Path relative to the theme root.
	 */
	public function path( string $relative = '' ): string {
		return rtrim( get_template_directory(), '/\\' ) . '/' . ltrim( $relative, '/\\' );
	}

	/**
	 * Public URL of a file inside the theme.
	 *
	 * @param string $relative Path relative to the theme root.
	 */
	public function uri( string $relative = '' ): string {
		return rtrim( get_template_directory_uri(), '/\\' ) . '/' . ltrim( $relative, '/\\' );
	}

	/**
	 * Theme version (constant, filterable for deployments that inject a build id).
	 */
	public function version(): string {
		/**
		 * Filters the theme version string.
		 *
		 * @param string $version Semantic version.
		 */
		return (string) apply_filters( 'erfan_sanat/version', self::VERSION );
	}

	/**
	 * Translation domain shortcut.
	 */
	public function text_domain(): string {
		return self::TEXT_DOMAIN;
	}

	/**
	 * Cache-busting version for a shipped asset.
	 *
	 * Prefers the file mtime so browsers always fetch the freshly built
	 * stylesheet/bundle, and transparently falls back to the theme version.
	 *
	 * @param string $relative Path relative to the theme root.
	 */
	public function asset_version( string $relative ): string {
		$file = $this->path( $relative );

		$version = is_readable( $file ) ? (string) filemtime( $file ) : $this->version();

		/**
		 * Filters the cache-busting version of a theme asset.
		 *
		 * @param string $version  Resolved version.
		 * @param string $relative Asset path relative to the theme root.
		 */
		return (string) apply_filters( 'erfan_sanat/asset_version', $version, $relative );
	}
}
