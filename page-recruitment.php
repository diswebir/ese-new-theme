<?php
/**
 * Automatic template for the "recruitment" page slug.
 *
 * Delegates to page-templates/page-recruitment.php so /recruitment/ always uses
 * the modular Recruitment layout even if no custom page template is assigned
 * or legacy DB metadata points to a deprecated template path (e.g. page-templates/recruitment.php).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

require get_theme_file_path('page-templates/page-recruitment.php');
