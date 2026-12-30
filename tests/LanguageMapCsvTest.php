<?php
/**
 * #33 slice (f): CSV export / import with a preview diff.
 *
 * GOAL: the map round-trips through Excel-friendly CSV (UTF-8 BOM, formula injection
 * neutralized); an import first shows new / changed / invalid / unchanged cells, keeps the
 * plan for the uploading user only, and applies only valid cells the user may edit; an
 * empty cell never deletes anything.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
function get_term_by($field, $value, $taxonomy = '', $output = OBJECT, $filter = 'raw') {
    foreach ($GLOBALS['__lm']['terms'] as $t) {
        if ($field === 'slug' && $t->slug === $value && ($taxonomy === '' || $t->taxonomy === $taxonomy)) {
            return $t;
        }
    }
    return false;
}
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\CsvTransfer;
use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\UrlValidator;

$passed = 0;
$failed = 0;
function lmv_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (f) CSV export / import ===\n";

if (!class_exists(CsvTransfer::class)) {
    lmv_check(false, 'CsvTransfer class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

$H = 'http://ese-new-theme.test/';
lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
lm_post(11, 'product', '=HYPERLINK("http://x")', 'ava', $H . 'product/ava/');
lm_post(12, 'page', 'درباره ما', 'about', $H . 'about/');
lm_term(20, 'product_cat', 'چراغ پارکی', 'park', $H . 'product-category/park/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::setUrl('post', 12, 'ar', $H . 'ar/about/');

// ---- export ----
$csv = (new CsvTransfer())->buildCsv([
    ['key' => 'p:10', 'type' => 'product', 'title' => 'نگین', 'fa' => $H . 'product/negin/', 'en' => ['url' => $H . 'en/product/negin/', 'health' => 'ok'], 'ar' => ['url' => '', 'health' => 'unchecked']],
    ['key' => 'p:11', 'type' => 'product', 'title' => '=HYPERLINK("http://x")', 'fa' => $H . 'product/ava/', 'en' => ['url' => '', 'health' => 'unchecked'], 'ar' => ['url' => '', 'health' => 'unchecked']],
]);
lmv_check(str_starts_with($csv, "\xEF\xBB\xBF"), 'export starts with a UTF-8 BOM (Excel)');
$lines = preg_split('/\r?\n/', trim(substr($csv, 3)));
lmv_check(($lines[0] ?? '') === 'key,type,title,fa_url,en_url,ar_url,en_status,ar_status', 'header columns', $lines[0] ?? '');
lmv_check(str_contains($csv, "\"'=HYPERLINK"), 'cells starting with = are neutralized (no formula injection)');
lmv_check(str_contains($lines[1] ?? '', 'نگین') && str_contains($lines[1] ?? '', $H . 'en/product/negin/'), 'row carries title and URLs');

$GLOBALS['__lm']['caps'] = ['manage_options' => false];
$_GET = ['_wpnonce' => wp_create_nonce('es_lang_map')];
$died = '';
try {
    (new CsvTransfer())->handleExport();
} catch (LmJsonSent $e) {
    $died = $e->getMessage();
}
lmv_check(str_starts_with($died, 'die:'), 'export without manage_options dies');
$GLOBALS['__lm']['caps'] = ['manage_options' => true];
$_GET = ['_wpnonce' => 'bad'];
$died = '';
try {
    (new CsvTransfer())->handleExport();
} catch (LmJsonSent $e) {
    $died = $e->getMessage();
}
lmv_check(str_starts_with($died, 'die:'), 'export with a bad nonce dies');

final class LmCsvProbe extends CsvTransfer {
    public string $sent = '';
    public string $filename = '';
    protected function send(string $filename, string $csv): void { $this->filename = $filename; $this->sent = $csv; }
    protected function finish(): void {}
}
$_GET = ['_wpnonce' => wp_create_nonce('es_lang_map'), 'keys' => 'p:10,p:12,bad'];
$probe = new LmCsvProbe();
$probe->handleExport();
lmv_check(str_contains($probe->sent, 'p:10') && str_contains($probe->sent, 'p:12') && !str_contains($probe->sent, 'bad,'), 'export of selected keys only', $probe->sent);
lmv_check(str_ends_with($probe->filename, '.csv') && preg_match('/^[a-z0-9._-]+$/', $probe->filename) === 1, 'safe download filename', $probe->filename);

// ---- import preview ----
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true, 'manage_categories' => true, 'edit_post:12' => false];
$in = "\xEF\xBB\xBF" . "fa_url,en_url,ar_url,key\n"
    . "{$H}product/negin/,{$H}en/product/negin/,{$H}ar/product/negin/,\n"   // en same, ar new
    . ",{$H}en/product/ava-2/,,p:11\n"                                       // by key: en new
    . "{$H}product-category/park/,{$H}en/c/park/,https://evil.example/ar/x/,\n" // term: en new, ar bad host
    . "{$H}about/,{$H}en/about/,,\n"                                          // forbidden row
    . "{$H}does-not-exist/,{$H}en/x/,,\n"                                     // unknown fa page
    . "{$H}product/ava/,{$H}en/product/negin/,,\n";                           // duplicate en url (owned by p:10)
$prev = (new CsvTransfer())->preview($in, 7);
lmv_check(is_array($prev) && isset($prev['token']) && preg_match('/^[a-zA-Z0-9]{12,}$/', (string) $prev['token']) === 1, 'preview returns a token', json_encode($prev, JSON_UNESCAPED_UNICODE));
$byCell = [];
foreach ((array) ($prev['rows'] ?? []) as $r) {
    $byCell[$r['key'] . '|' . $r['lang']] ??= $r; // first occurrence per cell
}
lmv_check(($byCell['p:10|en']['state'] ?? '') === 'same', 'unchanged cell → same');
lmv_check(($byCell['p:10|ar']['state'] ?? '') === 'new', 'new cell → new');
lmv_check(($byCell['p:11|en']['state'] ?? '') === 'new', 'rows resolve by key when given');
lmv_check(($byCell['t:20|en']['state'] ?? '') === 'new', 'term rows resolve by their Persian URL');
lmv_check(($byCell['t:20|ar']['state'] ?? '') === 'bad' && ($byCell['t:20|ar']['why'] ?? '') !== '', 'invalid URL → bad with a reason');
lmv_check(($byCell['p:12|en']['state'] ?? '') === 'bad', 'a row the user cannot edit → bad');
$unknown = array_values(array_filter((array) $prev['rows'], static fn($r) => ($r['fa'] ?? '') === $H . 'does-not-exist/'));
lmv_check(($unknown[0]['state'] ?? '') === 'bad', 'an unknown Persian page → bad');
lmv_check(($byCell['p:11|en']['state'] ?? '') === 'new' && count(array_filter((array) $prev['rows'], static fn($r) => ($r['state'] ?? '') === 'bad' && str_contains((string) ($r['url'] ?? ''), 'en/product/negin/'))) === 1, 'a URL already used by another row → bad (duplicate)');
$sum = (array) ($prev['summary'] ?? []);
lmv_check(($sum['new'] ?? 0) === 3 && ($sum['same'] ?? 0) === 1 && ($sum['bad'] ?? 0) === 4, 'summary counts new / same / bad', json_encode($sum));
lmv_check(LanguageMap::getUrl('post', 10, 'ar') === '', 'preview writes nothing');

// ---- apply ----
$res = (new CsvTransfer())->apply((string) $prev['token'], 8);
lmv_check(is_wp_error($res), 'another user cannot apply the plan');
$res = (new CsvTransfer())->apply((string) $prev['token'], 7);
lmv_check(is_array($res) && ($res['applied'] ?? 0) === 3, 'apply writes the 3 valid new cells', json_encode($res));
lmv_check(LanguageMap::getUrl('post', 10, 'ar') === $H . 'ar/product/negin/' && get_term_meta(20, 'hrefmeta_en', true) === $H . 'en/c/park/', 'values are stored');
lmv_check(LanguageMap::getUrl('post', 12, 'en') === '' && LanguageMap::getUrl('post', 12, 'ar') === $H . 'ar/about/', 'forbidden row and empty cells are untouched');
$res = (new CsvTransfer())->apply((string) $prev['token'], 7);
lmv_check(is_wp_error($res), 'a plan applies once (token is consumed)');

$bad = (new CsvTransfer())->preview("title,foo\nx,y\n", 7);
lmv_check(is_wp_error($bad), 'a CSV without fa_url/key columns is rejected');
$big = (new CsvTransfer())->preview("fa_url\n" . str_repeat($H . "x/\n", 5001), 7);
lmv_check(is_wp_error($big), 'more than 5000 rows is rejected');
$up = CsvTransfer::readUpload(['tmp_name' => __FILE__, 'size' => 100, 'error' => 0, 'name' => 'x.csv']);
lmv_check(is_wp_error($up), 'a path that was not uploaded through PHP is refused');
$up = CsvTransfer::readUpload(['tmp_name' => '', 'size' => 3 * 1024 * 1024, 'error' => 0, 'name' => 'x.csv']);
lmv_check(is_wp_error($up), 'files over 2 MB are refused');

// ---- A-3 (audit round 1): a full export is one keyset pass, not page() + COUNT per 50 rows ----
final class LmCsvKeysetDb {
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $queries = [];
    public int $n = 1200;
    public function prepare($query, ...$args) {
        $args = (count($args) === 1 && is_array($args[0])) ? $args[0] : $args;
        $i = 0;
        return preg_replace_callback('/%[dsf]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++] ?? '';
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function esc_like($text) { return addcslashes((string) $text, '_%\\'); }
    public function get_results($sql, $output = OBJECT) {
        $this->queries[] = $sql;
        $after = preg_match("/lm\.id > (\d+)/", $sql, $m) ? (int) $m[1] : 0;
        $limit = preg_match('/LIMIT (\d+)\s*$/', $sql, $m) ? (int) $m[1] : 10;
        $out = [];
        for ($id = $after + 1; $id <= $this->n && count($out) < $limit; $id++) {
            $out[] = ['kind' => 'p', 'id' => (string) $id, 'title' => "row {$id}", 'otype' => 'product', 'slug' => "r{$id}", 'en' => null, 'ar' => null, 'code_en' => null, 'code_ar' => null];
        }
        return $out;
    }
    public function get_var($sql) { $this->queries[] = $sql; return $this->n; }
    public function get_row($sql, $output = OBJECT) { $this->queries[] = $sql; return []; }
}
$GLOBALS['wpdb'] = new LmCsvKeysetDb();
$GLOBALS['__lm']['caps'] = ['manage_options' => true];
$_GET = ['_wpnonce' => wp_create_nonce('es_lang_map'), 'type' => 'all', 'status' => 'all', 'q' => ''];
$probe = new LmCsvProbe();
$probe->handleExport();
$q = $GLOBALS['wpdb']->queries;
$counts = count(array_filter($q, static fn($s) => stripos($s, 'COUNT(') !== false));
lmv_check(count($q) <= (int) ceil(1200 / 500) + 1, 'A-3 exporting 1,200 rows runs ≤ ceil(N/500)+1 queries', count($q) . ' queries');
lmv_check($counts <= 1, 'A-3 at most one COUNT query for the whole export', (string) $counts);
lmv_check(!preg_grep('/OFFSET\s+[1-9]/', $q), 'A-3 no growing OFFSET scans (keyset chunks instead)');
$lines = array_filter(explode("\n", trim(substr($probe->sent, 3))));
lmv_check(count($lines) === 1 + count(LanguageMap::staticRows()) + 1200, 'A-3 the CSV still holds every row (header + static + 1,200)', (string) count($lines));

// ---- A2-5 (audit round 2): duplicate detection costs one query per object type, and none per CSV cell ----
$GLOBALS['wpdb'] = null;
$GLOBALS['__lm']['n_get_posts'] = 0;
$GLOBALS['__lm']['n_get_terms'] = 0;
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/%D9%85%D9%86%D8%AA%D8%AC/');
$owner = LanguageMap::findOwner('ar', $H . 'ar/%D9%85%D9%86%D8%AA%D8%AC', 'p:11');
lmv_check($owner === 'p:10', 'A2-5 setup: a variant spelling still finds the owner', (string) $owner);
$n = $GLOBALS['__lm']['n_get_posts'] + $GLOBALS['__lm']['n_get_terms'];
lmv_check($GLOBALS['__lm']['n_get_posts'] <= 1 && $GLOBALS['__lm']['n_get_terms'] <= 1, 'A2-5 one findOwner() on an Arabic URL runs ≤ 1 get_posts + 1 get_terms (not one pair per variant)', $GLOBALS['__lm']['n_get_posts'] . ' + ' . $GLOBALS['__lm']['n_get_terms']);
$GLOBALS['__lm']['n_get_posts'] = 0;
$GLOBALS['__lm']['n_get_terms'] = 0;
lmv_check(LanguageMap::findOwner('ar', $H . 'ar/%D9%85%D9%86%D8%AA%D8%AC/x/', null) === null, 'A2-5 an unused URL has no owner');
lmv_check($GLOBALS['__lm']['n_get_posts'] <= 1 && $GLOBALS['__lm']['n_get_terms'] <= 1, 'A2-5 and costs the same single pair of queries');
final class LmOwnerIndexDb {
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $queries = [];
    public function prepare($query, ...$args) {
        $args = (count($args) === 1 && is_array($args[0])) ? $args[0] : $args;
        $i = 0;
        return preg_replace_callback('/%[dsf]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++] ?? '';
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function esc_like($text) { return addcslashes((string) $text, '_%\\'); }
    public function get_results($sql, $output = OBJECT) {
        $this->queries[] = $sql;
        $out   = [];
        $term  = str_contains($sql, 'wp_termmeta');
        $store = $term ? ($GLOBALS['__es_term_meta'] ?? []) : ($GLOBALS['__es_post_meta'] ?? []);
        foreach ($store as $id => $meta) {
            foreach (['hrefmeta_en', 'hrefmeta_ar'] as $k) {
                if (isset($meta[$k]) && $meta[$k] !== '') {
                    $out[] = ['id' => (string) $id, 'meta_key' => $k, 'meta_value' => (string) $meta[$k]];
                }
            }
        }
        return $out;
    }
}
$GLOBALS['wpdb'] = new LmOwnerIndexDb();
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true, 'manage_categories' => true];
$csv = "key,en_url\n";
for ($i = 0; $i < 100; $i++) {
    $csv .= "p:11,{$H}en/product/bulk-{$i}/\n";
}
$csv .= "p:11,{$H}en/product/negin/\n"; // owned by p:10 → duplicate
$GLOBALS['__lm']['n_get_posts'] = 0;
$GLOBALS['__lm']['n_get_terms'] = 0;
$prev5 = (new CsvTransfer())->preview($csv, 7);
$metaQ = $GLOBALS['__lm']['n_get_posts'] + $GLOBALS['__lm']['n_get_terms'] + count($GLOBALS['wpdb']->queries);
lmv_check($metaQ <= 4, 'A2-5 a 101-row preview runs O(1) meta queries for the duplicate check, not one pair per cell', $metaQ . ' queries');
$dup = array_values(array_filter((array) ($prev5['rows'] ?? []), static fn($r) => str_contains((string) ($r['url'] ?? ''), 'en/product/negin/')));
lmv_check(($dup[0]['state'] ?? '') === 'bad', 'A2-5 the preloaded index still flags a URL owned by another row', json_encode($dup, JSON_UNESCAPED_UNICODE));
$csv2 = "key,en_url\n";
for ($i = 100; $i < 140; $i++) {
    lm_post($i, 'product', "p{$i}", "p{$i}", $H . "product/p{$i}/");
    $csv2 .= "p:{$i},{$H}en/product/fresh-{$i}/\n";
}
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true];
$prev6 = (new CsvTransfer())->preview($csv2, 7);
LanguageMap::setUrl('post', 12, 'en', $H . 'en/product/fresh-139/'); // taken by another row after the preview
$GLOBALS['__lm']['n_get_posts'] = 0;
$GLOBALS['__lm']['n_get_terms'] = 0;
$GLOBALS['wpdb']->queries = [];
$res6 = (new CsvTransfer())->apply((string) ($prev6['token'] ?? ''), 7);
$metaQ = $GLOBALS['__lm']['n_get_posts'] + $GLOBALS['__lm']['n_get_terms'] + count($GLOBALS['wpdb']->queries);
lmv_check($metaQ <= 4, 'A2-5 applying 40 cells runs O(1) meta queries for the duplicate check', $metaQ . ' queries');
lmv_check(is_array($res6) && ($res6['applied'] ?? 0) === 39 && ($res6['rejected'] ?? 0) === 1, 'A2-5 apply re-reads the owners: a URL taken since the preview is still refused', json_encode($res6));

// ---- A3-4 (audit round 3): findOwner() and the preloaded owner index agree on every URL ----
final class LmOwnerStatusDb {
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $queries = [];
    public string $last_error = '';
    public function prepare($query, ...$args) {
        $args = (count($args) === 1 && is_array($args[0])) ? $args[0] : $args;
        $i = 0;
        return preg_replace_callback('/%[dsf]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++] ?? '';
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function get_results($sql, $output = OBJECT) {
        $this->queries[] = $sql;
        $this->last_error = ''; // like wpdb::flush() before each query
        $term    = str_contains($sql, 'wp_termmeta');
        $store   = $term ? ($GLOBALS['__es_term_meta'] ?? []) : ($GLOBALS['__es_post_meta'] ?? []);
        // Honour a post_status NOT IN (...) / IN (...) filter the way MySQL would.
        $notIn = preg_match("/post_status NOT IN \(([^)]*)\)/", $sql, $m) ? array_map(static fn($s) => trim($s, " '"), explode(',', $m[1])) : null;
        $in    = preg_match("/post_status IN \(([^)]*)\)/", $sql, $m2) ? array_map(static fn($s) => trim($s, " '"), explode(',', $m2[1])) : null;
        $out = [];
        foreach ($store as $id => $meta) {
            if (!$term) {
                $st = (string) ($GLOBALS['__lm']['posts'][$id]->post_status ?? 'publish');
                if (($notIn !== null && in_array($st, $notIn, true)) || ($in !== null && !in_array($st, $in, true))) {
                    continue;
                }
            }
            foreach (['hrefmeta_en', 'hrefmeta_ar'] as $k) {
                if (isset($meta[$k]) && $meta[$k] !== '') {
                    $out[] = ['id' => (string) $id, 'meta_key' => $k, 'meta_value' => (string) $meta[$k]];
                }
            }
        }
        return $out;
    }
}
$GLOBALS['__es_post_meta'] = [];
$GLOBALS['__es_term_meta'] = [];
lm_post(300, 'product', 'Alpha', 'alpha', $H . 'product/alpha/');
lm_post(301, 'product', 'Trashed', 'trashed', $H . 'product/trashed/')->post_status = 'trash';
lm_post(302, 'product', 'Draft', 'draft', $H . 'product/draft/')->post_status = 'auto-draft';
lm_post(303, 'product', 'Legacy', 'legacy', $H . 'product/legacy/');
lm_post(304, 'product', 'Meem', 'meem', $H . 'product/meem/');
lm_post(305, 'product', 'Private', 'private', $H . 'product/private/')->post_status = 'private';
// A4-1: non-canonical spellings left by older saves (metabox, pre-canonical imports).
lm_post(400, 'product', 'Hex letter', 'hex-letter', $H . 'product/hex-letter/');
lm_post(401, 'product', 'Half decoded', 'half-decoded', $H . 'product/half-decoded/');
lm_post(402, 'product', 'Encoded slash', 'encoded-slash', $H . 'product/encoded-slash/');
lm_post(404, 'product', 'Encoded parens', 'encoded-parens', $H . 'product/encoded-parens/');
lm_post(405, 'product', 'Lone percent', 'lone-percent', $H . 'product/lone-percent/');
update_post_meta(300, 'hrefmeta_en', $H . 'en/product/Alpha/');
update_post_meta(301, 'hrefmeta_en', $H . 'en/product/trashed/');
update_post_meta(302, 'hrefmeta_en', $H . 'en/product/draft/');
update_post_meta(303, 'hrefmeta_en', 'http://ESE-NEW-THEME.test/en/product/legacy'); // legacy metabox value: host in capitals, no slash
update_post_meta(304, 'hrefmeta_en', $H . 'en/product/%d9%85/');                      // lowercase hex
update_post_meta(305, 'hrefmeta_en', $H . 'en/product/private/');
update_post_meta(400, 'hrefmeta_en', $H . 'en/product/%41bc/');        // an unreserved letter percent-encoded
update_post_meta(401, 'hrefmeta_en', $H . 'en/product/محصول%20x/');    // legacy: half decoded
update_post_meta(402, 'hrefmeta_en', $H . 'en/product/a%2Fb/');        // %2F is part of the segment, not a separator
update_post_meta(404, 'hrefmeta_en', $H . 'en/product/x%28y%29/');     // sub-delims percent-encoded
update_post_meta(405, 'hrefmeta_en', $H . 'en/product/100%/');         // A5-1: legacy value with a bare % (esc_url_raw keeps it)
$expect34 = [
    $H . 'en/product/Alpha/'   => 'p:300',
    $H . 'en/product/Alpha'    => 'p:300',
    $H . 'en/product/alpha/'   => null,    // the path keeps its case: /alpha is another page than /Alpha
    $H . 'en/product/trashed/' => null,    // a trashed post owns nothing
    $H . 'en/product/draft/'   => null,    // nor does an auto-draft
    $H . 'en/product/legacy/'  => 'p:303', // the host is case-insensitive
    $H . 'en/product/%D9%85/'  => 'p:304', // percent-hex case does not matter
    $H . 'en/product/م/'       => 'p:304',
    $H . 'en/product/private/' => 'p:305', // a private post still owns its URL
    // A4-1: both paths compare canonicalPath() per segment, so any spelling of the same path matches
    $H . 'en/product/Abc/'     => 'p:400',
    $H . 'en/product/%D9%85%D8%AD%D8%B5%D9%88%D9%84%20x/' => 'p:401',
    $H . 'en/product/a/b/'     => null,    // two segments: another path than a%2Fb
    $H . 'en/product/a%2fb/'   => 'p:402',
    $H . 'en/product/x(y)/'    => 'p:404',
    // A5-1: a stored bare % is the same path as %25, in both paths
    $H . 'en/product/100%25/'  => 'p:405',
];
$GLOBALS['__lm']['meta_ci'] = true; // findOwner() queries run under MySQL's case-insensitive collation
$direct34 = [];
$GLOBALS['wpdb'] = null;
foreach (array_keys($expect34) as $u) {
    $direct34[$u] = LanguageMap::findOwner('en', $u, null);
}
$GLOBALS['wpdb'] = new LmOwnerStatusDb();
$indexed34 = LanguageMap::withOwnerIndex(static function () use ($expect34): array {
    $out = [];
    foreach (array_keys($expect34) as $u) {
        $out[$u] = LanguageMap::findOwner('en', $u, null);
    }
    return $out;
});
$GLOBALS['__lm']['meta_ci'] = false;
lmv_check($direct34 === $indexed34, 'A3-4 findOwner() and the CSV owner index return the same owner for the same URLs', json_encode(['direct' => $direct34, 'index' => $indexed34], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
foreach ($expect34 as $u => $want) {
    lmv_check($direct34[$u] === $want && $indexed34[$u] === $want, 'A3-4 ' . rawurldecode(substr($u, strlen($H))) . ' → ' . ($want ?? 'no owner') . ' in both paths', json_encode([$direct34[$u], $indexed34[$u]]));
}
foreach ([300, 301, 302, 303, 304, 305, 400, 401, 402, 404, 405] as $id34) {
    delete_post_meta($id34, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id34]);
}

// ---- A5-2 (audit round 5): a REGEXP the database cannot run never lets a duplicate through ----
// MySQL 8 stops a long pattern with "backtrack stack overflow", MariaDB with "regular expression
// is too large"; $wpdb only records last_error and get_posts() returns []. findOwner() must not
// read that as "no owner".
$long52  = $H . 'en/product/' . str_repeat('long-segment-', 70) . 'end/'; // ~950 chars
$short52 = $H . 'en/product/short-' . str_repeat('x', 40) . '/';
lm_post(420, 'product', 'Long', 'long', $H . 'product/long/');
lm_post(421, 'product', 'Short', 'short', $H . 'product/short/');
update_post_meta(420, 'hrefmeta_en', $long52);
update_post_meta(421, 'hrefmeta_en', $short52);
$db52 = new LmOwnerStatusDb();
$GLOBALS['wpdb'] = $db52;
$GLOBALS['__lm']['meta_ci'] = true;
$GLOBALS['__lm']['regexp_max'] = 8000; // the shim's REGEXP fails above this many pattern bytes, like the engines' limits
lmv_check(LanguageMap::findOwner('en', $long52, null) === 'p:420', 'A5-2 a ~950-char URL whose REGEXP the database cannot run still finds its owner (fail closed)');
$GLOBALS['__lm']['regexp_max'] = 50;
lmv_check(LanguageMap::findOwner('en', $short52, null) === 'p:421', 'A5-2 when the REGEXP query fails ($wpdb->last_error), findOwner() falls back to the owner index');
lmv_check(LanguageMap::findOwner('en', $short52, 'p:421') === null, 'A5-2 the fallback still honours the row being edited (exceptKey)');
unset($GLOBALS['__lm']['regexp_max']);
$db52->last_error = '';
$db52->queries    = [];
lmv_check(LanguageMap::findOwner('en', $short52, null) === 'p:421' && $db52->queries === [], 'A5-2 a REGEXP that runs keeps the one-query lookup (no index load)', (string) count($db52->queries));
$GLOBALS['__lm']['meta_ci'] = false;
$GLOBALS['wpdb'] = null;
foreach ([420, 421] as $id52) {
    delete_post_meta($id52, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id52]);
}

// ---- A6-1 (audit round 6): the owner lookup never reads a cached (failed) query ----
// WP_Query and WP_Term_Query cache an empty result even when the SQL failed; the next identical
// lookup would read it as "no owner" with an empty last_error. findOwner() turns the cache off.
lm_post(430, 'product', 'Cache', 'cache', $H . 'product/cache/');
update_post_meta(430, 'hrefmeta_en', $H . 'en/product/cache-61/');
$GLOBALS['wpdb'] = new LmOwnerStatusDb();
unset($GLOBALS['__lm']['args_get_posts'], $GLOBALS['__lm']['args_get_terms']);
add_filter('erfansanat_lang_map_taxonomies', static fn() => ['product_cat' => 'product_cat']);
LanguageMap::findOwner('en', $H . 'en/product/cache-unused/', null); // no owner: both queries run
remove_all_filters('erfansanat_lang_map_taxonomies');
lmv_check(($GLOBALS['__lm']['args_get_posts']['cache_results'] ?? null) === false, 'A6-1 the owner get_posts() runs with cache_results => false', json_encode($GLOBALS['__lm']['args_get_posts'] ?? null));
lmv_check(!isset($GLOBALS['__lm']['args_get_terms']) || ($GLOBALS['__lm']['args_get_terms']['cache_results'] ?? null) === false, 'A6-1 the owner get_terms() runs with cache_results => false', json_encode($GLOBALS['__lm']['args_get_terms'] ?? null));
lmv_check(isset($GLOBALS['__lm']['args_get_terms']), 'A6-1 the term lookup ran (taxonomies are configured in this test)');

// ---- A6-2 (audit round 6): the length cap reads the query part decoded once ----
// %2541 in a query is the pattern-side text %41 (3 characters); decoding it twice counted 1, so a
// long query slipped under the cap and its REGEXP overflowed MySQL 8.4's backtrack stack.
$q62 = $H . 'en/product/x?q=' . str_repeat('%2541', 400);
lm_post(431, 'product', 'Query', 'query', $H . 'product/query/');
update_post_meta(431, 'hrefmeta_en', $q62);
$GLOBALS['__lm']['meta_ci'] = true;
$GLOBALS['__lm']['n_get_posts'] = 0;
$GLOBALS['__lm']['n_get_terms'] = 0;
$db62 = new LmOwnerStatusDb();
$GLOBALS['wpdb'] = $db62;
$own62 = LanguageMap::findOwner('en', $q62, null);
lmv_check($own62 === 'p:431' && $GLOBALS['__lm']['n_get_posts'] === 0 && $GLOBALS['__lm']['n_get_terms'] === 0 && count($db62->queries) > 0, 'A6-2 x?q=%2541×400 is answered from the owner index, no REGEXP issued', json_encode(['owner' => $own62, 'get_posts' => $GLOBALS['__lm']['n_get_posts'], 'index_queries' => count($db62->queries)]));
// A short path whose pattern is still huge (multi-byte letters) also goes to the index.
$big62 = $H . 'en/product/' . str_repeat('م', 570) . '/';
lm_post(432, 'product', 'Big pattern', 'big-pattern', $H . 'product/big-pattern/');
update_post_meta(432, 'hrefmeta_en', UrlValidator::canonicalUrl($big62));
$GLOBALS['__lm']['n_get_posts'] = 0;
$own62b = LanguageMap::findOwner('en', $big62, null);
lmv_check($own62b === 'p:432' && $GLOBALS['__lm']['n_get_posts'] === 0, 'A6-2 a REGEXP pattern above the byte cap (570 Persian letters) is answered from the owner index', json_encode(['owner' => $own62b, 'get_posts' => $GLOBALS['__lm']['n_get_posts']]));
$GLOBALS['__lm']['meta_ci'] = false;

// ---- A6-3 (audit round 6): when neither the REGEXP nor the index can be read, nothing is accepted ----
final class LmOwnerDeadDb {
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $queries = [];
    public string $last_error = '';
    public function prepare($query, ...$args) { return (string) $query; }
    public function get_results($sql, $output = OBJECT) {
        $this->queries[] = $sql;
        $this->last_error = 'Lost connection to server during query'; // flushed, then the query fails
        return [];
    }
}
$unknown63 = defined(LanguageMap::class . '::OWNER_UNKNOWN') ? constant(LanguageMap::class . '::OWNER_UNKNOWN') : '(no OWNER_UNKNOWN)';
$short63 = $H . 'en/product/dead-' . str_repeat('y', 40) . '/';
lm_post(433, 'product', 'Dead', 'dead', $H . 'product/dead/');
update_post_meta(433, 'hrefmeta_en', $short63);
$GLOBALS['wpdb'] = new LmOwnerDeadDb();
$GLOBALS['__lm']['regexp_max'] = 50; // the REGEXP fails too
$own63 = LanguageMap::findOwner('en', $short63, null);
lmv_check($own63 !== null && $own63 === $unknown63, 'A6-3 REGEXP and owner index both failing → findOwner() returns the OWNER_UNKNOWN sentinel, not "no owner"', var_export($own63, true));
$free63 = LanguageMap::findOwner('en', $H . 'en/product/free-' . str_repeat('z', 40) . '/', null);
lmv_check($free63 === $unknown63, 'A6-3 an unused URL is "unknown" too while the database fails (never reported free)', var_export($free63, true));
$long63 = $H . 'en/product/' . str_repeat('dead-segment-', 70) . 'end/';
$own63l = LanguageMap::findOwner('en', $long63, null);
lmv_check($own63l === $unknown63, 'A6-3 a long URL (index first) with both lookups failing is "unknown"', var_export($own63l, true));
$GLOBALS['__lm']['regexp_max'] = 50;
$v63 = UrlValidator::validate('en', $short63, 'p:999');
lmv_check(($v63['ok'] ?? true) === false && ($v63['code'] ?? '') === 'unverified' && str_contains((string) ($v63['message'] ?? ''), 'بررسی تکراری بودن ممکن نشد') && !isset($v63['owner']), 'A6-3 UrlValidator refuses the save with the "cannot verify uniqueness" error', json_encode($v63, JSON_UNESCAPED_UNICODE));
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true, 'manage_categories' => true];
$prev63 = (new CsvTransfer())->preview("key,en_url\np:433,{$short63}\n", 7);
$row63 = array_values(array_filter((array) ($prev63['rows'] ?? []), static fn($r) => ($r['key'] ?? '') === 'p:433'));
lmv_check(($row63[0]['state'] ?? '') === 'bad' && str_contains((string) ($row63[0]['why'] ?? ''), 'بررسی تکراری بودن ممکن نشد'), 'A6-3 the CSV preview marks such a row as an error with that message', json_encode($row63, JSON_UNESCAPED_UNICODE));
unset($GLOBALS['__lm']['regexp_max']);
$GLOBALS['wpdb'] = null;
foreach ([430, 431, 432, 433] as $id6) {
    delete_post_meta($id6, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id6]);
}

// ---- A7-1 (audit round 7): a query ending in an encoded slash is still a duplicate ----
// ownerParts() decodes the query and strips its trailing slashes, so ?q=a%2F compares as ?q=a;
// the REGEXP tail must also allow %2F there, or the normal (REGEXP) path says "no owner".
$GLOBALS['wpdb'] = null;
$GLOBALS['__lm']['meta_ci'] = true; // *_ci column: REGEXP case-insensitive, like MySQL
lm_post(440, 'product', 'Slash query', 'slash-query', $H . 'product/slash-query/');
LanguageMap::setUrl('post', 440, 'en', $H . 'en/x?q=a%2F');
lmv_check(get_post_meta(440, 'hrefmeta_en', true) === $H . 'en/x?q=a%2F', 'A7-1 setup: the stored value keeps ?q=a%2F as typed', (string) get_post_meta(440, 'hrefmeta_en', true));
foreach (['?q=a%2F', '?q=a%2f', '?q=a/', '?q=a', '?q=a%2F%2F'] as $q71) {
    $GLOBALS['__lm']['n_get_posts'] = 0;
    $own71 = LanguageMap::findOwner('en', $H . 'en/x' . $q71, null);
    lmv_check($own71 === 'p:440' && $GLOBALS['__lm']['n_get_posts'] > 0, "A7-1 findOwner(en/x{$q71}) finds the row stored as ?q=a%2F through the REGEXP path", json_encode(['owner' => $own71, 'get_posts' => $GLOBALS['__lm']['n_get_posts']]));
}
lm_post(441, 'product', 'Slash r', 'slash-r', $H . 'product/slash-r/');
update_post_meta(441, 'hrefmeta_en', $H . 'en/x?r=%2F%2F');
$own71r = LanguageMap::findOwner('en', $H . 'en/x?r=%2F%2F', null);
lmv_check($own71r === 'p:441', 'A7-1 a query that is only an encoded slash run (?r=%2F%2F) finds its row', var_export($own71r, true));
$own71c = LanguageMap::findOwner('en', $H . 'en/x?q=a%2Fb', null);
lmv_check($own71c === null, 'A7-1 control: ?q=a%2Fb is another URL (no owner)', var_export($own71c, true));
$v71 = UrlValidator::validate('en', $H . 'en/x?q=a%2F', 'p:442');
lmv_check(($v71['ok'] ?? true) === false && ($v71['code'] ?? '') === 'duplicate' && ($v71['owner'] ?? '') === 'p:440', 'A7-1 validate() for a second row with the same ?q=a%2F URL is refused as a duplicate of p:440', json_encode($v71, JSON_UNESCAPED_UNICODE));
$v71b = UrlValidator::validate('en', $H . 'en/x?q=a/', 'p:442');
lmv_check(($v71b['ok'] ?? true) === false && ($v71b['code'] ?? '') === 'duplicate', 'A7-1 validate() of ?q=a/ for another row is a duplicate too', json_encode($v71b, JSON_UNESCAPED_UNICODE));
$GLOBALS['__lm']['meta_ci'] = false;
foreach ([440, 441] as $id71) {
    delete_post_meta($id71, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id71]);
}

// ---- A8-1 (audit round 8): whitespace around a stored URL does not hide its owner ----
// ownerParts() trims the URL, so ' …/en/ws/ ' compares as …/en/ws; the REGEXP anchors must allow
// the surrounding whitespace too, or the normal (REGEXP) path says "no owner" while the CSV index
// calls it a duplicate. Only values written outside the theme (an import, a plugin) can look like this.
$GLOBALS['wpdb'] = null;
$GLOBALS['__lm']['meta_ci'] = true;
lm_post(443, 'product', 'Space path', 'space-path', $H . 'product/space-path/');
update_post_meta(443, 'hrefmeta_en', ' ' . $H . 'en/ws/ ');
lm_post(444, 'product', 'Tab query', 'tab-query', $H . 'product/tab-query/');
update_post_meta(444, 'hrefmeta_en', $H . "en/ws2?q=a\t");
foreach ([[$H . 'en/ws', 'p:443'], [$H . 'en/ws/', 'p:443'], [$H . 'en/ws2?q=a', 'p:444'], [$H . 'en/ws2?q=a/', 'p:444']] as [$u81, $want81]) {
    $GLOBALS['__lm']['n_get_posts'] = 0;
    $own81 = LanguageMap::findOwner('en', $u81, null);
    lmv_check($own81 === $want81 && $GLOBALS['__lm']['n_get_posts'] > 0, "A8-1 findOwner({$u81}) finds the row stored with surrounding whitespace through the REGEXP path", json_encode(['owner' => $own81, 'get_posts' => $GLOBALS['__lm']['n_get_posts']]));
}
$own81c = LanguageMap::findOwner('en', $H . 'en/ws/x', null);
lmv_check($own81c === null, 'A8-1 control: en/ws/x is another URL (no owner)', var_export($own81c, true));
$v81 = UrlValidator::validate('en', $H . 'en/ws/', 'p:445');
lmv_check(($v81['ok'] ?? true) === false && ($v81['code'] ?? '') === 'duplicate' && ($v81['owner'] ?? '') === 'p:443', 'A8-1 validate() for another row with en/ws/ is refused as a duplicate of the row stored as \' …/en/ws/ \'', json_encode($v81, JSON_UNESCAPED_UNICODE));
$v81q = UrlValidator::validate('en', $H . 'en/ws2?q=a', 'p:445');
lmv_check(($v81q['ok'] ?? true) === false && ($v81q['code'] ?? '') === 'duplicate' && ($v81q['owner'] ?? '') === 'p:444', 'A8-1 validate() for another row with en/ws2?q=a is refused as a duplicate of the row stored with a trailing tab', json_encode($v81q, JSON_UNESCAPED_UNICODE));
$GLOBALS['__lm']['meta_ci'] = false;
foreach ([443, 444] as $id81) {
    delete_post_meta($id81, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id81]);
}

// ---- A9-1 (audit round 9): a NUL (control character) around a stored URL does not hide its owner ----
// ownerParts() uses trim(), which strips \0 too, but [[:space:]] does not match NUL on MariaDB, MySQL 8.4
// or in PCRE: the anchors must allow control characters as well, at both ends, path and query endings.
$GLOBALS['wpdb'] = null;
$GLOBALS['__lm']['meta_ci'] = true;
lm_post(446, 'product', 'Nul path', 'nul-path', $H . 'product/nul-path/');
update_post_meta(446, 'hrefmeta_en', $H . 'en/nul/' . "\0");
lm_post(447, 'product', 'Nul query', 'nul-query', $H . 'product/nul-query/');
update_post_meta(447, 'hrefmeta_en', "\0" . $H . 'en/nul2?q=a');
foreach ([[$H . 'en/nul', 'p:446'], [$H . 'en/nul/', 'p:446'], [$H . 'en/nul2?q=a', 'p:447'], [$H . 'en/nul2?q=a/', 'p:447']] as [$u91, $want91]) {
    $GLOBALS['__lm']['n_get_posts'] = 0;
    $own91 = LanguageMap::findOwner('en', $u91, null);
    lmv_check($own91 === $want91 && $GLOBALS['__lm']['n_get_posts'] > 0, "A9-1 findOwner({$u91}) finds the row stored with a NUL around it through the REGEXP path", json_encode(['owner' => $own91, 'get_posts' => $GLOBALS['__lm']['n_get_posts']]));
}
$own91c = LanguageMap::findOwner('en', $H . 'en/nul/x', null);
lmv_check($own91c === null, 'A9-1 control: en/nul/x is another URL (no owner)', var_export($own91c, true));
$v91 = UrlValidator::validate('en', $H . 'en/nul/', 'p:448');
lmv_check(($v91['ok'] ?? true) === false && ($v91['code'] ?? '') === 'duplicate' && ($v91['owner'] ?? '') === 'p:446', 'A9-1 validate() for another row with en/nul/ is refused as a duplicate of the row stored with a trailing NUL', json_encode($v91, JSON_UNESCAPED_UNICODE));
$v91q = UrlValidator::validate('en', $H . 'en/nul2?q=a', 'p:448');
lmv_check(($v91q['ok'] ?? true) === false && ($v91q['code'] ?? '') === 'duplicate' && ($v91q['owner'] ?? '') === 'p:447', 'A9-1 validate() for another row with en/nul2?q=a is refused as a duplicate of the row stored with a leading NUL', json_encode($v91q, JSON_UNESCAPED_UNICODE));
$GLOBALS['__lm']['meta_ci'] = false;
foreach ([446, 447] as $id91) {
    delete_post_meta($id91, 'hrefmeta_en');
    unset($GLOBALS['__lm']['posts'][$id91]);
}

// ---- A4-1 (audit round 4): every save path stores the canonical spelling ----
lmv_check(method_exists(UrlValidator::class, 'canonicalUrl'), 'A4-1 UrlValidator::canonicalUrl() exists');
if (method_exists(UrlValidator::class, 'canonicalUrl')) {
    lmv_check(UrlValidator::canonicalUrl('HTTP://ESE-New-Theme.TEST/en/product/%41bc/x%28y%29/%d9%85%2fb/?q=1') === 'http://ese-new-theme.test/en/product/Abc/x(y)/%D9%85%2Fb/?q=1', 'A4-1 canonicalUrl(): host lowercased, path canonical per segment, %2F kept, query untouched', UrlValidator::canonicalUrl('HTTP://ESE-New-Theme.TEST/en/product/%41bc/x%28y%29/%d9%85%2fb/?q=1'));
}
lm_post(410, 'product', 'Canon', 'canon', $H . 'product/canon/');
LanguageMap::setUrl('post', 410, 'en', $H . 'en/product/%41bc/محصول%20x/');
lmv_check(get_post_meta(410, 'hrefmeta_en', true) === $H . 'en/product/Abc/%D9%85%D8%AD%D8%B5%D9%88%D9%84%20x/', 'A4-1 setUrl() stores the canonical spelling', (string) get_post_meta(410, 'hrefmeta_en', true));
delete_post_meta(410, 'hrefmeta_en');
unset($GLOBALS['__lm']['posts'][410]);
// A5-3: drive the project metabox save itself and read back what it stored.
lm_post(411, 'projects', 'Project canon', 'project-canon', $H . 'projects/project-canon/');
$caps53 = $GLOBALS['__lm']['caps'];
$GLOBALS['__lm']['caps']['edit_post:411'] = true;
$_POST = [
    \ErfanSanat\Theme\Admin\ProjectMetaboxes::NONCE_NAME => wp_create_nonce(\ErfanSanat\Theme\Admin\ProjectMetaboxes::NONCE_ACTION),
    'es_project_meta' => [
        'hrefmeta_en' => 'HTTP://ESE-New-Theme.TEST/en/project/%41bc/x%28y%29/%d9%85%20x/',
        'hrefmeta_ar' => ' ',
    ],
];
(new \ErfanSanat\Theme\Admin\ProjectMetaboxes())->saveProjectMeta(411);
lmv_check(get_post_meta(411, 'hrefmeta_en', true) === 'http://ese-new-theme.test/en/project/Abc/x(y)/%D9%85%20x/', 'A4-1 the project metabox save stores hrefmeta_en in the canonical spelling', (string) get_post_meta(411, 'hrefmeta_en', true));
lmv_check(!metadata_exists('post', 411, 'hrefmeta_ar'), 'A4-1 an empty hrefmeta_ar in the project metabox stores nothing');
$_POST = [];
$GLOBALS['__lm']['caps'] = $caps53;
delete_post_meta(411, 'hrefmeta_en');
unset($GLOBALS['__lm']['posts'][411]);

// ---- A2-7 (audit round 2): an export cut at the row cap says so in the file ----
$GLOBALS['wpdb'] = new LmCsvKeysetDb();
add_filter('erfansanat_lang_map_export_max', static fn() => 5);
$_GET = ['_wpnonce' => wp_create_nonce('es_lang_map'), 'type' => 'all', 'status' => 'all', 'q' => ''];
$probe7 = new LmCsvProbe();
$probe7->handleExport();
$lines7 = array_values(array_filter(explode("\n", trim(substr($probe7->sent, 3)))));
$last7  = (string) end($lines7);
lmv_check(count($lines7) === 1 + 5 + 1, 'A2-7 with a cap of 5 the file has the header, 5 rows and one marker row', (string) count($lines7));
lmv_check(str_starts_with($last7, '#truncated') && preg_match('/5/', $last7) === 1, 'A2-7 the last row says the export was cut after 5 rows', $last7);
$prev7 = (new CsvTransfer())->preview($probe7->sent, 7);
$marker = array_filter((array) ($prev7['rows'] ?? []), static fn($r) => str_contains((string) ($r['fa'] ?? '') . (string) ($r['key'] ?? ''), 'truncated'));
lmv_check(is_array($prev7) && $marker === [], 'A2-7 re-importing that file ignores the marker row', json_encode($marker, JSON_UNESCAPED_UNICODE));
remove_all_filters('erfansanat_lang_map_export_max');
$probe8 = new LmCsvProbe();
$probe8->handleExport();
lmv_check(!str_contains($probe8->sent, '#truncated'), 'A2-7 a complete export has no marker');

$src = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/CsvTransfer.php');
lmv_check(str_contains($src, "'admin_post_es_lm_export'"), 'export is an admin-post download');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
