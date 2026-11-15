<?php
/**
 * Projects archive — static-mirror skin.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();
ErfanSanatPro\Core\Storefront::printMain('projects');
get_footer();
