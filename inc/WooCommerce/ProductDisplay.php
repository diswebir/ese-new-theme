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
        add_action('wp', [$this, 'reshapeSingle']);
        add_action('woocommerce_single_product_summary', [$this, 'subtitle'], 6);
        add_action('woocommerce_single_product_summary', [$this, 'beforeSalePrice'], 11);
        add_action('woocommerce_single_product_summary', [$this, 'ids'], 25);
        add_action('woocommerce_single_product_summary', [$this, 'catalogButton'], 35);
        add_action('woocommerce_single_product_summary', [$this, 'share'], 45);
        add_action('woocommerce_single_product_summary', [$this, 'notes'], 36);
        add_action('woocommerce_after_single_product_summary', [$this, 'tabs'], 8);
        add_action('woocommerce_after_single_product_summary', [$this, 'relatedProjects'], 22);
        add_action('wp_footer', [$this, 'stickyCart']);
        add_action('woocommerce_before_add_to_cart_form', [$this, 'cartAnchorOpen']);
        add_action('woocommerce_after_add_to_cart_form', [$this, 'cartAnchorClose']);
        add_filter('woocommerce_product_get_gallery_image_ids', [$this, 'mergeGallery'], 10, 2);
    }

    public function cartAnchorOpen(): void
    {
        echo '<div id="esp-product-cart">';
    }

    public function cartAnchorClose(): void
    {
        echo '</div>';
    }

    public function reshapeSingle(): void
    {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
    }

    public static function isSale(mixed $product, int $id = 0): bool
    {
        if (is_object($product) && method_exists($product, 'is_on_sale') && $product->is_on_sale()) {
            return true;
        }

        $pid = $id;
        if ($pid <= 0 && is_object($product) && method_exists($product, 'get_id')) {
            $pid = (int) $product->get_id();
        }

        return $pid > 0 && (string) Meta::get($pid, 'true_sale') === 'true';
    }

    public static function renderGallery(\WC_Product $product): void
    {
        $ids = [];
        $main = (int) $product->get_image_id();
        if ($main > 0) {
            $ids[] = $main;
        }
        foreach ($product->get_gallery_image_ids() as $gid) {
            $ids[] = (int) $gid;
        }
        $ids = array_values(array_unique(array_filter($ids)));

        $pos    = Options::string('shop.thumbs_position', 'bottom');
        $zoom   = Options::bool('shop.gallery_zoom', true);
        $light  = Options::bool('shop.gallery_lightbox', true);
        $slider = Options::bool('shop.gallery_slider', true);

        echo '<div class="esp-pgallery esp-pgallery--' . esc_attr($pos) . '" data-esp-pgallery';
        echo ' data-zoom="' . ($zoom ? '1' : '0') . '"';
        echo ' data-lightbox="' . ($light ? '1' : '0') . '"';
        echo ' data-slider="' . ($slider ? '1' : '0') . '">';

        if (self::isSale($product) && Options::bool('shop.sale_badge', true)) {
            $text = Options::string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'));
            echo '<span class="onsale">' . esc_html($text !== '' ? $text : __('فروش ویژه', 'erfansanat-pro')) . '</span>';
        }

        echo '<div class="esp-pgallery__stage">';
        if ($ids === []) {
            echo '<div class="esp-pgallery__empty">' . esc_html__('بدون تصویر', 'erfansanat-pro') . '</div>';
        } else {
            foreach ($ids as $i => $imgId) {
                $full = wp_get_attachment_image_url($imgId, 'full');
                $img  = wp_get_attachment_image($imgId, 'esp-product-gallery', false, [
                    'class'    => $i === 0 ? 'is-active' : '',
                    'loading'  => $i === 0 ? 'eager' : 'lazy',
                    'data-full'=> is_string($full) ? $full : '',
                ]);
                $class = 'esp-pgallery__slide' . ($i === 0 ? ' is-active' : '');
                if ($light && is_string($full) && $full !== '') {
                    echo '<a class="' . esc_attr($class) . '" href="' . esc_url($full) . '" data-esp-lightbox>';
                    echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo '</a>';
                } else {
                    echo '<div class="' . esc_attr($class) . '">';
                    echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo '</div>';
                }
            }
            if ($slider && count($ids) > 1) {
                echo '<button type="button" class="esp-pgallery__nav esp-pgallery__nav--prev" data-esp-pgallery-prev aria-label="' . esc_attr__('قبلی', 'erfansanat-pro') . '">‹</button>';
                echo '<button type="button" class="esp-pgallery__nav esp-pgallery__nav--next" data-esp-pgallery-next aria-label="' . esc_attr__('بعدی', 'erfansanat-pro') . '">›</button>';
            }
        }
        echo '</div>';

        if (count($ids) > 1) {
            echo '<div class="esp-pgallery__thumbs" role="list">';
            foreach ($ids as $i => $imgId) {
                echo '<button type="button" class="esp-pgallery__thumb' . ($i === 0 ? ' is-active' : '') . '" data-esp-thumb="' . esc_attr((string) $i) . '">';
                echo wp_get_attachment_image($imgId, 'esp-admin-thumb');
                echo '</button>';
            }
            echo '</div>';
        }

        echo '</div>';
    }

    public function beforeSalePrice(): void
    {
        if (!is_product() || Options::bool('shop.catalog_mode', false)) {
            return;
        }

        $id = get_the_ID();
        if (!is_int($id) || $id <= 0) {
            return;
        }

        $before = (string) Meta::get($id, 'before-sale-c');
        if ($before === '') {
            return;
        }

        echo '<p class="esp-price-before"><span>' . esc_html__('قیمت قبل', 'erfansanat-pro') . '</span> <s>' . esc_html($before) . '</s></p>';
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

        $content = get_post_field('post_content', $id);
        if (is_string($content) && trim($content) !== '') {
            $panels[] = [
                'id'    => 'desc',
                'label' => __('توضیحات', 'erfansanat-pro'),
                'html'  => '<div class="esp-entry__content">' . wp_kses_post(wpautop(do_shortcode($content))) . '</div>',
            ];
        }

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

        $want = Options::string('shop.tabs_default', 'description');
        $map  = [
            'description' => 'desc',
            'specs'       => 'specs',
            'faq'         => 'faq',
            'usage'       => 'usage',
        ];
        $activeId = $map[$want] ?? 'desc';
        $active   = 0;
        foreach ($panels as $i => $panel) {
            if ($panel['id'] === $activeId) {
                $active = $i;
                break;
            }
        }

        echo '<div class="esp-tabs" data-esp-tabs>';
        echo '<div class="esp-tabs__nav" role="tablist">';
        foreach ($panels as $i => $panel) {
            printf(
                '<button type="button" class="esp-tabs__btn%s" role="tab" aria-selected="%s" data-tab="%s">%s</button>',
                $i === $active ? ' is-active' : '',
                $i === $active ? 'true' : 'false',
                esc_attr($panel['id']),
                esc_html($panel['label'])
            );
        }
        echo '</div>';
        foreach ($panels as $i => $panel) {
            printf(
                '<div class="esp-tabs__panel%s" data-tab-panel="%s"%s>%s</div>',
                $i === $active ? ' is-active' : '',
                esc_attr($panel['id']),
                $i === $active ? '' : ' hidden',
                $panel['html'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html/wp_kses_post above.
            );
        }
        echo '</div>';
    }

    public function notes(): void
    {
        if (!is_product()) {
            return;
        }

        global $product;
        if (Options::bool('shop.show_stock', false) && is_object($product) && method_exists($product, 'is_in_stock')) {
            if ($product->is_in_stock()) {
                echo '<p class="esp-stock esp-stock--in">' . esc_html__('موجود', 'erfansanat-pro') . '</p>';
            } else {
                $sold = Options::string('shop.sold_out_text', __('ناموجود', 'erfansanat-pro'));
                echo '<p class="esp-stock esp-stock--out">' . esc_html($sold !== '' ? $sold : __('ناموجود', 'erfansanat-pro')) . '</p>';
            }
        }

        $warranty = Options::string('shop.warranty_text');
        if ($warranty !== '') {
            echo '<p class="esp-product-note">' . esc_html($warranty) . '</p>';
        }

        $ship = Options::string('shop.shipping_note');
        if ($ship !== '') {
            echo '<p class="esp-product-note">' . esc_html($ship) . '</p>';
        }

        $tax = Options::string('shop.tax_note');
        if ($tax !== '') {
            echo '<p class="esp-product-note">' . esc_html($tax) . '</p>';
        }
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
        $ids = array_slice($ids, 0, max(1, Options::int('shop.related_projects_count', 4)));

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
        echo '<a class="esp-btn esp-btn--primary" href="#esp-product-cart">' . esc_html__('افزودن به سبد', 'erfansanat-pro') . '</a>';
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
