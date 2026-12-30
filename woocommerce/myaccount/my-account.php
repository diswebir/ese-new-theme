<?php
/**
 * My Account page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-account.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined('ABSPATH') || exit;

if (!function_exists('is_user_logged_in') || !is_user_logged_in() || (int) get_current_user_id() <= 0) {
    if (function_exists('wc_get_template')) {
        wc_get_template('myaccount/form-login.php');
    } else {
        require __DIR__ . '/form-login.php';
    }
    return;
}

$currentUser   = wp_get_current_user();
$currentUserId = (int) ($currentUser->ID ?? 0);
$displayName   = trim((string) ($currentUser->display_name ?: $currentUser->user_login ?: 'کاربر گرامی'));
$billingOrg    = $currentUserId > 0 ? trim((string) get_user_meta($currentUserId, 'billing_company', true)) : '';
$rawTitleOpt   = function_exists('es_opt') ? trim((string) es_opt('myaccount_title')) : '';
if ($rawTitleOpt === '' || $rawTitleOpt === 'میز کار مهندسی و مدیریت سفارشات') {
    $rawTitleOpt = __('حساب کاربری', 'erfansanat');
}
$orgLabel      = $billingOrg !== '' ? $billingOrg : $rawTitleOpt;
$customerCode  = 'ESE-C-' . ($currentUserId > 0 ? (4000 + $currentUserId) : 4000);

// Initials (first character of first & second word if available)
$nameParts = preg_split('/\s+/u', $displayName, -1, PREG_SPLIT_NO_EMPTY);
if (!empty($nameParts) && count($nameParts) >= 2) {
    $initials = mb_substr($nameParts[0], 0, 1) . "\u{200C}" . mb_substr($nameParts[1], 0, 1);
} else {
    $initials = mb_substr($displayName, 0, 1) ?: 'E';
}

$shopUrl           = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$inquiryUrl        = function_exists('es_opt') ? es_opt('myaccount_inquiry_url', home_url('/contact/')) : home_url('/contact/');
$logoutUrl         = function_exists('wc_logout_url') ? wc_logout_url() : wp_logout_url(home_url('/'));
$resolvedExpert     = class_exists('\ErfanSanat\Theme\Admin\SalesExpertManager') ? \ErfanSanat\Theme\Admin\SalesExpertManager::resolveForUser($currentUserId) : [];
$supportPhone      = (string) ($resolvedExpert['phone'] ?? (function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱'));
$supportPhoneClean = (string) ($resolvedExpert['phone_clean'] ?? (function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone)));
$salesExpertName   = (string) ($resolvedExpert['name'] ?? (function_exists('es_opt') ? es_opt('sales_manager_name', __('آقای محمدعلی قربانی', 'erfansanat')) : __('آقای محمدعلی قربانی', 'erfansanat')));
$salesExpertRole   = (string) ($resolvedExpert['role'] ?? '');

$isEndpoint = function_exists('is_wc_endpoint_url') ? is_wc_endpoint_url() : false;
?>

<div class="woocommerce es-myaccount-container min-h-screen bg-[#f8faf9] pb-16 lg:pb-24" data-account-dashboard="true">

    <!-- Reference-Matched Account Header -->
    <header class="border-b border-slate-200/80 bg-white pt-28 pb-8 sm:pb-10 lg:pt-36 lg:pb-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- Shared Breadcrumb -->
            <div class="mb-5">
                <?php
                get_template_part('template-parts/common/breadcrumb', null, [
                    'items' => [
                        ['label' => __('فروشگاه تجهیزات', 'erfansanat'), 'url' => $shopUrl],
                        ['label' => __('حساب کاربری و سفارشات', 'erfansanat')],
                    ],
                ]);
                ?>
            </div>

            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <!-- User Identity Block -->
                <div class="flex items-center gap-4 sm:gap-5">
                    <div class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl border border-emerald-200/80 bg-emerald-50/70 text-xl font-black text-emerald-800">
                        <?php echo esc_html($initials); ?>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span data-account-display-org="true" class="font-bold text-emerald-800"><?php echo esc_html($orgLabel); ?></span>
                            <span class="text-slate-300">|</span>
                            <span dir="ltr" class="font-mono font-bold text-slate-500 tabular-nums"><?php echo esc_html($customerCode); ?></span>
                        </div>
                        <h1 data-account-display-name="true" class="mt-1 text-xl font-black tracking-tight text-slate-950 sm:text-2xl lg:text-3xl">
                            <?php echo esc_html($displayName); ?>
                        </h1>
                        <?php
                        $myaccountDesc = function_exists('es_opt') ? trim((string) es_opt('myaccount_desc')) : '';
                        $legacyDesc    = 'پیگیری برخط سفارشات، پیش‌فاکتورها، استعلام‌های فنی و اسناد مهندسی';
                        if ($myaccountDesc !== '' && $myaccountDesc !== $legacyDesc) :
                        ?>
                            <p class="mt-1 text-xs font-medium text-slate-500"><?php echo esc_html($myaccountDesc); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Header Quick Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <a href="<?php echo esc_url($shopUrl); ?>" class="inline-flex flex-1 sm:flex-initial items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 sm:px-5 sm:py-3 text-xs font-extrabold text-slate-700 transition-all hover:border-emerald-300 hover:text-emerald-800 whitespace-nowrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path></svg>
                        <span><?php esc_html_e('فروشگاه', 'erfansanat'); ?></span>
                    </a>
                    <a href="<?php echo esc_url($inquiryUrl); ?>" class="inline-flex flex-1 sm:flex-initial items-center justify-center gap-2 rounded-2xl bg-emerald-700 px-4 py-2.5 sm:px-5 sm:py-3 text-xs font-extrabold text-white shadow-xs transition-all hover:bg-emerald-800 whitespace-nowrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                        <span><?php esc_html_e('استعلام جدید', 'erfansanat'); ?></span>
                    </a>
                    <a href="<?php echo esc_url($logoutUrl); ?>" class="inline-flex items-center justify-center gap-1.5 rounded-2xl border border-rose-200/80 bg-rose-50/50 px-4 py-2.5 sm:py-3 text-xs font-extrabold text-rose-700 transition-colors hover:bg-rose-100 whitespace-nowrap" title="<?php esc_attr_e('خروج از حساب کاربری', 'erfansanat'); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span><?php esc_html_e('خروج', 'erfansanat'); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main 12-Column Dashboard Body -->
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <div class="grid items-start gap-6 sm:gap-8 lg:grid-cols-12 lg:gap-8 xl:gap-10">

            <!-- Sidebar Navigation (Col 4 on lg, Col 3 on xl) -->
            <aside class="min-w-0 lg:col-span-4 xl:col-span-3 lg:sticky lg:top-28">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-3 sm:p-4 lg:p-5 shadow-2xs">
                    <div class="mb-2.5 px-2 text-[11px] font-extrabold text-slate-500 lg:mb-3 lg:px-3">
                        <?php esc_html_e('مدیریت حساب و سفارش‌ها', 'erfansanat'); ?>

                    </div>

                    <?php do_action('woocommerce_account_navigation'); ?>

                    <!-- Dedicated Sales Expert Card -->
                    <div class="mt-6 hidden border-t border-slate-100 pt-6 lg:block">
                        <div class="rounded-2xl bg-[#f8faf9] p-5">
                            <div class="text-[11px] font-bold text-slate-500"><?php esc_html_e('کارشناس فروش اختصاصی شما', 'erfansanat'); ?></div>
                            <div class="mt-1.5 text-xs font-black text-slate-900"><?php echo esc_html($salesExpertName); ?></div>
                            <?php if ($salesExpertRole !== '') : ?>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($salesExpertRole); ?></div>
                            <?php endif; ?>
                            <?php if ($supportPhone !== '') : ?>
                                <div dir="ltr" class="mt-1 text-right text-xs font-medium text-slate-500 tabular-nums"><?php echo esc_html($supportPhone); ?></div>
                            <?php endif; ?>
                            <?php if ($supportPhoneClean !== '') : ?>
                                <a href="tel:<?php echo esc_attr($supportPhoneClean); ?>" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-extrabold text-emerald-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                                    <span><?php esc_html_e('تماس مستقیم با کارخانه', 'erfansanat'); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Account Content (Col 8 on lg, Col 9 on xl) -->
            <div class="lg:col-span-8 xl:col-span-9 min-w-0">
                <?php if ($isEndpoint) : ?>
                    <div class="woocommerce-MyAccount-content rounded-3xl border border-slate-200/80 bg-white p-4 sm:p-6 lg:p-8 shadow-2xs">
                        <?php do_action('woocommerce_account_content'); ?>
                    </div>
                <?php else : ?>
                    <div class="woocommerce-MyAccount-content">
                        <?php do_action('woocommerce_account_content'); ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</div>
