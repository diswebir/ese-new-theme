<?php
/**
 * My Account navigation
 *
 * Reference-matched sidebar navigation for WooCommerce My Account.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

if (!function_exists('is_user_logged_in') || !is_user_logged_in() || (int) get_current_user_id() <= 0) {
    return;
}

do_action('woocommerce_before_account_navigation');

$currentUserId = get_current_user_id();
$orderCount    = ($currentUserId > 0 && function_exists('wc_get_customer_order_count')) ? (int) wc_get_customer_order_count($currentUserId) : 0;
$inquiryCount  = 0;
if ($currentUserId > 0 && class_exists('\ErfanSanat\Theme\Admin\SubmissionsManager')) {
    $inquiryCount = count(\ErfanSanat\Theme\Admin\SubmissionsManager::getUserInquiries($currentUserId, 50));
}
$accountUrl    = function_exists('es_wc_account_url') ? es_wc_account_url() : home_url('/my-account/');
$isAccountPage = function_exists('is_account_page') ? is_account_page() : false;
$hasEndpoint   = function_exists('is_wc_endpoint_url') ? is_wc_endpoint_url() : false;
$isDashboard   = ($isAccountPage && !$hasEndpoint) || (!$isAccountPage && !$hasEndpoint);
$activeTabQ    = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab parameter, no state change
if (!in_array($activeTabQ, ['overview', 'inquiries', 'warranty'], true)) {
    $activeTabQ = 'overview';
}

$faNum = static function (int $num): string {
    return function_exists('es_fa_num') ? es_fa_num((string) $num) : (function_exists('es_to_persian_digits') ? es_to_persian_digits((string) $num) : (string) $num);
};

$menuItems = function_exists('wc_get_account_menu_items') ? wc_get_account_menu_items() : [];

$navItems = [
    [
        'key'      => 'overview',
        'endpoint' => 'dashboard',
        'label'    => __('پیشخوان کاربری', 'erfansanat'),
        'url'      => $accountUrl,
        'active'   => ($isDashboard && $activeTabQ === 'overview'),
        'is_tab'   => $isDashboard,
        'badge'    => null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers h-4 w-4 shrink-0" aria-hidden="true"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"></path><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"></path><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"></path></svg>',
    ],
    [
        'key'      => 'orders',
        'endpoint' => 'orders',
        'label'    => __('لیست سفارشات', 'erfansanat'),
        'url'      => function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : add_query_arg('orders', '', $accountUrl),
        'active'   => function_exists('is_wc_endpoint_url') && (is_wc_endpoint_url('orders') || is_wc_endpoint_url('view-order')),
        'is_tab'   => false,
        'badge'    => $orderCount > 0 ? $faNum($orderCount) : null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-4 w-4 shrink-0" aria-hidden="true"><path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path></svg>',
    ],
    [
        'key'      => 'inquiries',
        'endpoint' => 'inquiries',
        'label'    => __('استعلام‌ها و پیش‌فاکتور', 'erfansanat'),
        'url'      => add_query_arg('tab', 'inquiries', $accountUrl),
        'active'   => ($isDashboard && $activeTabQ === 'inquiries'),
        'is_tab'   => $isDashboard,
        'badge'    => $inquiryCount > 0 ? $faNum($inquiryCount) : null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-text h-4 w-4 shrink-0" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>',
    ],
    [
        'key'      => 'warranty',
        'endpoint' => 'warranty',
        'label'    => __('گارانتی و خدمات پس از فروش', 'erfansanat'),
        'url'      => add_query_arg('tab', 'warranty', $accountUrl),
        'active'   => ($isDashboard && $activeTabQ === 'warranty'),
        'is_tab'   => $isDashboard,
        'badge'    => null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4 w-4 shrink-0" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    ],
    [
        'key'      => 'downloads',
        'endpoint' => 'downloads',
        'label'    => __('نقشه‌های فنی و مستندات', 'erfansanat'),
        'url'      => function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('downloads') : add_query_arg('downloads', '', $accountUrl),
        'active'   => function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('downloads'),
        'is_tab'   => false,
        'badge'    => null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-folder-down h-4 w-4 shrink-0" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"></path><path d="M12 10v6"></path><path d="m15 13-3 3-3-3"></path></svg>',
    ],
    [
        'key'      => 'edit-address',
        'endpoint' => 'edit-address',
        'label'    => __('آدرس‌ها', 'erfansanat'),
        'url'      => function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('edit-address') : add_query_arg('edit-address', '', $accountUrl),
        'active'   => function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('edit-address'),
        'is_tab'   => false,
        'badge'    => null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-building-2 h-4 w-4 shrink-0" aria-hidden="true"><path d="M10 12h4"></path><path d="M10 8h4"></path><path d="M14 21v-3a2 2 0 0 0-4 0v3"></path><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"></path></svg>',
    ],
    [
        'key'      => 'edit-account',
        'endpoint' => 'edit-account',
        'label'    => __('حساب کاربری', 'erfansanat'),
        'url'      => function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('edit-account') : add_query_arg('edit-account', '', $accountUrl),
        'active'   => function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('edit-account'),
        'is_tab'   => false,
        'badge'    => null,
        'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>',
    ],
];

// Preserve custom endpoints registered by third-party plugins via woocommerce_account_menu_items.
if (is_array($menuItems) && !empty($menuItems)) {
    $knownEndpoints = array_column($navItems, 'endpoint');
    foreach ($menuItems as $epKey => $epLabel) {
        $epSlug = (string) $epKey;
        if ($epSlug === 'customer-logout' || $epSlug === 'dashboard' || in_array($epSlug, $knownEndpoints, true)) {
            continue;
        }
        $navItems[] = [
            'key'      => $epSlug,
            'endpoint' => $epSlug,
            'label'    => (string) $epLabel,
            'url'      => function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url($epSlug) : add_query_arg($epSlug, '', $accountUrl),
            'active'   => function_exists('is_wc_endpoint_url') && is_wc_endpoint_url($epSlug),
            'is_tab'   => false,
            'badge'    => null,
            'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v8"></path><path d="M8 12h8"></path></svg>',
        ];
    }
}
?>

<nav class="woocommerce-MyAccount-navigation grid grid-cols-2 gap-1.5 sm:flex sm:flex-wrap sm:gap-2 lg:flex lg:flex-col lg:gap-1.5" aria-label="<?php esc_attr_e('منوی پنل کاربری', 'erfansanat'); ?>">
    <?php foreach ($navItems as $item) :
        $isActive = (bool) $item['active'];
        $cls = 'woocommerce-MyAccount-navigation-link woocommerce-MyAccount-navigation-link--' . esc_attr($item['endpoint']) . ' flex min-w-0 items-center justify-between gap-2 rounded-2xl px-3 py-2.5 sm:px-3.5 lg:px-4 lg:py-3.5 text-right text-[11px] sm:text-xs font-extrabold transition-all cursor-pointer lg:w-full ' . (
            $isActive
                ? 'is-active bg-emerald-700 text-white shadow-xs'
                : 'bg-slate-50/70 lg:bg-transparent text-slate-600 hover:bg-slate-50 hover:text-emerald-800'
        );
        $iconHtml = str_replace(
            'class="',
            'class="' . ($isActive ? 'text-white ' : 'text-slate-500 '),
            $item['icon']
        );
    ?>
        <?php if ($item['is_tab']) : ?>
            <button type="button" data-account-tab-btn="<?php echo esc_attr($item['key']); ?>" class="<?php echo esc_attr($cls); ?>">
                <span class="flex min-w-0 items-center gap-2 lg:gap-3">
                    <?php echo $iconHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG icon from the menu definition ?>
                    <span class="truncate lg:whitespace-normal lg:leading-5"><?php echo esc_html($item['label']); ?></span>
                </span>
                <?php if ($item['badge'] !== null) : ?>
                    <span data-account-tab-badge="true" class="shrink-0 font-mono text-[10.5px] sm:text-xs font-black tabular-nums <?php echo $isActive ? 'text-white/90' : 'text-slate-500'; ?>"><?php echo esc_html($item['badge']); ?></span>
                <?php endif; ?>
            </button>
        <?php else : ?>
            <a href="<?php echo esc_url($item['url']); ?>" class="<?php echo esc_attr($cls); ?>">
                <span class="flex min-w-0 items-center gap-2 lg:gap-3">
                    <?php echo $iconHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG icon from the menu definition ?>
                    <span class="truncate lg:whitespace-normal lg:leading-5"><?php echo esc_html($item['label']); ?></span>
                </span>
                <?php if ($item['badge'] !== null) : ?>
                    <span data-account-tab-badge="true" class="shrink-0 font-mono text-[10.5px] sm:text-xs font-black tabular-nums <?php echo $isActive ? 'text-white/90' : 'text-slate-500'; ?>"><?php echo esc_html($item['badge']); ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<?php do_action('woocommerce_after_account_navigation'); ?>
