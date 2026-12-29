<?php
/**
 * Production Cache Manager for cPanel + LiteSpeed Web Server + Redis / Memcached.
 *
 * Provides:
 * - Unified Object Cache primitives (`wp_cache_*` when an external Redis/Memcached drop-in
 *   is active, with automatic WordPress Transient fallback otherwise)
 * - O(1) generation-salt versioning (compatible with both Memcached and Redis without KEYS/SCAN)
 * - Zero-MySQL-write atomic rate limiting (`increment`) when Redis/Memcached is active
 * - HTTP `Link: ...; rel=preload` headers for LiteSpeed Web Server HTTP 103 Early Hints
 * - Granular LiteSpeed Cache Tags (`litespeed_tag_add`) and surgical tag purges (`litespeed_purge`)
 * - Bounded, active-state-aware MegaMenu HTML caching
 *
 * @package ErfanSanat\Theme\Core
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class CacheManager {

    /**
     * Dedicated WordPress Object Cache group for theme entries.
     */
    public const CACHE_GROUP = 'erfansanat';

    /**
     * Request-level static cache to avoid repeated lookups within the same PHP request.
     *
     * @var array<string, mixed>
     */
    private static array $requestCache = [];

    /**
     * Request-level deduplication map for LiteSpeed tag purges.
     *
     * @var array<string, bool>
     */
    private static array $purgedTags = [];

    /**
     * Request-level deduplication map for generation-salt bumps.
     *
     * @var array<string, bool>
     */
    private static array $bumpedNamespaces = [];

    /**
     * Initialize LiteSpeed + Object Cache integration hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register frontend headers, LiteSpeed cache tags, and surgical invalidation hooks.
     */
    public function registerHooks(): void {
        add_action('template_redirect', [$this, 'sendEarlyHintsHeaders'], 20);
        add_action('template_redirect', [$this, 'emitLiteSpeedTags'], 25);

        // Surgical invalidation when projects or project taxonomies change
        $onProjectChange = static function (): void {
            self::bumpGeneration('search');
            self::bumpGeneration('menu');
            self::purgeLiteSpeedTags(['es_projects', 'es_home']);
        };
        add_action('save_post_projects', $onProjectChange, 20);
        add_action('edited_project_type', $onProjectChange, 20);
        add_action('delete_project_type', $onProjectChange, 20);
        add_action('edited_city', $onProjectChange, 20);
        add_action('delete_city', $onProjectChange, 20);

        // Surgical invalidation when products or product categories change
        $onProductChange = static function (): void {
            self::bumpGeneration('search');
            self::bumpGeneration('menu');
            self::purgeLiteSpeedTags(['es_shop', 'es_home']);
        };
        add_action('save_post_product', $onProductChange, 20);
        add_action('woocommerce_update_product', $onProductChange, 20);
        add_action('woocommerce_delete_product', $onProductChange, 20);
        add_action('woocommerce_product_set_stock_status', $onProductChange, 20);
        add_action('edited_product_cat', $onProductChange, 20);
        add_action('delete_product_cat', $onProductChange, 20);

        // Surgical invalidation when blog posts or categories change
        $onBlogChange = static function (): void {
            self::bumpGeneration('search');
            self::purgeLiteSpeedTags(['es_blog', 'es_home']);
        };
        add_action('save_post_post', $onBlogChange, 20);
        add_action('edited_category', $onBlogChange, 20);
        add_action('delete_category', $onBlogChange, 20);

        // Post deletion/trash/untrash routing by post type
        add_action('deleted_post', [$this, 'handlePostLifecycleChange'], 20, 2);
        add_action('trashed_post', [$this, 'handlePostLifecycleChange'], 20);
        add_action('untrashed_post', [$this, 'handlePostLifecycleChange'], 20);

        // Menu edits affect global header -> bump menu cache & purge LiteSpeed sitewide
        $onMenuChange = static function (): void {
            self::bumpGeneration('menu');
            if (function_exists('do_action')) {
                do_action('litespeed_purge_all');
            }
        };
        add_action('wp_update_nav_menu', $onMenuChange, 20);
        add_action('wp_delete_nav_menu', $onMenuChange, 20);
    }

    /**
     * Route post delete/trash/untrash events to the matching surgical cache invalidation.
     */
    public function handlePostLifecycleChange(int $postId, mixed $post = null): void {
        if ($postId <= 0) {
            return;
        }
        $pt = ($post instanceof \WP_Post)
            ? (string) $post->post_type
            : (function_exists('get_post_type') ? (string) get_post_type($postId) : '');
        if ($pt === '') {
            return;
        }
        if ($pt === 'projects') {
            self::bumpGeneration('search');
            self::bumpGeneration('menu');
            self::purgeLiteSpeedTags(['es_projects', 'es_home']);
        } elseif ($pt === 'product') {
            self::bumpGeneration('search');
            self::bumpGeneration('menu');
            self::purgeLiteSpeedTags(['es_shop', 'es_home']);
        } elseif ($pt === 'post') {
            self::bumpGeneration('search');
            self::purgeLiteSpeedTags(['es_blog', 'es_home']);
        }
    }

    /**
     * True when a persistent external object cache drop-in (Redis / Memcached / LiteSpeed Object Cache) is active.
     */
    public static function hasExternalObjectCache(): bool {
        return function_exists('wp_using_ext_object_cache') && (bool) wp_using_ext_object_cache();
    }

    /**
     * Read a cached value from Redis/Memcached (when active) or WordPress transients.
     *
     * @param string $key     Cache key (alphanumeric/underscore, max ~120 chars).
     * @param mixed  $default Returned when key is not found.
     * @return mixed
     */
    public static function get(string $key, mixed $default = false): mixed {
        if (array_key_exists($key, self::$requestCache)) {
            return self::$requestCache[$key];
        }

        if (self::hasExternalObjectCache() && function_exists('wp_cache_get')) {
            $found = false;
            $val   = wp_cache_get($key, self::CACHE_GROUP, false, $found);
            if ($found) {
                return self::$requestCache[$key] = $val;
            }
            return $default;
        }

        if (function_exists('get_transient')) {
            $val = get_transient('es_oc_' . $key);
            if ($val !== false) {
                return self::$requestCache[$key] = $val;
            }
        }

        return $default;
    }

    /**
     * Store a value in Redis/Memcached (when active) or WordPress transients.
     */
    public static function set(string $key, mixed $value, int $ttl = 600): bool {
        self::$requestCache[$key] = $value;

        if (self::hasExternalObjectCache() && function_exists('wp_cache_set')) {
            return (bool) wp_cache_set($key, $value, self::CACHE_GROUP, max(1, $ttl));
        }

        if (function_exists('set_transient')) {
            return (bool) set_transient('es_oc_' . $key, $value, max(1, $ttl));
        }

        return true;
    }

    /**
     * Delete a cached key from Redis/Memcached or transients.
     */
    public static function delete(string $key): bool {
        unset(self::$requestCache[$key]);

        if (self::hasExternalObjectCache() && function_exists('wp_cache_delete')) {
            return (bool) wp_cache_delete($key, self::CACHE_GROUP);
        }

        if (function_exists('delete_transient')) {
            return (bool) delete_transient('es_oc_' . $key);
        }

        return true;
    }

    /**
     * Atomically increment a short-lived counter (used for IP rate limiting without MySQL wp_options row locks).
     */
    public static function increment(string $key, int $ttl = 60): int {
        if (self::hasExternalObjectCache() && function_exists('wp_cache_add') && function_exists('wp_cache_incr')) {
            if (wp_cache_add($key, 1, self::CACHE_GROUP, max(1, $ttl))) {
                self::$requestCache[$key] = 1;
                return 1;
            }
            $next = wp_cache_incr($key, 1, self::CACHE_GROUP);
            if (is_int($next) && $next > 0) {
                self::$requestCache[$key] = $next;
                return $next;
            }
            // Fallback if increment failed on a non-numeric stale value
            wp_cache_set($key, 1, self::CACHE_GROUP, max(1, $ttl));
            self::$requestCache[$key] = 1;
            return 1;
        }

        // Without a persistent object cache every write is a wp_options row. Persist only
        // one hit in $sample (adding $sample), so the stored count is an unbiased estimate of
        // the real hits and a flood still trips the limit, at about 1/$sample of the writes.
        $sample = function_exists('apply_filters') ? (int) apply_filters('es_rate_limit_write_sample', 4, $key) : 4;
        $sample = max(1, $sample);

        $ttl = max(1, $ttl);
        $now = time();
        $raw = function_exists('get_transient') ? get_transient('es_oc_' . $key) : false;
        if (is_array($raw) && isset($raw['count'], $raw['exp']) && (int) $raw['exp'] > $now) {
            $stored = (int) $raw['count'];
            $exp    = (int) $raw['exp'];
        } elseif (is_numeric($raw) && (int) $raw > 0) {
            $stored = (int) $raw;
            $exp    = $now + $ttl;
        } else {
            $stored = 0;
            $exp    = $now + $ttl;
        }

        if ($sample > 1 && mt_rand(1, $sample) !== 1) {
            $estimate = $stored + 1;
            self::$requestCache[$key] = $estimate;
            return $estimate;
        }

        $next = $stored + $sample;
        if (function_exists('set_transient')) {
            set_transient('es_oc_' . $key, ['count' => $next, 'exp' => $exp], max(1, $exp - $now));
        }
        self::$requestCache[$key] = $next;
        return $next;
    }

    /**
     * Read an O(1) cache generation salt for a namespace (Memcached & Redis safe; never uses wildcard deletes).
     */
    public static function getGeneration(string $namespace): string {
        $genKey = 'gen_' . sanitize_key($namespace);
        $val    = self::get($genKey, '');
        if (is_string($val) && $val !== '') {
            return $val;
        }
        $initial = '1';
        self::set($genKey, $initial, defined('WEEK_IN_SECONDS') ? WEEK_IN_SECONDS : 604800);
        return $initial;
    }

    /**
     * Bump a namespace generation salt (deduplicated per request).
     */
    public static function bumpGeneration(string $namespace): string {
        $ns = sanitize_key($namespace);
        if (isset(self::$bumpedNamespaces[$ns])) {
            return self::getGeneration($ns);
        }
        self::$bumpedNamespaces[$ns] = true;

        $genKey = 'gen_' . $ns;
        $next   = (string) ((int) self::getGeneration($ns) + 1);
        if ((int) $next <= 1) {
            $next = (string) time();
        }
        self::set($genKey, $next, defined('WEEK_IN_SECONDS') ? WEEK_IN_SECONDS : 604800);
        return $next;
    }

    /**
     * Bump all theme cache namespaces (called when Theme Options are saved, reset, or imported).
     */
    public static function bumpAllGenerations(): void {
        self::bumpGeneration('options');
        self::bumpGeneration('menu');
        self::bumpGeneration('search');
    }

    /**
     * Reset request-scoped static caches and deduplication guards (primarily for tests).
     */
    public static function resetRequestState(): void {
        self::$requestCache     = [];
        self::$purgedTags       = [];
        self::$bumpedNamespaces = [];
    }

    /**
     * Build RFC 8288 HTTP `Link:` preload header strings for LiteSpeed Web Server HTTP 103 Early Hints.
     *
     * @return array<int, string>
     */
    public static function buildEarlyHintsLinks(): array {
        if (function_exists('es_is_on') && !es_is_on('perf_early_hints', true)) {
            return [];
        }
        if (!class_exists(AssetManager::class)) {
            return [];
        }

        $resources = AssetManager::collectPreloadResources();
        $links     = [];
        $sanitize  = static function (string $val): string {
            return str_replace(["\r", "\n", '<', '>'], '', trim($val));
        };

        foreach ((array) ($resources['fonts'] ?? []) as $fontUrl) {
            $cleanUrl = $sanitize((string) $fontUrl);
            if ($cleanUrl === '') {
                continue;
            }
            $links[] = '<' . $cleanUrl . '>; rel=preload; as=font; type="font/woff2"; crossorigin';
            if (count($links) >= 2) {
                break;
            }
        }

        $lcp = $resources['lcp_image'] ?? null;
        if (is_array($lcp) && !empty($lcp['url'])) {
            $cleanUrl = $sanitize((string) $lcp['url']);
            if ($cleanUrl !== '') {
                $header = '<' . $cleanUrl . '>; rel=preload; as=image; fetchpriority=high';
                if (!empty($lcp['srcset']) && !empty($lcp['sizes'])) {
                    $srcset = str_replace(['"', "\r", "\n"], '', (string) $lcp['srcset']);
                    $sizes  = str_replace(['"', "\r", "\n"], '', (string) $lcp['sizes']);
                    $header .= '; imagesrcset="' . $srcset . '"; imagesizes="' . $sizes . '"';
                }
                $links[] = $header;
            }
        }

        return array_slice($links, 0, 3);
    }

    /**
     * Send HTTP `Link:` preload headers on public frontend GET/HEAD responses so LiteSpeed Web Server
     * can promote them to HTTP 103 Early Hints and store them in LSCache.
     */
    public function sendEarlyHintsHeaders(): void {
        if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (function_exists('wp_doing_cron') && wp_doing_cron())) {
            return;
        }
        if ((defined('REST_REQUEST') && REST_REQUEST) || is_feed() || is_robots() || is_preview() || is_404()) {
            return;
        }
        $method = strtoupper(sanitize_text_field(wp_unslash((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'))));
        if ($method !== 'GET' && $method !== 'HEAD') {
            return;
        }
        if (headers_sent()) {
            return;
        }

        foreach (self::buildEarlyHintsLinks() as $linkHeader) {
            header('Link: ' . $linkHeader, false);
        }
    }

    /**
     * Resolve semantic LiteSpeed cache tags for the current frontend view.
     *
     * @return array<int, string>
     */
    public static function resolveCurrentLiteSpeedTags(): array {
        $tags = [];
        if (function_exists('is_front_page') && is_front_page()) {
            $tags[] = 'es_home';
        }
        $isShop = (function_exists('is_shop') && is_shop())
            || (function_exists('is_product_taxonomy') && is_product_taxonomy())
            || (function_exists('is_product') && is_product());
        if ($isShop) {
            $tags[] = 'es_shop';
        }
        $isProjects = (function_exists('is_post_type_archive') && is_post_type_archive('projects'))
            || (function_exists('is_tax') && (is_tax('project_type') || is_tax('city')))
            || (function_exists('is_singular') && is_singular('projects'));
        if ($isProjects) {
            $tags[] = 'es_projects';
        }
        $isBlog = (function_exists('is_home') && is_home())
            || (function_exists('is_singular') && is_singular('post'))
            || (function_exists('is_category') && is_category())
            || (function_exists('is_tag') && is_tag());
        if ($isBlog) {
            $tags[] = 'es_blog';
        }
        return array_values(array_unique($tags));
    }

    /**
     * Emit semantic LiteSpeed Cache tags on public frontend views for surgical purging.
     */
    public function emitLiteSpeedTags(): void {
        if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || !function_exists('do_action')) {
            return;
        }
        foreach (self::resolveCurrentLiteSpeedTags() as $tag) {
            do_action('litespeed_tag_add', $tag);
        }
    }

    /**
     * Surgically purge one or more LiteSpeed cache tags (deduplicated per request).
     *
     * @param array<int, string> $tags
     */
    public static function purgeLiteSpeedTags(array $tags): void {
        if (!function_exists('do_action')) {
            return;
        }
        foreach ($tags as $tag) {
            $clean = sanitize_key($tag);
            if ($clean === '' || isset(self::$purgedTags[$clean])) {
                continue;
            }
            self::$purgedTags[$clean] = true;
            do_action('litespeed_purge', $clean);
        }
    }

    /**
     * Resolve a bounded, finite active-state bucket for MegaMenu caching so query strings or
     * deep product URLs never cause unbounded cache cardinality in Redis/Memcached.
     */
    public static function resolveMenuActiveBucket(): string {
        if (function_exists('is_front_page') && is_front_page()) {
            return 'home';
        }
        if (function_exists('is_tax') && is_tax('product_cat')) {
            return 'pcat_' . (int) get_queried_object_id();
        }
        if ((function_exists('is_shop') && is_shop()) || (function_exists('is_product') && is_product()) || (function_exists('is_product_taxonomy') && is_product_taxonomy())) {
            return 'shop';
        }
        if (function_exists('is_tax') && (is_tax('project_type') || is_tax('city'))) {
            return 'projtax_' . (int) get_queried_object_id();
        }
        if ((function_exists('is_post_type_archive') && is_post_type_archive('projects')) || (function_exists('is_singular') && is_singular('projects'))) {
            return 'projects';
        }
        if ((function_exists('is_home') && is_home()) || (function_exists('is_singular') && is_singular('post')) || (function_exists('is_category') && is_category()) || (function_exists('is_tag') && is_tag())) {
            return 'blog';
        }
        if (function_exists('is_page') && is_page()) {
            return 'page_' . (int) get_queried_object_id();
        }
        return 'other';
    }

    /**
     * Render a desktop wp_nav_menu() via Object Cache (Redis/Memcached) with automatic
     * generation-salt invalidation and bounded active-state bucketing.
     *
     * @param array<string, mixed> $menuArgs Arguments passed to wp_nav_menu().
     */
    public static function renderCachedDesktopMenu(array $menuArgs): string {
        $canCache = (!function_exists('es_is_on') || es_is_on('perf_object_cache_menu', true))
            && !is_admin()
            && !(function_exists('is_customize_preview') && is_customize_preview())
            && !(function_exists('es_is_elementor_preview') && es_is_elementor_preview());

        $menuArgs['echo'] = false;

        if (!$canCache) {
            return (string) wp_nav_menu($menuArgs);
        }

        $location = (string) ($menuArgs['theme_location'] ?? 'primary');
        $locale   = function_exists('determine_locale') ? (string) determine_locale() : (function_exists('get_locale') ? (string) get_locale() : 'fa_IR');
        $bucket   = self::resolveMenuActiveBucket();
        $menuGen  = self::getGeneration('menu');
        $optGen   = self::getGeneration('options');
        $cacheKey = 'mega_' . $menuGen . '_' . $optGen . '_' . md5($location . '|' . $locale . '|' . (is_rtl() ? 'rtl' : 'ltr') . '|' . $bucket);

        $cached = self::get($cacheKey, null);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $html = (string) wp_nav_menu($menuArgs);
        if ($html !== '') {
            $ttl = defined('HOUR_IN_SECONDS') ? 6 * HOUR_IN_SECONDS : 21600;
            self::set($cacheKey, $html, $ttl);
        }

        return $html;
    }
}
