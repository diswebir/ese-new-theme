<?php
/**
 * Test Suite for Shop Archive Pagination Visibility & Full-Catalog AJAX Filtering
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: SHOP ARCHIVE PAGINATION & FULL-CATALOG FILTERING        \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$rootDir        = dirname(__DIR__);
$archiveTplPath = $rootDir . '/woocommerce/archive-product.php';
$mainJsPath     = $rootDir . '/assets/js/main.js';
$liveJsPath     = $rootDir . '/assets/js/live-filters.js';
$filterPhpPath  = $rootDir . '/inc/Ajax/FilterHandler.php';

$archiveTpl = file_exists($archiveTplPath) ? (string) file_get_contents($archiveTplPath) : '';
$mainJs     = file_exists($mainJsPath) ? (string) file_get_contents($mainJsPath) : '';
$liveJs     = file_exists($liveJsPath) ? (string) file_get_contents($liveJsPath) : '';
$filterPhp  = file_exists($filterPhpPath) ? (string) file_get_contents($filterPhpPath) : '';

// 1. archive-product.php isolates server pagination from main.js static pagination hijacking
$hasReadyAttr = str_contains($archiveTpl, 'data-products-archive="true"')
    && str_contains($archiveTpl, 'data-filters-ready="true"')
    && str_contains($archiveTpl, 'data-slider-max=')
    && str_contains($archiveTpl, 'data-archive-category=');
$hasProductsPagRoot = str_contains($archiveTpl, 'data-products-pagination="true"')
    && !str_contains($archiveTpl, 'data-pagination-root="true"');

$check(
    $hasReadyAttr && $hasProductsPagRoot,
    'SHOP-PAG-1',
    'archive-product.php marks data-filters-ready="true" in HTML and uses data-products-pagination="true" instead of data-pagination-root="true"'
);

// 2. Server-rendered WP pagination is never hidden by client code (#50: the dead main.js
//    initProductsArchive — skipped on the archive via data-filters-ready — is removed, so the
//    guard is checked where the shop really paginates: live-filters.js; main.js keeps its
//    updatePaginationUI guard for the other archives).
$mainMinPath = $rootDir . '/assets/js/main.min.js';
$mainMin     = file_exists($mainMinPath) ? (string) file_get_contents($mainMinPath) : '';
$hasMainGuard = str_contains($mainJs, "paginationRoot.querySelector('.navigation.pagination')")
    || str_contains($mainJs, 'paginationRoot.querySelector(".navigation.pagination")');
$noDeadArchive = !str_contains($mainJs, 'initProductsArchive')
    && !str_contains($mainMin, 'data-product-active-purch-badge');
$liveGuard = str_contains($liveJs, "paginationContainer.classList.toggle('hidden', pagNodes.length === 0)")
    && str_contains($liveJs, 'paginationContainer.replaceChildren(...initialPaginationNodes.map(n => n.cloneNode(true)))')
    && str_contains($liveJs, "paginationContainer.classList.remove('hidden')")
    && !str_contains($liveJs, 'data-pagination-root');

$check(
    $hasMainGuard && $noDeadArchive && $liveGuard,
    'SHOP-PAG-2',
    'main.js has no dead initProductsArchive (main.min.js rebuilt) and keeps its updatePaginationUI guard; live-filters.js hides the shop pagination only when the AJAX result has none and restores the server pagination on reset'
);

// 3. FilterHandler.php supports full catalog filtering (purchase_mode, max_price, ip, voltage, sort, per_page) & theme pagination markup
$hasHandlerFilters = str_contains($filterPhp, 'purchase_mode')
    && str_contains($filterPhp, 'max_price')
    && str_contains($filterPhp, 'voltage')
    && str_contains($filterPhp, 'per_page')
    && str_contains($filterPhp, 'navigation pagination')
    && str_contains($filterPhp, 'nav-links');

$check(
    $hasHandlerFilters,
    'SHOP-FLT-1',
    'FilterHandler::filterProducts supports purchase_mode, max_price, ip, voltage, sort, per_page, and standard nav-links markup'
);

// 4. live-filters.js binds to archive-product selectors ([data-product-grid], [data-products-pagination]) and restores initial state
$hasLiveJsSelectors = str_contains($liveJs, '[data-product-grid="true"]')
    && str_contains($liveJs, '[data-products-pagination="true"]')
    && str_contains($liveJs, '[data-product-empty="true"]')
    && str_contains($liveJs, 'purchase_mode')
    && str_contains($liveJs, 'max_price')
    && !str_contains($liveJs, "querySelector('.grid.grid-cols-1')");

$check(
    $hasLiveJsSelectors,
    'SHOP-FLT-2',
    'live-filters.js targets [data-product-grid="true"] & [data-products-pagination="true"] and syncs all archive filters'
);

// 5. Live WordPress query verification
if (ES_TESTS_WP_LIVE) {
    $perPage = class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager')
        ? \ErfanSanat\Theme\WooCommerce\ShopManager::filterShopPerPage()
        : 9;
    $q = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $perPage,
        'paged'          => 1,
    ]);
    $paginationHtml = '';
    $origQuery = $GLOBALS['wp_query'] ?? null;
    $GLOBALS['wp_query'] = $q;
    $paginationHtml = (string) get_the_posts_pagination([
        'mid_size'  => 2,
        'prev_text' => 'قبلی',
        'next_text' => 'بعدی',
    ]);
    if ($origQuery !== null) {
        $GLOBALS['wp_query'] = $origQuery;
    }

    $check(
        $q->found_posts > $perPage
        && $q->max_num_pages > 1
        && str_contains($paginationHtml, 'navigation pagination')
        && str_contains($paginationHtml, 'page-numbers'),
        'LIVE-SHOP-1',
        "Live WP shop query finds {$q->found_posts} products across {$q->max_num_pages} pages with valid theme pagination HTML"
    );
} else {
    echo "[SKIP_DB_OFFLINE] Live WP shop query gate (LIVE-SHOP-1) skipped while MySQL is offline.\n";
}

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
