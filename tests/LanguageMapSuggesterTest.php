<?php
/**
 * #33 slice (e): suggestions from the /en and /ar sitemaps.
 *
 * GOAL: empty cells get a suggested counterpart from the other site's sitemap, matched by
 * slug similarity within the same content type, only at ≥ 70 %, never auto-saved and never
 * repeated once dismissed. Sitemaps are fetched server-side with timeouts, size caps and a
 * one-day cache, and only from the language base host.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\SitemapSuggester;

$passed = 0;
$failed = 0;
function lmg_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (e) sitemap suggestions ===\n";

if (!class_exists(SitemapSuggester::class)) {
    lmg_check(false, 'SitemapSuggester class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

$H = 'http://ese-new-theme.test/';
$idx = static fn(array $locs): string => '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
    . implode('', array_map(static fn($l) => "<sitemap><loc>{$l}</loc></sitemap>", $locs)) . '</sitemapindex>';
$set = static fn(array $locs): string => '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
    . implode('', array_map(static fn($l) => "<url><loc>{$l}</loc></url>", $locs)) . '</urlset>';

$GLOBALS['__lm']['http'] = [
    $H . 'en/sitemap_index.xml' => ['code' => 200, 'body' => $idx([
        $H . 'en/product-sitemap.xml', $H . 'en/product_cat-sitemap.xml', $H . 'en/projects-sitemap.xml',
        $H . 'en/page-sitemap.xml', 'http://169.254.169.254/latest-sitemap.xml',
    ])],
    $H . 'en/product-sitemap.xml' => ['code' => 200, 'body' => $set([
        $H . 'en/product/negin-park-light/', $H . 'en/product/ava-garden-light/', $H . 'en/product/steel-led-bollard/',
        'https://evil.example/en/product/negin-park-light/',
    ])],
    $H . 'en/product_cat-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/product-category/park-lights/'])],
    $H . 'en/projects-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/projects/keshavarz-boulevard/'])],
    $H . 'en/page-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/about-us/', $H . 'en/contact-us/'])],
    $H . 'ar/sitemap_index.xml' => ['code' => 404],
    $H . 'ar/wp-sitemap.xml' => ['code' => 200, 'body' => $idx([$H . 'ar/wp-sitemap-posts-product-1.xml', $H . 'ar/wp-sitemap-taxonomies-product_cat-1.xml'])],
    $H . 'ar/wp-sitemap-posts-product-1.xml' => ['code' => 200, 'body' => $set([$H . 'ar/product/negin-park-light/'])],
    $H . 'ar/wp-sitemap-taxonomies-product_cat-1.xml' => ['code' => 200, 'body' => $set([$H . 'ar/product-category/park-lights/'])],
];

$s = new SitemapSuggester();
$en = $s->fetchUrls('en');
lmg_check(in_array($H . 'en/product/negin-park-light/', $en['product'] ?? [], true), 'Rank Math/Yoast sitemap_index → product URLs grouped as product', json_encode(array_keys($en)));
lmg_check(in_array($H . 'en/product-category/park-lights/', $en['cat'] ?? [], true), 'product_cat-sitemap → cat');
lmg_check(in_array($H . 'en/projects/keshavarz-boulevard/', $en['project'] ?? [], true), 'projects-sitemap → project');
lmg_check(!in_array('https://evil.example/en/product/negin-park-light/', $en['product'] ?? [], true), 'URLs off the language base are dropped');
$requested = array_column($GLOBALS['__lm']['http_log'], 1);
lmg_check(!in_array('http://169.254.169.254/latest-sitemap.xml', $requested, true), 'a child sitemap on another host is never fetched (no SSRF)');
$args = $GLOBALS['__lm']['http_log'][0][2] ?? [];
lmg_check(isset($args['timeout']) && $args['timeout'] <= 10 && isset($args['limit_response_size']), 'fetch uses a timeout and a response size cap', json_encode($args));
$ar = $s->fetchUrls('ar');
lmg_check(in_array($H . 'ar/product/negin-park-light/', $ar['product'] ?? [], true) && in_array($H . 'ar/product-category/park-lights/', $ar['cat'] ?? [], true), 'falls back to core wp-sitemap.xml and maps posts-product / taxonomies-product_cat', json_encode($ar));
$GLOBALS['__lm']['http_log'] = [];
$s->fetchUrls('en');
lmg_check($GLOBALS['__lm']['http_log'] === [], 'sitemaps are cached (no HTTP on the second call)');

// similarity
lmg_check(SitemapSuggester::similarity('negin-park-light', 'negin-park-light') === 1.0, 'identical slugs → 100%');
lmg_check(SitemapSuggester::similarity('keshavarz-blvd', 'keshavarz-boulevard') >= 0.7, 'close slugs score ≥ 70%', (string) SitemapSuggester::similarity('keshavarz-blvd', 'keshavarz-boulevard'));
lmg_check(SitemapSuggester::similarity('negin-park-light', 'steel-led-bollard') < 0.7, 'unrelated slugs score < 70%');
lmg_check(SitemapSuggester::transliterate('چراغ-پارکی') === 'chragh-parki', 'simple Persian transliteration', SitemapSuggester::transliterate('چراغ-پارکی'));

// suggestions for rows
lm_post(10, 'product', 'نگین', 'negin-park-light', $H . 'product/negin-park-light/');
lm_post(11, 'product', 'لوستر', 'chandelier-xyz', $H . 'product/chandelier-xyz/');
lm_post(12, 'projects', 'بلوار کشاورز', '%d8%a8%d9%84%d9%88%d8%a7%d8%b1', $H . 'projects/blvd/');
$GLOBALS['__es_post_meta'][12]['english_titl'] = 'Keshavarz Boulevard';
lm_term(20, 'product_cat', 'چراغ پارکی', 'park-lights', $H . 'product-category/park-lights/');
$row = static function (string $key, string $type, string $title, string $fa, string $en = '', string $ar = ''): array {
    return ['key' => $key, 'type' => $type, 'title' => $title, 'fa' => $fa, 'slug' => basename(rtrim($fa, '/')), 'en' => ['url' => $en], 'ar' => ['url' => $ar]];
};
$rows = [
    $row('p:10', 'product', 'نگین', $H . 'product/negin-park-light/'),
    $row('p:11', 'product', 'لوستر', $H . 'product/chandelier-xyz/'),
    $row('p:12', 'project', 'بلوار کشاورز', $H . 'projects/blvd/'),
    $row('t:20', 'cat', 'چراغ پارکی', $H . 'product-category/park-lights/', '', ''),
    $row('s:home', 'static', 'صفحه اصلی', $H),
];
$sug = $s->forRows($rows);
lmg_check(($sug['p:10']['en']['url'] ?? '') === $H . 'en/product/negin-park-light/' && ($sug['p:10']['en']['score'] ?? 0) >= 0.99, 'exact slug → 100% English suggestion', json_encode($sug['p:10'] ?? null));
lmg_check(($sug['p:10']['ar']['url'] ?? '') === $H . 'ar/product/negin-park-light/', 'and the Arabic one from the other sitemap');
lmg_check(!isset($sug['p:11']), 'no suggestion below 70%');
lmg_check(($sug['p:12']['en']['url'] ?? '') === $H . 'en/projects/keshavarz-boulevard/', 'projects use the english_titl field for matching', json_encode($sug['p:12'] ?? null));
lmg_check(($sug['t:20']['en']['url'] ?? '') === $H . 'en/product-category/park-lights/' && !str_contains((string) ($sug['t:20']['en']['url'] ?? ''), '/product/'), 'categories only match category URLs (same type)');
lmg_check(($sug['s:home']['en']['url'] ?? '') === $H . 'en/', 'home suggests the language home');
lmg_check(LanguageMap::getUrl('post', 10, 'en') === '', 'suggestions are never saved automatically');

LanguageMap::dismiss('post', 10, 'en', $H . 'en/product/negin-park-light/');
$sug = $s->forRows($rows);
lmg_check(!isset($sug['p:10']['en']), 'a dismissed suggestion does not come back');
$rows[0]['en']['url'] = $H . 'en/product/negin/';
$sug = $s->forRows($rows);
lmg_check(!isset($sug['p:10']['en']), 'filled cells get no suggestion');

// list endpoint wires suggestions
$src = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/AjaxController.php');
lmg_check(str_contains($src, 'SitemapSuggester') && str_contains($src, "'sug'"), 'es_lm_list returns suggestions when sug=1');
$code = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/SitemapSuggester.php');
lmg_check(str_contains($code, 'LIBXML_NONET'), 'XML is parsed with LIBXML_NONET (no network entities)');

// ---- A-2 (audit round 1): a total time budget per request, failure cached before fetching ----
class LmgClockSuggester extends SitemapSuggester {
    protected function now(): float { return (float) $GLOBALS['lmg_clock']; }
}
$GLOBALS['lmg_clock'] = 1000.0;
$children = [];
for ($i = 1; $i <= 30; $i++) {
    $children[] = $H . "en/slow{$i}-sitemap.xml";
}
$GLOBALS['__lm']['http'] = [$H . 'en/sitemap_index.xml' => ['code' => 200, 'body' => $idx($children)]];
foreach ($children as $c) {
    $GLOBALS['__lm']['http'][$c] = ['code' => 200, 'body' => $set([])];
}
$GLOBALS['__lm']['http_log'] = [];
$GLOBALS['lmg_cached_first'] = null;
$GLOBALS['__lm']['on_http'] = static function (string $url, array $args) {
    if ($GLOBALS['lmg_cached_first'] === null) {
        $GLOBALS['lmg_cached_first'] = preg_grep('/^es_lm_sitemap_en_/', array_keys($GLOBALS['__es_transients'] ?? [])) !== [];
    }
    $GLOBALS['lmg_timeouts'][] = (int) ($args['timeout'] ?? 0);
    $GLOBALS['lmg_clock'] += 8.0; // every request takes the full 8 s timeout
};
$GLOBALS['__es_transients'] = [];
(new LmgClockSuggester())->fetchUrls('en', true);
$calls = count($GLOBALS['__lm']['http_log']);
lmg_check($calls <= 4, 'A-2 a slow sitemap stops after the 20 s budget (≤ 4 requests, not 31)', (string) $calls);
lmg_check(max($GLOBALS['lmg_timeouts']) <= 8 && end($GLOBALS['lmg_timeouts']) <= 4, 'A-2 the last request gets only the time left in the budget', json_encode($GLOBALS['lmg_timeouts']));
lmg_check($GLOBALS['lmg_cached_first'] === true, 'A-2 a short negative cache is written before the first request, so a killed run is not repeated on every reload');
lmg_check(preg_grep('/^es_lm_sitemap_en_/', array_keys($GLOBALS['__es_transients'])) !== [], 'A-2 the run that hit the budget leaves a cache entry');

// ---- A-6 (audit round 1): no blind redirects; only an on-base Location is followed, once ----
$GLOBALS['__lm']['on_http'] = null;
$GLOBALS['__es_transients'] = [];
$GLOBALS['__lm']['http'] = [
    $H . 'en/sitemap_index.xml' => ['code' => 301, 'location' => 'https://evil.example/en/sitemap_index.xml'],
    $H . 'en/wp-sitemap.xml' => ['code' => 302, 'location' => $H . 'en/moved-sitemap.xml'],
    $H . 'en/moved-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/product/moved/'])],
];
$GLOBALS['__lm']['http_log'] = [];
$urls = (new SitemapSuggester())->fetchUrls('en', true);
$hosts = array_map(static fn($l) => (string) parse_url($l[1], PHP_URL_HOST), $GLOBALS['__lm']['http_log']);
lmg_check(!in_array('evil.example', $hosts, true), 'A-6 a redirect to another host is never requested', json_encode($hosts));
lmg_check(array_unique(array_map(static fn($l) => (int) ($l[2]['redirection'] ?? -1), $GLOBALS['__lm']['http_log'])) === [0], 'A-6 every sitemap request uses redirection 0');
lmg_check(in_array($H . 'en/product/moved/', $urls['other'] ?? [], true), 'A-6 a redirect that stays on the language base is followed once', json_encode($urls));

// ---- A2-1 (audit round 2): a run cut short by the budget is cached briefly, and one language never eats the other's budget ----
$GLOBALS['lmg_clock'] = 5000.0;
$GLOBALS['__lm']['http'] = [
    $H . 'en/sitemap_index.xml' => ['code' => 200, 'body' => $idx([$H . 'en/page-sitemap.xml', $H . 'en/post-sitemap.xml', $H . 'en/product-sitemap.xml'])],
    $H . 'en/page-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/about/'])],
    $H . 'en/post-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/blog-a/'])],
    $H . 'en/product-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/product/negin/'])],
    $H . 'ar/sitemap_index.xml' => ['code' => 200, 'body' => $idx([$H . 'ar/product-sitemap.xml'])],
    $H . 'ar/product-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'ar/product/negin/'])],
];
$GLOBALS['lmg_slow'] = 'post-sitemap';
$GLOBALS['__lm']['on_http'] = static function (string $url) {
    $GLOBALS['lmg_clock'] += str_contains($url, (string) $GLOBALS['lmg_slow']) ? 19.0 : 0.5;
};
$GLOBALS['__es_transients'] = [];
$GLOBALS['__es_transient_ttl'] = [];
$GLOBALS['__lm']['http_log'] = [];
$s21 = new LmgClockSuggester();
$en = $s21->fetchUrls('en', true);
$ar = $s21->fetchUrls('ar', true);
$lmgKey = static fn(string $l): string => (string) (array_values(preg_grep('/^es_lm_sitemap_' . $l . '_/', array_keys($GLOBALS['__es_transients'])) ?: [''])[0]);
$enKey = $lmgKey('en');
$arKey = $lmgKey('ar');
lmg_check(!isset($en['product']), 'A2-1 setup: the slow child sitemap ate the English budget before the product sitemap', json_encode($en));
$ttl = (int) ($GLOBALS['__es_transient_ttl'][$enKey] ?? -1);
lmg_check($ttl > 0 && $ttl <= SitemapSuggester::PENDING_TTL, 'A2-1 a partial result (budget hit) is cached for minutes, not a day', (string) $ttl);
$arCalls = count(array_filter($GLOBALS['__lm']['http_log'], static fn($l) => str_contains($l[1], '/ar/')));
lmg_check($arCalls >= 1 && in_array($H . 'ar/product/negin/', $ar['product'] ?? [], true), 'A2-1 English using its whole budget does not leave Arabic with zero requests', $arCalls . ' ' . json_encode($ar));
lmg_check((int) ($GLOBALS['__es_transient_ttl'][$arKey] ?? 0) !== HOUR_IN_SECONDS || ($ar !== []), 'A2-1 Arabic is not cached as a one-hour failure without being tried');
// the partial entry expires; the next run fetches the child it missed
unset($GLOBALS['__es_transients'][$enKey]);
$GLOBALS['lmg_slow'] = 'nothing-is-slow';
$GLOBALS['__lm']['http_log'] = [];
$en2 = (new LmgClockSuggester())->fetchUrls('en');
lmg_check(in_array($H . 'en/product/negin/', $en2['product'] ?? [], true), 'A2-1 a later run fetches the child sitemap the cut-short run missed', json_encode($en2));
lmg_check((int) ($GLOBALS['__es_transient_ttl'][$enKey] ?? 0) === DAY_IN_SECONDS, 'A2-1 a complete result is cached for a day');
// budget gone before the first request: no one-hour failure entry
$GLOBALS['__es_transients'] = [];
$GLOBALS['__es_transient_ttl'] = [];
$GLOBALS['lmg_slow'] = 'sitemap_index';
$GLOBALS['__lm']['http'][$H . 'en/sitemap_index.xml'] = ['code' => 200, 'body' => $idx([$H . 'en/page-sitemap.xml'])];
$s22 = new LmgClockSuggester();
$s22->fetchUrls('en', true);
$ttlE = $GLOBALS['__es_transient_ttl'];
lmg_check(!in_array(HOUR_IN_SECONDS, $ttlE, true), 'A2-1 a run that hit the budget is never cached as a one-hour failure', json_encode($ttlE));
$GLOBALS['__lm']['on_http'] = null;

// ---- A3-1 (audit round 3): a child sitemap that fails on a timeout the budget cut short is cached briefly ----
$GLOBALS['lmg_clock'] = 9000.0;
$GLOBALS['__lm']['http'] = [
    $H . 'en/sitemap_index.xml' => ['code' => 200, 'body' => $idx([$H . 'en/page-sitemap.xml', $H . 'en/product-sitemap.xml', $H . 'en/post-sitemap.xml'])],
    $H . 'en/page-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/about/'])],
    $H . 'en/product-sitemap.xml' => ['code' => 200, 'body' => $set([$H . 'en/product/negin/'])],
    $H . 'en/post-sitemap.xml' => 'error',
];
$GLOBALS['lmg_a31_timeouts'] = [];
$GLOBALS['__lm']['on_http'] = static function (string $url, array $args) {
    $t = (int) ($args['timeout'] ?? 0);
    $GLOBALS['lmg_a31_timeouts'][basename($url)] = $t;
    // the page sitemap is slow (4 s), the post sitemap times out after its whole timeout
    $GLOBALS['lmg_clock'] += str_contains($url, 'post-sitemap') ? (float) $t : (str_contains($url, 'page-sitemap') ? 4.0 : 0.5);
};
$GLOBALS['__es_transients'] = [];
$GLOBALS['__es_transient_ttl'] = [];
$GLOBALS['__lm']['http_log'] = [];
$en31 = (new LmgClockSuggester())->fetchUrls('en', true);
$key31 = $lmgKey('en');
lmg_check(($GLOBALS['lmg_a31_timeouts']['post-sitemap.xml'] ?? 99) < SitemapSuggester::TIMEOUT && !isset($en31['post']) && isset($en31['product']), 'A3-1 setup: the post sitemap was asked with a timeout the budget cut and failed', json_encode($GLOBALS['lmg_a31_timeouts']));
$ttl31 = (int) ($GLOBALS['__es_transient_ttl'][$key31] ?? -1);
lmg_check($ttl31 > 0 && $ttl31 <= SitemapSuggester::PENDING_TTL, 'A3-1 a child that failed on a budget-shortened timeout leaves the result cached for minutes, not a day', (string) $ttl31);
// the same failure with the full timeout is a real failure of that file: the rest is cached for the day
$GLOBALS['lmg_clock'] = 9500.0;
$GLOBALS['__lm']['on_http'] = static function (string $url, array $args) {
    $GLOBALS['lmg_clock'] += str_contains($url, 'post-sitemap') ? (float) ($args['timeout'] ?? 0) : 0.2;
};
$GLOBALS['__es_transients'] = [];
$GLOBALS['__es_transient_ttl'] = [];
(new LmgClockSuggester())->fetchUrls('en', true);
lmg_check((int) ($GLOBALS['__es_transient_ttl'][$key31] ?? 0) === DAY_IN_SECONDS, 'A3-1 a child that fails with its full 8 s timeout does not shorten the cache');
$GLOBALS['__lm']['on_http'] = null;

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
