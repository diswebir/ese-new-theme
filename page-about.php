<?php
/**
 * Automatic template for the "about" page slug.
 *
 * Delegates to page-templates/page-about.php so /about/ always uses
 * the modular About layout even if no custom page template is assigned.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

require get_theme_file_path('page-templates/page-about.php');
