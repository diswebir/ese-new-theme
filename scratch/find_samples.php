<?php
$wpLoad = dirname(__DIR__, 4) . '/wp-load.php';
if (!file_exists($wpLoad)) {
    // Current dir is c:\laragon\www\ese-new-theme\wp-content\themes\ese-new-theme
    $wpLoad = __DIR__ . '/../../../../wp-load.php';
}
if (file_exists($wpLoad)) {
    require_once $wpLoad;
    echo "=== Sample Products ===\n";
    $prods = get_posts(['post_type' => 'product', 'posts_per_page' => 5]);
    foreach ($prods as $p) {
        echo $p->ID . ' : ' . $p->post_title . ' -> ' . get_permalink($p->ID) . "\n";
    }

    echo "\n=== Sample Projects ===\n";
    $projs = get_posts(['post_type' => 'projects', 'posts_per_page' => 5]);
    foreach ($projs as $pr) {
        echo $pr->ID . ' : ' . $pr->post_title . ' -> ' . get_permalink($pr->ID) . "\n";
    }
} else {
    echo "wp-load.php not found at {$wpLoad}\n";
}
