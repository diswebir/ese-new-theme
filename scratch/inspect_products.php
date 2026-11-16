<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$prods = [14645, 14625, 14147, 17422];
foreach ($prods as $id) {
    $p = wc_get_product($id);
    if (!$p) continue;
    echo "=== Product {$id}: {$p->get_name()} ===\n";
    echo "Type: " . $p->get_type() . "\n";
    echo "Price: " . $p->get_price() . "\n";
    echo "Short Desc: " . substr(strip_tags($p->get_short_description()), 0, 80) . "\n";
    echo "Gallery Image IDs: " . implode(',', $p->get_gallery_image_ids()) . "\n";
    
    $features = get_post_meta($id, 'product-feature', true);
    if ($features) {
        $dec = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($features);
        echo "Features count: " . (is_array($dec) ? count($dec) : 'raw') . "\n";
    }
    
    $specs = get_post_meta($id, 'product-feature2_copy', true);
    if ($specs) {
        $dec = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($specs);
        echo "Specs count: " . (is_array($dec) ? count($dec) : 'raw') . "\n";
    }

    $faqs = get_post_meta($id, 'faq', true);
    if ($faqs) {
        $dec = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($faqs);
        echo "FAQs count: " . (is_array($dec) ? count($dec) : 'raw') . "\n";
    }
    
    $catalog = get_post_meta($id, 'product-catalog-file', true);
    if ($catalog) echo "Catalog: " . $catalog . "\n";
    echo "\n";
}
