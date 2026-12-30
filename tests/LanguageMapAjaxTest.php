<?php
/**
 * #33 slice (b): admin AJAX save / clear / bulk / dismiss for the language map.
 *
 * GOAL: only a logged-in admin with a valid es_lang_map nonce reaches the endpoints;
 * each row is written only when the user can edit THAT row (edit_post per post,
 * manage_categories per term, manage_options for static rows); every URL passes the
 * server validator; bulk operations report what they rejected instead of failing silently.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\AjaxController;
use ErfanSanat\Theme\LanguageMap\LanguageMap;

$passed = 0;
$failed = 0;
function lma_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (b) language map AJAX ===\n";

if (!class_exists(AjaxController::class)) {
    lma_check(false, 'AjaxController class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

/** Call a handler with POST data; returns the captured JSON envelope. */
function lma_call(string $method, array $post): array {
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

$H     = 'http://ese-new-theme.test/';
$nonce = wp_create_nonce('es_lang_map');
lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
lm_post(11, 'page', 'درباره ما', 'about', $H . 'about/');
lm_term(20, 'product_cat', 'چراغ پارکی', 'park', $H . 'product-category/park/');

$admin = ['manage_options' => true, 'edit_post' => true, 'manage_categories' => true];

// ---- registration ----
$src = (string) file_get_contents(dirname(__DIR__) . '/inc/LanguageMap/AjaxController.php');
foreach (['es_lm_save', 'es_lm_bulk', 'es_lm_dismiss'] as $action) {
    lma_check(str_contains($src, "'wp_ajax_{$action}'"), "{$action} is registered for logged-in users");
}
lma_check(!str_contains($src, 'wp_ajax_nopriv_'), 'no nopriv endpoint exists');
lma_check(str_contains($src, 'wp_unslash('), 'request values are unslashed before sanitizing');

// ---- nonce + page capability ----
$GLOBALS['__lm']['caps'] = $admin;
$r = lma_call('save', ['nonce' => 'bad', 'key' => 'p:10', 'lang' => 'en', 'url' => $H . 'en/p/negin/']);
lma_check(($r['ok'] ?? true) === false && ($r['status'] ?? 0) === 403, 'bad nonce → 403', json_encode($r));
lma_check(LanguageMap::getUrl('post', 10, 'en') === '', 'and nothing is saved');

$GLOBALS['__lm']['caps'] = ['edit_post' => true];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'en', 'url' => $H . 'en/p/negin/']);
lma_check(($r['ok'] ?? true) === false && ($r['status'] ?? 0) === 403, 'without manage_options (screen access) → 403');

// ---- per-row capability ----
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post:10' => false];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'en', 'url' => $H . 'en/p/negin/']);
lma_check(($r['status'] ?? 0) === 403, 'admin screen access is not enough: edit_post on that post is required');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post:10' => true];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'en', 'url' => '  ' . $H . 'en/p/negin/ ']);
lma_check(($r['ok'] ?? false) === true && LanguageMap::getUrl('post', 10, 'en') === $H . 'en/p/negin/', 'with edit_post the URL is saved (trimmed)', json_encode($r));
lma_check(($r['data']['row']['key'] ?? '') === 'p:10' && ($r['data']['row']['en']['url'] ?? '') === $H . 'en/p/negin/', 'response carries the updated row');
lma_check(($r['data']['row']['en']['health'] ?? '') === 'unchecked', 'a new URL is unchecked');
lma_check(($r['data']['previous'] ?? null) === '', 'response returns the previous value for undo');

$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'manage_categories' => false];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 't:20', 'lang' => 'ar', 'url' => $H . 'ar/c/park/']);
lma_check(($r['status'] ?? 0) === 403, 'term rows need manage_categories');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'manage_categories' => true];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 't:20', 'lang' => 'ar', 'url' => $H . 'ar/c/park/']);
lma_check(($r['ok'] ?? false) && get_term_meta(20, 'hrefmeta_ar', true) === $H . 'ar/c/park/', 'term saved with manage_categories');

$GLOBALS['__lm']['caps'] = ['manage_options' => true];
$r = lma_call('save', ['nonce' => $nonce, 'key' => 's:home', 'lang' => 'en', 'url' => $H . 'en/']);
lma_check(($r['ok'] ?? false) && LanguageMap::getUrl('static', 'home', 'en') === $H . 'en/', 'static rows save with manage_options');

// ---- input validation ----
$GLOBALS['__lm']['caps'] = $admin;
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'de', 'url' => $H . 'en/x/']);
lma_check(($r['status'] ?? 0) === 400, 'unknown language → 400');
$r = lma_call('save', ['nonce' => $nonce, 'key' => "p:10' OR 1=1", 'lang' => 'en', 'url' => $H . 'en/x/']);
lma_check(($r['status'] ?? 0) === 400, 'malformed row key → 400');
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:999', 'lang' => 'en', 'url' => $H . 'en/x/']);
lma_check(($r['status'] ?? 0) === 404, 'unknown row → 404');
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'en', 'url' => 'https://evil.example/en/x/']);
lma_check(($r['status'] ?? 0) === 400 && in_array($r['data']['code'] ?? '', ['host', 'scheme'], true), 'foreign host → 400 with the validator code', json_encode($r));
lma_check(LanguageMap::getUrl('post', 11, 'en') === '', 'invalid URL is not stored');
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'en', 'url' => $H . 'en/p/negin/']);
lma_check(($r['data']['code'] ?? '') === 'duplicate', 'duplicate URL on another row → duplicate');
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'en', 'url' => '<script>x</script>']);
lma_check(($r['status'] ?? 0) === 400, 'markup is rejected');

// ---- clear ----
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'en', 'url' => '']);
lma_check(($r['ok'] ?? false) && LanguageMap::getUrl('post', 10, 'en') === '' && ($r['data']['previous'] ?? '') === $H . 'en/p/negin/', 'empty URL clears the link and returns the previous one');

// ---- bulk ----
LanguageMap::setUrl('post', 10, 'en', $H . 'en/p/negin/');
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/p/negin/');
LanguageMap::setUrl('post', 11, 'en', $H . 'en/about/');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post:10' => true, 'edit_post:11' => false];
$r = lma_call('bulk', ['nonce' => $nonce, 'op' => 'clear', 'keys' => ['p:10', 'p:11', 'p:999', 'bad']]);
lma_check(($r['ok'] ?? false) === true, 'bulk clear answers success', json_encode($r));
lma_check(LanguageMap::getUrl('post', 10, 'en') === '' && LanguageMap::getUrl('post', 10, 'ar') === '', 'bulk clear removes both languages on allowed rows');
lma_check(LanguageMap::getUrl('post', 11, 'en') === $H . 'en/about/', 'rows without edit_post are left untouched');
$rej = array_column((array) ($r['data']['rejected'] ?? []), 'code', 'key');
lma_check(($rej['p:11'] ?? '') === 'forbidden' && ($rej['p:999'] ?? '') === 'not_found' && ($rej['bad'] ?? '') === 'bad_key', 'rejected rows are reported with a reason', json_encode($rej));
$prev = (array) ($r['data']['previous'] ?? []);
lma_check(($prev['p:10']['en'] ?? '') === $H . 'en/p/negin/', 'bulk clear returns previous values for undo');

$GLOBALS['__lm']['caps'] = $admin;
$r = lma_call('bulk', ['nonce' => $nonce, 'op' => 'set', 'items' => [
    ['key' => 'p:10', 'lang' => 'en', 'url' => $H . 'en/p/negin/'],
    ['key' => 'p:10', 'lang' => 'ar', 'url' => 'https://evil.example/ar/'],
]]);
lma_check(LanguageMap::getUrl('post', 10, 'en') === $H . 'en/p/negin/', 'bulk set (accept suggestions / undo) saves valid items');
lma_check(LanguageMap::getUrl('post', 10, 'ar') === '' && count((array) ($r['data']['rejected'] ?? [])) === 1, 'and rejects invalid ones');
$r = lma_call('bulk', ['nonce' => $nonce, 'op' => 'drop_table', 'keys' => ['p:10']]);
lma_check(($r['status'] ?? 0) === 400, 'unknown bulk op → 400');
$many = array_fill(0, 600, 'p:10');
$r = lma_call('bulk', ['nonce' => $nonce, 'op' => 'clear', 'keys' => $many]);
lma_check(($r['status'] ?? 0) === 400, 'more than 500 items in one request → 400');

// ---- dismiss ----
$r = lma_call('dismiss', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'ar', 'url' => $H . 'ar/about-us/']);
lma_check(($r['ok'] ?? false) && in_array($H . 'ar/about-us/', LanguageMap::getDismissed('post', 11)['ar'], true), 'dismissed suggestion is remembered');
$GLOBALS['__lm']['caps'] = ['manage_options' => true, 'edit_post:11' => false];
$r = lma_call('dismiss', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'en', 'url' => $H . 'en/x/']);
lma_check(($r['status'] ?? 0) === 403, 'dismiss also needs edit rights on the row');

// ---- A-1 (audit round 1): percent-encoded URLs survive save and dismiss ----
// Real sanitize_text_field() strips every %XX; the URL must not go through it.
$GLOBALS['__lm']['caps'] = $admin;
$enc = $H . 'ar/%D9%85%D9%86%D8%AA%D8%AC/';
lma_check(sanitize_text_field('a%D9%85b') === 'ab', 'test shim strips %XX like WP core _sanitize_text_fields()');
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'ar', 'url' => $enc]);
lma_check(($r['ok'] ?? false) === true && LanguageMap::getUrl('post', 11, 'ar') === $enc, 'A-1 an encoded Arabic slug is stored whole', json_encode($r, JSON_UNESCAPED_UNICODE));
$r = lma_call('save', ['nonce' => $nonce, 'key' => 'p:11', 'lang' => 'ar', 'url' => $H . 'ar/منتج/']);
lma_check(($r['ok'] ?? false) === true && LanguageMap::getUrl('post', 11, 'ar') === $enc, 'A-13 the decoded form of the same URL is stored in the same canonical encoded form', LanguageMap::getUrl('post', 11, 'ar'));
$r = lma_call('dismiss', ['nonce' => $nonce, 'key' => 'p:10', 'lang' => 'ar', 'url' => $H . 'ar/%D8%B9%D9%84%D8%A8%D8%A9/']);
lma_check(($r['ok'] ?? false) && in_array($H . 'ar/%D8%B9%D9%84%D8%A8%D8%A9/', LanguageMap::getDismissed('post', 10)['ar'], true), 'A-1 a dismissed encoded suggestion is remembered whole', json_encode(LanguageMap::getDismissed('post', 10)));

// ---- B-12 (audit round 1): the drawer gets the row type, id and last-edited time ----
$GLOBALS['__lm']['caps'] = $admin;
$GLOBALS['__lm']['posts'][10]->post_modified_gmt = '2026-12-20 10:00:00';
$r = lma_call('rowDetails', ['nonce' => $nonce, 'key' => 'p:10']);
lma_check(($r['data']['type'] ?? '') === 'product' && ($r['data']['id'] ?? 0) === 10, 'B-12 es_lm_row returns the row type key and the WordPress id', json_encode($r['data'] ?? null));
lma_check(($r['data']['modified'] ?? 0) === strtotime('2026-12-20 10:00:00 UTC'), 'B-12 es_lm_row returns the last-edited time (GMT timestamp)');

// ---- A2-6 (audit round 2): non-scalar fields inside items/jobs are rejected without a PHP warning ----
$GLOBALS['__lm']['caps'] = $admin;
set_error_handler(static function (int $no, string $msg, string $file = '', int $line = 0) { throw new \ErrorException($msg . ' @' . basename($file) . ':' . $line, 0, $no); });
$warn26 = '';
try {
    $r1 = lma_call('bulk', ['nonce' => $nonce, 'op' => 'set', 'items' => json_encode([
        ['key' => 'p:11', 'lang' => 'en', 'url' => ['x']],
        ['key' => ['p:11'], 'lang' => 'en', 'url' => $H . 'en/x/'],
        ['key' => 'p:11', 'lang' => ['en'], 'url' => $H . 'en/x/'],
    ])]);
    $r2 = lma_call('check', ['nonce' => $nonce, 'jobs' => json_encode([['key' => ['p:10'], 'lang' => 'en'], ['key' => 'p:10', 'lang' => ['en']]])]);
} catch (\ErrorException $e) {
    $warn26 = $e->getMessage();
    $r1 = $r2 = [];
}
restore_error_handler();
lma_check($warn26 === '', 'A2-6 no «Array to string conversion» warning for array-valued key / lang / url', $warn26);
$codes = array_column((array) ($r1['data']['rejected'] ?? []), 'code');
lma_check(count($codes) === 3 && LanguageMap::getUrl('post', 11, 'en') !== $H . 'en/x/', 'A2-6 and each such item is rejected, nothing is saved', json_encode($codes));
$sk = array_column((array) ($r2['data']['results'] ?? []), 'skipped');
lma_check($sk === ['bad_job', 'bad_job'], 'A2-6 check jobs with array fields are skipped as bad_job', json_encode($r2['data'] ?? null));

// ---- A2-6 follow-up (audit round 3 probe): an array-valued nonce is refused without a PHP warning ----
// wp_verify_nonce() casts the nonce with (string), which warns «Array to string conversion» on ?nonce[]=.
set_error_handler(static function (int $no, string $msg, string $file = '', int $line = 0) { throw new \ErrorException($msg . ' @' . basename($file) . ':' . $line, 0, $no); });
$warn26n = '';
try {
    $r26n = lma_call('save', ['nonce' => [$nonce], 'key' => 'p:10', 'lang' => 'en', 'url' => $H . 'en/product/negin/']);
} catch (\ErrorException $e) {
    $warn26n = $e->getMessage();
    $r26n = [];
}
restore_error_handler();
lma_check($warn26n === '' && ($r26n['data']['code'] ?? '') === 'bad_nonce', 'A2-6 an array-valued nonce is answered bad_nonce without a PHP warning', $warn26n . ' ' . json_encode($r26n['data'] ?? null));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
