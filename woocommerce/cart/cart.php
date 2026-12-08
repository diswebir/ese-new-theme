<?php
/**
 * Cart Page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.3.0
 */

defined('ABSPATH') || exit;

if (!function_exists('WC') || !WC()->cart) {
    return;
}

do_action('woocommerce_before_cart');
?>

<div class="woocommerce mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">

    <!-- Step Progress Indicator -->
    <div class="mb-10 grid grid-cols-3 gap-3 rounded-2xl border border-emerald-100 bg-white p-4 shadow-2xs sm:gap-6 sm:p-5">
        <div class="flex items-center gap-3">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-700 text-xs font-black text-white">۱</span>
            <div>
                <div class="text-xs font-black text-emerald-950 sm:text-sm">۱. بررسی سبد خرید</div>
                <div class="hidden text-[11px] font-medium text-slate-500 sm:block">انتخاب تعداد و ویژگی‌های فنی</div>
            </div>
        </div>
        <div class="flex items-center gap-3 opacity-75">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-slate-200 bg-slate-50 text-xs font-black text-slate-600">۲</span>
            <div>
                <div class="text-xs font-bold text-slate-700 sm:text-sm">۲. اطلاعات ارسال و فاکتور</div>
                <div class="hidden text-[11px] font-medium text-slate-400 sm:block">مشخصات خریدار و نشانی تحویل</div>
            </div>
        </div>
        <div class="flex items-center gap-3 opacity-60">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-slate-200 bg-slate-50 text-xs font-black text-slate-500">۳</span>
            <div>
                <div class="text-xs font-bold text-slate-600 sm:text-sm">۳. پرداخت و کد پیگیری</div>
                <div class="hidden text-[11px] font-medium text-slate-400 sm:block">ارسال از کارخانه با باربری بیمه</div>
            </div>
        </div>
    </div>

    <form class="woocommerce-cart-form" action="<?php echo esc_url(function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/')); ?>" method="post">
        <?php do_action('woocommerce_before_cart_table'); ?>

        <div class="grid items-start gap-8 lg:grid-cols-12">

            <!-- Cart Items (Col 8) -->
            <div class="space-y-4 lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-2xs">
                    <h2 class="flex items-center gap-2 text-sm font-black text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-emerald-700" aria-hidden="true"><path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path></svg>
                        <span>اقلام موجود در سبد سفارش شما</span>
                        <span class="rounded-lg bg-emerald-50 px-2.5 py-0.5 text-xs font-extrabold text-emerald-800">
                            <?php echo esc_html(WC()->cart->get_cart_contents_count()); ?> کالا
                        </span>
                    </h2>
                </div>

                <div class="woocommerce-cart-form__contents space-y-4">
                    <?php
                    do_action('woocommerce_before_cart_contents');

                    foreach (WC()->cart->get_cart() as $cartItemKey => $cartItem) {
                        $_product   = apply_filters('woocommerce_cart_item_product', $cartItem['data'], $cartItem, $cartItemKey);
                        $product_id = apply_filters('woocommerce_cart_item_product_id', $cartItem['product_id'], $cartItem, $cartItemKey);
                        $visible    = apply_filters('woocommerce_cart_item_visible', true, $cartItem, $cartItemKey);

                        if ($_product instanceof WC_Product && $_product->exists() && $cartItem['quantity'] > 0 && $visible) {
                            $cartItemName     = method_exists(WC()->cart, 'get_item_product_name')
                                ? WC()->cart->get_item_product_name($cartItem, $_product)
                                : $_product->get_name();
                            $productName      = apply_filters('woocommerce_cart_item_name', $cartItemName, $cartItem, $cartItemKey);
                            $productPermalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cartItem) : '', $cartItem, $cartItemKey);
                            $thumbnail        = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image('thumbnail', ['class' => 'h-full w-full object-cover']), $cartItem, $cartItemKey);
                    ?>
                        <div class="<?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cartItem, $cartItemKey)); ?> woocommerce-cart-form__cart-item flex flex-col justify-between gap-5 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:border-emerald-200 sm:flex-row sm:items-center">
                            <div class="flex items-center gap-4">
                                <div class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-slate-100 bg-slate-50">
                                    <?php if (!empty($productPermalink)) : ?>
                                        <a href="<?php echo esc_url($productPermalink); ?>">
                                            <?php echo $thumbnail; ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo $thumbnail; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="space-y-1">
                                    <h3 class="text-sm font-extrabold text-slate-900 hover:text-emerald-700 transition-colors">
                                        <?php if (!empty($productPermalink)) : ?>
                                            <?php echo wp_kses_post(apply_filters('woocommerce_cart_item_name', sprintf('<a href="%s">%s</a>', esc_url($productPermalink), $cartItemName), $cartItem, $cartItemKey)); ?>
                                        <?php else : ?>
                                            <?php echo wp_kses_post($productName); ?>
                                        <?php endif; ?>
                                    </h3>
                                    <?php do_action('woocommerce_after_cart_item_name', $cartItem, $cartItemKey); ?>
                                    <?php echo wc_get_formatted_cart_item_data($cartItem, false, $cartItemName); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <?php if ($_product->backorders_require_notification() && $_product->is_on_backorder($cartItem['quantity'])) : ?>
                                        <?php echo wp_kses_post(apply_filters('woocommerce_cart_item_backorder_notification', '<p class="backorder_notification text-xs text-amber-700">' . esc_html__('Available on backorder', 'woocommerce') . '</p>', $product_id, $cartItem, $cartItemKey)); ?>
                                    <?php endif; ?>
                                    <div class="text-xs font-bold text-emerald-800">
                                        <?php echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cartItem, $cartItemKey); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4 border-t border-slate-100 pt-3 sm:border-t-0 sm:pt-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-400">تعداد:</span>
                                    <?php
                                    if ($_product->is_sold_individually()) {
                                        $min_quantity = 1;
                                        $max_quantity = 1;
                                    } else {
                                        $min_quantity = 0;
                                        $max_quantity = $_product->get_max_purchase_quantity();
                                    }

                                    $product_quantity = woocommerce_quantity_input([
                                        'input_name'   => "cart[{$cartItemKey}][qty]",
                                        'input_value'  => $cartItem['quantity'],
                                        'max_value'    => $max_quantity,
                                        'min_value'    => $min_quantity,
                                        'product_name' => $productName,
                                        'classes'      => ['h-10 w-16 rounded-xl border border-slate-200 text-center font-bold text-slate-900 focus:border-emerald-500'],
                                    ], $_product, false);

                                    echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cartItemKey, $cartItem);
                                    ?>
                                </div>

                                <div class="text-sm font-black text-slate-900">
                                    <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cartItem['quantity']), $cartItem, $cartItemKey); ?>
                                </div>

                                <div class="product-remove">
                                    <?php
                                    echo apply_filters('woocommerce_cart_item_remove_link', sprintf(
                                        '<a role="button" href="%s" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-slate-400 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 transition-colors" aria-label="%s" data-product_id="%s" data-product_sku="%s"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></a>',
                                        esc_url(wc_get_cart_remove_url($cartItemKey)),
                                        esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($productName))),
                                        esc_attr($product_id),
                                        esc_attr($_product->get_sku())
                                    ), $cartItemKey);
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php
                        }
                    }
                    ?>
                </div>

                <?php do_action('woocommerce_cart_contents'); ?>

                <!-- Actions / Coupons -->
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                    <?php if (wc_coupons_enabled()) : ?>
                        <div class="flex items-center gap-2">
                            <input type="text" name="coupon_code" id="coupon_code" value="" placeholder="کد تخفیف یا هدیه..." class="h-10 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none" />
                            <button type="submit" name="apply_coupon" value="اعمال" class="h-10 rounded-xl bg-slate-800 px-4 text-xs font-bold text-white transition-colors hover:bg-slate-900 cursor-pointer">
                                اعمال کد
                            </button>
                            <?php do_action('woocommerce_cart_coupon'); ?>
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="update_cart" value="بروزرسانی سبد خرید" class="h-10 rounded-xl border border-emerald-600 bg-white px-5 text-xs font-extrabold text-emerald-700 transition-colors hover:bg-emerald-50 cursor-pointer">
                        بروزرسانی سبد خرید
                    </button>

                    <?php do_action('woocommerce_cart_actions'); ?>
                    <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                </div>

                <?php do_action('woocommerce_after_cart_contents'); ?>
            </div>

            <!-- Cart Totals & Checkout CTA (Col 4) -->
            <div class="space-y-5 lg:col-span-4">
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3">
                        خلاصه صورت‌حساب
                    </h2>

                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>مجموع خرید:</span>
                            <span class="font-extrabold text-slate-900"><?php wc_cart_totals_subtotal_html(); ?></span>
                        </div>

                        <?php foreach (WC()->cart->get_coupons() as $code => $coupon) : ?>
                            <div class="flex items-center justify-between text-emerald-700">
                                <span>تخفیف (<?php echo esc_html($code); ?>):</span>
                                <span class="font-extrabold"><?php wc_cart_totals_coupon_html($coupon); ?></span>
                            </div>
                        <?php endforeach; ?>

                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-sm font-black text-slate-950">
                            <span>مبلغ قابل پرداخت:</span>
                            <span class="text-emerald-800"><?php wc_cart_totals_order_total_html(); ?></span>
                        </div>
                    </div>

                    <a href="<?php echo esc_url(function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/')); ?>" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                        <span>ثبت اطلاعات و ادامه تسویه‌حساب</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 transition-transform group-hover:-translate-x-1"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </a>

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3 text-[11px] leading-5 text-emerald-950">
                        ✓ ارسال مستقیم از درب کارخانه با باربری تخصصی و بارنامه رسمی بیمه‌شده به سراسر ایران
                    </div>
                </div>
            </div>

        </div>

        <?php do_action('woocommerce_after_cart_table'); ?>
    </form>

    <?php do_action('woocommerce_before_cart_collaterals'); ?>

    <div class="cart-collaterals mt-8">
        <?php
        /**
         * Cart collaterals hook.
         *
         * @hooked woocommerce_cross_sell_display
         */
        do_action('woocommerce_cart_collaterals');
        ?>
    </div>

</div>

<?php do_action('woocommerce_after_cart'); ?>
