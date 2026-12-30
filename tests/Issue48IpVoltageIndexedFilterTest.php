<?php
/**
 * Issue #48: the IP / voltage shop filters run in the database (indexed tax_query /
 * meta_query), not in a PHP loop over every candidate product.
 *
 * GOAL 1: an IP-only or voltage-only request takes the SQL-paginated path: no batched
 *         candidate get_posts() loop and no per-product meta extraction; the matching
 *         products are resolved with WP_Query args that carry a tax_query on the
 *         pa_ip-rating / pa_ip / pa_voltage attributes (and a meta_query for the legacy
 *         ip_rating / voltage post meta).
 * GOAL 2: same result set as the old PHP matcher on sample data: IP65 / IP67 / no IP,
 *         pa_ip fallback, legacy ip_rating meta, voltage attribute, default badge text
 *         (unrated products still count as IP68 / 12V / 24V, as before).
 * GOAL 3: >5000 products: an IP filter is no longer cut at the candidate cap.
 *
 * Self-contained shims (no bootstrap): a tiny tax_query/meta_query evaluator over a
 * fake catalog stands in for the database.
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

/**
 * Fake catalog: id => [terms => [taxonomy => [term names]], meta => [key => value]].
 *
 * @var array<int, array{terms: array<string, list<string>>, meta: array<string, string>}>
 */
$GLOBALS['__i48'] = ['catalog' => [], 'get_posts' => [], 'wp_query' => [], 'extracted' => 0, 'badge' => ''];

function __($t, $d = 'default') { return $t; }
function add_action(...$a): void {}
function add_filter(...$a): bool { return true; }
function wp_unslash($v) { return $v; }
function sanitize_text_field($v) { return trim((string) $v); }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
function wp_strip_all_tags($v) { return strip_tags((string) $v); }
function es_opt($k, $d = null) { return $k === 'badge_ip68_text' ? $GLOBALS['__i48']['badge'] : $d; }
function es_is_on($k, $d = false) { return false; }
function is_wp_error($v): bool { return false; }

/** Terms of one attribute taxonomy across the catalog (id => name), like get_terms(fields=id=>name). */
function get_terms($args = []) {
    $tax = is_array($args) ? (string) ($args['taxonomy'] ?? '') : '';
    $out = [];
    foreach ($GLOBALS['__i48']['catalog'] as $p) {
        foreach ($p['terms'][$tax] ?? [] as $name) {
            $out[i48_term_id($tax, $name)] = $name;
        }
    }
    return $out;
}
function i48_term_id(string $tax, string $name): int { return abs(crc32($tax . '|' . $name)) % 100000 + 1; }

/** Evaluate one tax_query (nested, IN / NOT EXISTS / NOT IN by id) against a product. */
function i48_tax_match(array $q, array $p): bool {
    $rel = strtoupper((string) ($q['relation'] ?? 'AND'));
    $res = [];
    foreach ($q as $k => $c) {
        if ($k === 'relation' || !is_array($c)) { continue; }
        if (!isset($c['taxonomy'])) { $res[] = i48_tax_match($c, $p); continue; }
        $tax = (string) $c['taxonomy'];
        $op  = strtoupper((string) ($c['operator'] ?? 'IN'));
        $ids = array_map(static fn($n) => i48_term_id($tax, $n), $p['terms'][$tax] ?? []);
        if ($tax === 'product_visibility') { $res[] = true; continue; }
        if ($op === 'NOT EXISTS') { $res[] = $ids === []; continue; }
        if ($op === 'EXISTS') { $res[] = $ids !== []; continue; }
        $want = array_map('intval', (array) ($c['terms'] ?? []));
        $hit  = array_intersect($ids, $want) !== [];
        $res[] = $op === 'NOT IN' ? !$hit : $hit;
    }
    if ($res === []) { return true; }
    return $rel === 'OR' ? in_array(true, $res, true) : !in_array(false, $res, true);
}
/** Evaluate one meta_query (nested, =, !=, LIKE, REGEXP, EXISTS, NOT EXISTS). Case-insensitive like MySQL *_ci. */
function i48_meta_match(array $q, array $p): bool {
    $rel = strtoupper((string) ($q['relation'] ?? 'AND'));
    $res = [];
    foreach ($q as $k => $c) {
        if ($k === 'relation' || !is_array($c)) { continue; }
        if (!isset($c['key'])) { $res[] = i48_meta_match($c, $p); continue; }
        $has = array_key_exists($c['key'], $p['meta']);
        $val = (string) ($p['meta'][$c['key']] ?? '');
        $cmp = strtoupper((string) ($c['compare'] ?? '='));
        $v   = (string) ($c['value'] ?? '');
        $res[] = match ($cmp) {
            'NOT EXISTS' => !$has,
            'EXISTS'     => $has,
            '='          => $has && strcasecmp($val, $v) === 0,
            '!='         => $has && strcasecmp($val, $v) !== 0,
            'LIKE'       => $has && stripos($val, $v) !== false,
            'REGEXP'     => $has && (bool) preg_match('~' . str_replace('~', '\~', $v) . '~i', $val),
            default      => throw new \RuntimeException('unsupported meta compare ' . $cmp),
        };
    }
    if ($res === []) { return true; }
    return $rel === 'OR' ? in_array(true, $res, true) : !in_array(false, $res, true);
}
/** @return list<int> */
function i48_select(array $args): array {
    $ids = [];
    foreach ($GLOBALS['__i48']['catalog'] as $id => $p) {
        if (isset($args['post__in']) && !in_array($id, array_map('intval', (array) $args['post__in']), true)) { continue; }
        if (!empty($args['tax_query']) && !i48_tax_match((array) $args['tax_query'], $p)) { continue; }
        if (!empty($args['meta_query']) && !i48_meta_match((array) $args['meta_query'], $p)) { continue; }
        $ids[] = $id;
    }
    return $ids;
}
function get_posts(array $args = []): array {
    $GLOBALS['__i48']['get_posts'][] = $args;
    $ids = i48_select($args);
    $per = (int) ($args['posts_per_page'] ?? 10);
    if ($per > 0) {
        $page = max(1, (int) ($args['paged'] ?? 1));
        $ids  = array_slice($ids, ($page - 1) * $per, $per);
    }
    return $ids;
}
class WP_Query {
    public array $posts = [];
    public int $found_posts = 0;
    public int $max_num_pages = 0;
    public function __construct(array $args = []) {
        $GLOBALS['__i48']['wp_query'][] = $args;
        $all = i48_select($args);
        $per = (int) ($args['posts_per_page'] ?? 10);
        $this->found_posts   = count($all);
        $this->max_num_pages = $per > 0 ? (int) ceil(count($all) / $per) : 1;
        $page = max(1, (int) ($args['paged'] ?? 1));
        $this->posts = $per > 0 ? array_slice($all, ($page - 1) * $per, $per) : $all;
    }
}

require_once dirname(__DIR__) . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

/** Handler whose per-product extraction is the OLD PHP matcher's view of the fake catalog. */
final class I48Handler extends \ErfanSanat\Theme\Ajax\FilterHandler {
    protected function getIndexedProductsMeta(array $candidateIds, bool $isCatalogMode): array {
        $out = [];
        foreach ($candidateIds as $id) {
            $GLOBALS['__i48']['extracted']++;
            $ref   = i48_reference((int) $id);
            $out[] = ['id' => (int) $id, 'ip' => $ref['ip'], 'voltage' => $ref['voltage'], 'purchasable' => true, 'price' => 1,
                'rating' => 0.0, 'views' => 0, 'search_text' => ''];
        }
        return $out;
    }
}

/** The pre-#48 normalisation (extractProductFilterMeta) applied to the fake catalog. */
function i48_reference(int $id): array {
    $p      = $GLOBALS['__i48']['catalog'][$id];
    $attr   = static fn(string $t): string => implode(', ', $p['terms'][$t] ?? []);
    $ipRaw  = $attr('pa_ip-rating') ?: $attr('pa_ip') ?: ($p['meta']['ip_rating'] ?? '');
    $ip     = '';
    if ($ipRaw !== '' && preg_match('/(IP\s*\d{2})/i', $ipRaw, $m)) { $ip = strtoupper(str_replace(' ', '', $m[1])); }
    elseif ($ipRaw !== '') { $ip = strip_tags($ipRaw); }
    if ($ip === '') { $ip = (string) ($GLOBALS['__i48']['badge'] ?: 'استاندارد عایق IP68'); }
    $vRaw   = $attr('pa_voltage') ?: ($p['meta']['voltage'] ?? '');
    $volt   = $vRaw !== '' ? strip_tags($vRaw) : '12V/24V DC';
    return ['ip' => strtoupper($ip), 'voltage' => strtoupper($volt)];
}
/** @return list<int> what the old PHP loop returned for this filter. */
function i48_expected(string $key, string $value): array {
    $ids = [];
    foreach (array_keys($GLOBALS['__i48']['catalog']) as $id) {
        if (str_contains(i48_reference($id)[$key], $value)) { $ids[] = $id; }
    }
    return $ids;
}

$passed = 0;
$failed = 0;
function i48_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
/** @return array{ids: list<int>, total: int} */
function i48_run(array $request): array {
    $GLOBALS['__i48']['get_posts'] = [];
    $GLOBALS['__i48']['wp_query']  = [];
    $GLOBALS['__i48']['extracted'] = 0;
    [$items, $total] = (new I48Handler())->queryProducts($request + ['per_page' => 48]);
    $ids = array_map(static fn($i) => (int) $i['id'], $items);
    sort($ids);
    return ['ids' => $ids, 'total' => (int) $total];
}
function i48_has_attr_tax(array $args, string $taxonomy): bool {
    $walk = static function ($q) use (&$walk, $taxonomy): bool {
        foreach ((array) $q as $k => $c) {
            if ($k === 'relation' || !is_array($c)) { continue; }
            if (($c['taxonomy'] ?? '') === $taxonomy) { return true; }
            if (!isset($c['taxonomy']) && $walk($c)) { return true; }
        }
        return false;
    };
    return $walk($args['tax_query'] ?? []);
}

echo "=== Issue #48: IP / voltage filters via indexed tax_query / meta_query ===\n\n";

$GLOBALS['__i48']['catalog'] = [
    1 => ['terms' => ['pa_ip-rating' => ['IP65'], 'pa_voltage' => ['24V']], 'meta' => []],
    2 => ['terms' => ['pa_ip-rating' => ['IP67'], 'pa_voltage' => ['12V']], 'meta' => []],
    3 => ['terms' => [], 'meta' => []],                                                   // no IP, no voltage
    4 => ['terms' => ['pa_ip' => ['IP 65']], 'meta' => []],                               // legacy pa_ip, spaced
    5 => ['terms' => [], 'meta' => ['ip_rating' => 'ip67', 'voltage' => '220V AC']],      // legacy meta only
    6 => ['terms' => ['pa_ip-rating' => ['IP68'], 'pa_ip' => ['IP65']], 'meta' => []],    // pa_ip-rating wins
    7 => ['terms' => ['pa_voltage' => ['220V']], 'meta' => ['ip_rating' => 'IP44']],
    8 => ['terms' => ['pa_ip-rating' => ['IP66']], 'meta' => ['ip_rating' => 'IP65']],   // attribute wins over meta
];

// GOAL 1 — SQL path, no PHP loop.
$r = i48_run(['ip' => 'IP65']);
$batched = array_filter($GLOBALS['__i48']['get_posts'], static fn(array $a): bool => isset($a['paged']));
i48_check($batched === [], 'IP filter: no batched candidate get_posts() loop', count($batched) . ' paged get_posts() calls');
i48_check($GLOBALS['__i48']['extracted'] === 0, 'IP filter: no per-product PHP meta extraction', $GLOBALS['__i48']['extracted'] . ' products extracted');
$allArgs = array_merge($GLOBALS['__i48']['get_posts'], $GLOBALS['__i48']['wp_query']);
i48_check((bool) array_filter($allArgs, static fn(array $a): bool => i48_has_attr_tax($a, 'pa_ip-rating') && i48_has_attr_tax($a, 'pa_ip')), 'IP filter: a query carries a tax_query on pa_ip-rating and pa_ip');
i48_check((bool) array_filter($allArgs, static fn(array $a): bool => str_contains(json_encode($a['meta_query'] ?? []), 'ip_rating')), 'IP filter: legacy ip_rating meta is matched in a meta_query');
$r = i48_run(['voltage' => '220V']);
$batched = array_filter($GLOBALS['__i48']['get_posts'], static fn(array $a): bool => isset($a['paged']));
i48_check($batched === [] && $GLOBALS['__i48']['extracted'] === 0, 'voltage filter: no candidate loop, no PHP extraction');
$allArgs = array_merge($GLOBALS['__i48']['get_posts'], $GLOBALS['__i48']['wp_query']);
i48_check((bool) array_filter($allArgs, static fn(array $a): bool => i48_has_attr_tax($a, 'pa_voltage')), 'voltage filter: a query carries a tax_query on pa_voltage');
$fh = (string) file_get_contents(dirname(__DIR__) . '/inc/Ajax/FilterHandler.php');
i48_check(!preg_match('/\$ipFilter\s*!==\s*\'ALL\'\s*&&\s*!str_contains/', $fh) && !preg_match('/\$voltageFilter\s*!==\s*\'ALL\'\s*&&\s*!str_contains/', $fh), 'FilterHandler: the PHP str_contains() IP/voltage matcher is gone');

// GOAL 2 — same results as the old matcher.
foreach ([['', ['IP65', 'IP67', 'IP68', 'IP44', 'IP66']], ['استاندارد ضدآب', ['IP68']]] as [$badge, $ips]) {
    $GLOBALS['__i48']['badge'] = $badge;
    $label = $badge === '' ? 'default badge' : 'badge without an IP code';
    foreach ($ips as $ip) {
        $exp = i48_expected('ip', $ip);
        $r   = i48_run(['ip' => $ip]);
        i48_check($r['ids'] === $exp && $r['total'] === count($exp), "ip={$ip} ({$label}) matches the old PHP filter", 'got ' . json_encode($r['ids']) . ' expected ' . json_encode($exp));
    }
}
$GLOBALS['__i48']['badge'] = '';
foreach (['12V', '24V', '220V'] as $v) {
    $exp = i48_expected('voltage', $v);
    $r   = i48_run(['voltage' => $v]);
    i48_check($r['ids'] === $exp && $r['total'] === count($exp), "voltage={$v} matches the old PHP filter", 'got ' . json_encode($r['ids']) . ' expected ' . json_encode($exp));
}
$exp = array_values(array_intersect(i48_expected('ip', 'IP65'), i48_expected('voltage', '24V')));
$r   = i48_run(['ip' => 'IP65', 'voltage' => '24V']);
i48_check($r['ids'] === $exp, 'ip=IP65 + voltage=24V combined matches', 'got ' . json_encode($r['ids']) . ' expected ' . json_encode($exp));
$exp = array_values(array_intersect(i48_expected('ip', 'IP67'), [1, 2, 3, 4, 5, 6, 7, 8]));
$r   = i48_run(['ip' => 'IP67', 's' => '']);
i48_check($r['ids'] === $exp, 'ip=IP67 with an empty search still matches', 'got ' . json_encode($r['ids']));
$r = i48_run(['ip' => 'IP65', 'sort' => 'rating']);
i48_check($r['ids'] === i48_expected('ip', 'IP65'), 'ip=IP65 + PHP sort: the candidate path gets the IP-filtered set', 'got ' . json_encode($r['ids']));

// GOAL 3 — beyond the candidate cap.
$big = [];
for ($i = 1; $i <= 6000; $i++) {
    $big[$i] = ['terms' => ['pa_ip-rating' => [$i > 5500 ? 'IP67' : 'IP65']], 'meta' => []];
}
$GLOBALS['__i48']['catalog'] = $big;
$r = i48_run(['ip' => 'IP67']);
i48_check($r['total'] === 500, '6000 products: all 500 IP67 products beyond the 5000 cap are found', 'total=' . $r['total']);

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
