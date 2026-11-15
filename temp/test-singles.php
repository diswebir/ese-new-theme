<?php
/**
 * Test rendering single project and single post with global $wp_query.
 */

$_SERVER['SERVER_NAME'] = 'ese-new-theme.test';
$_SERVER['HTTP_HOST']   = 'ese-new-theme.test';
$_SERVER['REQUEST_URI'] = '/';

define('WP_USE_THEMES', false);
require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "- Testing Single Project with global \$wp_query... ";
$GLOBALS['wp_query'] = new WP_Query(['post_type' => 'projects', 'posts_per_page' => 1]);
ob_start();
require get_template_directory() . '/single-projects.php';
$html = ob_get_clean();
echo "Rendered " . strlen($html) . " bytes\n";

echo "- Testing Single Blog Post with global \$wp_query... ";
$GLOBALS['wp_query'] = new WP_Query(['post_type' => 'post', 'posts_per_page' => 1]);
ob_start();
require get_template_directory() . '/single.php';
$html2 = ob_get_clean();
echo "Rendered " . strlen($html2) . " bytes\n";
