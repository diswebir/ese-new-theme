<?php
/**
 * Blog index — static-mirror skin, or live loop when opted in.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Ux::useLiveBlog()) {
    ErfanSanatPro\Core\Ux::printBlogArchive();
} elseif (!ErfanSanatPro\Core\Storefront::printCurrent()) {
    ErfanSanatPro\Core\Storefront::printMain('blog');
}

get_footer();
