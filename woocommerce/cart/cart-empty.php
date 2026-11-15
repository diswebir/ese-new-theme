<?php
/**
 * Empty Cart Page Template.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_cart');
?>

<div class="woocommerce mx-auto max-w-4xl px-5 py-16 lg:py-24 text-center">
    <div class="rounded-3xl border border-slate-200/90 bg-white p-8 sm:p-12 shadow-xs space-y-6">
        <div class="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-emerald-50 text-emerald-700">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
        </div>

        <div class="space-y-2">
            <h1 class="text-xl font-black text-slate-900 sm:text-2xl">
                سبد خرید شما در حال حاضر خالی است
            </h1>
            <p class="text-xs text-slate-500 max-w-md mx-auto leading-6">
                شما می‌توانید محصولات مورد نظر خود را از فروشگاه یا کاتالوگ محصولات انتخاب کرده و به سبد خرید اضافه نمایید.
            </p>
        </div>

        <?php do_action('woocommerce_cart_is_empty'); ?>

        <?php if (wc_get_page_id('shop') > 0) : ?>
            <div class="pt-2">
                <a href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800">
                    <span>مشاهده محصولات و فروشگاه</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php do_action('woocommerce_after_cart'); ?>
