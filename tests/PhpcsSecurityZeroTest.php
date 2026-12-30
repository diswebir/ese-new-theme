<?php
/**
 * Issue #47: zero WordPress.Security PHPCS findings, enforced.
 *
 * GOAL 1: `vendor/bin/phpcs --standard=phpcs.xml.dist` reports no WordPress.Security.*
 *         (EscapeOutput / NonceVerification / ValidatedSanitizedInput) messages: output is
 *         escaped, input is wp_unslash()ed + sanitized, and true false positives carry a
 *         `phpcs:ignore <Sniff> -- reason` comment.
 * GOAL 2: phpcs.xml.dist no longer sets ignore_warnings_on_exit, so a new warning fails
 *         `composer lint:php`; scripts/gate.sh full (run by CI) runs phpcs.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

const PHPCS_SECURITY_CEILING = 0;

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function p47_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== Issue #47: PHPCS security findings at zero ===\n\n";

$phpcs = $root . '/vendor/bin/phpcs';
if (!is_file($phpcs)) {
    // release-ci.yml has no composer install; the CI gate (ci.yml) installs it and enforces this.
    echo " [INFO] vendor/bin/phpcs not installed: count check skipped (enforced by scripts/gate.sh full on CI)\n";
} else {
    $cmd = 'cd ' . escapeshellarg($root) . ' && ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phpcs)
        . ' --standard=phpcs.xml.dist --report=json --no-colors -q 2>/dev/null';
    $raw  = (string) shell_exec($cmd);
    $json = json_decode(substr($raw, (int) strpos($raw, '{')), true);
    p47_check(is_array($json) && isset($json['files']), 'phpcs produced a JSON report', substr($raw, 0, 200));
    $count  = 0;
    $byFile = [];
    foreach ((array) ($json['files'] ?? []) as $file => $data) {
        foreach ((array) ($data['messages'] ?? []) as $msg) {
            if (str_starts_with((string) ($msg['source'] ?? ''), 'WordPress.Security.')) {
                $count++;
                $rel = str_replace($root . '/', '', (string) $file);
                $byFile[$rel] = ($byFile[$rel] ?? 0) + 1;
            }
        }
    }
    arsort($byFile);
    $top = implode(', ', array_map(static fn($f, $n) => "{$f}:{$n}", array_keys(array_slice($byFile, 0, 8, true)), array_slice($byFile, 0, 8, true)));
    p47_check($count <= PHPCS_SECURITY_CEILING, 'WordPress.Security findings <= ' . PHPCS_SECURITY_CEILING, "{$count} found in " . count($byFile) . " files; top: {$top}");
}

$ruleset = (string) file_get_contents($root . '/phpcs.xml.dist');
p47_check(!str_contains($ruleset, 'ignore_warnings_on_exit'), 'phpcs.xml.dist does not set ignore_warnings_on_exit');
$gate = (string) @file_get_contents($root . '/scripts/gate.sh');
p47_check((bool) preg_match('/full\).*vendor\/bin\/phpcs/s', $gate), 'scripts/gate.sh full runs phpcs (CI gate)');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
