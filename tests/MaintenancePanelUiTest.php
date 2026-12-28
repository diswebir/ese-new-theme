<?php
/**
 * Test: "بازنشانی، آپدیت و سرور" subpanel v2 layout.
 *
 * Overview strip, updater section, server environment report and a gated
 * danger zone, while every hook admin-options.js relies on stays in place.
 */

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;
$check = static function (string $gate, bool $ok, string $msg) use (&$passed, &$failed): void {
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $gate . ': ' . $msg . "\n";
    $ok ? $passed++ : $failed++;
};

if (function_exists('wp_set_current_user') && function_exists('get_users')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}

$_GET['tab']      = 'more_settings';
$_GET['subpanel'] = 'panel-reset-maintenance';
ob_start();
(new ThemeOptions())->renderDashboardView();
$html = (string) ob_get_clean();
unset($_GET['tab'], $_GET['subpanel']);

$start = strpos($html, 'id="panel-more_settings-panel-reset-maintenance"');
$end   = $start === false ? false : strpos($html, '<!-- Subpanel 3', $start);
$panel = ($start !== false && $end !== false) ? substr($html, $start, $end - $start) : '';

$check('MNT-01', $panel !== '' && str_contains($panel, 'es-maint '), 'subpanel renders with the es-maint layout scope');

$order = [
    strpos($panel, 'class="es-maint-overview"'),
    strpos($panel, 'id="es-theme-updater"'),
    strpos($panel, 'id="es-maint-env-title"'),
    strpos($panel, 'id="es-maint-danger-title"'),
];
$check('MNT-02', !in_array(false, $order, true) && $order === array_values(array_unique($order)) && $order == array_values((function ($o) { sort($o); return $o; })($order)), 'sections render in order: overview, updater, environment, danger zone');

$jsHooks = [
    'id="es-updater-icon"', 'id="es-updater-badge"', 'id="es-updater-message"', 'id="es-btn-check-theme-update"',
    'id="es-updater-current-ver"', 'id="es-updater-latest-ver"', 'id="es-updater-published-at"', 'id="es-updater-release-link"',
    'id="es-updater-notes-wrap"', 'id="es-updater-notes-body"', 'id="es-updater-token-status"', 'id="es-github-token-input"',
    'id="es-btn-save-github-token"', 'id="es-btn-delete-github-token"', 'es-updater-card--', 'es-updater-actions', 'es-updater-token-box',
];
$missing = array_filter($jsHooks, static fn(string $h): bool => !str_contains($panel, $h));
$check('MNT-03', $missing === [], 'every updater hook used by admin-options.js is preserved' . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''));

$check('MNT-04', (bool) preg_match('/<button[^>]*es-btn-reset-trigger[^>]*disabled/', $panel) && str_contains($panel, 'id="es-reset-confirm-input"'), 'factory reset button starts disabled behind a typed confirmation');

$check('MNT-05', str_contains($panel, 'subpanel=panel-backup-restore'), 'danger zone links to the backup subpanel before reset');

$check('MNT-06', str_contains($panel, 'id="es-btn-copy-sysreport"') && str_contains($panel, 'id="es-sysreport-text"'), 'environment card offers a copyable system report');

$check('MNT-07', (bool) preg_match('/<button[^>]*id="es-btn-check-theme-update"[^>]*>.*?<span[^>]*>[^<]+<\/span>\s*<\/button>/s', $panel), 'check-update button keeps its label as the last span (JS swaps it while checking)');

$check('MNT-08', !str_contains($panel, 'N/A'), 'no N/A placeholder for memory limits');

$env  = ThemeOptions::collectSystemEnvironment(12);
$keys = array_column($env, 'key');
$check('MNT-09', array_diff(['theme', 'wp', 'php', 'php_memory', 'upload', 'exec', 'https', 'debug', 'options'], $keys) === [], 'environment report covers the core server facts');
$statuses = array_unique(array_column($env, 'status'));
$check('MNT-10', array_diff($statuses, ['ok', 'warn', 'neutral']) === [], 'environment rows only use ok / warn / neutral statuses');

$js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js');
$check('MNT-11', str_contains($js, "'#es-reset-confirm-input'") && str_contains($js, "'#es-btn-copy-sysreport'") && str_contains($js, "'.es-updater-notes__toggle'") && str_contains($js, '#es-maint-overview-update'), 'JS wires confirmation gate, report copy, notes toggle and overview pill');

$css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/admin-options.css');
$min = (string) file_get_contents(dirname(__DIR__) . '/assets/css/admin-options.min.css');
$check('MNT-12', str_contains($css, '.es-maint-overview') && str_contains($min, 'es-maint-overview'), 'styles exist in both source and minified CSS');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
