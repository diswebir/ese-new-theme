<?php
/**
 * Dev tooling: tiered local/CI gate, issue label helper and the branch CI workflow.
 *
 * GOAL 1: scripts/gate.sh exists, is executable (in git too), has `fast` and `full`
 *         modes, rejects an unknown mode, and its full mode runs the suite, php -l,
 *         PHPStan, the POT check and the minified-asset sync check.
 * GOAL 2: scripts/issue.sh exists, is executable and handles start|done|blocked via
 *         the GitHub REST API ($GITHUB_TOKEN) with an `apicall github` fallback.
 * GOAL 3: .github/workflows/ci.yml runs `scripts/gate.sh full` on pushes to
 *         hark-edite-version and pull requests to main (PHP 8.3, Node 20, composer
 *         install, npm ci); release-ci.yml is left in place.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function gt_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function gt_git_mode(string $root, string $path): string {
    $out = (string) shell_exec('cd ' . escapeshellarg($root) . ' && git ls-files -s ' . escapeshellarg($path) . ' 2>/dev/null');
    return substr(trim($out), 0, 6);
}

echo "=== Dev tooling: gate.sh / issue.sh / ci.yml ===\n\n";

// GOAL 1 — gate.sh.
$gate = $root . '/scripts/gate.sh';
gt_check(is_file($gate), 'scripts/gate.sh exists');
gt_check(is_file($gate) && is_executable($gate), 'scripts/gate.sh is executable');
$gateMode = gt_git_mode($root, 'scripts/gate.sh');
gt_check($gateMode === '' || $gateMode === '100755', 'scripts/gate.sh is tracked as 100755 in git', $gateMode);
$g = is_file($gate) ? (string) file_get_contents($gate) : '';
gt_check((bool) preg_match('/^\s*fast\)/m', $g) && (bool) preg_match('/^\s*full\)/m', $g), 'gate.sh has fast) and full) modes');
if (is_file($gate)) {
    exec('bash -n ' . escapeshellarg($gate) . ' 2>&1', $o, $c);
    gt_check($c === 0, 'gate.sh passes bash -n', implode("\n", $o));
    $o = [];
    exec('bash ' . escapeshellarg($gate) . ' bogus-mode 2>&1', $o, $c);
    gt_check($c !== 0 && stripos(implode("\n", $o), 'usage') !== false, 'gate.sh rejects an unknown mode with usage', "exit {$c}");
} else {
    gt_check(false, 'gate.sh passes bash -n');
    gt_check(false, 'gate.sh rejects an unknown mode with usage');
}
foreach ([
    'tests/run-all.php'        => 'full runs the whole suite',
    'php -l'                   => 'lints PHP',
    'phpstan'                  => 'runs PHPStan',
    'make-pot.php --check'     => 'checks the POT file',
    'build-assets.mjs'         => 'rebuilds assets',
    'git diff --exit-code'     => 'fails when *.min.* files are stale',
    'node --check'             => 'syntax-checks JS',
    '.phpstan-cache'           => 'keeps the PHPStan result cache in .phpstan-cache',
] as $needle => $label) {
    gt_check(str_contains($g, $needle), "gate.sh {$label} ({$needle})");
}
$gi = (string) @file_get_contents($root . '/.gitignore');
gt_check((bool) preg_match('/^\/?\.phpstan-cache\/?$/m', $gi), '.phpstan-cache is gitignored');

// GOAL 2 — issue.sh.
$iss = $root . '/scripts/issue.sh';
gt_check(is_file($iss) && is_executable($iss), 'scripts/issue.sh exists and is executable');
$issMode = gt_git_mode($root, 'scripts/issue.sh');
gt_check($issMode === '' || $issMode === '100755', 'scripts/issue.sh is tracked as 100755 in git', $issMode);
$i = is_file($iss) ? (string) file_get_contents($iss) : '';
foreach (['start)', 'done)', 'blocked)', 'api.github.com', 'GITHUB_TOKEN', 'apicall github', 'status: active', 'status: done', 'needs-reza'] as $needle) {
    gt_check(str_contains($i, $needle), "issue.sh contains {$needle}");
}
if (is_file($iss)) {
    $o = [];
    exec('bash -n ' . escapeshellarg($iss) . ' 2>&1', $o, $c);
    gt_check($c === 0, 'issue.sh passes bash -n', implode("\n", $o));
}

// GOAL 3 — CI workflow.
$ci = (string) @file_get_contents($root . '/.github/workflows/ci.yml');
gt_check($ci !== '', '.github/workflows/ci.yml exists');
gt_check((bool) preg_match('/push:\s*\n\s*branches:\s*\n(\s*-\s*[^\n]+\n)*?\s*-\s*hark-edite-version/', $ci), 'ci.yml runs on push to hark-edite-version');
gt_check((bool) preg_match('/pull_request:\s*\n\s*branches:\s*\n(\s*-\s*[^\n]+\n)*?\s*-\s*main/', $ci), 'ci.yml runs on pull_request to main');
gt_check(str_contains($ci, 'scripts/gate.sh full'), 'ci.yml runs scripts/gate.sh full');
gt_check((bool) preg_match("/php-version:\s*['\"]?8\.3/", $ci), 'ci.yml uses PHP 8.3');
gt_check((bool) preg_match("/node-version:\s*['\"]?20/", $ci), 'ci.yml uses Node 20');
gt_check(str_contains($ci, 'composer install') && str_contains($ci, 'npm ci'), 'ci.yml installs composer and npm deps');
gt_check(is_file($root . '/.github/workflows/release-ci.yml'), 'release-ci.yml is still present');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
