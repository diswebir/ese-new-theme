<?php
/**
 * Unit Tests: CartHandler::handleUpdateCartQuantity() error & stock handling.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

$esTestState = [
    'notices'         => [],
    'notices_cleared' => false,
    'filter_results'  => [],
    'json_response'   => null,
    'cart'            => null,
];

if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string {
        return $text;
    }
}
if (!function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e(string $text, string $domain = 'default'): void {
        echo esc_html__($text, $domain);
    }
}
if (!function_exists('esc_html')) {
    function esc_html(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e(string $text, string $domain = 'default'): void {
        echo esc_attr($text);
    }
}
if (!function_exists('esc_url')) {
    function esc_url(string $url): string {
        return $url;
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post(string $data): string {
        return $data;
    }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags(string $text, bool $removeBreaks = false): string {
        return strip_tags($text);
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash(mixed $value): mixed {
        return $value;
    }
}
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field(string $str): string {
        return trim(strip_tags($str));
    }
}
if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce(string $nonce, string $action): bool {
        return $nonce === 'valid-nonce';
    }
}
if (!function_exists('apply_filters')) {
    function apply_filters(string $hookName, mixed $value, mixed ...$args): mixed {
        global $esTestState;
        if (isset($esTestState['filter_results'][$hookName]) && is_callable($esTestState['filter_results'][$hookName])) {
            return ($esTestState['filter_results'][$hookName])($value, ...$args);
        }
        return $value;
    }
}
if (!function_exists('get_the_terms')) {
    function get_the_terms(int $postId, string $taxonomy): array {
        return [];
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error(mixed $thing): bool {
        return false;
    }
}
if (!function_exists('wc_get_notices')) {
    function wc_get_notices(string $noticeType = ''): array {
        global $esTestState;
        if ($noticeType === '') {
            return $esTestState['notices'];
        }
        return $esTestState['notices'][$noticeType] ?? [];
    }
}
if (!function_exists('wc_clear_notices')) {
    function wc_clear_notices(): void {
        global $esTestState;
        $esTestState['notices'] = [];
        $esTestState['notices_cleared'] = true;
    }
}
if (!function_exists('wp_send_json_error')) {
    function wp_send_json_error(mixed $data = null, int $statusCode = 400): void {
        global $esTestState;
        $esTestState['json_response'] = [
            'success' => false,
            'status'  => $statusCode,
            'data'    => $data,
        ];
    }
}
if (!function_exists('wp_send_json_success')) {
    function wp_send_json_success(mixed $data = null, int $statusCode = 200): void {
        global $esTestState;
        $esTestState['json_response'] = [
            'success' => true,
            'status'  => $statusCode,
            'data'    => $data,
        ];
    }
}
if (!function_exists('WC')) {
    function WC(): object {
        global $esTestState;
        return (object) ['cart' => $esTestState['cart']];
    }
}

require_once dirname(__DIR__) . '/inc/Ajax/CartHandler.php';

class MockCartProduct {
    public int $id = 101;
    public bool $soldIndividually = false;
    public int $stockQty = 5;
    public bool $manageStock = true;

    public function __construct(int $stockQty = 5, bool $soldIndividually = false) {
        $this->stockQty = $stockQty;
        $this->soldIndividually = $soldIndividually;
    }
    public function exists(): bool { return true; }
    public function get_id(): int { return $this->id; }
    public function get_name(): string { return 'چراغ خیابانی LED'; }
    public function is_visible(): bool { return true; }
    public function get_permalink(array $item = []): string { return 'https://example.com/product/led/'; }
    public function get_image(string $size = 'thumbnail', array $attr = []): string { return '<img src="a.jpg" />'; }
    public function is_sold_individually(): bool { return $this->soldIndividually; }
    public function has_enough_stock(int $qty): bool { return !$this->manageStock || $qty <= $this->stockQty; }
    public function get_stock_quantity(): int { return $this->stockQty; }
}

class MockWcCart {
    /** @var array<string, array<string, mixed>> */
    public array $items = [];
    public bool $setQuantityReturn = true;
    public bool $removeReturn = true;
    public ?string $noticeOnSet = null;
    public int $setQuantityCalls = 0;

    public function get_cart(): array { return $this->items; }
    public function get_cart_contents_count(): int {
        $total = 0;
        foreach ($this->items as $item) {
            $total += (int) ($item['quantity'] ?? 0);
        }
        return $total;
    }
    public function get_cart_subtotal(): string { return '۱,۰۰۰,۰۰۰ تومان'; }
    public function is_empty(): bool { return empty($this->items); }
    public function get_product_price(object $product): string { return '۵۰۰,۰۰۰ تومان'; }
    public function get_product_subtotal(object $product, int $qty): string { return '۱,۰۰۰,۰۰۰ تومان'; }
    public function get_cart_hash(): string { return 'hash-abc'; }
    public function calculate_totals(): void {}

    public function remove_cart_item(string $key): bool {
        if (!$this->removeReturn || !isset($this->items[$key])) {
            return false;
        }
        unset($this->items[$key]);
        return true;
    }

    public function set_quantity(string $key, int $qty, bool $refreshTotals = true): bool {
        global $esTestState;
        $this->setQuantityCalls++;
        if ($this->noticeOnSet !== null) {
            $esTestState['notices']['error'][] = ['notice' => $this->noticeOnSet];
        }
        if (!$this->setQuantityReturn || !isset($this->items[$key])) {
            return false;
        }
        $this->items[$key]['quantity'] = $qty;
        return true;
    }
}

$passed = 0;
$failed = 0;

function ese_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
        $failed++;
    }
}

function reset_test_env(MockWcCart $cart): void {
    global $esTestState;
    $esTestState = [
        'notices'         => [],
        'notices_cleared' => false,
        'filter_results'  => [],
        'json_response'   => null,
        'cart'            => $cart,
    ];
    $_POST = [
        'nonce'         => 'valid-nonce',
        'cart_item_key' => 'item_1',
        'quantity'      => '2',
    ];
}

echo "\n=== Unit Tests: CartHandler::handleUpdateCartQuantity() ===\n\n";

$handler = new \ErfanSanat\Theme\Ajax\CartHandler();

// 1. Nonexistent cart item key returns 404 error without calling set_quantity
$cart = new MockWcCart();
reset_test_env($cart);
$_POST['cart_item_key'] = 'missing_key';
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 404 && $cart->setQuantityCalls === 0,
    'Missing cart_item_key returns 404 error and never calls set_quantity()'
);

// 2. Sold individually product rejects quantity > 1
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, true), 'quantity' => 1];
reset_test_env($cart);
$_POST['quantity'] = '2';
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 400
    && str_contains((string) ($res['data']['message'] ?? ''), 'فقط ۱ عدد')
    && $cart->setQuantityCalls === 0,
    'Sold-individually product with quantity > 1 returns 400 error'
);

// 3. Exceeding stock limit returns 400 error with stock count and fragments
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(3, false), 'quantity' => 1];
reset_test_env($cart);
$_POST['quantity'] = '5';
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 400
    && str_contains((string) ($res['data']['message'] ?? ''), '3')
    && is_array($res['data']['fragments'] ?? null)
    && $cart->setQuantityCalls === 0,
    'Insufficient stock returns 400 error with stock limit and refreshed fragments'
);

// 4. woocommerce_update_cart_validation failing consumes & clears WC notice
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, false), 'quantity' => 1];
reset_test_env($cart);
$esTestState['filter_results']['woocommerce_update_cart_validation'] = static function (): bool {
    global $esTestState;
    $esTestState['notices']['error'][] = ['notice' => '<strong>خطا:</strong> حداکثر سفارش ۳ عدد است.'];
    return false;
};
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 400
    && ($res['data']['message'] ?? '') === 'خطا: حداکثر سفارش ۳ عدد است.'
    && $esTestState['notices_cleared'] === true,
    'Failed woocommerce_update_cart_validation consumes, strips HTML, and clears WC error notice'
);

// 5. set_quantity() returning false triggers JSON error
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, false), 'quantity' => 1];
$cart->setQuantityReturn = false;
reset_test_env($cart);
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 400 && !empty($res['data']['message']),
    'set_quantity() returning false sends JSON error response'
);

// 6. set_quantity() leaving WC error notice triggers JSON error and clears notice
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, false), 'quantity' => 1];
$cart->setQuantityReturn = true;
$cart->noticeOnSet = 'موجودی این کالا تغییر کرده است.';
reset_test_env($cart);
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === false && $res['status'] === 400
    && ($res['data']['message'] ?? '') === 'موجودی این کالا تغییر کرده است.'
    && $esTestState['notices_cleared'] === true,
    'Error notice emitted during set_quantity() is returned as JSON error and cleared'
);

// 7. Valid quantity update succeeds
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, false), 'quantity' => 1];
reset_test_env($cart);
$_POST['quantity'] = '4';
$handler->handleUpdateCartQuantity();
$res = $esTestState['json_response'];
ese_assert(
    is_array($res) && $res['success'] === true && $res['status'] === 200
    && ($cart->items['item_1']['quantity'] ?? 0) === 4
    && is_array($res['data']['fragments'] ?? null),
    'Valid quantity update succeeds and returns updated fragments'
);

// 8. quantity <= 0 handles remove_cart_item failure and success
$cart = new MockWcCart();
$cart->items['item_1'] = ['data' => new MockCartProduct(10, false), 'quantity' => 1];
$cart->removeReturn = false;
reset_test_env($cart);
$_POST['quantity'] = '0';
$handler->handleUpdateCartQuantity();
$resFail = $esTestState['json_response'];

$cart->removeReturn = true;
reset_test_env($cart);
$_POST['quantity'] = '0';
$handler->handleUpdateCartQuantity();
$resOk = $esTestState['json_response'];
ese_assert(
    is_array($resFail) && $resFail['success'] === false
    && is_array($resOk) && $resOk['success'] === true && empty($cart->items),
    'quantity <= 0 checks remove_cart_item() return value for both failure and success'
);

// 9. Frontend main.js / main.min.js displays cart modal error banner on failed response
$mainJs    = (string) file_get_contents(dirname(__DIR__) . '/assets/js/main.js');
$mainMinJs = (string) file_get_contents(dirname(__DIR__) . '/assets/js/main.min.js');
ese_assert(
    str_contains($mainJs, 'data-cart-modal-error') && str_contains($mainMinJs, 'data-cart-modal-error'),
    'Frontend main.js and main.min.js handle error responses with data-cart-modal-error banner'
);

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
