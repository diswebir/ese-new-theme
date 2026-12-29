<?php
/**
 * Global Helper Functions for Erfan Sanat Theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

if (!defined('ES_OPTIONS_SCHEMA_VERSION')) {
    define('ES_OPTIONS_SCHEMA_VERSION', '2.0.0');
}

if (!function_exists('es_read_style_css_version')) {
    /**
     * Read the canonical theme Version header directly from `style.css` (immune to PHP OPcache).
     */
    function es_read_style_css_version(string $styleCssPath = ''): string {
        static $cache = [];

        if ($styleCssPath === '') {
            $styleCssPath = dirname(__DIR__) . '/style.css';
        }
        if (isset($cache[$styleCssPath])) {
            return $cache[$styleCssPath];
        }
        if (!is_file($styleCssPath) || !is_readable($styleCssPath)) {
            return $cache[$styleCssPath] = '';
        }

        $header = @file_get_contents($styleCssPath, false, null, 0, 1024);
        if (is_string($header) && preg_match('/^\s*Version:\s*([0-9]+(?:\.[0-9]+)*)/mi', $header, $m)) {
            return $cache[$styleCssPath] = trim($m[1]);
        }

        return $cache[$styleCssPath] = '';
    }
}

if (!function_exists('es_theme_version')) {
    /**
     * Resolve the live active theme version from `style.css` as single source of truth.
     */
    function es_theme_version(): string {
        $themeDir = function_exists('get_template_directory')
            ? (string) get_template_directory()
            : (defined('ERFAN_SANAT_DIR') ? (string) ERFAN_SANAT_DIR : dirname(__DIR__));

        if ($themeDir !== '') {
            $directVer = es_read_style_css_version(rtrim($themeDir, '/\\') . '/style.css');
            if ($directVer !== '') {
                return $directVer;
            }
        }

        if (function_exists('wp_get_theme')) {
            $slug  = function_exists('get_template') ? (string) get_template() : 'ese-new-theme';
            $theme = wp_get_theme($slug);
            if (is_object($theme) && method_exists($theme, 'get')) {
                $wpVer = trim((string) $theme->get('Version'));
                if ($wpVer !== '') {
                    return $wpVer;
                }
            }
        }

        return defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '2.7.8';
    }
}

if (!function_exists('es_defaults_transient_key')) {
    /**
     * Return the version-scoped transient key used to cache flat OptionsSchema defaults
     * so frontend requests never autoload the 450 KB OptionsSchema.php file.
     */
    function es_defaults_transient_key(): string {
        $ver       = defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '2.0';
        $schemaSig = defined('ERFAN_SANAT_DIR')
            ? es_asset_version(ERFAN_SANAT_DIR . '/inc/Admin/OptionsSchema.php')
            : '';
        return 'es_opt_defaults_' . substr(md5($ver . ':' . $schemaSig), 0, 10);
    }
}

if (!function_exists('es_get_schema_defaults')) {
    /**
     * Retrieve flat OptionsSchema default values via static + transient cache
     * without loading OptionsSchema.php on cache-hit frontend requests.
     *
     * @return array<string, mixed>
     */
    function es_get_schema_defaults(bool $clear = false): array {
        static $defaults = null;

        if ($clear) {
            $defaults = null;
            return [];
        }

        if ($defaults !== null) {
            return $defaults;
        }

        $cacheKey = es_defaults_transient_key();
        $canCache = function_exists('get_transient') && function_exists('set_transient');

        if ($canCache) {
            $cached = get_transient($cacheKey);
            if (is_array($cached) && !empty($cached)) {
                return $defaults = $cached;
            }
        }

        if (class_exists('\ErfanSanat\Theme\Admin\OptionsSchema')) {
            $loaded = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
            if (is_array($loaded)) {
                $defaults = $loaded;
                if ($canCache && !empty($loaded)) {
                    set_transient($cacheKey, $loaded, 12 * HOUR_IN_SECONDS);
                }
                return $defaults;
            }
        }

        return $defaults = [];
    }
}

if (!function_exists('es_clear_options_cache')) {
    /**
     * Clear in-memory static cache and derived transients for theme options.
     */
    function es_clear_options_cache(): void {
        es_option('__CLEAR_CACHE__');
        es_get_schema_defaults(true);
        if (function_exists('es_clear_page_url_cache')) {
            es_clear_page_url_cache();
        }
        if (function_exists('es_clear_urban_projects_cache')) {
            es_clear_urban_projects_cache();
        }
        if (class_exists('\ErfanSanat\Theme\Core\FontManager', false)) {
            \ErfanSanat\Theme\Core\FontManager::clearCache();
        }
        if (class_exists('\ErfanSanat\Theme\Navigation\MenuRegistry', false)) {
            \ErfanSanat\Theme\Navigation\MenuRegistry::clearTaxonomyCache();
        }
        if (class_exists('\ErfanSanat\Theme\Admin\SalesExpertManager', false) && method_exists('\ErfanSanat\Theme\Admin\SalesExpertManager', 'clearCache')) {
            \ErfanSanat\Theme\Admin\SalesExpertManager::clearCache();
        }
        if (class_exists('\ErfanSanat\Theme\Core\CacheManager', false)) {
            \ErfanSanat\Theme\Core\CacheManager::bumpAllGenerations();
        }
        if (class_exists('\ErfanSanat\Theme\Core\AssetManager', false) && method_exists('\ErfanSanat\Theme\Core\AssetManager', 'collectPreloadResources')) {
            \ErfanSanat\Theme\Core\AssetManager::collectPreloadResources(true);
        }
        // ADM-04: generated theme-token CSS & admin typography CSS are cached under
        // fixed keys and must be dropped whenever the options change.
        if (function_exists('delete_transient')) {
            delete_transient('es_theme_tokens_css_v2');
            delete_transient('es_theme_tokens_css_v2_el0');
            delete_transient('es_theme_tokens_css_v2_el1');
            delete_transient('es_custom_fonts_css_v1');
            delete_transient('es_admin_typo_css_v1');
            delete_transient('es_admin_pages_scan_v1');
            delete_transient('es_admin_bug_scan_v1');
            delete_transient('es_menu_tax_groups_v1');
            delete_transient(es_defaults_transient_key());
        }
    }
}

if (!function_exists('es_disable_legacy_options_autoload')) {
    /**
     * One-time non-destructive cleanup: mark legacy `erfansanat_theme_options` backup row
     * as autoload='no' once `ese_theme_options` exists so it stops bloating every WP boot.
     */
    function es_disable_legacy_options_autoload(): void {
        global $wpdb;
        if (!isset($wpdb) || !is_object($wpdb) || !isset($wpdb->options) || !method_exists($wpdb, 'update')) {
            return;
        }
        if (!function_exists('get_option') || !is_array(get_option('ese_theme_options', null))) {
            return;
        }
        $wpdb->update(
            $wpdb->options,
            ['autoload' => 'no'],
            ['option_name' => 'erfansanat_theme_options'],
            ['%s'],
            ['%s']
        );
    }
}

if (!function_exists('es_default_footer_badges')) {
    /**
     * Default standard badges rendered in the footer company column
     * (kept in Helpers.php so frontend footer never autoloads OptionsSchema.php).
     *
     * @return array<int, array{enabled: int, label: string}>
     */
    function es_default_footer_badges(): array {
        $tr = static fn(string $text): string => (function_exists('__') && (!function_exists('doing_action') || doing_action('after_setup_theme') || did_action('after_setup_theme')))
            ? __($text, 'erfansanat')
            : $text;

        return [
            ['enabled' => 1, 'label' => 'ISO 9001:2015'],
            ['enabled' => 1, 'label' => 'IP67 / IP68'],
            ['enabled' => 1, 'label' => $tr('کد بین‌المللی GS1')],
            ['enabled' => 1, 'label' => $tr('عرضه در سامانه ستاد')],
        ];
    }
}

if (!function_exists('es_default_footer_quick_links')) {
    /**
     * Default quick access links rendered in the footer quick links column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    function es_default_footer_quick_links(): array {
        $tr = static fn(string $text): string => (function_exists('__') && (!function_exists('doing_action') || doing_action('after_setup_theme') || did_action('after_setup_theme')))
            ? __($text, 'erfansanat')
            : $text;

        return [
            ['enabled' => 1, 'title' => $tr('فروشگاه محصولات'), 'url' => 'shop', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('پروژه‌های اجراشده'), 'url' => 'projects', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('خدمات نورپردازی'), 'url' => 'services', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('مجوزها و افتخارات'), 'url' => 'licenses', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('سوالات متداول'), 'url' => 'faq', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('شرایط گارانتی محصولات'), 'url' => 'warranty', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('فرصت‌های شغلی و استخدام'), 'url' => 'recruitment', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('اخبار و مقالات'), 'url' => 'blog', 'new_tab' => 0],
        ];
    }
}

if (!function_exists('es_default_footer_categories')) {
    /**
     * Default product category links rendered in the footer categories column.
     *
     * @return array<int, array{enabled: int, title: string, url: string, new_tab: int}>
     */
    function es_default_footer_categories(): array {
        $tr = static fn(string $text): string => (function_exists('__') && (!function_exists('doing_action') || doing_action('after_setup_theme') || did_action('after_setup_theme')))
            ? __($text, 'erfansanat')
            : $text;

        return [
            ['enabled' => 1, 'title' => $tr('پوینت لایت پیکسل LED (IP68)'), 'url' => 'point-light', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('ریسه و تزئینات نورپردازی شهری'), 'url' => 'strings-and-lighting-decorations', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('ریسه بلوطی LED هفت‌رنگ'), 'url' => 'ریسه-بلوطی', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('ریسه سوزنی شهری ضدآب (IP68)'), 'url' => 'needle-thread', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('درخت نوری هوشمند (دلسا و آرتام)'), 'url' => 'light-tree', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('المان‌های نورپردازی و خورشیدنما'), 'url' => 'urban-lighting-elements', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('لینیرلایت و والواشر نما'), 'url' => 'wall-washer-inear-light', 'new_tab' => 0],
            ['enabled' => 1, 'title' => $tr('باکس کنترل هوشمند نورپردازی'), 'url' => 'control-box', 'new_tab' => 0],
        ];
    }
}

if (!function_exists('es_maybe_migrate_options')) {
    /**
     * Run one-time, idempotent theme options migration & cleanup (schema v2.0.0).
     * Never writes on 2nd run once version option matches.
     *
     * @param bool $force Re-run migration regardless of stored schema version.
     * @return bool True if DB mutation occurred, false otherwise.
     */
    function es_maybe_migrate_options(bool $force = false): bool {
        if (!function_exists('get_option') || !function_exists('update_option')) {
            return false;
        }

        if (!$force && get_option('ese_theme_options_schema_version', '') === ES_OPTIONS_SCHEMA_VERSION) {
            return false;
        }

        $mutated  = false;
        $savedNew = get_option('ese_theme_options', null);

        if (is_array($savedNew)) {
            $options = $savedNew;
        } else {
            $savedOld = get_option('erfansanat_theme_options', []);
            $options  = is_array($savedOld) ? $savedOld : [];
            if (!empty($options)) {
                $mutated = true;
            }
        }

        // Remove obsolete SMS options per DEC-003 (moved to plugin layer)
        foreach (array_keys($options) as $k) {
            if (is_string($k) && str_starts_with($k, 'sms_')) {
                unset($options[$k]);
                $mutated = true;
            }
        }

        // Repair legacy corrupted prefixes
        if (isset($options['logo_width']) && is_string($options['logo_width']) && str_starts_with($options['logo_width'], 'http://')) {
            $options['logo_width'] = absint(str_replace('http://', '', $options['logo_width'])) ?: 140;
            $mutated = true;
        }
        if (isset($options['topbar_link_text']) && is_string($options['topbar_link_text']) && str_starts_with($options['topbar_link_text'], 'http://')) {
            $options['topbar_link_text'] = str_replace('http://', '', $options['topbar_link_text']);
            $mutated = true;
        }
        if (!empty($options['hero_category_cards']) && is_array($options['hero_category_cards'])) {
            foreach ($options['hero_category_cards'] as $idx => $card) {
                if (is_array($card) && isset($card['icon']) && is_string($card['icon']) && preg_match('#^https?://([a-z0-9_-]+)$#i', $card['icon'], $m)) {
                    $options['hero_category_cards'][$idx]['icon'] = $m[1];
                    $mutated = true;
                }
            }
        }
        if (isset($options['hero_video_url']) && $options['hero_video_url'] === 'images/hero-video.mp4') {
            $staticPath = function_exists('get_theme_file_path') ? get_theme_file_path('assets/images/hero-video.mp4') : '';
            if ($staticPath === '' || !file_exists($staticPath)) {
                $options['hero_video_url'] = '';
                $mutated = true;
            }
        }

        if (isset($options['custom_css']) && is_string($options['custom_css']) && $options['custom_css'] !== '' && class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            $normalizedCss = \ErfanSanat\Theme\Core\FontManager::normalizeLegacyFontUrlsInCss($options['custom_css']);
            if ($normalizedCss !== $options['custom_css']) {
                $options['custom_css'] = $normalizedCss;
                $mutated = true;
            }
        }

        // Consolidate shadowed legacy keys into canonical schema keys when canonical key is empty/unset
        $shadowMap = [
            'specs_tab_title'             => 'spd_specs',
            'projects_archive_title'      => 'arc_prj_title',
            'projects_archive_desc'       => 'arc_prj_desc',
            'project_inquiry_cta'         => 'spr_btn',
            'header_hide_cart_when_empty' => 'header_cart_hide_empty',
            'email_support'               => 'email_contact',
            'spd_features_title'          => 'spd_features',
        ];
        foreach ($shadowMap as $legacyKey => $canonicalKey) {
            if (!empty($options[$legacyKey]) && empty($options[$canonicalKey])) {
                $options[$canonicalKey] = $options[$legacyKey];
                $mutated = true;
            }
        }

        if ($mutated || !is_array($savedNew)) {
            update_option('ese_theme_options', $options);
        }

        es_disable_legacy_options_autoload();
        update_option('ese_theme_options_schema_version', ES_OPTIONS_SCHEMA_VERSION, false);
        es_clear_options_cache();

        return $mutated;
    }
}

if (!defined('ES_OPTIONS_HOME_KEY')) {
    define('ES_OPTIONS_HOME_KEY', 'ese_theme_options_home');
}
if (!defined('ES_OPTIONS_SUBPAGES_KEY')) {
    define('ES_OPTIONS_SUBPAGES_KEY', 'ese_theme_options_subpages');
}

if (!function_exists('es_option_bucket_for_key')) {
    /**
     * Classify a theme option key into its storage bucket to keep the autoloaded
     * `ese_theme_options` row compact (~31 KB instead of ~120 KB) in MySQL & Redis/Memcached `alloptions`.
     *
     * @return string 'core'|'home'|'subpages'
     */
    function es_option_bucket_for_key(string $key): string {
        $subpagePrefixes = [
            'faq_page_',
            'faq_',
            'licenses_',
            'warranty_',
            'recruit_',
            'about_',
            'contact_',
            'services_page_',
        ];
        foreach ($subpagePrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return 'subpages';
            }
        }

        $homePrefixes = [
            'hero_',
            'timeline_',
            'projects_filter_',
            'clients_',
            'services_',
            'standards_',
            'urban_',
            'features_',
            'home_',
            'section_',
            'products_featured_',
            'blog_section_',
            'branches_',
            'cta_',
        ];
        foreach ($homePrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return 'home';
            }
        }

        return 'core';
    }
}

if (!function_exists('es_get_all_saved_options')) {
    /**
     * Load and merge all saved theme option buckets (`core` + `home` + `subpages`) for
     * admin editing, export, import, and full-map reads.
     *
     * @return array<string, mixed>
     */
    function es_get_all_saved_options(): array {
        if (!function_exists('get_option')) {
            return [];
        }
        $core = get_option('ese_theme_options', null);
        if (!is_array($core)) {
            $legacy = get_option('erfansanat_theme_options', []);
            $core   = is_array($legacy) ? $legacy : [];
        }
        $home     = get_option(ES_OPTIONS_HOME_KEY, []);
        $subpages = get_option(ES_OPTIONS_SUBPAGES_KEY, []);

        $merged = [];
        if (is_array($subpages) && !empty($subpages)) {
            $merged = array_merge($merged, $subpages);
        }
        if (is_array($home) && !empty($home)) {
            $merged = array_merge($merged, $home);
        }
        // Core always takes precedence so `pre_option_ese_theme_options` overrides work seamlessly.
        return array_merge($merged, $core);
    }
}

if (!function_exists('es_save_split_options')) {
    /**
     * Persist a full theme options map across autoloaded `core` and non-autoloaded `home`/`subpages`
     * rows so Redis/Memcached `alloptions` stays compact (~31 KB).
     *
     * @param array<string, mixed> $allOptions
     */
    function es_save_split_options(array $allOptions): bool {
        if (!function_exists('update_option')) {
            return false;
        }

        $core     = [];
        $home     = [];
        $subpages = [];

        foreach ($allOptions as $k => $v) {
            $bucket = es_option_bucket_for_key((string) $k);
            if ($bucket === 'subpages') {
                $subpages[$k] = $v;
            } elseif ($bucket === 'home') {
                $home[$k] = $v;
            } else {
                $core[$k] = $v;
            }
        }

        // Write lazy buckets FIRST (autoload=false) so no data is ever lost if interrupted.
        update_option(ES_OPTIONS_HOME_KEY, $home, false);
        update_option(ES_OPTIONS_SUBPAGES_KEY, $subpages, false);
        update_option('ese_theme_options', $core, true);

        return true;
    }
}

if (!function_exists('es_maybe_split_options_autoload')) {
    /**
     * Idempotent, non-destructive one-time migration splitting legacy monolithic `ese_theme_options`
     * into autoloaded `core` (~31 KB) + non-autoloaded `home` & `subpages` buckets.
     */
    function es_maybe_split_options_autoload(bool $force = false): bool {
        if (!function_exists('get_option') || !function_exists('update_option')) {
            return false;
        }
        if (!$force && get_option('ese_options_split_v1', '') === '1') {
            return false;
        }

        $rawCore = get_option('ese_theme_options', null);
        if (!is_array($rawCore) || empty($rawCore)) {
            return false;
        }

        $needsSplit = false;
        foreach ($rawCore as $k => $_unused) {
            if (es_option_bucket_for_key((string) $k) !== 'core') {
                $needsSplit = true;
                break;
            }
        }

        if ($needsSplit) {
            $merged = es_get_all_saved_options();
            es_save_split_options($merged);
            if (function_exists('es_clear_options_cache')) {
                es_clear_options_cache();
            }
        }

        update_option('ese_options_split_v1', '1', false);
        return $needsSplit;
    }
}

if (!function_exists('es_option')) {
    /**
     * Get theme option with static in-memory caching, lazy bucket reads, and dot notation support.
     * Pure read path (never triggers update_option).
     *
     * @param string $key     Option key (supports dot notation, e.g., 'header.logo').
     * @param mixed  $default Default fallback value if option is not set.
     * @return mixed
     */
    function es_option(string $key = '', mixed $default = null): mixed {
        static $options        = null;
        static $homeOptions    = null;
        static $subpageOptions = null;

        if ($key === '__CLEAR_CACHE__') {
            $options        = null;
            $homeOptions    = null;
            $subpageOptions = null;
            return true;
        }

        if ($options === null) {
            $savedNew = function_exists('get_option') ? get_option('ese_theme_options', null) : null;
            if (is_array($savedNew)) {
                $options = $savedNew;
            } else {
                $savedOld = function_exists('get_option') ? get_option('erfansanat_theme_options', []) : [];
                $options  = is_array($savedOld) ? $savedOld : [];
            }
        }

        if ($key === '') {
            if ($homeOptions === null) {
                $h = function_exists('get_option') ? get_option(ES_OPTIONS_HOME_KEY, []) : [];
                $homeOptions = is_array($h) ? $h : [];
            }
            if ($subpageOptions === null) {
                $s = function_exists('get_option') ? get_option(ES_OPTIONS_SUBPAGES_KEY, []) : [];
                $subpageOptions = is_array($s) ? $s : [];
            }
            return array_merge($subpageOptions, $homeOptions, $options);
        }

        if (str_contains($key, '.')) {
            $segments = explode('.', $key);
            $current  = $options;

            foreach ($segments as $segment) {
                if (is_array($current) && array_key_exists($segment, $current)) {
                    $current = $current[$segment];
                } else {
                    return $default;
                }
            }

            return $current !== null ? $current : $default;
        }

        // Primary autoloaded bucket always wins (preserves pre_option_ese_theme_options filters & overrides).
        if (array_key_exists($key, $options) && $options[$key] !== null) {
            return $options[$key];
        }

        // Lazy-load non-autoloaded bucket ONLY when a key belonging to that bucket is requested.
        $bucket = es_option_bucket_for_key($key);
        if ($bucket === 'home') {
            if ($homeOptions === null) {
                $h = function_exists('get_option') ? get_option(ES_OPTIONS_HOME_KEY, []) : [];
                $homeOptions = is_array($h) ? $h : [];
            }
            if (array_key_exists($key, $homeOptions) && $homeOptions[$key] !== null) {
                return $homeOptions[$key];
            }
        } elseif ($bucket === 'subpages') {
            if ($subpageOptions === null) {
                $s = function_exists('get_option') ? get_option(ES_OPTIONS_SUBPAGES_KEY, []) : [];
                $subpageOptions = is_array($s) ? $s : [];
            }
            if (array_key_exists($key, $subpageOptions) && $subpageOptions[$key] !== null) {
                return $subpageOptions[$key];
            }
        }

        if ($default === null) {
            $schemaDefaults = es_get_schema_defaults();
            if (array_key_exists($key, $schemaDefaults)) {
                return $schemaDefaults[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('es_opt')) {
    /**
     * Alias for es_option.
     */
    function es_opt(string $key = '', mixed $default = null): mixed {
        return es_option($key, $default);
    }
}

if (!function_exists('es_resolve_card_style')) {
    /**
     * Resolve a card style option for a specific section/page, falling back to a global style option.
     */
    function es_resolve_card_style(string $contextKey, string $fallbackKey, string $default = 'card-1'): string {
        $contextVal = function_exists('es_opt') ? (string) es_opt($contextKey, 'inherit') : 'inherit';
        if ($contextVal !== '' && $contextVal !== 'inherit') {
            return $contextVal;
        }
        $fallbackVal = function_exists('es_opt') ? (string) es_opt($fallbackKey, $default) : $default;
        return $fallbackVal !== '' ? $fallbackVal : $default;
    }
}

if (!function_exists('es_blog_layout_classes')) {
    /**
     * Build validated CSS container classes for blog listing layouts.
     *
     * @param string     $layout  grid|carousel|masonry|magazine
     * @param int|string $columns 2|3|4
     * @param string     $context home|archive
     * @return string
     */
    function es_blog_layout_classes(string $layout = 'grid', int|string $columns = 4, string $context = 'home'): string {
        $allowedLayouts = $context === 'archive'
            ? ['grid', 'masonry', 'magazine']
            : ['grid', 'carousel', 'masonry', 'magazine'];
        if (!in_array($layout, $allowedLayouts, true)) {
            $layout = 'grid';
        }
        $cols = (int) $columns;
        if (!in_array($cols, [2, 3, 4], true)) {
            $cols = $context === 'archive' ? 3 : 4;
        }
        return 'ese-blog-layout ese-blog-layout--' . $layout . ' ese-blog-cols-' . $cols;
    }
}

if (!function_exists('es_is_on')) {
    /**
     * Check if a toggle option is enabled (true/1).
     * Properly distinguishes explicit '0'/false/'off'/'no' from unset keys.
     */
    function es_is_on(string $key, bool $default = false): bool {
        $val = es_opt($key, null);
        if ($val === null || $val === '') {
            return $default;
        }
        if (is_bool($val)) {
            return $val;
        }
        $normalized = strtolower(trim((string) $val));
        return !in_array($normalized, ['0', 'false', 'off', 'no'], true);
    }
}

if (!function_exists('es_rows')) {
    /**
     * Get repeater option rows as array.
     * Respects deliberately emptied repeaters (returns [] rather than reverting to defaults).
     */
    function es_rows(string $key, ?array $default = null): array {
        $val = es_opt($key, $default);
        if (is_string($val)) {
            if (trim($val) === '') {
                return [];
            }
            $decoded = json_decode($val, true);
            $val = is_array($decoded) ? $decoded : [];
        }
        if (is_array($val)) {
            return array_values($val);
        }
        return is_array($default) ? $default : [];
    }
}

if (!function_exists('es_row')) {
    /**
     * Get a field value from a repeater row.
     */
    function es_row(array $row, string $key, mixed $default = ''): mixed {
        return isset($row[$key]) && $row[$key] !== '' ? $row[$key] : $default;
    }
}

if (!function_exists('es_clean_phone')) {
    /**
     * Clean and standardize telephone number for tel: links.
     */
    function es_clean_phone(string $phone): string {
        if (empty($phone)) {
            return '';
        }
        $phone   = (string) preg_replace('/\([^)]*\)/u', '', $phone);
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $phone   = str_replace($persian, $latin, $phone);
        $phone   = str_replace($arabic, $latin, $phone);
        return (string) preg_replace('/[^0-9+]/', '', $phone);
    }
}

if (!function_exists('es_set_option')) {
    /**
     * Programmatically update a single theme option in its designated storage bucket and invalidate caches.
     */
    function es_set_option(string $key, mixed $value): bool {
        $bucket     = es_option_bucket_for_key($key);
        $optionName = $bucket === 'subpages'
            ? ES_OPTIONS_SUBPAGES_KEY
            : ($bucket === 'home' ? ES_OPTIONS_HOME_KEY : 'ese_theme_options');
        $autoload   = ($bucket === 'core');

        $options = function_exists('get_option') ? get_option($optionName, []) : [];
        if (!is_array($options)) {
            $options = [];
        }

        $options[$key] = $value;
        $result = update_option($optionName, $options, $autoload);

        // If key moved from legacy core row into a lazy bucket, prune stale duplicate from core row
        if ($bucket !== 'core' && function_exists('get_option')) {
            $core = get_option('ese_theme_options', []);
            if (is_array($core) && array_key_exists($key, $core)) {
                unset($core[$key]);
                update_option('ese_theme_options', $core, true);
            }
        }

        es_clear_options_cache();
        return (bool) $result;
    }
}

if (!function_exists('es_product_compliance')) {
    /**
     * IP rating and certifications a product actually declares (no theme-wide defaults).
     *
     * IP: attribute pa_ip-rating / pa_ip, else meta ip_rating (same order as the shop filter index).
     * Certifications: attribute pa_certification / pa_certifications / pa_standard, else meta
     * certifications / _es_certifications. Comma, pipe, slash or Persian comma separated lists are
     * joined with " · ". Each value is '' when the product has none, so callers hide the UI.
     *
     * @param object|null $product WC_Product (anything with get_attribute()).
     * @return array{ip: string, certs: string}
     */
    function es_product_compliance(int $productId, ?object $product = null): array {
        $attr = static function (array $keys) use ($product): string {
            if (!$product || !method_exists($product, 'get_attribute')) {
                return '';
            }
            foreach ($keys as $key) {
                $val = (string) $product->get_attribute($key);
                if (trim($val) !== '') {
                    return $val;
                }
            }
            return '';
        };
        $meta = static function (array $keys) use ($productId): string {
            if ($productId <= 0 || !function_exists('get_post_meta')) {
                return '';
            }
            foreach ($keys as $key) {
                $val = get_post_meta($productId, $key, true);
                if (is_scalar($val) && trim((string) $val) !== '') {
                    return (string) $val;
                }
            }
            return '';
        };
        $clean = static function (string $raw): string {
            $raw   = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($raw) : strip_tags($raw);
            $parts = preg_split('/\s*(?:[,|،]|\s\/\s)\s*/u', trim($raw)) ?: [];
            $parts = array_values(array_filter(array_map('trim', $parts), static fn(string $p): bool => $p !== ''));
            return implode(' · ', $parts);
        };

        $ip    = $attr(['pa_ip-rating', 'pa_ip']) ?: $meta(['ip_rating']);
        $certs = $attr(['pa_certification', 'pa_certifications', 'pa_standard']) ?: $meta(['certifications', '_es_certifications']);

        return ['ip' => $clean($ip), 'certs' => $clean($certs)];
    }
}

if (!function_exists('es_fa_num')) {
    /**
     * Convert Latin or Arabic digits in string/number to Persian digits.
     */
    function es_fa_num(string|int|float $input): string {
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $str = (string) $input;
        $str = str_replace($latin, $persian, $str);
        return str_replace($arabic, $persian, $str);
    }
}

if (!function_exists('es_to_persian_digits')) {
    /**
     * Convert Latin or Arabic digits to Persian digits (direct wrapper around es_fa_num).
     */
    function es_to_persian_digits(string|int|float $input): string {
        return es_fa_num($input);
    }
}

if (!function_exists('es_ascii_digits')) {
    /**
     * Normalize Persian/Arabic-Indic digits to ASCII digits.
     *
     * Used wherever a machine-readable value (GTIN, postal code, national code,
     * post IDs) must round-trip through JSON-LD, URLs or API calls. Everything
     * that is not a digit is preserved untouched, and leading zeros survive.
     */
    function es_ascii_digits(string|int|float $input): string {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($arabic, $latin, str_replace($persian, $latin, (string) $input));
    }
}

if (!function_exists('es_is_valid_gtin')) {
    /**
     * Validate a GTIN (GTIN-8/12/13/14) length and GS1 mod-10 check digit.
     *
     * Input is digit-normalized first so Persian keyboards do not break a
     * perfectly good barcode value.
     */
    function es_is_valid_gtin(string|int $input): bool {
        $digits = trim(es_ascii_digits($input));

        if (!preg_match('/^\d{8}$|^\d{12}$|^\d{13}$|^\d{14}$/', $digits)) {
            return false;
        }

        if (preg_match('/^0+$/', $digits)) {
            return false;
        }

        $check  = (int) $digits[strlen($digits) - 1];
        $body   = substr($digits, 0, -1);
        $sum    = 0;
        $weight = 3;

        for ($i = strlen($body) - 1; $i >= 0; $i--) {
            $sum += ((int) $body[$i]) * $weight;
            $weight = $weight === 3 ? 1 : 3;
        }

        return ((10 - ($sum % 10)) % 10) === $check;
    }
}

if (!function_exists('es_normalize_gtin')) {
    /**
     * Return the ASCII GTIN when it is valid, an empty string otherwise.
     *
     * Invalid values are dropped instead of being published in JSON-LD, because
     * a broken `gtin` fails Google's Rich Results validation.
     */
    function es_normalize_gtin(string|int $input): string {
        $digits = trim(es_ascii_digits($input));

        return es_is_valid_gtin($digits) ? $digits : '';
    }
}

if (!function_exists('es_is_wc_active')) {
    /**
     * Check if WooCommerce is active and loaded.
     */
    function es_is_wc_active(): bool {
        return class_exists('WooCommerce');
    }
}

if (!function_exists('es_wc_cart_count')) {
    /**
     * Safely get current WooCommerce cart items count.
     */
    function es_wc_cart_count(): int {
        return (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
    }
}

if (!function_exists('es_wc_cart_subtotal')) {
    /**
     * Safely get formatted WooCommerce cart subtotal.
     */
    function es_wc_cart_subtotal(): string {
        if (function_exists('WC') && WC()->cart) {
            return (string) WC()->cart->get_cart_subtotal();
        }
        return '۰ تومان';
    }
}

if (!function_exists('es_wc_cart_url')) {
    /**
     * Safely get WooCommerce cart URL.
     */
    function es_wc_cart_url(): string {
        return function_exists('wc_get_cart_url') ? wc_get_cart_url() : (function_exists('home_url') ? home_url('/cart/') : '/cart/');
    }
}

if (!function_exists('es_wc_checkout_url')) {
    /**
     * Safely get WooCommerce checkout URL.
     */
    function es_wc_checkout_url(): string {
        return function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : (function_exists('home_url') ? home_url('/checkout/') : '/checkout/');
    }
}

if (!function_exists('es_wc_account_url')) {
    /**
     * Safely get WooCommerce My Account URL or specific endpoint URL.
     */
    function es_wc_account_url(string $endpoint = ''): string {
        if (function_exists('wc_get_account_endpoint_url') && $endpoint !== '') {
            return wc_get_account_endpoint_url($endpoint);
        }
        if (function_exists('wc_get_page_permalink')) {
            $base = wc_get_page_permalink('myaccount');
            return $endpoint !== '' ? rtrim($base, '/') . '/' . ltrim($endpoint, '/') : $base;
        }
        $fallback = function_exists('home_url') ? home_url('/my-account/') : '/my-account/';
        return $endpoint !== '' ? rtrim($fallback, '/') . '/' . ltrim($endpoint, '/') : $fallback;
    }
}

if (!function_exists('es_wc_page_url')) {
    /**
     * Safely get WooCommerce page permalink.
     */
    function es_wc_page_url(string $page, string $fallback = ''): string {
        if (function_exists('wc_get_page_permalink')) {
            $url = wc_get_page_permalink($page);
            if (!empty($url)) {
                return $url;
            }
        }
        if ($fallback !== '') {
            return $fallback;
        }
        return function_exists('home_url') ? home_url('/' . ltrim($page, '/') . '/') : '/' . ltrim($page, '/');
    }
}

if (!function_exists('es_wc_product')) {
    /**
     * Safely get a WooCommerce product instance.
     */
    function es_wc_product(int|WP_Post|null $product = null): mixed {
        if (function_exists('wc_get_product')) {
            return wc_get_product($product);
        }
        return null;
    }
}

if (!function_exists('es_wc_endpoint_url')) {
    /**
     * Safely get endpoint URL for WooCommerce endpoints.
     */
    function es_wc_endpoint_url(string $endpoint, string $value = '', string $permalink = ''): string {
        if (function_exists('wc_get_endpoint_url')) {
            return wc_get_endpoint_url($endpoint, $value, $permalink);
        }
        if ($permalink === '') {
            $permalink = function_exists('home_url') ? home_url('/my-account/') : '/my-account/';
        }
        return rtrim($permalink, '/') . '/' . trim($endpoint, '/') . ($value !== '' ? '/' . trim($value, '/') : '');
    }
}

if (!function_exists('es_wc_format_price')) {
    /**
     * Safely format price using WooCommerce or fallback.
     */
    function es_wc_format_price(float|int|string $price, array $args = []): string {
        if (function_exists('wc_price') && is_numeric($price)) {
            return wc_price((float) $price, $args);
        }
        $val = is_numeric($price) ? number_format((float) $price) : (string) $price;
        return (function_exists('es_to_persian_digits') ? es_to_persian_digits($val) : $val) . ' تومان';
    }
}

if (!function_exists('es_wc_order_status_name')) {
    /**
     * Safely get localized order status name.
     */
    function es_wc_order_status_name(string $status): string {
        if (function_exists('wc_get_order_status_name')) {
            return wc_get_order_status_name($status);
        }
        $map = [
            'completed'  => 'تکمیل شده',
            'processing' => 'در حال انجام',
            'on-hold'    => 'در انتظار بررسی',
            'pending'    => 'در انتظار پرداخت',
            'cancelled'  => 'لغو شده',
            'refunded'   => 'مسترد شده',
            'failed'     => 'ناموفق',
        ];
        $clean = str_replace('wc-', '', $status);
        return $map[$clean] ?? $status;
    }
}

if (!function_exists('es_gregorian_to_jalali')) {
    /**
     * Convert Gregorian date to Jalali (Solar Hijri) date array [year, month, day].
     */
    function es_gregorian_to_jalali(int $gy, int $gm, int $gd): array {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + (int) (($gy2 + 3) / 4) - (int) (($gy2 + 99) / 100) + (int) (($gy2 + 399) / 400) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * (int) ($days / 12053);
        $days %= 12053;
        $jy += 4 * (int) ($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int) ($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }
}

if (!function_exists('es_persian_date')) {
    /**
     * Format a timestamp or date string into standard Persian (Jalali) date respecting WP timezone.
     */
    function es_persian_date(int|string $timestamp = 'now', string $format = 'j F Y'): string {
        if ($timestamp === 'now' || $timestamp === '') {
            $ts = function_exists('current_time') ? (int) current_time('timestamp', true) : time();
        } elseif (is_string($timestamp) && !is_numeric($timestamp)) {
            $ts = strtotime($timestamp) ?: time();
        } else {
            $ts = (int) $timestamp ?: time();
        }

        if (function_exists('wp_date')) {
            $gy = (int) wp_date('Y', $ts);
            $gm = (int) wp_date('n', $ts);
            $gd = (int) wp_date('j', $ts);
        } else {
            $gy = (int) gmdate('Y', $ts);
            $gm = (int) gmdate('n', $ts);
            $gd = (int) gmdate('j', $ts);
        }

        [$jy, $jm, $jd] = es_gregorian_to_jalali($gy, $gm, $gd);

        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
            5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
            9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
        ];

        $faDay     = es_fa_num($jd);
        $faYear    = es_fa_num($jy);
        $monthName = $months[$jm] ?? '';

        if ($format === 'F Y') {
            return "{$monthName} {$faYear}";
        }
        if ($format === 'Y') {
            return $faYear;
        }
        return "{$faDay} {$monthName} {$faYear}";
    }
}

if (!function_exists('es_asset_version')) {
    /**
     * Return a deterministic 10-char hex version stamp for a local asset file (#61)
     * using lightweight stat metadata (mtime + size) instead of full-file content hashing.
     */
    function es_asset_version(string $filePath): string {
        static $hashes = [];
        if (isset($hashes[$filePath])) {
            return $hashes[$filePath];
        }
        if ($filePath !== '' && is_file($filePath)) {
            $mtime = @filemtime($filePath);
            $size  = @filesize($filePath);
            if ($mtime !== false && $size !== false) {
                return $hashes[$filePath] = substr(md5($mtime . ':' . $size), 0, 10);
            }
        }
        $fallback = function_exists('es_theme_version')
            ? es_theme_version()
            : (defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '2.7.8');
        return $hashes[$filePath] = $fallback;
    }
}

if (!function_exists('es_asset')) {
    /**
     * Return asset URL with deterministic content-hash cache-busting, supporting child theme overrides.
     */
    function es_asset(string $path): string {
        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'assets/')) {
            $cleanPath = substr($cleanPath, 7);
        }

        // Prefer optimized .webp asset sibling automatically when requesting theme JPG/PNG under images/
        if (preg_match('/^images\/.*\.(jpe?g|png)$/i', $cleanPath)) {
            $webpCandidate = (string) preg_replace('/\.(jpe?g|png)$/i', '.webp', $cleanPath);
            $webpRelPath   = 'assets/' . $webpCandidate;
            $webpFullPath  = function_exists('get_theme_file_path') ? get_theme_file_path($webpRelPath) : (ERFAN_SANAT_DIR . '/' . $webpRelPath);
            if (is_file($webpFullPath)) {
                $cleanPath = $webpCandidate;
            }
        }

        $relPath  = 'assets/' . $cleanPath;
        $fullPath = function_exists('get_theme_file_path') ? get_theme_file_path($relPath) : (ERFAN_SANAT_DIR . '/' . $relPath);
        $url      = function_exists('get_theme_file_uri') ? get_theme_file_uri($relPath) : (ERFAN_SANAT_ASSETS . '/' . $cleanPath);

        if (file_exists($fullPath)) {
            $version = es_asset_version($fullPath);
            return add_query_arg('v', $version, $url);
        }

        return $url;
    }
}

if (!function_exists('es_resolve_url')) {
    /**
     * Safely resolve URLs, anchors, tel/mailto, root-relative routes, and relative theme assets.
     */
    function es_resolve_url(string $url, string $default = ''): string {
        $trimmed = trim($url);
        if ($trimmed === '') {
            $trimmed = trim($default);
        }
        if ($trimmed === '') {
            return '';
        }

        $decodedSchemeCheck = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decodedNoCtrl      = preg_replace('/[\x00-\x20]+/', '', $decodedSchemeCheck) ?? $decodedSchemeCheck;
        if (
            preg_match('/^\s*(javascript|data|vbscript):/i', $decodedSchemeCheck) ||
            preg_match('/^(javascript|data|vbscript):/i', $decodedNoCtrl)
        ) {
            return '';
        }

        if (str_starts_with($trimmed, '#') || preg_match('/^(tel|mailto|sms|geo|whatsapp|tg):/i', $trimmed)) {
            return $trimmed;
        }

        if (preg_match('#^(https?:)?//#i', $trimmed)) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/')) {
            return function_exists('home_url') ? home_url($trimmed) : $trimmed;
        }

        // A full address typed without its scheme (new.erfansanat.com/product_cat/...)
        // must not be glued onto home_url(), which produced /new.erfansanat.com/... 404s.
        if (
            preg_match('#^((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+([a-z]{2,}))(?::\d+)?(?:[/?\#]|$)#i', $trimmed, $hostMatch)
            && !preg_match('/^(html?|php|jpe?g|png|webp|avif|gif|svg|ico|mp4|webm|pdf|woff2?|ttf|otf|css|js|json|txt|xml|zip|rar|dwg)$/i', $hostMatch[2])
        ) {
            $homeParts = function_exists('home_url') ? (array) parse_url((string) home_url('/')) : [];
            $sameSite  = strcasecmp(preg_replace('/^www\./i', '', $hostMatch[1]), preg_replace('/^www\./i', '', (string) ($homeParts['host'] ?? ''))) === 0;
            return (($sameSite && !empty($homeParts['scheme'])) ? $homeParts['scheme'] : 'https') . '://' . $trimmed;
        }

        // Asset files inside assets/, fonts/, or images/
        if (
            str_starts_with($trimmed, 'images/') ||
            str_starts_with($trimmed, 'fonts/') ||
            str_starts_with($trimmed, 'assets/') ||
            preg_match('/\.(jpg|jpeg|png|webp|gif|svg|ico|mp4|webm|pdf|woff2?|ttf|otf)$/i', $trimmed)
        ) {
            $assetRel = str_starts_with($trimmed, 'assets/') ? substr($trimmed, 7) : $trimmed;
            if (preg_match('/\.(woff2?|ttf|otf)$/i', $assetRel) && !str_starts_with($assetRel, 'fonts/') && !str_contains($assetRel, '/')) {
                $assetRel = 'fonts/' . $assetRel;
            } elseif (!str_starts_with($assetRel, 'images/') && !str_starts_with($assetRel, 'fonts/') && !str_contains($assetRel, '/')) {
                $assetRel = 'images/' . $assetRel;
            }
            return es_asset($assetRel);
        }

        if (str_ends_with(strtolower($trimmed), '.html')) {
            $trimmed = substr($trimmed, 0, -5) . '/';
        }

        return function_exists('home_url') ? home_url('/' . ltrim($trimmed, '/')) : '/' . ltrim($trimmed, '/');
    }
}

if (!function_exists('es_filter_upload_output_format')) {
    /**
     * Save JPEG/PNG uploads (and their sub-sizes) as WebP when the server's image editor supports it.
     * Turn off with the theme option img_webp_on_upload or the erfansanat_webp_uploads filter.
     *
     * @param array<string, string> $formats
     * @return array<string, string>
     */
    function es_filter_upload_output_format(array $formats): array {
        $enabled = function_exists('es_is_on') ? es_is_on('img_webp_on_upload', true) : true;
        if (!apply_filters('erfansanat_webp_uploads', $enabled)
            || !function_exists('wp_image_editor_supports')
            || !wp_image_editor_supports(['mime_type' => 'image/webp'])) {
            return $formats;
        }
        $formats['image/jpeg'] = 'image/webp';
        $formats['image/png']  = 'image/webp';
        return $formats;
    }
    if (function_exists('add_filter')) {
        add_filter('image_editor_output_format', 'es_filter_upload_output_format');
    }
}

if (!function_exists('es_build_llms_txt')) {
    /**
     * Contents of /llms.txt (llmstxt.org format): site name, summary, main sections.
     */
    function es_build_llms_txt(): string {
        $name    = trim((string) get_bloginfo('name')) ?: 'عرفان صنعت اصفهان';
        $summary = function_exists('es_opt') ? trim((string) es_opt('site_tagline', '')) : '';
        if ($summary === '') {
            $summary = trim((string) get_bloginfo('description')) ?: 'طراحی و تولید تجهیزات نورپردازی شهری و صنعتی';
        }
        $shopUrl = function_exists('wc_get_page_id') && (int) wc_get_page_id('shop') > 0
            ? (string) get_permalink((int) wc_get_page_id('shop'))
            : home_url('/shop/');
        $sections = [
            'محصولات'       => $shopUrl,
            'پروژه‌ها'       => (function_exists('get_post_type_archive_link') ? (string) get_post_type_archive_link('projects') : '') ?: home_url('/projects/'),
            'مقالات'        => ((int) get_option('page_for_posts') > 0 ? (string) get_permalink((int) get_option('page_for_posts')) : '') ?: home_url('/blog/'),
            'درباره ما'     => home_url('/about/'),
            'تماس'          => home_url('/contact/'),
            'سوالات متداول' => home_url('/faq/'),
        ];
        $lines = ['# ' . $name, '', '> ' . $summary, '', '## بخش‌های اصلی', ''];
        foreach ((array) apply_filters('erfansanat_llms_txt_sections', $sections) as $label => $url) {
            $lines[] = '- [' . $label . '](' . $url . ')';
        }
        $lines[] = '';
        $lines[] = '## نقشه سایت';
        $lines[] = '';
        $lines[] = '- [Sitemap](' . home_url('/wp-sitemap.xml') . ')';
        return implode("\n", $lines) . "\n";
    }

    /**
     * Serve /llms.txt when no physical file exists in the web root.
     */
    function es_maybe_serve_llms_txt(): void {
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if ($path !== '/llms.txt') {
            return;
        }
        status_header(200);
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo es_build_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text.
        exit;
    }
    if (function_exists('add_action')) {
        add_action('parse_request', 'es_maybe_serve_llms_txt', 0);
    }
}

if (!function_exists('es_buy_button_text')) {
    /**
     * Label of the online add-to-cart button. One meaning only: it adds to the cart.
     * The old default (which mixed cart and pro-forma) is upgraded even when it was saved.
     */
    function es_buy_button_text(): string {
        $label = function_exists('es_opt') ? trim((string) (es_opt('spd_btn', '') ?: es_opt('btn_buy_text', ''))) : '';
        if ($label === '' || $label === 'افزودن به سبد خرید و ' . 'پیش‌فاکتور') {
            $label = 'افزودن به سبد خرید';
        }
        return $label;
    }
}

if (!function_exists('es_repair_doubled_host_urls')) {
    /**
     * Repair URLs saved with a domain glued after another one
     * (https://site.com/new.erfansanat.com/shop/ → https://new.erfansanat.com/shop/), recursively.
     *
     * @param mixed $value Option value (string or nested array).
     * @return mixed
     */
    function es_repair_doubled_host_urls(mixed $value): mixed {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = es_repair_doubled_host_urls($v);
            }
            return $value;
        }
        if (!is_string($value) || !preg_match('#^https?://[^/\s]+/((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+([a-z]{2,}))(/\S*)?$#i', $value, $m)) {
            return $value;
        }
        if (preg_match('/^(html?|php|jpe?g|png|webp|avif|gif|svg|ico|mp4|webm|pdf|woff2?|ttf|otf|css|js|json|txt|xml|zip|rar|dwg)$/i', $m[2])) {
            return $value;
        }
        return 'https://' . $m[1] . ($m[3] ?? '');
    }
}

if (!function_exists('es_repair_saved_doubled_host_urls')) {
    /**
     * One-time repair of theme options saved with doubled-host links (runs once, then flags itself done).
     */
    function es_repair_saved_doubled_host_urls(): void {
        if (get_option('ese_doubled_host_repair') === '1') {
            return;
        }
        foreach (['ese_theme_options', 'erfansanat_theme_options', ES_OPTIONS_HOME_KEY, ES_OPTIONS_SUBPAGES_KEY] as $optionKey) {
            $saved = get_option($optionKey, null);
            if (!is_array($saved)) {
                continue;
            }
            $repaired = es_repair_doubled_host_urls($saved);
            if ($repaired !== $saved) {
                update_option($optionKey, $repaired);
            }
        }
        update_option('ese_doubled_host_repair', '1', false);
        if (function_exists('es_option')) {
            es_option('__CLEAR_CACHE__');
        }
    }
    if (function_exists('add_action')) {
        add_action('admin_init', 'es_repair_saved_doubled_host_urls');
    }
}

if (!function_exists('es_fallback_image')) {
    /**
     * Return safe configured fallback image URL or built-in theme image asset.
     */
    function es_fallback_image(): string {
        $configured = function_exists('es_opt') ? (string) es_opt('img_fallback', '') : '';
        if ($configured !== '') {
            $resolved = es_resolve_url($configured, '');
            if ($resolved !== '') {
                return $resolved;
            }
        }
        return es_asset('images/hero.webp');
    }
}

if (!function_exists('es_get_allowed_video_iframe_tags')) {
    /**
     * Allowed HTML tags and attributes for project video iframes.
     *
     * @return array<string, array<string, bool>>
     */
    function es_get_allowed_video_iframe_tags(): array {
        return [
            'iframe' => [
                'src'             => true,
                'width'           => true,
                'height'          => true,
                'frameborder'     => true,
                'allowfullscreen' => true,
                'allow'           => true,
                'title'           => true,
                'loading'         => true,
                'class'           => true,
            ],
        ];
    }
}

if (!function_exists('es_sanitize_video_iframe')) {
    /**
     * Sanitize an HTML iframe embed string and verify it retains a valid, allowlisted http(s) or protocol-relative src.
     */
    function es_sanitize_video_iframe(string $rawIframe): string {
        $trimmed = trim($rawIframe);
        if ($trimmed === '' || stripos($trimmed, '<iframe') === false) {
            return '';
        }

        $clean = function_exists('wp_kses')
            ? wp_kses($trimmed, es_get_allowed_video_iframe_tags())
            : '';

        if ($clean === '' || !preg_match('/(<iframe\b[^>]*>)(.*?)<\/iframe>/is', $clean, $iframeMatch)) {
            return '';
        }

        if (stripos($iframeMatch[2], '<iframe') !== false) {
            return '';
        }

        $openTag = $iframeMatch[1];
        if (!preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $openTag, $srcMatch)) {
            return '';
        }

        $src = trim($srcMatch[1]);
        if (!preg_match('#^(https?:)?//#i', $src)) {
            return '';
        }

        $decodedSrc = html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_contains($src, '\\') || str_contains($decodedSrc, '\\')) {
            return '';
        }

        $withoutScheme = preg_replace('#^(?:https?:)?//#i', '', $decodedSrc);
        $authority     = preg_split('#[/?\#]#', (string) $withoutScheme, 2)[0] ?? '';
        if ($authority === '' || str_contains($authority, '@')) {
            return '';
        }

        if (function_exists('esc_url_raw') && esc_url_raw($src, ['http', 'https']) === '') {
            return '';
        }

        $parts = function_exists('wp_parse_url') ? wp_parse_url($src) : parse_url($src);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }

        $parsedHost = $parts['host'] ?? '';
        $host       = strtolower(trim((string) $parsedHost, '.'));
        if ($host === '') {
            return '';
        }

        $allowedDomains = ['aparat.com', 'youtube.com', 'youtube-nocookie.com', 'vimeo.com'];
        $siteHostRaw    = function_exists('home_url')
            ? (function_exists('wp_parse_url') ? wp_parse_url((string) home_url(), PHP_URL_HOST) : parse_url((string) home_url(), PHP_URL_HOST))
            : '';
        $siteHost = strtolower(trim((string) $siteHostRaw, '.'));

        $hostAllowed = ($siteHost !== '' && $host === $siteHost);
        if (!$hostAllowed) {
            foreach ($allowedDomains as $domain) {
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    $hostAllowed = true;
                    break;
                }
            }
        }

        if (!$hostAllowed) {
            return '';
        }

        return $openTag . '</iframe>';
    }
}

if (!function_exists('es_detect_video_mime_type')) {
    /**
     * Detect HTML5 video MIME type from a media URL path.
     */
    function es_detect_video_mime_type(string $url): string {
        $path = function_exists('wp_parse_url') ? wp_parse_url($url, PHP_URL_PATH) : parse_url($url, PHP_URL_PATH);
        $ext  = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        return match ($ext) {
            'mp4', 'm4v' => 'video/mp4',
            'webm'       => 'video/webm',
            'ogg', 'ogv' => 'video/ogg',
            'mov'        => 'video/quicktime',
            default      => '',
        };
    }
}

if (!function_exists('es_render_project_video')) {
    /**
     * Render a project video safely across raw <iframe>, Aparat, YouTube/Vimeo oEmbed, and direct HTML5 <video>.
     *
     * Branch priority:
     * 1. Raw <iframe> embed HTML (must execute BEFORE Aparat and YouTube/Vimeo URL regexes)
     * 2. Aparat watch/embed URL
     * 3. YouTube / Vimeo URL via wp_oembed_get() + wp_kses()
     * 4. Direct media URL (.mp4, .m4v, .webm, .ogg, .ogv, .mov) with dynamic MIME detection
     */
    function es_render_project_video(string $rawVideo, string $posterUrl = '', string $title = ''): string {
        $rawVideo = trim($rawVideo);
        if ($rawVideo === '') {
            return '';
        }

        // 1. Raw <iframe> HTML embed (evaluated FIRST so YouTube/Vimeo/Aparat iframes are never passed to oEmbed)
        if (stripos($rawVideo, '<iframe') !== false) {
            $cleanIframe = es_sanitize_video_iframe($rawVideo);
            if ($cleanIframe === '') {
                return '';
            }
            return '<div class="aspect-video w-full h-full [&>iframe]:w-full [&>iframe]:h-full [&>iframe]:rounded-2xl">' . $cleanIframe . '</div>';
        }

        // Reject any other HTML tags or disallowed URI schemes
        if (str_contains($rawVideo, '<') || str_contains($rawVideo, '>') || preg_match('/^\s*(javascript|data|vbscript):/i', $rawVideo)) {
            return '';
        }

        // 2. Aparat watch or direct embed URL (host-anchored)
        if (preg_match('#^(?:(?:https?:)?//)?(?:[a-z0-9-]+\.)*aparat\.com/(?:v/|video/video/embed/videohash/)([a-zA-Z0-9_-]+)#i', $rawVideo, $aparatMatches)) {
            $videoHash   = $aparatMatches[1];
            $aparatEmbed = "https://www.aparat.com/video/video/embed/videohash/{$videoHash}/vt/frame";
            $iframeTitle = $title !== '' ? $title : __('ویدیو پروژه', 'erfansanat');

            return sprintf(
                '<iframe src="%s" loading="lazy" allowFullScreen="true" class="h-full w-full border-0 rounded-2xl" title="%s"></iframe>',
                esc_url($aparatEmbed),
                esc_attr($iframeTitle)
            );
        }

        // 3. YouTube or Vimeo URL via oEmbed (transient-cached to prevent blocking network retries)
        if (preg_match('#^https?://(?:[a-z0-9-]+\.)*(?:youtube\.com|youtu\.be|vimeo\.com)/#i', $rawVideo)) {
            $safeUrl = esc_url_raw($rawVideo, ['http', 'https']);
            if ($safeUrl === '' || !preg_match('#^https?://#i', $safeUrl)) {
                return '';
            }

            $oembedKey  = 'es_oembed_' . md5($safeUrl);
            $oembedHtml = false;
            $hasCache   = function_exists('get_transient') && function_exists('set_transient');
            if ($hasCache) {
                $oembedHtml = get_transient($oembedKey);
            }
            if ($oembedHtml === false) {
                $fetched    = function_exists('wp_oembed_get') ? wp_oembed_get($safeUrl) : '';
                $oembedHtml = is_string($fetched) ? $fetched : '';
                if ($hasCache) {
                    set_transient(
                        $oembedKey,
                        $oembedHtml,
                        $oembedHtml !== '' ? DAY_IN_SECONDS : HOUR_IN_SECONDS
                    );
                }
            }
            if (is_string($oembedHtml) && $oembedHtml !== '') {
                $cleanOembed = es_sanitize_video_iframe($oembedHtml);
                if ($cleanOembed !== '') {
                    return '<div class="aspect-video w-full h-full [&>iframe]:w-full [&>iframe]:h-full [&>iframe]:rounded-2xl">' . $cleanOembed . '</div>';
                }
            }

            return sprintf(
                '<div class="flex h-full w-full items-center justify-center p-4 text-center text-xs text-slate-500"><a href="%s" target="_blank" rel="noopener noreferrer" class="text-emerald-400 underline">%s</a></div>',
                esc_url($safeUrl),
                esc_html__('مشاهده ویدیو در سرویس اشتراک ویدیو', 'erfansanat')
            );
        }

        // 4. Direct video file (.mp4, .m4v, .webm, .ogg, .ogv, .mov) with validated URL & MIME type
        $isRemoteUrl   = (bool) preg_match('#^(https?:)?//#i', $rawVideo);
        $isRootRelPath = str_starts_with($rawVideo, '/');
        $isMediaRel    = (bool) preg_match('/^[a-zA-Z0-9_\-\/.]+\.(mp4|webm|ogg|ogv|mov|m4v)(\?.*)?$/i', $rawVideo);

        if (!$isRemoteUrl && !$isRootRelPath && !$isMediaRel) {
            return '';
        }

        $resolvedUrl = function_exists('es_resolve_url') ? es_resolve_url($rawVideo, '') : $rawVideo;
        $safeSrc     = esc_url($resolvedUrl);
        if ($safeSrc === '') {
            return '';
        }

        $mimeType = es_detect_video_mime_type($resolvedUrl);
        if ($mimeType === '') {
            return '';
        }

        $safePoster = $posterUrl !== '' ? esc_url($posterUrl) : '';
        $posterAttr = $safePoster !== '' ? ' poster="' . $safePoster . '"' : '';
        $typeAttr   = ' type="' . esc_attr($mimeType) . '"';

        return sprintf(
            '<video controls preload="metadata" playsinline class="h-full w-full rounded-2xl object-cover"%s><source src="%s"%s>%s</video>',
            $posterAttr,
            $safeSrc,
            $typeAttr,
            esc_html__('مرورگر شما از پخش مستقیم ویدیو پشتیبانی نمی‌کند.', 'erfansanat')
        );
    }
}

if (!function_exists('es_get_blog_url')) {
    /**
     * Safely get the blog posts page URL without passing 0 to get_permalink().
     */
    function es_get_blog_url(): string {
        $postsPageId = function_exists('get_option') ? (int) get_option('page_for_posts', 0) : 0;
        if ($postsPageId > 0 && function_exists('get_permalink')) {
            $url = get_permalink($postsPageId);
            if (!empty($url)) {
                return (string) $url;
            }
        }
        return function_exists('home_url') ? home_url('/') : '/';
    }
}

if (!function_exists('es_get_page_url_by_template')) {
    /**
     * Resolve a page permalink by its assigned _wp_page_template meta first,
     * then by ordered fallback slugs, and finally by home_url($defaultSlug).
     *
     * @param string   $template      Relative template path (e.g. 'page-templates/page-contact.php').
     * @param string[] $fallbackSlugs Ordered list of page slugs to try via get_page_by_path().
     * @param string   $defaultSlug   Fallback relative slug for home_url() if no matching page exists.
     */
    function es_get_page_url_by_template(string $template, array $fallbackSlugs = [], string $defaultSlug = ''): string {
        if ($template !== '' && function_exists('get_pages') && function_exists('get_permalink')) {
            $pages = get_pages([
                'meta_key'     => '_wp_page_template',
                'meta_value'   => $template,
                'number'       => 1,
                'post_status'  => 'publish',
                'hierarchical' => 0,
            ]);
            if (!empty($pages) && isset($pages[0]->ID)) {
                $url = get_permalink((int) $pages[0]->ID);
                if (!empty($url)) {
                    return (string) $url;
                }
            }
        }

        if (function_exists('get_page_by_path') && function_exists('get_permalink')) {
            foreach ($fallbackSlugs as $slug) {
                $cleanSlug = trim((string) $slug, '/');
                if ($cleanSlug === '') {
                    continue;
                }
                $page = get_page_by_path($cleanSlug);
                if ($page && isset($page->ID) && ($page->post_status ?? 'publish') === 'publish') {
                    $url = get_permalink((int) $page->ID);
                    if (!empty($url)) {
                        return (string) $url;
                    }
                }
            }
        }

        $cleanDefault = trim($defaultSlug, '/');
        if (function_exists('home_url')) {
            return $cleanDefault !== '' ? home_url('/' . $cleanDefault . '/') : home_url('/');
        }
        return $cleanDefault !== '' ? '/' . $cleanDefault . '/' : '/';
    }
}

if (!function_exists('es_get_page_url')) {
    /**
     * Get the resolved permalink for a canonical site page, archive, or template.
     *
     * Order of resolution:
     * 1. Theme option override: es_opt('page_url_' . $pageKey), resolved via es_resolve_url().
     * 2. Dedicated WordPress / WooCommerce page or archive resolvers (projects, shop, blog, cart, checkout, myaccount).
     * 3. Template-based page lookup (_wp_page_template meta) checking canonical and legacy filenames.
     * 4. Slug-based page lookup (get_page_by_path) checking Latin and Persian variations.
     * 5. Fallback to default URL or home_url('/' . $defaultSlug . '/').
     *
     * @param string $pageKey Canonical key (e.g. 'contact', 'about', 'projects', 'shop', 'blog', 'services', 'warranty', 'recruitment', 'faq', 'licenses', 'arya').
     * @param string $default Optional explicit fallback URL or slug.
     * @return string Fully-qualified resolved URL.
     */
    function es_get_page_url(string $pageKey, string $default = ''): string {
        $pageKey = strtolower(trim($pageKey));
        if ($pageKey === '') {
            return function_exists('home_url') ? home_url('/') : '/';
        }

        // Static memoization + persistent 6h transient map for O(1) resolution across requests.
        static $resolvedUrls = [];
        static $diskMap      = null;
        static $diskDirty    = false;
        static $shutdownReg  = false;

        if ($pageKey === '__clear_cache__') {
            $resolvedUrls = [];
            $diskMap      = [];
            $diskDirty    = false;
            return '';
        }

        $cacheKey = $pageKey . '|' . $default;
        if (isset($resolvedUrls[$cacheKey])) {
            return $resolvedUrls[$cacheKey];
        }

        $canPersist = function_exists('get_transient') && function_exists('set_transient') && !(function_exists('is_admin') && is_admin());
        if ($canPersist) {
            if ($diskMap === null) {
                $loaded  = get_transient('es_page_urls_map_v1');
                $diskMap = is_array($loaded) ? $loaded : [];
            }
            if (isset($diskMap[$cacheKey]) && is_string($diskMap[$cacheKey]) && $diskMap[$cacheKey] !== '') {
                return $resolvedUrls[$cacheKey] = $diskMap[$cacheKey];
            }
        }

        $storeResolved = static function (string $url) use ($cacheKey, $canPersist, &$resolvedUrls, &$diskMap, &$diskDirty, &$shutdownReg): string {
            $resolvedUrls[$cacheKey] = $url;
            if ($canPersist && $url !== '') {
                if (!is_array($diskMap)) {
                    $diskMap = [];
                }
                if (count($diskMap) >= 120) {
                    $diskMap = array_slice($diskMap, -80, null, true);
                }
                $diskMap[$cacheKey] = $url;
                $diskDirty          = true;
                if (!$shutdownReg && function_exists('add_action')) {
                    $shutdownReg = true;
                    add_action('shutdown', static function () use (&$diskMap, &$diskDirty): void {
                        if ($diskDirty && is_array($diskMap)) {
                            set_transient('es_page_urls_map_v1', $diskMap, 6 * HOUR_IN_SECONDS);
                            $diskDirty = false;
                        }
                    });
                }
            }
            return $url;
        };

        // 1. Check Theme Option Override (e.g. page_url_contact, page_url_about)
        if (function_exists('es_opt')) {
            $optUrl = trim((string) es_opt('page_url_' . $pageKey, ''));
            if ($optUrl !== '') {
                $useOverride = true;
                $templateBackedKeys = ['contact', 'about', 'services', 'warranty', 'recruitment', 'faq', 'licenses', 'arya'];
                if (
                    in_array($pageKey, $templateBackedKeys, true)
                    && str_starts_with($optUrl, '/')
                    && !str_starts_with($optUrl, '//')
                    && function_exists('get_page_by_path')
                ) {
                    $optPath = trim((string) (function_exists('wp_parse_url') ? wp_parse_url($optUrl, PHP_URL_PATH) : parse_url($optUrl, PHP_URL_PATH)), '/');
                    if ($optPath !== '') {
                        $optPage = get_page_by_path($optPath);
                        if (!$optPage || ($optPage->post_status ?? '') !== 'publish') {
                            $useOverride = false;
                        }
                    }
                }
                if ($useOverride) {
                    $resolved = function_exists('es_resolve_url') ? es_resolve_url($optUrl) : $optUrl;
                    if (!empty($resolved)) {
                        return $storeResolved((string) $resolved);
                    }
                }
            }
        }

        // 2. Special WP Archives & WooCommerce Pages
        switch ($pageKey) {
            case 'projects':
                if (function_exists('get_post_type_archive_link')) {
                    $archive = get_post_type_archive_link('projects');
                    if (!empty($archive)) {
                        return $storeResolved((string) $archive);
                    }
                }
                $defaultFallback = 'projects';
                break;

            case 'shop':
                if (function_exists('wc_get_page_id')) {
                    $shopId = (int) wc_get_page_id('shop');
                    if ($shopId > 0 && function_exists('get_permalink')) {
                        $shopUrl = get_permalink($shopId);
                        if (!empty($shopUrl)) {
                            return $storeResolved((string) $shopUrl);
                        }
                    }
                }
                if (function_exists('wc_get_page_permalink')) {
                    $shopUrl = wc_get_page_permalink('shop');
                    if (!empty($shopUrl)) {
                        return $storeResolved((string) $shopUrl);
                    }
                }
                $defaultFallback = 'shop';
                break;

            case 'blog':
                if (function_exists('es_get_blog_url')) {
                    $blogUrl = es_get_blog_url();
                    if (!empty($blogUrl) && $blogUrl !== (function_exists('home_url') ? home_url('/') : '/')) {
                        return $storeResolved((string) $blogUrl);
                    }
                }
                $postsPageId = function_exists('get_option') ? (int) get_option('page_for_posts', 0) : 0;
                if ($postsPageId > 0 && function_exists('get_permalink')) {
                    $blogUrl = get_permalink($postsPageId);
                    if (!empty($blogUrl)) {
                        return $storeResolved((string) $blogUrl);
                    }
                }
                $defaultFallback = 'blog';
                break;

            case 'cart':
                if (function_exists('wc_get_cart_url')) {
                    $cartUrl = wc_get_cart_url();
                    if (!empty($cartUrl)) {
                        return $storeResolved((string) $cartUrl);
                    }
                }
                $defaultFallback = 'cart';
                break;

            case 'checkout':
                if (function_exists('wc_get_checkout_url')) {
                    $checkoutUrl = wc_get_checkout_url();
                    if (!empty($checkoutUrl)) {
                        return $storeResolved((string) $checkoutUrl);
                    }
                }
                $defaultFallback = 'checkout';
                break;

            case 'myaccount':
            case 'account':
                if (function_exists('wc_get_page_permalink')) {
                    $accountUrl = wc_get_page_permalink('myaccount');
                    if (!empty($accountUrl)) {
                        return $storeResolved((string) $accountUrl);
                    }
                }
                $defaultFallback = 'my-account';
                break;

            default:
                $defaultFallback = $pageKey;
                break;
        }

        // 3. Mapping Table for Template & Slug Fallbacks
        $pageDefinitions = [
            'contact' => [
                'templates' => ['page-templates/page-contact.php', 'page-templates/contact.php'],
                'slugs'     => ['contact', 'contact-us', 'تماس-با-ما'],
                'default'   => 'contact',
            ],
            'about' => [
                'templates' => ['page-templates/page-about.php'],
                'slugs'     => ['about', 'about-us', 'درباره-ما'],
                'default'   => 'about',
            ],
            'services' => [
                'templates' => ['page-templates/page-services.php'],
                'slugs'     => ['services', 'our-services', 'خدمات'],
                'default'   => 'services',
            ],
            'warranty' => [
                'templates' => ['page-templates/page-warranty.php'],
                'slugs'     => ['refund_returns', 'warranty', 'guarantee', 'گارانتی'],
                'default'   => 'refund_returns',
            ],
            'recruitment' => [
                'templates' => ['page-templates/page-recruitment.php'],
                'slugs'     => ['recruitment', 'jobs', 'careers', 'استخدام'],
                'default'   => 'recruitment',
            ],
            'faq' => [
                'templates' => ['page-templates/page-faq.php'],
                'slugs'     => ['faq', 'questions', 'سوالات-متداول'],
                'default'   => 'faq',
            ],
            'licenses' => [
                'templates' => ['page-templates/page-licenses.php'],
                'slugs'     => ['licenses-and-honors', 'licenses', 'honors', 'مجوزها-و-افتخارات'],
                'default'   => 'licenses-and-honors',
            ],
            'arya' => [
                'templates' => ['page-templates/page-landing-arya.php'],
                'slugs'     => ['arya', 'landing-arya', 'آریا'],
                'default'   => 'arya',
            ],
        ];

        if (isset($pageDefinitions[$pageKey])) {
            $def = $pageDefinitions[$pageKey];

            // A. Check Templates in Database
            if (function_exists('get_pages') && function_exists('get_permalink')) {
                foreach ($def['templates'] as $tpl) {
                    $pages = get_pages([
                        'meta_key'     => '_wp_page_template',
                        'meta_value'   => $tpl,
                        'number'       => 1,
                        'post_status'  => 'publish',
                        'hierarchical' => 0,
                    ]);
                    if (!empty($pages) && isset($pages[0]->ID)) {
                        $url = get_permalink((int) $pages[0]->ID);
                        if (!empty($url)) {
                            return $storeResolved((string) $url);
                        }
                    }
                }
            }

            // B. Check Slugs in Database
            if (function_exists('get_page_by_path') && function_exists('get_permalink')) {
                foreach ($def['slugs'] as $slug) {
                    $cleanSlug = trim((string) $slug, '/');
                    if ($cleanSlug === '') {
                        continue;
                    }
                    $page = get_page_by_path($cleanSlug);
                    if ($page && isset($page->ID) && ($page->post_status ?? 'publish') === 'publish') {
                        $url = get_permalink((int) $page->ID);
                        if (!empty($url)) {
                            return $storeResolved((string) $url);
                        }
                    }
                    // Also check sanitize_title($cleanSlug) if cleanSlug has unicode
                    $sanSlug = function_exists('sanitize_title') ? sanitize_title($cleanSlug) : $cleanSlug;
                    if ($sanSlug !== $cleanSlug) {
                        $pageSan = get_page_by_path($sanSlug);
                        if ($pageSan && isset($pageSan->ID) && ($pageSan->post_status ?? 'publish') === 'publish') {
                            $url = get_permalink((int) $pageSan->ID);
                            if (!empty($url)) {
                                return $storeResolved((string) $url);
                            }
                        }
                    }
                }
            }

            $defaultFallback = $def['default'];
        }

        // 4. Fallback Handling
        if ($default !== '') {
            $url = function_exists('es_resolve_url') ? es_resolve_url($default) : $default;
        } else {
            $cleanDefault = trim($defaultFallback, '/');
            $url = function_exists('home_url')
                ? ($cleanDefault !== '' ? home_url('/' . $cleanDefault . '/') : home_url('/'))
                : ($cleanDefault !== '' ? '/' . $cleanDefault . '/' : '/');
        }

        return $storeResolved($url);
    }
}

if (!function_exists('es_clear_page_url_cache')) {
    /**
     * Flush both in-memory and persistent page URL caches.
     */
    function es_clear_page_url_cache(): void {
        if (function_exists('es_option')) {
            es_option('__CLEAR_CACHE__');
        }
        es_get_page_url('__CLEAR_CACHE__');
        if (function_exists('delete_transient')) {
            delete_transient('es_page_urls_map_v1');
        }
    }
}

if (!function_exists('es_get_term_url')) {
    /**
     * Resolve a taxonomy archive URL using canonical populated term resolution (avoiding empty duplicates & flat 404 paths).
     */
    function es_get_term_url(string $taxonomy, string $slug, string $fallbackName = ''): string {
        if (class_exists('\ErfanSanat\Theme\Admin\SiteBugFixer')) {
            $best = \ErfanSanat\Theme\Admin\SiteBugFixer::resolveBestTerm($taxonomy, $slug, $fallbackName);
            if ($best instanceof \WP_Term && function_exists('get_term_link')) {
                $link = get_term_link($best);
                if (is_string($link) && !is_wp_error($link)) {
                    return $link;
                }
            }
        }
        if (function_exists('get_term_by') && function_exists('get_term_link')) {
            $term = get_term_by('slug', $slug, $taxonomy);
            if ($term && !is_wp_error($term)) {
                $link = get_term_link($term);
                if (is_string($link) && !is_wp_error($link)) {
                    return $link;
                }
            }
        }
        return function_exists('home_url') ? home_url('/' . trim($taxonomy, '/') . '/' . trim($slug, '/') . '/') : '/' . trim($taxonomy, '/') . '/' . trim($slug, '/') . '/';
    }
}

if (!function_exists('es_process_article_toc')) {
    /**
     * Extract h2/h3 Table of Contents items and safely inject/merge id & scroll-mt-28 attributes
     * without duplicating existing id or class attributes or colliding on identical heading titles.
     *
     * @param string $html Rendered HTML content.
     * @return array{content: string, toc: array<int, array{level: int, title: string, slug: string}>}
     */
    function es_process_article_toc(string $html): array {
        $tocItems  = [];
        $usedSlugs = [];
        $counter   = 0;

        $processed = preg_replace_callback(
            '/<h([2-3])(\b[^>]*)>(.*?)<\/h\1>/is',
            static function (array $match) use (&$tocItems, &$usedSlugs, &$counter): string {
                $level     = (int) $match[1];
                $attrs     = $match[2];
                $innerHtml = $match[3];
                $title     = trim(wp_strip_all_tags($innerHtml));
                $counter++;

                if ($title === '') {
                    return $match[0];
                }

                // Resolve or generate unique ID attribute
                $hasId = (bool) preg_match('/\bid\s*=\s*(["\'])(.*?)\1/i', $attrs, $idMatch);
                if ($hasId && trim($idMatch[2]) !== '') {
                    $candidate = trim($idMatch[2]);
                } else {
                    $sanitized = function_exists('sanitize_title') ? sanitize_title($title) : '';
                    if ($sanitized === '') {
                        $sanitized = 'section-' . $counter;
                    }
                    $candidate = str_starts_with($sanitized, 'toc-') ? $sanitized : 'toc-' . $sanitized;
                }

                $slug   = $candidate;
                $suffix = 2;
                while (isset($usedSlugs[$slug])) {
                    $slug = $candidate . '-' . $suffix;
                    $suffix++;
                }
                $usedSlugs[$slug] = true;

                if ($hasId) {
                    if ($slug !== trim($idMatch[2])) {
                        $attrs = preg_replace(
                            '/\bid\s*=\s*(["\'])(.*?)\1/i',
                            'id="' . esc_attr($slug) . '"',
                            $attrs,
                            1
                        ) ?? $attrs;
                    }
                } else {
                    $attrs .= ' id="' . esc_attr($slug) . '"';
                }

                // Merge scroll-mt-28 into existing class attribute if present, else add class
                if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $attrs, $classMatch)) {
                    $existingClasses = trim($classMatch[2]);
                    if (!preg_match('/(?:^|\s)scroll-mt-28(?:\s|$)/', $existingClasses)) {
                        $mergedClasses = trim($existingClasses . ' scroll-mt-28');
                        $attrs = preg_replace(
                            '/\bclass\s*=\s*(["\'])(.*?)\1/i',
                            'class="' . esc_attr($mergedClasses) . '"',
                            $attrs,
                            1
                        ) ?? $attrs;
                    }
                } else {
                    $attrs .= ' class="scroll-mt-28"';
                }

                if ($attrs !== '' && !preg_match('/^\s/', $attrs)) {
                    $attrs = ' ' . $attrs;
                }

                $tocItems[] = [
                    'level' => $level,
                    'title' => $title,
                    'slug'  => $slug,
                ];

                return "<h{$level}{$attrs}>{$innerHtml}</h{$level}>";
            },
            $html
        );

        return [
            'content' => is_string($processed) ? $processed : $html,
            'toc'     => $tocItems,
        ];
    }
}

if (!function_exists('es_get_post_rating_stats')) {
    /**
     * Calculate aggregate star rating (1..5) and count from approved comments for a post
     * using a single SQL aggregate query (eliminates N+1 get_comment_meta loops).
     *
     * @param int $postId
     * @return array{average: float, count: int}
     */
    function es_get_post_rating_stats(int $postId): array {
        static $statsCache = [];
        if ($postId <= 0) {
            return ['average' => 0.0, 'count' => 0];
        }
        if (isset($statsCache[$postId])) {
            return $statsCache[$postId];
        }

        global $wpdb;
        if (isset($wpdb) && is_object($wpdb) && isset($wpdb->comments, $wpdb->commentmeta) && method_exists($wpdb, 'get_row')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT COUNT(*) AS cnt, AVG(CAST(cm.meta_value AS UNSIGNED)) AS avg_rating
                     FROM {$wpdb->comments} c
                     INNER JOIN {$wpdb->commentmeta} cm ON (c.comment_ID = cm.comment_id AND cm.meta_key = 'rating')
                     WHERE c.comment_post_ID = %d
                       AND c.comment_approved = '1'
                       AND CAST(cm.meta_value AS UNSIGNED) BETWEEN 1 AND 5",
                    $postId
                )
            );
            $cnt = $row ? (int) ($row->cnt ?? 0) : 0;
            $avg = ($cnt > 0 && $row && isset($row->avg_rating)) ? round((float) $row->avg_rating, 1) : 0.0;
            return $statsCache[$postId] = [
                'average' => $avg,
                'count'   => $cnt,
            ];
        }

        if (!function_exists('get_comments')) {
            return ['average' => 0.0, 'count' => 0];
        }

        $commentIds = get_comments([
            'post_id' => $postId,
            'status'  => 'approve',
            'fields'  => 'ids',
        ]);

        if (empty($commentIds) || !is_array($commentIds)) {
            return $statsCache[$postId] = ['average' => 0.0, 'count' => 0];
        }

        if (function_exists('update_meta_cache')) {
            update_meta_cache('comment', array_map('intval', $commentIds));
        }

        $sum   = 0;
        $count = 0;
        foreach ($commentIds as $cid) {
            $val = (int) get_comment_meta((int) $cid, 'rating', true);
            if ($val >= 1 && $val <= 5) {
                $sum += $val;
                $count++;
            }
        }

        $avg = $count > 0 ? round($sum / $count, 1) : 0.0;
        return $statsCache[$postId] = [
            'average' => $avg,
            'count'   => $count,
        ];
    }
}

if (!function_exists('es_is_elementor_active')) {
    /**
     * Check whether the Elementor plugin is loaded and active.
     */
    function es_is_elementor_active(): bool {
        return (function_exists('did_action') && did_action('elementor/loaded') > 0)
            || defined('ELEMENTOR_VERSION')
            || class_exists('\Elementor\Plugin', false);
    }
}

if (!function_exists('es_is_built_with_elementor')) {
    /**
     * Safely check whether a singular post/page (or explicit post ID) is built with Elementor.
     * Never auto-resolves from loop post IDs on archive pages.
     */
    function es_is_built_with_elementor(?int $postId = null): bool {
        if (!es_is_elementor_active()) {
            return false;
        }

        if ($postId === null) {
            if (!function_exists('is_singular') || !is_singular()) {
                return false;
            }
            $postId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
            if ($postId <= 0 && function_exists('get_the_ID')) {
                $postId = (int) get_the_ID();
            }
        }

        if ($postId <= 0) {
            return false;
        }

        if (class_exists('\Elementor\Plugin', false) && isset(\Elementor\Plugin::$instance)) {
            $plugin = \Elementor\Plugin::$instance;
            if (isset($plugin->documents) && method_exists($plugin->documents, 'get')) {
                $doc = $plugin->documents->get($postId);
                if ($doc && method_exists($doc, 'is_built_with_elementor')) {
                    return (bool) $doc->is_built_with_elementor();
                }
            }
        }

        return function_exists('get_post_meta')
            && get_post_meta($postId, '_elementor_edit_mode', true) === 'builder';
    }
}

if (!function_exists('es_is_elementor_preview')) {
    /**
     * Safely check whether the current request is an Elementor editor/preview or library template preview.
     */
    function es_is_elementor_preview(): bool {
        if (!es_is_elementor_active()) {
            return false;
        }

        if (function_exists('is_singular') && is_singular('elementor_library')) {
            return true;
        }

        if (class_exists('\Elementor\Plugin', false) && isset(\Elementor\Plugin::$instance)) {
            $plugin = \Elementor\Plugin::$instance;
            if (isset($plugin->preview)) {
                if (method_exists($plugin->preview, 'is_preview_mode') && $plugin->preview->is_preview_mode()) {
                    return true;
                }
                if (method_exists($plugin->preview, 'is_preview') && $plugin->preview->is_preview()) {
                    return true;
                }
            }
            if (isset($plugin->editor) && method_exists($plugin->editor, 'is_edit_mode') && $plugin->editor->is_edit_mode()) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('es_elementor_has_location')) {
    /**
     * Check whether Elementor Pro Theme Builder has an active published document for a location.
     */
    function es_elementor_has_location(string $location): bool {
        if ($location === '' || !es_is_elementor_active() || !function_exists('elementor_theme_do_location')) {
            return false;
        }

        if (
            in_array($location, ['header', 'footer', 'single', 'archive'], true)
            && function_exists('is_page_template')
            && is_page_template('elementor_canvas')
        ) {
            return false;
        }

        if (
            in_array($location, ['single', 'archive'], true)
            && function_exists('is_page_template')
            && is_page_template('elementor_header_footer')
        ) {
            return false;
        }

        if (class_exists('\ElementorPro\Modules\ThemeBuilder\Module', false)) {
            $tb = \ElementorPro\Modules\ThemeBuilder\Module::instance();
            if ($tb && method_exists($tb, 'get_locations_manager')) {
                $lm = $tb->get_locations_manager();
                if ($lm && method_exists($lm, 'location_exits')) {
                    return (bool) $lm->location_exits($location, true);
                }
            }
        }

        return false;
    }
}

if (!function_exists('es_elementor_do_location')) {
    /**
     * Safely render an Elementor Pro Theme Builder location if available.
     */
    function es_elementor_do_location(string $location): bool {
        if ($location === '' || !es_is_elementor_active() || !function_exists('elementor_theme_do_location')) {
            return false;
        }

        return (bool) elementor_theme_do_location($location);
    }
}

if (!function_exists('es_get_faq_page_data')) {
    /**
     * Load, normalize, and group FAQ page items by category from Theme Options
     * with fallback to the 20 default company FAQ items.
     *
     * @return array{
     *     categories: array<string, array{
     *         key: string,
     *         title: string,
     *         count: int,
     *         items: array<int, array{id: string, index: int, q: string, a: string, category: string, cat_key: string}>
     *     }>,
     *     total_items: int,
     *     total_categories: int,
     *     flat_items: array<int, array{id: string, index: int, q: string, a: string, category: string, cat_key: string}>
     * }
     */
    function es_get_faq_page_data(): array {
        $rows = function_exists('es_rows') ? es_rows('faq_page_items') : [];
        if (empty($rows) && class_exists('\ErfanSanat\Theme\Admin\OptionsSchema')) {
            $rows = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaultFaqItems();
        }

        $categories  = [];
        $flatItems   = [];
        $catLookup   = [];
        $catIndex    = 0;
        $globalIndex = 0;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $question = trim((string) ($row['question'] ?? ''));
            $answer   = trim((string) ($row['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }

            $catTitle = trim((string) ($row['category'] ?? ''));
            if ($catTitle === '') {
                $catTitle = __('سوالات متداول', 'erfansanat');
            }

            if (!isset($catLookup[$catTitle])) {
                $catIndex++;
                $catKey = 'faq-cat-' . $catIndex;
                $catLookup[$catTitle] = $catKey;
                $categories[$catKey] = [
                    'key'   => $catKey,
                    'title' => $catTitle,
                    'count' => 0,
                    'items' => [],
                ];
            } else {
                $catKey = $catLookup[$catTitle];
            }

            $globalIndex++;
            $item = [
                'id'       => 'faq-q-' . $globalIndex,
                'index'    => $globalIndex,
                'q'        => $question,
                'a'        => $answer,
                'category' => $catTitle,
                'cat_key'  => $catKey,
            ];

            $categories[$catKey]['items'][] = $item;
            $categories[$catKey]['count']++;
            $flatItems[] = $item;
        }

        return [
            'categories'       => $categories,
            'total_items'      => count($flatItems),
            'total_categories' => count($categories),
            'flat_items'       => $flatItems,
        ];
    }
}

if (!function_exists('es_extract_production_year')) {
    /**
     * Extract formatted Solar Hijri production year label from project meta or Gregorian date fallback.
     *
     * @param string $rawFinishTime Raw value from finish-pro-time project meta.
     * @param int    $gy             Fallback Gregorian year (or already-Jalali year < 1700).
     * @param int    $gm             Fallback Gregorian month.
     * @param int    $gd             Fallback Gregorian day.
     */
    function es_extract_production_year(string $rawFinishTime, int $gy = 0, int $gm = 0, int $gd = 0): string {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $trimmed    = trim($rawFinishTime);
        $normalized = str_replace($arabic, $latin, str_replace($persian, $latin, $trimmed));

        if ($normalized !== '') {
            if (preg_match('/(13|14)\d{2}/', $normalized, $m)) {
                return 'سال تولید ' . es_fa_num($m[0]);
            }
            if (preg_match('/(19|20)\d{2}/', $normalized, $m)) {
                [$jy] = es_gregorian_to_jalali((int) $m[0], 6, 15);
                return 'سال تولید ' . es_fa_num($jy);
            }
            return 'سال تولید ' . es_fa_num($trimmed);
        }

        if ($gy > 0) {
            if ($gy < 1700) {
                return 'سال تولید ' . es_fa_num($gy);
            }
            [$jy] = es_gregorian_to_jalali($gy, $gm > 0 ? $gm : 6, $gd > 0 ? $gd : 15);
            return 'سال تولید ' . es_fa_num($jy);
        }

        return 'خط تولید صنعتی اصفهان';
    }
}

if (!function_exists('es_get_recent_project_slides')) {
    /**
     * Query up to N recent published projects for shop hero showcase slider.
     *
     * @param int    $limit       Maximum number of slides (1..12).
     * @param string $fallbackImg Fallback image URL when a project lacks thumbnail/gallery.
     * @return array<int, array{id: int, title: string, url: string, image: string, year_label: string}>
     */
    function es_get_recent_project_slides(int $limit = 6, string $fallbackImg = ''): array {
        $limit = max(1, min(12, $limit));
        if (!function_exists('get_posts') || !function_exists('post_type_exists') || !post_type_exists('projects')) {
            return [];
        }

        $primaryPosts = get_posts([
            'post_type'              => 'projects',
            'post_status'            => 'publish',
            'posts_per_page'         => $limit,
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'meta_key'               => '_thumbnail_id',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
        ]);

        $posts = is_array($primaryPosts) ? $primaryPosts : [];
        if (count($posts) < $limit) {
            $excludeIds = array_map(static fn($p) => (int) ($p->ID ?? 0), $posts);
            $extraPosts = get_posts([
                'post_type'              => 'projects',
                'post_status'            => 'publish',
                'posts_per_page'         => $limit - count($posts),
                'orderby'                => 'date',
                'order'                  => 'DESC',
                'post__not_in'           => $excludeIds,
                'no_found_rows'          => true,
                'ignore_sticky_posts'    => true,
                'update_post_term_cache' => false,
            ]);
            if (is_array($extraPosts)) {
                $posts = array_merge($posts, $extraPosts);
            }
        }

        $slides = [];
        foreach ($posts as $proj) {
            $pid = (int) ($proj->ID ?? 0);
            if ($pid <= 0) {
                continue;
            }

            $imgUrl = function_exists('get_the_post_thumbnail_url') ? (string) get_the_post_thumbnail_url($pid, 'large') : '';
            if ($imgUrl === '') {
                $altMeta = get_post_meta($pid, 'second-image', true);
                if (is_numeric($altMeta) && (int) $altMeta > 0 && function_exists('wp_get_attachment_image_url')) {
                    $imgUrl = (string) wp_get_attachment_image_url((int) $altMeta, 'large');
                } elseif (is_string($altMeta) && filter_var($altMeta, FILTER_VALIDATE_URL)) {
                    $imgUrl = $altMeta;
                }
            }
            if ($imgUrl === '') {
                $imgUrl = $fallbackImg;
            }
            if ($imgUrl === '') {
                continue;
            }

            $rawFinish = (string) get_post_meta($pid, 'finish-pro-time', true);
            $gy        = function_exists('get_post_time') ? (int) get_post_time('Y', false, $pid) : 0;
            $gm        = function_exists('get_post_time') ? (int) get_post_time('n', false, $pid) : 0;
            $gd        = function_exists('get_post_time') ? (int) get_post_time('j', false, $pid) : 0;

            $slides[] = [
                'id'         => $pid,
                'title'      => function_exists('get_the_title') ? trim((string) get_the_title($pid)) : (string) ($proj->post_title ?? ''),
                'url'        => function_exists('get_permalink') ? (string) get_permalink($pid) : '#archive',
                'image'      => $imgUrl,
                'year_label' => es_extract_production_year($rawFinish, $gy, $gm, $gd),
            ];
        }

        return $slides;
    }
}

if (!function_exists('es_get_square_image_url')) {
    /**
     * Return a 1:1 center-cropped square image URL for an attachment ID.
     * Generates and caches a 1:1 center-crop copy in uploads/es-square-cache/ if needed.
     */
    function es_get_square_image_url(int $attachmentId, int $size = 640): string {
        if ($attachmentId <= 0) {
            return '';
        }

        $size = max(160, min(1200, $size));

        // 1. Use pre-registered square image size if it already exists and is 1:1
        if (function_exists('wp_get_attachment_image_src')) {
            $sq = wp_get_attachment_image_src($attachmentId, 'es-hero-square');
            if (is_array($sq) && !empty($sq[0]) && (int) $sq[1] > 0 && (int) $sq[1] === (int) $sq[2]) {
                return (string) $sq[0];
            }
        }

        // 2. If original image is already 1:1, serve large/full directly
        if (function_exists('wp_get_attachment_metadata')) {
            $meta = wp_get_attachment_metadata($attachmentId);
            if (is_array($meta) && !empty($meta['width']) && !empty($meta['height']) && (int) $meta['width'] === (int) $meta['height']) {
                $direct = function_exists('wp_get_attachment_image_url')
                    ? (string) (wp_get_attachment_image_url($attachmentId, 'large') ?: wp_get_attachment_image_url($attachmentId, 'full'))
                    : '';
                if ($direct !== '') {
                    return $direct;
                }
            }
        }

        // 3. Generate & cache a true 1:1 center-cropped copy via WP Image Editor
        if (function_exists('get_attached_file') && function_exists('wp_upload_dir') && function_exists('wp_get_image_editor')) {
            $srcPath = get_attached_file($attachmentId);
            if (is_string($srcPath) && $srcPath !== '' && file_exists($srcPath)) {
                $uploads = wp_upload_dir();
                if (!empty($uploads['basedir']) && !empty($uploads['baseurl'])) {
                    $ext       = strtolower((string) pathinfo($srcPath, PATHINFO_EXTENSION)) ?: 'jpg';
                    $cacheDir  = trailingslashit($uploads['basedir']) . 'es-square-cache';
                    $cacheName = 'sq-' . $attachmentId . '-' . $size . '.' . $ext;
                    $cachePath = $cacheDir . '/' . $cacheName;
                    $cacheUrl  = trailingslashit($uploads['baseurl']) . 'es-square-cache/' . $cacheName;

                    if (file_exists($cachePath) && @filemtime($cachePath) >= @filemtime($srcPath)) {
                        return $cacheUrl;
                    }

                    if (wp_mkdir_p($cacheDir)) {
                        $editor = wp_get_image_editor($srcPath);
                        if (!is_wp_error($editor)) {
                            $resized = $editor->resize($size, $size, true);
                            if (!is_wp_error($resized)) {
                                $saved = $editor->save($cachePath);
                                if (!is_wp_error($saved) && !empty($saved['path']) && file_exists($saved['path'])) {
                                    $savedFile = basename($saved['path']);
                                    return trailingslashit($uploads['baseurl']) . 'es-square-cache/' . $savedFile;
                                }
                            }
                        }
                    }
                }
            }
        }

        if (function_exists('wp_get_attachment_image_url')) {
            return (string) (wp_get_attachment_image_url($attachmentId, 'large') ?: wp_get_attachment_image_url($attachmentId, 'full'));
        }

        return '';
    }
}

if (!function_exists('es_clear_product_cat_image_cache')) {
    /**
     * Clear cached product_cat image lookup map.
     */
    function es_clear_product_cat_image_cache(): void {
        if (function_exists('es_get_product_cat_image_url')) {
            es_get_product_cat_image_url(-1);
        }
        if (function_exists('delete_transient')) {
            delete_transient('es_cat_img_map_v1');
        }
    }
}

if (!function_exists('es_get_product_cat_image_url')) {
    /**
     * Automatically resolve a product_cat image URL (own thumbnail -> child category -> product image)
     * and return it center-cropped to 1:1 when backed by an attachment ID.
     * Caches resolved term -> URL map in a 6-hour transient (flushed once on shutdown) to avoid
     * repeated child-term & fallback product queries across page loads.
     */
    function es_get_product_cat_image_url(int $termId, string $fallback = '', int $squareSize = 640): string {
        static $memCache    = [];
        static $diskCache   = null;
        static $diskDirty   = false;
        static $shutdownReg = false;

        if ($termId === -1) {
            $memCache  = [];
            $diskCache = [];
            $diskDirty = false;
            return '';
        }

        if ($termId <= 0) {
            return $fallback;
        }

        $cacheKey = $termId . ':' . $squareSize;
        if (array_key_exists($cacheKey, $memCache)) {
            return $memCache[$cacheKey] !== '' ? $memCache[$cacheKey] : $fallback;
        }

        $canCache = function_exists('get_transient') && function_exists('set_transient');
        if ($canCache) {
            if ($diskCache === null) {
                $loaded    = get_transient('es_cat_img_map_v1');
                $diskCache = is_array($loaded) ? $loaded : [];
            }
            if (array_key_exists($cacheKey, $diskCache) && is_string($diskCache[$cacheKey])) {
                $memCache[$cacheKey] = $diskCache[$cacheKey];
                return $diskCache[$cacheKey] !== '' ? $diskCache[$cacheKey] : $fallback;
            }
        }

        $storeResolved = static function (string $resolvedUrl) use ($cacheKey, $fallback, $canCache, &$memCache, &$diskCache, &$diskDirty, &$shutdownReg): string {
            $memCache[$cacheKey] = $resolvedUrl;
            if ($canCache) {
                if (!is_array($diskCache)) {
                    $diskCache = [];
                }
                if (count($diskCache) >= 200) {
                    $diskCache = array_slice($diskCache, -150, null, true);
                }
                $diskCache[$cacheKey] = $resolvedUrl;
                $diskDirty            = true;
                if (!$shutdownReg && function_exists('add_action')) {
                    $shutdownReg = true;
                    add_action('shutdown', static function () use (&$diskCache, &$diskDirty): void {
                        if ($diskDirty && is_array($diskCache)) {
                            set_transient('es_cat_img_map_v1', $diskCache, 6 * HOUR_IN_SECONDS);
                            $diskDirty = false;
                        }
                    });
                }
            }
            return $resolvedUrl !== '' ? $resolvedUrl : $fallback;
        };

        $resolveMeta = static function (int $tid) use ($squareSize): string {
            $thumbId = (int) get_term_meta($tid, 'thumbnail_id', true);
            if ($thumbId > 0) {
                $url = es_get_square_image_url($thumbId, $squareSize);
                if ($url !== '') {
                    return $url;
                }
            }
            $legacy = trim((string) get_term_meta($tid, 'thumbnail', true));
            if ($legacy !== '') {
                if (is_numeric($legacy) && (int) $legacy > 0) {
                    $url = es_get_square_image_url((int) $legacy, $squareSize);
                    if ($url !== '') {
                        return $url;
                    }
                } elseif (filter_var($legacy, FILTER_VALIDATE_URL)) {
                    return $legacy;
                }
            }
            return '';
        };

        // 1. Category's own thumbnail
        $own = $resolveMeta($termId);
        if ($own !== '') {
            return $storeResolved($own);
        }

        // 2. First child category with a thumbnail
        $children = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => $termId,
            'hide_empty' => false,
            'number'     => 10,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        if (!is_wp_error($children) && !empty($children)) {
            foreach ($children as $child) {
                if ($child instanceof WP_Term) {
                    $childImg = $resolveMeta((int) $child->term_id);
                    if ($childImg !== '') {
                        return $storeResolved($childImg);
                    }
                }
            }
        }

        // 3. Featured image of latest published product in this category (including descendants)
        $productIds = get_posts([
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
            'meta_query'             => [[
                'key'     => '_thumbnail_id',
                'compare' => 'EXISTS',
            ]],
            'tax_query'              => [[
                'taxonomy'         => 'product_cat',
                'field'            => 'term_id',
                'terms'            => [$termId],
                'include_children' => true,
            ]],
        ]);
        if (!empty($productIds)) {
            $prodThumbId = (int) get_post_thumbnail_id((int) $productIds[0]);
            if ($prodThumbId > 0) {
                $url = es_get_square_image_url($prodThumbId, $squareSize);
                if ($url !== '') {
                    return $storeResolved($url);
                }
            }
        }

        return $storeResolved('');
    }
}

if (!function_exists('es_get_client_ip')) {
    /**
     * Resolve client IP address safely with optional trusted proxy / Cloudflare header support.
     *
     * By default, proxy headers (CF-Connecting-IP, X-Real-IP, X-Forwarded-For) are only read
     * when REMOTE_ADDR is a private/reserved proxy address or ES_TRUST_PROXY_HEADERS / the
     * `es_trust_proxy_headers` filter is enabled, preventing header-spoofing rate-limit bypasses.
     */
    function es_get_client_ip(): string {
        $rawRemote = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';
        $remoteIp  = filter_var($rawRemote, FILTER_VALIDATE_IP) ? $rawRemote : '';

        // Fail closed when REMOTE_ADDR is missing or invalid; never trust proxy headers without a verified peer.
        if ($remoteIp === '') {
            return '';
        }

        $isPrivProx    = (filter_var($remoteIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
        $explicitTrust = defined('ES_TRUST_PROXY_HEADERS') && ES_TRUST_PROXY_HEADERS;
        $defaultTrust  = $isPrivProx || $explicitTrust;
        $trustProxy    = function_exists('apply_filters')
            ? (bool) apply_filters('es_trust_proxy_headers', $defaultTrust, $remoteIp)
            : $defaultTrust;

        if ($trustProxy) {
            $trustCloudflare = $explicitTrust || (function_exists('apply_filters')
                ? (bool) apply_filters('es_trust_cloudflare_header', false, $remoteIp)
                : false);

            if ($trustCloudflare && !empty($_SERVER['HTTP_CF_CONNECTING_IP']) && is_string($_SERVER['HTTP_CF_CONNECTING_IP'])) {
                $cfIp = trim((string) wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP']));
                if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                    return $cfIp;
                }
            }

            if (!empty($_SERVER['HTTP_X_REAL_IP']) && is_string($_SERVER['HTTP_X_REAL_IP'])) {
                $realIp = trim((string) wp_unslash($_SERVER['HTTP_X_REAL_IP']));
                if (filter_var($realIp, FILTER_VALIDATE_IP)) {
                    return $realIp;
                }
            }

            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) && is_string($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $parts = array_reverse(explode(',', (string) wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])));
                foreach ($parts as $candidate) {
                    $candidate = trim($candidate);
                    if (
                        filter_var($candidate, FILTER_VALIDATE_IP)
                        && filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
                    ) {
                        return $candidate;
                    }
                }
            }
        }

        return $remoteIp;
    }
}

if (!function_exists('es_read_local_image_dimensions')) {
    /**
     * Resolve intrinsic pixel dimensions for a local theme asset or uploads file URL,
     * with request-level static memoization + 24h persistent transient cache (flushed once on shutdown).
     *
     * @return array{width:int,height:int}
     */
    function es_read_local_image_dimensions(string $url): array {
        static $memCache    = [];
        static $diskCache   = null;
        static $cacheDirty  = false;
        static $shutdownReg = false;
        static $roots       = null;

        $clean = (string) strtok(trim($url), '?#');
        if ($clean === '') {
            return ['width' => 0, 'height' => 0];
        }

        if (isset($memCache[$clean])) {
            return $memCache[$clean];
        }

        if ($diskCache === null) {
            $loaded    = function_exists('get_transient') ? get_transient('es_img_dims_cache_v1') : false;
            $diskCache = is_array($loaded) ? $loaded : [];
        }

        $urlKey = md5($clean);
        if (isset($diskCache[$urlKey]) && is_array($diskCache[$urlKey]) && isset($diskCache[$urlKey]['w'], $diskCache[$urlKey]['h'])) {
            return $memCache[$clean] = [
                'width'  => (int) $diskCache[$urlKey]['w'],
                'height' => (int) $diskCache[$urlKey]['h'],
            ];
        }

        if ($roots === null) {
            $roots = [];
            if (defined('ERFAN_SANAT_URI') && defined('ERFAN_SANAT_DIR')) {
                $dir      = rtrim((string) ERFAN_SANAT_DIR, '/\\');
                $realDir  = realpath($dir);
                $roots[]  = [
                    'uri'      => rtrim((string) ERFAN_SANAT_URI, '/'),
                    'dir'      => $dir,
                    'realRoot' => $realDir !== false ? (rtrim($realDir, '/\\') . DIRECTORY_SEPARATOR) : '',
                ];
            }
            if (function_exists('wp_upload_dir')) {
                $uploads = wp_upload_dir();
                if (empty($uploads['error']) && !empty($uploads['baseurl']) && !empty($uploads['basedir'])) {
                    $dir     = rtrim((string) $uploads['basedir'], '/\\');
                    $realDir = realpath($dir);
                    $roots[] = [
                        'uri'      => rtrim((string) $uploads['baseurl'], '/'),
                        'dir'      => $dir,
                        'realRoot' => $realDir !== false ? (rtrim($realDir, '/\\') . DIRECTORY_SEPARATOR) : '',
                    ];
                }
            }
        }

        foreach ($roots as $root) {
            if ($root['uri'] === '' || $root['dir'] === '' || !str_starts_with($clean, $root['uri'] . '/')) {
                continue;
            }
            $relPath = substr($clean, strlen($root['uri']));
            if ($relPath === '' || str_contains($relPath, '..') || str_contains($relPath, "\0")) {
                return $memCache[$clean] = ['width' => 0, 'height' => 0];
            }
            $localFile = $root['dir'] . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            $realFile  = realpath($localFile);
            if ($root['realRoot'] !== '' && $realFile !== false && !str_starts_with($realFile, $root['realRoot'])) {
                return $memCache[$clean] = ['width' => 0, 'height' => 0];
            }
            if (is_file($localFile)) {
                $info = @getimagesize($localFile);
                if (is_array($info) && !empty($info[0]) && !empty($info[1])) {
                    $dims = [
                        'width'  => (int) $info[0],
                        'height' => (int) $info[1],
                    ];
                    $memCache[$clean] = $dims;
                    if (count($diskCache) >= 400) {
                        $diskCache = array_slice($diskCache, -300, null, true);
                    }
                    $diskCache[$urlKey] = ['w' => $dims['width'], 'h' => $dims['height']];
                    $cacheDirty         = true;
                    if (!$shutdownReg && function_exists('add_action') && function_exists('set_transient')) {
                        $shutdownReg = true;
                        add_action('shutdown', static function () use (&$diskCache, &$cacheDirty): void {
                            if ($cacheDirty && is_array($diskCache)) {
                                set_transient('es_img_dims_cache_v1', $diskCache, DAY_IN_SECONDS);
                                $cacheDirty = false;
                            }
                        });
                    }
                    return $dims;
                }
            }
        }

        return $memCache[$clean] = ['width' => 0, 'height' => 0];
    }
}

if (!function_exists('es_image_size_attributes')) {
    /**
     * Return ` width="..." height="..."` for an image whose intrinsic size is known.
     *
     * Hand-written <img> tags (hero sliders, posters) used to ship without
     * dimensions, which costs CLS. This resolves theme assets, cached uploads
     * (such as es-square-cache), and media library URLs without inventing numbers
     * for remote images. Returns an empty string when the size cannot be determined.
     */
    function es_image_size_attributes(string $url): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $clean = (string) strtok($url, '?#');
        if ($clean === '') {
            return '';
        }

        $dims   = es_read_local_image_dimensions($clean);
        $width  = $dims['width'];
        $height = $dims['height'];

        if ($width < 1 && function_exists('attachment_url_to_postid')) {
            $attachmentId = (int) attachment_url_to_postid($clean);
            if ($attachmentId > 0 && function_exists('wp_get_attachment_image_src')) {
                $src = wp_get_attachment_image_src($attachmentId, 'full');
                if (is_array($src)) {
                    $width  = (int) ($src[1] ?? 0);
                    $height = (int) ($src[2] ?? 0);
                }
            }
        }

        return ($width > 0 && $height > 0)
            ? ' width="' . $width . '" height="' . $height . '"'
            : '';
    }
}

if (!function_exists('es_render_image')) {
    /**
     * Render a responsive WordPress attachment image (with srcset, sizes, width/height, lazy)
     * when backed by an attachment ID, falling back cleanly to a URL-based <img> tag.
     *
     * @param int                  $attachmentId WordPress attachment post ID (0 when URL-only).
     * @param string               $fallbackUrl  Fallback image URL.
     * @param string               $size         Registered image size.
     * @param array<string,mixed>  $attrs        HTML attributes (class, alt, loading, decoding, fetchpriority).
     */
    function es_render_image(int $attachmentId, string $fallbackUrl, string $size = 'medium_large', array $attrs = []): string {
        $defaults = [
            'loading'  => 'lazy',
            'decoding' => 'async',
        ];
        $merged = array_merge($defaults, $attrs);
        if (array_key_exists('loading', $attrs) && ($attrs['loading'] === '' || $attrs['loading'] === false)) {
            // Explicitly pass boolean false so wp_get_attachment_image() never injects loading="lazy" on LCP images.
            $merged['loading'] = false;
        }

        if ($attachmentId > 0 && function_exists('wp_get_attachment_image')) {
            if (function_exists('get_post_meta')) {
                $realAlt = trim((string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true));
                if ($realAlt !== '') {
                    $merged['alt'] = $realAlt;
                }
            }
            $html = (string) wp_get_attachment_image($attachmentId, $size, false, $merged);
            if ($html !== '') {
                return $html;
            }
        }

        if ($fallbackUrl === '') {
            return '';
        }

        if (!isset($merged['width']) || !isset($merged['height'])) {
            $dims = es_read_local_image_dimensions($fallbackUrl);
            if ($dims['width'] > 0 && $dims['height'] > 0) {
                $merged['width']  = (string) $dims['width'];
                $merged['height'] = (string) $dims['height'];
            }
        }

        $attrStr = '';
        foreach ($merged as $k => $v) {
            if ($v === '' || $v === null || $v === false) {
                continue;
            }
            $attrName = preg_replace('/[^a-z0-9_-]/i', '', (string) $k);
            if ($attrName === '') {
                continue;
            }
            $attrStr .= ' ' . strtolower($attrName) . '="' . esc_attr((string) $v) . '"';
        }

        return '<img src="' . esc_url($fallbackUrl) . '"' . $attrStr . ' />';
    }
}

if (!function_exists('es_resolve_repeater_rows')) {
    /**
     * Resolve repeater rows while preserving explicit empty saves (`[]`) vs unset defaults.
     *
     * @param string              $key         Option key in OptionsSchema.
     * @param array<int, mixed>   $defaultRows Fallback rows when option has never been saved.
     * @return array<int, array<string, mixed>>
     */
    function es_resolve_repeater_rows(string $key, array $defaultRows = []): array {
        $allOptions    = function_exists('es_option') ? es_option() : [];
        $explicitlySet = is_array($allOptions) && array_key_exists($key, $allOptions);
        $raw           = function_exists('es_opt') ? es_opt($key, null) : $defaultRows;

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw     = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        if (!$explicitlySet && empty($raw)) {
            $raw = $defaultRows;
        }

        $out = [];
        foreach ($raw as $row) {
            if (is_array($row)) {
                $out[] = $row;
            }
        }
        return $out;
    }
}

if (!function_exists('es_render_theme_image')) {
    /**
     * Render a theme image from a WordPress attachment ID, URL, or theme-relative asset path.
     *
     * @param mixed               $raw         Attachment ID, URL, or relative asset path (e.g. 'images/hero.webp').
     * @param string              $fallbackRel Theme-relative asset fallback path when $raw is empty or unsafe.
     * @param string              $size        WordPress image size for attachment IDs.
     * @param array<string,mixed> $attrs       Additional <img> attributes.
     */
    function es_render_theme_image(mixed $raw, string $fallbackRel = '', string $size = 'medium_large', array $attrs = []): string {
        $val      = trim((string) $raw);
        $fallback = ($fallbackRel !== '' && function_exists('es_asset')) ? es_asset($fallbackRel) : $fallbackRel;
        $attId    = (ctype_digit($val) && (int) $val > 0) ? (int) $val : 0;

        if ($attId > 0) {
            return es_render_image($attId, $fallback, $size, $attrs);
        }

        $resolvedUrl = $fallback;
        if ($val !== '') {
            if (preg_match('/^(javascript|vbscript|data):/i', $val)) {
                $resolvedUrl = $fallback;
            } elseif (preg_match('#^(https?:)?//#i', $val)) {
                $resolvedUrl = $val;
            } elseif (str_starts_with($val, '/') && !str_starts_with($val, '//')) {
                $resolvedUrl = function_exists('home_url') ? home_url($val) : $val;
            } else {
                $rel         = ltrim((string) (preg_replace('#^assets/#', '', $val) ?? $val), '/');
                $resolvedUrl = function_exists('es_asset') ? es_asset($rel) : $rel;
            }
        }

        return es_render_image(0, $resolvedUrl, $size, $attrs);
    }
}

if (!function_exists('es_parse_csv_project_ids')) {
    /**
     * Parse comma/whitespace-separated positive integer IDs without duplicates.
     *
     * @return array<int, int>
     */
    function es_parse_csv_project_ids(string $csv): array {
        if (function_exists('es_ascii_digits')) {
            $csv = es_ascii_digits($csv);
        }
        $parts = preg_split('/[\s,،]+/u', trim($csv)) ?: [];
        $ids   = [];
        foreach ($parts as $part) {
            $id = (int) $part;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}

if (!function_exists('es_build_project_type_lookup')) {
    /**
     * Build lookup map for `project_type` terms (handles raw slug, URL-decoded Persian slug, name, and term_id).
     *
     * @return array<string, int>
     */
    function es_build_project_type_lookup(): array {
        $lookup    = [];
        $termsList = function_exists('get_terms')
            ? get_terms(['taxonomy' => 'project_type', 'hide_empty' => false])
            : [];
        if (is_array($termsList) && !is_wp_error($termsList)) {
            foreach ($termsList as $termObj) {
                if (!isset($termObj->term_id)) {
                    continue;
                }
                $tid         = (int) $termObj->term_id;
                $rawSlug     = mb_strtolower(trim((string) ($termObj->slug ?? '')));
                $decodedSlug = mb_strtolower(trim(urldecode((string) ($termObj->slug ?? ''))));
                $termName    = mb_strtolower(trim((string) ($termObj->name ?? '')));
                foreach ([$rawSlug, $decodedSlug, $termName, (string) $tid] as $key) {
                    if ($key !== '' && !isset($lookup[$key])) {
                        $lookup[$key] = $tid;
                    }
                }
            }
        }
        return $lookup;
    }
}

if (!function_exists('es_resolve_urban_order_args')) {
    /**
     * Translate theme sort key into WP_Query orderby/order args.
     *
     * @return array{orderby: string, order: string}
     */
    function es_resolve_urban_order_args(string $key): array {
        return match ($key) {
            'date_asc'   => ['orderby' => 'date', 'order' => 'ASC'],
            'title'      => ['orderby' => 'title', 'order' => 'ASC'],
            'menu_order' => ['orderby' => 'menu_order date', 'order' => 'ASC'],
            'rand'       => ['orderby' => 'rand', 'order' => 'DESC'],
            default      => ['orderby' => 'date', 'order' => 'DESC'],
        };
    }
}

if (!function_exists('es_resolve_urban_tab_project_ids')) {
    /**
     * Resolve ALL unique published project IDs for one urban portfolio tab by combining:
     * category (`term_id`) + additional slugs (`term_slugs`) + manual IDs (`project_ids`).
     *
     * @param array<string, mixed>    $tabRow
     * @param array<string, int>|null $termLookup
     * @return array{ids: array<int, int>, tax_count: int, manual_count: int, total: int}
     */
    function es_resolve_urban_tab_project_ids(array $tabRow, string $globalOrderKey = 'date', ?array $termLookup = null): array {
        if (!class_exists('\WP_Query')) {
            return ['ids' => [], 'tax_count' => 0, 'manual_count' => 0, 'total' => 0];
        }
        $lookup = $termLookup ?? es_build_project_type_lookup();

        $termIds   = [];
        $primaryId = (int) ($tabRow['term_id'] ?? 0);
        if ($primaryId > 0) {
            $termIds[] = $primaryId;
        }
        $rawSlugs = trim((string) ($tabRow['term_slugs'] ?? ''));
        if ($rawSlugs !== '') {
            foreach (explode(',', $rawSlugs) as $tok) {
                $norm = mb_strtolower(trim(urldecode($tok)));
                if ($norm === '') {
                    continue;
                }
                if (ctype_digit($norm) && (int) $norm > 0) {
                    $tid = (int) $norm;
                    if (!in_array($tid, $termIds, true)) {
                        $termIds[] = $tid;
                    }
                } elseif (isset($lookup[$norm])) {
                    $tid = (int) $lookup[$norm];
                    if (!in_array($tid, $termIds, true)) {
                        $termIds[] = $tid;
                    }
                }
            }
        }

        $rawTabOrder = trim((string) ($tabRow['orderby'] ?? 'inherit'));
        $tabOrderKey = ($rawTabOrder === '' || $rawTabOrder === 'inherit') ? $globalOrderKey : $rawTabOrder;
        $orderArgs   = es_resolve_urban_order_args($tabOrderKey);

        $queryIds = static function (array $extra): array {
            $q = new \WP_Query(array_merge([
                'post_type'              => 'projects',
                'post_status'            => 'publish',
                'fields'                 => 'ids',
                'posts_per_page'         => -1,
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ], $extra));
            $out = is_array($q->posts) ? array_values(array_unique(array_map('intval', $q->posts))) : [];
            if (function_exists('wp_reset_postdata')) {
                wp_reset_postdata();
            }
            return $out;
        };

        $manualIdsRaw = es_parse_csv_project_ids((string) ($tabRow['project_ids'] ?? ''));
        $validManual  = [];
        if (!empty($manualIdsRaw)) {
            $validManual = $queryIds([
                'post__in' => $manualIdsRaw,
                'orderby'  => 'post__in',
            ]);
        }

        $taxIds = [];
        if (!empty($termIds)) {
            $taxIds = $queryIds([
                'orderby'   => $orderArgs['orderby'],
                'order'     => $orderArgs['order'],
                'tax_query' => [
                    [
                        'taxonomy'         => 'project_type',
                        'field'            => 'term_id',
                        'terms'            => $termIds,
                        'include_children' => true,
                    ],
                ],
            ]);
        }

        $merged = array_values(array_unique(array_merge($validManual, $taxIds)));
        if (!empty($validManual) && !empty($taxIds) && !in_array($rawTabOrder, ['', 'inherit', 'menu_order'], true)) {
            $merged = $queryIds([
                'post__in' => $merged,
                'orderby'  => $orderArgs['orderby'],
                'order'    => $orderArgs['order'],
            ]);
        } elseif (!empty($validManual) && empty($taxIds) && !in_array($rawTabOrder, ['', 'inherit', 'menu_order'], true)) {
            $merged = $queryIds([
                'post__in' => $validManual,
                'orderby'  => $orderArgs['orderby'],
                'order'    => $orderArgs['order'],
            ]);
        }

        return [
            'ids'          => $merged,
            'tax_count'    => count($taxIds),
            'manual_count' => count($validManual),
            'total'        => count($merged),
        ];
    }
}

if (!function_exists('es_clear_urban_projects_cache')) {
    /**
     * Clear static & persistent caches for homepage urban portfolio project counts/IDs.
     */
    function es_clear_urban_projects_cache(): void {
        if (function_exists('es_compute_urban_projects_counts')) {
            es_compute_urban_projects_counts([], '__CLEAR_CACHE__');
        }
        if (function_exists('delete_transient')) {
            delete_transient('es_urban_counts_v1');
        }
    }
}

if (!function_exists('es_compute_urban_projects_counts')) {
    /**
     * Compute live unique project lists & counts for all urban portfolio tabs and the combined "All" tab.
     * Uses static + 1-hour persistent transient caching (skipped for random ordering) with hook invalidation.
     *
     * @param array<int, mixed> $tabs
     * @return array{tabs: array<int, array{ids: array<int, int>, tax_count: int, manual_count: int, total: int}>, all_ids: array<int, int>, all_total: int}
     */
    function es_compute_urban_projects_counts(array $tabs, string $globalOrderKey = 'date'): array {
        static $requestCache = [];
        if ($globalOrderKey === '__CLEAR_CACHE__') {
            $requestCache = [];
            return ['tabs' => [], 'all_ids' => [], 'all_total' => 0];
        }
        if (!class_exists('\WP_Query')) {
            return ['tabs' => [], 'all_ids' => [], 'all_total' => 0];
        }

        $isRandomOrder = ($globalOrderKey === 'rand');
        if (!$isRandomOrder) {
            foreach ($tabs as $tRow) {
                if (is_array($tRow) && trim((string) ($tRow['orderby'] ?? '')) === 'rand') {
                    $isRandomOrder = true;
                    break;
                }
            }
        }

        $cacheKey = md5(serialize($tabs) . '|' . $globalOrderKey);
        if (!$isRandomOrder && isset($requestCache[$cacheKey])) {
            return $requestCache[$cacheKey];
        }

        $canTransient = !$isRandomOrder && function_exists('get_transient') && function_exists('set_transient');
        if ($canTransient) {
            $cachedMap = get_transient('es_urban_counts_v1');
            if (is_array($cachedMap) && isset($cachedMap[$cacheKey]) && is_array($cachedMap[$cacheKey])) {
                return $requestCache[$cacheKey] = $cachedMap[$cacheKey];
            }
        }

        $lookup     = es_build_project_type_lookup();
        $tabResults = [];
        $queues     = [];

        foreach (array_values($tabs) as $idx => $row) {
            if (!is_array($row)) {
                $tabResults[$idx] = ['ids' => [], 'tax_count' => 0, 'manual_count' => 0, 'total' => 0];
                continue;
            }
            $res              = es_resolve_urban_tab_project_ids($row, $globalOrderKey, $lookup);
            $tabResults[$idx] = $res;
            if (!empty($res['ids'])) {
                $queues[] = $res['ids'];
            }
        }

        // Round-robin merge across tabs so initial slides show balanced variety across categories
        $allIds = [];
        $cursor = 0;
        while (!empty($queues)) {
            $seenAny = false;
            foreach ($queues as $qIds) {
                if (isset($qIds[$cursor])) {
                    $seenAny = true;
                    $pid     = (int) $qIds[$cursor];
                    if ($pid > 0 && !in_array($pid, $allIds, true)) {
                        $allIds[] = $pid;
                    }
                }
            }
            if (!$seenAny) {
                break;
            }
            $cursor++;
        }

        if (empty($tabs) && empty($allIds)) {
            $orderArgs = es_resolve_urban_order_args($globalOrderKey);
            $q         = new \WP_Query([
                'post_type'              => 'projects',
                'post_status'            => 'publish',
                'fields'                 => 'ids',
                'posts_per_page'         => -1,
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
                'orderby'                => $orderArgs['orderby'],
                'order'                  => $orderArgs['order'],
            ]);
            $allIds = is_array($q->posts) ? array_values(array_unique(array_map('intval', $q->posts))) : [];
            if (function_exists('wp_reset_postdata')) {
                wp_reset_postdata();
            }
        }

        $result = [
            'tabs'      => $tabResults,
            'all_ids'   => $allIds,
            'all_total' => count($allIds),
        ];

        if (!$isRandomOrder) {
            $requestCache[$cacheKey] = $result;
            if ($canTransient) {
                $cachedMap = get_transient('es_urban_counts_v1');
                if (!is_array($cachedMap)) {
                    $cachedMap = [];
                }
                if (count($cachedMap) >= 16) {
                    $cachedMap = array_slice($cachedMap, -10, null, true);
                }
                $cachedMap[$cacheKey] = $result;
                set_transient('es_urban_counts_v1', $cachedMap, HOUR_IN_SECONDS);
            }
        }

        return $result;
    }
}

if (!function_exists('es_resolve_section_order')) {
    /**
     * Resolve and normalize a comma-separated or array section order option against allowed defaults.
     *
     * @param string            $optionKey    Theme option key (e.g. 'services_page_sections_order').
     * @param array<int,string> $defaultOrder Ordered list of valid section slugs.
     * @return array<int,string>
     */
    function es_resolve_section_order(string $optionKey, array $defaultOrder): array {
        $rawOrder = function_exists('es_opt')
            ? es_opt($optionKey, implode(',', $defaultOrder))
            : implode(',', $defaultOrder);

        $rawItems = is_array($rawOrder)
            ? $rawOrder
            : explode(',', (string) $rawOrder);

        $sanitize = static function ($item): string {
            if (function_exists('sanitize_key')) {
                return sanitize_key((string) $item);
            }
            return strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', (string) $item));
        };

        $orderArr = array_values(array_intersect(
            array_unique(array_filter(array_map($sanitize, $rawItems))),
            $defaultOrder
        ));

        foreach ($defaultOrder as $defaultSlug) {
            if (!in_array($defaultSlug, $orderArr, true)) {
                $orderArr[] = $defaultSlug;
            }
        }

        return $orderArr;
    }
}
