<?php
/**
 * Fallback template (classic hierarchy).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

ErfanSanatPro\Core\Storefront::printBody();

get_footer();
