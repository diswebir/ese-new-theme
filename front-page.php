<?php
/**
 * Front Page Template with Dynamic SectionManager.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

echo '<main id="main-content" tabindex="-1" class="block">';
\ErfanSanat\Theme\Admin\SectionManager::renderAllActive('home');
echo '</main>';

get_footer();
