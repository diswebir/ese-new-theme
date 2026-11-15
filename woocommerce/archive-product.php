<?php
/**
 * Shop archive — static-mirror catalog skin.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();
ErfanSanatPro\Core\Storefront::printMain('shop');
get_footer();
