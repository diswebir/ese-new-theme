<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

// Log in as user ID 1
wp_set_current_user(1);

ob_start();
echo do_shortcode('[woocommerce_my_account]');
$output = ob_get_clean();

echo "Logged in output length: " . strlen($output) . "\n";
echo "Has dashboard overview: " . (str_contains($output, 'es-account-metrics') ? 'YES' : 'NO') . "\n";
echo "Has quick actions: " . (str_contains($output, 'es-account-actions') ? 'YES' : 'NO') . "\n";
echo "Has customer sidebar: " . (str_contains($output, 'woocommerce-MyAccount-navigation') ? 'YES' : 'NO') . "\n";
echo "Preview (first 1000 chars):\n";
echo substr(strip_tags($output), 0, 1000) . "\n";
