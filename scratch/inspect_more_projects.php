<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$projs = get_posts(['post_type' => 'projects', 'posts_per_page' => 10]);
foreach ($projs as $pr) {
    echo "--- Project {$pr->ID}: {$pr->post_title} ---\n";
    $info = get_post_meta($pr->ID, 'info-project', true);
    if (!empty($info)) echo "  info-project: " . substr(print_r($info, true), 0, 100) . "\n";
    $video = get_post_meta($pr->ID, 'project_video', true) ?: get_post_meta($pr->ID, 'video_embed', true);
    if (!empty($video)) echo "  video: {$video}\n";
    $finish = get_post_meta($pr->ID, 'finish-pro-time', true);
    if (!empty($finish)) echo "  finish: {$finish}\n";
    $used = get_post_meta($pr->ID, 'mortabet_mahsole_2', true);
    if (!empty($used)) echo "  used prods: " . substr(print_r($used, true), 0, 100) . "\n";
}
