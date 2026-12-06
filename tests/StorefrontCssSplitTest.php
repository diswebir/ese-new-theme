<?php
/** SEO-26: the storefront stylesheet split must not lose or duplicate rules. */

require_once __DIR__ . '/css-fixtures.php';

$root = dirname(__DIR__) . '/assets/css/';
$split = es_test_css_selectors((string) file_get_contents($root . 'theme-components.css') . (string) file_get_contents($root . 'woocommerce-custom.css'));

// Compare against the pre-split file in git history when available.
$baseline = '';
exec('git -C ' . escapeshellarg(dirname(__DIR__)) . ' show e0fe05d:assets/css/woocommerce-custom.css 2>&1', $lines, $code);
if ($code === 0) {
    $baseline = implode("
", $lines);
}

if ($baseline === '') {
    echo "[SKIP] SEO-26 baseline snapshot unavailable; split totals: " . count($split) . " selectors\n";
    exit(0);
}

$original = es_test_css_selectors($baseline);
sort($original);
$current = $split;
sort($current);

$missing = array_diff_assoc(array_count_values($original), array_count_values($current));
$added   = array_diff_assoc(array_count_values($current), array_count_values($original));

echo ($missing === [] && $added === [] ? '[PASS]' : '[FAIL]')
    . ' SEO-26 split preserves every selector (missing: ' . count($missing) . ', unexpected: ' . count($added) . ")\n";

if ($missing !== []) {
    echo '  missing: ' . implode(' | ', array_slice($missing, 0, 10)) . "\n";
}
if ($added !== []) {
    echo '  unexpected: ' . implode(' | ', array_slice($added, 0, 10)) . "\n";
}

exit(($missing === [] && $added === []) ? 0 : 1);
