<?php
/**
 * SEO & Meta Manager Module.
 * Generates dynamic meta descriptions, canonical URLs, OpenGraph (fa_IR), Twitter Cards,
 * and wp_robots directives for Erfan Sanat theme when no external SEO plugin is active.
 *
 * @package ErfanSanat\Theme\SEO
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class MetaManager {

    /**
     * Initialize MetaManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register hooks.
     */
    public function registerHooks(): void {
        add_action('wp_head', [$this, 'outputMetaAndOpenGraph'], 2);
        add_filter('wp_robots', [$this, 'filterRobots'], 10, 1);
    }

    /**
     * Detect if an external SEO plugin is active.
     */
    public static function isExternalSeoActive(): bool {
        return defined('SEOPRESS_VERSION')
            || defined('SEOPRESS_PRO_VERSION')
            || defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || function_exists('seopress_get_service');
    }

    /**
     * Check if theme SEO meta is allowed to run.
     */
    public function isMetaEnabled(): bool {
        return (bool) apply_filters('erfansanat_enable_meta', !self::isExternalSeoActive());
    }

    /**
     * Output Meta description, Canonical, OpenGraph, and Twitter tags in wp_head.
     */
    public function outputMetaAndOpenGraph(): void {
        if (!$this->isMetaEnabled()) {
            return;
        }

        // Never emit meta description, canonical, or social tags on 404
        if (is_404()) {
            return;
        }

        // 1. Meta Description
        $description = $this->getMetaDescription();
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
        }

        // 2. Canonical Tag for non-singular pages (WP core handles singular via rel_canonical)
        if (!is_singular() && !is_search()) {
            $canonicalUrl = $this->getCanonicalUrl();
            if ($canonicalUrl) {
                echo '<link rel="canonical" href="' . esc_url($canonicalUrl) . "\" />\n";
            }
        }

        // 3. OpenGraph & Twitter Cards
        $ogEnabled = function_exists('es_is_on') ? es_is_on('meta_og_enable', true) : true;
        if ($ogEnabled && !is_search()) {
            $this->outputOpenGraphAndTwitterTags($description);
        }
    }

    /**
     * Generate dynamic meta description (up to 160 chars).
     */
    public function getMetaDescription(): string {
        $desc = '';

        if (is_singular()) {
            $postId = get_the_ID();
            if (has_excerpt($postId)) {
                $desc = get_the_excerpt($postId);
            } else {
                $post = get_post($postId);
                $content = $post ? (string) $post->post_content : '';
                if ($content !== '') {
                    $desc = strip_shortcodes($content);
                }
            }

            // Fallback for Contact page template
            if (empty($desc) && is_page_template(['page-templates/contact.php', 'page-templates/page-contact.php']) && function_exists('es_opt')) {
                $desc = (string) es_opt('contact_hero_desc', '');
            }

            // Fallback for WooCommerce product short description
            if (empty($desc) && function_exists('is_product') && is_product() && function_exists('wc_get_product')) {
                $product = wc_get_product($postId);
                if ($product) {
                    $desc = $product->get_short_description() ?: $product->get_description();
                }
            }
        } elseif (is_tax('product_cat')) {
            $desc = term_description();
            if (empty($desc) && function_exists('es_opt')) {
                $desc = es_opt('shop_archive_desc', '');
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $desc = term_description();
        } elseif (function_exists('is_shop') && is_shop()) {
            if (function_exists('es_opt')) {
                $desc = es_opt('shop_archive_desc', '');
            }
            if (empty($desc)) {
                $desc = get_the_archive_description();
            }
        } elseif (is_post_type_archive('projects')) {
            if (function_exists('es_opt')) {
                $desc = es_opt('arc_prj_desc', '');
            }
            if (empty($desc)) {
                $desc = 'پروژه‌ها و تجهیزات نورپردازی شهری و صنعتی شرکت دانش‌بنیان عرفان صنعت اصفهان';
            }
        } elseif (is_front_page()) {
            if (function_exists('es_opt')) {
                $desc = es_opt('site_tagline', '');
            }
            if (empty($desc)) {
                $desc = get_bloginfo('description');
            }
        } elseif (is_home()) {
            $postsPageId = (int) get_option('page_for_posts');
            if ($postsPageId > 0 && has_excerpt($postsPageId)) {
                $desc = get_the_excerpt($postsPageId);
            }
        } elseif (is_archive()) {
            $desc = get_the_archive_description();
        }

        // Global fallback
        if (empty($desc)) {
            if (function_exists('es_opt')) {
                $desc = es_opt('site_tagline', '');
            }
            if (empty($desc)) {
                $desc = get_bloginfo('description') ?: 'شرکت دانش‌بنیان عرفان صنعت اصفهان - طراحی و تولید تجهیزات نورپردازی شهری و صنعتی';
            }
        }

        $desc = wp_strip_all_tags(strip_shortcodes($desc));
        $desc = trim(preg_replace('/\s+/', ' ', $desc));

        return mb_substr($desc, 0, 160);
    }

    /**
     * Resolve canonical URL for non-singular pages.
     */
    public function getCanonicalUrl(): ?string {
        if (is_singular() || is_404() || is_search()) {
            return null;
        }

        $url = '';

        if (is_front_page()) {
            $url = home_url('/');
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $url    = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
        } elseif (is_post_type_archive('projects')) {
            $url = get_post_type_archive_link('projects') ?: home_url('/projects/');
        } elseif (is_post_type_archive()) {
            $pt  = get_query_var('post_type');
            $url = get_post_type_archive_link($pt) ?: home_url('/');
        } elseif (is_tax() || is_category() || is_tag()) {
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $termLink = get_term_link($term);
                if (!is_wp_error($termLink)) {
                    $url = $termLink;
                }
            }
        } elseif (is_home()) {
            $url = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
        } else {
            global $wp;
            $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
            $url = home_url($req ? '/' . $req . '/' : '/');
        }

        if (empty($url) || is_wp_error($url)) {
            return null;
        }

        // Clean query parameters from canonical URL
        $url = strtok($url, '?');

        // Handle pagination (/page/N/)
        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1) {
            $url = trailingslashit($url) . 'page/' . $paged . '/';
        }

        return $url ? trailingslashit($url) : null;
    }

    /**
     * Resolve OpenGraph and Twitter image URL.
     */
    public function getOgImage(): string {
        $imgUrl = '';

        if (is_singular() && has_post_thumbnail()) {
            $thumbId = get_post_thumbnail_id();
            $imgUrl  = wp_get_attachment_image_url($thumbId, 'large') ?: wp_get_attachment_image_url($thumbId, 'full');
        } elseif (is_tax() || is_category()) {
            $termId  = get_queried_object_id();
            $thumbId = get_term_meta($termId, 'thumbnail_id', true) ?: get_term_meta($termId, 'thumbnail', true);
            if (!empty($thumbId)) {
                $imgUrl = is_numeric($thumbId) ? wp_get_attachment_image_url((int) $thumbId, 'large') : (string) $thumbId;
            }
        }

        // Check theme option default OG image
        if (empty($imgUrl) && function_exists('es_option')) {
            $defaultOg = es_option('seo_default_og_image', '');
            if (!empty($defaultOg)) {
                $imgUrl = is_numeric($defaultOg) ? wp_get_attachment_image_url((int) $defaultOg, 'full') : (string) $defaultOg;
            }
        }

        // Fallback image
        if (empty($imgUrl)) {
            if (function_exists('es_fallback_image')) {
                $imgUrl = es_fallback_image();
            } elseif (function_exists('es_asset')) {
                $imgUrl = es_asset('images/hero.jpg');
            } else {
                $imgUrl = home_url('/assets/images/hero.jpg');
            }
        }

        // Guarantee absolute URL
        if (!preg_match('#^https?://#i', $imgUrl)) {
            $imgUrl = home_url('/' . ltrim($imgUrl, '/'));
        }

        return $imgUrl;
    }

    /**
     * Output OpenGraph and Twitter tags.
     */
    protected function outputOpenGraphAndTwitterTags(string $description): void {
        $siteName = function_exists('es_option')
            ? (es_option('site_title') ?: get_bloginfo('name'))
            : get_bloginfo('name');

        $title = function_exists('wp_get_document_title') ? wp_get_document_title() : get_bloginfo('name');
        if (empty($title)) {
            $title = $siteName;
        }

        $type = 'website';
        if (function_exists('is_product') && is_product()) {
            $type = 'product';
        } elseif (is_singular('post')) {
            $type = 'article';
        }

        $url = is_singular() ? get_permalink() : $this->getCanonicalUrl();
        if (empty($url)) {
            $url = home_url('/');
        }

        $imageUrl = $this->getOgImage();

        echo "<!-- OpenGraph / Facebook -->\n";
        echo '<meta property="og:locale" content="fa_IR" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr($type) . "\" />\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        if ($description !== '') {
            echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
        }
        echo '<meta property="og:url" content="' . esc_url($url) . "\" />\n";
        echo '<meta property="og:site_name" content="' . esc_attr($siteName) . "\" />\n";
        if ($imageUrl !== '') {
            echo '<meta property="og:image" content="' . esc_url($imageUrl) . "\" />\n";
        }

        echo "<!-- Twitter Cards -->\n";
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        if ($description !== '') {
            echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
        }
        if ($imageUrl !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($imageUrl) . "\" />\n";
        }
    }

    /**
     * Filter wp_robots directives.
     * Sets noindex, follow on 404, search, and filtered query parameters (orderby, min_price, max_price, filter_*).
     *
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function filterRobots(array $robots): array {
        if (!$this->isMetaEnabled()) {
            return $robots;
        }

        // 404 Pages
        if (is_404()) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
            unset($robots['index']);
            return $robots;
        }

        // Search Pages
        if (is_search()) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
            unset($robots['index']);
            return $robots;
        }

        // Filter / Sort Query Parameters
        $filterKeys = ['orderby', 'min_price', 'max_price', 's'];
        $hasFilter  = false;

        foreach ($filterKeys as $key) {
            if (isset($_GET[$key]) && $_GET[$key] !== '') {
                $hasFilter = true;
                break;
            }
        }

        if (!$hasFilter && !empty($_GET)) {
            foreach (array_keys($_GET) as $queryKey) {
                if (str_starts_with((string) $queryKey, 'filter_')) {
                    $hasFilter = true;
                    break;
                }
            }
        }

        if ($hasFilter) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
            unset($robots['index']);
        }

        return $robots;
    }
}
