<?php
/**
 * Attribute buttons instead of dropdowns (Variation Swatches replacement).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\WooCommerce;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Swatches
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
        add_filter('woocommerce_dropdown_variation_attribute_options_html', [$this, 'buttons'], 20, 2);
    }

    /**
     * @param array<string, mixed> $args
     */
    public function buttons(string $html, array $args): string
    {
        if (!Options::bool('shop.swatches_enable', true) || is_admin()) {
            return $html;
        }

        $options   = isset($args['options']) && is_array($args['options']) ? $args['options'] : [];
        $attribute = (string) ($args['attribute'] ?? '');
        $product   = $args['product'] ?? null;
        $name      = (string) ($args['name'] ?? $attribute);
        $id        = (string) ($args['id'] ?? sanitize_title($attribute));
        $selected  = (string) ($args['selected'] ?? '');

        if ($options === [] || !is_object($product) || !method_exists($product, 'get_id')) {
            return $html;
        }

        if (taxonomy_exists($attribute)) {
            $terms = wc_get_product_terms((int) $product->get_id(), $attribute, ['fields' => 'all']);
            $map   = [];
            if (is_array($terms)) {
                foreach ($terms as $term) {
                    if ($term instanceof \WP_Term) {
                        $map[$term->slug] = $term->name;
                    }
                }
            }
            $labels = $map;
        } else {
            $labels = array_combine($options, $options) ?: [];
        }

        $out  = '<div class="esp-swatch" data-esp-swatch>';
        $out .= $html;
        $out .= '<div class="esp-swatch__list" role="list">';

        foreach ($options as $option) {
            $option = (string) $option;
            $label  = (string) ($labels[$option] ?? $option);
            $color  = $this->color($attribute, $option);
            $class  = 'esp-swatch__btn';
            if ($selected !== '' && $selected === $option) {
                $class .= ' is-active';
            }
            $style = $color !== '' ? ' style="--esp-swatch:' . esc_attr($color) . '"' : '';
            $out  .= sprintf(
                '<button type="button" class="%s%s" role="listitem" data-value="%s"%s><span>%s</span></button>',
                esc_attr($class),
                $color !== '' ? ' esp-swatch__btn--color' : '',
                esc_attr($option),
                $style,
                esc_html($label)
            );
        }

        $out .= '</div></div>';

        unset($name, $id);

        return $out;
    }

    private function color(string $attribute, string $option): string
    {
        if (!taxonomy_exists($attribute)) {
            return $this->hexFromName($option);
        }

        $term = get_term_by('slug', $option, $attribute);
        if ($term instanceof \WP_Term) {
            $meta = (string) get_term_meta($term->term_id, 'product_attribute_color', true);
            if ($meta === '') {
                $meta = (string) get_term_meta($term->term_id, 'color', true);
            }
            if ($meta !== '' && is_string(sanitize_hex_color($meta))) {
                return $meta;
            }
            return $this->hexFromName($term->name);
        }

        return $this->hexFromName($option);
    }

    private function hexFromName(string $name): string
    {
        $key = function_exists('mb_strtolower') ? mb_strtolower(trim($name)) : strtolower(trim($name));
        $map = [
            'سفید' => '#f5f5f5', 'white' => '#f5f5f5',
            'سیاه' => '#111111', 'black' => '#111111', 'مشکی' => '#111111',
            'طلایی' => '#c4a35a', 'gold' => '#c4a35a',
            'نقره‌ای' => '#c0c0c0', 'silver' => '#c0c0c0',
            'قرمز' => '#b42318', 'red' => '#b42318',
            'آبی' => '#1d4ed8', 'blue' => '#1d4ed8',
            'سبز' => '#15803d', 'green' => '#15803d',
            'خاکستری' => '#6b7280', 'gray' => '#6b7280', 'grey' => '#6b7280',
        ];

        return $map[$key] ?? '';
    }
}
