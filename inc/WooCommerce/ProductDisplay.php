<?php
/**
 * Single-product extras driven by shop.* options and native meta keys.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\WooCommerce;

use ErfanSanatPro\Core\Front;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class ProductDisplay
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
        add_action('woocommerce_single_product_summary', [$this, 'subtitle'], 6);
        add_action('woocommerce_single_product_summary', [$this, 'ids'], 25);
        add_action('woocommerce_single_product_summary', [$this, 'catalogButton'], 35);
        add_action('woocommerce_single_product_summary', [$this, 'share'], 45);
        add_action('woocommerce_after_single_product_summary', [$this, 'tabs'], 8);
        add_action('woocommerce_after_single_product_summary', [$this, 'relatedProjects'], 22);
        add_action('wp_footer', [$this, 'stickyCart']);
        add_filter('woocommerce_product_get_gallery_image_ids', [$this, 'mergeGallery'], 10, 2);
    }

    public function subtitle(): void
    {
        if (!is_product()) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        if (Options::bool('shop.show_english_title', true)) {
            $en = (string) Meta::get($id, 'english_titl');
            if ($en !== '') {
                echo '<p class="esp-product__en">' . esc_html($en) . '</p>';
            }
        }

        if (Options::bool('shop.show_subtitle', true)) {
            $sub = (string) Meta::get($id, 'zireonvan');
            if ($sub !== '') {
                echo '<p class="esp-product__sub">' . esc_html($sub) . '</p>';
            }
        }
    }

    public function ids(): void
    {
        if (!is_product() || !Options::bool('shop.show_ids', true)) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        $rows = [
            'gs1_id'        => __('GS1', 'erfansanat-pro'),
            'national_code' => __('شناسه ملی', 'erfansanat-pro'),
            'hs_id'         => __('HS', 'erfansanat-pro'),
            'isic_id'       => __('ISIC', 'erfansanat-pro'),
            'cpc_id'        => __('CPC', 'erfansanat-pro'),
            'product_id'    => __('شناسه محصول', 'erfansanat-pro'),
        ];

        $out = '';
        foreach ($rows as $key => $label) {
            $val = (string) Meta::get($id, $key);
            if ($val === '') {
                continue;
            }
            $out .= '<li><span>' . esc_html($label) . '</span><strong>' . esc_html($val) . '</strong></li>';
        }

        if ($out === '') {
            return;
        }

        echo '<ul class="esp-product__ids">' . $out . '</ul>';
    }

    public function catalogButton(): void
    {
        if (!is_product() || !Options::bool('shop.show_catalog_btn', true)) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        $url = (string) Meta::get($id, 'product-catalog-file');
        if ($url === '') {
            return;
        }

        printf(
            '<a class="esp-btn esp-btn--ghost" href="%s" target="_blank" rel="noopener">%s</a>',
            esc_url($url),
            esc_html__('دانلود کاتالوگ', 'erfansanat-pro')
        );
    }

    public function share(): void
    {
        if (!is_product() || !Options::bool('shop.show_share', true)) {
            return;
        }

        Front::share((string) get_permalink(), get_the_title());
    }

    public function tabs(): void
    {
        if (!is_product()) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        $panels = [];

        if (Options::bool('shop.show_features', true)) {
            $features = Meta::getRepeater($id, 'product-feature');
            if ($features !== []) {
                $html = '<ul class="esp-feature-list">';
                foreach ($features as $row) {
                    $text = (string) ($row['add-new-feature'] ?? '');
                    if ($text === '') {
                        continue;
                    }
                    $html .= '<li>' . esc_html($text) . '</li>';
                }
                $html .= '</ul>';
                $panels[] = ['id' => 'features', 'label' => __('ویژگی‌ها', 'erfansanat-pro'), 'html' => $html];
            }
        }

        if (Options::bool('shop.show_specs', true)) {
            $specs = Meta::getRepeater($id, 'product-feature2_copy');
            if ($specs !== []) {
                $html = '<table class="esp-specs"><tbody>';
                foreach ($specs as $row) {
                    $k = (string) ($row['add-new-feature'] ?? '');
                    $v = (string) ($row['vaule_of_variable'] ?? '');
                    if ($k === '' && $v === '') {
                        continue;
                    }
                    $html .= '<tr><th>' . esc_html($k) . '</th><td>' . esc_html($v) . '</td></tr>';
                }
                $html .= '</tbody></table>';
                $panels[] = ['id' => 'specs', 'label' => __('مشخصات فنی', 'erfansanat-pro'), 'html' => $html];
            }
        }

        if (Options::bool('shop.show_usage', true)) {
            $usage = Meta::getRepeater($id, 'usage_product');
            $terms = Meta::toIdArray(Meta::get($id, 'usage_countr', 'post', []));
            $html  = '';
            if ($terms !== []) {
                $html .= '<ul class="esp-tags">';
                foreach ($terms as $termId) {
                    $term = get_term($termId, 'project_type');
                    if (!$term instanceof \WP_Term) {
                        continue;
                    }
                    $link = get_term_link($term);
                    $href = is_wp_error($link) ? '' : (string) $link;
                    $html .= '<li><a href="' . esc_url($href) . '">' . esc_html($term->name) . '</a></li>';
                }
                $html .= '</ul>';
            }
            if ($usage !== []) {
                $html .= '<ul class="esp-feature-list">';
                foreach ($usage as $row) {
                    $text = (string) ($row['add-new-usage'] ?? '');
                    if ($text === '') {
                        continue;
                    }
                    $html .= '<li>' . esc_html($text) . '</li>';
                }
                $html .= '</ul>';
            }
            if ($html !== '') {
                $panels[] = ['id' => 'usage', 'label' => __('موارد مصرف', 'erfansanat-pro'), 'html' => $html];
            }
        }

        if (Options::bool('shop.show_faq', true)) {
            $faq = Meta::getRepeater($id, 'faq');
            if ($faq !== []) {
                $html = '<div class="esp-faq" data-esp-faq>';
                foreach ($faq as $row) {
                    $q = (string) ($row['name_question'] ?? '');
                    $a = (string) ($row['answer_question'] ?? '');
                    if ($q === '') {
                        continue;
                    }
                    $html .= '<details><summary>' . esc_html($q) . '</summary><div>' . wp_kses_post(wpautop($a)) . '</div></details>';
                }
                $html .= '</div>';
                $panels[] = ['id' => 'faq', 'label' => __('سؤالات متداول', 'erfansanat-pro'), 'html' => $html];
            }
        }

        if ($panels === []) {
            return;
        }

        echo '<div class="esp-tabs" data-esp-tabs>';
        echo '<div class="esp-tabs__nav" role="tablist">';
        foreach ($panels as $i => $panel) {
            printf(
                '<button type="button" class="esp-tabs__btn%s" role="tab" aria-selected="%s" data-tab="%s">%s</button>',
                $i === 0 ? ' is-active' : '',
                $i === 0 ? 'true' : 'false',
                esc_attr($panel['id']),
                esc_html($panel['label'])
            );
        }
        echo '</div>';
        foreach ($panels as $i => $panel) {
            printf(
                '<div class="esp-tabs__panel%s" data-tab-panel="%s"%s>%s</div>',
                $i === 0 ? ' is-active' : '',
                esc_attr($panel['id']),
                $i === 0 ? '' : ' hidden',
                $panel['html'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html/wp_kses_post above.
            );
        }
        echo '</div>';
    }

    public function relatedProjects(): void
    {
        if (!is_product() || !Options::bool('shop.show_related_projects', true)) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        $ids = Meta::toIdArray(Meta::get($id, 'project-ids', 'post', []));
        if ($ids === []) {
            return;
        }

        echo '<section class="esp-related-projects">';
        echo '<h2>' . esc_html__('پروژه‌های مرتبط', 'erfansanat-pro') . '</h2>';
        echo '<div class="esp-cards esp-cards--3">';
        foreach ($ids as $projectId) {
            $post = get_post($projectId);
            if (!$post instanceof \WP_Post || $post->post_status !== 'publish') {
                continue;
            }
            get_template_part('template-parts/card', 'project', ['id' => $projectId]);
        }
        echo '</div></section>';
    }

    public function stickyCart(): void
    {
        if (!is_product() || !Options::bool('shop.sticky_cart', true) || Options::bool('shop.catalog_mode', false)) {
            return;
        }

        global $product;
        if (!is_object($product) || !method_exists($product, 'get_name')) {
            return;
        }

        echo '<div class="esp-sticky-cart" data-esp-sticky-cart>';
        echo '<div class="esp-container esp-sticky-cart__inner">';
        echo '<strong>' . esc_html($product->get_name()) . '</strong>';
        if (method_exists($product, 'get_price_html')) {
            echo '<span class="esp-sticky-cart__price">' . wp_kses_post($product->get_price_html()) . '</span>';
        }
        echo '<a class="esp-btn esp-btn--gold" href="#product-' . esc_attr((string) get_the_ID()) . '">' . esc_html__('افزودن به سبد', 'erfansanat-pro') . '</a>';
        echo '</div></div>';
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, int>
     */
    public function mergeGallery(array $ids, mixed $product): array
    {
        if (!is_object($product) || !method_exists($product, 'get_id')) {
            return $ids;
        }

        $extra = Meta::toIdArray(get_post_meta((int) $product->get_id(), 'galerry_produ', true));

        return array_values(array_unique(array_merge($ids, $extra)));
    }
}
