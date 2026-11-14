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
        add_filter('woocommerce_output_related_products_args', [$this, 'relatedArgs']);
        add_filter('woocommerce_quantity_input_args', [$this, 'quantityArgs'], 10, 2);
        add_filter('woocommerce_is_purchasable', [$this, 'purchasable'], 10, 2);
        add_filter('woocommerce_get_price_html', [$this, 'maybeHidePrice'], 10, 2);
        add_action('wp', [$this, 'catalogMode']);
    }

    public function perPage(mixed $perPage): int
    {
        unset($perPage);

        return max(1, Options::int('shop.products_per_page', 12));
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function relatedArgs(array $args): array
    {
        $args['posts_per_page'] = max(1, Options::int('shop.related_count', 4));
        $args['columns']        = min(4, (int) $args['posts_per_page']);

        return $args;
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

    public function catalogMode(): void
    {
        if (!Options::bool('shop.catalog_mode', false) || is_admin()) {
            return;
        }

        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
    }
}
