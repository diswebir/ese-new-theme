<?php
/**
 * Minimal, deterministic service container.
 *
 * The theme deliberately ships without Composer's DI container: this class
 * keeps bootstrapping explicit, debuggable and side-effect free while still
 * supporting lazy factories, shared singletons and constructor injection for
 * the handful of services that need it.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

use ErfanSanatPro\Contracts\Bootable;

defined( 'ABSPATH' ) || exit;

/**
 * Registers, resolves and boots theme services.
 */
final class Container {

	/**
	 * Resolved shared services.
	 *
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Registration order of resolved services, used for booting.
	 *
	 * @var list<string>
	 */
	private array $order = array();

	/**
	 * Lazy factories keyed by service id.
	 *
	 * @var array<string, callable(self): mixed>
	 */
	private array $factories = array();

	/**
	 * Register a lazy factory for a service id.
	 *
	 * Registering an id twice is a programming error; the first registration
	 * wins and a `_doing_it_wrong()` notice is raised in debug environments.
	 *
	 * @param string                  $id      Unique service id.
	 * @param callable(self): mixed $factory Factory receiving the container.
	 */
	public function set( string $id, callable $factory ): void {
		if ( isset( $this->factories[ $id ] ) ) {
			if ( function_exists( '_doing_it_wrong' ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				_doing_it_wrong(
					esc_html( __METHOD__ ),
					esc_html( sprintf( 'Service "%s" is already registered in the theme container.', $id ) ),
					'1.0.0'
				);
			}

			return;
		}

		$this->factories[ $id ] = $factory;
	}

	/**
	 * Resolve a service, instantiating it once and caching the instance.
	 *
	 * @param string $id Service id.
	 *
	 * @throws \RuntimeException When the service was never registered while debugging.
	 */
	public function get( string $id ): mixed {
		if ( array_key_exists( $id, $this->instances ) ) {
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->factories[ $id ] ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				throw new \RuntimeException(
					sprintf( 'Theme service "%s" is not registered in the container.', esc_html( $id ) )
				);
			}

			return null;
		}

		$instance = ( $this->factories[ $id ] )( $this );

		$this->instances[ $id ] = $instance;
		$this->order[]          = $id;

		return $instance;
	}

	/**
	 * Whether a service id has been registered (resolved or not).
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] ) || array_key_exists( $id, $this->instances );
	}

	/**
	 * Bind an existing instance directly (useful in unit tests and child themes).
	 *
	 * @param string $id       Service id.
	 * @param mixed  $instance Already built service.
	 */
	public function instance( string $id, mixed $instance ): void {
		$this->instances[ $id ] = $instance;
		$this->order[]          = $id;
	}

	/**
	 * Register every service collecting the one that implements `Bootable`.
	 *
	 * Factories are executed in registration order so that dependencies are
	 * resolved predictably before any hook runs.
	 *
	 * @param list<string> $ids Service ids, in registration order.
	 *
	 * @return list<Bootable> Services that expose lifecycle methods.
	 */
	public function register_many( array $ids ): array {
		$bootables = array();

		foreach ( $ids as $id ) {
			$service = $this->get( $id );

			if ( $service instanceof Bootable ) {
				$service->register();
				$bootables[] = $service;
			}
		}

		return $bootables;
	}

	/**
	 * Call `boot()` on every bootable service, in registration order.
	 *
	 * This runs once on `init`, after every service has registered its hooks.
	 */
	public function boot( ?array $bootables = null ): void {
		$services = $bootables;

		if ( null === $services ) {
			$services = array();

			foreach ( $this->order as $id ) {
				$instance = $this->instances[ $id ];

				if ( $instance instanceof Bootable ) {
					$services[] = $instance;
				}
			}
		}

		foreach ( $services as $service ) {
			$service->boot();
		}
	}

	/**
	 * Ids of every resolved service (debug / `wp theme-status` style tooling).
	 *
	 * @return list<string>
	 */
	public function resolved_ids(): array {
		return $this->order;
	}
}
