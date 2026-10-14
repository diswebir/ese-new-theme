<?php
/**
 * Contract implemented by every bootable theme module.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Contracts;

defined('ABSPATH') || exit;

/**
 * A module is a self-contained theme feature that registers its own hooks.
 */
interface Bootable {

	/**
	 * Register the module hooks. Called once per request by the bootstrap.
	 */
	public function boot(): void;
}
