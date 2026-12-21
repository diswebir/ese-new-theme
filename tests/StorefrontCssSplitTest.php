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
// WOO-03 cart totals sidebar styles, WOO-16 out-of-stock status pill, projects archive Option B non-sticky inline filters,
// PDP sticky Bento stack fixed-header offset).
$intentionalDelta = [
    '.es-view-order-card'                                    => -2,
    '.es-view-order-card *'                                  => -1,
    'body *'                                                 => -1,
    'body.woocommerce-view-order *'                          => +1,
    'body.woocommerce-view-order .es-view-order'             => +2,
    'body.woocommerce-view-order .es-view-order *'           => +1,
    '.woocommerce .woocommerce-MyAccount-content'            => -1,
    '.woocommerce-account .woocommerce-MyAccount-content'    => -1,
    '.ese-hero-glass-title'                                  => +1,
    '.es-order-timeline-step'                                => +1,
    '.es-order-timeline-step.active .relative > span.relative' => +1,
    'media (prefers-reduced-motion: reduce)'                 => +3,
    'media (max-width: 639px)'                               => +1,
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
    'media (min-width: 1024px)'                              => +1,
    'section#home'                                           => -3,
    'from'                                                   => +1,
    'to'                                                     => +1,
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
    '.woocommerce .es-myaccount-container button.woocommerce-Button--primary' => +1,
    '.woocommerce-page .es-myaccount-container button.woocommerce-Button--primary' => +1,
    '.woocommerce .es-myaccount-container button.woocommerce-form-save-address__submit' => +1,
    '.woocommerce-page .es-myaccount-container button.woocommerce-form-save-address__submit' => +1,
    '.woocommerce .es-myaccount-container .woocommerce-MyAccount-content button.button[type="submit"]' => +1,
    '.woocommerce .es-myaccount-container button.woocommerce-Button--primary:hover' => +1,
    '.woocommerce-page .es-myaccount-container button.woocommerce-Button--primary:hover' => +1,
    '.woocommerce .es-myaccount-container button.woocommerce-form-save-address__submit:hover' => +1,
    '.woocommerce-page .es-myaccount-container button.woocommerce-form-save-address__submit:hover' => +1,
    '.woocommerce .es-myaccount-container .woocommerce-MyAccount-content button.button[type="submit"]:hover' => +1,
    '.es-edit-account-page .password-input' => +1,
    '.es-edit-account-page .show-password-input' => +1,
    '.es-edit-account-page .ese-auth-input-wrap--password .input-text' => +1,
    '.woocommerce .es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row' => +1,
    '.woocommerce-page .es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row' => +1,
    '.woocommerce .es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row-wide' => +1,
    '.woocommerce-page .es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row-wide' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper label' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper label .required' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper input.input-text' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper select:not(.select2-hidden-accessible)' => +2,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper textarea' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper input.input-text:focus' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper select:not(.select2-hidden-accessible):focus' => +1,
    '.es-edit-address-form .woocommerce-address-fields__field-wrapper textarea:focus' => +1,
    '.es-edit-address-form .select2-container--default .select2-selection--single' => +1,
    '.es-edit-address-form .select2-container--default .select2-selection--single .select2-selection__rendered' => +1,
    '.es-edit-address-form .select2-container--default .select2-selection--single .select2-selection__arrow' => +1,
    '.es-edit-address-form .country_to_state--single' => +1,
    '.es-orders-page .woocommerce-orders-table' => +1,
    '.es-orders-page a.woocommerce-button.button' => +1,
    '.es-orders-page a.woocommerce-button.button.view' => +1,
    '.es-orders-page a.woocommerce-button.button.view:hover' => +1,
    '.es-orders-page a.woocommerce-button.button.pay' => +1,
    '.es-orders-page a.woocommerce-button.button.pay:hover' => +1,
    '.es-orders-page a.woocommerce-button.button.cancel' => +1,
    '.es-orders-page a.woocommerce-button.button.cancel:hover' => +1,
    '.es-order-details-wrapper' => +1,
    '.es-order-details-wrapper .woocommerce-order-details' => +2,
    '.es-order-details-wrapper .woocommerce-order-details__title' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details' => +2,
    '.es-order-details-wrapper table.woocommerce-table--order-details thead th' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details thead th.product-total' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td.product-total' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td.woocommerce-table__product-total' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td' => +2,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot th' => +3,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot td' => +5,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot tr:last-child th' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot tr:last-child td' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td a' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td a:hover' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details thead' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody tr' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td.woocommerce-table__product-name' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tbody td.woocommerce-table__product-total::before' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot tr' => +1,
    '.es-order-details-wrapper table.woocommerce-table--order-details tfoot tr:last-child' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .addresses' => +2,
    '.es-order-details-wrapper .woocommerce-customer-details .addresses::before' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .addresses::after' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .col-1' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .col-2' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .woocommerce-column__title' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details address' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details address p' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .woocommerce-customer-details--phone' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .woocommerce-customer-details--email' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .woocommerce-customer-details--phone::before' => +1,
    '.es-order-details-wrapper .woocommerce-customer-details .woocommerce-customer-details--email::before' => +1,
    'body.es-fixed-header-active .es-prod-main-grid > .ese-pdp-bento-stack' => +1,
    'body.admin-bar.es-fixed-header-active .es-prod-main-grid > .ese-pdp-bento-stack' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .ese-card--2' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .ese-card--3__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .ese-card--9__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--2' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--1__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--3__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--6__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--9__media' => +1,
    '.ese-blog-layout--masonry .ese-blog-item:nth-child(4n+3) .ese-card--10__media' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--1' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--3' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--9' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--10' => +2,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--1 .ese-card--1__media' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--3 .ese-card--3__media' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--9 .ese-card--9__media' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--10 .ese-card--10__media' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--2' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--2 .ese-card--2__panel' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--6' => +1,
    '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--6 .ese-card--6__media' => +1,
    '.ese-card--3__bottom-tab > span' => +1,
    '.ese-card--3__bottom-tab::after' => +1,
    '[data-home1-bottom-tab="true"]::after' => +2,
    '.ese-hero-glass-wrap' => +1,
    '.ese-hero-glass-notch__bg.is-vector-clipped' => +1,
    '.es-shop-hero__dots::after' => +2,
    '.ese-carved-card' => +1,
    '.ese-carved-card .ese-card-shadow-wrap' => +1,
    '.ese-carved-card .ese-corner-notch' => +1,
    '.ese-carved-card .ese-corner-notch__fillet' => +1,
    '.ese-carved-card:not(.is-vector-carved) .ese-card-bg-layer' => +2,
    '.ese-carved-card.is-vector-carved .ese-card-bg-layer' => +1,
    '[data-home1-hero-frame="true"]:not(.is-full-video) > div > .overflow-hidden:first-child' => +1,
    '[data-home1-hero-frame="true"]:not(.is-full-video) [data-home1-atmosphere="true"]' => +1,
    '[data-home1-bottom-tab="true"] > div' => +1,
    '[data-home1-bottom-tab="true"].is-unified-tab' => +1,
    '[data-home1-bottom-tab="true"].is-unified-tab::after' => +1,
    '[data-home1-bottom-tab="true"].is-unified-tab [data-home1-bottom-fillet="true"]' => +1,
    '.ese-unified-tab-svg' => +1,
    '.ese-card--3__bottom-tab.is-unified-tab' => +1,
    '.ese-card--3__bottom-tab.is-unified-tab::after' => +1,
    '.ese-card--3__bottom-tab.is-unified-tab .ese-card--3__bottom-fillet' => +1,
    'body.es-static-header-active .es-prod-hero' => +3,
    'media (min-width: 640px)' => +3,
    'media (min-width: 480px)' => +1,
    '.es-shop-hero__btn-secondary' => +1,
    '[data-navbar-header="true"] > div:last-of-type' => -1,
    '[data-navbar-header="true"] [data-navbar-row-wrap="true"]' => +1,
    '[data-navbar-header="true"] [data-inline-search-form="true"]' => +2,
    '[data-navbar-header="true"] [data-inline-search-form="true"]:focus-within' => +2,
    '.ese-hero-style--classic' => +1,
    '.ese-hero-style--liquid' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-notch' => +3,
    '.ese-hero-style--liquid .ese-hero-glass-notch__bg' => +1,
    'body.es-gpu-light-glass .ese-hero-style--liquid .ese-hero-glass-notch__bg' => +1,
    '.ese-hero-liquid-svg' => +1,
    'keyframes eseHeroLiquidComet' => +1,
    '.ese-hero-liquid-svg__rim' => +1,
    '.ese-hero-liquid-svg__comet-glow' => +2,
    '.ese-hero-liquid-svg__comet' => +2,
    '.ese-hero-style--liquid.is-full-video .ese-hero-liquid-svg__comet-glow' => +1,
    '.ese-hero-style--liquid.is-full-video .ese-hero-liquid-svg__comet' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-kicker' => +1,
    '.ese-hero-glass-kicker:last-child' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-kicker:last-child' => +1,
    '.ese-hero-liquid-kicker__icon' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-title' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-pill' => +2,
    '.ese-hero-glass-pill:first-child' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-pill:first-child' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-pill__bar' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-pill__text' => +1,
    '.ese-hero-style--liquid .ese-hero-glass-pill__badge' => +1,
    '.ese-hero-play--liquid' => +1,
    'keyframes eseHeroPlayRipple' => +1,
    '.ese-hero-play-ripple' => +3,
    '.ese-hero-play-ripple--d2' => +1,
    '.ese-hero-play-ripple--d3' => +1,
    '.ese-hero-play__core' => +1,
    '.ese-hero-ese--led' => +3,
    '.ese-hero-ese__fallback' => +1,
    '.ese-hero-ese__canvas' => +1,
    '.ese-hero-ese--led.is-led-ready' => +4,
    '.ese-hero-ese--led.is-led-ready .ese-hero-ese__fallback' => +1,
    '.ese-hero-ese--led.is-led-ready .ese-hero-ese__canvas' => +1,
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
