<?php
/**
 * Crawlable shop filters (SEO-30): a GET form must reproduce the same result
 * server-side that the live AJAX layer shows without JavaScript.
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\MetaManager;
use ErfanSanat\Theme\WooCommerce\ShopManager;

$passed = 0;
$failed = 0;

function shop_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

$archive = (string) file_get_contents(dirname(__DIR__) . '/woocommerce/archive-product.php');

shop_assert(
    str_contains($archive, 'method="get"') && str_contains($archive, 'data-shop-filter-form'),
    'SEO-30 archive renders a native GET filter form'
);
foreach (['ip', 'voltage', 'es_sort'] as $field) {
    shop_assert(
        str_contains($archive, 'name="' . $field . '"'),
        'SEO-30 filter form exposes a crawlable "' . $field . '" parameter'
    );
}
shop_assert(
    str_contains($archive, '<noscript>') && str_contains($archive, 'type="submit"'),
    'SEO-30 no-JS visitors get a submit button'
);

// Runtime behaviour: the main shop query must honour the same whitelisted params.
class ShopQueryFixture {
    public array $query_vars = [];
    private bool $main = true;

    public function __construct(array $vars = [], bool $main = true) {
        $this->query_vars = $vars;
        $this->main = $main;
    }

    public function is_main_query(): bool { return $this->main; }
    public function get(string $key, $default = '') { return $this->query_vars[$key] ?? $default; }
    public function set(string $key, $value): void { $this->query_vars[$key] = $value; }
}

$_GET = ['ip' => 'IP68', 'voltage' => '24V', 'es_sort' => 'price-asc', 'purchase_mode' => 'online'];
$query = new ShopQueryFixture(['post_type' => 'product', 'paged' => 1]);
ShopManager::applyArchiveFilterQuery($query);

shop_assert(
    ($query->query_vars['orderby'] ?? '') === 'post__in' && array_key_exists('post__in', $query->query_vars),
    'SEO-30 filtered results come from the shared product matcher (post__in order preserved)'
);
shop_assert(
    ($query->query_vars['post__in'] ?? null) === [0],
    'SEO-30 an empty match set yields no products instead of the unfiltered catalog'
);

$_GET = ['ip' => 'IP68'];
$secondary = new ShopQueryFixture(['post_type' => 'product'], false);
ShopManager::applyArchiveFilterQuery($secondary);
shop_assert(!isset($secondary->query_vars['post__in']), 'SEO-30 secondary queries are never modified');

// Empty / default GET filter params must not override WooCommerce archive sorting.
$emptyCases = [
    'empty es_q and max_price' => ['es_q' => '', 'max_price' => '', 'orderby' => 'price'],
    'whitespace es_q and zero/negative max_price' => ['es_q' => '   ', 'max_price' => '0'],
    'negative max_price with default selects' => [
        'es_q'          => '',
        'max_price'     => '-500',
        'purchase_mode' => 'all',
        'ip'            => 'ALL',
        'voltage'       => 'all',
        'es_sort'       => 'default',
    ],
];
foreach ($emptyCases as $label => $getParams) {
    $_GET = $getParams;
    $unfiltered = new ShopQueryFixture(['post_type' => 'product', 'orderby' => 'price']);
    ShopManager::applyArchiveFilterQuery($unfiltered);
    shop_assert(
        ($unfiltered->query_vars['orderby'] ?? '') === 'price' && !array_key_exists('post__in', $unfiltered->query_vars),
        'SEO-30 ' . $label . ' preserves native WooCommerce orderby without setting post__in'
    );
}

$filtered = ['ip' => 'IP68', 'voltage' => '24V', 'orderby' => 'price-asc', 'purchase_mode' => 'online'];
foreach ($filtered as $key => $value) {
    $_GET = [$key => $value];
    $meta = new MetaManager();
    shop_assert(isset($meta->filterRobots([])['noindex']), 'SEO-30 filtered "' . $key . '" request is noindex');
}

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
