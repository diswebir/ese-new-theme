<?php
/**
 * One source for the breadcrumb trail: the visible breadcrumb and the BreadcrumbList
 * JSON-LD are both built from forCurrentRequest(), so they can never disagree.
 *
 * @package ErfanSanat\Theme\SEO
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class BreadcrumbTrail {

    /**
     * Trail after "Home" for the current request: list of ['label' => string, 'url' => string].
     * The last entry is the current page. Empty when the request has no trail (front page, search, 404).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function forCurrentRequest(): array {
        $trail = [];

        if (function_exists('is_front_page') && is_front_page()) {
            return [];
        }

        if (function_exists('is_product') && is_product()) {
            $trail[] = self::item(__('فروشگاه محصولات', 'erfansanat'), self::shopUrl());
            $term = self::primaryTerm((int) get_the_ID(), 'product_cat');
            if ($term) {
                $trail = array_merge($trail, self::termChain($term, 'product_cat'));
            }
            $trail[] = self::item(self::postTitle((int) get_the_ID()), (string) get_permalink());
        } elseif (is_singular('projects')) {
            $trail[] = self::item(__('پروژه‌ها', 'erfansanat'), self::projectsUrl());
            $term = self::primaryTerm((int) get_the_ID(), 'project_type');
            if ($term) {
                $trail = array_merge($trail, self::termChain($term, 'project_type'));
            }
            $trail[] = self::item(self::postTitle((int) get_the_ID()), (string) get_permalink());
        } elseif (is_singular('post')) {
            $trail[] = self::item(__('وبلاگ', 'erfansanat'), self::blogUrl());
            $term = self::primaryTerm((int) get_the_ID(), 'category');
            if ($term) {
                $trail = array_merge($trail, self::termChain($term, 'category'));
            }
            $trail[] = self::item(self::postTitle((int) get_the_ID()), (string) get_permalink());
        } elseif (is_page()) {
            $pageId = (int) get_the_ID();
            foreach (array_reverse((array) get_post_ancestors($pageId)) as $ancestorId) {
                $trail[] = self::item(self::postTitle((int) $ancestorId), (string) get_permalink((int) $ancestorId));
            }
            $trail[] = self::item(self::postTitle($pageId), (string) get_permalink());
        } elseif (function_exists('is_shop') && is_shop()) {
            $trail[] = self::item(__('فروشگاه محصولات', 'erfansanat'), self::shopUrl());
        } elseif (function_exists('is_product_taxonomy') ? is_product_taxonomy() : is_tax('product_cat')) {
            $trail[] = self::item(__('فروشگاه محصولات', 'erfansanat'), self::shopUrl());
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $trail = array_merge($trail, self::termChain($term, (string) $term->taxonomy));
            }
        } elseif (is_post_type_archive('projects')) {
            $trail[] = self::item(__('پروژه‌ها', 'erfansanat'), self::projectsUrl());
        } elseif (is_tax(['project_type', 'city'])) {
            $trail[] = self::item(__('پروژه‌ها', 'erfansanat'), self::projectsUrl());
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $trail = array_merge($trail, self::termChain($term, (string) $term->taxonomy));
            }
        } elseif (is_home()) {
            $trail[] = self::item(__('وبلاگ', 'erfansanat'), self::blogUrl());
        } elseif (is_category() || is_tag()) {
            $trail[] = self::item(__('وبلاگ', 'erfansanat'), self::blogUrl());
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $trail = array_merge($trail, self::termChain($term, (string) $term->taxonomy));
            }
        } elseif (is_archive()) {
            $req = isset($GLOBALS['wp']->request) ? trim((string) $GLOBALS['wp']->request, '/') : '';
            $req = (string) preg_replace('#(?:^|/)page/\d+$#', '', $req);
            $trail[] = self::item(wp_strip_all_tags((string) get_the_archive_title()), home_url($req !== '' ? '/' . $req . '/' : '/'));
        }

        return array_values(array_filter($trail, static fn(array $i): bool => $i['label'] !== ''));
    }

    /**
     * Trail as the visible breadcrumb wants it: the current page (last entry) carries no link.
     *
     * @param array<int, array{label: string, url: string}> $trail
     * @return array<int, array{label: string, url?: string}>
     */
    public static function toVisualItems(array $trail): array {
        $items = [];
        $last  = count($trail) - 1;
        foreach ($trail as $i => $entry) {
            $items[] = $i === $last ? ['label' => $entry['label']] : $entry;
        }
        return $items;
    }

    /**
     * The term a post belongs to "primarily": Rank Math / Yoast primary term when set and
     * still assigned, else the deepest assigned term (first one on a tie).
     */
    public static function primaryTerm(int $postId, string $taxonomy): ?\WP_Term {
        $terms = get_the_terms($postId, $taxonomy);
        if (empty($terms) || is_wp_error($terms)) {
            return null;
        }
        $terms = array_values(array_filter((array) $terms, static fn($t): bool => $t instanceof \WP_Term));
        if ($terms === []) {
            return null;
        }
        foreach (['rank_math_primary_' . $taxonomy, '_yoast_wpseo_primary_' . $taxonomy] as $metaKey) {
            $primaryId = (int) get_post_meta($postId, $metaKey, true);
            foreach ($terms as $term) {
                if ($primaryId > 0 && (int) $term->term_id === $primaryId) {
                    return $term;
                }
            }
        }
        $best      = $terms[0];
        $bestDepth = -1;
        foreach ($terms as $term) {
            $depth = function_exists('get_ancestors') ? count((array) get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy')) : 0;
            if ($depth > $bestDepth) {
                $best      = $term;
                $bestDepth = $depth;
            }
        }
        return $best;
    }

    /**
     * A term with its ancestors, root first.
     *
     * @return array<int, array{label: string, url: string}>
     */
    private static function termChain(\WP_Term $term, string $taxonomy): array {
        $chain = [];
        $ancestors = function_exists('get_ancestors') ? array_reverse((array) get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy')) : [];
        foreach ($ancestors as $ancestorId) {
            $ancestor = get_term((int) $ancestorId, $taxonomy);
            if ($ancestor instanceof \WP_Term) {
                $link = get_term_link($ancestor);
                $chain[] = self::item($ancestor->name, is_wp_error($link) ? '' : (string) $link);
            }
        }
        $link = get_term_link($term);
        $chain[] = self::item($term->name, is_wp_error($link) ? '' : (string) $link);
        return $chain;
    }

    /** @return array{label: string, url: string} */
    private static function item(string $label, string $url): array {
        return ['label' => trim(wp_strip_all_tags(html_entity_decode($label, ENT_QUOTES, 'UTF-8'))), 'url' => $url];
    }

    private static function postTitle(int $postId): string {
        return (string) get_the_title($postId);
    }

    private static function shopUrl(): string {
        $shopId = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
        return $shopId > 0 ? (string) get_permalink($shopId) : home_url('/shop/');
    }

    private static function projectsUrl(): string {
        return (string) (get_post_type_archive_link('projects') ?: home_url('/projects/'));
    }

    private static function blogUrl(): string {
        return function_exists('es_get_blog_url') ? (string) es_get_blog_url() : home_url('/blog/');
    }
}
