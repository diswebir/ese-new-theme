<?php
/**
 * CHANGELOG covers the full-review PR (#23) work and the issue round on hark-edite-version (#31).
 */
declare(strict_types=1);
$root = dirname(__DIR__);
$log  = (string) file_get_contents($root . '/CHANGELOG.md');
$passed = 0; $failed = 0;
$check = static function (bool $ok, string $label) use (&$passed, &$failed): void {
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . "\n";
    $ok ? $passed++ : $failed++;
};
foreach (['SEC-1', 'SEO-R1', 'WOO-R1', 'FE-1', 'FE-19', 'FE-20'] as $id) {
    $check(str_contains($log, $id), "CHANGELOG mentions {$id} (PR #23)");
}
foreach (['#14', '#24', '#25', '#26', '#27', '#28', '#29', '#30', '#35'] as $n) {
    $check(str_contains($log, $n), "CHANGELOG mentions issue {$n}");
}
$check(str_contains($log, '.zip.sha256'), 'release note: each release needs erfansanat-theme-{version}.zip.sha256');
echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
