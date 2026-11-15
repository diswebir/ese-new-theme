<?php
/**
 * Erfan Sanat Pro — classic theme bootstrap loader.
 *
 * This file registers the PSR-4 autoloader, defines theme constants and boots
 * the theme modules in a deterministic order. It must stay free of business
 * logic: every feature lives in its own class under `inc/`.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme;

use ErfanSanat\Theme\Contracts\Bootable;

defined('ABSPATH') || exit;

/**
 * Theme bootstrap: constants, PSR-4 autoloader and module runtime.
 */
final class Bootstrap {

	/**
	 * Root namespace mapped onto the `inc/` directory.
	 */
	private const NAMESPACE_PREFIX = 'ErfanSanat\\Theme\\';

	/**
	 * Singleton instance.
	 */
	private static ?self $instance = null;

	/**
	 * Guards against booting the module stack twice.
	 */
	private bool $booted = false;

	/**
	 * Instantiated, booted modules keyed by class name.
	 *
	 * @var array<class-string<Bootable>, Bootable>
	 */
	private array $modules = array();

	/**
	 * Private constructor — use {@see Bootstrap::instance()}.
	 */
	private function __construct() {}

	/**
	 * Retrieve the shared bootstrap instance.
	 */
	public static function instance(): self {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Boot the theme: define constants, register the autoloader, run modules.
	 */
	public function boot(): void {
		if ($this->booted) {
			return;
		}

		$this->booted = true;

		$this->define_constants();
		$this->register_autoloader();
		$this->boot_modules();

		/**
		 * Fires once every theme module has registered its hooks.
		 *
		 * @param Bootstrap $bootstrap The theme bootstrap instance.
		 */
		do_action('erfansanat_pro/loaded', $this);
	}

	/**
	 * Resolve a module instance by class name.
	 *
	 * @template T of Bootable
	 * @param class-string<T> $class Module class name.
	 * @return T|null
	 */
	public function module(string $class): ?object {
		/** @var T|null $module */
		$module = $this->modules[ $class ] ?? null;

		return $module instanceof Bootable ? $module : null;
	}

	/**
	 * Absolute path to the theme root, with trailing slash.
	 */
	public static function dir(): string {
		return ERFANSANAT_PRO_DIR;
	}

	/**
	 * Public URL of the theme root, with trailing slash.
	 */
	public static function uri(): string {
		return ERFANSANAT_PRO_URI;
	}

	/**
	 * Theme version, used for asset cache busting.
	 */
	public static function version(): string {
		return ERFANSANAT_PRO_VERSION;
	}

	/**
	 * Define the theme constants, without overwriting host definitions.
	 */
	private function define_constants(): void {
		$constants = array(
			'ERFANSANAT_PRO_VERSION'    => '1.0.0',
			'ERFANSANAT_PRO_TEXTDOMAIN' => 'erfansanat-pro',
			'ERFANSANAT_PRO_DIR'        => trailingslashit(get_template_directory()),
			'ERFANSANAT_PRO_URI'        => trailingslashit(get_template_directory_uri()),
			'ERFANSANAT_PRO_FILE'       => dirname(__DIR__) . '/functions.php',
		);

		foreach ($constants as $name => $value) {
			if (! defined($name)) {
				define($name, $value);
			}
		}
	}

	/**
	 * Register the PSR-4 style autoloader for `ErfanSanat\Theme\*` classes.
	 *
	 * `ErfanSanat\Theme\Core\Assets` resolves to `inc/Core/Assets.php`.
	 */
	private function register_autoloader(): void {
		spl_autoload_register(
			static function (string $class_name): void {
				if (! str_starts_with($class_name, self::NAMESPACE_PREFIX)) {
					return;
				}

				$relative = substr($class_name, strlen(self::NAMESPACE_PREFIX));
				$relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
				$path     = ERFANSANAT_PRO_DIR . 'inc' . DIRECTORY_SEPARATOR . $relative . '.php';

				if (is_readable($path)) {
					require_once $path;
				}
			}
		);
	}

	/**
	 * Instantiate and boot every registered module.
	 *
	 * @throws \LogicException When a registered module does not implement Bootable.
	 */
	private function boot_modules(): void {
		foreach ($this->module_classes() as $class_name) {
			$module = new $class_name();

			if (! $module instanceof Bootable) {
				throw new \LogicException(
					sprintf(
						/* translators: %s: theme module class name. */
						esc_html__('ماژول %s باید اینترفیس Bootable را پیاده‌سازی کند.', 'erfansanat-pro'),
						esc_html($class_name)
					)
				);
			}

			$this->modules[ $class_name ] = $module;
			$module->boot();
		}
	}

	/**
	 * Ordered list of theme modules.
	 *
	 * Registration order is the hook order: setup and assets first, then data
	 * structures, then the admin field layer.
	 *
	 * @return array<int, class-string<Bootable>>
	 */
	private function module_classes(): array {
		return array(
			Core\Setup::class,
			Admin\Settings::class,
			Search\Catalog::class,
			Woo\ProductContent::class,
			Woo\Purchasing::class,
			Core\Assets::class,
			Core\Optimizer::class,
			Core\HreflangManager::class,
			Core\ViewCounter::class,
			CPT\ProjectsCPT::class,
			CPT\ProjectMetaBoxes::class,
			CPT\ProductMetaBoxes::class,
			CPT\TermMetaBoxes::class,
			Meta\SharedMetaBoxes::class,
			Meta\AjaxSearch::class,
		);
	}
}
