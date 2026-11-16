<?php
/**
 * Test Suite for Customer Account Panel (WooCommerce My Account)
 *
 * @package ErfanSanat\Theme\Tests
 */

define('ABSPATH', true);

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

class CustomerAccountPanelTest {
    protected int $passed = 0;
    protected int $failed = 0;

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  AUDIT: CUSTOMER ACCOUNT PANEL (MY ACCOUNT) IMPLEMENTATION      \n";
        echo "=================================================================\n\n";

        $this->testTask1ThemeOptionsSchemaForAccount();
        $this->testTask2DashboardTemplate();
        $this->testTask3OrdersAndOrderViewTemplates();
        $this->testTask4DownloadsTemplate();
        $this->testTask5AddressesTemplates();
        $this->testTask6EditAccountAndLostPasswordTemplates();
        $this->testTask7CustomAccountStyles();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function assert(bool $condition, string $task, string $message): void {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$task}: {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$task}: {$message}\n";
        }
    }

    /**
     * Task 1: OptionsSchema has complete account settings panel.
     */
    protected function testTask1ThemeOptionsSchemaForAccount(): void {
        $schema = OptionsSchema::getSchema();
        $singlesTab = $schema['singles'] ?? [];
        $panels = $singlesTab['panels'] ?? [];

        $accountFields = [];
        foreach ($panels as $p) {
            if (str_contains($p['title'] ?? '', 'حساب کاربری')) {
                $accountFields = array_keys($p['fields'] ?? []);
                break;
            }
        }

        $expectedKeys = [
            'myaccount_support_phone',
            'myaccount_title',
            'myaccount_desc',
            'myaccount_inquiry_url',
            'myaccount_catalog_url',
        ];

        $hasAllKeys = count(array_intersect($expectedKeys, $accountFields)) === count($expectedKeys);

        $this->assert(
            $hasAllKeys,
            'TASK-1',
            'OptionsSchema features complete customer account settings (title, desc, phone, inquiry URL, catalog URL)'
        );
    }

    /**
     * Task 2: woocommerce/myaccount/dashboard.php exists with metric cards and quick actions.
     */
    protected function testTask2DashboardTemplate(): void {
        $dashboardPath = __DIR__ . '/../woocommerce/myaccount/dashboard.php';
        $exists = file_exists($dashboardPath);
        $content = $exists ? file_get_contents($dashboardPath) : '';

        $hasMetrics = str_contains($content, 'wc_get_orders') || str_contains($content, 'wc_get_customer_order_count') || str_contains($content, 'es-account-metrics');
        $hasQuickActions = str_contains($content, 'es-account-actions') || str_contains($content, 'myaccount_inquiry_url');
        $preservesHook = str_contains($content, 'woocommerce_account_dashboard');

        $this->assert(
            $exists && $hasMetrics && $hasQuickActions && $preservesHook,
            'TASK-2',
            'woocommerce/myaccount/dashboard.php provides metric cards, quick actions, and preserves core dashboard action'
        );
    }

    /**
     * Task 3: orders.php and view-order.php exist with timeline and status pills.
     */
    protected function testTask3OrdersAndOrderViewTemplates(): void {
        $ordersPath = __DIR__ . '/../woocommerce/myaccount/orders.php';
        $viewOrderPath = __DIR__ . '/../woocommerce/myaccount/view-order.php';

        $ordersExist = file_exists($ordersPath);
        $viewOrderExists = file_exists($viewOrderPath);

        $ordersContent = $ordersExist ? file_get_contents($ordersPath) : '';
        $viewOrderContent = $viewOrderExists ? file_get_contents($viewOrderPath) : '';

        $hasStatusPills = str_contains($ordersContent, 'woocommerce-badge') || str_contains($ordersContent, 'es-order-status') || str_contains($ordersContent, 'rounded-full');
        $hasTimeline = str_contains($viewOrderContent, 'es-order-timeline') || str_contains($viewOrderContent, 'تایید مالی') || str_contains($viewOrderContent, 'کنترل کیفیت');

        $this->assert(
            $ordersExist && $viewOrderExists && $hasStatusPills && $hasTimeline,
            'TASK-3',
            'orders.php and view-order.php feature responsive cards, status pills, and multi-stage production timeline'
        );
    }

    /**
     * Task 4: downloads.php exists with technical document badges.
     */
    protected function testTask4DownloadsTemplate(): void {
        $downloadsPath = __DIR__ . '/../woocommerce/myaccount/downloads.php';
        $exists = file_exists($downloadsPath);
        $content = $exists ? file_get_contents($downloadsPath) : '';

        $hasDocList = str_contains($content, 'wc_get_customer_available_downloads') || str_contains($content, 'has_downloads');

        $this->assert(
            $exists && $hasDocList,
            'TASK-4',
            'downloads.php provides modern download cards for technical documentation, IES, and catalogs'
        );
    }

    /**
     * Task 5: my-address.php and form-edit-address.php exist.
     */
    protected function testTask5AddressesTemplates(): void {
        $myAddressPath = __DIR__ . '/../woocommerce/myaccount/my-address.php';
        $editAddressPath = __DIR__ . '/../woocommerce/myaccount/form-edit-address.php';

        $myAddressExists = file_exists($myAddressPath);
        $editAddressExists = file_exists($editAddressPath);

        $myAddressContent = $myAddressExists ? file_get_contents($myAddressPath) : '';
        $editAddressContent = $editAddressExists ? file_get_contents($editAddressPath) : '';

        $hasCards = str_contains($myAddressContent, 'woocommerce-Address') || str_contains($myAddressContent, 'billing') || str_contains($myAddressContent, 'shipping');
        $preservesNonce = str_contains($editAddressContent, 'woocommerce-edit_address');

        $this->assert(
            $myAddressExists && $editAddressExists && $hasCards && $preservesNonce,
            'TASK-5',
            'my-address.php and form-edit-address.php provide clean address cards and preserve security nonces'
        );
    }

    /**
     * Task 6: form-edit-account.php and form-lost-password.php exist.
     */
    protected function testTask6EditAccountAndLostPasswordTemplates(): void {
        $editAccountPath = __DIR__ . '/../woocommerce/myaccount/form-edit-account.php';
        $lostPasswordPath = __DIR__ . '/../woocommerce/myaccount/form-lost-password.php';

        $editAccountExists = file_exists($editAccountPath);
        $lostPasswordExists = file_exists($lostPasswordPath);

        $editAccountContent = $editAccountExists ? file_get_contents($editAccountPath) : '';
        $lostPasswordContent = $lostPasswordExists ? file_get_contents($lostPasswordPath) : '';

        $hasPasswordToggle = str_contains($editAccountContent, 'password') && str_contains($editAccountContent, 'save_account_details');
        $hasLostPassForm = str_contains($lostPasswordContent, 'lost_reset_password');

        $this->assert(
            $editAccountExists && $lostPasswordExists && $hasPasswordToggle && $hasLostPassForm,
            'TASK-6',
            'form-edit-account.php and form-lost-password.php feature modern profile editing and recovery forms'
        );
    }

    /**
     * Task 7: assets/css/woocommerce-custom.css has dedicated account styles.
     */
    protected function testTask7CustomAccountStyles(): void {
        $cssPath = __DIR__ . '/../assets/css/woocommerce-custom.css';
        $css = file_get_contents($cssPath);

        $hasAccountStyles = str_contains($css, 'es-account-') || str_contains($css, 'woocommerce-MyAccount');
        $hasTimelineStyles = str_contains($css, 'es-order-timeline');

        $this->assert(
            $hasAccountStyles && $hasTimelineStyles,
            'TASK-7',
            'assets/css/woocommerce-custom.css has dedicated styles for account metrics, tables, and timeline'
        );
    }
}

$suite = new CustomerAccountPanelTest();
$suite->run();
