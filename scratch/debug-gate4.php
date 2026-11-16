<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

wp_set_current_user(7);
ob_start();
echo do_shortcode('[woocommerce_my_account]');
$userHtml = ob_get_clean();

echo "has خوش آمدید: " . (str_contains($userHtml, 'خوش آمدید') ? 'YES' : 'NO') . "\n";
echo "has es-account-metrics: " . (str_contains($userHtml, 'es-account-metrics') ? 'YES' : 'NO') . "\n";
echo "has پیشخوان کاربری: " . (str_contains($userHtml, 'پیشخوان کاربری') ? 'YES' : 'NO') . "\n";
echo "has سفارش‌های من: " . (str_contains($userHtml, 'سفارش‌های من') ? 'YES' : 'NO') . "\n";
