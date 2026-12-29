<?php
/**
 * View Order
 *
 * Shows the details of a particular order on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/view-order.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.6.0
 */

defined('ABSPATH') || exit;

$order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;

if (!$order) {
    return;
}

$statusSlug    = $order->get_status();
$rawStatusName = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($statusSlug) : $statusSlug;
$statusName    = apply_filters('woocommerce_order_details_status', $rawStatusName, $order);
$persianStatusMap = [
    'completed'  => __('تکمیل و تحویل شده', 'erfansanat'),
    'processing' => __('در حال ساخت در کارخانه', 'erfansanat'),
    'on-hold'    => __('در انتظار تایید مالی', 'erfansanat'),
    'pending'    => __('در انتظار پرداخت', 'erfansanat'),
    'cancelled'  => __('لغو شده', 'erfansanat'),
    'refunded'   => __('مسترد شده', 'erfansanat'),
    'failed'     => __('ناموفق', 'erfansanat'),
];
$displayStatus = $persianStatusMap[$statusSlug] ?? $statusName;
$notes         = method_exists($order, 'get_customer_order_notes') ? $order->get_customer_order_notes() : [];
$ordersUrl     = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : es_wc_account_url();

// Determine timeline stage
$stage = 1; // Default: Order registered
if (in_array($statusSlug, ['on-hold', 'pending'], true)) {
    $stage = 1;
} elseif ('processing' === $statusSlug) {
    $stage = 3; // Processing & Quality Control IP68
} elseif ('completed' === $statusSlug) {
    $stage = 5; // Delivered / Completed
} elseif (in_array($statusSlug, ['cancelled', 'failed', 'refunded'], true)) {
    $stage = -1;
}
?>

<div class="es-view-order space-y-8">

    <!-- Top Navigation Bar -->
    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-3">
                <a href="<?php echo esc_url($ordersUrl); ?>" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 transition-colors" title="<?php esc_attr_e('بازگشت به لیست سفارشات', 'erfansanat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 rotate-180"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </a>
                <div>
                    <h2 class="text-base font-black text-slate-900 sm:text-xl flex items-center gap-2">
                        <span><?php esc_html_e('سفارش شماره', 'erfansanat'); ?></span>
                        <span class="font-mono text-emerald-800">#<?php echo esc_html($order->get_order_number()); ?></span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <?php
                        $orderDateObj = $order->get_date_created();
                        $orderDateStr = $orderDateObj
                            ? (function_exists('wc_format_datetime') ? wc_format_datetime($orderDateObj) : $orderDateObj->date_i18n(get_option('date_format')))
                            : '—';
                        ?>
                        <?php esc_html_e('ثبت شده در تاریخ', 'erfansanat'); ?> <?php echo esc_html($orderDateStr); ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-black <?php
                if ('completed' === $statusSlug) {
                    echo 'bg-emerald-50 text-emerald-800 border border-emerald-200';
                } elseif (in_array($statusSlug, ['processing', 'on-hold'], true)) {
                    echo 'bg-amber-50 text-amber-800 border border-amber-200';
                } elseif (in_array($statusSlug, ['cancelled', 'failed'], true)) {
                    echo 'bg-rose-50 text-rose-800 border border-rose-200';
                } else {
                    echo 'bg-slate-100 text-slate-700';
                }
            ?>">
                <?php esc_html_e('وضعیت:', 'erfansanat'); ?> <?php echo esc_html($displayStatus); ?>
            </span>
            <button type="button" onclick="window.print()" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-colors cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect width="12" height="8" x="6" y="14"></rect></svg>
                <span><?php esc_html_e('چاپ فاکتور', 'erfansanat'); ?></span>
            </button>
        </div>
    </div>

    <!-- Production & Delivery Timeline (BUG-ACC-03) -->
    <?php if ($stage > 0) : ?>
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs es-order-timeline">
            <h3 class="mb-5 text-xs font-black text-slate-500 tracking-wider"><?php esc_html_e('مراحل آماده‌سازی و ارسال سفارش', 'erfansanat'); ?></h3>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-5 relative">
                <!-- Step 1 -->
                <div class="flex flex-col items-center text-center space-y-2">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl <?php echo ($stage >= 1) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'; ?> font-bold text-xs">
                        <?php if ($stage > 1) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else : ?>
                            <?php esc_html_e('۱', 'erfansanat'); ?>

                        <?php endif; ?>
                    </span>
                    <span class="text-xs font-extrabold <?php echo ($stage >= 1) ? 'text-emerald-900' : 'text-slate-500'; ?>"><?php esc_html_e('ثبت اولیه سفارش', 'erfansanat'); ?></span>
                    <span class="text-[10.5px] text-slate-500"><?php esc_html_e('دریافت و صدور فاکتور', 'erfansanat'); ?></span>
                </div>

                <!-- Step 2 -->
                <div class="flex flex-col items-center text-center space-y-2">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl <?php echo ($stage >= 2) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'; ?> font-bold text-xs">
                        <?php if ($stage > 2) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else : ?>
                            <?php esc_html_e('۲', 'erfansanat'); ?>

                        <?php endif; ?>
                    </span>
                    <span class="text-xs font-extrabold <?php echo ($stage >= 2) ? 'text-emerald-900' : 'text-slate-500'; ?>"><?php esc_html_e('تایید مالی و حسابداری', 'erfansanat'); ?></span>
                    <span class="text-[10.5px] text-slate-500"><?php esc_html_e('تایید پرداخت رسمی', 'erfansanat'); ?></span>
                </div>

                <!-- Step 3 -->
                <div class="flex flex-col items-center text-center space-y-2">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl <?php echo ($stage >= 3) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'; ?> font-bold text-xs">
                        <?php if ($stage > 3) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else : ?>
                            <?php esc_html_e('۳', 'erfansanat'); ?>

                        <?php endif; ?>
                    </span>
                    <span class="text-xs font-extrabold <?php echo ($stage >= 3) ? 'text-emerald-900' : 'text-slate-500'; ?>"><?php esc_html_e('کنترل کیفیت و عایق IP68', 'erfansanat'); ?></span>
                    <span class="text-[10.5px] text-slate-500"><?php esc_html_e('خط مونتاژ و آزمایشگاه', 'erfansanat'); ?></span>
                </div>

                <!-- Step 4 -->
                <div class="flex flex-col items-center text-center space-y-2">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl <?php echo ($stage >= 4) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'; ?> font-bold text-xs">
                        <?php if ($stage > 4) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else : ?>
                            <?php esc_html_e('۴', 'erfansanat'); ?>

                        <?php endif; ?>
                    </span>
                    <span class="text-xs font-extrabold <?php echo ($stage >= 4) ? 'text-emerald-900' : 'text-slate-500'; ?>"><?php esc_html_e('بسته‌بندی و ارسال باربری', 'erfansanat'); ?></span>
                    <span class="text-[10.5px] text-slate-500"><?php esc_html_e('صدور بارنامه رسمی', 'erfansanat'); ?></span>
                </div>

                <!-- Step 5 -->
                <div class="flex flex-col items-center text-center space-y-2">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl <?php echo ($stage >= 5) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'; ?> font-bold text-xs">
                        <?php if ($stage >= 5) : ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php else : ?>
                            <?php esc_html_e('۵', 'erfansanat'); ?>

                        <?php endif; ?>
                    </span>
                    <span class="text-xs font-extrabold <?php echo ($stage >= 5) ? 'text-emerald-900' : 'text-slate-500'; ?>"><?php esc_html_e('تحویل به مشتری', 'erfansanat'); ?></span>
                    <span class="text-[10.5px] text-slate-500"><?php esc_html_e('تحویل در محل پروژه', 'erfansanat'); ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Standard WooCommerce View Order Content Hook -->
    <div class="es-order-details-wrapper">
        <?php do_action('woocommerce_view_order', $order_id); ?>
    </div>

    <!-- Customer Order Notes (if any) -->
    <?php if (!empty($notes)) : ?>
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
            <h3 class="mb-4 text-xs font-black text-slate-500 tracking-wider"><?php esc_html_e('یادداشت‌ها و تاریخچه پیگیری سفارش', 'erfansanat'); ?></h3>
            <ol class="woocommerce-OrderUpdate commentlist notes divide-y divide-slate-100">
                <?php
                foreach ($notes as $note) :
                    $noteContent   = isset($note->comment_content) ? (string) $note->comment_content : (isset($note->content) ? (string) $note->content : '');
                    $noteDateRaw   = isset($note->comment_date) ? (string) $note->comment_date : '';
                    $noteTimestamp = $noteDateRaw !== '' ? strtotime($noteDateRaw) : false;
                    $noteDateText  = '';
                    if ($noteTimestamp !== false) {
                        $noteDateText = (string) date_i18n((string) get_option('date_format', 'Y/m/d'), $noteTimestamp);
                    } elseif (isset($note->date_created) && function_exists('wc_format_datetime')) {
                        $noteDateText = (string) wc_format_datetime($note->date_created);
                    }
                    ?>
                    <li class="woocommerce-OrderUpdate comment note py-3 first:pt-0 last:pb-0">
                        <div class="woocommerce-OrderUpdate-description description text-xs leading-6 text-slate-700">
                            <?php echo wp_kses_post(wpautop(wptexturize($noteContent))); ?>
                        </div>
                        <?php if ($noteDateText !== '') : ?>
                            <time class="woocommerce-OrderUpdate-date date text-[11px] text-slate-500 mt-1 block">
                                <?php echo esc_html($noteDateText); ?>
                            </time>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>

</div>
