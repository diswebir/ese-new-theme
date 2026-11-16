<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "woocommerce_myaccount_page_id: " . get_option('woocommerce_myaccount_page_id') . "\n";
echo "Permalink: " . get_permalink(get_option('woocommerce_myaccount_page_id')) . "\n";
