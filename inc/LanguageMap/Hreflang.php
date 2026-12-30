<?php
/**
 * hreflang from the language map, and the switch-over from the legacy paths (#33).
 *
 * While lang_map_enable is on:
 *  - the old hreflang block in header.php is turned off through its own
 *    `erfansanat_enable_hreflang` filter (no duplicate tags; header.php is not edited);
 *  - `erfansanat_has_live_translations` is true, so MetaManager::filterHreflangTarget()
 *    keeps /en and /ar targets (and SchemaManager lists the extra languages);
 *  - the SEO-5 legacy /en and /ar → Persian redirect is off, unless the admin keeps it
 *    with lang_map_keep_legacy_redirects for a transition period;
 *  - wp_head prints fa + x-default (the Persian page) and only stored, valid, healthy or
 *    unchecked en / ar alternates; noindex pages (theme rules, or per page in Rank Math /
 *    Yoast), a site that discourages search engines or is noindexed as a whole in
 *    SEOPress, password-protected posts and archive page 2+ get none.
 * MetaManager and SchemaManager are only read, never changed.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

use ErfanSanat\Theme\SEO\MetaManager;

defined('ABSPATH') || exit;

class Hreflang {

    public static function init(): void {
        $self = new self();
        add_filter('erfansanat_enable_hreflang', [$self, 'filterLegacyBlock'], 20);
        add_filter('erfansanat_has_live_translations', [$self, 'filterLive'], 20);
        add_filter('erfansanat_legacy_language_redirects', [$self, 'filterLegacyRedirects'], 20);
        add_action('wp_head', [$self, 'output'], 2);
    }

    /**
     * @param mixed $enabled
     */
    public function filterLegacyBlock($enabled): bool {
        return Settings::mapEnabled() ? false : (bool) $enabled;
    }

    /**
     * @param mixed $live
     */
    public function filterLive($live): bool {
        return Settings::mapEnabled() ? true : (bool) $live;
    }

    /**
     * @param mixed $enabled
     */
    public function filterLegacyRedirects($enabled): bool {
        if (Settings::mapEnabled() && !Settings::keepLegacyRedirects()) {
            return false;
        }
        return (bool) $enabled;
    }

    public function output(): void {
        if (!Settings::mapEnabled()) {
            return;
        }
        $optionOn = function_exists('es_is_on') ? es_is_on('hreflang_enable', true) : true;
        if (!$optionOn || MetaManager::isMultilingualActive() || !apply_filters('erfansanat_lang_map_hreflang', true)) {
            return;
        }
        if ($this->isExcludedRequest()) {
            return;
        }
        $row = LanguageMap::resolveCurrent();
        if ($row === null) {
            return;
        }
        $alternates = [];
        foreach (LanguageMap::hreflangUrls($row) as $lang => $url) {
            $url = MetaManager::filterHreflangTarget($url);
            if ($url !== '') {
                $alternates[$lang] = $url;
            }
        }
        if ($alternates === []) {
            return;
        }
        $fa = LanguageMap::faUrl($row[0], $row[1]);
        if (class_exists('\ErfanSanat\Theme\SEO\SeoOverrides')) {
            $canonical = \ErfanSanat\Theme\SEO\SeoOverrides::currentCanonical();
            if ($canonical !== '') {
                $fa = $canonical;
            }
        }
        $fa = MetaManager::filterHreflangTarget($fa);
        if ($fa === '') {
            return;
        }
        echo '<link rel="alternate" hreflang="fa" href="' . esc_url($fa) . "\" />\n";
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($fa) . "\" />\n";
        foreach (Settings::LANGS as $lang) {
            if (isset($alternates[$lang])) {
                echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url($alternates[$lang]) . "\" />\n";
            }
        }
    }

    /**
     * A page the active SEO plugin noindexes (A-11, A2-3). The theme's own rules do not see
     * those settings, and an hreflang cluster on a noindex page is noise. Each plugin's
     * settings are read only while that plugin is active, in the plugin's own order: the
     * page's own robots setting, then the post-type / taxonomy default, then (Rank Math)
     * the global default.
     *
     * - Rank Math: `rank_math_robots` meta; `rank-math-options-titles` →
     *   `pt_{type}_custom_robots` + `pt_{type}_robots`, `tax_{tax}_custom_robots` +
     *   `tax_{tax}_robots`, `robots_global`.
     * - Yoast: `_yoast_wpseo_meta-robots-noindex` (1 noindex, 2 index) and
     *   `wpseo_taxonomy_meta` (noindex / index / default); `wpseo_titles` → `noindex-{type}`,
     *   `noindex-tax-{tax}`.
     * - SEOPress: `_seopress_robots_index` = yes (post and term meta);
     *   `seopress_titles_option_name` → `seopress_titles_single_titles[type][noindex]`,
     *   `seopress_titles_tax_titles[tax][noindex]`.
     * - All in One SEO keeps robots in its own `aioseo_posts` / `aioseo_terms` tables, not
     *   in options or meta; reading them here would guess at a private schema, so AIOSEO
     *   (and The SEO Framework) are not read. With those plugins the theme's own noindex
     *   rules still apply.
     */
    private function isPluginNoindex(): bool {
        if (!MetaManager::isExternalSeoActive()) {
            return false;
        }
        $qo = function_exists('get_queried_object') ? get_queried_object() : null;
        if ($qo instanceof \WP_Post) {
            $meta = static fn(string $key) => get_post_meta((int) $qo->ID, $key, true);
            $kind = 'pt';
            $name = (string) $qo->post_type;
        } elseif ($qo instanceof \WP_Term) {
            $meta = static fn(string $key) => get_term_meta((int) $qo->term_id, $key, true);
            $kind = 'tax';
            $name = (string) $qo->taxonomy;
        } else {
            return false;
        }
        if (defined('RANK_MATH_VERSION') && $this->rankMathNoindex($meta('rank_math_robots'), $kind, $name)) {
            return true;
        }
        if (defined('WPSEO_VERSION') && $this->yoastNoindex($qo, $kind, $name)) {
            return true;
        }
        if ((defined('SEOPRESS_VERSION') || defined('SEOPRESS_PRO_VERSION')) && $this->seopressNoindex((string) $meta('_seopress_robots_index'), $kind, $name)) {
            return true;
        }
        return false;
    }

    /**
     * @param mixed $own The object's rank_math_robots meta.
     */
    private function rankMathNoindex($own, string $kind, string $name): bool {
        if (is_array($own) && $own !== []) {
            return in_array('noindex', $own, true);
        }
        $titles = get_option('rank-math-options-titles', []);
        if (!is_array($titles)) {
            return false;
        }
        $prefix = $kind . '_' . $name;
        $robots = ($titles[$prefix . '_custom_robots'] ?? '') === 'on'
            ? ($titles[$prefix . '_robots'] ?? [])
            : ($titles['robots_global'] ?? []);
        return is_array($robots) && in_array('noindex', $robots, true);
    }

    /**
     * @param \WP_Post|\WP_Term $qo
     */
    private function yoastNoindex($qo, string $kind, string $name): bool {
        if ($qo instanceof \WP_Post) {
            $own = (string) get_post_meta((int) $qo->ID, '_yoast_wpseo_meta-robots-noindex', true);
            if ($own === '1' || $own === '2') {
                return $own === '1';
            }
        } else {
            $tm  = get_option('wpseo_taxonomy_meta', []);
            $own = is_array($tm) ? (string) ($tm[$name][$qo->term_id]['wpseo_noindex'] ?? '') : '';
            if ($own === 'noindex' || $own === 'index') {
                return $own === 'noindex';
            }
        }
        $titles = get_option('wpseo_titles', []);
        $key    = $kind === 'pt' ? 'noindex-' . $name : 'noindex-tax-' . $name;
        return is_array($titles) && !empty($titles[$key]);
    }

    private function seopressNoindex(string $own, string $kind, string $name): bool {
        if ($own === 'yes') {
            return true;
        }
        $titles = get_option('seopress_titles_option_name', []);
        $group  = $kind === 'pt' ? 'seopress_titles_single_titles' : 'seopress_titles_tax_titles';
        return is_array($titles) && !empty($titles[$group][$name]['noindex']);
    }

    /**
     * The whole site is noindex (A3-2): Settings → Reading «Discourage search engines»
     * (blog_public = 0), or SEOPress's global «noindex» (seopress_titles_option_name →
     * seopress_titles_noindex) while SEOPress is active.
     */
    private function isSiteNoindex(): bool {
        if ((string) get_option('blog_public', '1') === '0') {
            return true;
        }
        if (defined('SEOPRESS_VERSION') || defined('SEOPRESS_PRO_VERSION')) {
            $titles = get_option('seopress_titles_option_name', []);
            if (is_array($titles) && !empty($titles['seopress_titles_noindex'])) {
                return true;
            }
        }
        return false;
    }

    private function isExcludedRequest(): bool {
        if ((function_exists('is_404') && is_404())
            || (function_exists('is_search') && is_search())
            || (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())) {
            return true;
        }
        if (MetaManager::isNoindexRequest() || $this->isSiteNoindex() || $this->isPluginNoindex()) {
            return true;
        }
        // A password-protected post (A3-2): its content is not public, and Rank Math's
        // «Noindex Password Protected Pages» (rank-math-options-titles →
        // noindex_password_protected) may noindex it; no cluster either way.
        if (is_singular() && function_exists('post_password_required') && post_password_required()) {
            return true;
        }
        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        return !is_singular() && $paged > 1;
    }
}
