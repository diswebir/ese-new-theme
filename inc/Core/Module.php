<?php
/**
 * Module contract.
 *
 * Every feature area of the theme is a module: a small, single-responsibility
 * class that hooks itself into WordPress during register(). Modules are booted
 * by Core\Theme in a deterministic order.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Core;

defined( 'ABSPATH' ) || exit;

/**
 * A self-registering theme feature.
 */
interface Module {

	/**
	 * Attach the module's hooks. Called once during theme boot.
	 */
	public function register(): void;
}
