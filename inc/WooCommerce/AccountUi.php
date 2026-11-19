<?php
/**
 * Login, register, and My Account dashboard.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\WooCommerce;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class AccountUi
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_filter('pre_option_woocommerce_enable_myaccount_registration', [$this, 'enableRegister']);
        add_filter('woocommerce_account_menu_items', [$this, 'menuItems']);
        add_filter('woocommerce_account_menu_item_classes', [$this, 'menuClasses'], 10, 2);
        add_action('init', [$this, 'endpoints']);
        add_filter('woocommerce_get_query_vars', [$this, 'queryVars']);
        add_action('woocommerce_account_inquiries_endpoint', [$this, 'renderInquiries']);
        add_filter('the_title', [$this, 'endpointTitle'], 10, 2);
    }

    public function enableRegister(mixed $value): mixed
    {
        unset($value);

        return Options::bool('account.enable_register', true) ? 'yes' : 'no';
    }

    public function endpoints(): void
    {
        add_rewrite_endpoint('inquiries', EP_ROOT | EP_PAGES);
    }

    /**
     * @param array<string, string> $vars
     * @return array<string, string>
     */
    public function queryVars(array $vars): array
    {
        $vars['inquiries'] = 'inquiries';

        return $vars;
    }

    /**
     * @param array<string, string> $items
     * @return array<string, string>
     */
    public function menuItems(array $items): array
    {
        $out = [];
        foreach ($items as $key => $label) {
            $out[$key] = $label;
            if ($key === 'orders' && Options::bool('account.show_inquiries', true)) {
                $out['inquiries'] = __('استعلام‌ها', 'erfansanat-pro');
            }
        }
        if (!isset($out['inquiries']) && Options::bool('account.show_inquiries', true)) {
            $out['inquiries'] = __('استعلام‌ها', 'erfansanat-pro');
        }

        return $out;
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function menuClasses(array $classes, string $endpoint): array
    {
        unset($endpoint);

        return $classes;
    }

    public function endpointTitle(string $title, mixed $id = 0): string
    {
        unset($id);
        if (!function_exists('is_account_page') || !is_account_page() || !is_main_query() || !in_the_loop()) {
            return $title;
        }
        global $wp;
        if (isset($wp->query_vars['inquiries'])) {
            return __('استعلام‌ها', 'erfansanat-pro');
        }

        return $title;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function recordInquiry(array $row): void
    {
        if (!is_user_logged_in()) {
            return;
        }
        $uid  = get_current_user_id();
        $rows = get_user_meta($uid, 'esp_inquiries', true);
        if (!is_array($rows)) {
            $rows = [];
        }
        $rows[] = $row;
        update_user_meta($uid, 'esp_inquiries', array_slice($rows, -50));
    }

    public function renderInquiries(): void
    {
        if (!is_user_logged_in()) {
            return;
        }
        $userId = get_current_user_id();
        $orders = [];
        if (function_exists('wc_get_orders')) {
            $orders = wc_get_orders([
                'customer_id' => $userId,
                'limit'       => 20,
                'meta_key'    => '_esp_inquiry',
                'meta_value'  => '1',
                'orderby'     => 'date',
                'order'       => 'DESC',
            ]);
        }
        $saved = get_user_meta($userId, 'esp_inquiries', true);
        if (!is_array($saved)) {
            $saved = [];
        }

        echo '<div class="esp-account-inquiries">';
        echo '<p class="esp-account-lede">' . esc_html(Options::string('account.inquiries_intro', __('درخواست‌های استعلام ثبت‌شده با حساب شما.', 'erfansanat-pro'))) . '</p>';
        $hasOrders = is_array($orders) && $orders !== [];
        if (!$hasOrders && $saved === []) {
            echo '<p>' . esc_html__('هنوز استعلامی ثبت نشده است.', 'erfansanat-pro') . '</p>';
            echo '</div>';

            return;
        }
        echo '<ul class="esp-account-list">';
        if ($hasOrders) {
            foreach ($orders as $order) {
                if (!is_object($order) || !method_exists($order, 'get_id')) {
                    continue;
                }
                $id   = (int) $order->get_id();
                $date = method_exists($order, 'get_date_created') && $order->get_date_created()
                    ? $order->get_date_created()->date_i18n('Y/m/d')
                    : '';
                $url  = method_exists($order, 'get_view_order_url') ? (string) $order->get_view_order_url() : '';
                echo '<li><a href="' . esc_url($url) . '">#' . esc_html((string) $id) . '</a>';
                if ($date !== '') {
                    echo ' <span>' . esc_html($date) . '</span>';
                }
                echo '</li>';
            }
        }
        foreach (array_reverse($saved) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $pid   = absint($row['product_id'] ?? 0);
            $title = $pid > 0 ? get_the_title($pid) : '';
            $when  = absint($row['time'] ?? 0);
            echo '<li>';
            if ($pid > 0) {
                echo '<a href="' . esc_url((string) get_permalink($pid)) . '">' . esc_html($title !== '' ? $title : ('#' . $pid)) . '</a>';
            } else {
                echo esc_html($title !== '' ? $title : __('استعلام', 'erfansanat-pro'));
            }
            if ($when > 0) {
                echo ' <span>' . esc_html((string) wp_date('Y/m/d', $when)) . '</span>';
            }
            echo '</li>';
        }
        echo '</ul></div>';
    }

    public static function printDashboard(): void
    {
        $user = wp_get_current_user();
        $name = $user instanceof \WP_User ? $user->display_name : '';
        echo '<div class="esp-account-dash">';
        echo '<p class="esp-account-hello">' . esc_html(sprintf(
            /* translators: %s display name */
            __('سلام %s، به داشبورد حساب خوش آمدید.', 'erfansanat-pro'),
            $name !== '' ? $name : __('کاربر', 'erfansanat-pro')
        )) . '</p>';

        if (Options::bool('account.dashboard_stats', true) && function_exists('wc_get_orders')) {
            $userId = get_current_user_id();
            $total  = function_exists('wc_get_customer_order_count') ? (int) wc_get_customer_order_count($userId) : 0;
            $open   = 0;
            $orders = wc_get_orders([
                'customer_id' => $userId,
                'limit'       => 50,
                'status'      => ['pending', 'on-hold', 'processing'],
                'return'      => 'ids',
            ]);
            if (is_array($orders)) {
                $open = count($orders);
            }
            echo '<ul class="esp-account-stats">';
            echo '<li><strong>' . esc_html((string) $total) . '</strong><span>' . esc_html__('سفارش', 'erfansanat-pro') . '</span></li>';
            echo '<li><strong>' . esc_html((string) $open) . '</strong><span>' . esc_html__('در جریان', 'erfansanat-pro') . '</span></li>';
            echo '</ul>';
        }

        echo '<nav class="esp-account-shortcuts" aria-label="' . esc_attr__('میان‌بر حساب', 'erfansanat-pro') . '">';
        $links = [
            'orders'       => __('سفارش‌ها', 'erfansanat-pro'),
            'edit-address' => __('آدرس‌ها', 'erfansanat-pro'),
            'edit-account' => __('جزئیات حساب', 'erfansanat-pro'),
        ];
        if (Options::bool('account.show_inquiries', true)) {
            $links['inquiries'] = __('استعلام‌ها', 'erfansanat-pro');
        }
        foreach ($links as $endpoint => $label) {
            if (!function_exists('wc_get_account_endpoint_url')) {
                continue;
            }
            echo '<a href="' . esc_url((string) wc_get_account_endpoint_url($endpoint)) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav>';
        echo '</div>';
    }
}
