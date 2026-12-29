<?php
/**
 * WooCommerce Shop Management Engine.
 * Powers shop-wide pricing, catalog mode, stock visibility, sorting, and card helpers
 * controlled from Theme Options -> فروشگاه و محصولات.
 *
 * @package ErfanSanat\Theme\WooCommerce
 */

namespace ErfanSanat\Theme\WooCommerce;

defined('ABSPATH') || exit;

class ShopManager {

    /**
     * Allowed catalog orderby keys.
     */
    protected const ALLOWED_ORDERBY = ['menu_order', 'date', 'price', 'price-desc', 'popularity'];

    /**
     * Register all WooCommerce shop filters and query hooks.
     */
    public static function init(): void {
        if (!function_exists('add_filter')) {
            return;
        }

        // Pricing & variable price shortening
        add_filter('woocommerce_variable_price_html', [__CLASS__, 'filterVariablePriceHtml'], 20, 2);
        add_filter('woocommerce_variable_sale_price_html', [__CLASS__, 'filterVariablePriceHtml'], 20, 2);
        add_filter('woocommerce_get_price_html', [__CLASS__, 'filterGeneralPriceHtml'], 25, 2);

        // Catalog mode (disable online purchasing)
        add_filter('woocommerce_is_purchasable', [__CLASS__, 'filterIsPurchasable'], 20, 2);

        // Shop pagination & default ordering
        add_filter('loop_shop_per_page', [__CLASS__, 'filterShopPerPage'], 20);
        add_filter('woocommerce_default_catalog_orderby', [__CLASS__, 'filterDefaultOrderby'], 20);

        // Out-of-stock visibility & sorting
        add_filter('woocommerce_product_query_meta_query', [__CLASS__, 'filterOutOfStockMetaQuery'], 20, 2);
        add_filter('posts_clauses', [__CLASS__, 'filterOutOfStockLast'], 20, 2);

        add_action('woocommerce_product_query', [__CLASS__, 'applyArchiveFilterQuery'], 20);
    }

    /** Keep the archive and AJAX on the same matcher, including legacy product metadata. */
    public static function applyArchiveFilterQuery($query): void {
        if (!is_object($query) || !method_exists($query, 'is_main_query') || !$query->is_main_query() || is_admin()) {
            return;
        }
        $isProductQuery = (string) $query->get('post_type') === 'product'
            || (function_exists('is_shop') && (is_shop() || is_product_taxonomy()));
        if (!$isProductQuery) {
            return;
        }

        $filters = array_filter(array_intersect_key($_GET, array_flip(['es_q', 'purchase_mode', 'max_price', 'ip', 'voltage', 'es_sort'])), 'is_scalar');
        foreach (['purchase_mode', 'ip', 'voltage', 'es_sort'] as $key) {
            if (in_array(strtolower((string) ($filters[$key] ?? '')), ['', 'all', 'default'], true)) {
                unset($filters[$key]);
            }
        }
        if (isset($filters['es_q']) && trim((string) $filters['es_q']) === '') {
            unset($filters['es_q']);
        }
        if (isset($filters['max_price']) && (int) $filters['max_price'] <= 0) {
            unset($filters['max_price']);
        }
        if (self::isPriceFilteringDisabled()) {
            unset($filters['max_price']);
            if (in_array((string) ($filters['es_sort'] ?? ''), ['price-asc', 'price-desc'], true)) {
                unset($filters['es_sort']);
            }
        }
        if ($filters === []) {
            return;
        }
        $filters['s'] = $filters['es_q'] ?? '';
        $filters['sort'] = $filters['es_sort'] ?? 'default';
        $filters['category'] = $query->get('product_cat');
        if (empty($filters['category'])) {
            $tagSlug = (string) $query->get('product_tag');
            if ($tagSlug !== '') {
                $filters['taxonomy'] = 'product_tag';
                $filters['term']     = $tagSlug;
            } elseif (function_exists('is_product_taxonomy') && is_product_taxonomy() && function_exists('get_queried_object')) {
                $queried = get_queried_object();
                if (is_object($queried) && !empty($queried->taxonomy) && !empty($queried->slug)) {
                    $filters['taxonomy'] = (string) $queried->taxonomy;
                    $filters['term']     = (string) $queried->slug;
                }
            }
        }
        [$matches] = (new \ErfanSanat\Theme\Ajax\FilterHandler())->queryProducts($filters, true);
        $ids = array_column($matches, 'id');
        $original = (array) $query->get('post__in');
        if ($original !== []) {
            $ids = array_values(array_intersect($ids, $original));
        }
        $query->set('post__in', $ids ?: [0]);
        $query->set('orderby', 'post__in');
    }

    /**
     * Resolve the configured replacement label used when store prices are hidden.
     */
    public static function getHiddenPriceText(): string {
        $hideText = function_exists('es_opt') ? (string) es_opt('shop_hide_price_text', __('تماس برای قیمت', 'erfansanat')) : __('تماس برای قیمت', 'erfansanat');
        $hideText = trim($hideText);
        return $hideText !== '' ? $hideText : __('تماس برای قیمت', 'erfansanat');
    }

    /**
     * Check whether global shop settings disable exposing/filtering prices.
     */
    public static function isPriceFilteringDisabled(): bool {
        if (!function_exists('es_is_on')) {
            return false;
        }
        return es_is_on('shop_hide_prices', false) || es_is_on('shop_catalog_mode', false);
    }

    /**
     * Determine whether a product's numeric price can be displayed publicly.
     *
     * Respects global hide-prices / catalog-mode flags, stock availability, and per-product `true_sale`.
     *
     * @param int         $productId Product post ID.
     * @param object|null $product   Optional product instance.
     */
    public static function shouldExposeProductPrice(int $productId, ?object $product = null): bool {
        if (self::isPriceFilteringDisabled()) {
            return false;
        }

        if ($product === null && function_exists('wc_get_product') && $productId > 0) {
            $loaded = wc_get_product($productId);
            if (is_object($loaded)) {
                $product = $loaded;
            }
        }

        if (!is_object($product)) {
            return false;
        }

        if (method_exists($product, 'is_in_stock') && !$product->is_in_stock()) {
            return false;
        }

        if (class_exists('\ErfanSanat\Theme\Admin\ProductMetaboxes')) {
            return \ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled($productId, $product);
        }

        return !method_exists($product, 'is_purchasable') || (bool) $product->is_purchasable();
    }

    /**
     * Whether every item in the cart is inquiry-only (no public price), so the cart is a
     * request for a quote rather than a purchase.
     *
     * @param iterable<array<string, mixed>>|null $cartItems Cart items; defaults to the live WC cart.
     */
    public static function isInquiryOnlyCart(?iterable $cartItems = null): bool {
        if ($cartItems === null) {
            $cart      = function_exists('WC') && WC() && isset(WC()->cart) ? WC()->cart : null;
            $cartItems = ($cart && method_exists($cart, 'get_cart')) ? $cart->get_cart() : [];
        }
        $hasItems = false;
        foreach ($cartItems as $item) {
            $hasItems  = true;
            $productId = (int) ($item['product_id'] ?? 0);
            $product   = (isset($item['data']) && is_object($item['data'])) ? $item['data'] : null;
            if (self::shouldExposeProductPrice($productId, $product)) {
                return false;
            }
        }
        return $hasItems;
    }

    /**
     * Wording for the cart's main button: inquiry carts submit a request, priced carts pay.
     */
    public static function checkoutCtaLabel(bool $inquiryOnly): string {
        return $inquiryOnly ? __('ثبت درخواست استعلام', 'erfansanat') : __('تکمیل خرید و پرداخت', 'erfansanat');
    }

    /**
     * Format a compact plain-text price (e.g. "۱,۵۰۰,۰۰۰ تومان" or "از ۱,۲۰۰,۰۰۰ تومان")
     * for live search items and hero sliders, while strictly hiding restricted prices.
     *
     * @param int         $productId       Product post ID.
     * @param object|null $product         Optional product instance.
     * @param string|null $inquiryFallback Label to display for non-purchasable / inquiry items.
     */
    public static function formatCompactProductPrice(int $productId, ?object $product = null, ?string $inquiryFallback = null): string {
        if (function_exists('es_is_on') && es_is_on('shop_hide_prices', false)) {
            return self::getHiddenPriceText();
        }

        $fallback = $inquiryFallback ?? __('استعلامی', 'erfansanat');
        if (!self::shouldExposeProductPrice($productId, $product)) {
            return $fallback;
        }

        if ($product === null && function_exists('wc_get_product') && $productId > 0) {
            $loaded = wc_get_product($productId);
            if (is_object($loaded)) {
                $product = $loaded;
            }
        }
        if (!is_object($product)) {
            return $fallback;
        }

        $formatAmount = static function (float $amount): string {
            $formatted = function_exists('number_format_i18n')
                ? number_format_i18n($amount)
                : number_format($amount, 0, '.', ',');
            $numText   = function_exists('es_fa_num') ? es_fa_num($formatted) : $formatted;
            return $numText . ' ' . __('تومان', 'erfansanat');
        };

        if (method_exists($product, 'is_type') && $product->is_type('variable') && method_exists($product, 'get_variation_price')) {
            $minPrice = (float) $product->get_variation_price('min', true);
            $maxPrice = (float) $product->get_variation_price('max', true);
            if ($minPrice <= 0) {
                return $fallback;
            }
            $formattedMin = $formatAmount($minPrice);
            if ($maxPrice > $minPrice) {
                $prefix = function_exists('es_opt') ? (string) es_opt('shop_variable_price_prefix', __('از ', 'erfansanat')) : __('از ', 'erfansanat');
                if ($prefix === '') {
                    $prefix = __('از ', 'erfansanat');
                }
                return $prefix . $formattedMin;
            }
            return $formattedMin;
        }

        $rawPrice = method_exists($product, 'get_price') ? $product->get_price() : '';
        if ($rawPrice === '' || !is_numeric($rawPrice) || (float) $rawPrice <= 0) {
            return $fallback;
        }

        return $formatAmount((float) $rawPrice);
    }

    /**
     * Format price safely using wc_price() when available, or numeric fallback in CLI tests.
     */
    public static function formatPrice(float $amount): string {
        if (function_exists('wc_price')) {
            return (string) wc_price($amount);
        }
        $formatted = number_format($amount, 0, '.', ',');
        return '<span class="woocommerce-Price-amount amount">' . esc_html($formatted) . __(' تومان</span>', 'erfansanat');
    }

    /**
     * Shorten variable product price range (e.g. "6M - 8M" -> "از 6M") when enabled.
     * Also respects global hide-prices toggle.
     *
     * @param string $priceHtml Original WooCommerce price HTML.
     * @param mixed  $product   WC_Product instance.
     * @return string
     */
    public static function filterVariablePriceHtml(string $priceHtml, $product): string {
        if (function_exists('es_is_on') && es_is_on('shop_hide_prices', false)) {
            return '<span class="es-hidden-price-label">' . esc_html(self::getHiddenPriceText()) . '</span>';
        }

        if (!function_exists('es_is_on') || !es_is_on('shop_short_variable_price', false)) {
            return $priceHtml;
        }

        if (!is_object($product) || !method_exists($product, 'get_variation_price')) {
            return $priceHtml;
        }

        $minPrice = (float) $product->get_variation_price('min', true);
        $maxPrice = (float) $product->get_variation_price('max', true);

        if ($minPrice <= 0) {
            return $priceHtml;
        }

        if ($maxPrice > $minPrice) {
            $prefix = function_exists('es_opt') ? (string) es_opt('shop_variable_price_prefix', __('از ', 'erfansanat')) : __('از ', 'erfansanat');
            return '<span class="es-short-var-price"><span class="es-price-prefix">' . esc_html($prefix) . '</span>' . self::formatPrice($minPrice) . '</span>';
        }

        return self::formatPrice($minPrice);
    }

    /**
     * Hide all product prices globally when shop_hide_prices is enabled.
     *
     * @param string $priceHtml Original price HTML.
     * @param mixed  $product   WC_Product instance.
     * @return string
     */
    public static function filterGeneralPriceHtml(string $priceHtml, $product): string {
        if (function_exists('es_is_on') && es_is_on('shop_hide_prices', false)) {
            return '<span class="es-hidden-price-label">' . esc_html(self::getHiddenPriceText()) . '</span>';
        }

        return $priceHtml;
    }

    /**
     * Disable online purchasing across the store when catalog mode or hide-prices is active.
     *
     * @param bool  $purchasable Current state.
     * @param mixed $product     WC_Product instance.
     * @return bool
     */
    public static function filterIsPurchasable(bool $purchasable, $product): bool {
        if (!$purchasable) {
            return false;
        }
        if (function_exists('es_is_on') && es_is_on('shop_catalog_mode', false)) {
            return false;
        }
        // Hidden prices must never reach a paid checkout (the cart shows them as inquiry items).
        if (function_exists('es_is_on') && es_is_on('shop_hide_prices', false)) {
            return false;
        }
        if (is_object($product) && class_exists('\ErfanSanat\Theme\Admin\ProductMetaboxes')) {
            $productId = (method_exists($product, 'get_parent_id') && (int) $product->get_parent_id() > 0)
                ? (int) $product->get_parent_id()
                : (method_exists($product, 'get_id') ? (int) $product->get_id() : 0);
            if ($productId > 0 && \ErfanSanat\Theme\Admin\ProductMetaboxes::saleMode($productId) === 'false') {
                return false;
            }
        }
        return $purchasable;
    }

    /**
     * Control number of products per shop/archive page.
     *
     * @param mixed $cols Existing per-page count.
     * @return int
     */
    public static function filterShopPerPage($cols = 9): int {
        $configured = function_exists('es_opt') ? (int) es_opt('shop_per_page', 9) : 9;
        if ($configured < 3) {
            return 9;
        }
        return min(48, $configured);
    }

    /**
     * Control default catalog orderby from Theme Options.
     *
     * @param string $orderby Existing default orderby.
     * @return string
     */
    public static function filterDefaultOrderby(string $orderby): string {
        $configured = function_exists('es_opt') ? (string) es_opt('shop_default_orderby', 'menu_order') : 'menu_order';
        return in_array($configured, self::ALLOWED_ORDERBY, true) ? $configured : $orderby;
    }

    /**
     * Hide out-of-stock products from WooCommerce product queries when enabled.
     *
     * @param array $metaQuery Existing meta_query array.
     * @param mixed $query     WC_Query instance.
     * @return array
     */
    public static function filterOutOfStockMetaQuery(array $metaQuery, $query = null): array {
        if (!function_exists('es_is_on') || !es_is_on('shop_hide_out_of_stock', false)) {
            return $metaQuery;
        }

        $metaQuery[] = [
            'key'     => '_stock_status',
            'value'   => 'outofstock',
            'compare' => '!=',
        ];

        return $metaQuery;
    }

    /**
     * Push out-of-stock products to the end of shop/category listings when enabled.
     *
     * @param array     $clauses SQL clauses.
     * @param \WP_Query $query   Current WP_Query.
     * @return array
     */
    public static function filterOutOfStockLast(array $clauses, \WP_Query $query): array {
        if (function_exists('is_admin') && is_admin()) {
            return $clauses;
        }
        if (!$query->is_main_query()) {
            return $clauses;
        }
        $isShopArchive = (function_exists('is_shop') && is_shop()) || (function_exists('is_product_taxonomy') && is_product_taxonomy());
        if (!$isShopArchive) {
            return $clauses;
        }
        if (!function_exists('es_is_on') || !es_is_on('shop_out_of_stock_last', false) || es_is_on('shop_hide_out_of_stock', false)) {
            return $clauses;
        }

        global $wpdb;
        if (!isset($wpdb) || !is_object($wpdb)) {
            return $clauses;
        }

        // Prefer WooCommerce's indexed wc_product_meta_lookup table over scanning wp_postmeta.
        static $hasLookupTable = null;
        $lookupTable           = $wpdb->prefix . 'wc_product_meta_lookup';
        if ($hasLookupTable === null) {
            $cachedLookup = function_exists('get_transient') ? get_transient('es_has_wc_meta_lookup_v1') : false;
            if ($cachedLookup === '1' || $cachedLookup === '0') {
                $hasLookupTable = ($cachedLookup === '1');
            } elseif (method_exists($wpdb, 'get_var') && method_exists($wpdb, 'prepare')) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $found          = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $lookupTable));
                $hasLookupTable = ($found === $lookupTable);
                if (function_exists('set_transient')) {
                    set_transient('es_has_wc_meta_lookup_v1', $hasLookupTable ? '1' : '0', DAY_IN_SECONDS);
                }
            } else {
                $hasLookupTable = false;
            }
        }

        if ($hasLookupTable) {
            if (!str_contains((string) ($clauses['join'] ?? ''), 'es_stock_lookup')) {
                $clauses['join'] .= " LEFT JOIN {$lookupTable} AS es_stock_lookup ON ({$wpdb->posts}.ID = es_stock_lookup.product_id) ";
            }
            $stockOrder = "CASE WHEN es_stock_lookup.stock_status = 'outofstock' THEN 1 ELSE 0 END ASC";
        } else {
            if (!str_contains((string) ($clauses['join'] ?? ''), 'es_stock_meta')) {
                $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS es_stock_meta ON ({$wpdb->posts}.ID = es_stock_meta.post_id AND es_stock_meta.meta_key = '_stock_status') ";
            }
            $stockOrder = "CASE WHEN es_stock_meta.meta_value = 'outofstock' THEN 1 ELSE 0 END ASC";
        }

        $existingOrder = trim((string) ($clauses['orderby'] ?? ''));
        $clauses['orderby'] = $existingOrder !== '' ? ($stockOrder . ', ' . $existingOrder) : $stockOrder;

        return $clauses;
    }

    /**
     * Calculate maximum integer discount percentage for simple or variable products.
     *
     * @param mixed $product WC_Product instance.
     * @return int Discount percent (0 if not on sale).
     */
    public static function getDiscountPercent($product): int {
        if (!is_object($product)) {
            return 0;
        }

        $isVariable = method_exists($product, 'is_type') && $product->is_type('variable');
        if ($isVariable && method_exists($product, 'get_variation_prices')) {
            $prices = $product->get_variation_prices(true);
            $maxPct = 0;
            if (!empty($prices['regular_price']) && !empty($prices['sale_price'])) {
                foreach ($prices['regular_price'] as $varId => $regVal) {
                    $reg  = (float) $regVal;
                    $sale = isset($prices['sale_price'][$varId]) ? (float) $prices['sale_price'][$varId] : 0.0;
                    if ($reg > 0 && $sale > 0 && $reg > $sale) {
                        $pct = (int) round((($reg - $sale) / $reg) * 100);
                        if ($pct > $maxPct) {
                            $maxPct = $pct;
                        }
                    }
                }
            }
            return $maxPct;
        }

        $reg  = method_exists($product, 'get_regular_price') ? (float) $product->get_regular_price() : 0.0;
        $sale = method_exists($product, 'get_sale_price') ? (float) $product->get_sale_price() : 0.0;

        if ($reg > 0 && $sale > 0 && $reg > $sale) {
            return (int) round((($reg - $sale) / $reg) * 100);
        }

        return 0;
    }
}
