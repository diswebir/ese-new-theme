<?php
/**
 * Bootable contract.
 *
 * Every service in the theme kernel implements this interface so that the
 * bootstrap can load, register and boot them in a deterministic order.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * A service that can register WordPress hooks and later boot its runtime.
 *
 * `register()` runs on `after_setup_theme` (priority 0) and must only add
 * hooks, filters and registration callbacks — never output or heavy queries.
 * `boot()` runs on `init` (priority 0) once every service is registered.
 */
interface Bootable {

	/**
	 * The unique service id used by the container, e.g. `post-types.projects`.
	 */
	public function id(): string;

	/**
	 * Register hooks, filters and the callbacks of this service.
	 */
	public function register(): void;

	/**
	 * Run the service logic after every other service has registered.
	 *
	 * Implementations may keep this empty when registration is enough.
	 */
	public function boot(): void;
}
