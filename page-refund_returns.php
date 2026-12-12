<?php
/**
 * Automatic template for the "refund_returns" page slug (Warranty & Returns).
 *
 * Delegates to page-templates/page-warranty.php so /refund_returns/ always uses
 * the dedicated Warranty & After-Sales layout even if legacy DB metadata points
 * to a deprecated template path.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

require get_theme_file_path('page-templates/page-warranty.php');
