<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

wp_set_current_user(1);
echo "is_user_logged_in(): " . (is_user_logged_in() ? 'YES' : 'NO') . "\n";
echo "current_user_id: " . get_current_user_id() . "\n";

// Let's check WC_Shortcode_My_Account
ob_start();
WC_Shortcode_My_Account::output([]);
$out = ob_get_clean();
echo "WC_Shortcode_My_Account length: " . strlen($out) . "\n";
echo "Has es-account-metrics: " . (str_contains($out, 'es-account-metrics') ? 'YES' : 'NO') . "\n";
echo "Has myaccount: " . (str_contains($out, 'es-myaccount-wrap') ? 'YES' : 'NO') . "\n";
echo "First 500 chars:\n" . substr(strip_tags($out), 0, 500) . "\n";
