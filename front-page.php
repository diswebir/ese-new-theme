<?php
/**
 * Front page — static-mirror homepage skin.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();
ErfanSanatPro\Core\Storefront::printMain('home');
get_footer();
