<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('WC') || !isset($checkout)) {
    return;
}

do_action('woocommerce_before_checkout_form', $checkout);

// If checkout registration is disabled and not logged in, the user cannot checkout.
if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.', 'woocommerce')));
    return;
}
?>

<div class="woocommerce mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">

    <!-- Step Bar -->
    <div class="mb-8 flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5 lg:flex-row lg:items-center">
        <div class="space-y-1">
            <div class="text-xs font-bold text-emerald-700"><?php esc_html_e('تسویه‌حساب نهایی و ثبت سفارش کارخانه', 'erfansanat'); ?></div>
            <p class="text-xs text-slate-600"><?php esc_html_e('لطفاً مشخصات تحویل‌گیرنده و نشانی دقیق پروژه را وارد فرمایید:', 'erfansanat'); ?></p>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold text-slate-500">
            <span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-black">✓</span>
            <span><?php esc_html_e('درگاه‌های شاپرک فعال و امن', 'erfansanat'); ?></span>
        </div>
    </div>

    <form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url(function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/')); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__('Checkout', 'woocommerce'); ?>">

        <div class="grid items-start gap-8 lg:grid-cols-12">

            <!-- Customer Details: Billing & Shipping (Col 7) -->
            <div class="space-y-6 lg:col-span-7">
                <?php if ($checkout->get_checkout_fields()) : ?>

                    <?php do_action('woocommerce_checkout_before_customer_details'); ?>

                    <div class="space-y-6" id="customer_details">
                        <!-- Billing Fields -->
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3 mb-5 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                <span><?php esc_html_e('۱. مشخصات خریدار و صورت‌حساب', 'erfansanat'); ?></span>
                            </h2>
                            <?php do_action('woocommerce_checkout_billing'); ?>
                        </div>

                        <!-- Shipping Fields -->
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3 mb-5 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><rect width="16" height="13" x="2" y="5" rx="2"></rect><path d="M18 9h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2h-2"></path><circle cx="6" cy="18" r="2"></circle><circle cx="16" cy="18" r="2"></circle></svg>
                                <span><?php esc_html_e('۲. مشخصات تحویل‌گیرنده و نشانی پروژه', 'erfansanat'); ?></span>
                            </h2>
                            <?php do_action('woocommerce_checkout_shipping'); ?>
                        </div>
                    </div>

                    <?php do_action('woocommerce_checkout_after_customer_details'); ?>

                <?php endif; ?>
            </div>

            <!-- Order Review & Payment Gateways (Col 5) -->
            <div class="space-y-6 lg:col-span-5">
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs space-y-5">
                    <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>

                    <h2 id="order_review_heading" class="text-base font-black text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <span><?php esc_html_e('مرور اقلام سفارش و مبالغ', 'erfansanat'); ?></span>
                    </h2>

                    <?php do_action('woocommerce_checkout_before_order_review'); ?>

                    <div id="order_review" class="woocommerce-checkout-review-order">
                        <?php do_action('woocommerce_checkout_order_review'); ?>
                    </div>

                    <?php do_action('woocommerce_checkout_after_order_review'); ?>
                </div>

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 text-xs leading-6 text-emerald-950">
                    <span class="font-extrabold block mb-1"><?php esc_html_e('ضمانت رسمی تحویل سالم کالا:', 'erfansanat'); ?></span>
                    <?php esc_html_e('کلیه محموله‌های ارسالی کارخانه تحت پوشش بیمه کامل باربری بوده و همراه با ۲۴ ماه گارانتی تعویض ارسال می‌شوند.', 'erfansanat'); ?>

                </div>
            </div>

        </div>

    </form>

</div>

<?php do_action('woocommerce_after_checkout_form', $checkout); ?>
