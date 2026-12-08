<?php
/** SEO-26: the storefront stylesheet split must not lose or duplicate rules. */

require_once __DIR__ . '/css-fixtures.php';

$root = dirname(__DIR__) . '/assets/css/';
$split = es_test_css_selectors((string) file_get_contents($root . 'theme-components.css') . (string) file_get_contents($root . 'woocommerce-custom.css'));

// Compare against the pre-split file in git history when available.
$baseline = '';
exec('git -C ' . escapeshellarg(dirname(__DIR__)) . ' show e0fe05d:assets/css/woocommerce-custom.css 2>&1', $lines, $code);
if ($code === 0) {
    $baseline = implode("
", $lines);
}

if ($baseline === '') {
    echo "[SKIP] SEO-26 baseline snapshot unavailable; split totals: " . count($split) . " selectors\n";
    exit(0);
}

$original = es_test_css_selectors($baseline);
sort($original);
$current = $split;
sort($current);

// Intentional selector count deltas introduced after e0fe05d by documented bug fixes
// (WOO-05 scoped view-order print rule, WOO-12 removed forced MyAccount 640px padding, FE-05 reduced-motion rules,
// WOO-03 cart totals sidebar styles, WOO-16 out-of-stock status pill, projects archive Option B non-sticky inline filters).
$intentionalDelta = [
    '.es-view-order-card'                                    => -2,
    '.es-view-order-card *'                                  => -1,
    'body *'                                                 => -1,
    'body.woocommerce-view-order *'                          => +1,
    'body.woocommerce-view-order .es-view-order'             => +2,
    'body.woocommerce-view-order .es-view-order *'           => +1,
    '.woocommerce .woocommerce-MyAccount-content'            => -1,
    '.woocommerce-account .woocommerce-MyAccount-content'    => -1,
    'media (min-width: 640px)'                               => -1,
    '.ese-hero-glass-title'                                  => +1,
    '.es-order-timeline-step'                                => +1,
    '.es-order-timeline-step.active .relative > span.relative' => +1,
    'media (prefers-reduced-motion: reduce)'                 => +2,
    '.ese-pdp-status-pill--oos'                              => +1,
    '.ese-pdp-status-pill--oos i'                            => +1,
    '.woocommerce .es-cart-sidebar .cart-collaterals .cart_totals' => +1,
    '.woocommerce-page .es-cart-sidebar .cart-collaterals .cart_totals' => +1,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table' => +1,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table th' => +2,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table td' => +2,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table tr.cart-discount td' => +1,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table tr.order-total th' => +2,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table tr.order-total td' => +2,
    '.woocommerce .es-cart-sidebar .cart_totals table.shop_table tr.order-total td strong' => +1,
    '.woocommerce .es-cart-sidebar .cart_totals .woocommerce-shipping-methods' => +1,
    '.woocommerce .es-cart-sidebar .cart_totals .shipping-calculator-button' => +1,
    '.woocommerce .es-cart-sidebar .wc-proceed-to-checkout' => +1,
    '.woocommerce .es-cart-sidebar .wc-proceed-to-checkout a.checkout-button' => +1,
    '.woocommerce .es-cart-sidebar .wc-proceed-to-checkout a.checkout-button:hover' => +1,
    'media (min-width: 1024px)'                              => -1,
    'from'                                                   => -1,
    'to'                                                     => -1,
    '.es-archive-sticky-aside'                               => -1,
    '.es-archive-sticky-aside__card'                         => -1,
    '.ese-filter-dropdown-wrapper'                           => -1,
    '.ese-filter-dropdown-panel'                             => -1,
    '.ese-filter-dropdown-panel.is-open'                     => -1,
    'keyframes eseFilterFadeDown'                            => -1,
    '.ese-filter-btn-arrow'                                  => -1,
    '.ese-filter-btn.is-active .ese-filter-btn-arrow'        => -1,
    '[data-archive-drawer="true"] .ese-filter-dropdown-panel' => -1,
    '.ese-filter-inline-card'                                => +1,
    '.ese-filter-inline-card:focus-within'                   => +1,
    '.ese-filter-inline-card__search'                        => +1,
    '.ese-filter-search-wrap'                                => +1,
    '.ese-filter-search-wrap:focus-within'                   => +1,
    '.ese-filter-search-icon'                                => +1,
    '.ese-filter-search-wrap:focus-within .ese-filter-search-icon' => +1,
    '.ese-filter-search-box'                                 => +1,
    '.ese-filter-search-box::placeholder'                    => +1,
    '.ese-filter-search-clear'                               => +1,
    '.ese-filter-search-clear.is-visible'                    => +1,
    '.ese-filter-search-clear:hover'                         => +1,
    '.ese-filter-inline-list'                                => +1,
    '.ese-filter-inline-list--mobile'                        => +1,
    '.ese-filter-item__count'                                => +1,
    '.ese-filter-item.bg-emerald-50 .ese-filter-item__count' => +1,
    '.ese-filter-empty'                                      => +1,
    '.ese-filter-empty.is-visible'                           => +1,
    '.ese-filter-scrollbar'                                  => +1,
];

$expectedCounts = array_count_values($original);
foreach ($intentionalDelta as $selector => $delta) {
    $next = ($expectedCounts[$selector] ?? 0) + $delta;
    if ($next > 0) {
        $expectedCounts[$selector] = $next;
    } else {
        unset($expectedCounts[$selector]);
    }
}
$currentCounts = array_count_values($current);

$missing = array_diff_assoc($expectedCounts, $currentCounts);
$added   = array_diff_assoc($currentCounts, $expectedCounts);

echo ($missing === [] && $added === [] ? '[PASS]' : '[FAIL]')
    . ' SEO-26 split preserves every selector (missing: ' . count($missing) . ', unexpected: ' . count($added) . ")\n";

if ($missing !== []) {
    echo '  missing: ' . implode(' | ', array_slice($missing, 0, 10)) . "\n";
}
if ($added !== []) {
    echo '  unexpected: ' . implode(' | ', array_slice($added, 0, 10)) . "\n";
}

exit(($missing === [] && $added === []) ? 0 : 1);
