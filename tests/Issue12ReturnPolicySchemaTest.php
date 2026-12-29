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
 * GOAL 4: warranty days empty → no return policy at all (never a guessed window or the
 *         Google-unsupported MerchantReturnUnspecified); products with no Offer get none.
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
function i12_schema(array $opts, array $product): mixed {
    rv_reset();
    rv_product_page();
    update_option('ese_theme_options', $opts);
    es_option('__CLEAR_CACHE__');
    return rv_safe(fn() => (new SchemaManager())->getProductSchema(new WC_Product($product)));
}

echo "=== Issue #12: MerchantReturnPolicy from the warranty period, no invented shipping ===\n\n";

// GOAL 1 — option.
$schemaSrc = (string) file_get_contents($root . '/inc/Admin/OptionsSchema.php');
rv_check((bool) preg_match("/'schema_return_warranty_days'\s*=>\s*\[[^\]]*'type'\s*=>\s*'number'/", $schemaSrc), 'OptionsSchema has a number option schema_return_warranty_days');
rv_check((bool) preg_match("/'schema_return_warranty_days'\s*=>\s*\[[^\]]*'default'\s*=>\s*(''|0)\s*[,\]]/", $schemaSrc), 'schema_return_warranty_days defaults to empty/0 (no invented number)');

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
foreach (['' => 'empty', '0' => 'zero', 'abc' => 'non-numeric', '-5' => 'negative'] as $val => $label) {
    $s = i12_schema(['schema_return_warranty_days' => $val], ['price' => '1000']);
    $j = json_encode($s, JSON_UNESCAPED_UNICODE) ?: '';
    rv_check(is_array($s) && isset($s['offers']) && !str_contains($j, 'MerchantReturnPolicy') && !str_contains($j, 'MerchantReturnUnspecified'), "warranty days {$label}: Offer kept, no return policy", $j);
}
$s = i12_schema(['schema_return_warranty_days' => '730'], ['price' => '', 'rating_count' => 1, 'avg' => 5]);
$j = json_encode($s, JSON_UNESCAPED_UNICODE) ?: '';
rv_check(!str_contains($j, 'MerchantReturnPolicy'), 'product without an Offer (inquiry) gets no return policy', $j);

update_option('ese_theme_options', []);
es_option('__CLEAR_CACHE__');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
