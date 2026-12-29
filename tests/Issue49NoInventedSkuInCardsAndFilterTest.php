<?php
/**
 * Issue #49: no invented ESE-{ID} code in product cards or the AJAX filter payload.
 *
 * GOAL 1: template-parts/ and inc/Ajax/FilterHandler.php contain no 'ESE-' fallback literal.
 * GOAL 2: card-product.php rendered for a product with no SKU / gs1_id / product_id contains
 *         no "ESE-" in any card style, and the SKU label/row is hidden (not rendered empty).
 * GOAL 3: a product that has a real SKU still shows it on the card.
 * GOAL 4: FilterHandler::extractProductFilterMeta() for a product without SKU builds its
 *         search_text with no invented "ese-" code (empty SKU).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

if (!function_exists('wp_get_post_terms')) {
    function wp_get_post_terms(int $postId, string $taxonomy = 'post_tag', array $args = []): array { return []; }
}

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function i49_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function i49_render(string $root, string $style, string $sku = ''): string {
    $env = 'ES_ROOT=' . escapeshellarg($root) . ' ES_TPL=' . escapeshellarg('template-parts/cards/card-product.php')
        . ' ES_STYLE=' . escapeshellarg($style) . ($sku !== '' ? ' ES_SKU=' . escapeshellarg($sku) : '');
    return (string) shell_exec($env . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/render-product-part.php') . ' 2>&1');
}

// GOAL 1
$hits = [];
$files = [$root . '/inc/Ajax/FilterHandler.php'];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/template-parts', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->getExtension() === 'php') { $files[] = $f->getPathname(); }
}
foreach ($files as $f) {
    foreach (file($f) ?: [] as $n => $line) {
        if (str_contains($line, "'ESE-'")) { $hits[] = substr($f, strlen($root) + 1) . ':' . ($n + 1); }
    }
}
i49_check($hits === [], "no 'ESE-' fallback literal in template-parts/ and FilterHandler.php", implode(', ', $hits));

// GOAL 2
foreach (['shop', 'card-1', 'card-2', 'card-3', 'card-6', 'card-10'] as $style) {
    $html = i49_render($root, $style);
    $bad  = $html === '' || str_contains($html, 'Fatal') || str_contains($html, 'ESE-');
    i49_check(!$bad, "card-product.php ({$style}): product without SKU renders no ESE- code", (string) (preg_match('/ESE-\S*|Fatal[^\n]*/', $html, $mm) ? $mm[0] : ($html === '' ? 'empty output' : '')));
}
$shop = i49_render($root, 'shop');
i49_check(!str_contains($shop, 'font-mono text-slate-500" dir="ltr"'), 'shop card: SKU label hidden when SKU is empty');
$c6 = i49_render($root, 'card-6');
i49_check(!str_contains($c6, 'ese-card--6__id'), 'card-6: SKU id chip hidden when SKU is empty');

// GOAL 3
foreach (['shop', 'card-6'] as $style) {
    i49_check(str_contains(i49_render($root, $style, 'REAL-SKU-9'), 'REAL-SKU-9'), "card-product.php ({$style}): a real SKU is still shown");
}

// GOAL 4
$m = new ReflectionMethod(\ErfanSanat\Theme\Ajax\FilterHandler::class, 'extractProductFilterMeta');
$m->setAccessible(true);
$meta = $m->invoke(new \ErfanSanat\Theme\Ajax\FilterHandler(), 880049, false);
$st   = (string) ($meta['search_text'] ?? '');
i49_check(!str_contains($st, 'ese-'), 'FilterHandler payload: search_text has no invented ese- code', $st);

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
