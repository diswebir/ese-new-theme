<?php
/**
 * Language map settings: feature flag, per-language base URLs, switcher options and
 * which post types / taxonomies take part in the map (#33).
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

final class Settings {

    public const LANGS = ['en', 'ar'];

    /** Post types that never get a language twin. */
    private const EXCLUDED_POST_TYPES = [
        'attachment', 'revision', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part',
        'wp_navigation', 'wp_global_styles', 'product_variation', 'shop_order', 'shop_coupon',
        'es_submission', 'es_site_report', 'elementor_library', 'e-landing-page', 'e-floating-buttons',
    ];

    /** Candidate taxonomies → row type key. Only registered ones are used. */
    private const TAXONOMIES = [
        'product_cat'        => 'cat',
        'product_brand'      => 'brand',
        'pwb-brand'          => 'brand',
        'yith_product_brand' => 'brand',
        'project_type'       => 'project_type',
        'city'               => 'city',
    ];

    public static function mapEnabled(): bool {
        return self::isOn('lang_map_enable', false);
    }

    public static function keepLegacyRedirects(): bool {
        return self::isOn('lang_map_keep_legacy_redirects', false);
    }

    /**
     * Base URL of a language site, always absolute with a trailing slash.
     * An empty or invalid option falls back to home_url('/{lang}/').
     */
    public static function base(string $lang): string {
        // From the host only (A-15): with WordPress in a sub-path (home = https://x.com/fa/)
        // home_url('/en/') would give /fa/en/, but the other installs sit at the domain root.
        $h       = wp_parse_url(home_url('/'));
        $h       = is_array($h) ? $h : [];
        $default = strtolower((string) ($h['scheme'] ?? 'https')) . '://' . strtolower((string) ($h['host'] ?? ''))
            . (isset($h['port']) ? ':' . (int) $h['port'] : '') . '/' . $lang . '/';
        if (!in_array($lang, self::LANGS, true)) {
            return $default;
        }
        $key = $lang === 'en' ? 'lang_map_base_en' : 'lang_map_base_ar';
        $raw = trim((string) self::opt($key, ''));
        if ($raw === '') {
            return $default;
        }
        $parts = wp_parse_url($raw);
        if (!is_array($parts) || empty($parts['host']) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])) {
            return $default;
        }
        $path = (string) ($parts['path'] ?? '/');
        $url  = strtolower((string) $parts['scheme']) . '://' . strtolower((string) $parts['host'])
            . (isset($parts['port']) ? ':' . (int) $parts['port'] : '')
            . '/' . ltrim($path, '/');
        return trailingslashit($url);
    }

    /**
     * @return array{scheme: string, host: string, port: int, path: string}
     */
    public static function baseParts(string $lang): array {
        $p = wp_parse_url(self::base($lang));
        $p = is_array($p) ? $p : [];
        return [
            'scheme' => strtolower((string) ($p['scheme'] ?? 'https')),
            'host'   => strtolower((string) ($p['host'] ?? '')),
            'port'   => (int) ($p['port'] ?? 0),
            'path'   => trailingslashit((string) ($p['path'] ?? '/')),
        ];
    }

    /**
     * While the map is off, header.php's legacy hreflang block still prints hrefmeta_* URLs
     * whose path MetaManager::filterHreflangTarget() does not hold back (anything outside
     * /en and /ar, e.g. a subdomain base). True when a configured base is such a path (A-10).
     */
    public static function legacyBlockReadsBase(): bool {
        foreach (self::LANGS as $lang) {
            if (!preg_match('#^/(en|ar)(/|$)#i', self::baseParts($lang)['path'])) {
                return true;
            }
        }
        return false;
    }

    public static function switcherEnabled(): bool {
        return self::mapEnabled() && self::isOn('lang_switcher_enable', false);
    }

    public static function switcherPosition(): string {
        $pos = (string) self::opt('lang_switcher_position', 'actions_end');
        return in_array($pos, ['actions_start', 'actions_end'], true) ? $pos : 'actions_end';
    }

    public static function switcherMobile(): bool {
        return self::isOn('lang_switcher_mobile', true);
    }

    /**
     * Flag shown for a language: fa → ir|none, en → gb|us|globe|none, ar → sa|ae|globe|none.
     */
    public static function flag(string $lang): string {
        $allowed = [
            'fa' => ['ir', 'none'],
            'en' => ['gb', 'us', 'globe', 'none'],
            'ar' => ['sa', 'ae', 'globe', 'none'],
        ];
        if (!isset($allowed[$lang])) {
            return 'none';
        }
        $keys = ['fa' => 'lang_switcher_flag_fa', 'en' => 'lang_switcher_flag_en', 'ar' => 'lang_switcher_flag_ar'];
        $val  = (string) self::opt($keys[$lang], $allowed[$lang][0]);
        return in_array($val, $allowed[$lang], true) ? $val : $allowed[$lang][0];
    }

    /**
     * Mapped post types: post type name → row type key (page, post, product, project, job, or the name).
     *
     * @return array<string, string>
     */
    public static function postTypes(): array {
        $names = function_exists('get_post_types') ? (array) get_post_types(['public' => true], 'names') : ['post', 'page'];
        $out   = [];
        foreach ($names as $name) {
            $name = (string) $name;
            if ($name === '' || in_array($name, self::EXCLUDED_POST_TYPES, true)) {
                continue;
            }
            $out[$name] = self::postTypeKey($name);
        }
        /** @var array<string, string> $filtered */
        $filtered = (array) apply_filters('erfansanat_lang_map_post_types', $out);
        return $filtered;
    }

    public static function postTypeKey(string $name): string {
        if ($name === 'projects') {
            return 'project';
        }
        if (in_array($name, ['page', 'post', 'product'], true)) {
            return $name;
        }
        if (preg_match('/job|career|recruit|vacanc|hiring|estekhdam/i', $name)) {
            return 'job';
        }
        return sanitize_key($name);
    }

    /**
     * Mapped taxonomies: taxonomy → row type key.
     *
     * @return array<string, string>
     */
    public static function taxonomies(): array {
        $out = [];
        foreach (self::TAXONOMIES as $tax => $key) {
            if (taxonomy_exists($tax)) {
                $out[$tax] = $key;
            }
        }
        /** @var array<string, string> $filtered */
        $filtered = (array) apply_filters('erfansanat_lang_map_taxonomies', $out);
        return $filtered;
    }

    private static function opt(string $key, mixed $default): mixed {
        return function_exists('es_opt') ? es_opt($key, $default) : $default;
    }

    private static function isOn(string $key, bool $default): bool {
        return function_exists('es_is_on') ? es_is_on($key, $default) : $default;
    }
}
