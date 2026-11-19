<?php
/**
 * Generic archive (categories, tags, dates).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if (is_post_type_archive('projects') || is_tax(['project_type', 'city'])) {
    require __DIR__ . '/archive-projects.php';
    return;
}

get_header();

if (ErfanSanatPro\Core\Ux::useLiveBlog()) {
    ErfanSanatPro\Core\Ux::printBlogArchive();
} else {
    ErfanSanatPro\Core\Storefront::printBody();
}

get_footer();
