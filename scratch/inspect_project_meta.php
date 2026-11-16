<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$meta = get_post_meta(19482);
echo "=== Project 19482 Meta Keys ===\n";
foreach ($meta as $k => $v) {
    if (str_starts_with($k, '_edit') || str_starts_with($k, '_enclose')) continue;
    echo "{$k} => " . substr(print_r($v[0], true), 0, 100) . "\n";
}

$taxs = get_object_taxonomies('projects');
echo "\n=== Project Taxonomies ===\n";
print_r($taxs);
foreach ($taxs as $t) {
    $terms = get_the_terms(19482, $t);
    echo "Tax {$t}: ";
    if (!empty($terms) && !is_wp_error($terms)) {
        foreach ($terms as $term) echo $term->name . ' (ID: ' . $term->term_id . '), ';
    }
    echo "\n";
}
