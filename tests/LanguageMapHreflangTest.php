<?php
/**
 * #33 slice (h): hreflang from the language map, and SEO-5 when the map is on.
 *
 * GOAL: with the map enabled, <head> gets fa + x-default (the Persian page) and only the
 * stored, valid, healthy-or-unchecked en / ar alternates; the old header.php hreflang
 * block is switched off through its filter (no duplicates); /en and /ar targets pass
 * MetaManager::filterHreflangTarget; noindex pages and paginated archives get none; the
 * legacy /en → fa redirect (SEO-5) is off unless the admin keeps it. With the map off,
 * nothing changes. MetaManager and SchemaManager are not edited.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\Hreflang;
use ErfanSanat\Theme\LanguageMap\LanguageMap;

$passed = 0;
$failed = 0;
function lmh_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (h) hreflang from the map + SEO-5 ===\n";

if (!class_exists(Hreflang::class)) {
    lmh_check(false, 'Hreflang class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

function lmh_head(): string {
    LanguageMap::resetMemo();
    ob_start();
    (new Hreflang())->output();
    return (string) ob_get_clean();
}

$H = 'http://ese-new-theme.test/';
lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/product/negin/');
LanguageMap::recordCheck('post', 10, 'ar', $H . 'ar/product/negin/', 404, '');
$GLOBALS['__lm']['qo'] = get_post(10);
lm_query([]);

// ---- map off: nothing changes ----
lmh_check(apply_filters('erfansanat_enable_hreflang', true) === true, 'map off: the old header.php hreflang stays on');
lmh_check(apply_filters('erfansanat_legacy_language_redirects', true) === true, 'map off: SEO-5 legacy redirect stays on');
lmh_check(apply_filters('erfansanat_has_live_translations', false) === false, 'map off: /en /ar alternates are still treated as not live');
lmh_check(lmh_head() === '', 'map off: no map hreflang output');

// ---- map on ----
lm_set_options(['lang_map_enable' => '1']);
lmh_check(apply_filters('erfansanat_enable_hreflang', true) === false, 'map on: old header.php hreflang block is disabled (no duplicate tags)');
lmh_check(apply_filters('erfansanat_has_live_translations', false) === true, 'map on: /en /ar targets count as live (filterHreflangTarget keeps them)');
lmh_check(\ErfanSanat\Theme\SEO\MetaManager::filterHreflangTarget($H . 'en/product/negin/') === $H . 'en/product/negin/', 'MetaManager::filterHreflangTarget accepts the map URLs');
lmh_check(apply_filters('erfansanat_legacy_language_redirects', true) === false, 'map on: SEO-5 /en → fa redirect is off');
lm_set_options(['lang_map_keep_legacy_redirects' => '1']);
lmh_check(apply_filters('erfansanat_legacy_language_redirects', true) === true, 'the admin can keep the legacy redirect during a transition');
lm_set_options(['lang_map_keep_legacy_redirects' => '0']);

$head = lmh_head();
lmh_check(str_contains($head, '<link rel="alternate" hreflang="fa" href="' . $H . 'product/negin/"'), 'fa = this Persian page', $head);
lmh_check(str_contains($head, '<link rel="alternate" hreflang="x-default" href="' . $H . 'product/negin/"'), 'x-default = the Persian page');
lmh_check(str_contains($head, '<link rel="alternate" hreflang="en" href="' . $H . 'en/product/negin/"'), 'unchecked English twin is printed');
lmh_check(!str_contains($head, 'hreflang="ar"'), 'the Arabic twin whose last check was 404 is not printed');
lmh_check(substr_count($head, '<link ') === 3, 'exactly three tags', (string) substr_count($head, '<link '));

LanguageMap::recordCheck('post', 10, 'en', $H . 'en/product/negin/', 301, $H . 'en/x/');
lmh_check(lmh_head() === '', 'no healthy alternate left → no tags at all (not even fa/x-default)');
LanguageMap::recordCheck('post', 10, 'en', $H . 'en/product/negin/', 200, '');

// static row
$GLOBALS['__lm']['qo'] = null;
lm_query(['is_front_page' => true]);
LanguageMap::setUrl('static', 'home', 'ar', $H . 'ar/');
$head = lmh_head();
lmh_check(str_contains($head, 'hreflang="fa" href="' . $H . '"') && str_contains($head, 'hreflang="ar" href="' . $H . 'ar/"'), 'front page uses the static home row');
lm_query([]);
$GLOBALS['__lm']['qo'] = get_post(10);

// noindex / paged / switches
$GLOBALS['__lm']['search'] = true;
lmh_check(lmh_head() === '', 'search results get no hreflang');
$GLOBALS['__lm']['search'] = false;
$GLOBALS['wp_query'] = new class () extends WP_Query {
    public array $query_vars = ['paged' => 2];
};
lm_term(20, 'product_cat', 'پارکی', 'park', $H . 'product-category/park/')->count = 6; // an empty category is noindex
LanguageMap::setUrl('term', 20, 'en', $H . 'en/c/park/');
$GLOBALS['__lm']['qo'] = get_term(20);
lmh_check(lmh_head() === '', 'page 2+ of an archive gets no hreflang (its twin page is unknown)');
lm_query([]);
lmh_check(str_contains(lmh_head(), 'hreflang="en" href="' . $H . 'en/c/park/"'), 'page 1 of a mapped category gets its alternates');
$GLOBALS['__lm']['qo'] = get_post(10);
lm_set_options(['hreflang_enable' => '0']);
lmh_check(lmh_head() === '', 'the theme option «Hreflang» off → nothing');
lm_set_options(['hreflang_enable' => '1']);
add_filter('erfansanat_lang_map_hreflang', '__return_false');
lmh_check(lmh_head() === '', 'filter erfansanat_lang_map_hreflang can switch it off');
remove_filter('erfansanat_lang_map_hreflang', '__return_false');

$src = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/Hreflang.php');
lmh_check(str_contains($src, "add_action('wp_head'"), 'printed from wp_head');
lmh_check(str_contains($src, 'isMultilingualActive'), 'stays out of the way of WPML / Polylang / TranslatePress');
lmh_check(str_contains($src, 'filterHreflangTarget'), 'every alternate still goes through MetaManager::filterHreflangTarget');

// ---- A-11 (audit round 1): per-page noindex set in Rank Math / Yoast also drops the cluster ----
lm_set_options(['lang_map_enable' => '1', 'hreflang_enable' => '1']);
lm_query([]);
$GLOBALS['__lm']['qo'] = get_post(10);
define('RANK_MATH_VERSION', '1.0.230');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A-11 setup: with Rank Math active an indexable page still gets its alternates');
update_post_meta(10, 'rank_math_robots', ['noindex', 'nofollow']);
lmh_check(lmh_head() === '', 'A-11 a page noindexed in Rank Math gets no hreflang cluster');
delete_post_meta(10, 'rank_math_robots');
define('WPSEO_VERSION', '23.0'); // each plugin's settings are read only while that plugin is active (A2-3)
update_post_meta(10, '_yoast_wpseo_meta-robots-noindex', '1');
lmh_check(lmh_head() === '', 'A-11 a page noindexed in Yoast gets no hreflang cluster');
delete_post_meta(10, '_yoast_wpseo_meta-robots-noindex');
$GLOBALS['__lm']['qo'] = get_term(20);
update_term_meta(20, 'rank_math_robots', ['noindex']);
lmh_check(lmh_head() === '', 'A-11 a term noindexed in Rank Math gets no hreflang cluster');
delete_term_meta(20, 'rank_math_robots');
update_option('wpseo_taxonomy_meta', ['product_cat' => [20 => ['wpseo_noindex' => 'noindex']]]);
lmh_check(lmh_head() === '', 'A-11 a term noindexed in Yoast gets no hreflang cluster');
delete_option('wpseo_taxonomy_meta');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A-11 the same term without the noindex keeps its alternates');
$GLOBALS['__lm']['qo'] = get_post(10);

// ---- A2-3 (audit round 2): a post type / taxonomy set to noindex as a whole in the SEO plugin ----
$GLOBALS['__lm']['qo'] = get_post(10);
update_option('rank-math-options-titles', ['pt_product_custom_robots' => 'on', 'pt_product_robots' => ['noindex']]);
lmh_check(lmh_head() === '', 'A2-3 Rank Math: a post type set to noindex in Titles & Meta gets no hreflang cluster');
update_post_meta(10, 'rank_math_robots', ['index']);
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 Rank Math: the page\'s own «index» overrides the post-type default');
delete_post_meta(10, 'rank_math_robots');
update_option('rank-math-options-titles', ['pt_product_custom_robots' => 'off', 'pt_product_robots' => ['noindex'], 'robots_global' => ['index']]);
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 Rank Math: post-type robots are ignored while «custom robots» is off');
update_option('rank-math-options-titles', ['pt_product_custom_robots' => 'off', 'robots_global' => ['noindex']]);
lmh_check(lmh_head() === '', 'A2-3 Rank Math: then the global robots default applies');
$GLOBALS['__lm']['qo'] = get_term(20);
update_option('rank-math-options-titles', ['tax_product_cat_custom_robots' => 'on', 'tax_product_cat_robots' => ['noindex']]);
lmh_check(lmh_head() === '', 'A2-3 Rank Math: a taxonomy set to noindex gets no hreflang cluster');
delete_option('rank-math-options-titles');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 the same term without it keeps its alternates');
update_option('wpseo_titles', ['noindex-tax-product_cat' => true]);
lmh_check(lmh_head() === '', 'A2-3 Yoast: a taxonomy set to noindex (noindex-tax-*) gets no hreflang cluster');
update_option('wpseo_taxonomy_meta', ['product_cat' => [20 => ['wpseo_noindex' => 'index']]]);
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 Yoast: the term\'s own «index» overrides the taxonomy default');
delete_option('wpseo_taxonomy_meta');
$GLOBALS['__lm']['qo'] = get_post(10);
update_option('wpseo_titles', ['noindex-product' => true]);
lmh_check(lmh_head() === '', 'A2-3 Yoast: a post type set to noindex (noindex-*) gets no hreflang cluster');
update_post_meta(10, '_yoast_wpseo_meta-robots-noindex', '2');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 Yoast: the page\'s own «index» (2) overrides the post-type default');
delete_post_meta(10, '_yoast_wpseo_meta-robots-noindex');
delete_option('wpseo_titles');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 without any plugin noindex the page keeps its alternates');
define('SEOPRESS_VERSION', '8.0');
update_post_meta(10, '_seopress_robots_index', 'yes');
lmh_check(lmh_head() === '', 'A2-3 SEOPress: a page noindexed in SEOPress gets no hreflang cluster');
delete_post_meta(10, '_seopress_robots_index');
update_option('seopress_titles_option_name', ['seopress_titles_single_titles' => ['product' => ['noindex' => '1']]]);
lmh_check(lmh_head() === '', 'A2-3 SEOPress: a post type set to noindex gets no hreflang cluster');
delete_option('seopress_titles_option_name');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A2-3 and without it the page keeps its alternates');

// ---- A3-2 (audit round 3): site-wide noindex and password-protected posts get no cluster ----
$GLOBALS['__lm']['qo'] = get_post(10);
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A3-2 setup: the page has its alternates');
update_option('blog_public', '0');
lmh_check(lmh_head() === '', 'A3-2 «Discourage search engines» (blog_public = 0) → no hreflang cluster');
update_option('blog_public', '1');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A3-2 blog_public = 1 keeps the alternates');
update_option('seopress_titles_option_name', ['seopress_titles_noindex' => '1']);
lmh_check(lmh_head() === '', 'A3-2 SEOPress global «noindex» (seopress_titles_noindex) → no hreflang cluster');
delete_option('seopress_titles_option_name');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A3-2 without the SEOPress global noindex the page keeps its alternates');
get_post(10)->post_password = 'secret';
update_option('rank-math-options-titles', ['noindex_password_protected' => 'on']);
lmh_check(lmh_head() === '', 'A3-2 Rank Math «Noindex Password Protected Pages» + a password-protected post → no hreflang cluster');
update_option('rank-math-options-titles', ['noindex_password_protected' => 'off']);
lmh_check(lmh_head() === '', 'A3-2 a password-protected post never gets a cluster (its content is not public), whatever the plugin says');
get_post(10)->post_password = '';
delete_option('rank-math-options-titles');
lmh_check(str_contains(lmh_head(), 'hreflang="en"'), 'A3-2 without a password the page keeps its alternates');

define('ICL_SITEPRESS_VERSION', '4.6');
lmh_check(lmh_head() === '', 'a multilingual plugin active → the map prints nothing');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
