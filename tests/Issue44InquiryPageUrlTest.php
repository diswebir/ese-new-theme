<?php
/**
 * Issue #44: inquiry page_url must be a same-site URL; résumé files must not depend on
 * .htaccess alone for privacy.
 *
 * GOAL 1: page_url whose host is not the site's own host (home_url) is dropped: it is not
 *         stored in _es_page_url nor sent in the admin email; with a product_id the product
 *         permalink is used instead. Same-site URLs are kept.
 * GOAL 2 (lock, already in place since ba3113a SEC-2 + the admin download proxy): résumés are
 *         stored under random 32-char names, no public URL is stored (_es_resume_url = ''),
 *         and the only download path is the manage_options + nonce protected proxy, so
 *         a server that ignores .htaccess (Nginx/Caddy) exposes no discoverable file URL.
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
function i44_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function i44_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }

echo "=== Issue #44: same-site page_url, résumé privacy without .htaccess ===\n\n";

$guest = ['name' => 'Ali', 'phone' => '09120000000'];
$user  = $guest + ['product' => 'Projector X', 'city' => 'Isfahan'];

// GOAL 1 — external URLs rejected.
$external = [
    'https://evil.example/phish',
    'http://erfansanat.test.evil.example/x',
    'https://evil.example/?next=https://erfansanat.test/',
    'https://user@evil.example/',
];
foreach ($external as $url) {
    $r = inq_submit($guest + ['page_url' => $url], false);
    i44_check($r['ok'] === true && !array_key_exists('_es_page_url', $r['meta']), "external page_url dropped: {$url}", json_encode($r['meta']['_es_page_url'] ?? null));
}
$r = inq_submit($user + ['product_id' => '12', 'page_url' => 'https://evil.example/phish'], true);
i44_check(($r['meta']['_es_page_url'] ?? '') === get_permalink(12), 'external page_url with product_id → product permalink stored instead', (string) ($r['meta']['_es_page_url'] ?? ''));

// Same-site URLs kept.
$r = inq_submit($guest + ['page_url' => 'https://erfansanat.test/product/lamp/'], false);
i44_check(($r['meta']['_es_page_url'] ?? '') === 'https://erfansanat.test/product/lamp/', 'same-site page_url kept', (string) ($r['meta']['_es_page_url'] ?? ''));
$r = inq_submit($guest + ['page_url' => 'http://ERFANSANAT.test/contact/'], false);
i44_check(($r['meta']['_es_page_url'] ?? '') === 'http://ERFANSANAT.test/contact/', 'same host in other case/scheme kept', (string) ($r['meta']['_es_page_url'] ?? ''));
$r = inq_submit($guest, false);
i44_check($r['ok'] === true && !array_key_exists('_es_page_url', $r['meta']), 'no page_url → nothing stored (unchanged)');

// GOAL 2 — résumé privacy lock.
$fh = i44_src('inc/Forms/FormHandler.php');
$sm = i44_src('inc/Admin/SubmissionsManager.php');
i44_check(str_contains($fh, "update_post_meta(\$postId, '_es_resume_url', '');"), 'no public résumé URL is stored (_es_resume_url is empty)');
i44_check(str_contains($fh, "'unique_filename_callback'") && (bool) preg_match('/wp_generate_password\(\s*32\s*,\s*false/', $fh), 'résumé saved under a random 32-char name (SEC-2, ba3113a)');
i44_check(!(bool) preg_match('/\$emailFields\[[^\]]*\]\s*=\s*\$movefile\[.url.\]/', $fh) && !str_contains($fh, "\$movefile['url']"), 'résumé file URL is never emailed or exposed');
i44_check((bool) preg_match("/function handleDownloadResume\(\).*?current_user_can\('manage_options'\).*?wp_verify_nonce\(\\\$nonce, 'es_download_resume_'/s", $sm), 'download only via manage_options + nonce protected proxy');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
