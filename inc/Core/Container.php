<?php
/**
 * Minimal service container.
 *
 * Provides shared service instances plus constructor auto-wiring for theme
 * modules, without pulling a DI library into a WordPress theme.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

defined( 'ABSPATH' ) || exit;

/**
 * Tiny PSR-11-flavoured container.
 */
final class Container {

	/**
	 * Factories keyed by service id.
	 *
	 * @var array<string, callable>
	 */
	private array $factories = array();

	/**
	 * Resolved shared instances.
	 *
	 * @var array<string, object>
	 */
	private array $services = array();

	/**
	 * Define (or override) a service factory.
	 *
	 * @param string   $id      Service identifier, usually a class name.
	 * @param callable $factory Receives the container, returns the instance.
	 */
	public function set( string $id, callable $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->services[ $id ] );
	}

	/**
	 * Whether the container knows how to build the given id.
	 *
	 * @param string $id Service identifier.
	 */
	public function has( string $id ): bool {
		return isset( $this->services[ $id ] ) || isset( $this->factories[ $id ] ) || class_exists( $id );
	}

	/**
	 * Resolve a shared instance.
	 *
	 * @param string $id Service identifier.
	 *
	 * @throws RuntimeException When the id cannot be resolved.
	 */
	public function get( string $id ): object {
		if ( isset( $this->services[ $id ] ) ) {
			return $this->services[ $id ];
		}

		if ( isset( $this->factories[ $id ] ) ) {
			$service = ( $this->factories[ $id ] )( $this );

			if ( ! is_object( $service ) ) {
				throw new RuntimeException( sprintf( 'Factory for "%s" did not return an object.', $id ) );
			}

			$this->services[ $id ] = $service;

			return $service;
		}

		/*
		 * Fall back to auto-wiring a concrete class exactly once per request,
		 * which is the behaviour every module relies on.
		 */
		$this->services[ $id ] = $this->make( $id );

		return $this->services[ $id ];
	}

	/**
	 * Build a fresh instance, auto-wiring typed constructor parameters.
	 *
	 * @param string $class Fully qualified class name.
	 *
	 * @throws RuntimeException When a parameter cannot be satisfied.
	 */
	public function make( string $class ): object {
		if ( ! class_exists( $class ) ) {
			throw new RuntimeException( sprintf( 'Class "%s" is not autoloadable.', $class ) );
		}

		$reflection = new ReflectionClass( $class );

		if ( ! $reflection->isInstantiable() ) {
			throw new RuntimeException( sprintf( 'Class "%s" is not instantiable.', $class ) );
		}

		$constructor = $reflection->getConstructor();

		if ( null === $constructor || 0 === $constructor->getNumberOfParameters() ) {
			return $reflection->newInstance();
		}

		$arguments = array();

		foreach ( $constructor->getParameters() as $parameter ) {
			$type = $parameter->getType();

			if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
				$typeName = $type->getName();

				if ( is_a( $typeName, self::class, true ) ) {
					$arguments[] = $this;
					continue;
				}

				if ( class_exists( $typeName ) ) {
					$arguments[] = $this->get( $typeName );
					continue;
				}
			}

			if ( $parameter->isDefaultValueAvailable() ) {
				$arguments[] = $parameter->getDefaultValue();
				continue;
			}

			if ( $type instanceof ReflectionNamedType && $type->allowsNull() ) {
				$arguments[] = null;
				continue;
			}

			throw new RuntimeException(
				sprintf( 'Cannot auto-wire parameter $%s of %s.', $parameter->getName(), $class )
			);
		}

		return $reflection->newInstanceArgs( $arguments );
	}
}
