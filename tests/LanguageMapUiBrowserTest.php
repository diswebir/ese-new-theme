<?php
/**
 * #33 UI: the language-map admin screen and the header switcher in a real browser.
 *
 * Renders both through tests/support/lang-map-ui/render.php and drives them with
 * Playwright (Python) against a fake admin-ajax (tests/support/lang-map-ui/fake_ajax.py):
 * save errors, focus, races, double submits, error states, drawer, import diff, toasts,
 * contrast, forced colors, and the mobile header width budget.
 *
 * Needs python3 with the playwright package and its Chromium. When they are missing the
 * suite says so and passes, like the phpcs check; CI images used by the gate have them.
 *
 * Usage: php tests/LanguageMapUiBrowserTest.php   (LM_UI_ONLY=B-1,B-4 to run some cases)
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

echo "=== #33 language map UI (browser) ===\n";

$dir = __DIR__ . '/support/lang-map-ui';
$py  = trim((string) shell_exec('command -v python3 2>/dev/null'));
$has = $py !== '' && trim((string) shell_exec(escapeshellarg($py) . ' -c "import playwright.sync_api; print(1)" 2>/dev/null')) === '1';
if (!$has) {
    echo " [INFO] python3 + playwright not available: browser checks skipped\n";
    echo "\nResult: 0 passed, 0 failed\n";
    exit(0);
}

$php    = PHP_BINARY ?: 'php';
$tmp    = sys_get_temp_dir() . '/lm-ui-' . getmypid();
@mkdir($tmp, 0700, true);
$admin  = $tmp . '/admin.html';
$header = $tmp . '/header.html';
$start  = $tmp . '/header-start.html';
foreach ([['admin', $admin, ''], ['header', $header, ''], ['header', $start, ' 1 actions_start']] as [$mode, $out, $extra]) {
    exec(escapeshellarg($php) . ' ' . escapeshellarg($dir . '/render.php') . ' ' . $mode . ' ' . escapeshellarg($out) . $extra . ' 2>&1', $o, $code);
    if ($code !== 0 || !is_file($out)) {
        echo " [FAIL] render {$mode}: " . implode("\n", $o) . "\n";
        echo "\nResult: 0 passed, 1 failed\n";
        exit(1);
    }
}
putenv('LM_UI_HEADER_START=' . $start);
passthru(escapeshellarg($py) . ' ' . escapeshellarg($dir . '/ui_test.py') . ' ' . escapeshellarg($admin) . ' ' . escapeshellarg($header) . ' 2>&1', $code);
array_map('unlink', glob($tmp . '/*') ?: []);
@rmdir($tmp);
exit($code === 0 ? 0 : 1);
