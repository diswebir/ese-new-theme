<?php
/**
 * #33 slice (c): the «نقشه زبان‌ها» admin screen and its server-side list query.
 *
 * GOAL: the screen sits under «عرفان صنعت» for admins only, loads its CSS/JS only on
 * itself, renders an accessible table shell matching the approved mockup, and the list
 * endpoint pages rows in SQL (one prepared query + one count, caches primed: no N+1),
 * with allow-listed sort/filter input and the static rows first.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';

$GLOBALS['__lm']['submenus'] = [];
$GLOBALS['__lm']['primed']   = [];
function add_submenu_page($parent, $pageTitle, $menuTitle, $cap, $slug, $cb = null, $pos = null) {
    $GLOBALS['__lm']['submenus'][] = compact('parent', 'pageTitle', 'menuTitle', 'cap', 'slug');
    return $parent . '_page_' . $slug;
}
function _prime_post_caches($ids, $updateTerm = true, $updateMeta = true): void { $GLOBALS['__lm']['primed'][] = ['posts', $ids]; }
function update_meta_cache($type, $ids) { $GLOBALS['__lm']['primed'][] = [$type . 'meta', $ids]; return []; }
function _prime_term_caches($ids, $updateMeta = true): void { $GLOBALS['__lm']['primed'][] = ['terms', $ids]; }
function get_user_locale($user = 0): string { return (string) ($GLOBALS['__lm']['user_locale'] ?? 'fa_IR'); }
function admin_url($path = '', $scheme = 'admin') { return 'http://ese-new-theme.test/wp-admin/' . ltrim((string) $path, '/'); }

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\AdminPage;
use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\RowRepository;

$passed = 0;
$failed = 0;
function lmp_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (c) language map admin screen ===\n";

if (!class_exists(AdminPage::class) || !class_exists(RowRepository::class)) {
    lmp_check(false, 'AdminPage and RowRepository classes exist');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

$root = dirname(__DIR__);
$H    = 'http://ese-new-theme.test/';

// ---- menu ----
(new AdminPage())->registerMenu();
$menu = $GLOBALS['__lm']['submenus'][0] ?? [];
lmp_check(($menu['parent'] ?? '') === 'es-options' && ($menu['slug'] ?? '') === 'es-lang-map', 'submenu es-lang-map under the theme menu es-options', json_encode($menu, JSON_UNESCAPED_UNICODE));
lmp_check(($menu['cap'] ?? '') === 'manage_options', 'screen requires manage_options');
lmp_check(($menu['menuTitle'] ?? '') === 'نقشه زبان‌ها', 'menu title is «نقشه زبان‌ها»');

// ---- assets only on this screen ----
$GLOBALS['__es_scripts'] = [];
$GLOBALS['__es_styles']  = [];
(new AdminPage())->enqueue('toplevel_page_es-options');
lmp_check(!isset($GLOBALS['__es_scripts']['es-admin-lang-map']) && !isset($GLOBALS['__es_styles']['es-admin-lang-map']), 'nothing is enqueued on other admin screens');
(new AdminPage())->enqueue('erfan-sanat_page_es-lang-map');
lmp_check(isset($GLOBALS['__es_scripts']['es-admin-lang-map']) && isset($GLOBALS['__es_styles']['es-admin-lang-map']), 'CSS and JS are enqueued on the language map screen', json_encode(array_keys($GLOBALS['__es_scripts'])));

// ---- B2-6: the screen preloads the arabic Vazirmatn subset, and only on this screen ----
$GLOBALS['__es_filters']['admin_head'] = [];
(new AdminPage())->enqueue('toplevel_page_es-options');
lmp_check(!has_filter('admin_head'), 'B2-6 no font preload is hooked on other admin screens');
(new AdminPage())->enqueue('erfan-sanat_page_es-lang-map');
lmp_check((bool) has_filter('admin_head'), 'B2-6 the language map screen hooks its font preload into admin_head');
$pre = method_exists(AdminPage::class, 'fontPreloadTag') ? AdminPage::fontPreloadTag() : '';
lmp_check((bool) preg_match('#^<link rel="preload" href="[^"]+/assets/fonts/vazirmatn-arabic\.woff2" as="font" type="font/woff2" crossorigin>$#', trim($pre)), 'B2-6 the preload is one <link rel=preload as=font crossorigin> for assets/fonts/vazirmatn-arabic.woff2', $pre);
lmp_check(is_file($root . '/assets/fonts/vazirmatn-arabic.woff2'), 'B2-6 the preloaded file exists in the theme');

// ---- render ----
$GLOBALS['__lm']['caps'] = ['manage_options' => true];
ob_start();
(new AdminPage())->render();
$html = (string) ob_get_clean();
lmp_check(str_contains($html, 'class="wrap es-lm'), 'screen is wrapped in a scoped .es-lm container');
lmp_check(str_contains($html, '<table') && str_contains($html, '<caption'), 'a real <table> with a caption');
lmp_check(substr_count($html, 'aria-sort="none"') >= 5, 'sortable headers expose aria-sort');
lmp_check((bool) preg_match('/id="chkAll"[^>]*aria-label="[^"]+"/u', $html), 'the select every row checkbox has a label');
lmp_check(str_contains($html, 'aria-live="polite"'), 'progress / toasts announce through aria-live');
lmp_check(str_contains($html, 'role="progressbar"'), 'link check progress is a progressbar');
lmp_check(str_contains($html, '<dialog') && substr_count($html, '<dialog') >= 2, 'drawer and import modal are native <dialog>s');
lmp_check(str_contains($html, 'id="es-lm-f-ir"') && str_contains($html, 'id="es-lm-f-gb"') && str_contains($html, 'id="es-lm-f-sa"'), 'inline SVG flags from the mockup (no emoji flags)');
lmp_check(!preg_match('/<script\b/i', $html), 'no inline <script> in the screen markup');
// B2-6: the English / Arabic column heads (flag, name, base host + path) come from the server, so
// the script does not widen the header row after first paint
lmp_check((bool) preg_match('#id="hEn"><span class="flag"[^>]*aria-hidden="true"><svg[^>]*><use href="\#es-lm-f-gb"/></svg></span><span><span class="nm" lang="en">English</span><span class="dm">ese-new-theme\.test/en/</span></span></span>#u', $html), 'B2-6 the English column head is server-rendered with its flag and base host', (string) (preg_match('#id="hEn".{0,400}#us', $html, $mm) ? $mm[0] : ''));
lmp_check((bool) preg_match('#id="hAr"><span class="flag"[^>]*><svg[^>]*><use href="\#es-lm-f-sa"/></svg></span><span><span class="nm" lang="ar">العربية</span><span class="dm">ese-new-theme\.test/ar/</span></span></span>#u', $html), 'B2-6 the Arabic column head is server-rendered with its flag and base host');
lmp_check((bool) preg_match('/<select id="pgSize">\s*<option value="10" selected>۱۰<\/option>\s*<option value="25">۲۵<\/option>\s*<option value="50">۵۰<\/option>/u', $html), 'B-24 a Persian admin sees the page sizes ۱۰ / ۲۵ / ۵۰');
$GLOBALS['__lm']['user_locale'] = 'en_US';
ob_start();
(new AdminPage())->render();
$htmlEn = (string) ob_get_clean();
unset($GLOBALS['__lm']['user_locale']);
lmp_check((bool) preg_match('/<select id="pgSize">\s*<option value="10" selected>10<\/option>\s*<option value="25">25<\/option>\s*<option value="50">50<\/option>/u', $htmlEn), 'B-24 an en_US admin sees 10 / 25 / 50 (localised, not hard-coded digits)');
foreach (['ورود از CSV', 'خروجی CSV', 'بررسی لینک‌ها', 'پوشش ترجمه', 'پیشنهاد خودکار', 'لغو انتخاب'] as $label) {
    lmp_check(str_contains($html, $label), "screen shows «{$label}»");
}
$GLOBALS['__lm']['caps'] = [];
try {
    ob_start();
    (new AdminPage())->render();
    ob_end_clean();
    lmp_check(false, 'render without manage_options dies');
} catch (LmJsonSent $e) {
    ob_end_clean();
    lmp_check(str_starts_with($e->getMessage(), 'die:'), 'render without manage_options dies');
}

// ---- query normalization ----
$q = RowRepository::normalizeQuery(['type' => 'product', 'status' => 'bad', 'q' => '  نگین  ', 'sort' => 'title; DROP TABLE', 'dir' => 'sideways', 'page' => '-3', 'per' => '1000']);
lmp_check($q['sort'] === '' && $q['dir'] === 'asc', 'unknown sort/dir fall back to defaults', json_encode($q));
lmp_check($q['page'] === 1 && $q['per'] === 10, 'page ≥ 1 and per-page only 10/25/50');
lmp_check($q['status'] === 'bad' && $q['type'] === 'product' && $q['q'] === 'نگین', 'valid filters are kept (search trimmed)');
$q = RowRepository::normalizeQuery(['type' => 'x"y', 'status' => 'evil', 'per' => '25']);
lmp_check($q['type'] === 'all' && $q['status'] === 'all' && $q['per'] === 25, 'unknown type/status → all');

// ---- list query with a recording $wpdb ----
final class LmFakeWpdb {
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $queries = [];
    public array $prepared = [];
    public array $rows = [];
    public int $total = 0;
    public function prepare($query, ...$args) {
        $args = (count($args) === 1 && is_array($args[0])) ? $args[0] : $args;
        $this->prepared[] = [$query, $args];
        $i = 0;
        return preg_replace_callback('/%[dsf]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++] ?? '';
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function esc_like($text) { return addcslashes((string) $text, '_%\\'); }
    public function get_results($sql, $output = OBJECT) { $this->queries[] = $sql; return $this->rows; }
    public function get_var($sql) { $this->queries[] = $sql; return $this->total; }
    public function get_row($sql, $output = OBJECT) { $this->queries[] = $sql; return []; }
}
$db = new LmFakeWpdb();
lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
lm_post(11, 'product', 'آوا', 'ava', $H . 'product/ava/');
lm_term(20, 'product_cat', 'پارکی', 'park', $H . 'product-category/park/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::recordCheck('post', 10, 'en', $H . 'en/product/negin/', 404, '');
$db->rows = [
    ['kind' => 'p', 'id' => '10', 'title' => 'نگین', 'otype' => 'product', 'slug' => 'negin', 'en' => $H . 'en/product/negin/', 'ar' => null, 'code_en' => '404', 'code_ar' => null],
    ['kind' => 'p', 'id' => '11', 'title' => 'آوا', 'otype' => 'product', 'slug' => 'ava', 'en' => null, 'ar' => null, 'code_en' => null, 'code_ar' => null],
    ['kind' => 't', 'id' => '20', 'title' => 'پارکی', 'otype' => 'product_cat', 'slug' => 'park', 'en' => null, 'ar' => null, 'code_en' => null, 'code_ar' => null],
];
$db->total = 3;
$repo = new RowRepository($db);
$res  = $repo->page(RowRepository::normalizeQuery(['type' => 'all', 'q' => "x%' OR 1=1 -- ", 'per' => '10', 'page' => '1', 'sort' => 'status', 'dir' => 'desc']));
$rowsSql = implode("\n", $db->queries);
lmp_check(count($db->queries) === 2, 'exactly two SQL queries for a page (rows + count): no N+1', (string) count($db->queries));
lmp_check(str_contains($rowsSql, 'LIMIT 10 OFFSET 0') || str_contains($rowsSql, 'LIMIT 0, 10') || preg_match('/LIMIT\s+\d+\s+OFFSET\s+\d+/', $rowsSql) === 1, 'rows are paged in SQL (LIMIT/OFFSET)');
lmp_check(str_contains($rowsSql, 'UNION ALL'), 'posts and terms come from one UNION query');
lmp_check(!str_contains($rowsSql, "x%' OR 1=1"), 'search text never reaches SQL unescaped');
lmp_check(count($db->prepared) >= 2, 'queries are built with $wpdb->prepare');
lmp_check(str_contains($rowsSql, 'ORDER BY') && !str_contains($rowsSql, 'DROP'), 'ORDER BY comes from an allow-list');
$primedKinds = array_column($GLOBALS['__lm']['primed'], 0);
lmp_check(in_array('posts', $primedKinds, true) && in_array('postmeta', $primedKinds, true) && in_array('termmeta', $primedKinds, true), 'post, post-meta and term-meta caches are primed in one go', json_encode($primedKinds));
$keys = array_column($res['rows'], 'key');
lmp_check(in_array('p:10', $keys, true) && in_array('t:20', $keys, true), 'rows carry p:/t: keys', json_encode($keys));
$p10 = array_values(array_filter($res['rows'], static fn($r) => $r['key'] === 'p:10'))[0] ?? [];
lmp_check(($p10['en']['health'] ?? '') === 'broken' && ($p10['type'] ?? '') === 'product' && ($p10['fa'] ?? '') === $H . 'product/negin/', 'row has type, Persian URL and per-language health', json_encode($p10, JSON_UNESCAPED_UNICODE));
lmp_check(($p10['state'] ?? '') === 'bad', 'row state: bad > miss > unk > ok');

// static rows first, paging math
$db->queries = [];
$res = $repo->page(RowRepository::normalizeQuery(['type' => 'all', 'per' => '10', 'page' => '1']));
$first = $res['rows'][0]['key'] ?? '';
lmp_check($first === 's:home', 'static rows (home, ...) come first on page 1', $first);
lmp_check($res['total'] === 3 + count(LanguageMap::staticRows()), 'total = SQL count + static rows', (string) $res['total']);
$db->queries = [];
$res = $repo->page(RowRepository::normalizeQuery(['type' => 'product', 'per' => '10', 'page' => '1']));
lmp_check(!in_array('s:home', array_column($res['rows'], 'key'), true), 'a type filter hides static rows');
$sqlP = implode("\n", $db->queries);
lmp_check(str_contains($sqlP, "'product'") && !str_contains($sqlP, "'product_cat'"), 'type filter narrows the SQL to that post type', $sqlP);
$db->queries = [];
$res = $repo->page(RowRepository::normalizeQuery(['type' => 'static']));
lmp_check(count($db->queries) === 0 && ($res['rows'][0]['key'] ?? '') === 's:home', 'type=static needs no SQL at all');

// ---- assets ----
$css = (string) @file_get_contents($root . '/assets/css/admin-lang-map.css');
$js  = (string) @file_get_contents($root . '/assets/js/admin-lang-map.js');
lmp_check($css !== '' && is_file($root . '/assets/css/admin-lang-map.min.css'), 'admin-lang-map.css (+ .min) exists');
lmp_check($js !== '' && is_file($root . '/assets/js/admin-lang-map.min.js'), 'admin-lang-map.js (+ .min) exists');
lmp_check(str_contains($css, '@container') && str_contains($css, 'container-type') || str_contains($css, 'container:'), 'CSS responds to the panel width with container queries');
lmp_check(str_contains($css, 'prefers-reduced-motion'), 'CSS honours prefers-reduced-motion');
$unscoped = [];
foreach (preg_split('/}/', (string) preg_replace('#/\*.*?\*/#s', '', $css)) as $block) {
    $sel = trim((string) strstr($block, '{', true));
    if ($sel === '' || str_starts_with($sel, '@') || str_contains($sel, '%') || in_array($sel, ['from', 'to'], true)) {
        continue;
    }
    foreach (explode(',', $sel) as $one) {
        $one = trim($one);
        if ($one !== '' && !str_contains($one, '.es-lm') && !preg_match('/^(from|to|\d+%)$/', $one)) {
            $unscoped[] = $one;
        }
    }
}
lmp_check($unscoped === [], 'every admin CSS selector is scoped under .es-lm', implode(' | ', array_slice($unscoped, 0, 5)));
lmp_check(str_contains($js, 'es_lm_list') && str_contains($js, 'es_lm_save') && str_contains($js, 'nonce'), 'JS talks to es_lm_list / es_lm_save with the nonce');
lmp_check(str_contains($js, 'aria-sort') && str_contains($js, 'replaceState'), 'JS keeps aria-sort and the filter state in the URL');
lmp_check(str_contains($js, "'ArrowDown'") && str_contains($js, "'Escape'"), 'JS has arrow-key cell navigation and Escape handling');
lmp_check(!preg_match('/console\.log/', $js), 'no console.log left in admin JS');
lmp_check(!str_contains($js, "'#hEn'") && !str_contains($js, "'#hAr'"), 'B2-6 the admin JS does not rewrite the server-rendered column heads');
lmp_check(preg_match('/[\x{0600}-\x{06FF}]/u', $js) === 0, 'admin JS has no hard-coded Persian strings (all come translated from PHP)');
// B2-20: every string sent to the JS is used there (unused ones cost translators work and bloat esLangMap)
$lmUnused = [];
foreach (array_keys(AdminPage::strings()) as $lmKey) {
    if (!preg_match('/\bT\.' . preg_quote($lmKey, '/') . '\b/', $js)) {
        $lmUnused[] = $lmKey;
    }
}
lmp_check($lmUnused === [] && !preg_match('/\bT\[/', $js), 'B2-20 every key of AdminPage::strings() is read by the admin JS as T.<key>', implode(', ', $lmUnused));

// ---- A-10 (audit round 1): with the map off, a custom base that the legacy block still reads is said honestly ----
lm_set_options(['lang_map_enable' => '0', 'lang_map_base_en' => 'https://en.example.com/', 'lang_map_base_ar' => '']);
$GLOBALS['__lm']['caps'] = ['manage_options' => true];
ob_start();
(new AdminPage())->render();
$offHtml = (string) ob_get_clean();
lmp_check(str_contains($offHtml, 'es-lm-note--legacy'), 'A-10 map off + a base outside /en /ar: the note says the old header hreflang already uses these links');
lmp_check(apply_filters('erfansanat_enable_hreflang', true) === true || !has_filter('erfansanat_enable_hreflang'), 'A-10 the legacy block itself is left as is while the map is off (no silent SEO change)');
lm_set_options(['lang_map_base_en' => '']);
ob_start();
(new AdminPage())->render();
$offHtml = (string) ob_get_clean();
lmp_check(!str_contains($offHtml, 'es-lm-note--legacy'), 'A-10 with the default /en /ar bases no such note');

// ---- A-14 (audit round 1): counter/coverage caches use one fixed key, checked against the version ----
$GLOBALS['__es_transients'] = [];
$repo14 = new RowRepository(new LmFakeWpdb());
$q14 = RowRepository::normalizeQuery([]);
$repo14->counts($q14);
$repo14->coverage();
LanguageMap::bump();
$repo14->counts($q14);
$repo14->coverage();
LanguageMap::bump();
$repo14->counts($q14);
$repo14->coverage();
$tk = array_keys($GLOBALS['__es_transients']);
lmp_check(count(preg_grep('/^es_lm_types/', $tk)) === 1, 'A-14 one es_lm_types transient after two version bumps (no per-version rows in wp_options)', json_encode($tk));
lmp_check(count(preg_grep('/^es_lm_cov/', $tk)) === 1, 'A-14 one es_lm_cov transient after two version bumps', json_encode($tk));
$GLOBALS['__es_transients']['es_lm_cov'] = ['v' => LanguageMap::version() - 1, 'd' => ['rows' => 999, 'en' => [], 'ar' => []]];
lmp_check(($repo14->coverage()['rows'] ?? 0) !== 999, 'A-14 a cache entry from an older version is ignored');

// ---- A2-2 (audit round 2): search finds a row by its Arabic/Persian URL, typed decoded or encoded ----
$GLOBALS['__es_transients'] = [];
$q22 = RowRepository::normalizeQuery(['q' => '%D9%85%D9%86']);
lmp_check($q22['q'] !== '', 'A2-2 an encoded search is not erased to an empty query (which would list every row)', json_encode($q22));
$q22 = RowRepository::normalizeQuery(['q' => " <b>منتج</b>\n "]);
lmp_check($q22['q'] === 'منتج', 'A2-2 the search text is still stripped of tags and whitespace', json_encode($q22, JSON_UNESCAPED_UNICODE));
LanguageMap::setUrl('static', 'home', 'ar', $H . 'ar/%D9%85%D9%86%D8%AA%D8%AC/');
$repo22 = new RowRepository(new LmFakeWpdb());
$found = static fn(string $q): array => array_column($repo22->page(RowRepository::normalizeQuery(['type' => 'static', 'q' => $q]))['rows'], 'key');
lmp_check($found('منتج') === ['s:home'], 'A2-2 the decoded text the table shows finds the static row with an encoded Arabic URL', json_encode($found('منتج')));
lmp_check($found('%D9%85%D9%86%D8%AA%D8%AC') === ['s:home'], 'A2-2 the encoded form finds it too, and only it', json_encode($found('%D9%85%D9%86%D8%AA%D8%AC')));
$db22 = new LmFakeWpdb();
(new RowRepository($db22))->page(RowRepository::normalizeQuery(['type' => 'all', 'q' => 'منتج']));
$sql22 = implode("\n", $db22->queries);
lmp_check(str_contains($sql22, 'D9') && str_contains($sql22, '%D9') || str_contains($sql22, '\\\\%D9'), 'A2-2 the SQL search also matches the percent-encoded (uppercase) form stored in en/ar', $sql22);
lmp_check(str_contains($sql22, 'd9'), 'A2-2 and the lowercase form WordPress keeps in post_name', '');
$ajaxSrc = (string) file_get_contents($root . '/inc/LanguageMap/AjaxController.php');
lmp_check(preg_match("/'q'\s*=>\s*\\\$this->str\('q'\)/", $ajaxSrc) === 0, 'A2-2 es_lm_list does not read q through sanitize_text_field (it strips %XX)');
$csvSrc = (string) file_get_contents($root . '/inc/LanguageMap/CsvTransfer.php');
lmp_check(!str_contains($csvSrc, "sanitize_text_field(wp_unslash(\$_GET['q']))"), 'A2-2 nor does the CSV export');
// ---- A3-3 (audit round 3): a search whose decoded form is not UTF-8 (a cut %XX) never sends invalid bytes to SQL ----
foreach (['%D9', '%D9%8', '%FF', '%D9%85%D9'] as $q33) {
    $forms33 = RowRepository::searchForms($q33);
    $bad33   = array_values(array_filter($forms33, static fn(string $f): bool => !mb_check_encoding($f, 'UTF-8')));
    lmp_check($bad33 === [] && in_array($q33, $forms33, true), "A3-3 q={$q33}: every search form is valid UTF-8 and the text as typed is kept", json_encode(array_map('bin2hex', $forms33)));
    $db33 = new LmFakeWpdb();
    (new RowRepository($db33))->page(RowRepository::normalizeQuery(['type' => 'all', 'q' => $q33]));
    lmp_check(mb_check_encoding(implode("\n", $db33->queries), 'UTF-8'), "A3-3 q={$q33}: the SQL sent is valid UTF-8 (MySQL would refuse the whole query)");
}
lmp_check($found('%D9') === ['s:home'], 'A3-3 a cut-off encoded search still finds the row by the text as typed', json_encode($found('%D9')));
LanguageMap::setUrl('static', 'home', 'ar', '');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
