<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

wp_set_current_user(7);
echo "is_user_logged_in(): " . (is_user_logged_in() ? 'YES' : 'NO') . "\n";
echo "current_user: " . wp_get_current_user()->display_name . "\n";

ob_start();
echo do_shortcode('[woocommerce_my_account]');
$out = ob_get_clean();

echo "Shortcode output length: " . strlen($out) . "\n";
echo "Has es-account-metrics: " . (str_contains($out, 'es-account-metrics') ? 'YES' : 'NO') . "\n";
echo "Has es-myaccount-wrap: " . (str_contains($out, 'es-myaccount-wrap') ? 'YES' : 'NO') . "\n";
echo "Has support phone: " . (str_contains($out, 'myaccount_support_phone') || str_contains($out, 'پشتیبانی') ? 'YES' : 'NO') . "\n";
echo "First 1500 chars of strip_tags output:\n" . substr(strip_tags($out), 0, 1500) . "\n";
