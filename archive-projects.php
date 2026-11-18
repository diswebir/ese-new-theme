<?php
/**
 * Projects archive + city / type — mirror skins, live loop when no fragment.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Ux::useLiveProjects()) {
    ErfanSanatPro\Core\Ux::printProjectsArchive();
} elseif (is_tax(['project_type', 'city'])) {
    if (!ErfanSanatPro\Core\Storefront::printCurrent()) {
        ErfanSanatPro\Core\Ux::printProjectsArchive();
    }
} elseif (!ErfanSanatPro\Core\Storefront::printCurrent()) {
    if (!ErfanSanatPro\Core\Storefront::printMain('projects')) {
        ErfanSanatPro\Core\Ux::printProjectsArchive();
    }
}

if (esp_bool('projects.map', false)) {
    ErfanSanatPro\Core\Ux::instance()->printProjectMap();
}

get_footer();
