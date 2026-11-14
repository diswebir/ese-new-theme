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
        unset($product);

        $args['min_value'] = max(1, Options::int('shop.qty_min', 1));
        $args['max_value'] = max($args['min_value'], Options::int('shop.qty_max', 999));
        $args['step']      = max(1, Options::int('shop.qty_step', 1));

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

        if (Options::bool('shop.inquiry_enable', false)) {
            add_action('woocommerce_after_shop_loop_item', [$this, 'inquiryButton'], 10);
            add_action('woocommerce_single_product_summary', [$this, 'inquiryButton'], 30);
        }
    }

    public function inquiryButton(): void
    {
        $url  = Options::string('header.cta_url');
        $text = Options::string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
        if ($url === '') {
            $url = home_url('/contact');
        }
        if ($text === '') {
            $text = __('استعلام قیمت', 'erfansanat-pro');
        }

        printf(
            '<a class="esp-btn esp-btn--gold esp-inquiry-btn" href="%s">%s</a>',
            esc_url($url),
            esc_html($text)
        );
    }
}
