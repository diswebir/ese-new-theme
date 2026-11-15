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
$catalogFile  = get_post_meta($productId, 'product-catalog-file', true);
$catalogUrl   = '';

if (!empty($catalogFile)) {
    if (is_numeric($catalogFile)) {
        $catalogUrl = wp_get_attachment_url((int) $catalogFile);
    } elseif (is_string($catalogFile)) {
        $catalogUrl = $catalogFile;
    }
}

// Decode product key features
$rawFeatures = get_post_meta($productId, 'product-feature', true);
$features    = [];
if (!empty($rawFeatures)) {
    $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawFeatures);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (is_string($item) && !empty(trim($item))) {
                $features[] = trim($item);
            } elseif (is_array($item)) {
                $val = $item['add-new-feature'] ?? ($item['title'] ?? ($item['feature'] ?? ''));
                if (!empty($val)) {
                    $features[] = trim($val);
                }
            }
        }
    }
}

$phoneSales = function_exists('es_option') ? es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean = preg_replace('/[^0-9+]/', '', $phoneSales);
?>

<div class="space-y-6 lg:col-span-5">
    <!-- Header Titles -->
    <div class="space-y-2 border-b border-slate-200/80 pb-5">
        <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-[1.85rem]">
            <?php the_title(); ?>
        </h1>

        <?php if (!empty($englishTitle)) : ?>
            <p dir="ltr" class="font-mono text-xs font-semibold text-slate-600 text-left">
                <?php echo esc_html($englishTitle); ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($subtitle)) : ?>
            <p class="text-sm font-medium leading-relaxed text-slate-600">
                <?php echo esc_html($subtitle); ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Key Features List -->
    <?php if (!empty($features)) : ?>
        <div class="rounded-2xl border border-emerald-100/90 bg-emerald-50/40 p-4">
            <h2 class="mb-3 flex items-center gap-2 text-xs font-black text-emerald-950">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-600" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>ویژگی‌های کلیدی و مزیت‌های رقابتی</span>
            </h2>
            <ul class="space-y-2 text-xs leading-6 text-slate-700">
                <?php foreach ($features as $f) : ?>
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                        <span><?php echo esc_html($f); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Catalog Download Button -->
    <?php if (!empty($catalogUrl)) : ?>
        <a href="<?php echo esc_url($catalogUrl); ?>" target="_blank" download class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs font-extrabold text-slate-700 transition-all hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-800">
            <span class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-600" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                <span><?php echo esc_html(es_opt('pdf_catalog_text', 'دانلود کاتالوگ و مشخصات فنی (PDF)')); ?></span>
            </span>
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-mono font-bold text-slate-600">PDF</span>
        </a>
    <?php endif; ?>

    <!-- Purchase or Inquiry Box -->
    <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-sm space-y-4">
        <?php if ($trueSale === '1' && $product && $product->is_purchasable()) : ?>
            <!-- Online Purchase Mode -->
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <span class="text-xs font-bold text-slate-500">قیمت مصوب کالا:</span>
                <div class="text-lg font-black text-emerald-800">
                    <?php echo $product->get_price_html(); ?>
                </div>
            </div>

            <?php if ($product->is_in_stock()) : ?>
                <form class="cart space-y-3" action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>" method="post" enctype='multipart/form-data'>
                    <?php do_action('woocommerce_before_add_to_cart_button'); ?>

                    <div class="flex items-center gap-3">
                        <label for="quantity" class="text-xs font-bold text-slate-600">تعداد:</label>
                        <?php
                        woocommerce_quantity_input([
                            'min_value'   => apply_filters('woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product),
                            'max_value'   => apply_filters('woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product),
                            'input_value' => isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : $product->get_min_purchase_quantity(),
                            'classes'     => ['h-11 w-20 rounded-xl border border-slate-200 text-center font-bold text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500'],
                        ]);
                        ?>
                    </div>

                    <button type="submit" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                        <span><?php echo esc_html(es_opt('btn_buy_text', 'افزودن به سبد خرید و پیش‌فاکتور')); ?></span>
                    </button>

                    <?php do_action('woocommerce_after_add_to_cart_button'); ?>
                </form>
            <?php else : ?>
                <div class="rounded-xl bg-amber-50 p-3 text-xs font-extrabold text-amber-800">
                    در حال حاضر موجودی این کالا نیازمند استعلام از خط تولید است.
                </div>
            <?php endif; ?>

        <?php else : ?>
            <!-- Engineering Price Inquiry Mode -->
            <div class="space-y-3">
                <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
                    <span class="block text-xs font-bold text-emerald-900">سفارش پروژه‌ای و استعلام قیمت</span>
                    <span class="mt-1 block text-[11.5px] leading-relaxed text-slate-600">
                        قیمت این محصول بر اساس تیراژ، متراژ پروژه و مشخصات سفارشی متغیر بوده و نیازمند مشاوره مهندسی است.
                    </span>
                </div>

                <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <span><?php echo esc_html(es_opt('btn_inquiry_text', 'استعلام قیمت و مشاوره مهندسی')); ?></span>
                </a>
            </div>
        <?php endif; ?>

        <!-- Quick Contacts -->
        <div class="grid grid-cols-2 gap-2 pt-2">
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2.5 text-xs font-extrabold text-emerald-900 transition-all hover:border-emerald-400 hover:bg-emerald-100/80">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-700" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                <span>واحد فروش: <?php echo esc_html($phoneSales); ?></span>
            </a>
            <a href="<?php echo esc_url(home_url('/contact/')); ?>" class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-extrabold text-slate-700 transition-all hover:border-emerald-300 hover:bg-white hover:text-emerald-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-700" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                <span>درخواست پیش‌فاکتور</span>
            </a>
        </div>
    </div>
</div>
