<?php
/**
 * #33 slice (d): server-side link checker for the English / Arabic counterparts.
 *
 * GOAL: links are checked from the server with short HEAD requests that never follow
 * redirects (so a 301 and its target are recorded), cached for 24 hours unless the admin
 * forces a re-check, batched (max 20 per request), never sent to a host outside the
 * language base (no SSRF), and a daily cron re-checks a bounded slice under a lock.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\AjaxController;
use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\LinkChecker;

$passed = 0;
$failed = 0;
function lmc_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (d) link checker ===\n";

if (!class_exists(LinkChecker::class)) {
    lmc_check(false, 'LinkChecker class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

function lmc_call(string $method, array $post): array {
    $_POST = $post;
    $_REQUEST = $post;
    $GLOBALS['__lm']['json'] = null;
    try {
        (new AjaxController())->{$method}();
    } catch (LmJsonSent $e) {
        // expected
    }
    return (array) $GLOBALS['__lm']['json'];
}

$H = 'http://ese-new-theme.test/';
lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
lm_post(11, 'product', 'آوا', 'ava', $H . 'product/ava/');
lm_post(12, 'page', 'درباره', 'about', $H . 'about/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/product/negin/');
LanguageMap::setUrl('post', 11, 'en', $H . 'en/product/ava/');
$GLOBALS['__lm']['http'] = [
    $H . 'en/product/negin/' => ['code' => 200],
    $H . 'ar/product/negin/' => ['code' => 301, 'location' => $H . 'ar/product/negin-light/'],
    $H . 'en/product/ava/'   => 'error',
];
$checker = new LinkChecker();

$r = $checker->checkRow('post', 10, 'en', false);
lmc_check(($r['health'] ?? '') === 'ok' && ($r['code'] ?? 0) === 200, '200 → ok', json_encode($r));
$log = $GLOBALS['__lm']['http_log'][0] ?? [];
lmc_check(($log[0] ?? '') === 'HEAD', 'uses a HEAD request first');
lmc_check(isset($log[2]['redirection']) && (int) $log[2]['redirection'] === 0, 'never follows redirects (redirection = 0)');
lmc_check(isset($log[2]['timeout']) && (float) $log[2]['timeout'] <= 5, 'short timeout (≤ 5s)');
lmc_check(LanguageMap::health(LanguageMap::getStatus('post', 10, 'en')) === 'ok', 'result is stored on the row');

$r = $checker->checkRow('post', 10, 'ar', false);
lmc_check(($r['health'] ?? '') === 'redirect' && ($r['final'] ?? '') === $H . 'ar/product/negin-light/', '301 → redirect with its Location as final URL', json_encode($r));

$r = $checker->checkRow('post', 11, 'en', false);
lmc_check(($r['health'] ?? '') === 'broken' && ($r['code'] ?? -1) === 0, 'network error → code 0, broken');

$GLOBALS['__lm']['http'][$H . 'en/x405/'] = ['code' => 405];
LanguageMap::setUrl('post', 12, 'en', $H . 'en/x405/');
$GLOBALS['__lm']['http_log'] = [];
$checker->checkRow('post', 12, 'en', true);
$methods = array_column($GLOBALS['__lm']['http_log'], 0);
lmc_check($methods === ['HEAD', 'GET'], 'a 405 to HEAD falls back to a small GET', json_encode($methods));
$getArgs = $GLOBALS['__lm']['http_log'][1][2] ?? [];
lmc_check(isset($getArgs['limit_response_size']) && (int) $getArgs['limit_response_size'] <= 4096, 'the GET fallback caps the response size');

// cache
$GLOBALS['__lm']['http_log'] = [];
$checker->checkRow('post', 10, 'en', false);
lmc_check($GLOBALS['__lm']['http_log'] === [], 'a second check within 24h comes from the cache (no HTTP)');
$checker->checkRow('post', 10, 'en', true);
lmc_check(count($GLOBALS['__lm']['http_log']) === 1, 'force=1 bypasses the cache');

// SSRF: stored URL that is not on the base host is never requested
$GLOBALS['__es_post_meta'][12]['hrefmeta_ar'] = 'http://169.254.169.254/ar/latest/';
$GLOBALS['__lm']['http_log'] = [];
$r = $checker->checkRow('post', 12, 'ar', true);
lmc_check($GLOBALS['__lm']['http_log'] === [] && ($r['skipped'] ?? '') === 'invalid', 'a URL off the language base is never requested (no SSRF)', json_encode($r));

// ---- AJAX ----
$nonce = wp_create_nonce('es_lang_map');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true];
$jobs = array_fill(0, 21, ['key' => 'p:10', 'lang' => 'en']);
$res = lmc_call('check', ['nonce' => $nonce, 'jobs' => json_encode($jobs)]);
lmc_check(($res['status'] ?? 0) === 400, 'more than 20 jobs in one request → 400');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post:10' => true, 'edit_post:11' => false];
$res = lmc_call('check', ['nonce' => $nonce, 'force' => '1', 'jobs' => json_encode([['key' => 'p:10', 'lang' => 'en'], ['key' => 'p:11', 'lang' => 'en'], ['key' => 'p:10', 'lang' => 'xx']])]);
$results = (array) ($res['data']['results'] ?? []);
lmc_check(($results[0]['health'] ?? '') === 'ok', 'AJAX check returns the health per job', json_encode($results));
lmc_check(($results[1]['skipped'] ?? '') === 'forbidden', 'rows the user cannot edit are not checked');
lmc_check(($results[2]['skipped'] ?? '') === 'bad_job', 'bad language → skipped');
lmc_check((int) get_option('es_lang_map_last_check', 0) > 0, 'last check time is recorded');
$res = lmc_call('check', ['nonce' => 'nope', 'jobs' => '[]']);
lmc_check(($res['status'] ?? 0) === 403, 'check needs the nonce');

$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post' => true];
$res = lmc_call('checkQueue', ['nonce' => $nonce, 'keys' => json_encode(['p:10', 'p:11', 'p:999'])]);
$q = (array) ($res['data']['jobs'] ?? []);
lmc_check(count($q) === 3 && $q[0] === ['key' => 'p:10', 'lang' => 'en'], 'check queue lists one job per stored link of the selected rows', json_encode($q));

// ---- cron ----
lm_set_options(['lang_map_enable' => '1']);
LinkChecker::maybeSchedule();
lmc_check(isset($GLOBALS['__lm']['cron'][LinkChecker::CRON_HOOK]), 'daily cron is scheduled when the map is enabled');
lm_set_options(['lang_map_enable' => '0']);
LinkChecker::maybeSchedule();
lmc_check(!isset($GLOBALS['__lm']['cron'][LinkChecker::CRON_HOOK]), 'and cleared when it is switched off');
lm_set_options(['lang_map_enable' => '1']);
// A-7 / A2-4: the lock is one INSERT IGNORE that reports whether *this* call inserted it,
// and a stale lock is taken over with a compare-and-swap UPDATE (core add_option() is
// check-then-insert with ON DUPLICATE KEY UPDATE, so it is not a lock).
final class LmcOptionsDb {
    public string $options = 'wp_options';
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $terms = 'wp_terms';
    public string $term_taxonomy = 'wp_term_taxonomy';
    public string $termmeta = 'wp_termmeta';
    public array $rows = []; // rows the map's job query returns
    public ?int $insertResult = null; // force the INSERT IGNORE answer (another runner won the race)
    public ?int $casResult = null;    // force the takeover UPDATE answer
    public array $queries = [];
    public function prepare($query, ...$args) {
        $args = (count($args) === 1 && is_array($args[0])) ? $args[0] : $args;
        $i = 0;
        return preg_replace_callback('/%[dsf]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++] ?? '';
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function query($sql) {
        $this->queries[] = $sql;
        $o = &$GLOBALS['__es_options'];
        if (preg_match("/^INSERT IGNORE INTO wp_options \(option_name, option_value, autoload\) VALUES \('([^']+)', '([^']*)'/", $sql, $m)) {
            if ($this->insertResult !== null) {
                return $this->insertResult;
            }
            if (array_key_exists($m[1], $o)) {
                return 0;
            }
            $o[$m[1]] = $m[2];
            return 1;
        }
        if (preg_match("/^UPDATE wp_options SET option_value = '([^']*)' WHERE option_name = '([^']+)' AND option_value = '([^']*)'/", $sql, $m)) {
            if ($this->casResult !== null) {
                return $this->casResult;
            }
            if (array_key_exists($m[2], $o) && (string) $o[$m[2]] === $m[3]) {
                $o[$m[2]] = $m[1];
                return 1;
            }
            return 0;
        }
        if (preg_match("/^DELETE FROM wp_options WHERE option_name = '([^']+)' AND option_value = '([^']*)'/", $sql, $m)) {
            if (array_key_exists($m[1], $o) && (string) $o[$m[1]] === $m[2]) {
                unset($o[$m[1]]);
                return 1;
            }
            return 0;
        }
        return false;
    }
    public function esc_like($text) { return addcslashes((string) $text, '_%\\'); }
    public function get_results($sql, $output = OBJECT) {
        $this->queries[] = $sql;
        $rows = $this->rows;
        if (str_contains($sql, 'ORDER BY lm.kind ASC, lm.id ASC')) {
            usort($rows, static fn($a, $b) => [$a['kind'], (int) $a['id']] <=> [$b['kind'], (int) $b['id']]);
        }
        if (preg_match("/lm\.kind > '([pt])' OR \(lm\.kind = '[pt]' AND lm\.id >= (\d+)\)/", $sql, $m)) {
            $rows = array_values(array_filter($rows, static fn($r) => $r['kind'] > $m[1] || ($r['kind'] === $m[1] && (int) $r['id'] >= (int) $m[2])));
        }
        if (preg_match('/LIMIT (\d+)\s*$/', $sql, $m)) {
            $rows = array_slice($rows, 0, (int) $m[1]);
        }
        return $rows;
    }
    public function get_var($sql) {
        $this->queries[] = $sql;
        if (preg_match("/^SELECT option_value FROM wp_options WHERE option_name = '([^']+)'/", $sql, $m)) {
            return array_key_exists($m[1], $GLOBALS['__es_options']) ? (string) $GLOBALS['__es_options'][$m[1]] : null;
        }
        return null;
    }
}
$GLOBALS['wpdb'] = new LmcOptionsDb();
LanguageMap::setUrl('static', 'home', 'en', $H . 'en/');
$GLOBALS['__lm']['http'][$H . 'en/'] = ['code' => 200];
update_option(LinkChecker::LOCK, time(), false);
$GLOBALS['__lm']['http_log'] = [];
$n = (new LinkChecker())->runCron();
lmc_check($n === 0 && $GLOBALS['__lm']['http_log'] === [], 'A-7 a fresh lock option (running cron) is never run twice');
delete_option(LinkChecker::LOCK);
$GLOBALS['wpdb']->insertResult = 0; // the row did not exist when read, but another runner inserted it first
$GLOBALS['__lm']['http_log'] = [];
$n = (new LinkChecker())->runCron();
lmc_check($n === 0 && $GLOBALS['__lm']['http_log'] === [], 'A2-4 when the INSERT IGNORE inserts nothing (another runner won the race) the cron does not run', (string) $n);
$GLOBALS['wpdb']->insertResult = null;
update_option(LinkChecker::LOCK, (string) (time() - 700), false);
$GLOBALS['wpdb']->casResult = 0; // two runners saw the same stale lock; the other one swapped it first
$GLOBALS['__lm']['http_log'] = [];
$n = (new LinkChecker())->runCron();
lmc_check($n === 0 && $GLOBALS['__lm']['http_log'] === [], 'A2-4 a stale lock taken over by another runner first (CAS UPDATE affects 0 rows) → no run', (string) $n);
lmc_check(array_key_exists(LinkChecker::LOCK, $GLOBALS['__es_options']), 'A2-4 and the loser does not delete the winner\'s lock');
$GLOBALS['wpdb']->casResult = null;
update_option(LinkChecker::LOCK, (string) (time() - 700), false);
$n = (new LinkChecker())->runCron();
lmc_check($n >= 1, 'A-7 a lock older than 10 minutes (crashed run) does not block the next run', (string) $n);
$sql4 = implode("\n", $GLOBALS['wpdb']->queries);
lmc_check(str_contains($sql4, 'INSERT IGNORE INTO wp_options') && str_contains($sql4, 'AND option_value ='), 'A2-4 the lock is one INSERT IGNORE plus a compare-and-swap takeover', $sql4);
delete_option(LinkChecker::LOCK);
LanguageMap::setUrl('static', 'home', 'en', $H . 'en/');
$GLOBALS['__lm']['http'][$H . 'en/'] = ['code' => 200];
$GLOBALS['__lm']['http_log'] = [];
$GLOBALS['__es_transients'] = [];
$n = (new LinkChecker())->runCron();
lmc_check($n >= 1 && $n <= LinkChecker::CRON_MAX, 'cron checks a bounded slice', (string) $n);
lmc_check(get_option(LinkChecker::LOCK, false) === false && get_transient(LinkChecker::LOCK) === false, 'cron releases its lock');

// ---- A-8 (audit round 1): a repeated Location header comes back as an array ----
$GLOBALS['__lm']['http'][$H . 'en/twice/'] = ['code' => 301, 'location' => ['/a', '/en/b/']];
set_error_handler(static function (int $no, string $msg) { throw new \ErrorException($msg, 0, $no); });
try {
    $r = (new LinkChecker())->check($H . 'en/twice/', true);
    $warn = '';
} catch (\ErrorException $e) {
    $r = ['final' => ''];
    $warn = $e->getMessage();
}
restore_error_handler();
lmc_check($warn === '' && str_ends_with((string) $r['final'], '/en/b/'), 'A-8 the last of repeated Location headers is the final URL, without an Array-to-string warning', $warn . ' ' . json_encode($r));

// ---- A-9 (audit round 1): the daily cron re-checks for real instead of re-stamping a cached result ----
LanguageMap::setUrl('static', 'home', 'en', $H . 'en/');
$GLOBALS['__lm']['http'][$H . 'en/'] = ['code' => 200];
(new LinkChecker())->checkRow('static', 'home', 'en', true);
lmc_check(LanguageMap::health(LanguageMap::getStatus('static', 'home', 'en')) === 'ok', 'A-9 setup: the manual check recorded 200');
$GLOBALS['__lm']['http'][$H . 'en/'] = ['code' => 404];
delete_option(LinkChecker::CURSOR);
(new LinkChecker())->runCron();
$st = LanguageMap::getStatus('static', 'home', 'en');
lmc_check(($st['code'] ?? 0) === 404, 'A-9 a link that broke after a manual check shows 404 after the next cron run', json_encode($st));
$src = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/LinkChecker.php');
lmc_check(str_contains($src, 'wp_safe_remote_head') && !str_contains($src, 'wp_remote_head('), 'only the wp_safe_remote_* API is used');

// ---- A2-8 (audit round 2): the cron walks the map in key order with a keyset cursor, past any list limit ----
LanguageMap::setUrl('static', 'home', 'en', '');
foreach (array_keys(LanguageMap::staticRows()) as $sk) {
    foreach (['en', 'ar'] as $l) {
        LanguageMap::setUrl('static', $sk, $l, '');
    }
}
$GLOBALS['wpdb']->rows = [];
for ($i = 1; $i <= 12; $i++) {
    $k8 = $i % 2 ? 'p' : 't';
    $GLOBALS['wpdb']->rows[] = ['kind' => $k8, 'id' => (string) (100 + $i), 'en' => $H . "en/x{$i}/", 'ar' => null];
    $GLOBALS['__lm']['http'][$H . "en/x{$i}/"] = ['code' => 200];
    if ($k8 === 'p') {
        lm_post(100 + $i, 'product', "x{$i}", "x{$i}", $H . "product/x{$i}/");
        LanguageMap::setUrl('post', 100 + $i, 'en', $H . "en/x{$i}/");
    } else {
        lm_term(100 + $i, 'product_cat', "x{$i}", "x{$i}", $H . "product-category/x{$i}/");
        LanguageMap::setUrl('term', 100 + $i, 'en', $H . "en/x{$i}/");
    }
}
shuffle($GLOBALS['wpdb']->rows); // MySQL guarantees no order without ORDER BY
$checked8 = [];
$GLOBALS['__lm']['on_http'] = static function (string $url) use (&$checked8) { $checked8[] = $url; };
add_filter('erfansanat_lang_map_cron_max', static fn() => 5);
delete_option(LinkChecker::CURSOR);
$GLOBALS['wpdb']->queries = [];
$runs = [];
for ($r = 0; $r < 3; $r++) {
    $checked8 = [];
    (new LinkChecker())->runCron();
    $runs[] = array_map(static fn($u) => (int) preg_replace('#\D#', '', basename($u)), $checked8);
}
remove_all_filters('erfansanat_lang_map_cron_max');
$GLOBALS['__lm']['on_http'] = null;
$jobSql = implode("\n", array_filter($GLOBALS['wpdb']->queries, static fn($q) => str_contains($q, 'SELECT kind, id')));
lmc_check(str_contains($jobSql, 'ORDER BY lm.kind ASC, lm.id ASC'), 'A2-8 the cron job list has a deterministic ORDER BY (kind, id)', $jobSql);
lmc_check(str_contains($jobSql, 'lm.kind = '), 'A2-8 and continues from a keyset cursor, not a position in an unordered list');
$order = [1, 3, 5, 7, 9, 11, 2, 4, 6, 8, 10, 12]; // p:101,103,… then t:102,104,…
lmc_check($runs[0] === array_slice($order, 0, 5) && $runs[1] === array_slice($order, 5, 5), 'A2-8 consecutive runs advance by key', json_encode($runs));
lmc_check($runs[2] === array_merge(array_slice($order, 10, 2), array_slice($order, 0, 3)), 'A2-8 the end of the list wraps to the start in the same run', json_encode($runs[2]));
lmc_check(!preg_match('/LIMIT 5000/', $jobSql), 'A2-8 rows beyond a fixed 5000 are reachable (the cron reads a slice after the cursor)', $jobSql);

// ---- A3 nit (audit round 3): the file header describes the lock that is really used ----
$lcHead = (string) strstr((string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/LinkChecker.php'), 'namespace ', true);
lmc_check(!str_contains($lcHead, 'add_option') && str_contains($lcHead, 'INSERT IGNORE'), 'A3 nit: the LinkChecker header names the INSERT IGNORE lock, not add_option');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
