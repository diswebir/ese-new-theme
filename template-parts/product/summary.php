<?php
/**
 * Single Product Summary Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

$englishTitle = get_post_meta($productId, 'english_titl', true);
$subtitle     = get_post_meta($productId, 'zireonvan', true);
$trueSale     = get_post_meta($productId, 'true_sale', true);
// Admin saves 'true'/'false'; legacy data may store '1'/'0'; treat both as truthy.
if ($trueSale === '') {
    $trueSale = 'true';
}
$isTrueSale = ($trueSale === 'true' || $trueSale === '1');
$beforeSale   = get_post_meta($productId, 'before-sale-c', true);
$featuresTitle = function_exists('es_opt') ? es_opt('spd_features', 'ویژگی‌های کلیدی و مزیت‌های رقابتی') : 'ویژگی‌های کلیدی و مزیت‌های رقابتی';

$sku        = $product ? $product->get_sku() : '';
$officialId = get_post_meta($productId, 'product_id', true) ?: ($sku ?: 'ESE-' . $productId);

$phoneSales = function_exists('es_option') ? es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : preg_replace('/[^0-9+]/', '', $phoneSales);

// Real WooCommerce rating data
$ratingCount  = $product ? $product->get_rating_count() : 0;
$averageRating = $product ? $product->get_average_rating() : 0;
$hasRatings   = $ratingCount > 0 && $averageRating > 0;
// Convert numeric rating to Persian-formatted string only if real ratings exist
$ratingDisplay = $hasRatings ? (function_exists('es_to_persian_digits') ? es_to_persian_digits(number_format((float) $averageRating, 1)) : number_format((float) $averageRating, 1)) : '';
$reviewsCount  = $hasRatings ? $ratingCount : 0;
$reviewsCountDisplay = function_exists('es_to_persian_digits') ? es_to_persian_digits($reviewsCount) : (string) $reviewsCount;
?>

<div class="space-y-6 lg:col-span-5 lg:sticky lg:top-28">
    <!-- Purchase or Inquiry Box -->
    <div class="overflow-hidden rounded-3xl border border-emerald-200/80 bg-white shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)]">
        <!-- Top Status Bar -->
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-emerald-50/60 px-6 py-3.5">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-4 ring-emerald-500/20"></span>
                <span class="text-xs font-extrabold text-emerald-950">
                    <?php echo ($isTrueSale && $product && $product->is_purchasable()) ? 'آماده ثبت سفارش آنلاین' : 'سفارش پروژه‌ای و استعلام قیمت'; ?>
                </span>
            </div>
            <div class="flex items-center gap-2.5 text-[11.5px] font-bold text-slate-600">
                <?php if ($hasRatings) : ?>
                <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-amber-600 ring-1 ring-amber-200">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 fill-amber-400 text-amber-400" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span><?php echo esc_html($ratingDisplay); ?></span>
                </span>
                <span class="inline-flex items-center gap-1 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/></svg>
                    <span><?php echo esc_html($reviewsCountDisplay . ' نظر'); ?></span>
                </span>
                <?php else : ?>
                <span class="inline-flex items-center gap-1 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>تست کنترل کیفی ESE</span>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="space-y-5 p-6 sm:p-7">
            <!-- Price and SKU -->
            <div>
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold text-slate-500">قیمت و شرایط فروش</div>
                    <span dir="ltr" class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600">
                        کد: <?php echo esc_html($officialId); ?>
                    </span>
                </div>

                <?php
                $hidePrices = function_exists('es_is_on') && es_is_on('shop_hide_prices', false);
                if ($product && $product->get_price_html()) :
                ?>
                    <div class="mt-2 flex flex-wrap items-baseline justify-between gap-2">
                        <div class="text-2xl font-black text-emerald-800">
                            <?php echo $product->get_price_html(); ?>
                        </div>
                        <?php if (!$hidePrices) : ?>
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">
                                قیمت مصوب کارخانه
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($beforeSale)) : ?>
                <div class="rounded-2xl border border-amber-200/90 bg-amber-50/70 p-4">
                    <div class="flex items-center gap-2 text-[12px] font-black text-amber-950">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-amber-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                        <span>اطلاعیه قبل از خرید:</span>
                    </div>
                    <p class="mt-1 text-[12px] leading-6 text-amber-900/90">
                        <?php echo esc_html($beforeSale); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php do_action('woocommerce_single_product_summary'); ?>

            <!-- Purchase / Add to Cart Form -->
            <?php if ($isTrueSale && $product && $product->is_purchasable()) : ?>
                <?php if ($product->is_type('variable')) : ?>
                    <div class="ese-variable-product-wrap space-y-4">
                        <?php woocommerce_variable_add_to_cart(); ?>
                    </div>
                <?php elseif ($product->is_in_stock()) : ?>
                    <form class="cart space-y-3" action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>" method="post" enctype='multipart/form-data'>
                        <?php do_action('woocommerce_before_add_to_cart_button'); ?>

                        <div class="flex items-center gap-3">
                            <label for="quantity" class="text-xs font-bold text-slate-600">تعداد:</label>
                            <?php
                            woocommerce_quantity_input([
                                'min_value'   => apply_filters('woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product),
                                'max_value'   => apply_filters('woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product),
                                'input_value' => isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : $product->get_min_purchase_quantity(),
                                'classes'     => ['ese-qty-input'],
                            ]);
                            ?>
                        </div>

                        <button type="submit" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                            <span><?php echo esc_html(function_exists('es_opt') ? (es_opt('spd_btn', '') ?: es_opt('btn_buy_text', 'افزودن به سبد خرید و پیش‌فاکتور')) : 'افزودن به سبد خرید و پیش‌فاکتور'); ?></span>
                        </button>

                        <?php do_action('woocommerce_after_add_to_cart_button'); ?>
                    </form>
                <?php else : ?>
                    <div class="rounded-xl bg-amber-50 p-3 text-xs font-extrabold text-amber-800">
                        در حال حاضر موجودی این کالا نیازمند استعلام از خط تولید است.
                    </div>
                <?php endif; ?>
            <?php else : ?>
                <!-- Engineering Inquiry Mode -->
                <div class="space-y-3">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
                        <span class="block text-xs font-bold text-emerald-950">سفارش پروژه‌ای و استعلام قیمت</span>
                        <span class="mt-1 block text-[11.5px] leading-relaxed text-slate-600">
                            قیمت این محصول بر اساس تیراژ، متراژ پروژه و مشخصات سفارشی متغیر بوده و نیازمند مشاوره مهندسی است.
                        </span>
                    </div>

                    <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                        <span><?php echo esc_html(function_exists('es_opt') ? es_opt('btn_inquiry_text', 'استعلام قیمت و مشاوره مهندسی') : 'استعلام قیمت و مشاوره مهندسی'); ?></span>
                    </a>
                </div>
            <?php endif; ?>

            <!-- Quick Contacts Row -->
            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-3 text-xs font-extrabold text-emerald-900 transition-colors hover:bg-emerald-100 whitespace-nowrap">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <span>مشاوره: <?php echo esc_html($phoneSales); ?></span>
                </a>
                <a href="<?php echo esc_url(function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/')); ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:text-emerald-800 whitespace-nowrap">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-slate-500" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                    <span>مشاهده سبد خرید</span>
                </a>
            </div>

            <!-- Trust & Warranty Badges Grid -->
            <?php
            $warrantyBadgeText = function_exists('es_opt') ? (es_opt('badge_warranty_text', '') ?: '۲۴ ماه گارانتی') : '۲۴ ماه گارانتی';
            ?>
            <div class="grid grid-cols-3 gap-2 border-t border-slate-100 pt-5 text-center">
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto h-4.5 w-4.5 text-emerald-600" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                    <div class="mt-1 text-[11px] font-bold text-slate-700"><?php echo esc_html($warrantyBadgeText); ?></div>
                </div>
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto h-4.5 w-4.5 text-emerald-600" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                    <div class="mt-1 text-[11px] font-bold text-slate-700">۵ سال خدمات</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto h-4.5 w-4.5 text-emerald-600" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                    <div class="mt-1 text-[11px] font-bold text-slate-700">ارسال سراسری</div>
                </div>
            </div>
        </div>
    </div>
</div>
