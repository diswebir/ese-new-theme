<?php
/**
 * Applies shop options to WooCommerce (quantity, catalog, loop, gallery).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\WooCommerce;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class ShopSettings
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
        add_filter('loop_shop_per_page', [$this, 'perPage'], 20);
        add_filter('loop_shop_columns', [$this, 'columns'], 20);
        add_filter('woocommerce_output_related_products_args', [$this, 'relatedArgs']);
        add_filter('woocommerce_product_related_products_heading', [$this, 'relatedHeading']);
        add_filter('woocommerce_quantity_input_args', [$this, 'quantityArgs'], 10, 2);
        add_filter('woocommerce_is_purchasable', [$this, 'purchasable'], 10, 2);
        add_filter('woocommerce_get_price_html', [$this, 'maybeHidePrice'], 10, 2);
        add_filter('woocommerce_sale_flash', [$this, 'saleFlash'], 10, 3);
        add_action('wp', [$this, 'catalogMode']);
        add_action('wp_enqueue_scripts', [$this, 'dropDefaultGalleryAssets'], 99);
        add_filter('woocommerce_default_catalog_orderby', [$this, 'defaultOrderby']);
        add_filter('pre_option_woocommerce_hide_out_of_stock_items', [$this, 'hideOutOfStock']);
        add_filter('woocommerce_get_price_html', [$this, 'priceSuffix'], 20, 2);
        add_action('woocommerce_before_shop_loop', [$this, 'maybeStripLoopChrome'], 1);
        add_action('woocommerce_before_quantity_input_field', [$this, 'qtyOpen']);
        add_action('woocommerce_after_quantity_input_field', [$this, 'qtyClose']);
        add_action('woocommerce_before_cart', [$this, 'cartNote']);
        add_action('woocommerce_before_checkout_form', [$this, 'checkoutNote']);
    }

    public function cartNote(): void
    {
        $note = Options::string('pages.cart_note');
        if ($note === '') {
            return;
        }

        echo '<p class="esp-woo-note">' . esc_html($note) . '</p>';
    }

    public function checkoutNote(): void
    {
        $note = Options::string('pages.checkout_note');
        if ($note === '') {
            return;
        }

        echo '<p class="esp-woo-note">' . esc_html($note) . '</p>';
    }

    public function defaultOrderby(string $orderby): string
    {
        $chosen = Options::string('shop.sort_default', 'menu_order');

        return $chosen !== '' ? $chosen : $orderby;
    }

    public function hideOutOfStock(mixed $value): mixed
    {
        if (!Options::bool('shop.hide_out_of_stock', false)) {
            return $value;
        }

        return 'yes';
    }

    public function priceSuffix(string $html, mixed $product): string
    {
        unset($product);
        if ($html === '') {
            return $html;
        }

        $suffix = Options::string('shop.price_suffix');
        if ($suffix === '') {
            return $html;
        }

        return $html . ' <small class="esp-price-suffix">' . esc_html($suffix) . '</small>';
    }

    public function maybeStripLoopChrome(): void
    {
        if (!Options::bool('shop.show_result_count', true)) {
            remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
        }
        if (!Options::bool('shop.show_toolbar', true)) {
            remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
        }
    }

    public function qtyOpen(): void
    {
        if (!Options::bool('shop.qty_buttons', true)) {
            return;
        }

        echo '<span class="esp-qty" data-esp-qty><button type="button" class="esp-qty__btn" data-esp-qty-minus aria-label="' . esc_attr__('کاهش', 'erfansanat-pro') . '">−</button>';
    }

    public function qtyClose(): void
    {
        if (!Options::bool('shop.qty_buttons', true)) {
            return;
        }

        echo '<button type="button" class="esp-qty__btn" data-esp-qty-plus aria-label="' . esc_attr__('افزایش', 'erfansanat-pro') . '">+</button></span>';
    }

    public function perPage(mixed $perPage): int
    {
        unset($perPage);

        return max(1, Options::int('shop.products_per_page', 12));
    }

    public function columns(mixed $columns): int
    {
        unset($columns);

        return max(2, min(5, Options::int('shop.columns', 4)));
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function relatedArgs(array $args): array
    {
        $count = max(1, Options::int('shop.related_count', 4));
        $cols  = max(2, min(4, Options::int('shop.columns', 4)));

        $args['posts_per_page'] = $count;
        $args['columns']        = min($cols, $count);

        return $args;
    }

    public function relatedHeading(string $heading): string
    {
        $title = Options::string('shop.related_title', '');

        return $title !== '' ? $title : $heading;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function quantityArgs(array $args, mixed $product): array
    {
        $min = max(1, Options::int('shop.qty_min', 1));
        $max = max($min, Options::int('shop.qty_max', 999));
        $step = max(1, Options::int('shop.qty_step', 1));

        if (is_object($product) && method_exists($product, 'get_min_purchase_quantity')) {
            $pmin = (int) $product->get_min_purchase_quantity();
            if ($pmin > 0) {
                $min = max($min, $pmin);
            }
            if (method_exists($product, 'get_max_purchase_quantity')) {
                $pmax = (int) $product->get_max_purchase_quantity();
                if ($pmax > 0) {
                    $max = min($max, $pmax);
                }
            }
        }

        $args['min_value'] = $min;
        $args['max_value'] = max($min, $max);
        $args['step']      = $step;

        return $args;
    }

    public function purchasable(bool $purchasable, mixed $product): bool
    {
        unset($product);

        if (Options::bool('shop.catalog_mode', false)) {
            return false;
        }

        return $purchasable;
    }

    public function maybeHidePrice(string $html, mixed $product): string
    {
        unset($product);

        if (Options::bool('shop.catalog_mode', false) && !is_admin()) {
            return '';
        }

        return $html;
    }

    /**
     * @param mixed $post
     * @param mixed $product
     */
    public function saleFlash(string $html, mixed $post, mixed $product): string
    {
        unset($html, $post);

        if (!Options::bool('shop.sale_badge', true)) {
            return '';
        }

        if (!ProductDisplay::isSale($product)) {
            return '';
        }

        $text = Options::string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'));
        if ($text === '') {
            $text = __('فروش ویژه', 'erfansanat-pro');
        }

        return '<span class="onsale">' . esc_html($text) . '</span>';
    }

    public function dropDefaultGalleryAssets(): void
    {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        wp_dequeue_script('flexslider');
        wp_dequeue_script('zoom');
        wp_dequeue_script('photoswipe');
        wp_dequeue_script('photoswipe-ui-default');
        wp_dequeue_style('photoswipe');
        wp_dequeue_style('photoswipe-default-skin');
    }

    public function catalogMode(): void
    {
        if (!Options::bool('shop.catalog_mode', false) || is_admin()) {
            return;
        }

        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);

        if (Options::bool('shop.inquiry_enable', false) || Options::bool('shop.quote_catalog', false)) {
            add_action('woocommerce_after_shop_loop_item', [$this, 'inquiryButton'], 10);
            add_action('woocommerce_single_product_summary', [$this, 'inquiryButton'], 30);
        }
    }

    public function inquiryButton(): void
    {
        $url  = Options::string('shop.inquiry_url');
        if ($url === '') {
            $url = Options::string('header.cta_url');
        }
        $text = Options::string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
        if ($url === '') {
            $url = home_url('/contact');
        }
        if ($text === '') {
            $text = __('استعلام قیمت', 'erfansanat-pro');
        }

        printf(
            '<a class="esp-btn esp-btn--primary esp-inquiry-btn" href="%s">%s</a>',
            esc_url($url),
            esc_html($text)
        );
    }
}
