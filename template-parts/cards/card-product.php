<?php
/**
 * Product Card Template Part.
 * Supports Style 1 (Industrial glow), Style 2 (Modern minimal glass), and Style Shop (Reference light card).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = $args['id'] ?? get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

$title     = $args['title'] ?? get_the_title($productId);
$permalink = $args['permalink'] ?? get_permalink($productId);
$thumbId   = (empty($args['image']) && (int) $productId > 0 && function_exists('get_post_thumbnail_id')) ? (int) get_post_thumbnail_id((int) $productId) : 0;
$imgUrl    = $args['image'] ?? (get_the_post_thumbnail_url($productId, 'large') ?: (function_exists('es_asset') ? es_asset('images/light-tree.jpg') : ''));
$renderProdImg = static function (string $extraClass = '') use ($thumbId, $imgUrl, $title): string {
    $attrs = ['alt' => (string) $title, 'loading' => 'lazy', 'decoding' => 'async'];
    if ($extraClass !== '') {
        $attrs['class'] = $extraClass;
    }
    if (function_exists('es_render_image')) {
        return es_render_image($thumbId, (string) $imgUrl, 'large', $attrs);
    }
    $clsAttr = $extraClass !== '' ? ' class="' . esc_attr($extraClass) . '"' : '';
    return '<img src="' . esc_url((string) $imgUrl) . '"' . (function_exists('es_image_size_attributes') ? es_image_size_attributes((string) $imgUrl) : '') . ' alt="' . esc_attr((string) $title) . '" loading="lazy" decoding="async"' . $clsAttr . ' />';
};

// Card style configuration
$cardStyle  = $args['style'] ?? (function_exists('es_opt') ? es_opt('product_card_style', 'style-1') : 'style-1');
$isShopCard = in_array($cardStyle, ['shop', 'card-light', 'style-shop', 'style-light', 'light'], true);
$isStyle2   = ($cardStyle === 'style-2');
$rawProdHeadingTag = (string) ($args['heading_tag'] ?? 'h3');
$prodHeadingTag    = in_array($rawProdHeadingTag, ['h2', 'h3', 'h4'], true) ? $rawProdHeadingTag : 'h3';

// Meta keys
$subtitle  = $args['subtitle'] ?? get_post_meta($productId, 'zireonvan', true);
if (empty($subtitle)) {
    $subtitle = __('مدل‌های صنعتی و سفارشی', 'erfansanat');
}

// IP rating
$cleanIp = $args['ip'] ?? '';
if (empty($cleanIp) && $product) {
    $ipRaw = $product->get_attribute('pa_ip-rating') ?: $product->get_attribute('pa_ip') ?: get_post_meta($productId, 'ip_rating', true);
    if (!empty($ipRaw) && preg_match('/(IP\s*\d{2})/i', $ipRaw, $m)) {
        $cleanIp = strtoupper(str_replace(' ', '', $m[1]));
    } elseif (!empty($ipRaw)) {
        $cleanIp = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($ipRaw) : strip_tags($ipRaw);
    }
}
if (empty($cleanIp)) {
    $cleanIp = function_exists('es_opt') ? (es_opt('badge_ip68_text') ?: __('استاندارد عایق IP68', 'erfansanat')) : __('استاندارد عایق IP68', 'erfansanat');
}

// Voltage attribute or meta
$cleanVoltage = '';
if ($product) {
    $voltRaw = $product->get_attribute('pa_voltage') ?: get_post_meta($productId, 'voltage', true);
    if (!empty($voltRaw)) {
        $cleanVoltage = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($voltRaw) : strip_tags($voltRaw);
    }
}
if (empty($cleanVoltage)) {
    $cleanVoltage = '12V/24V DC';
}

// Shop Theme Options for card behavior & visibility
$isCatalogMode     = function_exists('es_is_on') ? es_is_on('shop_catalog_mode', false) : false;
$hidePrices        = function_exists('es_is_on') ? es_is_on('shop_hide_prices', false) : false;
$hidePriceText     = function_exists('es_opt') ? (string) es_opt('shop_hide_price_text', __('تماس برای قیمت', 'erfansanat')) : __('تماس برای قیمت', 'erfansanat');
$showDiscountBadge = function_exists('es_is_on') ? es_is_on('shop_show_discount_badge', true) : true;
$showOosBadge      = function_exists('es_is_on') ? es_is_on('shop_out_of_stock_badge', true) : true;
$cardShowSku       = function_exists('es_is_on') ? es_is_on('shop_card_show_sku', true) : true;
$cardShowRating    = function_exists('es_is_on') ? es_is_on('shop_card_show_rating', true) : true;
$cardShowViews     = function_exists('es_is_on') ? es_is_on('shop_card_show_views', true) : true;
$cardShowExcerpt   = function_exists('es_is_on') ? es_is_on('shop_card_show_excerpt', true) : true;
$cardShowIp        = function_exists('es_is_on') ? es_is_on('shop_card_show_ip', true) : true;
$cardShowMoq       = function_exists('es_is_on') ? es_is_on('shop_card_show_moq', true) : true;

// Purchasable state and pricing
$isPurchasable = false;
$isOutOfStock  = false;
$discountPct   = 0;
$priceHtml     = '';
$numericPrice  = 0;
$regularPrice  = 0;
$salePrice     = 0;

if ($product) {
    $trueSale      = (string) get_post_meta($productId, 'true_sale', true);
    $isPurchasable = !$isCatalogMode && \ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled($productId) && (method_exists($product, 'get_price') && $product->get_price() !== '');
    $isOutOfStock  = method_exists($product, 'is_in_stock') && !$product->is_in_stock();
    if ($isOutOfStock) {
        $isPurchasable = false;
    }
    if ($isPurchasable && !$hidePrices) {
        $numericPrice = (int) $product->get_price();
        $regularPrice = method_exists($product, 'get_regular_price') ? (int) $product->get_regular_price() : 0;
        $salePrice    = method_exists($product, 'get_sale_price') ? (int) $product->get_sale_price() : 0;
        if ($numericPrice > 0 && method_exists($product, 'get_price_html')) {
            $priceHtml = $product->get_price_html();
        }
        if ($showDiscountBadge && class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager')) {
            $discountPct = \ErfanSanat\Theme\WooCommerce\ShopManager::getDiscountPercent($product);
        }
    }
}

// SKU / Code
$sku = ($product && method_exists($product, 'get_sku')) ? $product->get_sku() : '';
if (empty($sku)) {
    $sku = (string) (get_post_meta($productId, 'gs1_id', true) ?: get_post_meta($productId, 'product_id', true));
}
// #49: no invented ESE-{ID}; with no real code the SKU label/row is hidden.
$cardShowSku = $cardShowSku && $sku !== '';

// Rating & Reviews/Views (genuine data only — never fabricate 4.9 or synthetic views)
$avgRating = ($product && method_exists($product, 'get_average_rating')) ? (float) $product->get_average_rating() : 0.0;
if ($avgRating <= 0.0) {
    $avgRating = (float) get_post_meta($productId, '_kksr_avg', true);
}
$ratingFormatted = $avgRating > 0
    ? (function_exists('number_format_i18n') ? number_format_i18n($avgRating, 2) : number_format($avgRating, 2))
    : '';

$views = (int) (get_post_meta($productId, 'total_views', true) ?: get_post_meta($productId, 'number-viewc', true) ?: get_post_meta($productId, 'total_sales', true));
$viewsFormatted = $views > 0
    ? (function_exists('number_format_i18n') ? number_format_i18n($views) : (string) $views)
    : '';

// Categories
$terms = function_exists('wp_get_post_terms') ? wp_get_post_terms($productId, 'product_cat') : [];
$isErr = function_exists('is_wp_error') ? is_wp_error($terms) : !is_array($terms);
$catNames = (!$isErr && !empty($terms) && function_exists('wp_list_pluck')) ? wp_list_pluck($terms, 'name') : [];
$primaryCatName = !empty($catNames) ? $catNames[0] : '';

// Excerpt
$excerpt = '';
if ($product && method_exists($product, 'get_short_description')) {
    $excerpt = $product->get_short_description();
}
if (empty($excerpt)) {
    $excerpt = get_post_meta($productId, 'about-productt', true) ?: (function_exists('get_the_excerpt') ? get_the_excerpt($productId) : '');
}
$excerpt = trim(preg_replace('/\s+/', ' ', (function_exists('wp_strip_all_tags') ? wp_strip_all_tags($excerpt) : strip_tags($excerpt))));
// No generic fallback sentence: identical text on every card is duplicate content (W4-3).

// Search text for client-side filter
$searchText = trim($title . ' ' . $excerpt . ' ' . implode(' ', $catNames) . ' ' . $sku . ' ' . $cleanIp . ' ' . $cleanVoltage);

// Footer Badge Text
$minOrder = get_post_meta($productId, 'min_order', true);
$footerBadgeText = !empty($minOrder) ? (__('حداقل: ', 'erfansanat') . $minOrder) : ($isPurchasable ? __('حداقل: ۵۰ عدد', 'erfansanat') : __('گارانتی ۲۴ ماهه', 'erfansanat'));

$colSpan     = $args['col_span'] ?? '';
$customDelay = $args['delay'] ?? '0.04';

$newCardStyles   = ['card-1', 'card-2', 'card-3', 'card-6', 'card-9', 'card-10'];
$isNewCardStyle  = in_array($cardStyle, $newCardStyles, true);
$badgeBuyText     = function_exists('es_opt') ? trim((string) es_opt('product_card_badge_buy', __('خرید آنلاین', 'erfansanat'))) : __('خرید آنلاین', 'erfansanat');
$badgeInquiryText = function_exists('es_opt') ? trim((string) es_opt('product_card_badge_inquiry', __('استعلام پروژه', 'erfansanat'))) : __('استعلام پروژه', 'erfansanat');
$badgeOosText     = function_exists('es_opt') ? trim((string) es_opt('product_card_badge_oos', __('ناموجود', 'erfansanat'))) : __('ناموجود', 'erfansanat');
if ($badgeBuyText === '') {
    $badgeBuyText = __('خرید آنلاین', 'erfansanat');
}
if ($badgeInquiryText === '') {
    $badgeInquiryText = __('استعلام پروژه', 'erfansanat');
}
if ($badgeOosText === '') {
    $badgeOosText = __('ناموجود', 'erfansanat');
}
$prodStatusLabel = ($showOosBadge && $isOutOfStock)
    ? $badgeOosText
    : ($isPurchasable ? $badgeBuyText : $badgeInquiryText);
$prodCatLabel    = !empty($primaryCatName) ? $primaryCatName : $subtitle;
$prodArrowSvg    = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left ese-card__ico" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>';

$prodPriceText = __('استعلام قیمت پروژه', 'erfansanat');
if ($hidePrices) {
    $prodPriceText = $hidePriceText ?: __('تماس برای قیمت', 'erfansanat');
} elseif ($isPurchasable && class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager')) {
    $prodPriceText = \ErfanSanat\Theme\WooCommerce\ShopManager::formatCompactProductPrice(
        $productId,
        $product,
        $prodPriceText
    );
} elseif ($regularPrice > 0 && $salePrice > 0 && $regularPrice > $salePrice && function_exists('wc_price')) {
    $rawSalePrice = wc_price($salePrice);
    $prodPriceText = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($rawSalePrice) : strip_tags($rawSalePrice);
} elseif ($priceHtml) {
    $cleanPriceHtml = preg_replace('/<span\b[^>]*\bclass=(["\'])[^"\']*\bscreen-reader-text\b[^"\']*\1[^>]*>.*?<\/span>/is', '', (string) $priceHtml);
    $prodPriceText = trim(function_exists('wp_strip_all_tags') ? wp_strip_all_tags((string) $cleanPriceHtml) : strip_tags((string) $cleanPriceHtml));
}
?>

<?php if ($isNewCardStyle) : ?>
    <div class="<?php echo esc_attr($colSpan); ?> h-full"
         data-product-item="true"
         data-product-purchasable="<?php echo $isPurchasable ? 'true' : 'false'; ?>"
         data-product-price="<?php echo esc_attr((string) $numericPrice); ?>"
         data-product-ip="<?php echo esc_attr($cleanIp); ?>"
         data-product-voltage="<?php echo esc_attr($cleanVoltage); ?>"
         data-product-rating="<?php echo esc_attr((string) $avgRating); ?>"
         data-product-views="<?php echo esc_attr((string) $views); ?>"
         data-product-category="<?php echo esc_attr($primaryCatName); ?>"
         data-product-categories="<?php echo esc_attr(implode(' ', $catNames)); ?>"
         data-product-search-text="<?php echo esc_attr($searchText); ?>"
         data-custom="<?php echo esc_attr($customDelay); ?>">

        <?php if ($cardStyle === 'card-2') : ?>
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--2">
                <?php echo $renderProdImg('ese-card--2__bg'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                <div class="ese-card--2__scrim" aria-hidden="true"></div>
                <div class="ese-card--2__top">
                    <span class="ese-card--2__chip-glass"><?php echo esc_html($prodStatusLabel); ?></span>
                    <?php if ($cardShowIp && !empty($cleanIp)) : ?>
                        <span class="ese-card--2__chip-dark" dir="ltr"><?php echo esc_html($cleanIp); ?></span>
                    <?php endif; ?>
                </div>
                <div class="ese-card--2__panel">
                    <div class="ese-card--2__meta">
                        <span class="ese-card__truncate"><?php echo esc_html($prodCatLabel); ?></span>
                        <?php if ($cardShowSku) : ?>
                            <span dir="ltr"><?php echo esc_html($sku); ?></span>
                        <?php endif; ?>
                    </div>
                    <<?php echo $prodHeadingTag; ?> class="ese-card--2__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <div class="ese-card--2__foot">
                        <span><?php echo esc_html($prodPriceText); ?></span>
                        <span class="ese-card--2__btn"><?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                    </div>
                </div>
            </a>

        <?php elseif ($cardStyle === 'card-3') : ?>
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--3">
                <div class="ese-card--3__media">
                    <div class="ese-card--3__img-wrap">
                        <?php echo $renderProdImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                    </div>
                    <span class="ese-card--3__notch"><?php echo esc_html($prodStatusLabel); ?></span>
                    <?php if ($cardShowIp || $cardShowSku) :
                        $bottomTabText = trim(($cardShowIp ? $cleanIp : '') . ($cardShowIp && $cardShowSku ? ' · ' : '') . ($cardShowSku ? $sku : ''));
                        $bottomTabDir  = 'ltr';
                        include __DIR__ . '/card-3-bottom-tab.php';
                    endif; ?>
                </div>
                <div class="ese-card--3__body">
                    <<?php echo $prodHeadingTag; ?> class="ese-card--3__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <div class="ese-card--3__sub"><?php echo esc_html($prodCatLabel); ?><?php echo $cardShowMoq ? esc_html(' · ' . $footerBadgeText) : ''; ?></div>
                    <div class="ese-card--3__cta">
                        <strong class="ese-card--3__price"><?php echo esc_html($prodPriceText); ?></strong>
                        <span class="ese-card--3__pill"><?php esc_html_e('مشاهده', 'erfansanat'); ?> <?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                    </div>
                </div>
            </a>

        <?php elseif ($cardStyle === 'card-6') : ?>
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--6">
                <div class="ese-card--6__head">
                    <span class="ese-card--6__live"><i></i><?php echo esc_html($prodStatusLabel); ?></span>
                    <?php if ($cardShowSku) : ?>
                        <span class="ese-card--6__id" dir="ltr"><?php echo esc_html($sku); ?></span>
                    <?php endif; ?>
                </div>
                <div class="ese-card--6__media">
                    <?php echo $renderProdImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                </div>
                <<?php echo $prodHeadingTag; ?> class="ese-card--6__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                <div class="ese-card--6__specs">
                    <div class="ese-card--6__cell"><span><?php esc_html_e('حفاظت محیطی', 'erfansanat'); ?></span><strong dir="ltr"><?php echo esc_html($cleanIp); ?></strong></div>
                    <div class="ese-card--6__cell"><span><?php esc_html_e('شرایط سفارش', 'erfansanat'); ?></span><strong><?php echo esc_html($footerBadgeText); ?></strong></div>
                </div>
                <div class="ese-card--6__cta">
                    <div class="ese-card--6__btn">
                        <span><?php echo esc_html($prodPriceText); ?></span>
                        <span style="display:inline-flex;align-items:center;gap:4px;"><?php esc_html_e('بررسی فنی', 'erfansanat'); ?> <?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                    </div>
                </div>
            </a>

        <?php elseif ($cardStyle === 'card-9') : ?>
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--9">
                <div class="ese-card--9__media">
                    <?php echo $renderProdImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                    <span class="ese-card--9__pill-top"><?php echo esc_html($prodStatusLabel); ?><?php echo ($cardShowIp && !empty($cleanIp)) ? esc_html(' · ' . $cleanIp) : ''; ?></span>
                </div>
                <div class="ese-card--9__body">
                    <<?php echo $prodHeadingTag; ?> class="ese-card--9__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <div class="ese-card--9__sub"><?php echo esc_html($prodCatLabel); ?></div>
                    <div class="ese-card--9__foot">
                        <span class="ese-card--9__chip"><?php echo esc_html($prodPriceText); ?></span>
                        <span class="ese-card--9__orb"><?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                    </div>
                </div>
            </a>

        <?php elseif ($cardStyle === 'card-10') : ?>
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--10">
                <div class="ese-card--10__media">
                    <?php echo $renderProdImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                    <div class="ese-card--10__curtain">
                        <div class="ese-card--10__curtain-cta"><?php echo esc_html($prodStatusLabel); ?> <?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></div>
                    </div>
                </div>
                <div class="ese-card--10__body">
                    <div class="ese-card--10__top">
                        <span class="ese-card__truncate"><?php echo esc_html($prodCatLabel); ?></span>
                        <?php if ($cardShowIp && !empty($cleanIp)) : ?>
                            <span dir="ltr"><?php echo esc_html($cleanIp); ?></span>
                        <?php endif; ?>
                    </div>
                    <<?php echo $prodHeadingTag; ?> class="ese-card--10__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <div class="ese-card--10__foot">
                        <span><?php echo $cardShowSku ? esc_html($sku) : esc_html($footerBadgeText); ?></span>
                        <strong><?php echo esc_html($prodPriceText); ?></strong>
                    </div>
                </div>
            </a>

        <?php else : ?>
            <!-- Style 1 (card-1): Architectural Clean -->
            <a href="<?php echo esc_url($permalink); ?>" class="ese-card ese-card--1">
                <div class="ese-card--1__media">
                    <?php echo $renderProdImg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                    <span class="ese-card--1__badge-tl"><?php echo esc_html($prodStatusLabel); ?></span>
                    <?php if (!empty($prodCatLabel)) : ?>
                        <span class="ese-card--1__badge-br ese-card__truncate"><?php echo esc_html($prodCatLabel); ?></span>
                    <?php endif; ?>
                    <?php if ($cardShowIp && !empty($cleanIp)) : ?>
                        <span class="ese-card--1__badge-bl" dir="ltr"><?php echo esc_html($cleanIp); ?></span>
                    <?php endif; ?>
                </div>
                <div class="ese-card--1__body">
                    <div class="ese-card--1__meta">
                        <span><?php echo $cardShowSku ? esc_html($sku) : esc_html($prodCatLabel); ?></span>
                        <?php if ($cardShowRating && $ratingFormatted !== '') : ?>
                            <span>★ <?php echo esc_html($ratingFormatted); ?></span>
                        <?php endif; ?>
                    </div>
                    <<?php echo $prodHeadingTag; ?> class="ese-card--1__title ese-card__line-clamp-2"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <?php if ($cardShowExcerpt && $excerpt !== '') : ?>
                        <p class="ese-card--1__desc ese-card__line-clamp-2"><?php echo esc_html($excerpt); ?></p>
                    <?php endif; ?>
                    <div class="ese-card--1__foot">
                        <span class="ese-card--1__price"><?php echo esc_html($prodPriceText); ?></span>
                        <span style="display:inline-flex;align-items:center;gap:4px;"><?php esc_html_e('جزئیات', 'erfansanat'); ?> <?php echo $prodArrowSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG literal ?></span>
                    </div>
                </div>
            </a>
        <?php endif; ?>
    </div>

<?php elseif ($isShopCard) : ?>
    <!-- Style Shop: Reference White Card (card-light) -->
    <div class="<?php echo esc_attr($colSpan); ?>" 
         data-product-item="true"
         data-product-purchasable="<?php echo $isPurchasable ? 'true' : 'false'; ?>"
         data-product-price="<?php echo esc_attr((string)$numericPrice); ?>"
         data-product-ip="<?php echo esc_attr($cleanIp); ?>"
         data-product-voltage="<?php echo esc_attr($cleanVoltage); ?>"
         data-product-rating="<?php echo esc_attr((string)$avgRating); ?>"
         data-product-views="<?php echo esc_attr((string)$views); ?>"
         data-product-category="<?php echo esc_attr($primaryCatName); ?>"
         data-product-categories="<?php echo esc_attr(implode(' ', $catNames)); ?>"
         data-product-search-text="<?php echo esc_attr($searchText); ?>"
         data-custom="<?php echo esc_attr($customDelay); ?>">
        
        <a href="<?php echo esc_url($permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem] hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
            <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-slate-100">
                <?php echo $renderProdImg('absolute inset-0 h-full w-full object-cover object-center transition-transform duration-[1.2s] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110 ' . (($showOosBadge && $isOutOfStock) ? 'opacity-65 grayscale-[40%]' : '')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
                
                <div class="absolute inset-x-3.5 top-3.5 flex items-start justify-between gap-2 pointer-events-none">
                    <?php if (!empty($primaryCatName)) : ?>
                        <span class="max-w-[55%] truncate rounded-full bg-emerald-950/80 px-3 py-1 text-[10.5px] font-bold text-emerald-100 backdrop-blur-md">
                            <?php echo esc_html($primaryCatName); ?>
                        </span>
                    <?php else : ?>
                        <span></span>
                    <?php endif; ?>

                    <?php if ($showOosBadge && $isOutOfStock) : ?>
                        <span class="shrink-0 rounded-full bg-slate-700/90 px-3 py-1 text-[10.5px] font-bold text-white backdrop-blur-md">
                            <?php esc_html_e('ناموجود', 'erfansanat'); ?>
                        </span>
                    <?php elseif ($isPurchasable) : ?>
                        <span class="shrink-0 rounded-full bg-emerald-600 px-3 py-1 text-[10.5px] font-bold text-white shadow-lg shadow-emerald-600/25 backdrop-blur-md">
                            🛒 <?php echo esc_html($badgeBuyText); ?>
                        </span>
                    <?php else : ?>
                        <span class="shrink-0 rounded-full bg-slate-900/80 px-3 py-1 text-[10.5px] font-bold text-slate-200 backdrop-blur-md">
                            📞 <?php echo esc_html($badgeInquiryText); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($discountPct > 0) : ?>
                    <span class="absolute bottom-3 right-3.5 rounded-lg bg-rose-600 px-2.5 py-0.5 text-[10.5px] font-black text-white shadow-md">
                        <?php echo esc_html($discountPct . __('٪ تخفیف', 'erfansanat')); ?>
                    </span>
                <?php endif; ?>

                <?php if ($cardShowIp && !empty($cleanIp)) : ?>
                    <span class="absolute bottom-3 left-3.5 rounded-lg bg-white/95 px-2 py-0.5 font-mono text-[10.5px] font-black text-emerald-900 shadow-xs" dir="ltr">
                        <?php echo esc_html($cleanIp); ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="flex flex-1 flex-col gap-2.5 p-5">
                <?php if ($cardShowSku || $cardShowRating || $cardShowViews) : ?>
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                        <?php if ($cardShowSku) : ?>
                            <span class="font-mono text-slate-500" dir="ltr">
                                <?php echo esc_html($sku); ?>
                            </span>
                        <?php else : ?>
                            <span></span>
                        <?php endif; ?>
                        <span class="flex items-center gap-2.5">
                            <?php if ($cardShowRating && $ratingFormatted !== '') : ?>
                                <span class="flex items-center gap-1 text-amber-600">
                                    <svg class="lucide lucide-star h-3.5 w-3.5 shrink-0 fill-amber-400 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                    <span class="tabular-nums font-semibold"><?php echo esc_html($ratingFormatted); ?></span>
                                </span>
                            <?php endif; ?>
                            <?php if ($cardShowViews && $viewsFormatted !== '') : ?>
                                <span class="flex items-center gap-1">
                                    <svg class="lucide lucide-eye h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <span class="tabular-nums font-semibold"><?php echo esc_html($viewsFormatted); ?></span>
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="flex items-start justify-between gap-2">
                    <<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?> class="line-clamp-2 min-h-[3.5rem] text-[15.5px] leading-7 font-extrabold text-slate-900 group-hover:text-emerald-700 transition-colors">
                        <?php echo esc_html($title); ?>
                    </<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-emerald-200 bg-emerald-50 text-emerald-700 transition-all duration-400 group-hover:rotate-45 group-hover:bg-emerald-600 group-hover:text-white">
                        <svg class="lucide lucide-arrow-up-left h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17V7h10M17 17 7 7"></path></svg>
                    </span>
                </div>

                <?php if ($cardShowExcerpt && $excerpt !== '') : ?>
                    <p class="line-clamp-2 text-[12.5px] leading-6 text-slate-600">
                        <?php echo esc_html($excerpt); ?>
                    </p>
                <?php endif; ?>

                <div class="mt-auto border-t border-slate-100 pt-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <?php if ($hidePrices) : ?>
                                <div class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[12px] font-extrabold text-slate-700">
                                    <span><?php echo esc_html($hidePriceText ?: __('تماس برای قیمت', 'erfansanat')); ?></span>
                                </div>
                            <?php elseif ($regularPrice > 0 && $salePrice > 0 && $regularPrice > $salePrice && function_exists('wc_price')) : ?>
                                <div class="text-[11px] font-semibold text-slate-500 line-through">
                                    <?php echo wc_price($regularPrice); ?>
                                </div>
                                <div class="text-[14px] font-black text-emerald-700">
                                    <?php echo wc_price($salePrice); ?>
                                </div>
                            <?php elseif ($priceHtml) : ?>
                                <div class="text-[14px] font-black text-emerald-700">
                                    <?php echo wp_kses_post($priceHtml); ?>
                                </div>
                            <?php else : ?>
                                <div class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-[12.5px] font-extrabold text-emerald-800 border border-emerald-200/60 transition-colors group-hover:bg-emerald-100/80 group-hover:border-emerald-300">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                    <span><?php esc_html_e('استعلام قیمت پروژه', 'erfansanat'); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($cardShowMoq) : ?>
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-[10.5px] font-bold text-slate-600">
                                <?php echo esc_html($footerBadgeText); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </a>
    </div>

<?php elseif ($isStyle2) : ?>
    <!-- Style 2: Modern Minimal Glass Layout -->
    <div class="<?php echo esc_attr($colSpan); ?>" data-custom="<?php echo esc_attr($customDelay); ?>">
        <a href="<?php echo esc_url($permalink); ?>" class="card-glow group relative flex h-full min-h-[260px] sm:min-h-[295px] flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-950 p-3.5 sm:p-4 card-product--style-2 <?php echo $colSpan ? 'min-h-[320px] sm:min-h-[380px]' : ''; ?>">
            <?php echo $renderProdImg('absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
            
            <?php if ($isPurchasable) : ?>
                <div class="relative z-10 flex justify-end">
                    <span class="rounded-lg bg-emerald-600/95 px-2.5 py-1 text-[10.5px] font-extrabold text-white shadow-md backdrop-blur-xs"><?php echo esc_html($badgeBuyText); ?></span>
                </div>
            <?php else : ?>
                <div class="relative z-10"></div>
            <?php endif; ?>

            <div class="relative z-10 mt-auto rounded-2xl border border-white/15 bg-slate-950/50 p-3 sm:p-3.5 backdrop-blur-md shadow-lg shadow-black/20 transition-all duration-300 group-hover:bg-slate-950/65 group-hover:border-white/25">
                <div class="es-card-title-row flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11.5px] font-bold text-emerald-400"><?php echo esc_html($subtitle); ?></span>
                            <?php if ($priceHtml) : ?>
                                <span class="font-extrabold text-emerald-300 text-xs tabular-nums"><?php echo wp_kses_post($priceHtml); ?></span>
                            <?php endif; ?>
                        </div>
                        <<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?> class="mt-0.5 text-base font-black tracking-tight text-white sm:text-lg truncate block whitespace-nowrap overflow-hidden text-ellipsis" title="<?php echo esc_attr($title); ?>">
                            <?php echo esc_html($title); ?>
                        </<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur-md transition-all duration-300 group-hover:scale-105 group-hover:border-emerald-400 group-hover:bg-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                    </span>
                </div>
            </div>
        </a>
    </div>

<?php else : ?>
    <!-- Style 1: Industrial Dark Card Layout -->
    <div class="<?php echo esc_attr($colSpan); ?>" data-custom="<?php echo esc_attr($customDelay); ?>">
        <a href="<?php echo esc_url($permalink); ?>" class="card-glow group relative flex h-full min-h-[260px] sm:min-h-[295px] flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-950 p-5 sm:p-6 card-product--style-1 <?php echo $colSpan ? 'min-h-[320px] sm:min-h-[380px]' : ''; ?>">
            <?php echo $renderProdImg('absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from es_render_image() or esc_url()/esc_attr() in the closure above ?>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/45 to-slate-950/20"></div>
            
            <div class="relative z-10 flex items-center justify-between gap-2">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-white/25 bg-slate-950/60 text-white backdrop-blur-md transition-colors duration-300 group-hover:border-emerald-400 group-hover:bg-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </span>
                <div class="flex items-center gap-2 text-[11px] font-bold text-white/90">
                    <?php if ($isPurchasable) : ?>
                        <span class="rounded-lg bg-emerald-600/90 px-2.5 py-1 text-[10.5px] font-extrabold text-white backdrop-blur-xs"><?php echo esc_html($badgeBuyText); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($cleanIp)) : ?>
                        <span class="rounded-lg border border-white/20 bg-slate-950/60 px-2 py-0.5 font-mono text-[10.5px] font-bold text-emerald-300 backdrop-blur-xs"><?php echo esc_html($cleanIp); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php
            $cardDesc = isset($args['desc']) ? trim((string) $args['desc']) : '';
            if ($cardDesc === '' && $productId) {
                $cardDesc = trim((string) get_post_meta($productId, 'factory_feature', true));
            }
            if ($cardDesc === '') {
                $cardDesc = __('تولید کارخانه با عایق‌بندی تزریق مستقیم پلیمری', 'erfansanat');
            }
            ?>
            <div class="relative z-10 mt-auto pt-12">
                <div class="text-[11.5px] font-bold text-emerald-300"><?php echo esc_html($subtitle); ?></div>
                <<?php echo $prodHeadingTag; ?> class="mt-1 text-lg font-black tracking-tight text-white sm:text-xl"><?php echo esc_html($title); ?></<?php echo $prodHeadingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heading tag whitelisted to h2/h3/h4 above ?>>
                <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-white/15 pt-2.5 text-[11.5px] font-medium text-slate-300">
                    <span class="truncate" title="<?php echo esc_attr($cardDesc); ?>"><?php echo esc_html($cardDesc); ?></span>
                    <?php if ($priceHtml) : ?>
                        <span class="shrink-0 font-extrabold text-emerald-300 tabular-nums"><?php echo wp_kses_post($priceHtml); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
    </div>
<?php endif; ?>
