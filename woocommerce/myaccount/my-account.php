<?php
/**
 * My Account page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-account.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined('ABSPATH') || exit;

$currentUser  = wp_get_current_user();
$accountTitle = function_exists('es_opt') ? es_opt('myaccount_title', 'خوش آمدید، ' . ($currentUser->display_name ?: 'کاربر گرامی')) : 'خوش آمدید، ' . ($currentUser->display_name ?: 'کاربر گرامی');
$accountDesc  = function_exists('es_opt') ? es_opt('myaccount_desc', 'میز کار اختصاصی، سفارش‌ها، استعلام‌های قیمت و اسناد فنی') : 'میز کار اختصاصی، سفارش‌ها، استعلام‌های قیمت و اسناد فنی';
$supportDesc  = function_exists('es_opt') ? es_opt('myaccount_support_desc', 'در صورت نیاز به پیگیری فوری یا تغییر آدرس باربری با واحد فروش تماس حاصل فرمایید.') : 'در صورت نیاز به پیگیری فوری یا تغییر آدرس باربری با واحد فروش تماس حاصل فرمایید.';
$logoutUrl    = function_exists('wc_logout_url') ? wc_logout_url() : wp_logout_url(home_url('/'));
?>

<div class="woocommerce es-myaccount-container w-full">

    <!-- Account Header Banner -->
    <div class="mb-8 rounded-3xl border border-emerald-100 bg-gradient-to-l from-emerald-50 via-white to-white p-6 shadow-xs flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-center gap-4">
            <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-emerald-700 text-xl font-black text-white shadow-sm">
                <?php echo esc_html(mb_substr($currentUser->display_name ?: 'E', 0, 1)); ?>
            </div>
            <div>
                <h1 class="text-lg font-black text-slate-900 sm:text-xl">
                    خوش آمدید، <?php echo esc_html($currentUser->display_name ?: 'کاربر گرامی'); ?>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    <?php echo esc_html($accountDesc); ?>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="<?php echo esc_url($logoutUrl); ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span>خروج از حساب</span>
            </a>
        </div>
    </div>

    <!-- Two-Column Layout -->
    <div class="grid items-start gap-6 lg:grid-cols-12 lg:gap-8">

        <!-- Navigation Sidebar (Col 4 on lg, Col 3 on xl) -->
        <aside class="space-y-4 lg:col-span-4 xl:col-span-3">
            <div class="rounded-3xl border border-slate-200/90 bg-white p-3.5 sm:p-4 shadow-xs overflow-hidden">
                <?php
                /**
                 * My Account navigation.
                 *
                 * @hooked woocommerce_account_navigation
                 */
                do_action('woocommerce_account_navigation');
                ?>
            </div>

            <!-- Support Box -->
            <?php
            $supportPhone      = function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱';
            $supportPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone);
            ?>
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 text-xs space-y-2">
                <div class="font-extrabold text-emerald-950 flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <span>پشتیبانی سفارشات:</span>
                </div>
                <p class="text-slate-600 leading-5"><?php echo esc_html($supportDesc); ?></p>
                <a href="tel:<?php echo esc_attr($supportPhoneClean); ?>" class="font-black text-emerald-800 block hover:underline"><?php echo esc_html($supportPhone); ?></a>
            </div>
        </aside>

        <!-- Account Content (Col 8 on lg, Col 9 on xl) -->
        <main class="lg:col-span-8 xl:col-span-9 min-w-0">
            <div class="woocommerce-MyAccount-content rounded-3xl border border-slate-200/90 bg-white shadow-xs">
                <?php
                /**
                 * My Account content.
                 *
                 * @hooked woocommerce_account_content
                 */
                do_action('woocommerce_account_content');
                ?>
            </div>
        </main>

    </div>

</div>
