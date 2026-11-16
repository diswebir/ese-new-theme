<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$post = get_post(14921);
if ($post) {
    echo "ID: " . $post->ID . "\n";
    echo "Title: " . $post->post_title . "\n";
    echo "Post Name: " . $post->post_name . "\n";
    echo "Post Type: " . $post->post_type . "\n";
    echo "Post Content (raw):\n" . $post->post_content . "\n";
} else {
    echo "Post 14921 not found.\n";
}
