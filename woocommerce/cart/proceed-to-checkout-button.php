<?php
/**
 * Proceed to checkout button
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/proceed-to-checkout-button.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;

$cartState = function_exists('es_cart_inquiry_state') ? es_cart_inquiry_state() : 'sale';
$checkoutCta = $cartState === 'inquiry' ? 'ثبت درخواست پیش‌فاکتور' : ($cartState === 'mixed' ? 'ادامه و ثبت درخواست' : 'ثبت اطلاعات و ادامه تسویه‌حساب');
$wcButtonClass = function_exists('wc_wp_theme_get_element_class_name')
    ? wc_wp_theme_get_element_class_name('button')
    : '';
?>
<a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="checkout-button button alt wc-forward<?php echo esc_attr($wcButtonClass ? ' ' . $wcButtonClass : ''); ?> group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
    <span><?php echo esc_html($checkoutCta); ?></span>
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 transition-transform group-hover:-translate-x-1" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
</a>
