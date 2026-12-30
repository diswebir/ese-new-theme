<?php
/**
 * Regression & TDD Test Suite for My Account Profile, Forms, Order Details & Mobile Layout Styling.
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';

echo "\n=================================================================\n";
echo "  AUDIT: MY ACCOUNT PROFILE, FORMS & MOBILE LAYOUT STYLING       \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$rootDir = dirname(__DIR__);

$myAccountTpl   = (string) file_get_contents($rootDir . '/woocommerce/myaccount/my-account.php');
$navTpl         = (string) file_get_contents($rootDir . '/woocommerce/myaccount/navigation.php');
$ordersTpl      = (string) file_get_contents($rootDir . '/woocommerce/myaccount/orders.php');
$editAccTpl     = (string) file_get_contents($rootDir . '/woocommerce/myaccount/form-edit-account.php');
$lostConfirmTpl = file_exists($rootDir . '/woocommerce/myaccount/lost-password-confirmation.php')
    ? (string) file_get_contents($rootDir . '/woocommerce/myaccount/lost-password-confirmation.php')
    : '';
$authJs         = (string) file_get_contents($rootDir . '/assets/js/account-auth.js');
$wcCss          = (string) file_get_contents($rootDir . '/assets/css/woocommerce-custom.css');

// 1. Mobile grid overflow fix: sidebar <aside> must have min-w-0 so horizontal nav does not widen mobile grid
$check(
    (bool) preg_match('/<aside[^>]*class="[^"]*\bmin-w-0\b[^"]*"/', $myAccountTpl),
    'ACC-STYLE-1',
    'my-account.php sidebar <aside> includes min-w-0 to prevent mobile grid track expansion and clipping'
);

// 2. Edit Account form: custom password toggles + WC duplicate .show-password-input hidden
$hasEditAccToggles = str_contains($editAccTpl, 'data-es-toggle-password="password_current"')
    && str_contains($editAccTpl, 'data-es-toggle-password="password_1"')
    && str_contains($editAccTpl, 'data-es-toggle-password="password_2"')
    && str_contains($editAccTpl, 'ese-auth-password-toggle');
$hasEditAccJsSupport = str_contains($authJs, '.es-edit-account-page [data-es-toggle-password]');
$hasEditAccHideWcEye = str_contains($wcCss, '.es-edit-account-page .show-password-input');

$check(
    $hasEditAccToggles && $hasEditAccJsSupport && $hasEditAccHideWcEye,
    'ACC-STYLE-2',
    'form-edit-account.php uses theme password toggles, hides WC .show-password-input, and account-auth.js binds them'
);

// 3. Unlayered WC button override neutralization for edit-account, edit-address, and account content buttons
$hasPrimaryBtnOverride = str_contains($wcCss, '.es-myaccount-container button.woocommerce-Button--primary')
    && str_contains($wcCss, '.es-myaccount-container button.woocommerce-form-save-address__submit');

$check(
    $hasPrimaryBtnOverride,
    'ACC-STYLE-3',
    'woocommerce-custom.css overrides unlayered WC button.button defaults on My Account primary submit buttons'
);

// 4. Edit Address form grid & select2/input styling inside .es-edit-address-form
$hasEditAddressGridCss = str_contains($wcCss, '.es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row')
    && str_contains($wcCss, '.es-edit-address-form .woocommerce-address-fields__field-wrapper .form-row-wide')
    && str_contains($wcCss, '.es-edit-address-form .select2-container--default .select2-selection--single');

$check(
    $hasEditAddressGridCss,
    'ACC-STYLE-4',
    'woocommerce-custom.css fixes .form-row-first/.form-row-last width inside CSS grid and styles inputs/select2'
);

// 5. View Order details & customer address cards styling
$hasViewOrderCss = str_contains($wcCss, '.es-order-details-wrapper .woocommerce-order-details')
    && str_contains($wcCss, '.es-order-details-wrapper table.woocommerce-table--order-details')
    && str_contains($wcCss, '.es-order-details-wrapper .woocommerce-customer-details .addresses');

$check(
    $hasViewOrderCss,
    'ACC-STYLE-5',
    'woocommerce-custom.css styles View Order details table and customer billing/shipping address cards'
);

// 6. Orders table flush inside its rounded card wrapper
$hasOrdersFlushCss = str_contains($wcCss, '.es-orders-page .woocommerce-orders-table');

$check(
    $hasOrdersFlushCss,
    'ACC-STYLE-6',
    'woocommerce-custom.css removes inner margin/border conflict on .es-orders-page .woocommerce-orders-table'
);

// 7. Lost password confirmation template override with themed .ese-auth-page wrapper & hooks
$hasLostConfirm = $lostConfirmTpl !== ''
    && str_contains($lostConfirmTpl, '@version 3.9.0')
    && str_contains($lostConfirmTpl, 'ese-auth-page')
    && str_contains($lostConfirmTpl, 'woocommerce_before_lost_password_confirmation_message')
    && str_contains($lostConfirmTpl, 'woocommerce_lost_password_confirmation_message')
    && str_contains($lostConfirmTpl, 'woocommerce_after_lost_password_confirmation_message');

$check(
    $hasLostConfirm,
    'ACC-STYLE-7',
    'lost-password-confirmation.php overrides WC 3.9.0 with themed .ese-auth-page layout and core hooks'
);

// 8. Responsive Orders: mobile cards used up to lg (avoiding WC smallscreen 768px table clash) + button override
$check(
    str_contains($ordersTpl, 'hidden lg:block') && str_contains($ordersTpl, 'lg:hidden'),
    'ACC-RESP-1',
    'orders.php shows card layout up to <1024px (lg:hidden) and table at >=1024px (hidden lg:block) to avoid WC 768px smallscreen clash'
);

$check(
    str_contains($wcCss, '.es-orders-page a.woocommerce-button.button'),
    'ACC-RESP-2',
    'woocommerce-custom.css overrides unlayered WC a.button on mobile/tablet order action buttons'
);

// 9. Responsive View Order: .col-1 / .col-2 must reset grid-column so mobile stacks 1 column
$check(
    str_contains($wcCss, 'grid-column: auto !important'),
    'ACC-RESP-3',
    'woocommerce-custom.css resets Tailwind .col-1/.col-2 grid-column inside view-order .addresses so mobile stacks 1 column'
);

// 10. Responsive Sidebar & Navigation: no hidden horizontal cutoff on mobile and spacious lg sidebar at 1024px
$check(
    str_contains($myAccountTpl, 'lg:col-span-4 xl:col-span-3') && str_contains($myAccountTpl, 'lg:col-span-8 xl:col-span-9'),
    'ACC-RESP-4',
    'my-account.php uses 4/8 split at lg (1024px) and 3/9 at xl (1280px+) so sidebar nav has breathing room'
);

$check(
    str_contains($navTpl, 'grid-cols-2') && str_contains($navTpl, 'sm:flex-wrap'),
    'ACC-RESP-5',
    'navigation.php wraps all account tabs into a responsive 2-col/wrap pill layout on mobile & tablet'
);

// 11. Select2 hidden accessible select exclusion
$check(
    str_contains($wcCss, 'select:not(.select2-hidden-accessible)'),
    'ACC-RESP-6',
    'woocommerce-custom.css excludes .select2-hidden-accessible from full-width select styling'
);

// 12. View Order table responsive mobile stacked layout + column alignment
$check(
    str_contains($wcCss, 'woocommerce-table__product-total::before') && str_contains($wcCss, '.es-order-details-wrapper table.woocommerce-table--order-details tfoot tr'),
    'ACC-RESP-7',
    'woocommerce-custom.css stacks order-details table cleanly on mobile with inline price labels and aligned footer rows'
);

// 13. Updated My Account navigation labels & simplified profile header copy
$check(
    str_contains($navTpl, "'لیست سفارشات'")
    && str_contains($navTpl, "'گارانتی و خدمات پس از فروش'")
    && str_contains($navTpl, "'آدرس‌ها'")
    && str_contains($navTpl, "'حساب کاربری'"),
    'ACC-COPY-1',
    'navigation.php uses concise labels (لیست سفارشات, گارانتی و خدمات پس از فروش, آدرس‌ها, حساب کاربری)'
);

$check(
    !str_contains($myAccountTpl, 'تاییدشده سامانه ستاد')
    && str_contains($myAccountTpl, "\$rawTitleOpt = __('حساب کاربری', 'erfansanat')")
    && str_contains($myAccountTpl, '$legacyDesc'),
    'ACC-COPY-2',
    'my-account.php simplifies profile header metadata and suppresses verbose legacy default copy'
);

$check(
    // FE-17: the labels now go through esc_html_e().
    str_contains($myAccountTpl, "<span><?php esc_html_e('فروشگاه', 'erfansanat'); ?></span>")
    && str_contains($myAccountTpl, "<span><?php esc_html_e('استعلام جدید', 'erfansanat'); ?></span>")
    && !str_contains($myAccountTpl, '<span>فروشگاه محصولات</span>')
    && !str_contains($myAccountTpl, '<span>ثبت استعلام قیمت جدید</span>'),
    'ACC-COPY-3',
    'my-account.php header action buttons use concise labels (فروشگاه, استعلام جدید)'
);

$orderCustomerTplPath = $rootDir . '/woocommerce/order/order-details-customer.php';
$orderCustomerTpl     = file_exists($orderCustomerTplPath) ? (string) file_get_contents($orderCustomerTplPath) : '';
$check(
    $orderCustomerTpl !== ''
    && str_contains($orderCustomerTpl, 'woocommerce_order_details_after_customer_address')
    && str_contains($orderCustomerTpl, 'woocommerce_order_details_after_customer_details')
    && str_contains($orderCustomerTpl, 'کد پستی')
    && str_contains($orderCustomerTpl, 'تلفن تماس')
    && str_contains($orderCustomerTpl, 'ایمیل')
    && str_contains($wcCss, 'woocommerce-customer-details--phone::before'),
    'ACC-UI-1',
    'order/order-details-customer.php renders structured Persian address & contact cards and suppresses WC glyph ::before icons'
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
