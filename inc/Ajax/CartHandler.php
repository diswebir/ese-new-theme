<?php
/**
 * WooCommerce Live Cart AJAX Handler and Fragments Synchronizer.
 *
 * @package ErfanSanat\Theme\Ajax
 */

namespace ErfanSanat\Theme\Ajax;

defined('ABSPATH') || exit;

class CartHandler {

    /**
     * Initialize cart AJAX hooks and WooCommerce fragment filters.
     */
    public static function init(): void {
        $instance = new self();

        // WooCommerce core fragments filter
        add_filter('woocommerce_add_to_cart_fragments', [$instance, 'filterCartFragments']);

        // Update item quantity AJAX endpoints
        add_action('wp_ajax_es_update_cart_quantity', [$instance, 'handleUpdateCartQuantity']);
        add_action('wp_ajax_nopriv_es_update_cart_quantity', [$instance, 'handleUpdateCartQuantity']);

        // Remove item from cart AJAX endpoints
        add_action('wp_ajax_es_remove_cart_item', [$instance, 'handleRemoveCartItem']);
        add_action('wp_ajax_nopriv_es_remove_cart_item', [$instance, 'handleRemoveCartItem']);

        // Get refreshed cart modal & fragments AJAX endpoints
        add_action('wp_ajax_es_get_cart_fragments', [$instance, 'handleGetCartFragments']);
        add_action('wp_ajax_nopriv_es_get_cart_fragments', [$instance, 'handleGetCartFragments']);
    }

    /**
     * Filter WooCommerce cart fragments to update theme header badge and modal elements.
     *
     * @param array<string, string> $fragments
     * @return array<string, string>
     */
    public function filterCartFragments(array $fragments): array {
        $customFragments = self::getCartFragments();
        return array_merge($fragments, $customFragments);
    }

    /**
     * Generate HTML fragments for header cart badge, modal counters, total, and items list.
     *
     * @return array<string, string>
     */
    public static function getCartFragments(): array {
        $hasWc = function_exists('WC') && WC()->cart;
        $cart  = $hasWc ? WC()->cart : null;
        $count = $cart ? (int) $cart->get_cart_contents_count() : 0;
        $subtotal = $cart ? $cart->get_cart_subtotal() : __('۰ تومان', 'erfansanat');
        $isEmpty  = !$cart || $cart->is_empty();

        $formattedCount = function_exists('es_to_persian_digits')
            ? es_to_persian_digits($count)
            : (function_exists('es_fa_num') ? es_fa_num($count) : (string) $count);

        // 1. Header Badge
        $badgeHtml = '<span data-header-cart-badge="true" data-cart-count="' . $count . '" class="absolute -top-1.5 -right-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-emerald-700 px-1 text-[10.5px] font-black text-white shadow-xs ring-2 ring-white tabular-nums">' . $formattedCount . '</span>';

        // 2. Modal Count
        $modalCountHtml = '<span data-cart-modal-count="true" class="rounded-lg bg-emerald-100 px-2 py-0.5 text-[11px] font-black text-emerald-900 tabular-nums">' . $formattedCount . __(' کالا</span>', 'erfansanat');

        // 3. Modal Subtotal
        $modalTotalHtml = '<div data-cart-modal-total="true" class="text-base font-black text-emerald-800 sm:text-lg tabular-nums">' . wp_kses_post($subtotal) . '</div>';

        // 4. Modal Items List
        ob_start();
        self::renderCartItemsList($cart);
        $itemsListHtml = ob_get_clean();

        // 5. Empty State Container
        $shopUrl = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : (function_exists('home_url') ? home_url('/shop/') : '/shop/');
        $emptyDisplayClass = $isEmpty ? 'flex' : 'hidden';
        $emptyStateHtml = '<div data-cart-modal-empty="true" class="flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center ' . esc_attr($emptyDisplayClass) . '">'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-10 w-10 text-slate-300" aria-hidden="true">'
            . '<path d="M16 10a4 4 0 0 1-8 0"></path>'
            . '<path d="M3.103 6.034h17.794"></path>'
            . '<path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path>'
            . '</svg>'
            . '<p class="mt-2.5 text-sm font-black text-slate-800">' . esc_html__('سبد خرید شما در حال حاضر خالی است', 'erfansanat') . '</p>'
            . '<p class="mt-1 text-xs font-medium text-slate-500">' . esc_html__('می‌توانید برای مشاهده تولیدات به کاتالوگ محصولات مراجعه کنید.', 'erfansanat') . '</p>'
            . '<a href="' . esc_url($shopUrl) . '" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-black text-white hover:bg-emerald-800 transition-colors">'
            . '<span>' . esc_html__('مشاهده کاتالوگ محصولات', 'erfansanat') . '</span>'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>'
            . '</a>'
            . '</div>';

        return [
            'span[data-header-cart-badge="true"]'    => $badgeHtml,
            'span[data-cart-modal-count="true"]'     => $modalCountHtml,
            'div[data-cart-modal-total="true"]'      => $modalTotalHtml,
            'div[data-cart-modal-items-list="true"]' => $itemsListHtml,
            'div[data-cart-modal-empty="true"]'      => $emptyStateHtml,
        ];
    }

    /**
     * Render the items list DOM rows for cart modal.
     *
     * @param mixed $cart WooCommerce cart instance.
     */
    public static function renderCartItemsList($cart): void {
        echo '<div data-cart-modal-items-list="true" class="space-y-3">';
        if ($cart && !$cart->is_empty()) {
            foreach ($cart->get_cart() as $cartItemKey => $cartItem) {
                $_product = apply_filters('woocommerce_cart_item_product', $cartItem['data'], $cartItem, $cartItemKey);
                if (!$_product || !$_product->exists() || $cartItem['quantity'] <= 0) {
                    continue;
                }

                $productName = $_product->get_name();
                $productPrice = $cart->get_product_price($_product);
                $productSubtotal = $cart->get_product_subtotal($_product, $cartItem['quantity']);
                $productUrl = $_product->is_visible() ? $_product->get_permalink($cartItem) : '#';
                $thumbnail = $_product->get_image('thumbnail', ['class' => 'h-full w-full object-cover']);
                $catProductId = (method_exists($_product, 'is_type') && $_product->is_type('variation') && method_exists($_product, 'get_parent_id'))
                    ? $_product->get_parent_id()
                    : $_product->get_id();
                $cats         = get_the_terms($catProductId, 'product_cat');
                $catName = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : '';
                $removeUrl = function_exists('wc_get_cart_remove_url') ? wc_get_cart_remove_url($cartItemKey) : '#';
                $qtyDisplay = function_exists('es_to_persian_digits')
                    ? es_to_persian_digits($cartItem['quantity'])
                    : (function_exists('es_fa_num') ? es_fa_num($cartItem['quantity']) : (string) $cartItem['quantity']);
                ?>
                <div data-cart-modal-row="<?php echo esc_attr($cartItemKey); ?>"
                     data-cart-item-key="<?php echo esc_attr($cartItemKey); ?>"
                     data-product-id="<?php echo esc_attr($_product->get_id()); ?>"
                     data-current-qty="<?php echo esc_attr($cartItem['quantity']); ?>"
                     class="items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-3 transition-all hover:border-emerald-200 hover:bg-white sm:gap-4 sm:p-3.5 flex flex-col sm:flex-row">
                    <div class="flex w-full items-center gap-3 sm:w-auto sm:min-w-0 sm:flex-1">
                        <a href="<?php echo esc_url($productUrl); ?>" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200/80 bg-white">
                            <?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="<?php echo esc_url($productUrl); ?>" class="truncate block text-xs font-black text-slate-900 hover:text-emerald-700 sm:text-[13.5px]">
                                <?php echo esc_html($productName); ?>
                            </a>
                            <?php if (!empty($catName)) : ?>
                                <div class="mt-0.5 truncate text-[11px] font-medium text-slate-500"><?php echo esc_html($catName); ?></div>
                            <?php endif; ?>
                            <div class="mt-1 flex items-center gap-2 text-[11px]">
                                <span class="font-semibold text-slate-500"><?php esc_html_e('فی واحد:', 'erfansanat'); ?></span>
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
                                <?php echo esc_html($qtyDisplay); ?>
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
            }
        }
        echo '</div>';
    }

    /**
     * Verify AJAX security nonce.
     */
    protected function verifyNonce(): bool {
        // AJX-01: a nonce in the query string leaks through logs and Referer headers.
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if ($nonce === '' && isset($_SERVER['HTTP_X_WP_NONCE'])) {
            $nonce = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE']));
        }

        if (function_exists('wp_verify_nonce')) {
            if (wp_verify_nonce($nonce, 'erfansanat_nonce') || wp_verify_nonce($nonce, 'woocommerce-cart')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Collect and clear WooCommerce error notices into a single plain-text message.
     */
    protected static function consumeWooCommerceErrorNotices(string $fallback = ''): string {
        if (!function_exists('wc_get_notices')) {
            return $fallback;
        }

        $notices = wc_get_notices('error');
        $messages = [];
        if (is_array($notices)) {
            foreach ($notices as $notice) {
                $raw = is_array($notice) ? ($notice['notice'] ?? '') : (is_string($notice) ? $notice : '');
                $clean = trim(wp_strip_all_tags((string) $raw));
                if ($clean !== '') {
                    $messages[] = $clean;
                }
            }
        }

        if ($messages !== []) {
            if (function_exists('wc_clear_notices')) {
                wc_clear_notices();
            }
            return implode(' ', $messages);
        }

        return $fallback;
    }

    /**
     * Send a JSON error response, optionally with refreshed cart fragments so the UI stays in sync.
     */
    protected static function sendCartErrorResponse(string $message, int $status = 400, bool $withFragments = true): void {
        $payload = ['message' => $message];
        if ($withFragments && function_exists('WC') && WC()->cart) {
            WC()->cart->calculate_totals();
            $payload['fragments'] = self::getCartFragments();
            $payload['cart_hash'] = WC()->cart->get_cart_hash();
        }
        wp_send_json_error($payload, $status);
    }

    /**
     * AJAX handler to update item quantity in WooCommerce cart.
     */
    public function handleUpdateCartQuantity(): void {
        if (!$this->verifyNonce()) {
            wp_send_json_error(['message' => __('اعتبارسنجی درخواست ناموفق بود.', 'erfansanat')], 403);
            return;
        }

        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json_error(['message' => __('ووکامرس فعال نیست.', 'erfansanat')], 400);
            return;
        }

        $cartItemKey = isset($_POST['cart_item_key']) ? sanitize_text_field(wp_unslash($_POST['cart_item_key'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by verifyNonce() at the top of the handler
        $quantity    = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by verifyNonce() at the top of the handler

        if ($cartItemKey === '') {
            self::sendCartErrorResponse(__('شناسه کالا ارسال نشده است.', 'erfansanat'), 400, false);
            return;
        }

        $cartContents = WC()->cart->get_cart();
        if (!is_array($cartContents) || !isset($cartContents[$cartItemKey])) {
            self::sendCartErrorResponse(__('آیتم موردنظر در سبد خرید یافت نشد.', 'erfansanat'), 404, false);
            return;
        }

        if ($quantity <= 0) {
            $removed = WC()->cart->remove_cart_item($cartItemKey);
            $errorMsg = self::consumeWooCommerceErrorNotices('');
            if ($removed === false || $errorMsg !== '') {
                self::sendCartErrorResponse(
                    $errorMsg !== '' ? $errorMsg : __('امکان حذف کالا از سبد خرید وجود ندارد.', 'erfansanat'),
                    400
                );
                return;
            }
        } else {
            $cartItem = $cartContents[$cartItemKey];
            $product  = is_array($cartItem) ? ($cartItem['data'] ?? null) : null;

            if ($product && method_exists($product, 'is_sold_individually') && $product->is_sold_individually() && $quantity > 1) {
                self::sendCartErrorResponse(__('از این محصول فقط ۱ عدد در هر سفارش قابل خرید است.', 'erfansanat'), 400);
                return;
            }

            if ($product && method_exists($product, 'has_enough_stock') && !$product->has_enough_stock($quantity)) {
                $stockQty = method_exists($product, 'get_stock_quantity') ? (int) $product->get_stock_quantity() : 0;
                $stockMsg = $stockQty > 0
                    ? sprintf(__('حداکثر موجودی قابل سفارش برای این کالا %d عدد است.', 'erfansanat'), $stockQty)
                    : __('موجودی انبار برای تعداد درخواستی کافی نیست.', 'erfansanat');
                self::sendCartErrorResponse($stockMsg, 400);
                return;
            }

            $passedValidation = function_exists('apply_filters')
                ? (bool) apply_filters('woocommerce_update_cart_validation', true, $cartItemKey, $cartItem, $quantity)
                : true;
            if (!$passedValidation) {
                $errorMsg = self::consumeWooCommerceErrorNotices(__('تغییر تعداد این کالا مجاز نیست.', 'erfansanat'));
                self::sendCartErrorResponse($errorMsg, 400);
                return;
            }

            $updated  = WC()->cart->set_quantity($cartItemKey, $quantity, true);
            $errorMsg = self::consumeWooCommerceErrorNotices('');
            if ($updated === false || $errorMsg !== '') {
                self::sendCartErrorResponse(
                    $errorMsg !== '' ? $errorMsg : __('امکان به‌روزرسانی تعداد این کالا وجود ندارد.', 'erfansanat'),
                    400
                );
                return;
            }
        }

        WC()->cart->calculate_totals();

        wp_send_json_success([
            'fragments' => self::getCartFragments(),
            'cart_hash' => WC()->cart->get_cart_hash(),
        ]);
    }

    /**
     * AJAX handler to remove an item from WooCommerce cart.
     */
    public function handleRemoveCartItem(): void {
        if (!$this->verifyNonce()) {
            wp_send_json_error(['message' => __('اعتبارسنجی درخواست ناموفق بود.', 'erfansanat')], 403);
            return;
        }

        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json_error(['message' => __('ووکامرس فعال نیست.', 'erfansanat')], 400);
            return;
        }

        $cartItemKey = isset($_POST['cart_item_key']) ? sanitize_text_field(wp_unslash($_POST['cart_item_key'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by verifyNonce() at the top of the handler

        if ($cartItemKey === '') {
            wp_send_json_error(['message' => __('شناسه کالا ارسال نشده است.', 'erfansanat')], 400);
            return;
        }

        WC()->cart->remove_cart_item($cartItemKey);
        WC()->cart->calculate_totals();

        wp_send_json_success([
            'fragments' => self::getCartFragments(),
            'cart_hash' => WC()->cart->get_cart_hash(),
        ]);
    }

    /**
     * AJAX handler to retrieve refreshed cart fragments.
     */
    public function handleGetCartFragments(): void {
        wp_send_json_success([
            'fragments' => self::getCartFragments(),
            'cart_hash' => (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_hash() : '',
            'nonces'    => self::freshNonces(),
        ]);
    }

    /**
     * Fresh AJAX nonces for pages served from a full-page cache, whose printed nonces may have expired.
     *
     * @return array<string, string>
     */
    public static function freshNonces(): array {
        return [
            'erfansanat_nonce' => wp_create_nonce('erfansanat_nonce'),
            'es_ajax_nonce'    => wp_create_nonce('es_ajax_nonce'),
        ];
    }
}
