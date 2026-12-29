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

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
