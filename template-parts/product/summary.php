<?php
/**
 * Single Product Summary Template Part.
 *
 * Luminous Two-Card Bento Sidebar + Technical Spec Matrix & Split Utility Capsule.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$rawProd   = function_exists('wc_get_product') ? wc_get_product($productId) : null;
$product   = $rawProd instanceof \WC_Product ? $rawProd : null;

$englishTitle = get_post_meta($productId, 'english_titl', true);
$subtitle     = get_post_meta($productId, 'zireonvan', true);
$trueSale     = (string) get_post_meta($productId, 'true_sale', true);
// Single source of truth: explicit on/off, otherwise WooCommerce purchasability.
$isTrueSale = class_exists(\ErfanSanat\Theme\Admin\ProductMetaboxes::class)
    ? \ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled($productId)
    : ($trueSale === '' || $trueSale === 'true' || $trueSale === '1');
$beforeSale   = get_post_meta($productId, 'before-sale-c', true);
$featuresTitle = function_exists('es_opt') ? es_opt('spd_features', __('ویژگی‌های کلیدی و مزیت‌های رقابتی', 'erfansanat')) : __('ویژگی‌های کلیدی و مزیت‌های رقابتی', 'erfansanat');

$sku        = $product ? $product->get_sku() : '';
// #29.2: show only a real code (product_id meta or SKU); never an invented ESE-{ID}.
$officialId = (string) (get_post_meta($productId, 'product_id', true) ?: $sku);

$phoneSales = function_exists('es_option') ? es_option('phone_sales', '۰۹۱۳۷۹۷۶۹۱۵') : '۰۹۱۳۷۹۷۶۹۱۵';
$phoneClean = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : preg_replace('/[^0-9+]/', '', $phoneSales);

// Real WooCommerce rating data
$ratingCount  = $product ? $product->get_rating_count() : 0;
$averageRating = $product ? $product->get_average_rating() : 0;
$hasRatings   = $ratingCount > 0 && $averageRating > 0;
$ratingDisplay = $hasRatings ? (function_exists('es_to_persian_digits') ? es_to_persian_digits(number_format((float) $averageRating, 1)) : number_format((float) $averageRating, 1)) : '';
$reviewsCount  = $hasRatings ? $ratingCount : 0;
$reviewsCountDisplay = function_exists('es_to_persian_digits') ? es_to_persian_digits($reviewsCount) : (string) $reviewsCount;

$hidePrices  = function_exists('es_is_on') && es_is_on('shop_hide_prices', false);
$discountPct = ($product && !$hidePrices && class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager'))
    ? \ErfanSanat\Theme\WooCommerce\ShopManager::getDiscountPercent($product)
    : 0;
$discountDisplay = $discountPct > 0
    ? (function_exists('es_to_persian_digits') ? es_to_persian_digits($discountPct) : (string) $discountPct)
    : '';

$isInStock           = !$product || !method_exists($product, 'is_in_stock') || $product->is_in_stock();
$isOutOfStock        = ($isTrueSale && $product && !$isInStock);
$isOnlinePurchasable = (!$hidePrices && $isTrueSale && $product && $product->is_purchasable() && $isInStock);
$warrantyBadgeText   = function_exists('es_opt') ? (es_opt('badge_warranty_text') ?: __('۲۴ ماه گارانتی تعویض', 'erfansanat')) : __('۲۴ ماه گارانتی تعویض', 'erfansanat');
$cartUrl             = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
?>

<div class="ese-pdp-bento-stack lg:col-span-5 lg:sticky lg:top-28 lg:w-full">
    <!-- Card A: Core Pricing & Conversion Surface -->
    <div class="ese-pdp-bento-main">
        <div class="ese-pdp-halo" aria-hidden="true"></div>

        <!-- Top Status + Rating/QC + Copyable SKU -->
        <div class="ese-pdp-bento-top">
            <?php
            $statusPillClass = 'ese-pdp-status-pill' . ($isOutOfStock ? ' ese-pdp-status-pill--oos' : '');
            if ($isOnlinePurchasable) {
                $statusPillLabel = __('آماده تحویل و خرید', 'erfansanat');
            } elseif ($isOutOfStock) {
                $statusPillLabel = __('ناموجود', 'erfansanat');
            } else {
                $statusPillLabel = __('سفارش پروژه‌ای', 'erfansanat');
            }
            ?>
            <span class="<?php echo esc_attr($statusPillClass); ?>">
                <i aria-hidden="true"></i>
                <span><?php echo esc_html($statusPillLabel); ?></span>
            </span>

            <div class="ese-pdp-top-meta">
                <?php if ($hasRatings) : ?>
                    <span class="ese-pdp-rating-chip" title="<?php echo esc_attr($reviewsCountDisplay . __(' نظر ثبت‌شده', 'erfansanat')); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 fill-amber-400 text-amber-400" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <span><?php echo esc_html($ratingDisplay); ?></span>
                    </span>
                <?php endif; ?>

                <?php if ($officialId !== '') : ?>
                <button type="button" class="ese-sku-copy-btn" data-copy-sku="<?php echo esc_attr($officialId); ?>" aria-label="<?php echo esc_attr(__('کپی کد کالا ', 'erfansanat') . $officialId); ?>" title="<?php esc_attr_e('کپی کد کالا', 'erfansanat'); ?>">
                    <svg class="icon-copy" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    <svg class="icon-check" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <span class="sr-only"><?php esc_html_e('کد:', 'erfansanat'); ?> </span>
                    <span class="sku-label sku-code"><?php echo esc_html($officialId); ?></span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Open Spotlight Price Stage -->
        <?php if ($product && !$hidePrices && $isOnlinePurchasable && $product->get_price_html()) : ?>
            <div class="ese-pdp-price-stage">
                <div class="ese-pdp-price-meta">
                    <?php if ($discountDisplay !== '') : ?>
                        <span class="ese-pdp-discount-chip"><?php esc_html_e('٪', 'erfansanat'); ?><?php echo esc_html($discountDisplay); ?><?php esc_html_e('- تخفیف', 'erfansanat'); ?></span>
                    <?php else : ?>
                        <span class="ese-pdp-price-kicker"><?php esc_html_e('قیمت و شرایط فروش', 'erfansanat'); ?></span>
                    <?php endif; ?>

                    <span class="ese-pdp-factory-seal">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                        <span><?php esc_html_e('قیمت مصوب کارخانه', 'erfansanat'); ?></span>
                    </span>
                </div>

                <div class="ese-pdp-hero-price">
                    <?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML from get_price_html() ?>
                </div>
            </div>
        <?php elseif ($product && !$hidePrices && !$isOnlinePurchasable) : ?>
            <?php /* SEO-06 & WOO-16: inquiry and out-of-stock products do not expose an online purchase price. */ ?>
            <div class="ese-pdp-price-stage ese-pdp-price-stage--inquiry">
                <div class="ese-pdp-price-meta">
                    <span class="ese-pdp-price-kicker"><?php echo $isOutOfStock ? esc_html__('وضعیت موجودی', 'erfansanat') : esc_html__('شرایط فروش', 'erfansanat'); ?></span>
                </div>
                <div class="ese-pdp-hero-price ese-pdp-inquiry-price">
                    <span><?php echo $isOutOfStock ? esc_html__('این محصول در حال حاضر ناموجود است', 'erfansanat') : esc_html__('قیمت این محصول پس از استعلام اعلام می‌شود', 'erfansanat'); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($beforeSale)) : ?>
            <div class="rounded-2xl border border-amber-200/90 bg-amber-50/75 p-3.5 relative z-[1]">
                <div class="flex items-center gap-2 text-[12px] font-black text-amber-950">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-amber-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                    <span><?php esc_html_e('اطلاعیه قبل از خرید:', 'erfansanat'); ?></span>
                </div>
                <p class="mt-1 text-[12px] leading-6 text-amber-900/90">
                    <?php echo esc_html($beforeSale); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php do_action('woocommerce_single_product_summary'); ?>

        <!-- Purchase / Add to Cart Form or Engineering Spec Matrix / Stock Inquiry -->
        <?php if ($isOnlinePurchasable) : ?>
            <?php if ($product->is_type('variable')) : ?>
                <div class="ese-variable-product-wrap space-y-4 relative z-[1]">
                    <?php woocommerce_variable_add_to_cart(); ?>
                    <button type="button" id="ese-prod-inquiry-btn" data-var-oos-inquiry="true" style="display:none" class="hidden ese-pdp-cta ese-pdp-cta--primary h-12 w-full items-center justify-center gap-2 rounded-2xl text-sm font-black cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <span><?php esc_html_e('استعلام موجودی و زمان تحویل این مدل', 'erfansanat'); ?></span>
                    </button>
                </div>
            <?php else : ?>
                <?php do_action('woocommerce_before_add_to_cart_form'); ?>
                <form class="cart space-y-3 relative z-[1]" action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>" method="post" enctype="multipart/form-data">
                    <?php do_action('woocommerce_before_add_to_cart_button'); ?>

                    <?php
                    $qtyInputId = 'ese-pdp-qty-' . (int) $product->get_id();
                    $qtyMin     = apply_filters('woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product);
                    $qtyMax     = apply_filters('woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product);
                    $qtyVal     = isset($_POST['quantity']) && is_scalar($_POST['quantity']) ? wc_stock_amount(wp_unslash((string) $_POST['quantity'])) : $qtyMin; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- re-display of the posted quantity like WooCommerce core; wc_stock_amount() casts it to a number
                    $hideQtyRow = $product->is_sold_individually() || ((int) $qtyMax > 0 && (int) $qtyMax === (int) $qtyMin);
                    ?>
                    <?php if ($hideQtyRow) : ?>
                        <?php
                        do_action('woocommerce_before_add_to_cart_quantity');
                        woocommerce_quantity_input([
                            'input_id'    => $qtyInputId,
                            'min_value'   => $qtyMin,
                            'max_value'   => $qtyMax,
                            'input_value' => $qtyVal,
                            'classes'     => ['ese-qty-input'],
                        ], $product);
                        do_action('woocommerce_after_add_to_cart_quantity');
                        ?>
                    <?php else : ?>
                        <div class="ese-pdp-qty-row">
                            <label for="<?php echo esc_attr($qtyInputId); ?>" class="text-xs font-extrabold text-slate-700"><?php esc_html_e('تعداد سفارش:', 'erfansanat'); ?></label>
                            <?php
                            do_action('woocommerce_before_add_to_cart_quantity');
                            woocommerce_quantity_input([
                                'input_id'    => $qtyInputId,
                                'min_value'   => $qtyMin,
                                'max_value'   => $qtyMax,
                                'input_value' => $qtyVal,
                                'classes'     => ['ese-qty-input'],
                            ], $product);
                            do_action('woocommerce_after_add_to_cart_quantity');
                            ?>
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>" class="ese-pdp-cta">
                        <span class="ese-pdp-cta-badge">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                        </span>
                        <span><?php echo esc_html(function_exists('es_buy_button_text') ? es_buy_button_text() : __('افزودن به سبد خرید', 'erfansanat')); ?></span>
                        <svg class="ese-pdp-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>

                    <?php do_action('woocommerce_after_add_to_cart_button'); ?>
                </form>
                <?php do_action('woocommerce_after_add_to_cart_form'); ?>
            <?php endif; ?>
        <?php else : ?>
            <?php if ($isOutOfStock) : ?>
                <div class="rounded-xl border border-amber-200/80 bg-amber-50 p-3 text-xs font-extrabold text-amber-900 relative z-[1]">
                    <?php esc_html_e('در حال حاضر موجودی این کالا در انبار به اتمام رسیده و نیازمند استعلام از خط تولید است.', 'erfansanat'); ?>
                </div>
            <?php else : ?>
                <!-- Engineering Spec Matrix (t2-spec-matrix) + Primary Inquiry CTA -->
                <?php
                // FE-7: only what this product declares (IP attribute + certifications); no fixed claims.
                $compliance     = function_exists('es_product_compliance') ? es_product_compliance((int) $productId, $product) : ['ip' => '', 'certs' => ''];
                $complianceText = implode(' · ', array_filter([$compliance['ip'], $compliance['certs']], static fn(string $v): bool => $v !== ''));
                ?>
                <div class="ese-pdp-spec-matrix" aria-label="<?php esc_attr_e('مشخصات سفارش پروژه‌ای', 'erfansanat'); ?>"<?php echo $complianceText === '' ? ' style="grid-template-columns:repeat(2,minmax(0,1fr))"' : ''; ?>>
                    <div class="ese-pdp-spec-cell">
                        <span><?php esc_html_e('نوع فروش', 'erfansanat'); ?></span>
                        <strong><?php esc_html_e('تیراژ و پروژه‌ای', 'erfansanat'); ?></strong>
                    </div>
                    <?php if ($complianceText !== '') : ?>
                    <div class="ese-pdp-spec-cell">
                        <span><?php esc_html_e('استاندارد', 'erfansanat'); ?></span>
                        <strong dir="ltr"><?php echo esc_html($complianceText); ?></strong>
                    </div>
                    <?php endif; ?>
                    <div class="ese-pdp-spec-cell">
                        <span><?php esc_html_e('اسناد مناقصه', 'erfansanat'); ?></span>
                        <strong><?php esc_html_e('ستاد و فاکتور رسمی', 'erfansanat'); ?></strong>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!function_exists('es_is_on') || es_is_on('spd_inquiry_modal_enabled', true)) : ?>
            <?php
            $inquiryCtaLabel = $isOutOfStock
                ? __('استعلام موجودی و زمان تحویل', 'erfansanat')
                : (function_exists('es_opt') && es_opt('btn_inquiry_text') ? (string) es_opt('btn_inquiry_text') : __('استعلام قیمت و مشاوره رسمی', 'erfansanat'));
            ?>
            <button
                type="button"
                id="ese-prod-inquiry-btn"
                class="ese-pdp-cta"
                data-ese-inquiry-trigger="true"
                data-logged-in="<?php echo is_user_logged_in() ? '1' : '0'; ?>"
                aria-haspopup="dialog"
            >
                <span class="ese-pdp-cta-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                </span>
                <span><?php echo esc_html($inquiryCtaLabel); ?></span>
                <svg class="ese-pdp-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Unified Split Utility Capsule -->
        <div class="ese-pdp-split-capsule">
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="ese-pdp-split-link ese-pdp-split-phone">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <span><?php esc_html_e('مشاوره:', 'erfansanat'); ?> <?php echo esc_html($phoneSales); ?></span>
            </a>
            <span class="ese-pdp-split-divider" aria-hidden="true"></span>
            <a href="<?php echo esc_url($cartUrl); ?>" class="ese-pdp-split-link ese-pdp-split-cart">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                <span><?php esc_html_e('سبد خرید', 'erfansanat'); ?></span>
            </a>
        </div>
    </div>

    <?php if (!function_exists('es_is_on') || es_is_on('spd_bento_dock_enabled', true)) : ?>
    <!-- Card B: Detached Guarantee Bento Dock -->
    <div class="ese-pdp-bento-dock">
        <div class="ese-pdp-dock-item">
            <span class="ese-pdp-dock-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
            </span>
            <span class="ese-pdp-dock-title"><?php echo esc_html($warrantyBadgeText); ?></span>
            <span class="ese-pdp-dock-sub"><?php esc_html_e('تضمین کیفیت', 'erfansanat'); ?></span>
        </div>
        <div class="ese-pdp-dock-item">
            <span class="ese-pdp-dock-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/></svg>
            </span>
            <span class="ese-pdp-dock-title"><?php esc_html_e('۵ سال خدمات', 'erfansanat'); ?></span>
            <span class="ese-pdp-dock-sub"><?php esc_html_e('پشتیبانی فنی', 'erfansanat'); ?></span>
        </div>
        <div class="ese-pdp-dock-item">
            <span class="ese-pdp-dock-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
            </span>
            <span class="ese-pdp-dock-title"><?php esc_html_e('ارسال سراسری', 'erfansanat'); ?></span>
            <span class="ese-pdp-dock-sub"><?php esc_html_e('تحویل به پروژه', 'erfansanat'); ?></span>
        </div>
    </div>
    <?php endif; ?>
</div>
