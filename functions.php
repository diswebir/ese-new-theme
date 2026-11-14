<?php
/**
 * Theme bootstrap.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/Bootstrap.php';

\ErfanSanat\Theme\Bootstrap::boot();
