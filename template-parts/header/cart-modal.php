<?php
/**
 * WooCommerce Interactive Cart Modal Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$hasWc = function_exists('WC') && WC()->cart;
$cart = $hasWc ? WC()->cart : null;
$cartCount = $cart ? $cart->get_cart_contents_count() : 0;
$cartSubtotal = $cart ? $cart->get_cart_subtotal() : '۰ تومان';
$cartUrl = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
$checkoutUrl = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/');
$shopUrl = es_get_page_url('shop');
$cartState = function_exists('es_cart_inquiry_state') ? es_cart_inquiry_state() : 'sale';
$checkoutCta = $cartState === 'inquiry' ? 'ثبت درخواست پیش‌فاکتور' : ($cartState === 'mixed' ? 'ادامه و ثبت درخواست' : 'تکمیل خرید و پرداخت');
$totalLabel = $cartState === 'inquiry' ? 'جمع اقلام استعلامی:' : 'جمع کل اقلام:';
?>

<div data-cart-modal="true" aria-hidden="true" class="fixed inset-0 z-[95] items-center justify-center p-3 sm:p-5 hidden">
    <!-- Modal Backdrop -->
    <div data-cart-modal-backdrop="true" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>

    <!-- Modal Dialog -->
    <div role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('سبد خرید و پیش‌فاکتور', 'erfansanat'); ?>" class="relative z-10 flex max-h-[90dvh] w-full max-w-[680px] flex-col overflow-hidden rounded-[1.75rem] border border-emerald-100 bg-white shadow-[0_32px_80px_-20px_rgba(15,23,42,0.4)] sm:rounded-[2rem]">
        
        <!-- Header -->
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-emerald-50/50 px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white shadow-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-5 w-5" aria-hidden="true">
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                        <path d="M3.103 6.034h17.794"></path>
                        <path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-black text-slate-900 sm:text-base"><?php esc_html_e('سبد خرید و لیست پیش‌فاکتور', 'erfansanat'); ?></p>
                        <span data-cart-modal-count="true" class="rounded-lg bg-emerald-100 px-2 py-0.5 text-[11px] font-black text-emerald-900 tabular-nums">
                            <?php echo function_exists('es_to_persian_digits') ? es_to_persian_digits($cartCount) : $cartCount; ?> کالا
                        </span>
                    </div>
                    <p class="mt-0.5 text-[11px] font-medium text-slate-500"><?php esc_html_e('امکان تغییر تعداد، حذف اقلام و صدور پیش‌فاکتور رسمی کارخانه', 'erfansanat'); ?></p>
                </div>
            </div>
            <button type="button" data-cart-modal-close="true" aria-label="<?php esc_attr_e('بستن مودال سبد خرید', 'erfansanat'); ?>" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-rose-50 hover:text-rose-600 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4.5 w-4.5" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>

        <!-- Body / Items List -->
        <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6 space-y-5">
            <div data-cart-modal-items-list="true" class="space-y-3">
                <?php
                if ($hasWc && !$cart->is_empty()) :
                    foreach ($cart->get_cart() as $cartItemKey => $cartItem) :
                        $_product = apply_filters('woocommerce_cart_item_product', $cartItem['data'], $cartItem, $cartItemKey);
                        if (!$_product || !$_product->exists() || $cartItem['quantity'] <= 0) {
                            continue;
                        }

                        $productName = $_product->get_name();
                        $productPrice = $cart->get_product_price($_product);
                        $productSubtotal = $cart->get_product_subtotal($_product, $cartItem['quantity']);
                        $productUrl = $_product->is_visible() ? $_product->get_permalink($cartItem) : '#';
                        $thumbnail = $_product->get_image('thumbnail', ['class' => 'h-full w-full object-cover']);
                        $catProductId = (method_exists($_product, 'get_parent_id') && (int) $_product->get_parent_id() > 0)
                            ? (int) $_product->get_parent_id()
                            : (int) $_product->get_id();
                        $cats = get_the_terms($catProductId, 'product_cat');
                        $catName = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : '';
                        $removeUrl = function_exists('wc_get_cart_remove_url') ? wc_get_cart_remove_url($cartItemKey) : '#';
                        ?>
                        <div data-cart-modal-row="<?php echo esc_attr($cartItemKey); ?>"
                             data-cart-item-key="<?php echo esc_attr($cartItemKey); ?>"
                             data-product-id="<?php echo esc_attr($_product->get_id()); ?>"
                             data-current-qty="<?php echo esc_attr($cartItem['quantity']); ?>"
                             class="items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-3 transition-all hover:border-emerald-200 hover:bg-white sm:gap-4 sm:p-3.5 flex flex-col sm:flex-row">
                            <div class="flex w-full items-center gap-3 sm:w-auto sm:min-w-0 sm:flex-1">
                                <a href="<?php echo esc_url($productUrl); ?>" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200/80 bg-white">
                                    <?php echo $thumbnail; ?>
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="<?php echo esc_url($productUrl); ?>" class="truncate block text-xs font-black text-slate-900 hover:text-emerald-700 sm:text-[13.5px]">
                                        <?php echo esc_html($productName); ?>
                                    </a>
                                    <?php if (!empty($catName)) : ?>
                                        <div class="mt-0.5 truncate text-[11px] font-medium text-slate-500"><?php echo esc_html($catName); ?></div>
                                    <?php endif; ?>
                                    <div class="mt-1 flex items-center gap-2 text-[11px]">
                                        <span class="font-semibold text-slate-400"><?php esc_html_e('فی واحد:', 'erfansanat'); ?></span>
                                        <span class="font-bold text-slate-700 tabular-nums"><?php echo wp_kses_post($productPrice); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex w-full items-center justify-between gap-3 border-t border-slate-200/60 pt-2.5 sm:w-auto sm:justify-end sm:border-t-0 sm:pt-0">
                                <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white p-0.5 shadow-2xs">
                                    <button type="button" data-cart-modal-dec="<?php echo esc_attr($cartItemKey); ?>" aria-label="<?php esc_attr_e('کاهش تعداد', 'erfansanat'); ?>" class="grid h-7 w-7 place-items-center rounded-lg text-slate-600 transition-colors hover:bg-emerald-50 hover:text-emerald-700 cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-minus h-3.5 w-3.5" aria-hidden="true"><path d="M5 12h14"></path></svg>
                                    </button>
                                    <span data-cart-modal-qty="<?php echo esc_attr($cartItemKey); ?>" class="min-w-9 px-1.5 text-center font-mono text-xs font-black text-slate-900 tabular-nums">
                                        <?php echo function_exists('es_to_persian_digits') ? es_to_persian_digits($cartItem['quantity']) : $cartItem['quantity']; ?>
                                    </span>
                                    <button type="button" data-cart-modal-inc="<?php echo esc_attr($cartItemKey); ?>" aria-label="<?php esc_attr_e('افزایش تعداد', 'erfansanat'); ?>" class="grid h-7 w-7 place-items-center rounded-lg text-slate-600 transition-colors hover:bg-emerald-50 hover:text-emerald-700 cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus h-3.5 w-3.5" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                                    </button>
                                </div>
                                <div class="min-w-[110px] text-left">
                                    <div data-cart-modal-row-total="<?php echo esc_attr($cartItemKey); ?>" class="text-xs font-black text-emerald-800 sm:text-[13px] tabular-nums">
                                        <?php echo wp_kses_post($productSubtotal); ?>
                                    </div>
                                </div>
                                <a href="<?php echo esc_url($removeUrl); ?>" data-cart-modal-remove="<?php echo esc_attr($cartItemKey); ?>" aria-label="<?php esc_attr_e('حذف کالا از سبد', 'erfansanat'); ?>" class="grid h-8 w-8 shrink-0 place-items-center rounded-xl border border-rose-100 bg-rose-50/70 text-rose-600 transition-colors hover:bg-rose-600 hover:text-white cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash2 h-4 w-4" aria-hidden="true"><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path><path d="M3 6h18"></path><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </a>
                            </div>
                        </div>
                    <?php
                    endforeach;
                endif;
                ?>
            </div>

            <!-- Empty State -->
            <div data-cart-modal-empty="true" class="flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center <?php echo ($hasWc && !$cart->is_empty()) ? 'hidden' : 'flex'; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-10 w-10 text-slate-300" aria-hidden="true">
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                    <path d="M3.103 6.034h17.794"></path>
                    <path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path>
                </svg>
                <p class="mt-2.5 text-sm font-black text-slate-800"><?php esc_html_e('سبد خرید شما در حال حاضر خالی است', 'erfansanat'); ?></p>
                <p class="mt-1 text-xs font-medium text-slate-500"><?php esc_html_e('می‌توانید برای مشاهده تولیدات به کاتالوگ محصولات مراجعه کنید.', 'erfansanat'); ?></p>
                <a href="<?php echo esc_url($shopUrl); ?>" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-black text-white hover:bg-emerald-800 transition-colors">
                    <span><?php esc_html_e('مشاهده کاتالوگ محصولات', 'erfansanat'); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </a>
            </div>
        </div>

        <!-- Footer / Checkout Actions -->
        <div class="shrink-0 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:px-6">
            <div class="mb-3.5 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-slate-500"><?php echo esc_html($totalLabel); ?></span>
                    <span class="mr-2 text-[11px] font-semibold text-slate-400"><?php esc_html_e('(امکان صدور فاکتور رسمی در مرحله بعد)', 'erfansanat'); ?></span>
                </div>
                <div data-cart-modal-total="true" class="text-base font-black text-emerald-800 sm:text-lg tabular-nums">
                    <?php echo wp_kses_post($cartSubtotal); ?>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                <a href="<?php echo esc_url($checkoutUrl); ?>" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 text-xs font-black text-white shadow-sm transition-colors hover:bg-emerald-800 sm:col-span-5 whitespace-nowrap">
                    <span><?php echo esc_html($checkoutCta); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </a>
                <a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-extrabold text-emerald-900 transition-colors hover:bg-emerald-100 sm:col-span-4 whitespace-nowrap">
                    <span><?php esc_html_e('استعلام قیمت و مشاوره', 'erfansanat'); ?></span>
                </a>
                <a href="<?php echo esc_url($cartUrl); ?>" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-300 hover:text-emerald-800 sm:col-span-3 whitespace-nowrap">
                    <span><?php esc_html_e('نمای کامل سبد', 'erfansanat'); ?></span>
                </a>
            </div>
        </div>

    </div>
</div>
