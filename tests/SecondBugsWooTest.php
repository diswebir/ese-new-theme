<?php
/**
 * Regression Tests for Second Bugs — Lane C (WooCommerce / Storefront)
 *
 * Covers WOO-01 through WOO-25 (except deferred / needs-user items) and FE-05 CSS.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

$passed = 0;
$failed = 0;

function woo_bug_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
        $failed++;
    }
}

$themeDir = dirname(__DIR__);

echo "\n=== Second Bugs Regression Suite: WooCommerce / Storefront ===\n\n";

// ---------------------------------------------------------------------------
// WOO-01: cart.php has standard WC cart.js classes (.woocommerce-cart-form__contents, .cart_item, .product-remove)
// ---------------------------------------------------------------------------
$cartPhp = file_get_contents($themeDir . '/woocommerce/cart/cart.php') ?: '';
woo_bug_assert(
    str_contains($cartPhp, 'woocommerce-cart-form__contents'),
    'WOO-01: cart.php has .woocommerce-cart-form__contents on items wrapper'
);
woo_bug_assert(
    str_contains($cartPhp, 'woocommerce-cart-form__cart-item')
        && str_contains($cartPhp, "apply_filters('woocommerce_cart_item_class', 'cart_item'"),
    'WOO-01: cart.php item row has .woocommerce-cart-form__cart-item and woocommerce_cart_item_class filter'
);
woo_bug_assert(
    str_contains($cartPhp, '<div class="product-remove">'),
    'WOO-01: cart.php wraps remove link inside .product-remove'
);

// ---------------------------------------------------------------------------
// WOO-02: Guard WC_Cart::get_item_product_name() with method_exists()
// ---------------------------------------------------------------------------
woo_bug_assert(
    str_contains($cartPhp, "method_exists(WC()->cart, 'get_item_product_name')")
        && str_contains($cartPhp, '$_product->get_name()'),
    'WOO-02: cart.php guards get_item_product_name() with method_exists() fallback'
);

// ---------------------------------------------------------------------------
// WOO-04: view-order.php reads WP_Comment fields (comment_content, comment_date)
// ---------------------------------------------------------------------------
$viewOrderPhp = file_get_contents($themeDir . '/woocommerce/myaccount/view-order.php') ?: '';
woo_bug_assert(
    str_contains($viewOrderPhp, '$note->comment_content')
        && str_contains($viewOrderPhp, '$note->comment_date')
        && str_contains($viewOrderPhp, 'date_i18n('),
    'WOO-04: view-order.php reads WP_Comment->comment_content and comment_date with date_i18n()'
);

// ---------------------------------------------------------------------------
// WOO-05: @media print scopes visibility to body.woocommerce-view-order and targets .es-view-order
// ---------------------------------------------------------------------------
$wooCss = file_get_contents($themeDir . '/assets/css/woocommerce-custom.css') ?: '';
woo_bug_assert(
    str_contains($wooCss, 'body.woocommerce-view-order *')
        && str_contains($wooCss, 'body.woocommerce-view-order .es-view-order')
        && !str_contains($wooCss, '.es-view-order-card'),
    'WOO-05: woocommerce-custom.css @media print targets body.woocommerce-view-order and .es-view-order'
);

// ---------------------------------------------------------------------------
// WOO-06: ShopManager::filterIsPurchasable checks ProductMetaboxes::saleMode() === 'false'
// ---------------------------------------------------------------------------
$shopMgrPhp = file_get_contents($themeDir . '/inc/WooCommerce/ShopManager.php') ?: '';
woo_bug_assert(
    str_contains($shopMgrPhp, "ProductMetaboxes::saleMode(")
        && str_contains($shopMgrPhp, "=== 'false'"),
    'WOO-06: ShopManager::filterIsPurchasable blocks inquiry-only products (true_sale = false)'
);

// ---------------------------------------------------------------------------
// WOO-07: archive-product.php uses es_clean_phone() for $contactPhoneClean
// ---------------------------------------------------------------------------
$archiveProductPhp = file_get_contents($themeDir . '/woocommerce/archive-product.php') ?: '';
woo_bug_assert(
    str_contains($archiveProductPhp, 'es_clean_phone((string) $contactPhone)')
        && !str_contains($archiveProductPhp, "\$contactPhoneClean = preg_replace('/[^0-9+]/', '', \$contactPhone);"),
    'WOO-07: archive-product.php normalizes Persian digits in $contactPhoneClean via es_clean_phone()'
);

// ---------------------------------------------------------------------------
// WOO-09: archive-product.php separates $isProductCat from other product taxonomies
// ---------------------------------------------------------------------------
$archiveProductPhp = file_get_contents($themeDir . '/woocommerce/archive-product.php') ?: '';
woo_bug_assert(
    str_contains($archiveProductPhp, "\$isProductCat  = is_tax('product_cat');")
        && str_contains($archiveProductPhp, 'data-archive-category="<?php echo ($isProductCat && $currentTerm)')
        && str_contains($archiveProductPhp, '$heroTaxonomy    = ($currentTerm && !empty($currentTerm->taxonomy))'),
    'WOO-09: archive-product.php separates $isProductCat for data-archive-category and uses $currentTerm->taxonomy in hero slider'
);

// ---------------------------------------------------------------------------
// WOO-08: account-auth.js binds password toggles even when #customer_login is absent
// ---------------------------------------------------------------------------
$accountAuthJs = file_get_contents($themeDir . '/assets/js/account-auth.js') ?: '';
woo_bug_assert(
    !str_contains($accountAuthJs, "if (!card) {\n            return;\n        }")
        && !str_contains($accountAuthJs, "if (!card) {\r\n            return;\r\n        }")
        && str_contains($accountAuthJs, '.ese-auth-card [data-es-toggle-password]'),
    'WOO-08: account-auth.js binds [data-es-toggle-password] on .ese-auth-card without #customer_login early return'
);

// ---------------------------------------------------------------------------
// WOO-11: orders.php guards null get_date_created() and renders actions on mobile
// ---------------------------------------------------------------------------
$ordersPhp = file_get_contents($themeDir . '/woocommerce/myaccount/orders.php') ?: '';
woo_bug_assert(
    !str_contains($ordersPhp, '$order->get_date_created()->date')
        && !str_contains($ordersPhp, '$order->get_date_created()->date_i18n')
        && str_contains($ordersPhp, '$mobileActions = function_exists(\'wc_get_account_orders_actions\')'),
    'WOO-11: orders.php guards null get_date_created() and renders wc_get_account_orders_actions() in mobile cards'
);

// ---------------------------------------------------------------------------
// WOO-12: woocommerce-custom.css does not override MyAccount nav flex or content padding
// ---------------------------------------------------------------------------
$wooCss = file_get_contents($themeDir . '/assets/css/woocommerce-custom.css') ?: '';
preg_match('/\.woocommerce\s+\.woocommerce-MyAccount-navigation\s*\{([^}]*)\}/s', $wooCss, $navCssMatch);
$navCssBlock = $navCssMatch[1] ?? '';
preg_match('/\.woocommerce\s+\.woocommerce-MyAccount-content\s*\{([^}]*)\}/s', $wooCss, $contentCssMatch);
$contentCssBlock = $contentCssMatch[1] ?? '';
woo_bug_assert(
    $navCssBlock !== ''
        && !str_contains($navCssBlock, 'display: block')
        && !str_contains($navCssBlock, 'padding:'),
    'WOO-12: .woocommerce-MyAccount-navigation CSS does not force display: block or padding'
);
woo_bug_assert(
    $contentCssBlock !== ''
        && !str_contains($contentCssBlock, 'padding:'),
    'WOO-12: .woocommerce-MyAccount-content CSS does not force padding !important'
);

// ---------------------------------------------------------------------------
// WOO-14: form-edit-address.php renders edit header only inside else branch
// ---------------------------------------------------------------------------
$editAddrPhp = file_get_contents($themeDir . '/woocommerce/myaccount/form-edit-address.php') ?: '';
$elsePos = strpos($editAddrPhp, '<?php else : ?>');
$titlePos = strpos($editAddrPhp, '<?php echo esc_html($page_title); ?>');
woo_bug_assert(
    $elsePos !== false && $titlePos !== false && $titlePos > $elsePos,
    'WOO-14: form-edit-address.php renders edit header only inside the else (!$load_address) branch'
);

// ---------------------------------------------------------------------------
// WOO-15: My Account templates use wc_get_page_permalink('shop') and es_fa_num()
// ---------------------------------------------------------------------------
foreach (['dashboard.php', 'form-login.php', 'my-account.php', 'navigation.php'] as $maFile) {
    $maSrc = file_get_contents($themeDir . '/woocommerce/myaccount/' . $maFile) ?: '';
    woo_bug_assert(
        !str_contains($maSrc, 'es_wc_shop_url') && !str_contains($maSrc, 'es_persian_digits'),
        "WOO-15: myaccount/{$maFile} does not reference undefined es_wc_shop_url() or es_persian_digits()"
    );
}

// ---------------------------------------------------------------------------
// WOO-17: single-product.js tracks currentStep on Enter, and inquiry-modal/dashboard avoid invalid role="tablist"
// ---------------------------------------------------------------------------
$singleProdJs = file_get_contents($themeDir . '/assets/js/single-product.js') ?: '';
$inquiryModalPhp = file_get_contents($themeDir . '/template-parts/product/inquiry-modal.php') ?: '';
$dashboardPhp = file_get_contents($themeDir . '/woocommerce/myaccount/dashboard.php') ?: '';
woo_bug_assert(
    str_contains($singleProdJs, 'let currentStep = 1;')
        && str_contains($singleProdJs, 'if (currentStep === 1)'),
    'WOO-17: single-product.js tracks currentStep and advances to step 2 on Enter in step 1'
);
woo_bug_assert(
    !str_contains($inquiryModalPhp, 'role="tablist"')
        && str_contains($inquiryModalPhp, '<ol class="es-inquiry-stepper')
        && !str_contains($dashboardPhp, 'role="tablist"'),
    'WOO-17: inquiry-modal.php uses <ol> stepper and dashboard.php filter uses role="group" instead of invalid role="tablist"'
);

// ---------------------------------------------------------------------------
// WOO-19: archive-product.php renders mobile drawer categories directly when shop_sidebar_mode === 'hidden'
// ---------------------------------------------------------------------------
$archiveProductPhp = file_get_contents($themeDir . '/woocommerce/archive-product.php') ?: '';
woo_bug_assert(
    str_contains($archiveProductPhp, "if (\$shopSidebarMode === 'hidden')")
        && str_contains($archiveProductPhp, '$isActiveMobile = ($isProductCat && $currentTermId === $cat->term_id);'),
    'WOO-19: archive-product.php renders mobile drawer categories directly when sidebar is hidden'
);

// ---------------------------------------------------------------------------
// WOO-20: single-product.php related products query respects exclude-from-catalog and shop_hide_out_of_stock
// ---------------------------------------------------------------------------
$singleProductPhp = file_get_contents($themeDir . '/woocommerce/single-product.php') ?: '';
woo_bug_assert(
    str_contains($singleProductPhp, "visIds['exclude-from-catalog']")
        && str_contains($singleProductPhp, 'shop_hide_out_of_stock')
        && str_contains($singleProductPhp, "visIds['outofstock']"),
    'WOO-20: single-product.php related products excludes catalog-hidden and out-of-stock products'
);

// ---------------------------------------------------------------------------
// WOO-21: dashboard.php handles cancelled/failed/refunded order status without showing step 2
// ---------------------------------------------------------------------------
$dashboardPhp = file_get_contents($themeDir . '/woocommerce/myaccount/dashboard.php') ?: '';
woo_bug_assert(
    str_contains($dashboardPhp, "in_array(\$latestOrderStatus, ['cancelled', 'failed', 'refunded'], true)")
        && str_contains($dashboardPhp, '$activeStep = -1;')
        && str_contains($dashboardPhp, 'if ($activeStep === -1)'),
    'WOO-21: dashboard.php hides 4-step factory progress for cancelled/failed/refunded orders'
);

// ---------------------------------------------------------------------------
// WOO-22: gallery.php uses unified $galleryItems for sequential thumbnail indices
// ---------------------------------------------------------------------------
$galleryPhp = file_get_contents($themeDir . '/template-parts/product/gallery.php') ?: '';
woo_bug_assert(
    str_contains($galleryPhp, '$galleryItems   = [];')
        && str_contains($galleryPhp, 'foreach ($galleryItems as $item)')
        && !str_contains($galleryPhp, 'foreach ($galleryIds as $i => $gId)'),
    'WOO-22: gallery.php builds unified $galleryItems so thumbnail data-index matches $allProductImgs'
);

// ---------------------------------------------------------------------------
// FE-05 (CSS part): woocommerce-custom.css disables es-timeline-pulse under prefers-reduced-motion
// ---------------------------------------------------------------------------
$wooCss = file_get_contents($themeDir . '/assets/css/woocommerce-custom.css') ?: '';
woo_bug_assert(
    (bool) preg_match('/@media\s*\(\s*prefers-reduced-motion:\s*reduce\s*\)\s*\{.*?\.es-order-timeline-step\.active\s+\.relative\s*>\s*span\.relative\s*\{\s*animation:\s*none/s', $wooCss),
    'FE-05: woocommerce-custom.css disables es-timeline-pulse under prefers-reduced-motion: reduce'
);

// ---------------------------------------------------------------------------
// WOO-23: archive-product.php binds for/id/aria-label on price slider and IP/voltage filters
// ---------------------------------------------------------------------------
$archiveProductPhp = file_get_contents($themeDir . '/woocommerce/archive-product.php') ?: '';
woo_bug_assert(
    str_contains($archiveProductPhp, 'id="es-shop-price-range"')
        && str_contains($archiveProductPhp, 'for="es-shop-ip-filter"')
        && str_contains($archiveProductPhp, 'for="es-shop-voltage-filter"')
        && str_contains($archiveProductPhp, 'id="es-shop-mobile-price-range"')
        && str_contains($archiveProductPhp, 'for="es-shop-mobile-ip-filter"')
        && str_contains($archiveProductPhp, 'for="es-shop-mobile-voltage-filter"'),
    'WOO-23: archive-product.php connects label for/id and aria-label on desktop and mobile filters'
);

// ---------------------------------------------------------------------------
// WOO-24: quantity-input.php omits invalid HTML5 attributes (size on number, empty max) and hides +/- on readonly
// ---------------------------------------------------------------------------
$qtyInputPhp = file_get_contents($themeDir . '/woocommerce/global/quantity-input.php') ?: '';
woo_bug_assert(
    str_contains($qtyInputPhp, "if (in_array(\$type, ['text', 'search', 'tel', 'url', 'email', 'password'], true))")
        && str_contains($qtyInputPhp, 'if (0 < $max_value)')
        && substr_count($qtyInputPhp, 'if (!$readonly)') >= 3,
    'WOO-24: quantity-input.php guards size/max attributes and omits +/- buttons when readonly'
);

// ---------------------------------------------------------------------------
// WOO-25: cart-modal.php resolves parent ID for variations; auth-modal.php removes novalidate and fires woocommerce_login_form
// ---------------------------------------------------------------------------
$cartModalPhp = file_get_contents($themeDir . '/template-parts/header/cart-modal.php') ?: '';
$authModalPhp = file_get_contents($themeDir . '/template-parts/header/auth-modal.php') ?: '';
woo_bug_assert(
    str_contains($cartModalPhp, 'get_parent_id')
        && str_contains($cartModalPhp, 'get_the_terms($catProductId'),
    'WOO-25: cart-modal.php resolves parent product ID for variation categories'
);
woo_bug_assert(
    !str_contains($authModalPhp, 'novalidate')
        && str_contains($authModalPhp, "do_action('woocommerce_login_form')"),
    'WOO-25: auth-modal.php omits novalidate and triggers woocommerce_login_form hook'
);

echo "\n=== Result: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
