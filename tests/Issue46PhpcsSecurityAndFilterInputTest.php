<?php
/**
 * Issue #46: PHPCS security warnings must be visible; FilterHandler input hardening.
 *
 * GOAL 1: phpcs.xml.dist no longer sets warning-severity 0, so the WordPress.Security
 *         (EscapeOutput / NonceVerification / ValidatedSanitizedInput) findings are reported;
 *         proven by running phpcs on a fixture with an unescaped echo.
 * GOAL 2: FilterHandler::verifyRequest() checks is_string($_POST['nonce']) before
 *         wp_unslash()/sanitize_text_field(); an array nonce is rejected with 403.
 * GOAL 3: a numeric `category` is cast to (int) in the product_cat tax_query, like `term`.
 *
 * Self-contained shims (no bootstrap).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('ABSPATH', sys_get_temp_dir() . '/');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);

final class I46JsonSent extends \RuntimeException {}

$GLOBALS['__i46'] = ['unslash_nonstring' => 0, 'json' => null, 'args' => []];

function __($t, $d = 'default') { return $t; }
function add_action(...$a): void {}
function add_filter(...$a): bool { return true; }
function wp_unslash($v) {
    if (!is_string($v)) { $GLOBALS['__i46']['unslash_nonstring']++; }
    return $v;
}
function sanitize_text_field($v) { return is_string($v) ? trim($v) : ''; }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
function wp_verify_nonce($n, $a) { return $n === 'ok'; }
function get_transient($k) { return false; }
function set_transient($k, $v, $e = 0): bool { return true; }
function wp_send_json_error($d = null, $s = null) { $GLOBALS['__i46']['json'] = ['status' => $s]; throw new I46JsonSent('error'); }
function get_posts(array $args = []): array { $GLOBALS['__i46']['args'] = $args; return []; }

require_once dirname(__DIR__) . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

final class I46Handler extends \ErfanSanat\Theme\Ajax\FilterHandler {
    public function callVerify(): void { $this->verifyRequest(); }
    protected function getIndexedProductsMeta(array $candidateIds, bool $isCatalogMode): array { return []; }
}

$passed = 0;
$failed = 0;
function i46_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== Issue #46: PHPCS security warnings visible + FilterHandler input hardening ===\n\n";

// GOAL 1 — ruleset.
$root    = dirname(__DIR__);
$ruleset = (string) file_get_contents($root . '/phpcs.xml.dist');
i46_check(!(bool) preg_match('/name="warning-severity"\s+value="0"/', $ruleset), 'phpcs.xml.dist does not hide warnings (no warning-severity 0)');

$phpcs = $root . '/vendor/bin/phpcs';
if (is_file($phpcs)) {
    $fixtureDir = sys_get_temp_dir() . '/es_i46_' . bin2hex(random_bytes(4));
    @mkdir($fixtureDir);
    $fixture = $fixtureDir . '/fixture.php';
    file_put_contents($fixture, "<?php\necho \$_GET['x'];\n");
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phpcs) . ' --standard=' . escapeshellarg($root . '/phpcs.xml.dist')
        . ' --report=source --no-colors -q ' . escapeshellarg($fixture) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    exec('rm -rf ' . escapeshellarg($fixtureDir));
    i46_check(str_contains($out, 'WordPress.Security.EscapeOutput'), 'phpcs with the project ruleset reports EscapeOutput on an unescaped echo', trim($out) === '' ? 'nothing reported' : substr($out, 0, 300));
    i46_check(str_contains($out, 'WordPress.Security.ValidatedSanitizedInput') || str_contains($out, 'WordPress.Security.NonceVerification'), 'phpcs reports the input/nonce security sniffs too', substr($out, 0, 300));
} else {
    echo " [INFO] vendor/bin/phpcs not installed: ruleset behaviour check skipped\n";
}

// GOAL 2 — nonce type check.
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
$_POST = ['nonce' => ['ok']];
$GLOBALS['__i46']['unslash_nonstring'] = 0;
$GLOBALS['__i46']['json'] = null;
try { (new I46Handler())->callVerify(); } catch (I46JsonSent $e) { /* captured */ }
i46_check(($GLOBALS['__i46']['json']['status'] ?? null) === 403, 'array nonce → 403', json_encode($GLOBALS['__i46']['json']));
i46_check($GLOBALS['__i46']['unslash_nonstring'] === 0, 'array nonce never reaches wp_unslash()', 'non-string unslash calls: ' . $GLOBALS['__i46']['unslash_nonstring']);
$fh = (string) file_get_contents($root . '/inc/Ajax/FilterHandler.php');
i46_check((bool) preg_match("/isset\(\\\$_POST\['nonce'\]\)\s*&&\s*is_string\(\\\$_POST\['nonce'\]\)/", $fh), "verifyRequest() guards with is_string(\$_POST['nonce'])");

$_POST = ['nonce' => 'ok'];
$GLOBALS['__i46']['json'] = null;
try { (new I46Handler())->callVerify(); } catch (I46JsonSent $e) { /* captured */ }
i46_check($GLOBALS['__i46']['json'] === null, 'valid string nonce still passes (unchanged)', json_encode($GLOBALS['__i46']['json']));

// GOAL 3 — numeric category cast.
$taxFor = static function (array $request): array {
    $GLOBALS['__i46']['args'] = [];
    (new I46Handler())->queryProducts($request + ['sort' => 'rating']);
    foreach ((array) ($GLOBALS['__i46']['args']['tax_query'] ?? []) as $clause) {
        if (is_array($clause) && ($clause['taxonomy'] ?? '') === 'product_cat') { return $clause; }
    }
    return [];
};
$c = $taxFor(['category' => '15']);
i46_check(($c['field'] ?? '') === 'term_id' && ($c['terms'] ?? null) === 15, "numeric category '15' → term_id with (int) 15", var_export($c['terms'] ?? null, true));
$c = $taxFor(['category' => 'led-lamps']);
i46_check(($c['field'] ?? '') === 'slug' && ($c['terms'] ?? null) === 'led-lamps', 'slug category stays a slug string (unchanged)', var_export($c['terms'] ?? null, true));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
