<?php
/**
 * My Account navigation
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/navigation.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_navigation');

$menuItems = function_exists('wc_get_account_menu_items') ? wc_get_account_menu_items() : [];

if (empty($menuItems)) {
    return;
}

$persianLabels = [
    'dashboard'       => 'پیشخوان کاربری',
    'orders'          => 'سفارش‌های من',
    'downloads'       => 'دانلود مدارک فنی و کاتالوگ',
    'edit-address'    => 'نشانی‌های ارسال و صورت‌حساب',
    'edit-account'    => 'مشخصات و کلمه عبور',
    'customer-logout' => 'خروج از حساب',
];
?>

<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e('Account pages', 'woocommerce'); ?>">
    <ul class="space-y-1.5">
        <?php foreach ($menuItems as $endpoint => $label) :
            $url = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url($endpoint) : es_wc_account_url();
            $isActive = false;

            if ($endpoint === 'dashboard') {
                $isAccountPage = function_exists('is_account_page') ? is_account_page() : false;
                $hasEndpoint   = function_exists('is_wc_endpoint_url') ? is_wc_endpoint_url() : false;
                $isActive      = ($isAccountPage && !$hasEndpoint);
            } else {
                $isActive = function_exists('is_wc_endpoint_url') ? is_wc_endpoint_url($endpoint) : false;
            }

            $isLogout = ($endpoint === 'customer-logout');
            $displayLabel = $persianLabels[$endpoint] ?? $label;
        ?>
            <li class="woocommerce-MyAccount-navigation-link woocommerce-MyAccount-navigation-link--<?php echo esc_attr($endpoint); ?> <?php echo $isActive ? 'is-active' : ''; ?>">
                <a href="<?php echo esc_url($url); ?>" class="group flex items-center justify-between rounded-2xl px-3.5 py-3 text-xs transition-all duration-200 <?php
                    if ($isActive) {
                        echo 'bg-emerald-700 text-white font-extrabold shadow-sm';
                    } elseif ($isLogout) {
                        echo 'text-rose-600 font-bold hover:bg-rose-50 hover:text-rose-700';
                    } else {
                        echo 'text-slate-700 font-bold hover:bg-emerald-50 hover:text-emerald-800';
                    }
                ?>">
                    <span class="flex items-center gap-2.5">
                        <?php if ($endpoint === 'dashboard') : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect></svg>
                        <?php elseif ($endpoint === 'orders') : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        <?php elseif ($endpoint === 'downloads') : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <?php elseif ($endpoint === 'edit-address') : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        <?php elseif ($endpoint === 'edit-account') : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <?php elseif ($isLogout) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-rose-500"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <?php else : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo $isActive ? 'text-white' : 'text-emerald-700'; ?>"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                        <?php endif; ?>
                        <span><?php echo esc_html($displayLabel); ?></span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 <?php echo $isActive ? 'text-white/80' : 'text-slate-300 group-hover:text-emerald-600'; ?> transition-colors"><path d="m15 18-6-6 6-6"></path></svg>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php do_action('woocommerce_after_account_navigation'); ?>
