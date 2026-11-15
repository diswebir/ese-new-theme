<?php
/**
 * Front Page Template with Dynamic SectionManager.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

\ErfanSanat\Theme\Admin\SectionManager::renderAllActive('home');

get_footer();
