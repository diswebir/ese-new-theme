<?php
/**
 * #33 slice (a): LanguageMap service — the single source for reading and writing the
 * Persian → English / Arabic map (posts, terms, static pages), the URL validator and
 * the per-language base URL settings.
 *
 * GOAL: every page of the Persian site can store its /en and /ar twin in the existing
 * hrefmeta_en / hrefmeta_ar keys (terms too, static pages in es_lang_map_static); only
 * URLs on the configured language base pass; a changed URL never inherits the old
 * check result; and the current request resolves to the right map row.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\Settings;
use ErfanSanat\Theme\LanguageMap\UrlValidator;

$passed = 0;
$failed = 0;
function lms_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (a) LanguageMap service ===\n";

$classesExist = class_exists(LanguageMap::class) && class_exists(Settings::class) && class_exists(UrlValidator::class);
lms_check($classesExist, 'LanguageMap, Settings and UrlValidator classes exist under inc/LanguageMap/');
if (!$classesExist) {
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

$HOME = 'http://ese-new-theme.test/';

// ---- Settings: base URLs default to home_url('/en/') and are configurable ----
lms_check(Settings::base('en') === $HOME . 'en/', 'default English base is home_url(/en/)', Settings::base('en'));
lms_check(Settings::base('ar') === $HOME . 'ar/', 'default Arabic base is home_url(/ar/)', Settings::base('ar'));
lm_set_options(['lang_map_base_en' => 'https://erfansanat.com/en', 'lang_map_base_ar' => 'javascript:alert(1)']);
lms_check(Settings::base('en') === 'https://erfansanat.com/en/', 'custom English base is kept and gets a trailing slash', Settings::base('en'));
lms_check(Settings::base('ar') === $HOME . 'ar/', 'an invalid base falls back to the default', Settings::base('ar'));
lm_set_options(['lang_map_base_en' => '', 'lang_map_base_ar' => '']);
lms_check(Settings::mapEnabled() === false, 'feature flag lang_map_enable is off by default');
lm_set_options(['lang_map_enable' => '1']);
lms_check(Settings::mapEnabled() === true, 'feature flag reads lang_map_enable');
lm_set_options(['lang_map_enable' => '0']);

$types = Settings::postTypes();
lms_check(isset($types['page'], $types['post'], $types['product'], $types['projects']), 'mapped post types include page, post, product, projects', implode(',', array_keys($types)));
lms_check(!isset($types['attachment']) && !isset($types['es_submission']), 'attachments and private theme CPTs are never mapped');
$GLOBALS['__lm']['post_types'][] = 'job_listing';
$types = Settings::postTypes();
lms_check(($types['job_listing'] ?? '') === 'job', 'a job CPT is detected by name and typed "job"', json_encode($types));
$taxes = Settings::taxonomies();
lms_check(isset($taxes['product_cat'], $taxes['product_brand'], $taxes['project_type']), 'mapped taxonomies: product_cat, product_brand, project_type', implode(',', array_keys($taxes)));
lms_check(!isset($taxes['pwb-brand']), 'unregistered taxonomies are skipped');

// ---- UrlValidator ----
$v = UrlValidator::validate('en', $HOME . 'en/product/negin/');
lms_check($v['ok'] === true && $v['url'] === $HOME . 'en/product/negin/', 'valid English URL on the base passes');
$v = UrlValidator::validate('en', '');
lms_check($v['ok'] === true && $v['url'] === '', 'empty value is valid (means remove)');
$v = UrlValidator::validate('en', $HOME . 'ar/product/negin/');
lms_check(!$v['ok'] && $v['code'] === 'prefix', 'Arabic path in the English cell is rejected (prefix)', json_encode($v));
$v = UrlValidator::validate('en', 'https://evil.example/en/x/');
lms_check(!$v['ok'] && in_array($v['code'], ['host', 'scheme'], true), 'foreign host is rejected', json_encode($v));
$v = UrlValidator::validate('ar', 'ftp://ese-new-theme.test/ar/x/');
lms_check(!$v['ok'] && $v['code'] === 'scheme', 'non-http(s) scheme is rejected');
$v = UrlValidator::validate('ar', '/ar/relative/');
lms_check(!$v['ok'] && $v['code'] === 'invalid_url', 'relative URL is rejected');
$v = UrlValidator::validate('en', 'http://user:pw@ese-new-theme.test/en/x/');
lms_check(!$v['ok'], 'URL with credentials is rejected');
$v = UrlValidator::validate('en', $HOME . 'en/x/#frag');
lms_check($v['ok'] && $v['url'] === $HOME . 'en/x/', 'fragment is stripped');
lms_check(isset(UrlValidator::validate('en', 'x')['message']) && UrlValidator::validate('en', 'x')['message'] !== '', 'errors carry a translatable message');

// ---- posts ----
lm_post(10, 'product', 'چراغ پارکی نگین', 'negin-park-light', $HOME . 'product/negin-park-light/');
lm_post(11, 'projects', 'بوستان ناژوان', 'nazhvan', $HOME . 'projects/nazhvan/');
lm_post(12, 'page', 'درباره ما', 'about', $HOME . 'about/');
lm_term(20, 'product_cat', 'چراغ پارکی', 'park-lights', $HOME . 'product-category/park-lights/');

LanguageMap::setUrl('post', 10, 'en', $HOME . 'en/product/negin/');
lms_check(get_post_meta(10, 'hrefmeta_en', true) === $HOME . 'en/product/negin/', 'post URL is stored in the existing hrefmeta_en key');
lms_check(LanguageMap::getUrl('post', 10, 'en') === $HOME . 'en/product/negin/', 'getUrl reads it back');
LanguageMap::recordCheck('post', 10, 'en', $HOME . 'en/product/negin/', 200, '');
lms_check(LanguageMap::health(LanguageMap::getStatus('post', 10, 'en')) === 'ok', '200 check → health ok');
lms_check((int) get_post_meta(10, '_es_lang_code_en', true) === 200, 'flat _es_lang_code_en is written for SQL filters');
LanguageMap::setUrl('post', 10, 'en', $HOME . 'en/product/negin-2/');
lms_check(LanguageMap::getStatus('post', 10, 'en') === null, 'changing the URL drops the old check result');
lms_check(get_post_meta(10, '_es_lang_code_en', true) === '', 'and the flat code');
LanguageMap::recordCheck('post', 10, 'en', $HOME . 'en/product/negin-2/', 404, '');
// external edit (e.g. project metabox) must also invalidate status through the meta hooks
update_post_meta(10, 'hrefmeta_en', $HOME . 'en/product/negin-3/');
lms_check(LanguageMap::getStatus('post', 10, 'en') === null, 'an external hrefmeta_en update (metabox/REST) also drops the stale status');
LanguageMap::setUrl('post', 10, 'en', '');
lms_check(!array_key_exists('hrefmeta_en', $GLOBALS['__es_post_meta'][10] ?? []), 'empty URL deletes the meta (no empty string stored)');
for ($i = 0; $i < 14; $i++) {
    LanguageMap::recordCheck('post', 11, 'ar', $HOME . 'ar/projects/n/', 200, '');
}
$hist = get_post_meta(11, '_es_lang_history', true);
lms_check(is_array($hist) && count($hist) === 10, 'history keeps at most 10 checks', is_array($hist) ? (string) count($hist) : gettype($hist));

lms_check(LanguageMap::health(null) === 'unchecked', 'no status → unchecked');
lms_check(LanguageMap::health(['code' => 301]) === 'redirect', '301 → redirect');
lms_check(LanguageMap::health(['code' => 410]) === 'broken', '410 → broken');
lms_check(LanguageMap::health(['code' => 0]) === 'broken', 'network error → broken');

// ---- terms ----
LanguageMap::setUrl('term', 20, 'ar', $HOME . 'ar/product-category/park/');
lms_check(get_term_meta(20, 'hrefmeta_ar', true) === $HOME . 'ar/product-category/park/', 'term URL is stored in term meta hrefmeta_ar');
LanguageMap::recordCheck('term', 20, 'ar', $HOME . 'ar/product-category/park/', 301, $HOME . 'ar/product-category/park-lights/');
$st = LanguageMap::getStatus('term', 20, 'ar');
lms_check(($st['code'] ?? 0) === 301 && ($st['final'] ?? '') === $HOME . 'ar/product-category/park-lights/', 'term status keeps the redirect target');

// ---- static ----
LanguageMap::setUrl('static', 'home', 'en', $HOME . 'en/');
$static = get_option('es_lang_map_static');
lms_check(is_array($static) && ($static['home']['en'] ?? '') === $HOME . 'en/', 'static rows live in es_lang_map_static');
lms_check(LanguageMap::getUrl('static', 'nope', 'en') === '', 'unknown static key reads empty');
lms_check(LanguageMap::exists('static', 'nope') === false && LanguageMap::exists('static', 'home') === true, 'only the known static keys exist');
lms_check(LanguageMap::exists('post', 999) === false && LanguageMap::exists('post', 10) === true, 'post existence checks the mapped types');

// ---- row keys ----
lms_check(LanguageMap::parseKey('p:10') === ['post', 10] && LanguageMap::parseKey('t:20') === ['term', 20] && LanguageMap::parseKey('s:home') === ['static', 'home'], 'row keys p:/t:/s: parse');
lms_check(LanguageMap::parseKey('x:1') === null && LanguageMap::parseKey('p:abc') === null && LanguageMap::parseKey('s:../x') === null, 'bad row keys are rejected');

// ---- duplicates ----
LanguageMap::setUrl('post', 12, 'en', $HOME . 'en/about-us/');
$v = UrlValidator::validate('en', $HOME . 'en/about-us/', 'p:10');
lms_check(!$v['ok'] && $v['code'] === 'duplicate', 'the same English URL on another row is a duplicate', json_encode($v));
$v = UrlValidator::validate('en', $HOME . 'en/about-us/', 'p:12');
lms_check($v['ok'], 'the row may re-save its own URL');

// ---- resolveCurrent + targets ----
$GLOBALS['__lm']['qo'] = get_post(10);
LanguageMap::resetMemo();
lms_check(LanguageMap::resolveCurrent() === ['post', 10], 'singular product resolves to its post row');
$GLOBALS['__lm']['qo'] = get_term(20);
LanguageMap::resetMemo();
lms_check(LanguageMap::resolveCurrent() === ['term', 20], 'product_cat archive resolves to its term row');
$GLOBALS['__lm']['qo'] = null;
lm_query(['is_front_page' => true]);
LanguageMap::resetMemo();
lms_check(LanguageMap::resolveCurrent() === ['static', 'home'], 'front page resolves to static home');
lm_query([]);
$GLOBALS['__lm']['is_shop'] = true;
LanguageMap::resetMemo();
lms_check(LanguageMap::resolveCurrent() === ['static', 'shop'], 'shop resolves to static shop');
$GLOBALS['__lm']['is_shop'] = false;
$GLOBALS['__lm']['pta'] = 'projects';
LanguageMap::resetMemo();
lms_check(LanguageMap::resolveCurrent() === ['static', 'archive_projects'], 'projects archive resolves to static archive_projects');
$GLOBALS['__lm']['pta'] = '';

// targets: broken → home fallback; unchecked → own URL; missing → home
LanguageMap::setUrl('post', 11, 'en', $HOME . 'en/projects/nazhvan/');
LanguageMap::setUrl('post', 11, 'ar', $HOME . 'ar/projects/nazhvan/');
LanguageMap::recordCheck('post', 11, 'ar', $HOME . 'ar/projects/nazhvan/', 404, '');
$t = LanguageMap::targetsFor(['post', 11]);
lms_check(($t['en']['url'] ?? '') === $HOME . 'en/projects/nazhvan/' && empty($t['en']['fallback']), 'unchecked stored URL is used as is');
lms_check(($t['ar']['url'] ?? '') === $HOME . 'ar/' && !empty($t['ar']['fallback']) && ($t['ar']['reason'] ?? '') === 'broken', 'a 404 counterpart falls back to the Arabic home (never a 404 link)');
$t = LanguageMap::targetsFor(['post', 12]);
lms_check(($t['ar']['url'] ?? '') === $HOME . 'ar/' && ($t['ar']['reason'] ?? '') === 'missing', 'missing counterpart falls back to the language home');
lm_set_options(['lang_map_base_en' => 'https://erfansanat.com/en/']);
$t = LanguageMap::targetsFor(['post', 12]);
lms_check(($t['en']['url'] ?? '') === 'https://erfansanat.com/en/' && ($t['en']['reason'] ?? '') === 'invalid', 'a stored URL that no longer matches the base falls back too');
lm_set_options(['lang_map_base_en' => '']);
$t = LanguageMap::targetsFor(null);
lms_check(($t['en']['url'] ?? '') === $HOME . 'en/' && ($t['ar']['url'] ?? '') === $HOME . 'ar/', 'unmapped page → both language homes');

$h = LanguageMap::hreflangUrls(['post', 11]);
lms_check(($h['en'] ?? '') === $HOME . 'en/projects/nazhvan/' && !isset($h['ar']), 'hreflang keeps unchecked/healthy links and drops the 404 one');
LanguageMap::recordCheck('post', 11, 'en', $HOME . 'en/projects/nazhvan/', 301, $HOME . 'en/projects/x/');
$h = LanguageMap::hreflangUrls(['post', 11]);
lms_check(!isset($h['en']), 'hreflang drops a redirecting link');

// ---- A-13 (audit round 1): one canonical stored form, duplicates found across forms ----
lm_post(30, 'page', 'الف', 'a30', $HOME . 'a30/');
lm_post(31, 'page', 'ب', 'b31', $HOME . 'b31/');
$v = UrlValidator::validate('ar', $HOME . 'ar/منتج/');
lms_check($v['ok'] && $v['url'] === $HOME . 'ar/%D9%85%D9%86%D8%AA%D8%AC/', 'A-13 a decoded non-ASCII path is stored percent-encoded (uppercase, per segment)', json_encode($v, JSON_UNESCAPED_UNICODE));
$v2 = UrlValidator::validate('ar', 'HTTP://ESE-NEW-THEME.TEST/ar/%d9%85%d9%86%d8%aa%d8%ac/');
lms_check($v2['ok'] && $v2['url'] === $v['url'], 'A-13 lowercase hex and upper-case scheme/host give the same canonical string', json_encode($v2));
LanguageMap::setUrl('post', 30, 'ar', $v['url']);
$d = UrlValidator::validate('ar', $HOME . 'ar/منتج/', 'p:31');
lms_check(!$d['ok'] && ($d['code'] ?? '') === 'duplicate', 'A-13 the decoded copy on another row is a duplicate', json_encode($d, JSON_UNESCAPED_UNICODE));
$d = UrlValidator::validate('ar', $HOME . 'ar/%D9%85%D9%86%D8%AA%D8%AC', 'p:31');
lms_check(!$d['ok'] && ($d['code'] ?? '') === 'duplicate', 'A-13 the copy without a trailing slash is a duplicate too', json_encode($d));
update_post_meta(30, 'hrefmeta_en', $HOME . 'en/legacy-دیکد/');
$d = UrlValidator::validate('en', $HOME . 'en/legacy-%D8%AF%DB%8C%DA%A9%D8%AF/', 'p:31');
lms_check(!$d['ok'] && ($d['code'] ?? '') === 'duplicate', 'A-13 a legacy decoded value stored by the metabox is found as the owner', json_encode($d));
LanguageMap::recordCheck('post', 30, 'ar', $v['url'], 200, '');
$r = UrlValidator::validate('ar', $HOME . 'ar/منتج/', 'p:30');
LanguageMap::setUrl('post', 30, 'ar', $r['url']);
lms_check(LanguageMap::health(LanguageMap::getStatus('post', 30, 'ar')) === 'ok', 'A-13 re-saving the decoded form of the stored URL keeps its check result');

// ---- A-5 (audit round 1): dot segments cannot climb out of the language base ----
foreach (['en/../wp-login.php', 'en/./x/', 'en/%2E%2E/wp-admin/', 'en/x/..'] as $tail) {
    $v = UrlValidator::validate('en', $HOME . $tail, null, false);
    lms_check(!$v['ok'] && ($v['code'] ?? '') === 'prefix', "A-5 /{$tail} is rejected (prefix)", json_encode($v));
}
$js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/admin-lang-map.js');
lms_check(str_contains($js, 'dotSeg'), 'A-5 the admin JS validate() mirrors the dot-segment rule');

// ---- A-4 (audit round 1): the meta hooks really clear the SQL-facing code from any write path ----
\ErfanSanat\Theme\LanguageMap\Module::init();
lm_post(40, 'product', 'چهل', 'p40', $HOME . 'product/p40/');
lm_term(41, 'product_cat', 'چهل‌ویک', 't41', $HOME . 'product-category/t41/');
$cases = [
    'external update_post_meta' => ['post', 40, static fn() => update_post_meta(40, 'hrefmeta_en', $HOME . 'en/product/p40-new/')],
    'external delete_post_meta' => ['post', 40, static fn() => delete_post_meta(40, 'hrefmeta_en')],
    'external update_term_meta' => ['term', 41, static fn() => update_term_meta(41, 'hrefmeta_en', $HOME . 'en/c/t41-new/')],
    'external delete_term_meta' => ['term', 41, static fn() => delete_term_meta(41, 'hrefmeta_en')],
];
foreach ($cases as $label => [$kind, $oid, $write]) {
    $url = $HOME . 'en/x' . $oid . '/';
    LanguageMap::setUrl($kind, $oid, 'en', $url);
    LanguageMap::recordCheck($kind, $oid, 'en', $url, 404, '');
    $code = $kind === 'term' ? get_term_meta($oid, '_es_lang_code_en', true) : get_post_meta($oid, '_es_lang_code_en', true);
    $before = LanguageMap::version();
    $write();
    $after = $kind === 'term' ? get_term_meta($oid, '_es_lang_code_en', true) : get_post_meta($oid, '_es_lang_code_en', true);
    lms_check((int) $code === 404 && $after === '', "A-4 {$label} clears _es_lang_code_en (filters/coverage/sort read it)", var_export([$code, $after], true));
    lms_check(LanguageMap::version() > $before, "A-4 {$label} bumps es_lang_map_ver so cached counters refresh");
    $state = \ErfanSanat\Theme\LanguageMap\AjaxController::rowState($kind, $oid);
    $flags = \ErfanSanat\Theme\LanguageMap\RowRepository::statusFlags($state);
    lms_check(!in_array('bad', $flags, true), "A-4 after the {$label} the row no longer counts as bad", json_encode($flags));
}

// ---- wiring ----
$theme = (string) file_get_contents(dirname(__DIR__) . '/inc/Core/Theme.php');
lms_check(str_contains($theme, 'LanguageMap\\Module::init()'), 'Theme boot registers LanguageMap\\Module::init()');
$schema = (string) file_get_contents(dirname(__DIR__) . '/inc/Admin/OptionsSchema.php');
foreach (['lang_map_enable', 'lang_map_base_en', 'lang_map_base_ar', 'lang_map_keep_legacy_redirects', 'lang_switcher_enable', 'lang_switcher_position', 'lang_switcher_mobile', 'lang_switcher_flag_fa', 'lang_switcher_flag_en', 'lang_switcher_flag_ar'] as $key) {
    lms_check(str_contains($schema, "'{$key}'"), "OptionsSchema declares {$key}");
}
$mm = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/LanguageMap.php');
lms_check(!str_contains($mm, "'hrefmeta_fa'"), 'no hrefmeta_fa key is (re)introduced (#29)');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
