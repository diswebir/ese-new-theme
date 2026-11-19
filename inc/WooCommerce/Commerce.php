<?php
/**
 * Inquiry vs online-purchase mode for products.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\WooCommerce;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Commerce
{
    public const META = '_esp_commerce';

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
        add_filter('woocommerce_is_purchasable', [$this, 'purchasable'], 30, 2);
        add_filter('body_class', [$this, 'bodyClass']);
        add_action('woocommerce_checkout_create_order', [$this, 'markInquiryOrder'], 20, 2);
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function bodyClass(array $classes): array
    {
        $classes[] = 'esp-commerce-' . sanitize_html_class(self::globalMode());
        if (self::usesCart()) {
            $classes[] = 'esp-uses-cart';
        }

        return $classes;
    }

    public function purchasable(bool $purchasable, mixed $product): bool
    {
        if (!$purchasable) {
            return false;
        }
        $id = (is_object($product) && method_exists($product, 'get_id')) ? (int) $product->get_id() : 0;

        return $id > 0 && self::isPurchase($id);
    }

    public static function globalMode(): string
    {
        if (Options::bool('shop.catalog_mode', false)) {
            return 'inquiry';
        }
        $mode = Options::string('shop.commerce_mode', 'inquiry');

        return in_array($mode, ['inquiry', 'purchase', 'mixed'], true) ? $mode : 'inquiry';
    }

    public static function usesCart(): bool
    {
        $mode = self::globalMode();

        return $mode === 'purchase' || $mode === 'mixed';
    }

    public static function mode(int $id): string
    {
        if (Options::bool('shop.catalog_mode', false)) {
            return 'inquiry';
        }
        if ($id > 0) {
            $per = (string) get_post_meta($id, self::META, true);
            if (in_array($per, ['inquiry', 'purchase'], true)) {
                return $per;
            }
        }
        $global = self::globalMode();

        return $global === 'purchase' ? 'purchase' : 'inquiry';
    }

    public static function isPurchase(int $id): bool
    {
        return self::mode($id) === 'purchase';
    }

    public static function isInquiry(int $id): bool
    {
        return !self::isPurchase($id);
    }

    public static function inquiryUrl(int $id): string
    {
        $url = Options::string('shop.inquiry_url');
        if ($url === '') {
            $url = Options::string('header.cta_url');
        }
        if ($url === '' && function_exists('wc_get_checkout_url') && self::usesCart()) {
            $url = (string) wc_get_checkout_url();
            if ($url !== '') {
                $url = add_query_arg('mode', 'inquiry', $url);
            }
        }
        if ($url === '') {
            $url = home_url('/contact/');
        }

        return $id > 0 ? add_query_arg(['product' => $id], $url) : $url;
    }

    public static function printAddToCart(mixed $product): void
    {
        if (!$product instanceof \WC_Product) {
            return;
        }
        $id  = (int) $product->get_id();
        $min = max(1, Options::int('shop.qty_min', 1));
        $max = max($min, Options::int('shop.qty_max', 999));
        $step = max(1, Options::int('shop.qty_step', 1));
        if (method_exists($product, 'get_min_purchase_quantity')) {
            $pmin = (int) $product->get_min_purchase_quantity();
            if ($pmin > 0) {
                $min = max($min, $pmin);
            }
        }

        $action = method_exists($product, 'add_to_cart_url') ? (string) $product->add_to_cart_url() : '';
        if ($action === '') {
            $action = home_url('/');
        }
        echo '<form class="esp-atc" method="post" action="' . esc_url($action) . '">';
        echo '<input type="hidden" name="add-to-cart" value="' . esc_attr((string) $id) . '" />';
        echo '<div class="esp-atc__row">';
        echo '<label class="screen-reader-text" for="esp-qty-' . esc_attr((string) $id) . '">' . esc_html__('تعداد', 'erfansanat-pro') . '</label>';
        echo '<span class="esp-qty" data-esp-qty>';
        echo '<button type="button" class="esp-qty__btn" data-esp-qty-minus aria-label="' . esc_attr__('کاهش', 'erfansanat-pro') . '">−</button>';
        echo '<input id="esp-qty-' . esc_attr((string) $id) . '" class="qty esp-atc__qty" type="number" name="quantity" value="' . esc_attr((string) $min) . '" min="' . esc_attr((string) $min) . '" max="' . esc_attr((string) $max) . '" step="' . esc_attr((string) $step) . '" />';
        echo '<button type="button" class="esp-qty__btn" data-esp-qty-plus aria-label="' . esc_attr__('افزایش', 'erfansanat-pro') . '">+</button>';
        echo '</span>';
        echo '<button type="submit" class="group relative inline-flex flex-1 items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-[0_12px_28px_-8px_rgba(0,154,56,0.48)]" data-esp-add-to-cart="' . esc_attr((string) $id) . '">';
        echo esc_html__('افزودن به سبد خرید', 'erfansanat-pro');
        echo '</button></div></form>';
    }

    public function markInquiryOrder(mixed $order, mixed $data): void
    {
        unset($data);
        if (!is_object($order) || !method_exists($order, 'update_meta_data')) {
            return;
        }
        $mode = sanitize_key((string) ($_REQUEST['mode'] ?? ''));
        if ($mode !== 'inquiry') {
            return;
        }
        $order->update_meta_data('_esp_inquiry', '1');
    }
}
