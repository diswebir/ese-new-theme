<?php
/**
 * My Account Dashboard
 *
 * Reference-matched dashboard overview, order tracking, RFQ inquiries, and 24-month warranty panels.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('is_user_logged_in') || !is_user_logged_in() || (int) get_current_user_id() <= 0) {
    return;
}

$currentUserId = get_current_user_id();
$currentUser   = $current_user ?? wp_get_current_user();

$faNum = static function ($value): string {
    $str = (string) $value;
    return function_exists('es_fa_num') ? es_fa_num($str) : (function_exists('es_to_persian_digits') ? es_to_persian_digits($str) : $str);
};

// Active tab from query param (?tab=inquiries | warranty)
$activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab parameter, no state change
if (!in_array($activeTab, ['overview', 'inquiries', 'warranty'], true)) {
    $activeTab = 'overview';
}

// 1. Fetch real WooCommerce metrics
$totalOrderCount = ($currentUserId > 0 && function_exists('wc_get_customer_order_count')) ? (int) wc_get_customer_order_count($currentUserId) : 0;
$activeOrders    = ($currentUserId > 0 && function_exists('wc_get_orders')) ? wc_get_orders([
    'customer_id' => $currentUserId,
    'status'      => ['processing', 'pending', 'on-hold'],
    'limit'       => 1,
    'return'      => 'ids',
    'paginate'    => true,
]) : null;
$activeOrderCount = is_object($activeOrders) && isset($activeOrders->total) ? (int) $activeOrders->total : 0;

$availableDownloads = ($currentUserId > 0 && function_exists('wc_get_customer_available_downloads')) ? wc_get_customer_available_downloads($currentUserId) : [];
$downloadCount      = is_array($availableDownloads) ? count($availableDownloads) : 0;

$shippingCity = $currentUserId > 0 ? get_user_meta($currentUserId, 'shipping_city', true) : '';
if (empty($shippingCity) && $currentUserId > 0) {
    $shippingCity = get_user_meta($currentUserId, 'billing_city', true);
}
$displayCity = !empty($shippingCity) ? $shippingCity : __('اصفهان', 'erfansanat');

$recentOrders = ($currentUserId > 0 && function_exists('wc_get_orders')) ? wc_get_orders([
    'customer_id' => $currentUserId,
    'limit'       => 3,
    'orderby'     => 'date',
    'order'       => 'DESC',
]) : [];

$latestOrder = !empty($recentOrders) ? $recentOrders[0] : null;
$latestOrderStatus = $latestOrder ? $latestOrder->get_status() : '';

// Map order status to 4-step factory progress (1..4, or -1 for cancelled/failed/refunded)
$activeStep = 2;
if ($latestOrder) {
    if (in_array($latestOrderStatus, ['pending', 'on-hold'], true)) {
        $activeStep = 1;
    } elseif ($latestOrderStatus === 'processing') {
        $activeStep = 2;
    } elseif ($latestOrderStatus === 'completed') {
        $activeStep = 4;
    } elseif (in_array($latestOrderStatus, ['cancelled', 'failed', 'refunded'], true)) {
        $activeStep = -1;
    }
}

$ordersUrl    = function_exists('es_wc_account_url') ? es_wc_account_url('orders') : home_url('/my-account/orders/');
$downloadsUrl = function_exists('es_wc_account_url') ? es_wc_account_url('downloads') : home_url('/my-account/downloads/');
$addressUrl   = function_exists('es_wc_account_url') ? es_wc_account_url('edit-address') : home_url('/my-account/edit-address/');
$inquiryRaw   = function_exists('es_opt') ? trim((string) es_opt('myaccount_inquiry_url', '')) : '';
$inquiryUrl   = function_exists('es_resolve_url')
    ? es_resolve_url($inquiryRaw, home_url('/contact/'))
    : ($inquiryRaw !== '' ? $inquiryRaw : home_url('/contact/'));
$warrantyUrl  = function_exists('es_get_page_url') ? es_get_page_url('warranty') : home_url('/refund_returns/');
$resolvedExpert    = class_exists('\ErfanSanat\Theme\Admin\SalesExpertManager') ? \ErfanSanat\Theme\Admin\SalesExpertManager::resolveForUser($currentUserId) : [];
$supportPhone      = (string) ($resolvedExpert['phone'] ?? (function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱'));
$supportClean      = (string) ($resolvedExpert['phone_clean'] ?? (function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone)));
$salesExpert       = (string) ($resolvedExpert['name'] ?? (function_exists('es_opt') ? es_opt('sales_manager_name', __('مهندس محمدعلی قربانی', 'erfansanat')) : __('مهندس محمدعلی قربانی', 'erfansanat')));
$salesExpertRole   = (string) ($resolvedExpert['role'] ?? '');
$salesExpertLabel  = (string) ($resolvedExpert['expert_label'] ?? __('کارشناس فروش مسئول', 'erfansanat'));
$supportPhoneLabel = (string) ($resolvedExpert['phone_label'] ?? __('تلفن مستقیم کارخانه', 'erfansanat'));
$responseLabel     = (string) ($resolvedExpert['response_label'] ?? __('زمان پاسخگویی و صدور پیش‌فاکتور', 'erfansanat'));
$responseTime      = (string) ($resolvedExpert['response_time'] ?? __('حداکثر ۳۰ دقیقه کاری', 'erfansanat'));

$statusLabels = [
    'pending'    => __('در انتظار پرداخت', 'erfansanat'),
    'processing' => __('تست IP68 و آماده‌سازی در کارخانه', 'erfansanat'),
    'on-hold'    => __('در انتظار تایید مالی', 'erfansanat'),
    'completed'  => __('تحویل شده به باربری و ارسال نهایی', 'erfansanat'),
    'cancelled'  => __('لغو شده', 'erfansanat'),
    'refunded'   => __('مسترد شده', 'erfansanat'),
    'failed'     => __('ناموفق', 'erfansanat'),
];

// 2. Fetch logged-in user's submitted price inquiries & admin responses
$userInquiries        = [];
$inquiryTotalCount    = 0;
$inquiryRespondedCount = 0;
$inquiryStatusMap     = class_exists('\ErfanSanat\Theme\Admin\SubmissionsManager')
    ? \ErfanSanat\Theme\Admin\SubmissionsManager::getInquiryStatuses()
    : [
        'pending'     => ['label' => __('در انتظار بررسی', 'erfansanat'), 'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a'],
        'in_progress' => ['label' => __('در حال بررسی و پیگیری', 'erfansanat'), 'bg' => '#e0f2fe', 'color' => '#0369a1', 'border' => '#bae6fd'],
        'quoted'      => ['label' => __('پاسخ داده شد / پیش‌فاکتور صادر شد', 'erfansanat'), 'bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
        'completed'   => ['label' => __('تایید نهایی / مختومه', 'erfansanat'), 'bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#cbd5e1'],
    ];

if ($currentUserId > 0 && class_exists('\ErfanSanat\Theme\Forms\FormHandler')) {
    if (class_exists('\ErfanSanat\Theme\Admin\SubmissionsManager') && method_exists('\ErfanSanat\Theme\Admin\SubmissionsManager', 'getUserInquiries')) {
        $userInquiries = \ErfanSanat\Theme\Admin\SubmissionsManager::getUserInquiries($currentUserId, 50);
    } else {
        $userInquiries = get_posts([
            'post_type'      => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'AND',
                ['key' => '_es_form_type', 'value' => 'inquiry', 'compare' => '='],
                ['key' => '_es_user_id', 'value' => (string) $currentUserId, 'compare' => '='],
            ],
        ]);
    }

    if (!empty($userInquiries)) {
        $inquiryTotalCount = count($userInquiries);
        foreach ($userInquiries as $inqPost) {
            $inqStat = (string) get_post_meta($inqPost->ID, '_es_inquiry_status', true);
            $inqNote = trim((string) get_post_meta($inqPost->ID, '_es_admin_note', true));
            if (in_array($inqStat, ['quoted', 'completed'], true) || $inqNote !== '') {
                $inquiryRespondedCount++;
            }
        }
    }
}
?>

<!-- PANEL 1: OVERVIEW -->
<div data-account-panel="overview" class="space-y-8 lg:space-y-10 <?php echo $activeTab === 'overview' ? 'block' : 'hidden'; ?>">

    <!-- 4 KPI Stat Cards -->
    <div class="es-account-metrics grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 sm:gap-5">
        <a href="<?php echo esc_url($ordersUrl); ?>" class="group flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 text-right shadow-2xs transition-all hover:border-emerald-300">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500"><?php esc_html_e('سفارش‌های خرید آنلاین', 'erfansanat'); ?></span>
                <div class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path></svg>
                </div>
            </div>
            <div class="mt-5">
                <div data-account-kpi-orders="true" class="text-2xl font-black text-slate-950 tabular-nums"><?php echo esc_html($faNum($totalOrderCount)); ?> <?php esc_html_e('سفارش', 'erfansanat'); ?></div>
                <div class="mt-1.5 text-xs font-medium text-slate-500">
                    <?php echo $activeOrderCount > 0 ? esc_html($faNum($activeOrderCount) . __(' مرسوله در جریان', 'erfansanat')) : esc_html__('آماده ثبت سفارش جدید', 'erfansanat'); ?>
                </div>
            </div>
        </a>

        <button type="button" data-account-jump-tab="inquiries" class="group flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 text-right shadow-2xs transition-all hover:border-emerald-300 cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500"><?php esc_html_e('استعلام‌ها و پیش‌فاکتور', 'erfansanat'); ?></span>
                <div class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>
                </div>
            </div>
            <div class="mt-5">
                <div data-account-kpi-inquiries="true" class="text-2xl font-black text-slate-950 tabular-nums">
                    <?php echo $inquiryTotalCount > 0 ? esc_html($faNum($inquiryTotalCount) . __(' استعلام', 'erfansanat')) : esc_html__('سامانه RFQ', 'erfansanat'); ?>
                </div>
                <div class="mt-1.5 text-xs font-medium text-slate-500">
                    <?php
                    if ($inquiryTotalCount > 0) {
                        echo $inquiryRespondedCount > 0
                            ? esc_html($faNum($inquiryRespondedCount) . __(' درخواست پاسخ‌داده‌شده', 'erfansanat'))
                            : esc_html__('در انتظار بررسی کارشناس فروش', 'erfansanat');
                    } else {
                        echo esc_html__('پاسخگویی کارشناس زیر ۳۰ دقیقه', 'erfansanat');
                    }
                    ?>
                </div>
            </div>
        </button>

        <button type="button" data-account-jump-tab="warranty" class="group flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 text-right shadow-2xs transition-all hover:border-emerald-300 cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500"><?php esc_html_e('ضمانت‌نامه ۲۴ ماهه', 'erfansanat'); ?></span>
                <div class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                </div>
            </div>
            <div class="mt-5">
                <div class="text-2xl font-black text-slate-950 tabular-nums"><?php esc_html_e('۲۴ ماهه', 'erfansanat'); ?></div>
                <div class="mt-1.5 text-xs font-medium text-slate-500"><?php esc_html_e('ضمانت تعویض بی‌قیدوشرط کارخانه', 'erfansanat'); ?></div>
            </div>
        </button>

        <a href="<?php echo esc_url($addressUrl); ?>" class="group flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 text-right shadow-2xs transition-all hover:border-emerald-300">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500"><?php esc_html_e('مقصد تحویل بار', 'erfansanat'); ?></span>
                <div class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M10 12h4"></path><path d="M10 8h4"></path><path d="M14 21v-3a2 2 0 0 0-4 0v3"></path><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"></path></svg>
                </div>
            </div>
            <div class="mt-5">
                <div class="text-xl font-black text-emerald-800 truncate"><?php echo esc_html($displayCity); ?></div>
                <div class="mt-1.5 text-xs font-medium text-slate-500"><?php esc_html_e('ویرایش نشانی و سامانه ستاد', 'erfansanat'); ?></div>
            </div>
        </a>
    </div>

    <!-- 4-Step Order Factory Tracker Card -->
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-9 shadow-2xs">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-6 sm:flex-row sm:items-center">
            <div>
                <div class="text-xs font-bold text-emerald-700"><?php esc_html_e('رهگیری لحظه‌ای آخرین سفارش در کارخانه', 'erfansanat'); ?></div>
                <?php if ($latestOrder) : ?>
                    <h2 class="mt-1.5 text-base font-black text-slate-950 sm:text-lg">
                        <?php esc_html_e('سفارش', 'erfansanat'); ?> <span dir="ltr" class="font-mono text-emerald-800 tabular-nums">#<?php echo esc_html($faNum($latestOrder->get_order_number())); ?></span>
                        <span class="font-medium text-slate-400">·</span>
                        <?php esc_html_e('مقصد:', 'erfansanat'); ?> <?php echo esc_html($latestOrder->get_shipping_city() ?: $latestOrder->get_billing_city() ?: $displayCity); ?>
                    </h2>
                <?php else : ?>
                    <h2 class="mt-1.5 text-base font-black text-slate-950 sm:text-lg">
                        <?php esc_html_e('چهار مرحله کنترل کیفیت و ارسال از کارخانه عرفان صنعت', 'erfansanat'); ?>

                    </h2>
                <?php endif; ?>
            </div>
            <a href="<?php echo esc_url($latestOrder ? $latestOrder->get_view_order_url() : $ordersUrl); ?>" class="inline-flex items-center gap-2 self-start rounded-xl bg-slate-50 px-4 py-2.5 text-xs font-extrabold text-emerald-800 transition-colors hover:bg-emerald-50 sm:self-auto">
                <span><?php echo $latestOrder ? esc_html__('مشاهده جزئیات سفارش', 'erfansanat') : esc_html__('مشاهده سفارش‌ها', 'erfansanat'); ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
            </a>
        </div>

        <?php if ($activeStep === -1) : ?>
            <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50/70 p-4 text-xs font-bold text-rose-800">
                <?php esc_html_e('وضعیت فعلی سفارش:', 'erfansanat'); ?> <?php echo esc_html($statusLabels[$latestOrderStatus] ?? $latestOrderStatus); ?> <?php esc_html_e('— فرآیند تولید و ارسال برای این سفارش متوقف شده است.', 'erfansanat'); ?>

            </div>
        <?php else : ?>
        <div class="mt-8 grid gap-5 sm:grid-cols-4 sm:gap-6">
            <?php
            $steps = [
                1 => ['num' => '۰۱', 'title' => __('تایید مالی و فاکتور', 'erfansanat'), 'desc' => __('تایید پرداخت شاپرک و ثبت در خط تولید', 'erfansanat')],
                2 => ['num' => '۰۲', 'title' => __('تست QC و عایق IP68', 'erfansanat'), 'desc' => __('در حال تست آب‌بندی و کنترل کیفیت نهایی', 'erfansanat')],
                3 => ['num' => '۰۳', 'title' => __('بسته‌بندی صنعتی', 'erfansanat'), 'desc' => __('کارتن ۵ لایه و پالت‌بندی ضدضربه', 'erfansanat')],
                4 => ['num' => '۰۴', 'title' => __('تحویل به باربری', 'erfansanat'), 'desc' => __('ارسال پیامک بیجک و کد رهگیری مرسوله', 'erfansanat')],
            ];
            foreach ($steps as $idx => $s) :
                if ($idx < $activeStep) {
                    $boxCls   = 'border border-emerald-200/80 bg-emerald-50/40';
                    $numCls   = 'text-emerald-800 font-black';
                    $titleCls = 'font-black text-slate-900';
                    $descCls  = 'text-slate-500';
                    $iconCls  = 'text-emerald-600';
                } elseif ($idx === $activeStep) {
                    $boxCls   = 'border-2 border-emerald-600 bg-white shadow-xs';
                    $numCls   = 'text-emerald-700 font-black';
                    $titleCls = 'font-black text-emerald-950';
                    $descCls  = 'font-medium text-emerald-700';
                    $iconCls  = 'text-emerald-600';
                } else {
                    $boxCls   = 'border border-slate-200/70 bg-[#f8faf9]';
                    $numCls   = 'text-slate-400 font-bold';
                    $titleCls = 'font-bold text-slate-700';
                    $descCls  = 'text-slate-400';
                    $iconCls  = 'text-slate-400';
                }
            ?>
                <div class="relative flex flex-col justify-between rounded-2xl p-5 <?php echo esc_attr($boxCls); ?>">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs <?php echo esc_attr($numCls); ?>"><?php echo esc_html($s['num']); ?></span>
                        <?php if ($idx < $activeStep) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo esc_attr($iconCls); ?>" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                        <?php elseif ($idx === $activeStep) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo esc_attr($iconCls); ?>" aria-hidden="true"><path d="M12 6v6l4 2"></path><circle cx="12" cy="12" r="10"></circle></svg>
                        <?php elseif ($idx === 3) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo esc_attr($iconCls); ?>" aria-hidden="true"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"></path><path d="M12 22V12"></path><polyline points="3.29 7 12 12 20.71 7"></polyline><path d="m7.5 4.27 9 5.15"></path></svg>
                        <?php else : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 <?php echo esc_attr($iconCls); ?>" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4">
                        <div class="text-xs <?php echo esc_attr($titleCls); ?>"><?php echo esc_html($s['title']); ?></div>
                        <p class="mt-1 text-[11px] leading-relaxed <?php echo esc_attr($descCls); ?>"><?php echo esc_html($s['desc']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bottom 2-Column Overview Grid -->
    <div class="es-account-actions grid gap-8 lg:grid-cols-2">
        <!-- Recent WooCommerce Orders -->
        <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-2xs">
            <div>
                <div class="mb-6 flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-base font-black text-slate-950"><?php esc_html_e('آخرین سفارش‌های خرید آنلاین', 'erfansanat'); ?></h3>
                    <a href="<?php echo esc_url($ordersUrl); ?>" class="text-xs font-extrabold text-emerald-700 transition-colors hover:text-emerald-900"><?php esc_html_e('مشاهده همه ←', 'erfansanat'); ?></a>
                </div>
                <div data-account-overview-orders="true" class="divide-y divide-slate-100">
                    <?php if (!empty($recentOrders)) : ?>
                        <?php foreach ($recentOrders as $order) :
                            $st = $order->get_status();
                            $stLabel = $statusLabels[$st] ?? (function_exists('wc_get_order_status_name') ? wc_get_order_status_name($st) : $st);
                            $itemCount = $order->get_item_count();
                            $dateStr = $order->get_date_created() ? wc_format_datetime($order->get_date_created()) : '';
                        ?>
                            <div class="py-5 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="<?php echo esc_url($order->get_view_order_url()); ?>" dir="ltr" class="font-mono text-sm font-black text-emerald-800 tabular-nums hover:underline">
                                        #<?php echo esc_html($faNum($order->get_order_number())); ?>
                                    </a>
                                    <span class="text-sm font-black text-slate-950 tabular-nums">
                                        <?php echo wp_kses_post($order->get_formatted_order_total()); ?>
                                    </span>
                                </div>
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                    <span><?php echo esc_html($dateStr); ?> · <?php echo esc_html($faNum($itemCount)); ?> <?php esc_html_e('قلم کالا', 'erfansanat'); ?></span>
                                    <span class="font-bold text-emerald-700"><?php echo esc_html($stLabel); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div class="py-8 text-center">
                            <p class="text-xs font-bold text-slate-500"><?php esc_html_e('هنوز سفارشی در حساب شما ثبت نشده است.', 'erfansanat'); ?></p>
                            <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="mt-4 inline-flex items-center gap-2 rounded-2xl bg-emerald-50 px-4 py-2.5 text-xs font-extrabold text-emerald-800 hover:bg-emerald-100">
                                <span><?php esc_html_e('مشاهده فروشگاه تجهیزات نوری', 'erfansanat'); ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent RFQ / Technical Access -->
        <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-2xs">
            <div>
                <div class="mb-6 flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-base font-black text-slate-950"><?php esc_html_e('استعلام‌های قیمت و پشتیبانی (RFQ)', 'erfansanat'); ?></h3>
                    <button type="button" data-account-jump-tab="inquiries" class="text-xs font-extrabold text-emerald-700 transition-colors hover:text-emerald-900 cursor-pointer"><?php esc_html_e('مشاهده بخش استعلام ←', 'erfansanat'); ?></button>
                </div>
                <div data-account-overview-inquiries="true" class="divide-y divide-slate-100">
                    <div class="py-5 first:pt-0">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-black text-slate-900"><?php esc_html_e('استعلام پروژه و پیش‌فاکتور رسمی', 'erfansanat'); ?></span>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700"><?php esc_html_e('پاسخگویی زیر ۳۰ دقیقه', 'erfansanat'); ?></span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">
                            <?php echo esc_html(function_exists('es_opt') ? (es_opt('myaccount_support_desc', '') ?: __('ویژه پروژه‌های شهرداری‌ها، بلوارها، المان‌های نوری شهری، درختان نوری و صدور پیش‌فاکتور سامانه ستاد.', 'erfansanat')) : __('ویژه پروژه‌های شهرداری‌ها، بلوارها، المان‌های نوری شهری، درختان نوری و صدور پیش‌فاکتور سامانه ستاد.', 'erfansanat')); ?>
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            <a href="<?php echo esc_url($inquiryUrl); ?>" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-800">
                                <span><?php esc_html_e('ثبت درخواست استعلام جدید', 'erfansanat'); ?></span>
                            </a>
                            <a href="tel:<?php echo esc_attr($supportClean); ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-extrabold text-slate-700 hover:border-emerald-300 hover:text-emerald-800">
                                <span><?php esc_html_e('تماس:', 'erfansanat'); ?> <?php echo esc_html($supportPhone); ?></span>
                            </a>
                        </div>
                    </div>
                    <div class="pt-5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-extrabold text-slate-800"><?php esc_html_e('اسناد فنی و کاتالوگ‌ها (', 'erfansanat'); ?><?php echo esc_html($faNum($downloadCount)); ?> <?php esc_html_e('فایل)', 'erfansanat'); ?></span>
                            <a href="<?php echo esc_url((function_exists('es_opt') ? es_opt('myaccount_catalog_url', '') : '') ?: $downloadsUrl); ?>" class="text-xs font-extrabold text-emerald-700 hover:underline"><?php esc_html_e('بخش دانلودها ←', 'erfansanat'); ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php do_action('woocommerce_account_dashboard'); ?>
</div>

<!-- PANEL 2: INQUIRIES (RFQ) -->
<div data-account-panel="inquiries" class="space-y-6 <?php echo $activeTab === 'inquiries' ? 'block' : 'hidden'; ?>">
    <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 sm:flex-row sm:items-center shadow-2xs">
        <div>
            <h2 class="text-lg font-black text-slate-950"><?php esc_html_e('استعلام‌های قیمت و پیش‌فاکتورهای سازمانی (RFQ)', 'erfansanat'); ?></h2>
            <p class="mt-1.5 text-xs text-slate-500"><?php esc_html_e('ویژه المان‌های نوری شهری، درختان نوری، خورشیدنما و پروژه‌های شهرداری‌ها و سامانه ستاد', 'erfansanat'); ?></p>
        </div>
        <a href="<?php echo esc_url($inquiryUrl); ?>" class="inline-flex items-center justify-center gap-2 self-start rounded-2xl bg-emerald-700 px-5 py-3 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 sm:self-auto whitespace-nowrap">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
            <span><?php esc_html_e('ثبت استعلام جدید', 'erfansanat'); ?></span>
        </a>
    </div>

    <div data-account-inquiries-list="true" class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="grid gap-4 rounded-2xl bg-[#f8faf9] p-5 sm:grid-cols-3">
            <div>
                <div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html($salesExpertLabel); ?></div>
                <div class="mt-1 text-xs font-black text-slate-900"><?php echo esc_html($salesExpert); ?></div>
                <?php if ($salesExpertRole !== '') : ?>
                    <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($salesExpertRole); ?></div>
                <?php endif; ?>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html($supportPhoneLabel); ?></div>
                <?php if ($supportClean !== '') : ?>
                    <a href="tel:<?php echo esc_attr($supportClean); ?>" dir="ltr" class="mt-1 inline-block text-right font-mono text-xs font-black text-emerald-800 hover:underline tabular-nums"><?php echo esc_html($supportPhone); ?></a>
                <?php else : ?>
                    <div dir="ltr" class="mt-1 text-right font-mono text-xs font-black text-emerald-800 tabular-nums"><?php echo esc_html($supportPhone); ?></div>
                <?php endif; ?>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html($responseLabel); ?></div>
                <div class="mt-1 text-xs font-extrabold text-emerald-700"><?php echo esc_html($responseTime); ?></div>
            </div>
        </div>

        <?php if (!empty($userInquiries)) : ?>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="<?php esc_attr_e('فیلتر وضعیت استعلام‌ها', 'erfansanat'); ?>">
                    <button type="button" data-inq-filter="all" class="rounded-full bg-emerald-700 px-3.5 py-1.5 text-xs font-extrabold text-white cursor-pointer transition-colors">
                        <?php esc_html_e('همه (', 'erfansanat'); ?><?php echo esc_html($faNum($inquiryTotalCount)); ?>)
                    </button>
                    <button type="button" data-inq-filter="pending" class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-extrabold text-slate-600 hover:border-emerald-300 cursor-pointer transition-colors">
                        <?php esc_html_e('در حال بررسی (', 'erfansanat'); ?><?php echo esc_html($faNum(max(0, $inquiryTotalCount - $inquiryRespondedCount))); ?>)
                    </button>
                    <button type="button" data-inq-filter="responded" class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-extrabold text-slate-600 hover:border-emerald-300 cursor-pointer transition-colors">
                        <?php esc_html_e('پاسخ‌داده‌شده (', 'erfansanat'); ?><?php echo esc_html($faNum($inquiryRespondedCount)); ?>)
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <?php foreach ($userInquiries as $inqPost) :
                    $inqId        = (int) $inqPost->ID;
                    $inqSubject   = (string) get_post_meta($inqId, '_es_subject', true) ?: get_the_title($inqId);
                    $inqCity      = (string) get_post_meta($inqId, '_es_city', true);
                    $inqOrg       = (string) get_post_meta($inqId, '_es_organization', true);
                    $inqQty       = (string) get_post_meta($inqId, '_es_quantity', true);
                    $inqType      = (string) get_post_meta($inqId, '_es_inquiry_type', true);
                    $inqPageUrl   = (string) get_post_meta($inqId, '_es_page_url', true);
                    $inqUserMsg   = trim((string) get_post_meta($inqId, '_es_message', true));
                    $inqStatusKey = (string) get_post_meta($inqId, '_es_inquiry_status', true) ?: 'pending';
                    if (!array_key_exists($inqStatusKey, $inquiryStatusMap)) {
                        $inqStatusKey = 'pending';
                    }
                    $inqStatusMeta = $inquiryStatusMap[$inqStatusKey];
                    $inqAdminNote  = trim((string) get_post_meta($inqId, '_es_admin_note', true));
                    $inqRespAt     = (string) get_post_meta($inqId, '_es_responded_at', true);
                    $inqDateDisp   = get_the_date('Y/m/d · H:i', $inqId);
                    $inqFilterBucket = (in_array($inqStatusKey, ['quoted', 'completed'], true) || $inqAdminNote !== '') ? 'responded' : 'pending';
                ?>
                    <article data-inq-card-bucket="<?php echo esc_attr($inqFilterBucket); ?>" class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs transition-colors hover:border-emerald-200">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span dir="ltr" class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-black text-slate-700">
                                    ES-RFQ-<?php echo esc_html((string) $inqId); ?>
                                </span>
                                <span class="text-xs font-bold text-slate-500 tabular-nums"><?php echo esc_html($faNum($inqDateDisp)); ?></span>
                            </div>
                            <span
                                class="inline-flex items-center rounded-full px-3 py-1 text-[11.5px] font-extrabold"
                                style="background: <?php echo esc_attr($inqStatusMeta['bg']); ?>; color: <?php echo esc_attr($inqStatusMeta['color']); ?>; border: 1px solid <?php echo esc_attr($inqStatusMeta['border']); ?>;"
                            >
                                <?php echo esc_html($inqStatusMeta['label']); ?>
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black text-slate-950 sm:text-base"><?php echo esc_html($inqSubject); ?></h3>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[11.5px] font-bold text-slate-600">
                                    <?php if ($inqType !== '') : ?>
                                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-800"><?php echo esc_html($inqType); ?></span>
                                    <?php endif; ?>
                                    <?php if ($inqCity !== '') : ?>
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1"><?php esc_html_e('شهر:', 'erfansanat'); ?> <?php echo esc_html($inqCity); ?></span>
                                    <?php endif; ?>
                                    <?php if ($inqOrg !== '') : ?>
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1"><?php echo esc_html($inqOrg); ?></span>
                                    <?php endif; ?>
                                    <?php if ($inqQty !== '') : ?>
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1"><?php esc_html_e('تعداد/متراژ:', 'erfansanat'); ?> <?php echo esc_html($inqQty); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($inqPageUrl !== '') : ?>
                                <a href="<?php echo esc_url($inqPageUrl); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11.5px] font-extrabold text-emerald-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50">
                                    <span><?php esc_html_e('مشاهده صفحه محصول ↗', 'erfansanat'); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($inqUserMsg !== '') : ?>
                            <div class="mt-3 rounded-xl bg-slate-50/80 px-4 py-3 text-xs leading-6 text-slate-600">
                                <span class="font-extrabold text-slate-700"><?php esc_html_e('توضیحات ثبت‌شده شما:', 'erfansanat'); ?></span>
                                <?php echo nl2br(esc_html($inqUserMsg)); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Admin Outcome & Response Note Box -->
                        <div class="mt-4 rounded-2xl border <?php echo $inqAdminNote !== '' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200/80 bg-slate-50/60'; ?> p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-black <?php echo $inqAdminNote !== '' ? 'text-emerald-900' : 'text-slate-700'; ?>">
                                    <?php esc_html_e('نتیجه و توضیحات واحد مهندسی فروش', 'erfansanat'); ?>

                                </span>
                                <?php if ($inqRespAt !== '') : ?>
                                    <span class="text-[11px] font-bold text-slate-500 tabular-nums"><?php esc_html_e('به‌روزرسانی:', 'erfansanat'); ?> <?php echo esc_html($faNum($inqRespAt)); ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="mt-1.5 text-xs leading-6 <?php echo $inqAdminNote !== '' ? 'font-semibold text-slate-800 whitespace-pre-wrap' : 'text-slate-500'; ?>">
                                <?php
                                if ($inqAdminNote !== '') {
                                    echo esc_html($inqAdminNote);
                                } else {
                                    echo esc_html__('درخواست شما با موفقیت در کارتابل کارشناسان ثبت شده است. پس از بررسی یا صدور پیش‌فاکتور، نتیجه دقیق در همین بخش نمایش داده می‌شود.', 'erfansanat');
                                }
                                ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center space-y-3">
                <p class="text-xs font-bold text-slate-600 leading-6">
                    <?php esc_html_e('هنوز درخواست استعلام قیمتی با حساب کاربری شما ثبت نشده است. برای دریافت پیش‌فاکتور رسمی قابل ارائه در سامانه تدارکات الکترونیکی دولت (ستاد) یا استعلام قیمت پروژه‌ها، از صفحه محصول یا فرم استعلام اقدام کنید.', 'erfansanat'); ?>

                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                    <a href="<?php echo esc_url($inquiryUrl); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-700 px-5 py-3 text-xs font-extrabold text-white hover:bg-emerald-800">
                        <span><?php esc_html_e('ورود به فرم ثبت استعلام قیمت', 'erfansanat'); ?></span>
                    </a>
                    <?php if ($supportClean !== '') : ?>
                        <a href="tel:<?php echo esc_attr($supportClean); ?>" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-xs font-extrabold text-slate-700 hover:border-emerald-300 hover:text-emerald-800">
                            <span><?php esc_html_e('تماس با واحد فروش:', 'erfansanat'); ?> <?php echo esc_html($supportPhone); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- PANEL 3: WARRANTY & SUPPORT -->
<div data-account-panel="warranty" class="space-y-6 <?php echo $activeTab === 'warranty' ? 'block' : 'hidden'; ?>">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-9 shadow-2xs">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <h3 class="text-base font-black text-slate-950"><?php esc_html_e('ضوابط گارانتی ۲۴ ماهه و کدهای GS1', 'erfansanat'); ?></h3>
            <a href="<?php echo esc_url($warrantyUrl); ?>" class="text-xs font-extrabold text-emerald-700 hover:underline"><?php esc_html_e('مشاهده شرایط کامل گارانتی ←', 'erfansanat'); ?></a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200/70 bg-[#f8faf9] p-5">
                <div class="text-xs font-black text-emerald-800"><?php esc_html_e('تعویض بی‌قید و شرط ۲۴ ماهه', 'erfansanat'); ?></div>
                <p class="mt-2 text-xs leading-6 text-slate-600"><?php esc_html_e('کلیه تجهیزات نوری دارای کد رهگیری GS1 و شماره سریال کارخانه مشمول ۲۴ ماه ضمانت تعویض قطعه هستند.', 'erfansanat'); ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200/70 bg-[#f8faf9] p-5">
                <div class="text-xs font-black text-emerald-800"><?php esc_html_e('۶۰ ماه خدمات پس از فروش', 'erfansanat'); ?></div>
                <p class="mt-2 text-xs leading-6 text-slate-600"><?php esc_html_e('پشتیبانی فنی، تامین قطعات یدکی، درایورها و به‌روزرسانی نرم‌افزاری باکس‌های کنترل مرکزی تا ۵ سال.', 'erfansanat'); ?></p>
            </div>
        </div>
    </div>
</div>
