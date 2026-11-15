<?php
/**
 * Native hreflang output from hrefmeta_* keys (posts, pages, products, projects, taxonomies).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Admin\Fields;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class HreflangManager
{
    private static ?self $instance = null;

    public const POST_TYPES = ['post', 'page', 'product', 'projects'];

    public const TAXONOMIES = [
        'city',
        'project_type',
        'product_cat',
        'product_tag',
        'category',
        'post_tag',
    ];

    public const META_KEYS = [
        'en' => 'hrefmeta_en',
        'ar' => 'hrefmeta_ar',
        'fa' => 'hrefmeta_fa',
    ];

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('wp_head', [$this, 'printTags'], 3);
        add_action('add_meta_boxes', [$this, 'registerPostMetabox']);
        add_action('save_post_post', [$this, 'savePost'], 20);
        add_action('save_post_page', [$this, 'savePost'], 20);
    }

    /**
     * Alternate language URLs for the current request (switcher + head tags).
     *
     * @return array<string, string>
     */
    public function urls(): array
    {
        return $this->collectUrls();
    }

    /**
     * @return array<string, string>
     */
    public static function switcherLinks(): array
    {
        return self::instance()->collectUrls();
    }

    public function printTags(): void
    {
        if (!Options::bool('hreflang.enable', true)) {
            return;
        }

        $map = $this->collectUrls();

        if ($map === []) {
            return;
        }

        $printed = [];

        foreach ($map as $lang => $url) {
            if ($url === '' || isset($printed[$lang])) {
                continue;
            }

            printf(
                '<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
                esc_attr($lang),
                esc_url($url)
            );
            $printed[$lang] = true;
        }

        if (!Options::bool('hreflang.output_x_default', true)) {
            return;
        }

        $xDefault = Options::string('hreflang.x_default', 'fa');
        $default  = $map[$xDefault] ?? ($map['fa'] ?? '');
        if ($default !== '' && !isset($printed['x-default'])) {
            printf(
                '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
                esc_url($default)
            );
        }
    }

    /**
     * @return array<string, string>
     */
    private function collectUrls(): array
    {
        if (is_singular(self::POST_TYPES)) {
            $post = get_queried_object();
            if (!$post instanceof \WP_Post) {
                return [];
            }

            return $this->buildMap(
                (string) get_post_meta($post->ID, 'hrefmeta_en', true),
                (string) get_post_meta($post->ID, 'hrefmeta_ar', true),
                (string) get_post_meta($post->ID, 'hrefmeta_fa', true),
                get_permalink($post)
            );
        }

        if (is_category() || is_tag() || is_tax(self::TAXONOMIES)) {
            $term = get_queried_object();
            if (!$term instanceof \WP_Term) {
                return [];
            }

            if (!in_array($term->taxonomy, self::TAXONOMIES, true)) {
                return [];
            }

            $link = get_term_link($term);
            $self = is_wp_error($link) ? '' : (string) $link;

            return $this->buildMap(
                (string) get_term_meta($term->term_id, 'hrefmeta_en', true),
                (string) get_term_meta($term->term_id, 'hrefmeta_ar', true),
                (string) get_term_meta($term->term_id, 'hrefmeta_fa', true),
                $self
            );
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function buildMap(string $en, string $ar, string $fa, string $current): array
    {
        $current = $this->normalizeUrl($current);
        $en      = $this->normalizeUrl($en);
        $ar      = $this->normalizeUrl($ar);
        $fa      = $this->normalizeUrl($fa);

        if ($fa === '' && Options::bool('hreflang.self_reference', true)) {
            $fa = $current;
        }

        $map = [];

        if ($fa !== '') {
            $map['fa'] = $fa;
        }
        if ($en !== '') {
            $map['en'] = $en;
        }
        if ($ar !== '') {
            $map['ar'] = $ar;
        }

        return $map;
    }

    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '//')) {
            $url = (is_ssl() ? 'https:' : 'http:') . $url;
        } elseif (!preg_match('#^https?://#i', $url)) {
            $url = home_url($url);
        }

        return esc_url_raw($url);
    }

    public function registerPostMetabox(): void
    {
        foreach (['post', 'page'] as $type) {
            add_meta_box(
                'esp_hreflang',
                __('زبان‌های جایگزین (Hreflang)', 'erfansanat-pro'),
                [$this, 'renderPostMetabox'],
                $type,
                'normal',
                'default'
            );
        }
    }

    public function renderPostMetabox(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();
        echo '<div class="esp-metabox" dir="rtl">';
        Fields::openGrid(3);
        Fields::url(
            'hrefmeta_fa',
            __('آدرس فارسی (fa)', 'erfansanat-pro'),
            (string) get_post_meta($post->ID, 'hrefmeta_fa', true),
            ['placeholder' => 'https://erfansanat.com/...']
        );
        Fields::url(
            'hrefmeta_en',
            __('آدرس انگلیسی (en)', 'erfansanat-pro'),
            (string) get_post_meta($post->ID, 'hrefmeta_en', true),
            ['placeholder' => 'https://erfansanat.com/en/...']
        );
        Fields::url(
            'hrefmeta_ar',
            __('آدرس عربی (ar)', 'erfansanat-pro'),
            (string) get_post_meta($post->ID, 'hrefmeta_ar', true),
            ['placeholder' => 'https://erfansanat.com/ar/...']
        );
        Fields::closeGrid();
        echo '</div>';
    }

    public function savePost(int $post_id): void
    {
        if (!Meta::canSavePost($post_id)) {
            return;
        }

        Meta::saveHreflang($post_id, 'post');
    }
}
