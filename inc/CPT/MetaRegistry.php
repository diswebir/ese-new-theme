<?php
/**
 * register_post_meta / register_term_meta for every JetEngine-compatible key.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\CPT;

defined('ABSPATH') || exit;

final class MetaRegistry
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
        add_action('init', [$this, 'register'], 11);
    }

    public function register(): void
    {
        foreach (['gs1_id', 'national_code', 'hs_id', 'isic_id', 'cpc_id', 'product_id', 'zireonvan', 'english_titl', 'before-sale-c'] as $key) {
            $this->stringMeta('product', $key);
        }

        $this->stringMeta('product', 'true_sale', static function (mixed $value): string {
            $raw = is_scalar($value) ? (string) $value : 'false';

            return in_array($raw, ['true', '1', 'yes', 'on'], true) ? 'true' : 'false';
        });
        $this->stringMeta('product', 'galerry_produ');
        $this->urlMeta('product', 'product-catalog-file');
        $this->idArrayMeta('product', 'project-ids');
        $this->idArrayMeta('product', 'usage_countr');

        foreach (['product-feature', 'product-feature2_copy', 'usage_product', 'faq'] as $key) {
            $this->repeaterMeta('product', $key);
        }

        $this->sharedMeta('product');

        foreach (['second-image', 'three-image', 'foure-image', 'five-image', 'six-image'] as $key) {
            $this->intMeta('projects', $key);
        }
        $this->stringMeta('projects', 'finish-pro-time');
        $this->idArrayMeta('projects', 'mortabet_mahsole_2');
        $this->sharedMeta('projects');

        foreach (['post', 'page'] as $type) {
            $this->sharedMeta($type);
        }

        foreach (['product_cat', 'product_tag', 'project_type', 'city', 'category', 'post_tag'] as $tax) {
            $this->urlTerm($tax, 'hrefmeta_fa');
            $this->urlTerm($tax, 'hrefmeta_en');
            $this->urlTerm($tax, 'hrefmeta_ar');
            $this->intTerm($tax, 'number-viewc');
            $this->intTerm($tax, 'number2-viewc');
        }

        $this->intTerm('product_cat', 'thumbnail');
        $this->repeaterTerm('product_cat', 'faq');
    }

    private function sharedMeta(string $type): void
    {
        $this->urlMeta($type, 'hrefmeta_fa');
        $this->urlMeta($type, 'hrefmeta_en');
        $this->urlMeta($type, 'hrefmeta_ar');
        $this->intMeta($type, 'number-viewc');
        $this->intMeta($type, 'number2-viewc');
    }

    private function stringMeta(string $type, string $key, ?callable $sanitize = null): void
    {
        register_post_meta($type, $key, [
            'single'            => true,
            'type'              => 'string',
            'show_in_rest'      => true,
            'sanitize_callback' => $sanitize ?? 'sanitize_text_field',
            'auth_callback'     => [$this, 'canEditPost'],
        ]);
    }

    private function urlMeta(string $type, string $key): void
    {
        register_post_meta($type, $key, [
            'single'            => true,
            'type'              => 'string',
            'show_in_rest'      => true,
            'sanitize_callback' => static function (mixed $value): string {
                return esc_url_raw(trim(is_scalar($value) ? (string) $value : ''));
            },
            'auth_callback'     => [$this, 'canEditPost'],
        ]);
    }

    private function intMeta(string $type, string $key): void
    {
        register_post_meta($type, $key, [
            'single'            => true,
            'type'              => 'integer',
            'show_in_rest'      => true,
            'sanitize_callback' => 'absint',
            'auth_callback'     => [$this, 'canEditPost'],
        ]);
    }

    private function idArrayMeta(string $type, string $key): void
    {
        register_post_meta($type, $key, [
            'single'            => true,
            'type'              => 'array',
            'show_in_rest'      => [
                'schema' => [
                    'type'  => 'array',
                    'items' => ['type' => 'integer'],
                ],
            ],
            'sanitize_callback' => static function (mixed $value): array {
                if (!is_array($value)) {
                    return [];
                }
                $ids = array_map('absint', $value);

                return array_values(array_filter($ids));
            },
            'auth_callback'     => [$this, 'canEditPost'],
        ]);
    }

    private function repeaterMeta(string $type, string $key): void
    {
        register_post_meta($type, $key, [
            'single'        => true,
            'type'          => 'array',
            'show_in_rest'  => false,
            'auth_callback' => [$this, 'canEditPost'],
        ]);
    }

    private function urlTerm(string $taxonomy, string $key): void
    {
        register_term_meta($taxonomy, $key, [
            'single'            => true,
            'type'              => 'string',
            'show_in_rest'      => true,
            'sanitize_callback' => static function (mixed $value): string {
                return esc_url_raw(trim(is_scalar($value) ? (string) $value : ''));
            },
            'auth_callback'     => [$this, 'canEditTerm'],
        ]);
    }

    private function intTerm(string $taxonomy, string $key): void
    {
        register_term_meta($taxonomy, $key, [
            'single'            => true,
            'type'              => 'integer',
            'show_in_rest'      => true,
            'sanitize_callback' => 'absint',
            'auth_callback'     => [$this, 'canEditTerm'],
        ]);
    }

    private function repeaterTerm(string $taxonomy, string $key): void
    {
        register_term_meta($taxonomy, $key, [
            'single'        => true,
            'type'          => 'array',
            'show_in_rest'  => false,
            'auth_callback' => [$this, 'canEditTerm'],
        ]);
    }

    public function canEditPost(bool $allowed, string $meta_key, int $object_id): bool
    {
        unset($allowed, $meta_key);

        if ($object_id <= 0) {
            return current_user_can('edit_posts');
        }

        return current_user_can('edit_post', $object_id);
    }

    public function canEditTerm(bool $allowed, string $meta_key, int $object_id): bool
    {
        unset($allowed, $meta_key);

        if ($object_id <= 0) {
            return current_user_can('manage_categories');
        }

        return current_user_can('edit_term', $object_id);
    }
}
