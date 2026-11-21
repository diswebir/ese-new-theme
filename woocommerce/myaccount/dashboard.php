<?php
/**
 * My Account Dashboard
 *
 * Shows account overview, metric cards, quick actions, and recent orders.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$currentUserId = get_current_user_id();
$currentUser   = $current_user ?? wp_get_current_user();

// 1. Fetch metrics
$totalOrderCount = function_exists('wc_get_customer_order_count') ? wc_get_customer_order_count($currentUserId) : 0;
$activeOrders = function_exists('wc_get_orders') ? wc_get_orders([
    'customer_id' => $currentUserId,
    'status'      => ['processing', 'pending', 'on-hold'],
    'limit'       => 10,
]) : [];
$activeOrderCount = is_array($activeOrders) ? count($activeOrders) : 0;

$availableDownloads = function_exists('wc_get_customer_available_downloads') ? wc_get_customer_available_downloads($currentUserId) : [];
$downloadCount = is_array($availableDownloads) ? count($availableDownloads) : 0;

$shippingCity = get_user_meta($currentUserId, 'shipping_city', true);
if (empty($shippingCity)) {
    $shippingCity = get_user_meta($currentUserId, 'billing_city', true);
}
$displayCity = !empty($shippingCity) ? $shippingCity : 'ثبت‌نشده';

// Quick links
$inquiryUrl = function_exists('es_opt') ? es_opt('myaccount_inquiry_url', home_url('/contact/')) : home_url('/contact/');
$catalogUrl = function_exists('es_opt') ? es_opt('myaccount_catalog_url', home_url('/shop/')) : home_url('/shop/');

// Fetch recent 3 orders
$recentOrders = function_exists('wc_get_orders') ? wc_get_orders([
    'customer_id' => $currentUserId,
    'limit'       => 3,
    'orderby'     => 'date',
    'order'       => 'DESC',
]) : [];
?>

<div class="es-account-dashboard space-y-8">

    <!-- Dashboard Overview Header -->
    <div class="border-b border-slate-100 pb-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900 sm:text-lg">میز کار و وضعیت حساب کاربری</h2>
                <p class="text-xs text-slate-500">خلاصه پیشرفت سفارش‌ها، مدارک مهندسی و دسترسی‌های سریع بازرگانی</p>
            </div>
        </div>
    </div>

    <!-- Metric Cards Grid (BUG-ACC-01) -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4 sm:gap-4 es-account-metrics">
        <!-- Metric 1: Total Orders -->
        <a href="<?php echo esc_url(es_wc_account_url('orders')); ?>" class="group block rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 transition-colors group-hover:text-emerald-700">کل سفارش‌ها</span>
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700 transition-transform duration-200 group-hover:scale-110">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1">
                <span class="text-2xl sm:text-3xl font-black text-slate-900 transition-colors group-hover:text-emerald-950"><?php echo esc_html((string) $totalOrderCount); ?></span>
                <span class="text-[11px] font-bold text-slate-400">سفارش</span>
            </div>
        </a>

        <!-- Metric 2: Active Orders -->
        <a href="<?php echo esc_url(es_wc_account_url('orders')); ?>" class="group block rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 transition-colors group-hover:text-amber-700">سفارش‌های در جریان</span>
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-amber-50 text-amber-700 transition-transform duration-200 group-hover:scale-110">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1">
                <span class="text-2xl sm:text-3xl font-black text-amber-700 transition-colors group-hover:text-amber-800"><?php echo esc_html((string) $activeOrderCount); ?></span>
                <span class="text-[11px] font-bold text-slate-400">در حال اقدام</span>
            </div>
        </a>

        <!-- Metric 3: Downloads -->
        <a href="<?php echo esc_url(es_wc_account_url('downloads')); ?>" class="group block rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 transition-colors group-hover:text-teal-700">اسناد فنی و کاتالوگ</span>
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-teal-50 text-teal-700 transition-transform duration-200 group-hover:scale-110">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1">
                <span class="text-2xl sm:text-3xl font-black text-slate-900 transition-colors group-hover:text-teal-950"><?php echo esc_html((string) $downloadCount); ?></span>
                <span class="text-[11px] font-bold text-slate-400">سند</span>
            </div>
        </a>

        <!-- Metric 4: Shipping Destination -->
        <a href="<?php echo esc_url(es_wc_account_url('edit-address')); ?>" class="group block rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 transition-colors group-hover:text-emerald-700">مقصد تحویل بار</span>
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700 transition-transform duration-200 group-hover:scale-110">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </span>
            </div>
            <div class="mt-3 truncate">
                <span class="text-base sm:text-lg font-black text-slate-900 truncate block transition-colors group-hover:text-emerald-950"><?php echo esc_html($displayCity); ?></span>
            </div>
        </a>
    </div>

    <!-- Quick Action Shortcut Cards -->
    <div>
        <h3 class="mb-4 text-xs font-black text-slate-400 tracking-wider">دسترسی سریع</h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 es-account-actions">
            <!-- Action 1: New Inquiry -->
            <a href="<?php echo esc_url($inquiryUrl); ?>" class="es-quick-action-card es-quick-action-card--featured">
                <span class="es-quick-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg>
                </span>
                <div>
                    <h4 class="es-quick-title">ثبت استعلام جدید</h4>
                    <p class="es-quick-desc">برآورد متراژ و پیش‌فاکتور</p>
                </div>
            </a>

            <!-- Action 2: Downloads -->
            <a href="<?php echo esc_url(es_wc_account_url('downloads')); ?>" class="es-quick-action-card">
                <span class="es-quick-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                </span>
                <div>
                    <h4 class="es-quick-title">اسناد و دانلودها</h4>
                    <p class="es-quick-desc">کاتالوگ و فایل‌های IES</p>
                </div>
            </a>

            <!-- Action 3: Edit Address -->
            <a href="<?php echo esc_url(es_wc_account_url('edit-address')); ?>" class="es-quick-action-card">
                <span class="es-quick-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </span>
                <div>
                    <h4 class="es-quick-title">نشانی تحویل کالا</h4>
                    <p class="es-quick-desc">کارگاه، انبار یا باربری</p>
                </div>
            </a>

            <!-- Action 4: Edit Account -->
            <a href="<?php echo esc_url(es_wc_account_url('edit-account')); ?>" class="es-quick-action-card">
                <span class="es-quick-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </span>
                <div>
                    <h4 class="es-quick-title">امنیت و مشخصات</h4>
                    <p class="es-quick-desc">تلفن، نام شرکت و رمز</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Orders Section -->
    <div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
        <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                </span>
                <h3 class="text-sm font-black text-slate-900">سفارش‌های اخیر شما</h3>
            </div>
            <?php if (!empty($recentOrders)) : ?>
                <a href="<?php echo esc_url(es_wc_account_url('orders')); ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-emerald-700 hover:underline">
                    <span>مشاهده همه</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="m15 18-6-6 6-6"></path></svg>
                </a>
            <?php endif; ?>
        </div>

        <?php if (!empty($recentOrders)) : ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 font-extrabold">
                            <th class="py-2.5 px-3">شماره سفارش</th>
                            <th class="py-2.5 px-3">تاریخ ثبت</th>
                            <th class="py-2.5 px-3">وضعیت</th>
                            <th class="py-2.5 px-3">مبلغ کل</th>
                            <th class="py-2.5 px-3 text-left">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recentOrders as $order) :
                            $orderId     = $order->get_id();
                            $orderNumber = $order->get_order_number();
                            $statusSlug  = $order->get_status();
                            $statusName  = es_wc_order_status_name($statusSlug);
                            $persianStatusMap = [
                                'completed'  => 'تکمیل و تحویل شده',
                                'processing' => 'در حال ساخت در کارخانه',
                                'on-hold'    => 'در انتظار تایید مالی',
                                'pending'    => 'در انتظار پرداخت',
                                'cancelled'  => 'لغو شده',
                                'refunded'   => 'مسترد شده',
                                'failed'     => 'ناموفق',
                            ];
                            $displayStatus = $persianStatusMap[$statusSlug] ?? $statusName;
                            $dateCreated = $order->get_date_created() ? $order->get_date_created()->date_i18n(get_option('date_format')) : '';
                            $total       = $order->get_formatted_order_total();
                            $viewUrl     = $order->get_view_order_url();
                        ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-3 font-extrabold text-slate-900">
                                    <a href="<?php echo esc_url($viewUrl); ?>" class="hover:text-emerald-700 font-mono">
                                        #<?php echo esc_html($orderNumber); ?>
                                    </a>
                                </td>
                                <td class="py-3 px-3 text-slate-600 font-medium">
                                    <?php echo esc_html($dateCreated); ?>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-extrabold <?php
                                        if (in_array($statusSlug, ['completed'], true)) {
                                            echo 'bg-emerald-50 text-emerald-800 border border-emerald-200';
                                        } elseif (in_array($statusSlug, ['processing'], true)) {
                                            echo 'bg-sky-50 text-sky-800 border border-sky-200';
                                        } elseif (in_array($statusSlug, ['on-hold', 'pending'], true)) {
                                            echo 'bg-amber-50 text-amber-800 border border-amber-200';
                                        } elseif (in_array($statusSlug, ['cancelled', 'failed'], true)) {
                                            echo 'bg-rose-50 text-rose-800 border border-rose-200';
                                        } elseif ('refunded' === $statusSlug) {
                                            echo 'bg-slate-100 text-slate-700 border border-slate-200';
                                        } else {
                                            echo 'bg-slate-100 text-slate-700';
                                        }
                                    ?>">
                                        <?php echo esc_html($displayStatus); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-black text-slate-900">
                                    <span class="inline-flex items-center gap-1.5 flex-wrap"><?php echo wp_kses_post($total); ?></span>
                                </td>
                                <td class="py-3 px-3 text-left">
                                    <a href="<?php echo esc_url($viewUrl); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-emerald-800 transition-colors hover:bg-emerald-600 hover:text-white">
                                        <span>مشاهده فاکتور</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="m15 18-6-6 6-6"></path></svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="py-10 text-center">
                <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                </span>
                <p class="text-xs font-bold text-slate-600">هنوز هیچ سفارشی برای حساب شما ثبت نشده است.</p>
                <div class="mt-4">
                    <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800">
                        <span>مشاهده کاتالوگ فروشگاه</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php
    /**
     * My Account dashboard hook.
     *
     * @since 2.6.0
     */
    do_action('woocommerce_account_dashboard');
    ?>

</div>
