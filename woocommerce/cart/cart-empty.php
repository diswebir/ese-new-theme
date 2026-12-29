<?php
/**
 * Empty cart page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-empty.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_cart');

$shopPageId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
$shopUrl     = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : (function_exists('home_url') ? home_url('/shop/') : '/shop/');
$redirectUrl = apply_filters('woocommerce_return_to_shop_redirect', $shopUrl);
$buttonText  = apply_filters('woocommerce_return_to_shop_text', __('مشاهده محصولات و فروشگاه', 'erfansanat'));
$themeButtonClass = function_exists('wc_wp_theme_get_element_class_name') ? wc_wp_theme_get_element_class_name('button') : '';
?>

<div class="woocommerce mx-auto max-w-4xl px-5 py-16 lg:py-24 text-center">
    <div class="rounded-3xl border border-slate-200/90 bg-white p-8 sm:p-12 shadow-xs space-y-6">
        <div class="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-emerald-50 text-emerald-700">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
        </div>

        <div class="space-y-2">
            <h2 class="text-xl font-black text-slate-900 sm:text-2xl">
                <?php esc_html_e('سبد خرید شما در حال حاضر خالی است', 'erfansanat'); ?>

            </h2>
            <p class="text-xs text-slate-500 max-w-md mx-auto leading-6">
                <?php esc_html_e('شما می‌توانید محصولات مورد نظر خود را از فروشگاه یا کاتالوگ محصولات انتخاب کرده و به سبد خرید اضافه نمایید.', 'erfansanat'); ?>

            </p>
        </div>

        <?php do_action('woocommerce_cart_is_empty'); ?>

        <?php if ($shopPageId > 0 || !function_exists('wc_get_page_id')) : ?>
            <div class="pt-2">
                <a href="<?php echo esc_url($redirectUrl); ?>" class="button wc-backward<?php echo esc_attr($themeButtonClass ? ' ' . $themeButtonClass : ''); ?> inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800">
                    <span><?php echo esc_html($buttonText); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php do_action('woocommerce_after_cart'); ?>
