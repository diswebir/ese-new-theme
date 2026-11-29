<?php
/**
 * Automatic template for the "faq" page slug.
 *
 * Delegates to page-templates/page-faq.php so /faq/ always uses
 * the modular FAQ layout even if no custom page template is assigned
 * or legacy DB metadata points to a deprecated template path.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

require get_theme_file_path('page-templates/page-faq.php');
