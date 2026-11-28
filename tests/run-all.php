<?php
/**
 * Erfan Sanat Theme — Unified Automated Test Runner
 *
 * Usage:
 *   php tests/run-all.php
 *   php tests/run-all.php --filter=Header
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$filter = '';
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--filter=')) {
        $filter = substr($arg, 9);
    }
}

$testsDir  = __DIR__;
$testFiles = glob($testsDir . '/*Test.php') ?: [];
sort($testFiles);

if ($filter !== '') {
    $testFiles = array_values(array_filter(
        $testFiles,
        static fn(string $file): bool => stripos(basename($file), $filter) !== false
    ));
}

$total   = count($testFiles);
$passed  = 0;
$skipped = 0;
$failed  = [];

echo "=== Erfan Sanat Theme Test Runner ({$total} suite(s)) ===\n\n";

$phpBin = PHP_BINARY ?: 'php';

foreach ($testFiles as $file) {
    $name = basename($file);
    $cmd  = escapeshellarg($phpBin) . ' ' . escapeshellarg($file) . ' 2>&1';
    $out  = [];
    $code = 0;
    exec($cmd, $out, $code);

    $outStr = implode("\n", $out);
    $hasDbError = str_contains($outStr, '<title>Database Error</title>')
        || str_contains($outStr, 'Error establishing a database connection');
    $hasPhpError = str_contains($outStr, 'Fatal error:')
        || str_contains($outStr, 'Parse error:')
        || str_contains($outStr, 'Uncaught ');
    $hasFailMarker = (bool) preg_match('/^\s*\[FAIL\]/m', $outStr)
        || (preg_match('/\bFAILED\b/', $outStr) && !preg_match('/(?:\/|\b)\s*0\s+FAILED\b/i', $outStr));
    $isEmpty = trim($outStr) === '';
    $isDbSkip = ($code === 0 && str_contains($outStr, '[SKIP_DB_OFFLINE]') && !$hasDbError && !$hasPhpError && !$hasFailMarker);

    if ($code !== 0 || $hasDbError || $hasPhpError || $hasFailMarker || $isEmpty) {
        $reason = $hasDbError ? 'DB connection error' : ($isEmpty ? 'empty output' : "exit {$code}");
        $failed[$name] = $outStr;
        echo "[FAIL] {$name} ({$reason})\n";
    } elseif ($isDbSkip) {
        $skipped++;
        echo "[SKIP] {$name} (DB offline)\n";
    } else {
        $passed++;
        echo "[PASS] {$name}\n";
    }
}

echo "\n=== Summary: {$passed} passed, {$skipped} skipped, " . count($failed) . " failed (total {$total}) ===\n";

if (!empty($failed)) {
    echo "\n--- Failure Details ---\n";
    foreach ($failed as $name => $output) {
        echo "\n[{$name}]\n{$output}\n";
    }
    exit(1);
}

exit(0);
