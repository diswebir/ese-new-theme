<?php
/**
 * Single product — live CPT via Singular; Woo loop is fallback.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (!ErfanSanatPro\Core\Storefront::printCurrent()) {
    while (have_posts()) {
        the_post();
        wc_get_template_part('content', 'single-product');
    }
}

get_footer();
