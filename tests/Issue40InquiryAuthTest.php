<?php
/**
 * Issue #40: the product-inquiry login + required-city rule must not be decided by
 * client-controlled hints (product_id / inquiry_source) alone.
 *
 * GOAL: a guest who names a product (non-empty `product` field) gets 401 even with
 *       product_id=0 and inquiry_source other than product_modal; a logged-in user who
 *       names a product without a city gets 400; the existing paths keep working.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/support-inquiry-shims.php';

$passed = 0;
$failed = 0;
function i40_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function i40_dump(array $r): string { return json_encode(['ok' => $r['ok'], 'status' => $r['status']], JSON_UNESCAPED_UNICODE); }

echo "=== Issue #40: inquiry login / city rule enforced server-side ===\n\n";

$base = ['name' => 'Ali', 'phone' => '09120000000'];

// Bypass attempt from the issue: guest, product_id=0, forged source, product filled.
$r = inq_submit($base + ['product_id' => '0', 'inquiry_source' => 'homepage', 'product' => 'Projector X'], false);
i40_check($r['ok'] === false && $r['status'] === 401, 'guest naming a product with product_id=0 + forged source → 401', i40_dump($r));

$r = inq_submit($base + ['product' => 'Projector X'], false);
i40_check($r['ok'] === false && $r['status'] === 401, 'guest naming a product with no source/product_id → 401', i40_dump($r));

// Logged in, product named, no city → city still required.
$r = inq_submit($base + ['product_id' => '0', 'inquiry_source' => 'x', 'product' => 'Projector X'], true);
i40_check($r['ok'] === false && $r['status'] === 400, 'logged-in user naming a product without city → 400', i40_dump($r));

$r = inq_submit($base + ['product' => 'Projector X', 'city' => 'Isfahan'], true);
i40_check($r['ok'] === true && ($r['meta']['_es_city'] ?? '') === 'Isfahan', 'logged-in user with product + city → accepted', i40_dump($r));

// Existing behaviour kept.
$r = inq_submit($base + ['product_id' => '12'], false);
i40_check($r['status'] === 401, 'guest with product_id>0 → 401 (unchanged)', i40_dump($r));
$r = inq_submit($base + ['inquiry_source' => 'product_modal'], false);
i40_check($r['status'] === 401, 'guest with inquiry_source=product_modal → 401 (unchanged)', i40_dump($r));
$r = inq_submit($base, false);
i40_check($r['ok'] === true, 'guest generic inquiry without product → accepted (unchanged)', i40_dump($r));
$r = inq_submit($base + ['product' => ['x']], false);
i40_check($r['ok'] === true, 'non-string product payload is ignored, not a crash (unchanged)', i40_dump($r));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
