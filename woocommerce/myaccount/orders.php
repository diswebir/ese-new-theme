<?php
/**
 * Orders
 *
 * Shows orders on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/orders.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.5.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_orders', $has_orders);
?>

<div class="es-orders-page space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php esc_html_e('تاریخچه و وضعیت سفارشات', 'erfansanat'); ?></h2>
                <p class="text-xs text-slate-500"><?php esc_html_e('لیست کلیه تجهیزات نوری و پروژه‌های ثبت‌شده توسط شما', 'erfansanat'); ?></p>
            </div>
        </div>
    </div>

    <?php if ($has_orders) : ?>

        <!-- Desktop Table (Hidden below 1024px to avoid WooCommerce smallscreen 768px stacked table clash) -->
        <div class="hidden lg:block overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
            <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table w-full text-right text-xs">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500 font-extrabold">
                        <?php
                        $persianHeaders = [
                            'order-number'  => __('شماره سفارش', 'erfansanat'),
                            'order-date'    => __('تاریخ ثبت', 'erfansanat'),
                            'order-status'  => __('وضعیت', 'erfansanat'),
                            'order-total'   => __('مبلغ کل', 'erfansanat'),
                            'order-actions' => __('عملیات', 'erfansanat'),
                        ];
                        $orderColumns = function_exists('wc_get_account_orders_columns') ? wc_get_account_orders_columns() : [];
                        foreach ($orderColumns as $column_id => $column_name) :
                            $headerText = $persianHeaders[$column_id] ?? $column_name;
                        ?>
                            <th class="woocommerce-orders-table__header woocommerce-orders-table__header-<?php echo esc_attr($column_id); ?> py-3.5 px-4"><span class="nobr"><?php echo esc_html($headerText); ?></span></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    <?php
                    foreach ($customer_orders->orders as $customer_order) {
                        $order = function_exists('wc_get_order') ? wc_get_order($customer_order) : null;
                        if (!($order instanceof \WC_Order)) {
                            continue;
                        }
                        $item_count = $order->get_item_count();
                        $statusSlug = $order->get_status();
                        $statusName = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($statusSlug) : $statusSlug;

                        $persianStatusMap = [
                            'completed'  => __('تکمیل و تحویل شده', 'erfansanat'),
                            'processing' => __('در حال ساخت / آماده‌سازی', 'erfansanat'),
                            'on-hold'    => __('در انتظار تایید مالی', 'erfansanat'),
                            'pending'    => __('در انتظار پرداخت', 'erfansanat'),
                            'cancelled'  => __('لغو شده', 'erfansanat'),
                            'refunded'   => __('مسترد شده', 'erfansanat'),
                            'failed'     => __('ناموفق', 'erfansanat'),
                        ];
                        $displayStatus = $persianStatusMap[$statusSlug] ?? $statusName;
                        ?>
                        <tr class="woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr($statusSlug); ?> order hover:bg-slate-50/70 transition-colors">
                            <?php foreach ($orderColumns as $column_id => $column_name) : ?>
                                <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-<?php echo esc_attr($column_id); ?> py-3.5 px-4" data-title="<?php echo esc_attr($column_name); ?>">
                                    <?php if (has_action('woocommerce_my_account_my_orders_column_' . $column_id)) : ?>
                                        <?php do_action('woocommerce_my_account_my_orders_column_' . $column_id, $order); ?>

                                    <?php elseif ('order-number' === $column_id) : ?>
                                        <a href="<?php echo esc_url($order->get_view_order_url()); ?>" class="font-extrabold font-mono text-emerald-800 hover:text-emerald-950">
                                            #<?php echo esc_html($order->get_order_number()); ?>
                                        </a>

                                    <?php elseif ('order-date' === $column_id) : ?>
                                        <?php $dateCreated = $order->get_date_created(); ?>
                                        <?php if ($dateCreated) : ?>
                                            <time datetime="<?php echo esc_attr($dateCreated->date('c')); ?>" class="text-slate-600 font-medium">
                                                <?php echo esc_html(function_exists('wc_format_datetime') ? wc_format_datetime($dateCreated) : $dateCreated->date_i18n(get_option('date_format'))); ?>
                                            </time>
                                        <?php else : ?>
                                            <span class="text-slate-400">—</span>
                                        <?php endif; ?>

                                    <?php elseif ('order-status' === $column_id) : ?>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-extrabold es-order-status <?php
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

                                    <?php elseif ('order-total' === $column_id) : ?>
                                        <div class="font-black text-slate-900">
                                            <?php
                                            /* translators: 1: formatted order total 2: total order items */
                                            echo wp_kses_post($order->get_formatted_order_total());
                                            ?>
                                            <span class="block text-[10px] text-slate-500 font-normal">
                                                (<?php echo esc_html((string) $item_count); ?> <?php esc_html_e('قلم کالا)', 'erfansanat'); ?>

                                            </span>
                                        </div>

                                    <?php elseif ('order-actions' === $column_id) : ?>
                                        <div class="flex items-center gap-1.5 justify-end">
                                            <?php
                                            $actions = function_exists('wc_get_account_orders_actions') ? wc_get_account_orders_actions($order) : [];
                                            if (!empty($actions)) {
                                                $actionLabels = [
                                                    'view'   => __('مشاهده فاکتور', 'erfansanat'),
                                                    'pay'    => __('پرداخت سفارش', 'erfansanat'),
                                                    'cancel' => __('لغو سفارش', 'erfansanat'),
                                                ];
                                                foreach ($actions as $key => $action) {
                                                    $isView = ('view' === $key);
                                                    $actionLabel = $actionLabels[$key] ?? ($action['name'] === 'View' ? __('مشاهده فاکتور', 'erfansanat') : $action['name']);
                                                    echo '<a href="' . esc_url($action['url']) . '" class="inline-flex items-center gap-1 rounded-xl px-3 py-1.5 text-[11px] font-bold transition-colors ' . ($isView ? 'bg-emerald-50 text-emerald-800 hover:bg-emerald-600 hover:text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') . ' woocommerce-button button ' . sanitize_html_class($key) . '">';
                                                    if ($isView) {
                                                        echo '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="m15 18-6-6 6-6"></path></svg>';
                                                    }
                                                    echo esc_html($actionLabel);
                                                    echo '</a>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile & Tablet Cards List (Visible below 1024px) -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:hidden">
            <?php
            foreach ($customer_orders->orders as $customer_order) {
                $order = function_exists('wc_get_order') ? wc_get_order($customer_order) : null;
                if (!($order instanceof \WC_Order)) {
                    continue;
                }
                $statusSlug = $order->get_status();
                $statusName = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($statusSlug) : $statusSlug;
                $persianStatusMap = [
                    'completed'  => __('تکمیل و تحویل شده', 'erfansanat'),
                    'processing' => __('در حال ساخت / آماده‌سازی', 'erfansanat'),
                    'on-hold'    => __('در انتظار تایید مالی', 'erfansanat'),
                    'pending'    => __('در انتظار پرداخت', 'erfansanat'),
                    'cancelled'  => __('لغو شده', 'erfansanat'),
                    'refunded'   => __('مسترد شده', 'erfansanat'),
                    'failed'     => __('ناموفق', 'erfansanat'),
                ];
                $displayStatus = $persianStatusMap[$statusSlug] ?? $statusName;
                $viewUrl    = $order->get_view_order_url();
                ?>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <a href="<?php echo esc_url($viewUrl); ?>" class="font-extrabold font-mono text-emerald-800 text-sm">
                            #<?php echo esc_html($order->get_order_number()); ?>
                        </a>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10.5px] font-extrabold <?php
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
                    </div>

                    <?php
                    $mobileDateCreated = $order->get_date_created();
                    $mobileDateText    = $mobileDateCreated
                        ? (function_exists('wc_format_datetime') ? wc_format_datetime($mobileDateCreated) : $mobileDateCreated->date_i18n(get_option('date_format')))
                        : '—';
                    ?>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500"><?php esc_html_e('تاریخ:', 'erfansanat'); ?></span>
                        <span class="font-medium text-slate-700"><?php echo esc_html($mobileDateText); ?></span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500"><?php esc_html_e('مبلغ نهایی:', 'erfansanat'); ?></span>
                        <span class="font-black text-slate-900"><?php echo wp_kses_post($order->get_formatted_order_total()); ?></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <?php
                        $mobileActions = function_exists('wc_get_account_orders_actions') ? wc_get_account_orders_actions($order) : [];
                        if (!empty($mobileActions)) {
                            $mobileActionLabels = [
                                'view'   => __('مشاهده فاکتور و پیگیری سفارش', 'erfansanat'),
                                'pay'    => __('پرداخت سفارش', 'erfansanat'),
                                'cancel' => __('لغو سفارش', 'erfansanat'),
                            ];
                            foreach ($mobileActions as $key => $action) {
                                $isView      = ('view' === $key);
                                $actionLabel = $mobileActionLabels[$key] ?? ($action['name'] === 'View' ? __('مشاهده فاکتور و پیگیری سفارش', 'erfansanat') : $action['name']);
                                $btnClasses  = $isView
                                    ? 'inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2.5 text-xs font-black text-emerald-800 transition-colors hover:bg-emerald-600 hover:text-white'
                                    : ('pay' === $key
                                        ? 'inline-flex items-center justify-center gap-1 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-xs font-black text-white transition-colors hover:bg-emerald-800'
                                        : 'inline-flex items-center justify-center gap-1 rounded-xl bg-slate-100 px-3.5 py-2.5 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-200');
                                echo '<a href="' . esc_url($action['url']) . '" class="' . esc_attr($btnClasses) . ' woocommerce-button button ' . esc_attr(sanitize_html_class($key)) . '">';
                                echo '<span>' . esc_html($actionLabel) . '</span>';
                                if ($isView) {
                                    echo '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="m15 18-6-6 6-6"></path></svg>';
                                }
                                echo '</a>';
                            }
                        } else {
                            ?>
                            <a href="<?php echo esc_url($viewUrl); ?>" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-50 py-2.5 text-xs font-black text-emerald-800 transition-colors hover:bg-emerald-600 hover:text-white">
                                <span><?php esc_html_e('مشاهده فاکتور و پیگیری سفارش', 'erfansanat'); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="m15 18-6-6 6-6"></path></svg>
                            </a>
                            <?php
                        }
                        ?>
                    </div>
                </div>
            <?php } ?>
        </div>

        <?php do_action('woocommerce_before_account_orders_pagination'); ?>

        <?php if (1 < $customer_orders->max_num_pages) : ?>
            <div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination flex justify-center gap-2 pt-4">
                <?php if (1 !== $current_page) : ?>
                    <a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50" href="<?php echo esc_url(function_exists('wc_get_endpoint_url') ? wc_get_endpoint_url('orders', $current_page - 1) : es_wc_account_url()); ?>">
                        <?php esc_html_e('صفحه قبلی', 'erfansanat'); ?>

                    </a>
                <?php endif; ?>

                <?php if (intval($customer_orders->max_num_pages) !== $current_page) : ?>
                    <a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50" href="<?php echo esc_url(function_exists('wc_get_endpoint_url') ? wc_get_endpoint_url('orders', $current_page + 1) : es_wc_account_url()); ?>">
                        <?php esc_html_e('صفحه بعدی', 'erfansanat'); ?>

                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-12 text-center">
            <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-white text-slate-400 border border-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </span>
            <p class="text-xs font-bold text-slate-700"><?php esc_html_e('هنوز سفارشی توسط شما ثبت نگردیده است.', 'erfansanat'); ?></p>
            <p class="text-[11px] text-slate-500 mt-1"><?php esc_html_e('می‌توانید از بخش فروشگاه محصولات نوری مورد نظر خود را انتخاب فرمایید.', 'erfansanat'); ?></p>
            <div class="mt-5">
                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white transition-colors hover:bg-emerald-800 shadow-sm">
                    <span><?php esc_html_e('مشاهده محصولات و ثبت سفارش', 'erfansanat'); ?></span>
                </a>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php do_action('woocommerce_after_account_orders', $has_orders); ?>
