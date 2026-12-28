<?php
/**
 * Cart totals
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-totals.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined('ABSPATH') || exit;

$cartState = function_exists('es_cart_inquiry_state') ? es_cart_inquiry_state() : 'sale';
$hasCalcShipping = (WC()->customer && method_exists(WC()->customer, 'has_calculated_shipping') && WC()->customer->has_calculated_shipping())
    ? 'calculated_shipping'
    : '';
?>
<div class="cart_totals <?php echo esc_attr($hasCalcShipping); ?> rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs space-y-4">

    <?php do_action('woocommerce_before_cart_totals'); ?>

    <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3">
        <?php esc_html_e('خلاصه صورت‌حساب', 'erfansanat'); ?>
    </h2>

    <table cellspacing="0" class="shop_table shop_table_responsive w-full text-xs">

        <tr class="cart-subtotal">
            <th><?php esc_html_e('مجموع خرید:', 'erfansanat'); ?></th>
            <td data-title="<?php esc_attr_e('مجموع خرید', 'erfansanat'); ?>"><?php wc_cart_totals_subtotal_html(); ?></td>
        </tr>

        <?php foreach (WC()->cart->get_coupons() as $code => $coupon) : ?>
            <tr class="cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>">
                <th><?php wc_cart_totals_coupon_label($coupon); ?></th>
                <td data-title="<?php echo esc_attr(wc_cart_totals_coupon_label($coupon, false)); ?>"><?php wc_cart_totals_coupon_html($coupon); ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()) : ?>

            <?php do_action('woocommerce_cart_totals_before_shipping'); ?>

            <?php wc_cart_totals_shipping_html(); ?>

            <?php do_action('woocommerce_cart_totals_after_shipping'); ?>

        <?php elseif (WC()->cart->needs_shipping() && 'yes' === get_option('woocommerce_enable_shipping_calc')) : ?>

            <tr class="shipping">
                <th><?php esc_html_e('حمل‌ونقل:', 'erfansanat'); ?></th>
                <td data-title="<?php esc_attr_e('حمل‌ونقل', 'erfansanat'); ?>"><?php woocommerce_shipping_calculator(); ?></td>
            </tr>

        <?php endif; ?>

        <?php foreach (WC()->cart->get_fees() as $fee) : ?>
            <tr class="fee">
                <th><?php echo esc_html($fee->name); ?></th>
                <td data-title="<?php echo esc_attr($fee->name); ?>"><?php wc_cart_totals_fee_html($fee); ?></td>
            </tr>
        <?php endforeach; ?>

        <?php
        if (wc_tax_enabled() && !WC()->cart->display_prices_including_tax()) {
            $taxable_address = WC()->customer->get_taxable_address();
            $estimated_text  = '';

            if (WC()->customer->is_customer_outside_base() && !WC()->customer->has_calculated_shipping()) {
                /* translators: %s location. */
                $estimated_text = sprintf(
                    ' <small>' . esc_html__('(تخمین برای %s)', 'erfansanat') . '</small>',
                    esc_html(WC()->countries->estimated_for_prefix($taxable_address[0]) . (WC()->countries->countries[$taxable_address[0]] ?? ''))
                );
            }

            if ('itemized' === get_option('woocommerce_tax_total_display')) {
                foreach (WC()->cart->get_tax_totals() as $code => $tax) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                    ?>
                    <tr class="tax-rate tax-rate-<?php echo esc_attr(sanitize_title($code)); ?>">
                        <th><?php echo esc_html($tax->label) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
                        <td data-title="<?php echo esc_attr($tax->label); ?>"><?php echo wp_kses_post($tax->formatted_amount); ?></td>
                    </tr>
                    <?php
                }
            } else {
                ?>
                <tr class="tax-total">
                    <th><?php echo esc_html(WC()->countries->tax_or_vat()) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
                    <td data-title="<?php echo esc_attr(WC()->countries->tax_or_vat()); ?>"><?php wc_cart_totals_taxes_total_html(); ?></td>
                </tr>
                <?php
            }
        }
        ?>

        <?php do_action('woocommerce_cart_totals_before_order_total'); ?>

        <tr class="order-total">
            <?php if ($cartState === 'inquiry') : ?>
                <th><?php esc_html_e('مبلغ نهایی:', 'erfansanat'); ?></th>
                <td data-title="<?php esc_attr_e('مبلغ نهایی', 'erfansanat'); ?>"><?php esc_html_e('پس از استعلام و صدور پیش‌فاکتور اعلام می‌شود', 'erfansanat'); ?></td>
            <?php else : ?>
                <th><?php esc_html_e('مبلغ قابل پرداخت:', 'erfansanat'); ?></th>
                <td data-title="<?php esc_attr_e('مبلغ قابل پرداخت', 'erfansanat'); ?>"><?php wc_cart_totals_order_total_html(); ?></td>
            <?php endif; ?>
        </tr>

        <?php do_action('woocommerce_cart_totals_after_order_total'); ?>

    </table>

    <div class="wc-proceed-to-checkout pt-1">
        <?php do_action('woocommerce_proceed_to_checkout'); ?>
    </div>

    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3 text-[11px] leading-5 text-emerald-950">
        ✓ ارسال مستقیم از درب کارخانه با باربری تخصصی و بارنامه رسمی بیمه‌شده به سراسر ایران
    </div>

    <?php do_action('woocommerce_after_cart_totals'); ?>

</div>
