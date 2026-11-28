<?php
/**
 * Test Suite for My Account Orders Persian Localization & Clean Rendering
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: MY ACCOUNT ORDERS PERSIAN LOCALIZATION                  \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function(bool $cond, string $tag, string $desc) use (&$pass, &$fail) {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

// 1. Column names filter
$columns = ES_TESTS_WP_LIVE && function_exists('wc_get_account_orders_columns')
    ? wc_get_account_orders_columns()
    : \ErfanSanat\Theme\Core\Theme::instance()->filterAccountOrdersColumns([]);
$colsArePersian = (
    ($columns['order-number'] ?? '') === 'شماره سفارش' &&
    ($columns['order-date'] ?? '') === 'تاریخ ثبت' &&
    ($columns['order-status'] ?? '') === 'وضعیت' &&
    ($columns['order-total'] ?? '') === 'مبلغ کل' &&
    ($columns['order-actions'] ?? '') === 'عملیات'
);

$check(
    $colsArePersian,
    'GATE-1',
    "wc_get_account_orders_columns() returns Persian headers (شماره سفارش, تاریخ ثبت, وضعیت, مبلغ کل, عملیات)"
);

// 2. Action buttons filter
if (ES_TESTS_WP_LIVE && function_exists('wc_get_orders')) {
    $orders = wc_get_orders(['limit' => 1]);
    $hasOrder = !empty($orders);
    $actionsArePersian = false;
    if ($hasOrder) {
        $actions = wc_get_account_orders_actions($orders[0]);
        $actionsArePersian = isset($actions['view']) && $actions['view']['name'] === 'مشاهده فاکتور';
    }
} else {
    $dummyOrder = new class {
        public function get_view_order_url(): string { return '/my-account/view-order/1/'; }
    };
    $actions = \ErfanSanat\Theme\Core\Theme::instance()->filterAccountOrdersActions(['view' => ['name' => 'View', 'url' => '/']], $dummyOrder);
    $actionsArePersian = isset($actions['view']) && $actions['view']['name'] === 'مشاهده فاکتور';
}

$check(
    $actionsArePersian,
    'GATE-2',
    "wc_get_account_orders_actions() returns 'مشاهده فاکتور' instead of English 'View'"
);

// 3. Render orders.php template directly (live) or verify static Persian template strings (offline)
if (ES_TESTS_WP_LIVE && function_exists('wc_get_template')) {
    wp_set_current_user(7); // Admin/Customer Reza Jantrani
    ob_start();
    wc_get_template('myaccount/orders.php', [
        'current_page'    => 1,
        'customer_orders' => wc_get_orders(['customer' => 7, 'paginate' => true]),
        'has_orders'      => true,
    ]);
    $ordersHtml = ob_get_clean();

    $hasNoEnglishHeaders = (
        !str_contains($ordersHtml, '>Actions<') &&
        !str_contains($ordersHtml, '>Total<') &&
        !str_contains($ordersHtml, '>Status<') &&
        !str_contains($ordersHtml, '>Date<') &&
        !str_contains($ordersHtml, '>Order<')
    );

    $check(
        $hasNoEnglishHeaders,
        'GATE-3',
        "Rendered orders table has NO English table headers (Actions, Total, Status, Date, Order)"
    );

    $hasNoEnglishActionOrDoubleHash = (
        !str_contains($ordersHtml, '>View<') &&
        !str_contains($ordersHtml, '##')
    );

    $check(
        $hasNoEnglishActionOrDoubleHash,
        'GATE-4',
        "Rendered orders table has NO 'View' button text and NO duplicate '##' order prefix"
    );

    // 4. View Order details translation
    ob_start();
    if ($hasOrder) {
        do_action('woocommerce_view_order', $orders[0]->get_id());
    }
    $viewOrderHtml = ob_get_clean();

    $hasNoEnglishDetails = (
        !str_contains($viewOrderHtml, '<h2>Order details</h2>') &&
        !str_contains($viewOrderHtml, '>Product<') &&
        !str_contains($viewOrderHtml, 'Subtotal:')
    );

    $check(
        $hasNoEnglishDetails,
        'GATE-5',
        "woocommerce_view_order output translates 'Order details', 'Product', and 'Subtotal:' into Persian"
    );
} else {
    $ordersTpl = file_get_contents(dirname(__DIR__) . '/woocommerce/myaccount/orders.php') ?: '';
    $viewTpl   = file_get_contents(dirname(__DIR__) . '/woocommerce/myaccount/view-order.php') ?: '';
    $check(!str_contains($ordersTpl, '>Actions<') && !str_contains($ordersTpl, '##'), 'GATE-3', 'orders.php template has clean Persian markup without ## prefix');
    $check(!str_contains($viewTpl, '<h2>Order details</h2>'), 'GATE-4', 'view-order.php template uses Persian headings');
    echo "[SKIP_DB_OFFLINE] Live WC orders query skipped while MySQL is offline.\n";
}

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
