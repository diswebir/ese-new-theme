<?php
/**
 * Issue #41: the PHP-side product filter path must not read an unbounded number of
 * candidate IDs with get_posts() (memory/timeout risk on shared cPanel hosting).
 *
 * GOAL: when PHP filters are active (search / price / sort; ip / voltage are SQL since #48), queryProducts()
 *       stops after a fixed cap of candidate batches/IDs, still uses bounded 200-ID batches
 *       with no_found_rows, and small catalogs are read completely as before.
 *
 * Self-contained shims (no bootstrap): get_posts() simulates a catalog of a given size.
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

final class I41Runaway extends \RuntimeException {}

$GLOBALS['__i41'] = ['catalog' => 0, 'calls' => 0, 'args' => []];

function add_action(...$a): void {}
function add_filter(...$a): bool { return true; }
function wp_unslash($v) { return $v; }
function sanitize_text_field($v) { return trim((string) $v); }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
/** Simulated catalog: returns the requested page of IDs 1..catalog. */
function get_posts(array $args = []): array {
    $GLOBALS['__i41']['calls']++;
    $GLOBALS['__i41']['args'] = $args;
    if ($GLOBALS['__i41']['calls'] > 2000) {
        throw new I41Runaway('get_posts() called more than 2000 times: unbounded loop');
    }
    $per   = (int) ($args['posts_per_page'] ?? 10);
    $page  = max(1, (int) ($args['paged'] ?? 1));
    $start = ($page - 1) * $per + 1;
    $end   = min($GLOBALS['__i41']['catalog'], $start + $per - 1);
    return $start > $end ? [] : range($start, $end);
}

require_once dirname(__DIR__) . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

final class I41Handler extends \ErfanSanat\Theme\Ajax\FilterHandler {
    public int $seen = 0;
    protected function getIndexedProductsMeta(array $candidateIds, bool $isCatalogMode): array {
        $this->seen = count($candidateIds);
        return [];
    }
}

$passed = 0;
$failed = 0;
function i41_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

/** @return array{calls: int, seen: int, error: string, args: array<string, mixed>} */
function i41_run(int $catalogSize, array $request): array {
    $GLOBALS['__i41'] = ['catalog' => $catalogSize, 'calls' => 0, 'args' => []];
    $h = new I41Handler();
    $error = '';
    try {
        $h->queryProducts($request);
    } catch (I41Runaway $e) {
        $error = $e->getMessage();
    }
    return ['calls' => $GLOBALS['__i41']['calls'], 'seen' => $h->seen, 'error' => $error, 'args' => $GLOBALS['__i41']['args']];
}

echo "=== Issue #41: bounded candidate loop in FilterHandler::queryProducts() ===\n\n";

$cap = defined(\ErfanSanat\Theme\Ajax\FilterHandler::class . '::MAX_FILTER_CANDIDATES')
    ? (int) constant(\ErfanSanat\Theme\Ajax\FilterHandler::class . '::MAX_FILTER_CANDIDATES')
    : 0;
i41_check($cap > 0 && $cap <= 10000, 'FilterHandler::MAX_FILTER_CANDIDATES is a sane positive cap (<= 10000)', 'cap=' . $cap);

// Huge catalog (1,000,000 products) with a PHP sort → PHP filtering path (#48: IP/voltage now filter in SQL).
$r = i41_run(1000000, ['sort' => 'rating']);
i41_check($r['error'] === '', 'huge catalog: loop terminates on its own', $r['error']);
i41_check($cap > 0 && $r['seen'] <= $cap, 'huge catalog: candidate IDs held in memory never exceed the cap', 'seen=' . $r['seen'] . ' cap=' . $cap);
i41_check($cap > 0 && $r['calls'] <= (int) ceil($cap / 200), 'huge catalog: get_posts() batches bounded by cap/200', 'calls=' . $r['calls']);
i41_check(($r['args']['posts_per_page'] ?? 0) === 200 && ($r['args']['no_found_rows'] ?? false) === true && ($r['args']['fields'] ?? '') === 'ids', 'batches stay 200 IDs, ids-only, no_found_rows');

// Small catalog (450) with a search → read completely, as before.
$r = i41_run(450, ['s' => 'lamp']);
i41_check($r['error'] === '' && $r['seen'] === 450 && $r['calls'] === 3, 'small catalog (450) is read completely in 3 batches', json_encode(['seen' => $r['seen'], 'calls' => $r['calls']]));

// Exactly a multiple of 200 below the cap still terminates normally.
$r = i41_run(400, ['sort' => 'popular']);
i41_check($r['error'] === '' && $r['seen'] === 400, 'catalog of exactly 400 read completely', json_encode(['seen' => $r['seen'], 'calls' => $r['calls']]));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
