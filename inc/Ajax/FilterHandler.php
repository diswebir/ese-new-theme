<?php
/**
 * Smart AJAX Filters Handler (Native Replacement for JetSmartFilters).
 *
 * @package ErfanSanat\Theme\Ajax
 */

namespace ErfanSanat\Theme\Ajax;

defined('ABSPATH') || exit;

class FilterHandler {

    private const PRODUCT_INDEX_TRANSIENT = 'es_prod_flt_idx_v1';
    private const PRODUCT_INDEX_LOCK      = 'es_prod_flt_idx_lock_v1';

    /**
     * #41: most candidate product IDs the PHP-side filter path reads (25 batches of 200),
     * so a growing catalog cannot exhaust memory or time out on shared hosting.
     */
    public const MAX_FILTER_CANDIDATES = 5000;

    /** #48: upper bound for one IP/voltage ID lookup (ids only, one indexed query, no loop). */
    public const MAX_ATTRIBUTE_FILTER_IDS = 50000;

    /**
     * Request-level dedup guard so multi-hook product saves only delete the index transient once.
     */
    private static bool $invalidatedThisRequest = false;

    /**
     * Option keys inside `ese_theme_options` that affect the cached product filter index.
     *
     * @var array<int, string>
     */
    private const INDEX_RELEVANT_OPTIONS = [
        'shop_catalog_mode',
        'shop_hide_prices',
        'shop_hide_out_of_stock',
        'badge_ip68_text',
    ];

    /**
     * Initialize AJAX filter hooks and index invalidation listeners.
     */
    public static function init(): void {
        $instance = new self();
        add_action('wp_ajax_es_filter_products', [$instance, 'filterProducts']);
        add_action('wp_ajax_nopriv_es_filter_products', [$instance, 'filterProducts']);

        add_action('save_post_product', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_update_product', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_delete_product', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_product_set_stock', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_variation_set_stock', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_product_set_stock_status', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_variation_set_stock_status', [self::class, 'invalidateProductIndex']);
        add_action('deleted_post', [self::class, 'invalidateProductIndexOnPostChange'], 10, 2);
        add_action('trashed_post', [self::class, 'invalidateProductIndexOnPostChange']);
        add_action('untrashed_post', [self::class, 'invalidateProductIndexOnPostChange']);
        add_action('comment_post', [self::class, 'invalidateProductIndexOnCommentChange'], 10, 3);
        add_action('wp_set_comment_status', [self::class, 'invalidateProductIndexOnCommentChange'], 10, 2);
        add_action('edit_comment', [self::class, 'invalidateProductIndexOnCommentChange'], 10, 2);
        add_action('deleted_comment', [self::class, 'invalidateProductIndexOnCommentChange'], 10, 2);
        add_action('edited_product_cat', [self::class, 'invalidateProductIndex']);
        add_action('delete_product_cat', [self::class, 'invalidateProductIndex']);
        add_action('edited_pa_ip', [self::class, 'invalidateProductIndex']);
        add_action('delete_pa_ip', [self::class, 'invalidateProductIndex']);
        add_action('edited_pa_ip-rating', [self::class, 'invalidateProductIndex']);
        add_action('delete_pa_ip-rating', [self::class, 'invalidateProductIndex']);
        add_action('edited_pa_voltage', [self::class, 'invalidateProductIndex']);
        add_action('delete_pa_voltage', [self::class, 'invalidateProductIndex']);
        add_action('set_object_terms', [self::class, 'invalidateProductIndexOnTermAssign'], 10, 4);
        add_action('woocommerce_save_product_variation', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_delete_product_variation', [self::class, 'invalidateProductIndex']);
        add_action('woocommerce_recorded_sales', [self::class, 'invalidateProductIndex']);
        add_action('update_option_ese_theme_options', [self::class, 'invalidateProductIndexOnOptionsChange'], 10, 2);
    }

    /**
     * Clear cached product filter index (deduplicated per request).
     */
    public static function invalidateProductIndex(mixed ...$unused): void {
        if (self::$invalidatedThisRequest) {
            return;
        }
        self::$invalidatedThisRequest = true;
        if (function_exists('delete_transient')) {
            delete_transient(self::PRODUCT_INDEX_TRANSIENT);
            // Price slider max (woocommerce/archive-product.php) follows product changes too.
            delete_transient('es_shop_max_price_v1');
        }
    }

    /**
     * Reset request-scoped invalidation guard (useful after rebuilding cache or in unit tests).
     */
    public static function resetInvalidationGuard(): void {
        self::$invalidatedThisRequest = false;
    }

    /**
     * Only invalidate the product filter index when a shop-relevant theme option actually changed.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     */
    public static function invalidateProductIndexOnOptionsChange(mixed $oldValue, mixed $newValue): void {
        $oldArr = is_array($oldValue) ? $oldValue : [];
        $newArr = is_array($newValue) ? $newValue : [];

        foreach (self::INDEX_RELEVANT_OPTIONS as $key) {
            $before = $oldArr[$key] ?? null;
            $after  = $newArr[$key] ?? null;
            if ($before !== $after) {
                self::invalidateProductIndex();
                return;
            }
        }
    }

    /**
     * Invalidate index when product categories or filter attributes are assigned via quick-edit or API.
     *
     * @param array<int, mixed> $terms
     * @param array<int, mixed> $ttIds
     */
    public static function invalidateProductIndexOnTermAssign(int $objectId, array $terms, array $ttIds, string $taxonomy): void {
        if (in_array($taxonomy, ['product_cat', 'pa_ip', 'pa_ip-rating', 'pa_voltage'], true)) {
            self::invalidateProductIndex();
        }
    }

    /**
     * Invalidate index only when a product post is deleted/trashed/untrashed.
     */
    public static function invalidateProductIndexOnPostChange(int $postId, mixed $post = null): void {
        if ($postId <= 0) {
            return;
        }
        $pt = ($post instanceof \WP_Post)
            ? (string) $post->post_type
            : (function_exists('get_post_type') ? (string) get_post_type($postId) : '');
        if ($pt === 'product') {
            self::invalidateProductIndex();
        }
    }

    /**
     * Invalidate index when a product review/comment is added, updated, moderated, or deleted.
     */
    public static function invalidateProductIndexOnCommentChange(int $commentId, mixed ...$args): void {
        $postId = 0;
        foreach ($args as $arg) {
            if (is_object($arg) && isset($arg->comment_post_ID)) {
                $postId = (int) $arg->comment_post_ID;
                break;
            }
            if (is_array($arg) && isset($arg['comment_post_ID'])) {
                $postId = (int) $arg['comment_post_ID'];
                break;
            }
        }

        if ($postId <= 0 && $commentId > 0 && function_exists('get_comment')) {
            $comment = get_comment($commentId);
            if (is_object($comment) && isset($comment->comment_post_ID)) {
                $postId = (int) $comment->comment_post_ID;
            }
        }

        if ($postId > 0 && function_exists('get_post_type')) {
            if (get_post_type($postId) === 'product') {
                self::invalidateProductIndex();
            }
            return;
        }

        if ($commentId > 0) {
            self::invalidateProductIndex();
        }
    }

    /**
     * Verify AJAX nonce and apply lightweight IP rate limiting.
     */
    protected function verifyRequest(): void {
        $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if ($nonce === '' || (!wp_verify_nonce($nonce, 'es_ajax_nonce') && !wp_verify_nonce($nonce, 'erfansanat_nonce'))) {
            wp_send_json_error(['message' => __('نشست امنیتی نامعتبر است. لطفاً صفحه را نوسازی کنید.', 'erfansanat')], 403);
        }

        $ip = function_exists('es_get_client_ip')
            ? es_get_client_ip()
            : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        if (class_exists('\ErfanSanat\Theme\Core\CacheManager')) {
            $hits = \ErfanSanat\Theme\Core\CacheManager::increment('rl_flt_' . md5($ip), MINUTE_IN_SECONDS);
            if ($hits > 60) {
                wp_send_json_error(['message' => __('تعداد درخواست‌ها بیش از حد مجاز است. لطفاً لحظاتی صبر کنید.', 'erfansanat')], 429);
            }
        } else {
            $rateKey = 'es_flt_rl_' . md5($ip);
            $hits = (int) get_transient($rateKey);
            if ($hits >= 60) {
                wp_send_json_error(['message' => __('تعداد درخواست‌ها بیش از حد مجاز است. لطفاً لحظاتی صبر کنید.', 'erfansanat')], 429);
            }
            set_transient($rateKey, $hits + 1, MINUTE_IN_SECONDS);
        }
    }

    /**
     * Extract normalized filterable attributes for a WooCommerce product,
     * matching template-parts/cards/card-product.php logic.
     *
     * @param int  $productId     Product ID.
     * @param bool $isCatalogMode Whether global catalog mode is active.
     * @return array<string, mixed>
     */
    protected function extractProductFilterMeta(int $productId, bool $isCatalogMode): array {
        $product = function_exists('wc_get_product') ? wc_get_product($productId) : null;

        $cleanIp = '';
        if ($product) {
            $ipRaw = $product->get_attribute('pa_ip-rating') ?: $product->get_attribute('pa_ip') ?: get_post_meta($productId, 'ip_rating', true);
            if (!empty($ipRaw) && preg_match('/(IP\s*\d{2})/i', (string) $ipRaw, $m)) {
                $cleanIp = strtoupper(str_replace(' ', '', $m[1]));
            } elseif (!empty($ipRaw)) {
                $cleanIp = wp_strip_all_tags((string) $ipRaw);
            }
        }
        if ($cleanIp === '') {
            $cleanIp = function_exists('es_opt') ? (string) (es_opt('badge_ip68_text') ?: __('استاندارد عایق IP68', 'erfansanat')) : __('استاندارد عایق IP68', 'erfansanat');
        }

        $cleanVoltage = '';
        if ($product) {
            $voltRaw = $product->get_attribute('pa_voltage') ?: get_post_meta($productId, 'voltage', true);
            if (!empty($voltRaw)) {
                $cleanVoltage = wp_strip_all_tags((string) $voltRaw);
            }
        }
        if ($cleanVoltage === '') {
            $cleanVoltage = '12V/24V DC';
        }

        $isPurchasable = false;
        $numericPrice  = 0;
        $avgRating     = 0.0;

        if ($product) {
            $isPurchasable = !$isCatalogMode
                && \ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled($productId)
                && (method_exists($product, 'get_price') && $product->get_price() !== '');
            if (method_exists($product, 'is_in_stock') && !$product->is_in_stock()) {
                $isPurchasable = false;
            }
            $numericPrice = method_exists($product, 'get_price') ? (int) $product->get_price() : 0;
            $avgRating    = method_exists($product, 'get_average_rating') ? (float) $product->get_average_rating() : 0.0;
        }
        if ($avgRating <= 0.0) {
            $avgRating = (float) get_post_meta($productId, '_kksr_avg', true);
        }

        $views = (int) (
            get_post_meta($productId, 'total_views', true)
            ?: get_post_meta($productId, 'number-viewc', true)
            ?: get_post_meta($productId, 'number2-viewc', true)
            ?: get_post_meta($productId, 'total_sales', true)
        );

        $sku = ($product && method_exists($product, 'get_sku')) ? (string) $product->get_sku() : '';
        if ($sku === '') {
            $sku = (string) (get_post_meta($productId, 'gs1_id', true) ?: get_post_meta($productId, 'product_id', true)); // #49: empty, never an invented ESE-{ID}.
        }

        $terms      = wp_get_post_terms($productId, 'product_cat');
        $catNames   = (!is_wp_error($terms) && !empty($terms)) ? wp_list_pluck($terms, 'name') : [];
        $subtitle   = (string) get_post_meta($productId, 'zireonvan', true);
        $postObj      = get_post($productId);
        $contentBrief = $postObj ? mb_substr(trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $postObj->post_content))), 0, 400, 'UTF-8') : '';
        $searchText   = trim(
            ($postObj ? $postObj->post_title . ' ' . $postObj->post_excerpt . ' ' . $contentBrief : '')
            . ' ' . $subtitle
            . ' ' . implode(' ', $catNames)
            . ' ' . $sku
            . ' ' . $cleanIp
            . ' ' . $cleanVoltage
        );

        return [
            'id'              => $productId,
            'purchasable_raw' => $isPurchasable,
            'purchasable'     => $isPurchasable,
            'price'           => $numericPrice,
            'ip'              => strtoupper($cleanIp),
            'voltage'         => strtoupper($cleanVoltage),
            'rating'          => $avgRating,
            'views'           => $views,
            'search_text'     => mb_strtolower($searchText, 'UTF-8'),
        ];
    }

    /**
     * Load or build lightweight product filter index with batched cache priming.
     *
     * @param array<int, int|string> $candidateIds
     * @param bool                   $isCatalogMode
     * @return array<int, array<string, mixed>>
     */
    protected function getIndexedProductsMeta(array $candidateIds, bool $isCatalogMode): array {
        $cached = function_exists('get_transient') ? get_transient(self::PRODUCT_INDEX_TRANSIENT) : false;
        $index  = is_array($cached) ? $cached : [];

        $missingIds = [];
        foreach ($candidateIds as $rawId) {
            $pid = (int) $rawId;
            if ($pid > 0 && !isset($index[$pid])) {
                $missingIds[] = $pid;
            }
        }

        if (!empty($missingIds)) {
            $acquiredLock = false;
            if (function_exists('get_transient') && function_exists('set_transient')) {
                if (get_transient(self::PRODUCT_INDEX_LOCK) === false) {
                    set_transient(self::PRODUCT_INDEX_LOCK, 1, 30);
                    $acquiredLock = true;
                }
            }
            if (function_exists('_prime_post_caches')) {
                _prime_post_caches($missingIds, true, true);
            }
            foreach ($missingIds as $pid) {
                // Build raw record independent of catalog mode so one cache serves all modes.
                $index[$pid] = $this->extractProductFilterMeta($pid, false);
            }
            if ($acquiredLock && function_exists('set_transient')) {
                set_transient(self::PRODUCT_INDEX_TRANSIENT, $index, 12 * HOUR_IN_SECONDS);
                self::$invalidatedThisRequest = false;
                if (function_exists('delete_transient')) {
                    delete_transient(self::PRODUCT_INDEX_LOCK);
                }
            }
        }

        $resolved = [];
        foreach ($candidateIds as $rawId) {
            $pid = (int) $rawId;
            if ($pid <= 0 || !isset($index[$pid])) {
                continue;
            }
            $row                = $index[$pid];
            $rawPurchasable     = (bool) ($row['purchasable_raw'] ?? $row['purchasable'] ?? false);
            $row['purchasable'] = !$isCatalogMode && $rawPurchasable;
            $resolved[]         = $row;
        }

        return $resolved;
    }

    /**
     * Resolve the clean archive base URL for AJAX pagination links (shop or product_cat).
     *
     * @param array<string, mixed> $request
     */
    public static function resolvePaginationBaseUrl(array $request = []): string {
        $category = isset($request['category']) && is_scalar($request['category'])
            ? sanitize_text_field(wp_unslash((string) $request['category']))
            : '';

        if ($category !== '' && $category !== 'all' && function_exists('get_term_link')) {
            $termArg  = is_numeric($category) ? (int) $category : $category;
            $termLink = get_term_link($termArg, 'product_cat');
            if (!is_wp_error($termLink) && is_string($termLink) && $termLink !== '') {
                return $termLink;
            }
        }

        $taxonomy = isset($request['taxonomy']) && is_scalar($request['taxonomy'])
            ? sanitize_key(wp_unslash((string) $request['taxonomy']))
            : '';
        $term = isset($request['term']) && is_scalar($request['term'])
            ? sanitize_text_field(wp_unslash((string) $request['term']))
            : '';
        if ($taxonomy !== '' && $term !== '' && $term !== 'all' && self::isAllowedProductTaxonomy($taxonomy) && function_exists('get_term_link')) {
            $termArg  = is_numeric($term) ? (int) $term : $term;
            $termLink = get_term_link($termArg, $taxonomy);
            if (!is_wp_error($termLink) && is_string($termLink) && $termLink !== '') {
                return $termLink;
            }
        }

        if (function_exists('wc_get_page_permalink')) {
            $shopUrl = (string) wc_get_page_permalink('shop');
            if ($shopUrl !== '') {
                return $shopUrl;
            }
        }

        return function_exists('home_url') ? home_url('/shop/') : '/shop/';
    }

    /**
     * Build standard theme pagination markup (<nav class="navigation pagination"><div class="nav-links">...</div></nav>).
     */
    protected function buildThemePaginationHtml(int $totalPages, int $currentPage, string $screenReaderLabel, string $baseUrl = ''): string {
        if ($totalPages <= 1) {
            return '';
        }

        $targetBase = $baseUrl !== '' ? $baseUrl : self::resolvePaginationBaseUrl([]);
        $links = paginate_links([
            'base'      => esc_url_raw(add_query_arg('paged', '%#%', $targetBase)),
            'format'    => '',
            'total'     => $totalPages,
            'current'   => $currentPage,
            'type'      => 'plain',
            'mid_size'  => 2,
            'prev_text' => __('<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>قبلی</span>', 'erfansanat'),
            'next_text' => __('<span>بعدی</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="15 18 9 12 15 6"></polyline></svg>', 'erfansanat'),
        ]);

        if (empty($links)) {
            return '';
        }

        return '<nav class="navigation pagination" aria-label="' . esc_attr($screenReaderLabel) . '">'
            . '<h2 class="screen-reader-text sr-only">' . esc_html($screenReaderLabel) . '</h2>'
            . '<div class="nav-links">' . $links . '</div>'
            . '</nav>';
    }

    /**
     * Filter WooCommerce Products via AJAX across the full catalog.
     */
    public function filterProducts(): void {
        $this->verifyRequest();

        if (!post_type_exists('product')) {
            wp_send_json_success([
                'html'       => '',
                'count'      => 0,
                'max_pages'  => 0,
                'pagination' => '',
            ]);
            return;
        }

        [$pageSlice, $totalFound, $maxPages, $safePage] = $this->queryProducts($_POST); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by verifyRequest(); queryProducts() sanitizes each field

        $html = '';
        if (!empty($pageSlice)) {
            $ajaxProdStyle = function_exists('es_resolve_card_style')
                ? es_resolve_card_style('shop_archive_product_card_style', 'product_card_style', 'style-1')
                : 'style-1';

            ob_start();
            global $post;
            $origPost = $post ?? null;
            foreach ($pageSlice as $idx => $item) {
                $postObj = get_post((int) $item['id']);
                if (!$postObj) {
                    continue;
                }
                $post = $postObj;
                setup_postdata($post);
                $delay = sprintf('%.2f', 0.02 + ((($idx + 1) % 6) * 0.03));
                get_template_part('template-parts/cards/card-product', null, [
                    'style' => $ajaxProdStyle,
                    'delay' => $delay,
                ]);
            }
            $post = $origPost;
            wp_reset_postdata();
            $html = (string) ob_get_clean();
        }

        $paginationBase = self::resolvePaginationBaseUrl($_POST); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by verifyRequest(); queryProducts() sanitizes each field
        $pagination     = $this->buildThemePaginationHtml($maxPages, $safePage, __('صفحه‌بندی محصولات', 'erfansanat'), $paginationBase);

        wp_send_json_success([
            'html'       => $html,
            'count'      => $totalFound,
            'max_pages'  => $maxPages,
            'page'       => $safePage,
            'pagination' => $pagination,
        ]);
    }

    /**
     * Suppress price-based filtering and price sorting when global store options hide prices or enable catalog mode.
     *
     * @return array{max_price: int, sort: string}
     */
    public static function sanitizeEffectivePriceFilters(int $maxPrice, string $sort): array {
        $priceDisabled = function_exists('es_is_on')
            && (es_is_on('shop_hide_prices', false) || es_is_on('shop_catalog_mode', false));

        if ($priceDisabled) {
            $maxPrice = 0;
            if (in_array($sort, ['price-asc', 'price-desc'], true)) {
                $sort = 'default';
            }
        }

        return [
            'max_price' => max(0, $maxPrice),
            'sort'      => $sort,
        ];
    }

    /**
     * Validate that a taxonomy belongs to WooCommerce products (safe offline fallback).
     */
    private static function isAllowedProductTaxonomy(string $taxonomy): bool {
        if ($taxonomy === '' || $taxonomy === 'product_visibility') {
            return false;
        }
        if (function_exists('is_object_in_taxonomy')) {
            return (bool) is_object_in_taxonomy('product', $taxonomy);
        }
        return in_array($taxonomy, ['product_cat', 'product_tag'], true) || str_starts_with($taxonomy, 'pa_');
    }

    /**
     * #48: IDs of the products whose IP / voltage value contains $value, resolved in the
     * database with the same precedence as extractProductFilterMeta(): the first attribute
     * taxonomy that has terms wins (pa_ip-rating, then pa_ip; pa_voltage), else the legacy
     * post meta (ip_rating / voltage), else the theme default (badge text / "12V/24V DC").
     *
     * @return list<int>
     */
    protected function resolveAttributeFilterIds(string $kind, string $value): array {
        $taxonomies = $kind === 'ip' ? ['pa_ip-rating', 'pa_ip'] : ['pa_voltage'];
        $metaKey    = $kind === 'ip' ? 'ip_rating' : 'voltage';
        if ($kind === 'ip') {
            $default = function_exists('es_opt') ? (string) (es_opt('badge_ip68_text') ?: __('استاندارد عایق IP68', 'erfansanat')) : __('استاندارد عایق IP68', 'erfansanat');
        } else {
            $default = '12V/24V DC';
        }
        $normalize = static function (string $raw) use ($kind): string {
            if ($kind === 'ip' && preg_match('/(IP\s*\d{2})/i', $raw, $m)) {
                return strtoupper(str_replace(' ', '', $m[1]));
            }
            return strtoupper(wp_strip_all_tags($raw));
        };

        $base = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'has_password'           => false,
            'fields'                 => 'ids',
            'posts_per_page'         => self::MAX_ATTRIBUTE_FILTER_IDS,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ];
        $noAttribute = ['relation' => 'AND'];
        $attrBranch  = ['relation' => 'OR'];
        foreach ($taxonomies as $taxonomy) {
            $terms   = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'id=>name']);
            $termIds = [];
            foreach (is_array($terms) ? $terms : [] as $termId => $name) {
                if (str_contains($normalize((string) $name), $value)) {
                    $termIds[] = (int) $termId;
                }
            }
            if ($termIds !== []) {
                $attrBranch[] = array_merge($noAttribute, [['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $termIds]]);
            }
            $noAttribute[] = ['taxonomy' => $taxonomy, 'operator' => 'NOT EXISTS'];
        }

        $ids = [];
        if (count($attrBranch) > 1) {
            $ids = array_merge($ids, get_posts($base + ['tax_query' => $attrBranch]));
        }
        $metaMatch = $kind === 'ip'
            ? ['key' => $metaKey, 'value' => 'IP[[:space:]]*' . substr($value, 2), 'compare' => 'REGEXP']
            : ['key' => $metaKey, 'value' => $value, 'compare' => 'LIKE'];
        $ids = array_merge($ids, get_posts($base + ['tax_query' => $noAttribute, 'meta_query' => [$metaMatch]]));
        if (str_contains(strtoupper($default), $value)) {
            $ids = array_merge($ids, get_posts($base + [
                'tax_query'  => $noAttribute,
                'meta_query' => [
                    'relation' => 'OR',
                    ['key' => $metaKey, 'compare' => 'NOT EXISTS'],
                    ['key' => $metaKey, 'value' => '', 'compare' => '='],
                ],
            ]));
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /** Resolve product IDs for both AJAX and normal archive requests. */
    public function queryProducts(array $request, bool $allMatches = false): array {
        $request = array_filter($request, 'is_scalar');
        $defaultPerPage = function_exists('es_opt') ? max(3, min(48, (int) es_opt('shop_per_page', 9))) : 9;
        $perPage        = isset($request['per_page']) ? max(3, min(48, (int) $request['per_page'])) : $defaultPerPage;
        $paged          = isset($request['paged']) ? max(1, (int) $request['paged']) : 1;
        $category       = isset($request['category']) ? sanitize_text_field(wp_unslash($request['category'])) : '';
        $taxonomy       = isset($request['taxonomy']) ? sanitize_key(wp_unslash($request['taxonomy'])) : '';
        $term           = isset($request['term']) ? sanitize_text_field(wp_unslash($request['term'])) : '';
        $search         = isset($request['s']) ? trim(sanitize_text_field(wp_unslash($request['s']))) : '';
        $inStock        = isset($request['in_stock']) ? sanitize_text_field(wp_unslash($request['in_stock'])) : '';
        $trueSale       = isset($request['true_sale']) ? sanitize_text_field(wp_unslash($request['true_sale'])) : '';
        $purchaseMode   = isset($request['purchase_mode']) ? sanitize_text_field(wp_unslash($request['purchase_mode'])) : 'all';
        $maxPrice       = isset($request['max_price']) ? max(0, (int) $request['max_price']) : 0;
        $ipFilter       = isset($request['ip']) ? strtoupper(sanitize_text_field(wp_unslash($request['ip']))) : 'ALL';
        $voltageFilter  = isset($request['voltage']) ? strtoupper(sanitize_text_field(wp_unslash($request['voltage']))) : 'ALL';
        $sort           = isset($request['sort']) ? sanitize_text_field(wp_unslash($request['sort'])) : 'default';
        $sort           = in_array($sort, ['price-asc', 'price-desc', 'rating', 'popular'], true) ? $sort : 'default';
        $priceFilters   = self::sanitizeEffectivePriceFilters($maxPrice, $sort);
        $maxPrice       = $priceFilters['max_price'];
        $sort           = $priceFilters['sort'];
        $purchaseMode   = in_array($purchaseMode, ['online', 'inquiry'], true) ? $purchaseMode : 'all';
        $ipFilter       = preg_match('/^IP[0-9]{2}$/D', $ipFilter) ? $ipFilter : 'ALL';
        $voltageFilter  = preg_match('/^[0-9]{2,3}V$/D', $voltageFilter) ? $voltageFilter : 'ALL';

        $defaultOrderby = function_exists('es_opt') ? (string) es_opt('shop_default_orderby', 'menu_order') : 'menu_order';
        $queryArgs = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => 200,
            'fields'         => 'ids',
            'orderby'        => ($defaultOrderby === 'date') ? 'date ID' : 'menu_order title ID',
            'order'          => ($defaultOrderby === 'date') ? 'DESC' : 'ASC',
        ];

        // Tax Query: product_cat + product_visibility exclusion
        $taxQuery = [];
        if (function_exists('wc_get_product_visibility_term_ids')) {
            $visIds = wc_get_product_visibility_term_ids();
            if (!empty($visIds['exclude-from-catalog'])) {
                $taxQuery[] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'term_taxonomy_id',
                    'terms'    => [(int) $visIds['exclude-from-catalog']],
                    'operator' => 'NOT IN',
                ];
            }
        }
        if (!empty($category) && $category !== 'all') {
            $field = is_numeric($category) ? 'term_id' : 'slug';
            $taxQuery[] = [
                'taxonomy' => 'product_cat',
                'field'    => $field,
                'terms'    => is_numeric($category) ? (int) $category : $category,
            ];
        } elseif ($taxonomy !== '' && $term !== '' && $term !== 'all' && self::isAllowedProductTaxonomy($taxonomy)) {
            $field = is_numeric($term) ? 'term_id' : 'slug';
            $taxQuery[] = [
                'taxonomy' => $taxonomy,
                'field'    => $field,
                'terms'    => is_numeric($term) ? (int) $term : $term,
            ];
        }
        if (!empty($taxQuery)) {
            if (count($taxQuery) > 1) {
                $taxQuery['relation'] = 'AND';
            }
            $queryArgs['tax_query'] = $taxQuery;
        }

        // Apply the legacy purchase filter through the same WooCommerce-aware
        // matcher as the current purchase_mode parameter.
        if (in_array($trueSale, ['1', 'yes', 'true', 'on'], true)) {
            $purchaseMode = 'online';
        }

        $metaQuery = [];
        if (in_array($inStock, ['1', 'yes', 'true'], true)) {
            $metaQuery[] = [
                'key'   => '_stock_status',
                'value' => 'instock',
            ];
        } elseif (function_exists('es_is_on') && es_is_on('shop_hide_out_of_stock', false)) {
            $metaQuery[] = [
                'key'     => '_stock_status',
                'value'   => 'outofstock',
                'compare' => '!=',
            ];
        }
        if (!empty($metaQuery)) {
            if (count($metaQuery) > 1) {
                $metaQuery['relation'] = 'AND';
            }
            $queryArgs['meta_query'] = $metaQuery;
        }

        // #48: IP / voltage are matched in the database (indexed attribute terms + legacy meta),
        // so they no longer force the capped PHP candidate loop.
        foreach (['ip' => $ipFilter, 'voltage' => $voltageFilter] as $kind => $value) {
            if ($value === 'ALL') {
                continue;
            }
            $ids = $this->resolveAttributeFilterIds($kind, $value);
            if (isset($queryArgs['post__in'])) {
                $ids = array_values(array_intersect($queryArgs['post__in'], $ids));
            }
            $queryArgs['post__in'] = $ids === [] ? [0] : $ids;
        }

        $isCatalogMode = function_exists('es_is_on') ? es_is_on('shop_catalog_mode', false) : false;
        $searchLower   = $search !== '' ? mb_strtolower($search, 'UTF-8') : '';
        $hasPhpFilters = ($purchaseMode !== 'all'
            || $maxPrice > 0
            || $searchLower !== ''
            || $sort !== 'default');

        // Fast path: pure SQL pagination when no attribute/search/price/sort filtering is active
        if (!$hasPhpFilters && !$allMatches) {
            $pagedQueryArgs                   = $queryArgs;
            $pagedQueryArgs['posts_per_page'] = $perPage;
            $pagedQueryArgs['paged']          = $paged;
            $pagedQueryArgs['no_found_rows']  = false;
            $pagedQuery                       = new \WP_Query($pagedQueryArgs);

            $totalFound = (int) $pagedQuery->found_posts;
            $maxPages   = (int) $pagedQuery->max_num_pages;
            $safePage   = $maxPages > 0 ? min($paged, $maxPages) : 1;

            if ($safePage !== $paged && $maxPages > 0) {
                $pagedQueryArgs['paged'] = $safePage;
                $pagedQuery              = new \WP_Query($pagedQueryArgs);
            }

            $pageSlice = array_map(
                static fn($pid): array => ['id' => (int) $pid],
                (array) $pagedQuery->posts
            );
        } else {
            $queryArgs['no_found_rows']          = true;
            $queryArgs['update_post_meta_cache'] = false;
            $queryArgs['update_post_term_cache'] = false;
            $candidateIds = [];
            $maxCandidatePages = (int) ceil(self::MAX_FILTER_CANDIDATES / $queryArgs['posts_per_page']);
            for ($candidatePage = 1; $candidatePage <= $maxCandidatePages; $candidatePage++) {
                $queryArgs['paged'] = $candidatePage;
                $batch = get_posts($queryArgs);
                $candidateIds = array_merge($candidateIds, $batch);
                if (count($batch) < $queryArgs['posts_per_page']) {
                    break;
                }
            }
            $indexedItems                        = $this->getIndexedProductsMeta((array) $candidateIds, $isCatalogMode);

            $matchedItems = [];
            foreach ($indexedItems as $meta) {
                if ($purchaseMode === 'online' && !$meta['purchasable']) {
                    continue;
                }
                if ($purchaseMode === 'inquiry' && $meta['purchasable']) {
                    continue;
                }
                if ($maxPrice > 0 && (!$meta['purchasable'] || $meta['price'] > $maxPrice)) {
                    continue;
                }
                if ($searchLower !== '' && mb_strpos((string) $meta['search_text'], $searchLower, 0, 'UTF-8') === false) {
                    continue;
                }

                $matchedItems[] = $meta;
            }

            if ($sort !== 'default') {
                usort($matchedItems, static function (array $a, array $b) use ($sort): int {
                    if ($sort === 'price-asc') {
                        $pA = (!empty($a['purchasable']) && $a['price'] > 0) ? $a['price'] : PHP_INT_MAX;
                        $pB = (!empty($b['purchasable']) && $b['price'] > 0) ? $b['price'] : PHP_INT_MAX;
                        return $pA <=> $pB;
                    }
                    if ($sort === 'price-desc') {
                        $pA = (!empty($a['purchasable']) && $a['price'] > 0) ? $a['price'] : -1;
                        $pB = (!empty($b['purchasable']) && $b['price'] > 0) ? $b['price'] : -1;
                        return $pB <=> $pA;
                    }
                    if ($sort === 'rating') {
                        return $b['rating'] <=> $a['rating'];
                    }
                    return $b['views'] <=> $a['views'];
                });
            }

            $totalFound = count($matchedItems);
            $maxPages   = $totalFound > 0 ? (int) ceil($totalFound / $perPage) : 0;
            $safePage   = $maxPages > 0 ? min($paged, $maxPages) : 1;
            $offset     = ($safePage - 1) * $perPage;
            $pageSlice  = array_slice($matchedItems, $offset, $perPage);
        }

        return [$allMatches ? $matchedItems : $pageSlice, $totalFound, $maxPages, $safePage];
    }
}
