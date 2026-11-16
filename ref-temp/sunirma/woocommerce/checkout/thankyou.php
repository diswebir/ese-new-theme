<?php
/**
 * Checkout thankyou page — Sanirma override (Phase C, v6.0.0).
 *
 * Used when a hosted payment gateway (ZarinPal, Pay.ir, Stripe …) redirects
 * the customer back to the store after payment. Inline gateways (COD, bank
 * transfer) never land here — they render the step-4 receipt inside the
 * 4-step UI instead (see assets/js/woo-cart.js).
 *
 * Keeps the `woocommerce_thankyou` action firing so Phase D's lead sync and
 * sales notifications behave exactly like on a stock WC theme.
 *
 * @package Sanirma
 * @since   6.0.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

$prefix       = trim( (string) sanirma_opt( 'wc_order_prefix', '' ) );
$order_number = $order ? $prefix . $order->get_order_number() : '';
$items_count  = $order ? (int) $order->get_item_count() : 0;
$total_html   = $order ? $order->get_formatted_order_total() : '';
$method_title = $order ? (string) $order->get_payment_method_title() : '';
if ( $order && function_exists( 'sanirma_wc_gateway_label_by_id' ) ) {
        $method_title = sanirma_wc_gateway_label_by_id( $order->get_payment_method(), $method_title );
}
$status       = $order ? $order->get_status() : '';
$status_label = $order ? sanirma_wc_order_status_label( $status ) : '';
?>

<div class="woocommerce-order sanirma-thankyou">

        <?php
        if ( $order ) :
                do_action( 'woocommerce_before_thankyou', $order->get_id() );
                ?>

                <?php if ( $order->has_status( 'failed' ) ) : ?>

                        <div class="rounded-2xl border border-red-400/30 bg-red-500/10 p-8 md:p-10 text-center">
                                <span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-red-500/15 text-red-400">
                                        <?php sanirma_icon( 'close', 'w-8 h-8' ); ?>
                                </span>
                                <h2 class="mt-5 font-display text-2xl md:text-3xl text-cream">پرداخت ناموفق بود</h2>
                                <p class="mt-3 text-sage text-sm leading-8">متأسفانه تراکنش شما تأیید نشد. لطفاً دوباره تلاش کنید یا با پشتیبانی تماس بگیرید.</p>
                                <div class="mt-7 flex flex-wrap justify-center gap-3">
                                        <a class="sanirma-btn" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">تلاش مجدد برای پرداخت</a>
                                        <?php sanirma_button( 'بازگشت به فروشگاه', '/products', 'ghost' ); ?>
                                </div>
                        </div>

                <?php else : ?>

                        <div class="rounded-2xl border border-moss/30 bg-moss/5 p-8 md:p-10 text-center">
                                <span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-moss/15 text-moss"><?php sanirma_icon( 'check', 'w-8 h-8' ); ?></span>
                                <h2 class="mt-5 font-display text-2xl md:text-3xl text-cream">سفارش شما با موفقیت ثبت شد</h2>
                                <p class="mt-3 text-sage text-sm leading-8">از خرید شما سپاسگزاریم؛ جزئیات سفارش به ایمیل شما ارسال شد و کارشناسان ما برای هماهنگی ارسال تماس می‌گیرند.</p>

                                <div class="sanirma-receipt sanirma-receipt--center">
                                        <div class="sanirma-receipt__row">
                                                <span>شماره سفارش</span><b dir="ltr"><?php echo esc_html( $order_number ); ?></b>
                                        </div>
                                        <div class="sanirma-receipt__row">
                                                <span>تعداد اقلام</span><b><?php echo esc_html( sanirma_num( $items_count ) ); ?> قلم</b>
                                        </div>
                                        <div class="sanirma-receipt__row">
                                                <span>مبلغ سفارش</span><b class="sanirma-wc-price" dir="ltr"><?php echo wp_kses_post( $total_html ); ?></b>
                                        </div>
                                        <?php if ( $method_title ) : ?>
                                                <div class="sanirma-receipt__row">
                                                        <span>روش پرداخت</span><b><?php echo esc_html( $method_title ); ?></b>
                                                </div>
                                        <?php endif; ?>
                                        <div class="sanirma-receipt__row">
                                                <span>وضعیت</span><b class="text-moss"><?php echo esc_html( $status_label ); ?></b>
                                        </div>
                                </div>

                                <div class="mt-7 flex flex-wrap justify-center gap-3">
                                        <?php sanirma_button( 'بازگشت به فروشگاه', '/products', 'primary' ); ?>
                                        <button type="button" class="sanirma-btn sanirma-btn--ghost sanirma-print"><?php sanirma_icon( 'document', 'w-4 h-4' ); ?>چاپ رسید</button>
                                </div>
                        </div>

                <?php endif; ?>

                <?php
                do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
                do_action( 'woocommerce_thankyou', $order->get_id() );
                ?>

        <?php else : ?>

                <div class="rounded-2xl border border-cream/15 bg-night-800/30 p-8 md:p-10 text-center">
                        <h2 class="font-display text-2xl text-cream">سفارشی یافت نشد</h2>
                        <p class="mt-3 text-sage text-sm leading-8">شماره سفارش شما معتبر نیست یا منقضی شده است.</p>
                        <div class="mt-7 flex justify-center">
                                <?php sanirma_button( 'بازگشت به فروشگاه', '/products', 'primary' ); ?>
                        </div>
                </div>

        <?php endif; ?>
</div>
