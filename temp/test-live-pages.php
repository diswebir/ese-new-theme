<?php
/**
 * Test rendering of various live WordPress page types.
 */

$_SERVER['SERVER_NAME'] = 'ese-new-theme.test';
$_SERVER['HTTP_HOST']   = 'ese-new-theme.test';
$_SERVER['REQUEST_URI'] = '/';

define('WP_USE_THEMES', false);
require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "=========================================================\n";
echo "=== LIVE WORDPRESS PAGES RENDERING AUDIT              ===\n";
echo "=========================================================\n\n";

$pagesToTest = [
    'Single Product' => [
        'type' => 'product',
        'query' => ['post_type' => 'product', 'posts_per_page' => 1, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/woocommerce/single-product.php',
    ],
    'Shop Archive' => [
        'type' => 'archive-product',
        'query' => ['post_type' => 'product', 'posts_per_page' => 12, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/woocommerce/archive-product.php',
    ],
    'Single Project' => [
        'type' => 'projects',
        'query' => ['post_type' => 'projects', 'posts_per_page' => 1, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/single-projects.php',
    ],
    'Projects Archive' => [
        'type' => 'archive-projects',
        'query' => ['post_type' => 'projects', 'posts_per_page' => 12, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/archive-projects.php',
    ],
    'Single Blog Post' => [
        'type' => 'post',
        'query' => ['post_type' => 'post', 'posts_per_page' => 1, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/single.php',
    ],
    'Blog Index' => [
        'type' => 'home',
        'query' => ['post_type' => 'post', 'posts_per_page' => 10, 'post_status' => 'publish'],
        'template' => get_template_directory() . '/home.php',
    ],
    'Contact Page Template' => [
        'type' => 'page',
        'query' => ['pagename' => 'contact-us'],
        'template' => get_template_directory() . '/page-templates/page-contact.php',
    ],
    'About Page Template' => [
        'type' => 'page',
        'query' => ['pagename' => 'about-us'],
        'template' => get_template_directory() . '/page-templates/page-about.php',
    ],
    'Recruitment Page Template' => [
        'type' => 'page',
        'query' => ['pagename' => 'recruitment'],
        'template' => get_template_directory() . '/page-templates/page-recruitment.php',
    ],
];

$allPassed = true;

foreach ($pagesToTest as $name => $cfg) {
    echo "- Testing [{$name}]... ";

    $query = new WP_Query($cfg['query']);
    if ($query->have_posts()) {
        $query->the_post();
    }

    ob_start();
    try {
        if (file_exists($cfg['template'])) {
            require $cfg['template'];
        } else {
            throw new Exception("Template file not found: " . $cfg['template']);
        }
        $output = ob_get_clean();

        if (str_contains($output, 'Fatal error') || str_contains($output, 'Parse error')) {
            echo "FAILED (Fatal error detected)\n";
            $allPassed = false;
        } elseif (strlen($output) < 500) {
            echo "WARNING (Output length: " . strlen($output) . " bytes)\n";
        } else {
            echo "OK (" . strlen($output) . " bytes rendered)\n";
        }
    } catch (Throwable $e) {
        ob_end_clean();
        echo "FAILED: " . $e->getMessage() . "\n";
        $allPassed = false;
    }

    wp_reset_postdata();
}

echo "\n=========================================================\n";
if ($allPassed) {
    echo "=== ALL LIVE PAGES RENDERED CLEANLY (ZERO FATAL ERRORS) ===\n";
    echo "=========================================================\n";
    exit(0);
} else {
    echo "=== SOME PAGES ENCOUNTERED ERRORS! ===\n";
    echo "=========================================================\n";
    exit(1);
}
