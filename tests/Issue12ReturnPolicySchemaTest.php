<?php
/**
 * Issue #12: return-policy schema from real business data; no invented shipping data.
 *
 * Reza (issue comment): shipping is paid by the customer/employer and depends on size,
 * weight and the project city (no fixed rate); returns are accepted during the whole
 * warranty period under the warranty terms, return shipping paid by the customer; the
 * same applies to inquiry products and projects.
 *
 * GOAL 1: a theme option holds the warranty length in days (empty by default).
 * GOAL 2: with that set, the Offer of a priced product carries a MerchantReturnPolicy:
 *         applicableCountry IR, MerchantReturnFiniteReturnWindow, merchantReturnDays =
 *         warranty days, returnFees ReturnFeesCustomerResponsibility, no fee amount.
 * GOAL 3: no OfferShippingDetails / shippingRate is ever emitted (no truthful fixed rate).
 * GOAL 4: warranty days 0 / invalid → no return policy at all (never a guessed window or the
 *         Google-unsupported MerchantReturnUnspecified); products with no Offer get none.
 * GOAL 5 (Reza 2026-12-29): the warranty is 24 months → the option defaults to 730 days
 *         (unset or empty falls back to it; 0 disables the policy).
 * GOAL 6: a per-product `_es_warranty_days` field in the WooCommerce General tab overrides
 *         the default in merchantReturnDays; empty meta falls back; 0 = no policy for that
 *         product; saved with absint behind WooCommerce's meta nonce + edit_post.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__rv'] = [
    'is_product' => false, 'tax' => '', 'qid' => 0, 'the_id' => 0, 'paged_flag' => false,
    'terms' => [], 'term_by_id' => [], 'children' => [], 'ancestors' => [],
    'comments' => [], 'comment_meta' => [], 'opts' => [], 'posts' => [], 'authors' => [],
];
function rv_reset(): void {
    $GLOBALS['__rv'] = array_merge($GLOBALS['__rv'], [
        'is_product' => false, 'tax' => '', 'qid' => 0, 'the_id' => 0, 'paged_flag' => false,
        'terms' => [], 'term_by_id' => [], 'children' => [], 'ancestors' => [],
        'comments' => [], 'comment_meta' => [], 'opts' => [], 'posts' => [],
    ]);
    $GLOBALS['__es_post_meta'] = [];
    $GLOBALS['__es_term_meta'] = [];
    $q = new WP_Query();
    $GLOBALS['wp_query'] = $q;
    $_SERVER['REQUEST_URI'] = '/rv-' . mt_rand() . '/';
}
function is_product(): bool { return (bool) $GLOBALS['__rv']['is_product']; }
function is_tax($tax = '', $term = ''): bool {
    $cur = (string) $GLOBALS['__rv']['tax'];
    if ($cur === '') { return false; }
    return $tax === '' || $tax === [] || in_array($cur, (array) $tax, true);
}
function is_paged(): bool { return (bool) $GLOBALS['__rv']['paged_flag']; }
function get_queried_object_id(): int { return (int) $GLOBALS['__rv']['qid']; }
function get_queried_object() { return $GLOBALS['__rv']['term_by_id'][(int) $GLOBALS['__rv']['qid']] ?? null; }
function get_the_ID(): int { return (int) $GLOBALS['__rv']['the_id']; }
function get_post($post = null) {
    $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__rv']['the_id']);
    return $GLOBALS['__rv']['posts'][$id] ?? null;
}
function get_permalink($post = 0): string {
    $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__rv']['the_id']);
    return 'http://ese-new-theme.test/p/' . $id . '/';
}
function get_the_terms($post, string $taxonomy) { return $GLOBALS['__rv']['terms'][$taxonomy] ?? false; }
function get_term($term, string $taxonomy = '') { return $GLOBALS['__rv']['term_by_id'][(int) (is_object($term) ? $term->term_id : $term)] ?? null; }
function get_term_children(int $termId, string $taxonomy) { return $GLOBALS['__rv']['children'][$termId] ?? []; }
function get_ancestors(int $id, string $type = '', string $rt = ''): array { return $GLOBALS['__rv']['ancestors'][$id] ?? []; }
function get_term_link($term, string $taxonomy = '') {
    $id = is_object($term) ? (int) $term->term_id : (int) $term;
    return 'http://ese-new-theme.test/t/' . $id . '/';
}
function get_comments($args = []): array { return $GLOBALS['__rv']['comments']; }
function get_comment_meta(int $id, string $key = '', bool $single = false) { return $GLOBALS['__rv']['comment_meta'][$id][$key] ?? ''; }
function get_comment_date(string $f = '', $c = null): string { return '2026-12-01T10:00:00+03:30'; }
function get_the_author_meta(string $field = '', $userId = false): string { return (string) ($GLOBALS['__rv']['authors'][(int) $userId] ?? ''); }
function get_post_thumbnail_id($post = null): int { return 0; }
function get_the_category($id = false): array { return []; }
function get_comments_number($post = 0): int { return 0; }
function has_excerpt($post = 0): bool { return false; }
function term_description($term = 0): string { return ''; }
function single_term_title(string $p = '', bool $d = true): string { return 'دسته'; }
function is_serialized($data): bool { return is_string($data) && @unserialize($data, ['allowed_classes' => false]) !== false; }
function wc_get_product($id = 0) { return null; }
function get_woocommerce_currency(): string { return 'IRT'; }
function es_is_on(string $key, bool $default = false): bool {
    return array_key_exists($key, $GLOBALS['__rv']['opts']) ? (bool) $GLOBALS['__rv']['opts'][$key] : $default;
}

// Same as the bootstrap stubs, but accepting extra WP fields (post_author, query_vars).
#[\AllowDynamicProperties]
class WP_Post {
    public int $ID = 0;
    public string $post_title = '';
    public string $post_name = '';
    public string $post_content = '';
    public string $post_type = 'post';
    public string $post_status = 'publish';
    public int $post_author = 0;
    public function __construct(array|object $props = []) {
        foreach ((is_object($props) ? get_object_vars($props) : $props) as $k => $v) { $this->$k = $v; }
    }
}
#[\AllowDynamicProperties]
class WP_Query {
    public array $posts = [];
    public array $query_vars = [];
    public int $found_posts = 0;
    public int $max_num_pages = 1;
    public bool $is_404 = false;
    public bool $is_home = false;
    public bool $is_front_page = false;
    public bool $is_singular = false;
    public function __construct($args = []) {}
    public function have_posts(): bool { return false; }
    public function the_post(): void {}
    public function reset_postdata(): void {}
}

require_once __DIR__ . '/bootstrap.php';

if (!class_exists('WC_Product')) {
    class WC_Product {
        /** @param array<string, mixed> $p */
        public function __construct(public array $p = []) {}
        public function get_id(): int { return (int) ($this->p['id'] ?? 77); }
        public function get_name(): string { return 'ریسه بلوطی'; }
        public function get_short_description(): string { return 'توضیح کوتاه'; }
        public function get_description(): string { return ''; }
        public function get_image_id(): int { return 0; }
        public function get_gallery_image_ids(): array { return []; }
        public function get_sku(): string { return (string) ($this->p['sku'] ?? ''); }
        public function is_type(string $t): bool { return false; }
        public function get_price(): string { return (string) ($this->p['price'] ?? ''); }
        public function is_purchasable(): bool { return ($this->p['price'] ?? '') !== ''; }
        public function is_in_stock(): bool { return true; }
        public function get_rating_count(): int { return (int) ($this->p['rating_count'] ?? 0); }
        public function get_average_rating(): float { return (float) ($this->p['avg'] ?? 0); }
        public function get_date_on_sale_to() { return $this->p['sale_to'] ?? null; }
    }
}

use ErfanSanat\Theme\SEO\SchemaManager;

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function rv_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function rv_product_page(int $id = 77): void {
    $GLOBALS['__rv']['is_product'] = true;
    $GLOBALS['__rv']['the_id'] = $id;
    $GLOBALS['__rv']['qid'] = $id;
    $GLOBALS['__rv']['posts'][$id] = new WP_Post(['ID' => $id, 'post_type' => 'product', 'post_title' => 'ریسه بلوطی', 'post_name' => 'p' . $id]);
    $GLOBALS['wp_query']->is_singular = true;
}
function rv_safe(callable $fn) {
    try { return $fn(); } catch (\Throwable $e) { return 'ERR: ' . $e->getMessage(); }
}
function i12_schema(array $opts, array $product, array $meta = []): mixed {
    rv_reset();
    rv_product_page();
    $GLOBALS['__es_post_meta'][77] = $meta;
    update_option('ese_theme_options', $opts);
    es_option('__CLEAR_CACHE__');
    return rv_safe(fn() => (new SchemaManager())->getProductSchema(new WC_Product($product)));
}

echo "=== Issue #12: MerchantReturnPolicy from the warranty period, no invented shipping ===\n\n";

// GOAL 1 — option.
$schemaSrc = (string) file_get_contents($root . '/inc/Admin/OptionsSchema.php');
rv_check((bool) preg_match("/'schema_return_warranty_days'\s*=>\s*\[[^\]]*'type'\s*=>\s*'number'/", $schemaSrc), 'OptionsSchema has a number option schema_return_warranty_days');
rv_check((bool) preg_match("/'schema_return_warranty_days'\s*=>\s*\[[^\]]*'default'\s*=>\s*730\s*[,\]]/", $schemaSrc), 'schema_return_warranty_days defaults to 730 (24-month warranty, Reza 2026-12-29)');

// GOAL 2 — policy on the Offer.
$s      = i12_schema(['schema_return_warranty_days' => '730'], ['price' => '1000']);
$offer  = is_array($s) ? ($s['offers'] ?? []) : [];
$policy = $offer['hasMerchantReturnPolicy'] ?? null;
rv_check(is_array($policy), 'priced product: Offer.hasMerchantReturnPolicy present', is_string($s) ? $s : json_encode($offer, JSON_UNESCAPED_UNICODE));
$policy = is_array($policy) ? $policy : [];
rv_check(($policy['@type'] ?? '') === 'MerchantReturnPolicy', '@type MerchantReturnPolicy');
rv_check(($policy['applicableCountry'] ?? '') === 'IR', 'applicableCountry IR');
rv_check(($policy['returnPolicyCategory'] ?? '') === 'https://schema.org/MerchantReturnFiniteReturnWindow', 'returnPolicyCategory MerchantReturnFiniteReturnWindow');
rv_check(($policy['merchantReturnDays'] ?? null) === 730, 'merchantReturnDays = warranty days (int 730)', var_export($policy['merchantReturnDays'] ?? null, true));
rv_check(($policy['returnFees'] ?? '') === 'https://schema.org/ReturnFeesCustomerResponsibility', 'returnFees ReturnFeesCustomerResponsibility (customer pays return shipping)');
rv_check(!isset($policy['returnShippingFeesAmount']), 'no returnShippingFeesAmount (Google: not with ReturnFeesCustomerResponsibility)');

// GOAL 3 — no shipping details anywhere.
$json = json_encode($s, JSON_UNESCAPED_UNICODE) ?: '';
rv_check(!str_contains($json, 'shippingDetails') && !str_contains($json, 'shippingRate') && !str_contains($json, 'OfferShippingDetails'), 'no shippingDetails / shippingRate emitted');
rv_check(!str_contains((string) file_get_contents($root . '/inc/SEO/SchemaManager.php'), 'OfferShippingDetails'), 'SchemaManager never builds OfferShippingDetails');

// GOAL 4 — no data, no policy; no offer, no policy.
foreach (['0' => 'zero', 'abc' => 'non-numeric', '-5' => 'negative'] as $val => $label) {
    $s = i12_schema(['schema_return_warranty_days' => $val], ['price' => '1000']);
    $j = json_encode($s, JSON_UNESCAPED_UNICODE) ?: '';
    rv_check(is_array($s) && isset($s['offers']) && !str_contains($j, 'MerchantReturnPolicy') && !str_contains($j, 'MerchantReturnUnspecified'), "warranty days {$label}: Offer kept, no return policy", $j);
}
$s = i12_schema(['schema_return_warranty_days' => '730'], ['price' => '', 'rating_count' => 1, 'avg' => 5]);
$j = json_encode($s, JSON_UNESCAPED_UNICODE) ?: '';
rv_check(!str_contains($j, 'MerchantReturnPolicy'), 'product without an Offer (inquiry) gets no return policy', $j);

// GOAL 5 — default 730 when unset or empty.
$pol = static function (mixed $s): mixed {
    return is_array($s) ? ($s['offers']['hasMerchantReturnPolicy']['merchantReturnDays'] ?? null) : $s;
};
rv_check($pol(i12_schema([], ['price' => '1000'])) === 730, 'option unset: merchantReturnDays defaults to 730', var_export($pol(i12_schema([], ['price' => '1000'])), true));
rv_check($pol(i12_schema(['schema_return_warranty_days' => ''], ['price' => '1000'])) === 730, 'option empty: falls back to 730');

// GOAL 6 — per-product override.
rv_check($pol(i12_schema([], ['price' => '1000'], ['_es_warranty_days' => '365'])) === 365, 'product meta 365 overrides the default', var_export($pol(i12_schema([], ['price' => '1000'], ['_es_warranty_days' => '365'])), true));
rv_check($pol(i12_schema(['schema_return_warranty_days' => '0'], ['price' => '1000'], ['_es_warranty_days' => '90'])) === 90, 'product meta 90 applies even when the theme default is 0');
rv_check($pol(i12_schema(['schema_return_warranty_days' => '500'], ['price' => '1000'], ['_es_warranty_days' => ''])) === 500, 'empty product meta falls back to the theme option');
$j = json_encode(i12_schema([], ['price' => '1000'], ['_es_warranty_days' => '0']), JSON_UNESCAPED_UNICODE) ?: '';
rv_check(!str_contains($j, 'MerchantReturnPolicy') && str_contains($j, '"offers"'), 'product meta 0: no policy for that product, Offer kept', $j);
$j = json_encode(i12_schema([], ['price' => ''], ['_es_warranty_days' => '365']), JSON_UNESCAPED_UNICODE) ?: '';
rv_check(!str_contains($j, 'MerchantReturnPolicy'), 'inquiry product (no price) with meta still gets no policy', $j);

// GOAL 6 — admin field in WooCommerce General tab.
$GLOBALS['__i12_wc_input'] = [];
if (!function_exists('woocommerce_wp_text_input')) {
    function woocommerce_wp_text_input(array $field): void { $GLOBALS['__i12_wc_input'][] = $field; }
}
$mb = new \ErfanSanat\Theme\Admin\ProductMetaboxes();
$GLOBALS['__es_filters'] = [];
$mb->registerHooks();
rv_check(has_filter('woocommerce_product_options_general_product_data') !== false, 'field hooked to woocommerce_product_options_general_product_data');
rv_check(has_filter('woocommerce_process_product_meta') !== false, 'save hooked to woocommerce_process_product_meta');
rv_safe(function () use ($mb) {
    rv_reset();
    rv_product_page();
    $GLOBALS['post'] = $GLOBALS['__rv']['posts'][77];
    $GLOBALS['__es_post_meta'][77] = ['_es_warranty_days' => '365'];
    $mb->renderWarrantyDaysField();
});
$field = $GLOBALS['__i12_wc_input'][0] ?? [];
rv_check(($field['id'] ?? '') === '_es_warranty_days', 'renders a WooCommerce input with id _es_warranty_days', json_encode($field, JSON_UNESCAPED_UNICODE) ?: '');
rv_check(($field['label'] ?? '') === 'مدت گارانتی این محصول (روز)', 'Persian label «مدت گارانتی این محصول (روز)»');
rv_check(($field['description'] ?? '') === 'خالی = مقدار پیش‌فرض قالب', 'help text «خالی = مقدار پیش‌فرض قالب»');
rv_check(($field['type'] ?? '') === 'number' && (string) ($field['value'] ?? '') === '365', 'number input showing the saved value');
$adminSrc = (string) file_get_contents($root . '/inc/Admin/ProductMetaboxes.php');
rv_check(str_contains($adminSrc, "__('مدت گارانتی این محصول (روز)', 'erfansanat')") && str_contains($adminSrc, "__('خالی = مقدار پیش‌فرض قالب', 'erfansanat')"), 'label and help text are translatable (erfansanat)');

$save = static function (array $post) use ($mb): mixed {
    $GLOBALS['__es_post_meta'][77] = ['_es_warranty_days' => '365'];
    $_POST = $post;
    rv_safe(fn() => $mb->saveWarrantyDays(77));
    $_POST = [];
    return $GLOBALS['__es_post_meta'][77]['_es_warranty_days'] ?? null;
};
$nonce = ['woocommerce_meta_nonce' => wp_create_nonce('woocommerce_save_data')];
rv_check((string) $save($nonce + ['_es_warranty_days' => ' 400 ']) === '400', 'save stores absint value 400');
rv_check((string) $save($nonce + ['_es_warranty_days' => '-20']) === '20', 'save sanitizes with absint (-20 → 20)');
rv_check($save($nonce + ['_es_warranty_days' => '']) === null, 'empty input deletes the meta (falls back to the default)');
rv_check((string) $save(['woocommerce_meta_nonce' => 'bad', '_es_warranty_days' => '10']) === '365', 'bad nonce: meta unchanged');
rv_check((string) $save($nonce) === '365', 'field absent from POST: meta unchanged');


// Saving the theme options form with the warranty field emptied must not store 0 (which disables
// the policy); an empty submit keeps the 730-day default. 0 typed explicitly still disables it.
$to     = (new ReflectionClass(\ErfanSanat\Theme\Admin\ThemeOptions::class))->newInstanceWithoutConstructor();
$san    = new ReflectionMethod($to, 'sanitizeFieldBySchema');
$san->setAccessible(true);
$wField = ['type' => 'number', 'default' => 730, 'min' => 0, 'max' => 3650, 'empty_as_default' => true];
rv_check(preg_match("/'schema_return_warranty_days'\s*=>\s*\[[^\]]*'empty_as_default'\s*=>\s*true/", $schemaSrc) === 1, 'warranty option is marked empty_as_default');
rv_check($san->invoke($to, 'schema_return_warranty_days', '', $wField, []) === 730, 'empty submit saves 730, not 0');
rv_check($san->invoke($to, 'schema_return_warranty_days', '  ', $wField, []) === 730, 'blank submit saves 730');
rv_check($san->invoke($to, 'schema_return_warranty_days', '0', $wField, []) === 0, 'explicit 0 still saves 0 (policy off)');
rv_check($san->invoke($to, 'schema_return_warranty_days', '365', $wField, []) === 365, '365 saves 365');
rv_check($san->invoke($to, 'other_number', '', ['type' => 'number', 'default' => 5, 'min' => 0], []) === 0, 'other number fields keep old behaviour (empty -> 0)');

update_option('ese_theme_options', []);
es_option('__CLEAR_CACHE__');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
