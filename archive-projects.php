<?php
/**
 * Projects archive + city / type — mirror skins.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Ux::useLiveProjects()) {
    ErfanSanatPro\Core\Ux::printProjectsArchive();
} elseif (!ErfanSanatPro\Core\Storefront::printCurrent()) {
    ErfanSanatPro\Core\Storefront::printMain('projects');
}

if (esp_bool('projects.map', false)) {
    ErfanSanatPro\Core\Ux::instance()->printProjectMap();
}

get_footer();
