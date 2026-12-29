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
 *    Yoast) and archive page 2+ get none.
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
     * A page noindexed per post / term in Rank Math or Yoast (A-11). The theme's own rules
     * do not see those settings, and an hreflang cluster on a noindex page is noise.
     */
    private function isPluginNoindex(): bool {
        if (!MetaManager::isExternalSeoActive()) {
            return false;
        }
        $qo = function_exists('get_queried_object') ? get_queried_object() : null;
        if ($qo instanceof \WP_Post) {
            $rm = get_post_meta((int) $qo->ID, 'rank_math_robots', true);
            return (is_array($rm) && in_array('noindex', $rm, true))
                || (string) get_post_meta((int) $qo->ID, '_yoast_wpseo_meta-robots-noindex', true) === '1';
        }
        if ($qo instanceof \WP_Term) {
            $rm = get_term_meta((int) $qo->term_id, 'rank_math_robots', true);
            if (is_array($rm) && in_array('noindex', $rm, true)) {
                return true;
            }
            $yoast = get_option('wpseo_taxonomy_meta', []);
            return is_array($yoast) && (string) ($yoast[$qo->taxonomy][$qo->term_id]['wpseo_noindex'] ?? '') === 'noindex';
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
        if (MetaManager::isNoindexRequest() || $this->isPluginNoindex()) {
            return true;
        }
        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        return !is_singular() && $paged > 1;
    }
}
