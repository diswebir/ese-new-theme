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

$total  = count($testFiles);
$passed = 0;
$failed = [];

echo "=== Erfan Sanat Theme Test Runner ({$total} suite(s)) ===\n\n";

$phpBin = PHP_BINARY ?: 'php';

foreach ($testFiles as $file) {
    $name = basename($file);
    $cmd  = escapeshellarg($phpBin) . ' ' . escapeshellarg($file) . ' 2>&1';
    $out  = [];
    $code = 0;
    exec($cmd, $out, $code);

    if ($code === 0) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed[$name] = implode("\n", $out);
        echo "[FAIL] {$name} (exit {$code})\n";
    }
}

echo "\n=== Summary: {$passed}/{$total} passed ===\n";

if (!empty($failed)) {
    echo "\n--- Failure Details ---\n";
    foreach ($failed as $name => $output) {
        echo "\n[{$name}]\n{$output}\n";
    }
    exit(1);
}

exit(0);
