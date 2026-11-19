<?php
/**
 * Opt-in storefront extras. Default off — no pixel drift vs static-mirror.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;
use ErfanSanatPro\WooCommerce\AccountUi;
use ErfanSanatPro\WooCommerce\Commerce;

defined('ABSPATH') || exit;

final class Ux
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
        add_action('wp_footer', [$this, 'overlays'], 16);
        add_action('wp_ajax_esp_quick_view', [$this, 'quickView']);
        add_action('wp_ajax_nopriv_esp_quick_view', [$this, 'quickView']);
        add_action('wp_ajax_esp_filter_archive', [$this, 'filterArchive']);
        add_action('wp_ajax_nopriv_esp_filter_archive', [$this, 'filterArchive']);
        add_action('wp_ajax_esp_compare_cards', [$this, 'compareCards']);
        add_action('wp_ajax_nopriv_esp_compare_cards', [$this, 'compareCards']);
        add_action('wp_ajax_esp_contact', [$this, 'contact']);
        add_action('wp_ajax_nopriv_esp_contact', [$this, 'contact']);
        add_action('wp_ajax_esp_quote', [$this, 'quote']);
        add_action('wp_ajax_nopriv_esp_quote', [$this, 'quote']);
        add_action('wp_ajax_esp_recruit', [$this, 'recruit']);
        add_action('wp_ajax_nopriv_esp_recruit', [$this, 'recruit']);
        add_action('wp_ajax_esp_add_to_cart', [$this, 'addToCart']);
        add_action('wp_ajax_nopriv_esp_add_to_cart', [$this, 'addToCart']);
        add_action('wp_ajax_esp_review', [$this, 'review']);
        add_action('wp_ajax_nopriv_esp_review', [$this, 'review']);
    }

    public function overlays(): void
    {
        if (is_admin()) {
            return;
        }

        $this->floatHours();
        $this->quickViewShell();
        $this->compareTray();
    }

    public static function useLiveShop(): bool
    {
        if (!function_exists('is_woocommerce') || !(is_shop() || is_product_taxonomy())) {
            return false;
        }

        return Options::bool('shop.chip_filters', false)
            || in_array(self::cardStyle('shop'), ['compact', 'editorial'], true);
    }

    public static function useLiveProjects(): bool
    {
        if (!(is_post_type_archive('projects') || is_tax(['project_type', 'city']))) {
            return false;
        }

        return Options::bool('projects.chip_filters', false)
            || in_array(self::cardStyle('projects'), ['compact', 'editorial'], true);
    }

    public static function useLiveBlog(): bool
    {
        return Options::bool('blog.live_archive', false)
            && (is_home() || is_category() || is_tag() || is_date());
    }

    public static function cardStyle(string $group = 'shop'): string
    {
        $path  = $group === 'projects' ? 'projects.card_style' : 'shop.card_style';
        $style = Options::string($path, 'light');

        return in_array($style, ['light', 'compact', 'editorial'], true) ? $style : 'light';
    }

    public static function printShopArchive(): void
    {
        $terms = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        ]);
        if (!is_array($terms)) {
            $terms = [];
        }

        $current = 0;
        if (is_tax('product_cat')) {
            $obj = get_queried_object();
            if ($obj instanceof \WP_Term) {
                $current = (int) $obj->term_id;
            }
        }

        $title = woocommerce_page_title(false) ?: __('فروشگاه', 'erfansanat-pro');
        $lede  = '';
        $badge = __('فروشگاه', 'erfansanat-pro');
        $crumbs = [];
        $shopUrl = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
        if (is_tax('product_cat')) {
            $obj = get_queried_object();
            $crumbs[] = ['href' => $shopUrl, 'label' => __('فروشگاه محصولات', 'erfansanat-pro')];
            if ($obj instanceof \WP_Term) {
                $lede = wp_strip_all_tags((string) term_description($obj));
                $badge = $obj->name;
                $crumbs[] = ['href' => '', 'label' => $obj->name];
            }
        } else {
            $crumbs[] = ['href' => '', 'label' => $title];
        }

        echo '<main id="primary" class="relative bg-[#f6f8f7] pb-16" data-esp-live-archive="shop" data-esp-archive-url="' . esc_url($shopUrl) . '">';
        Singular::hero($title, $lede, $badge, $crumbs);
        echo '<div class="mx-auto max-w-[1300px] px-5 py-8 lg:px-8 lg:py-10">';
        self::printChips('product_cat', $terms, $current, __('همه محصولات', 'erfansanat-pro'));
        echo '<div class="esp-cards esp-cards--' . esc_attr((string) max(2, min(5, Options::int('shop.columns', 4)))) . '" data-esp-live-grid>';
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                get_template_part('template-parts/card', 'product');
            }
        } else {
            self::emptyCta(
                Options::string('shop.empty_text', __('محصولی در این دسته پیدا نشد.', 'erfansanat-pro')),
                function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/'),
                __('بازگشت به فروشگاه', 'erfansanat-pro')
            );
        }
        echo '</div>';
        if (Options::bool('shop.sidebar', false)) {
            get_sidebar();
        }
        the_posts_pagination();
        echo '</div></main>';
    }

    public static function printProjectsArchive(): void
    {
        $types = get_terms(['taxonomy' => 'project_type', 'hide_empty' => true]);
        $cities = get_terms(['taxonomy' => 'city', 'hide_empty' => true]);
        if (!is_array($types)) {
            $types = [];
        }
        if (!is_array($cities)) {
            $cities = [];
        }

        $currentType = absint($_GET['project_type'] ?? 0);
        $currentCity = absint($_GET['city'] ?? 0);
        $searchQ     = sanitize_text_field((string) wp_unslash($_GET['q'] ?? ''));
        if (is_tax('project_type')) {
            $obj = get_queried_object();
            if ($obj instanceof \WP_Term) {
                $currentType = (int) $obj->term_id;
            }
        }
        if (is_tax('city')) {
            $obj = get_queried_object();
            if ($obj instanceof \WP_Term) {
                $currentCity = (int) $obj->term_id;
            }
        }

        $title = Options::string('projects.hero_title', __('پروژه‌های اجراشده', 'erfansanat-pro'));
        if (is_tax()) {
            $title = single_term_title('', false) ?: $title;
        }

        $lede  = '';
        $badge = __('پروژه‌ها', 'erfansanat-pro');
        $crumbs = [
            ['href' => (string) (get_post_type_archive_link('projects') ?: home_url('/projects/')), 'label' => __('پروژه‌ها', 'erfansanat-pro')],
        ];
        if (is_tax()) {
            $obj = get_queried_object();
            if ($obj instanceof \WP_Term) {
                $lede  = wp_strip_all_tags((string) term_description($obj));
                $badge = $obj->name;
                $crumbs[] = ['href' => '', 'label' => $obj->name];
            }
        } else {
            $crumbs[0]['href'] = '';
        }

        $archiveUrl = (string) (get_post_type_archive_link('projects') ?: home_url('/projects/'));
        echo '<main id="primary" class="relative bg-[#f6f8f7] pb-16" data-esp-live-archive="projects" data-esp-archive-url="' . esc_url($archiveUrl) . '">';
        Singular::hero($title, $lede, $badge, $crumbs);
        echo '<div class="mx-auto max-w-[1300px] px-5 py-8 lg:px-8 lg:py-10">';
        $showFilters = Options::bool('projects.show_filters', true);
        if ($showFilters && Options::bool('projects.filter_search', true)) {
            echo '<form class="esp-archive-search" method="get" action="' . esc_url($archiveUrl) . '" data-esp-archive-search>';
            echo '<label class="screen-reader-text" for="esp-projects-q">' . esc_html__('جستجوی پروژه', 'erfansanat-pro') . '</label>';
            echo '<input id="esp-projects-q" type="search" name="q" value="' . esc_attr($searchQ) . '" placeholder="' . esc_attr__('جستجوی نام پروژه…', 'erfansanat-pro') . '" />';
            echo '<button type="submit">' . esc_html__('جستجو', 'erfansanat-pro') . '</button></form>';
        }
        if ($showFilters && Options::bool('projects.filter_type', true) && $types !== []) {
            $keep = [];
            if ($currentCity > 0) {
                $keep['city'] = $currentCity;
            }
            if ($searchQ !== '') {
                $keep['q'] = $searchQ;
            }
            self::printChips('project_type', $types, $currentType, __('همه انواع', 'erfansanat-pro'), $keep);
        }
        if ($showFilters && Options::bool('projects.filter_city', true) && $cities !== []) {
            $keep = [];
            if ($currentType > 0) {
                $keep['project_type'] = $currentType;
            }
            if ($searchQ !== '') {
                $keep['q'] = $searchQ;
            }
            self::printChips('city', $cities, $currentCity, __('همه شهرها', 'erfansanat-pro'), $keep);
        }
        $layout = Options::string('projects.archive_layout', 'grid');
        $cols   = $layout === 'list' ? 'list' : (string) max(2, min(4, Options::int('projects.columns', 3)));
        echo '<div class="esp-cards esp-cards--' . esc_attr($cols) . '" data-esp-live-grid>';
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                get_template_part('template-parts/card', 'project');
            }
        } else {
            self::emptyCta(
                Options::string('projects.empty_text', __('پروژه‌ای با این فیلتر پیدا نشد.', 'erfansanat-pro')),
                get_post_type_archive_link('projects') ?: home_url('/'),
                __('همه پروژه‌ها', 'erfansanat-pro')
            );
        }
        echo '</div>';
        the_posts_pagination();
        echo '</div></main>';
    }

    public static function printBlogArchive(): void
    {
        $layout  = Options::string('blog.layout', 'grid');
        $sidebar = Options::bool('blog.sidebar', true);
        $cols    = max(2, min(4, Options::int('blog.columns', 3)));
        $title   = __('وبلاگ', 'erfansanat-pro');
        $pageId  = (int) get_option('page_for_posts');
        if ($pageId > 0) {
            $pageTitle = get_the_title($pageId);
            if (is_string($pageTitle) && $pageTitle !== '') {
                $title = $pageTitle;
            }
        }
        if (is_category() || is_tag() || is_date()) {
            $title = get_the_archive_title();
        }

        $lede  = '';
        $badge = __('وبلاگ', 'erfansanat-pro');
        $crumbs = [];
        $blogUrl = $pageId > 0 ? (string) get_permalink($pageId) : home_url('/blog/');
        if (is_category() || is_tag() || is_date()) {
            $crumbs[] = ['href' => $blogUrl, 'label' => __('وبلاگ', 'erfansanat-pro')];
            $crumbs[] = ['href' => '', 'label' => wp_strip_all_tags($title)];
            $obj = get_queried_object();
            if ($obj instanceof \WP_Term) {
                $lede  = wp_strip_all_tags((string) term_description($obj));
                $badge = $obj->name;
            }
        } else {
            $crumbs[] = ['href' => '', 'label' => wp_strip_all_tags($title)];
        }

        echo '<main id="primary" class="relative min-h-screen bg-[#f8faf9]" data-esp-live-archive="blog">';
        Singular::hero(wp_strip_all_tags($title), $lede, $badge, $crumbs);
        echo '<div class="mx-auto max-w-[1300px] px-5 py-8 lg:px-8 lg:py-10' . ($sidebar ? ' esp-archive--split' : '') . '">';
        $grid = $layout === 'list' ? 'esp-cards--list' : 'esp-cards--' . $cols;
        echo '<div class="esp-cards ' . esc_attr($grid) . '" data-esp-live-grid>';
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                get_template_part('template-parts/card', 'post');
            }
        } else {
            self::emptyCta(
                Options::string('blog.empty_text', __('مقاله‌ای منتشر نشده است.', 'erfansanat-pro')),
                home_url('/'),
                __('بازگشت به خانه', 'erfansanat-pro')
            );
        }
        echo '</div>';
        if ($sidebar) {
            get_sidebar();
        }
        the_posts_pagination();
        echo '</div></main>';
    }

    /**
     * @param array<int, \WP_Term|mixed> $terms
     * @param array<string, int|string>  $extraQuery
     */
    private static function printChips(string $taxonomy, array $terms, int $current, string $allLabel, array $extraQuery = []): void
    {
        $allUrl = match ($taxonomy) {
            'product_cat'  => function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/'),
            default        => get_post_type_archive_link('projects') ?: home_url('/'),
        };
        $clean = [];
        foreach ($extraQuery as $key => $value) {
            if ($value === '' || $value === 0 || $value === '0') {
                continue;
            }
            $clean[$key] = $value;
        }
        if ($clean !== []) {
            $allUrl = add_query_arg($clean, $allUrl);
        }

        echo '<nav class="esp-chips" data-esp-chips="' . esc_attr($taxonomy) . '" aria-label="' . esc_attr__('فیلتر', 'erfansanat-pro') . '">';
        echo '<a href="' . esc_url($allUrl) . '" class="esp-chip' . ($current === 0 ? ' is-on' : '') . '" data-esp-chip="0">' . esc_html($allLabel) . '</a>';
        foreach ($terms as $term) {
            if (!$term instanceof \WP_Term) {
                continue;
            }
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            if ($clean !== []) {
                $link = add_query_arg($clean, $link);
            }
            $on = $current === (int) $term->term_id ? ' is-on' : '';
            echo '<a href="' . esc_url($link) . '" class="esp-chip' . $on . '" data-esp-chip="' . esc_attr((string) $term->term_id) . '">';
            echo esc_html($term->name);
            echo '</a>';
        }
        echo '</nav>';
    }

    /**
     * @param array<int, string> $allowed
     * @return array<int, array<string, mixed>>
     */
    private static function requestTaxQuery(array $allowed, string $fallbackTax, int $fallbackTerm): array
    {
        $rows    = [];
        $filters = $_REQUEST['filters'] ?? null;
        if (is_array($filters)) {
            foreach ($filters as $tax => $term) {
                $tax  = sanitize_key((string) $tax);
                $term = absint($term);
                if ($term <= 0 || !in_array($tax, $allowed, true)) {
                    continue;
                }
                $rows[] = [
                    'taxonomy' => $tax,
                    'field'    => 'term_id',
                    'terms'    => [$term],
                ];
            }
        } elseif ($fallbackTerm > 0) {
            $tax = in_array($fallbackTax, $allowed, true) ? $fallbackTax : $allowed[0];
            $rows[] = [
                'taxonomy' => $tax,
                'field'    => 'term_id',
                'terms'    => [$fallbackTerm],
            ];
        }

        if (count($rows) > 1) {
            return array_merge(['relation' => 'AND'], $rows);
        }

        return $rows;
    }

    public static function emptyCta(string $title, string $url, string $button): void
    {
        echo '<section class="esp-empty">';
        echo '<h2>' . esc_html($title) . '</h2>';
        echo '<p>' . esc_html__('می‌توانید به صفحه اصلی برگردید یا دسته‌بندی دیگری را ببینید.', 'erfansanat-pro') . '</p>';
        echo '<div class="esp-empty__actions">';
        echo '<a class="esp-btn esp-btn--primary" href="' . esc_url($url) . '">' . esc_html($button) . '</a>';
        echo '<a class="esp-btn esp-btn--ghost" href="' . esc_url(home_url('/')) . '">' . esc_html__('صفحه اصلی', 'erfansanat-pro') . '</a>';
        echo '</div></section>';
    }

    public static function thumbnail(int $postId, string $size, string $class, string $fallbackAlt): string
    {
        $thumbId = (int) get_post_thumbnail_id($postId);
        if ($thumbId <= 0) {
            return '';
        }

        $alt = (string) get_post_meta($thumbId, '_wp_attachment_image_alt', true);
        if ($alt === '') {
            $alt = $fallbackAlt;
        }

        $src = wp_get_attachment_image_src($thumbId, $size);
        $attrs = [
            'class'    => $class,
            'alt'      => $alt,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ];
        if (is_array($src) && isset($src[1], $src[2])) {
            $attrs['width']  = (int) $src[1];
            $attrs['height'] = (int) $src[2];
        }

        return (string) wp_get_attachment_image($thumbId, $size, false, $attrs);
    }

    private function floatHours(): void
    {
        if (!Options::bool('ux.float_hours', false)) {
            return;
        }

        $hours = Options::string('contact.work_hours');
        $phone = Options::string('contact.phone');
        if ($phone === '') {
            $phone = Options::string('contact.mobile');
        }
        $sla = Options::string('shop.warranty_text');
        if ($hours === '' && $phone === '' && $sla === '') {
            return;
        }

        $tel = preg_replace('/[^0-9+]/', '', $phone) ?: $phone;
        echo '<div class="esp-float-hours" data-esp-float-hours>';
        if ($phone !== '') {
            echo '<a class="esp-float-hours__call" href="' . esc_url('tel:' . $tel) . '">' . esc_html($phone) . '</a>';
        }
        if ($hours !== '') {
            echo '<span>' . esc_html($hours) . '</span>';
        }
        if ($sla !== '') {
            echo '<span>' . esc_html($sla) . '</span>';
        }
        echo '</div>';
    }

    private function quickViewShell(): void
    {
        if (!Options::bool('shop.quick_view', false)) {
            return;
        }

        echo '<div class="esp-qv" data-esp-qv hidden>';
        echo '<div class="esp-qv__card" role="dialog" aria-modal="true" aria-labelledby="esp-qv-title">';
        echo '<button type="button" class="esp-qv__close" data-esp-qv-close aria-label="' . esc_attr__('بستن', 'erfansanat-pro') . '">×</button>';
        echo '<div class="esp-qv__body" data-esp-qv-body></div>';
        echo '</div></div>';
    }

    private function compareTray(): void
    {
        if (!Options::bool('shop.compare', false)) {
            return;
        }

        echo '<div class="esp-compare" data-esp-compare hidden>';
        echo '<strong>' . esc_html__('مقایسه محصولات', 'erfansanat-pro') . '</strong>';
        echo '<div class="esp-compare__list" data-esp-compare-list></div>';
        echo '<button type="button" class="esp-btn esp-btn--primary" data-esp-compare-open>' . esc_html__('مشاهده مقایسه', 'erfansanat-pro') . '</button>';
        echo '<button type="button" class="esp-btn esp-btn--ghost" data-esp-compare-clear>' . esc_html__('پاک کردن', 'erfansanat-pro') . '</button>';
        echo '</div>';
        echo '<div class="esp-qv" data-esp-compare-modal hidden>';
        echo '<div class="esp-qv__card esp-qv__card--wide" role="dialog" aria-modal="true">';
        echo '<button type="button" class="esp-qv__close" data-esp-compare-close aria-label="' . esc_attr__('بستن', 'erfansanat-pro') . '">×</button>';
        echo '<div class="esp-qv__body" data-esp-compare-body></div>';
        echo '</div></div>';
    }

    public function printProjectMap(): void
    {
        if (!Options::bool('projects.map', false)) {
            return;
        }
        if (!is_post_type_archive('projects') && !is_tax(['project_type', 'city'])) {
            return;
        }

        $terms = get_terms([
            'taxonomy'   => 'city',
            'hide_empty' => true,
        ]);
        if (!is_array($terms) || $terms === []) {
            return;
        }

        echo '<aside class="esp-city-map" data-esp-city-map aria-label="' . esc_attr__('نقشه شهرهای پروژه', 'erfansanat-pro') . '">';
        echo '<div class="esp-city-map__board">';
        foreach ($terms as $term) {
            if (!$term instanceof \WP_Term) {
                continue;
            }
            $coords = $this->cityCoords($term->slug);
            if ($coords === null) {
                continue;
            }
            [$lat, $lng] = $coords;
            $x = (($lng - 44.0) / (63.5 - 44.0)) * 100;
            $y = ((40.0 - $lat) / (40.0 - 25.0)) * 100;
            $x = max(4, min(96, $x));
            $y = max(6, min(94, $y));
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            echo '<a class="esp-city-map__pin" style="left:' . esc_attr((string) round($x, 2)) . '%;top:' . esc_attr((string) round($y, 2)) . '%" href="' . esc_url($link) . '" title="' . esc_attr($term->name) . '">';
            echo '<span>' . esc_html($term->name) . '</span>';
            echo '<em>' . esc_html((string) $term->count) . '</em>';
            echo '</a>';
        }
        echo '</div><ul class="esp-city-map__list">';
        foreach ($terms as $term) {
            if (!$term instanceof \WP_Term) {
                continue;
            }
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            echo '<li><a href="' . esc_url($link) . '">' . esc_html($term->name) . ' <span>' . esc_html((string) $term->count) . '</span></a></li>';
        }
        echo '</ul></aside>';
    }

    /**
     * @return array{0:float,1:float}|null
     */
    private function cityCoords(string $slug): ?array
    {
        return match ($slug) {
            'esfahan', 'isfahan' => [32.6546, 51.6680],
            'tehran'             => [35.6892, 51.3890],
            'mashhad'            => [36.2605, 59.6168],
            'ahvaz'              => [31.3183, 48.6706],
            'qom'                => [34.6416, 50.8746],
            'kerman'             => [30.2839, 57.0834],
            'alborz'             => [35.8300, 50.9580],
            'birjand'            => [32.8663, 59.2211],
            'khorsand'           => [30.1547, 55.0839],
            'iraq'               => [33.3152, 44.3661],
            default              => null,
        };
    }

    public function quickView(): void
    {
        check_ajax_referer('esp_front', 'nonce');
        if (!Options::bool('shop.quick_view', false)) {
            wp_send_json_error(['message' => __('غیرفعال است.', 'erfansanat-pro')], 403);
        }

        $id = absint($_REQUEST['id'] ?? 0);
        if ($id <= 0) {
            wp_send_json_error(['message' => __('محصول نامعتبر است.', 'erfansanat-pro')], 400);
        }

        $post = get_post($id);
        if (!$post instanceof \WP_Post || $post->post_type !== 'product' || $post->post_status !== 'publish') {
            wp_send_json_error(['message' => __('محصول پیدا نشد.', 'erfansanat-pro')], 404);
        }

        $product = function_exists('wc_get_product') ? wc_get_product($id) : null;
        $title   = get_the_title($id);
        $sub     = (string) Meta::get($id, 'zireonvan');
        $thumb   = self::thumbnail($id, 'medium', 'esp-qv__img', $title);
        $url     = get_permalink($id);

        ob_start();
        echo '<div class="esp-qv__grid">';
        echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<div>';
        echo '<h2 id="esp-qv-title">' . esc_html($title) . '</h2>';
        if ($sub !== '') {
            echo '<p>' . esc_html($sub) . '</p>';
        }
        if ($product && !Options::bool('shop.catalog_mode', false)) {
            echo '<div class="esp-qv__price">' . wp_kses_post($product->get_price_html()) . '</div>';
        }
        echo '<a class="esp-btn esp-btn--primary" href="' . esc_url((string) $url) . '">' . esc_html__('مشاهده محصول', 'erfansanat-pro') . '</a>';
        if (Options::bool('shop.catalog_mode', false) && (Options::bool('shop.quote_catalog', false) || Options::bool('shop.inquiry_enable', false))) {
            $inquiry = Options::string('shop.inquiry_url');
            if ($inquiry === '') {
                $inquiry = Options::string('header.cta_url');
            }
            if ($inquiry === '') {
                $inquiry = home_url('/contact');
            }
            $txt = Options::string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
            echo ' <a class="esp-btn esp-btn--ghost" href="' . esc_url($inquiry) . '">' . esc_html($txt !== '' ? $txt : __('استعلام قیمت', 'erfansanat-pro')) . '</a>';
        }
        echo '</div></div>';
        $html = (string) ob_get_clean();

        wp_send_json_success(['html' => $html, 'title' => $title]);
    }

    public function filterArchive(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        $kind = sanitize_key((string) ($_REQUEST['kind'] ?? ''));
        $tax  = sanitize_key((string) ($_REQUEST['taxonomy'] ?? ''));
        $term = absint($_REQUEST['term'] ?? 0);

        if ($kind === 'shop') {
            if (!Options::bool('shop.chip_filters', false)) {
                wp_send_json_error(['message' => __('غیرفعال است.', 'erfansanat-pro')], 403);
            }
            $args = [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => max(1, Options::int('shop.products_per_page', 12)),
            ];
            $taxQuery = self::requestTaxQuery(['product_cat'], $tax !== '' ? $tax : 'product_cat', $term);
            if ($taxQuery !== []) {
                $args['tax_query'] = $taxQuery;
            }
            $query = new \WP_Query($args);
            ob_start();
            if ($query->have_posts()) {
                while ($query->have_posts()) {
                    $query->the_post();
                    get_template_part('template-parts/card', 'product');
                }
            } else {
                self::emptyCta(
                    Options::string('shop.empty_text', __('محصولی در این دسته پیدا نشد.', 'erfansanat-pro')),
                    function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/'),
                    __('بازگشت به فروشگاه', 'erfansanat-pro')
                );
            }
            wp_reset_postdata();
            wp_send_json_success(['html' => (string) ob_get_clean()]);
        }

        if ($kind === 'projects') {
            if (!Options::bool('projects.chip_filters', false)) {
                wp_send_json_error(['message' => __('غیرفعال است.', 'erfansanat-pro')], 403);
            }
            $args = [
                'post_type'      => 'projects',
                'post_status'    => 'publish',
                'posts_per_page' => max(1, Options::int('projects.per_page', 9)),
            ];
            $taxQuery = self::requestTaxQuery(['project_type', 'city'], in_array($tax, ['project_type', 'city'], true) ? $tax : 'project_type', $term);
            if ($taxQuery !== []) {
                $args['tax_query'] = $taxQuery;
            }
            $q = sanitize_text_field((string) wp_unslash($_REQUEST['q'] ?? ''));
            if ($q !== '') {
                $args['s'] = $q;
            }
            $query = new \WP_Query($args);
            ob_start();
            if ($query->have_posts()) {
                while ($query->have_posts()) {
                    $query->the_post();
                    get_template_part('template-parts/card', 'project');
                }
            } else {
                self::emptyCta(
                    Options::string('projects.empty_text', __('پروژه‌ای با این فیلتر پیدا نشد.', 'erfansanat-pro')),
                    get_post_type_archive_link('projects') ?: home_url('/'),
                    __('همه پروژه‌ها', 'erfansanat-pro')
                );
            }
            wp_reset_postdata();
            wp_send_json_success(['html' => (string) ob_get_clean()]);
        }

        wp_send_json_error(['message' => __('درخواست نامعتبر است.', 'erfansanat-pro')], 400);
    }

    public function compareCards(): void
    {
        check_ajax_referer('esp_front', 'nonce');
        if (!Options::bool('shop.compare', false)) {
            wp_send_json_error(['message' => __('غیرفعال است.', 'erfansanat-pro')], 403);
        }

        $raw = wp_unslash($_REQUEST['ids'] ?? '');
        $ids = [];
        if (is_array($raw)) {
            foreach ($raw as $item) {
                $ids[] = absint($item);
            }
        } else {
            foreach (explode(',', (string) $raw) as $item) {
                $ids[] = absint($item);
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        $ids = array_slice($ids, 0, 3);

        $items = [];
        ob_start();
        echo '<div class="esp-compare-table">';
        foreach ($ids as $id) {
            $post = get_post($id);
            if (!$post instanceof \WP_Post || $post->post_type !== 'product') {
                continue;
            }
            $title = get_the_title($id);
            $items[] = [
                'id'    => $id,
                'title' => $title,
                'url'   => get_permalink($id),
                'thumb' => get_the_post_thumbnail_url($id, 'thumbnail') ?: '',
            ];
            $product = function_exists('wc_get_product') ? wc_get_product($id) : null;
            echo '<article class="esp-compare-col">';
            echo Ux::thumbnail($id, 'medium', '', $title); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<h3><a href="' . esc_url((string) get_permalink($id)) . '">' . esc_html($title) . '</a></h3>';
            $en = (string) Meta::get($id, 'english_titl');
            if ($en !== '') {
                echo '<p dir="ltr">' . esc_html($en) . '</p>';
            }
            if ($product && !Options::bool('shop.catalog_mode', false)) {
                echo '<div>' . wp_kses_post($product->get_price_html()) . '</div>';
            }
            if ($product) {
                echo '<p>' . esc_html($product->get_sku()) . '</p>';
            }
            echo '</article>';
        }
        echo '</div>';
        unset($product);

        wp_send_json_success([
            'items' => $items,
            'html'  => (string) ob_get_clean(),
        ]);
    }

    public function contact(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        $honeypot = sanitize_text_field((string) wp_unslash($_POST['website'] ?? ''));
        if ($honeypot !== '') {
            wp_send_json_success(['message' => Options::string('contact.form_success', __('پیام شما ارسال شد.', 'erfansanat-pro'))]);
        }

        $name      = sanitize_text_field((string) wp_unslash($_POST['name'] ?? ''));
        $phone     = Storefront::fromFa(sanitize_text_field((string) wp_unslash($_POST['phone'] ?? '')));
        $email     = sanitize_email((string) wp_unslash($_POST['email'] ?? ''));
        $org       = sanitize_text_field((string) wp_unslash($_POST['org'] ?? ''));
        $message   = sanitize_textarea_field((string) wp_unslash($_POST['message'] ?? ''));
        $productId = absint($_POST['product'] ?? 0);

        $errors = [];
        if ($name === '') {
            $errors['name'] = __('نام را وارد کنید.', 'erfansanat-pro');
        }
        if ($phone === '') {
            $errors['phone'] = __('شماره تماس را وارد کنید.', 'erfansanat-pro');
        } elseif (!preg_match('/^[0-9+\-\s]{8,18}$/', $phone)) {
            $errors['phone'] = __('شماره تماس معتبر نیست.', 'erfansanat-pro');
        }
        if ($message === '') {
            $errors['message'] = __('توضیحات پروژه را بنویسید.', 'erfansanat-pro');
        }
        if ($errors !== []) {
            wp_send_json_error(['errors' => $errors], 422);
        }

        $to = Options::string('contact.form_to');
        if ($to === '' || !is_email($to)) {
            $to = Options::string('contact.email');
        }
        if ($to === '' || !is_email($to)) {
            $to = (string) get_option('admin_email');
        }

        $body  = __('نام', 'erfansanat-pro') . ': ' . $name . "\n";
        $body .= __('تلفن', 'erfansanat-pro') . ': ' . $phone . "\n";
        if ($email !== '') {
            $body .= __('ایمیل', 'erfansanat-pro') . ': ' . $email . "\n";
        }
        if ($org !== '') {
            $body .= __('سازمان', 'erfansanat-pro') . ': ' . $org . "\n";
        }
        if ($productId > 0) {
            $body .= __('محصول', 'erfansanat-pro') . ': #' . $productId . ' ' . get_the_title($productId) . "\n";
            $link = get_permalink($productId);
            if (is_string($link) && $link !== '') {
                $body .= __('پیوند', 'erfansanat-pro') . ': ' . $link . "\n";
            }
        }
        $body .= "\n" . $message;

        $subject = sanitize_text_field((string) wp_unslash($_POST['esp_mail_subject'] ?? ''));
        if ($subject === '') {
            $subject = __('درخواست مشاوره از سایت', 'erfansanat-pro');
        }
        wp_mail($to, $subject, $body);

        AccountUi::recordInquiry([
            'product_id' => $productId,
            'name'       => $name,
            'phone'      => $phone,
            'email'      => $email,
            'message'    => $message,
            'time'       => time(),
        ]);

        $ok = Options::string('contact.form_success', __('پیام شما ارسال شد. به‌زودی تماس می‌گیریم.', 'erfansanat-pro'));
        wp_send_json_success(['message' => $ok !== '' ? $ok : __('پیام شما ارسال شد.', 'erfansanat-pro')]);
    }

    public function quote(): void
    {
        $_POST['esp_mail_subject'] = __('استعلام قیمت از سایت', 'erfansanat-pro');
        $this->contact();
    }

    public function recruit(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        $honeypot = sanitize_text_field((string) wp_unslash($_POST['website'] ?? ''));
        if ($honeypot !== '') {
            wp_send_json_success(['message' => __('درخواست شما ثبت شد.', 'erfansanat-pro')]);
        }

        $name       = sanitize_text_field((string) wp_unslash($_POST['name'] ?? ''));
        $phone      = Storefront::fromFa(sanitize_text_field((string) wp_unslash($_POST['phone'] ?? '')));
        $department = sanitize_text_field((string) wp_unslash($_POST['department'] ?? ''));
        $experience = sanitize_text_field((string) wp_unslash($_POST['experience'] ?? ''));
        $message    = sanitize_textarea_field((string) wp_unslash($_POST['message'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = __('نام را وارد کنید.', 'erfansanat-pro');
        }
        if ($phone === '') {
            $errors['phone'] = __('شماره تماس را وارد کنید.', 'erfansanat-pro');
        }
        if ($errors !== []) {
            wp_send_json_error(['errors' => $errors], 422);
        }

        $to = Options::string('pages.recruitment_email');
        if ($to === '' || !is_email($to)) {
            $to = Options::string('contact.email');
        }
        if ($to === '' || !is_email($to)) {
            $to = (string) get_option('admin_email');
        }

        $body  = __('نام', 'erfansanat-pro') . ': ' . $name . "\n";
        $body .= __('تلفن', 'erfansanat-pro') . ': ' . $phone . "\n";
        if ($department !== '') {
            $body .= __('واحد', 'erfansanat-pro') . ': ' . $department . "\n";
        }
        if ($experience !== '') {
            $body .= __('سابقه', 'erfansanat-pro') . ': ' . $experience . "\n";
        }
        $body .= "\n" . $message;

        $attachments = [];
        if (!empty($_FILES['resume']['tmp_name']) && is_uploaded_file($_FILES['resume']['tmp_name'])) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $upload = wp_handle_upload($_FILES['resume'], [
                'test_form' => false,
                'mimes'     => [
                    'pdf'  => 'application/pdf',
                    'doc'  => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ],
            ]);
            if (is_array($upload) && empty($upload['error']) && !empty($upload['file'])) {
                $attachments[] = $upload['file'];
                if (!empty($upload['url'])) {
                    $body .= "\n" . __('رزومه', 'erfansanat-pro') . ': ' . $upload['url'];
                }
            }
        }

        wp_mail($to, __('درخواست همکاری از سایت', 'erfansanat-pro'), $body, [], $attachments);
        wp_send_json_success(['message' => __('درخواست همکاری شما ارسال شد.', 'erfansanat-pro')]);
    }

    public function addToCart(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json_error(['message' => __('سبد خرید در دسترس نیست.', 'erfansanat-pro')], 400);
        }

        $id  = absint($_POST['product_id'] ?? 0);
        $qty = max(1, absint($_POST['quantity'] ?? 1));
        if ($id <= 0) {
            wp_send_json_error(['message' => __('محصول نامعتبر است.', 'erfansanat-pro')], 422);
        }
        if (!Commerce::isPurchase($id)) {
            wp_send_json_error(['message' => __('این محصول فقط با استعلام قابل سفارش است.', 'erfansanat-pro')], 403);
        }

        $key = WC()->cart->add_to_cart($id, $qty);
        if (!$key) {
            wp_send_json_error(['message' => __('افزودن به سبد انجام نشد.', 'erfansanat-pro')], 400);
        }

        wp_send_json_success([
            'count' => (int) WC()->cart->get_cart_contents_count(),
            'total' => wp_strip_all_tags((string) WC()->cart->get_cart_subtotal()),
            'key'   => $key,
        ]);
    }

    public function review(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        $honeypot = sanitize_text_field((string) wp_unslash($_POST['website'] ?? ''));
        if ($honeypot !== '') {
            wp_send_json_success(['message' => __('دیدگاه شما ثبت شد.', 'erfansanat-pro')]);
        }

        $postId  = absint($_POST['post_id'] ?? 0);
        $author  = sanitize_text_field((string) wp_unslash($_POST['author'] ?? ''));
        $org     = sanitize_text_field((string) wp_unslash($_POST['org'] ?? ''));
        $comment = sanitize_textarea_field((string) wp_unslash($_POST['comment'] ?? ''));
        $rating  = max(1, min(5, absint($_POST['rating'] ?? 5)));

        if ($postId <= 0 || get_post($postId) === null) {
            wp_send_json_error(['message' => __('محصول نامعتبر است.', 'erfansanat-pro')], 422);
        }
        if ($author === '' || $comment === '') {
            wp_send_json_error(['message' => __('نام و متن دیدگاه را بنویسید.', 'erfansanat-pro')], 422);
        }
        $isProduct = get_post_type($postId) === 'product';
        if (!$isProduct && !comments_open($postId)) {
            wp_send_json_error(['message' => __('ارسال دیدگاه بسته است.', 'erfansanat-pro')], 403);
        }

        $content = $comment;
        if ($org !== '') {
            $content = $comment . "\n\n" . sprintf(
                /* translators: %s organization */
                __('مجموعه: %s', 'erfansanat-pro'),
                $org
            );
        }

        $commentId = wp_insert_comment([
            'comment_post_ID'      => $postId,
            'comment_author'       => $author,
            'comment_author_email' => is_user_logged_in() ? (string) wp_get_current_user()->user_email : '',
            'comment_author_IP'    => sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? '')),
            'comment_agent'        => sanitize_text_field((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
            'comment_content'      => $content,
            'comment_type'         => 'review',
            'comment_approved'     => 0,
            'user_id'              => get_current_user_id(),
        ]);

        if (!$commentId) {
            wp_send_json_error(['message' => __('ثبت دیدگاه انجام نشد.', 'erfansanat-pro')], 400);
        }

        add_comment_meta((int) $commentId, 'rating', $rating, true);

        wp_send_json_success(['message' => __('دیدگاه شما ثبت شد و پس از بررسی نمایش داده می‌شود.', 'erfansanat-pro')]);
    }
}
