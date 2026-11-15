<?php
/**
 * Master Admin Suite Test Runner
 *
 * Runs all 6 admin tests sequentially:
 * - test-task-01-schema.php
 * - test-task-02-renderer.php
 * - test-task-03-assets.php
 * - test-task-04-controller.php
 * - test-task-05-homepage-binding.php
 * - test-task-06-global-binding.php
 */

$testDir = __DIR__;
$tests = [
    'Task 1: Options Schema & Helpers'                  => $testDir . '/test-task-01-schema.php',
    'Task 2: Modular Field Renderer'                   => $testDir . '/test-task-02-renderer.php',
    'Task 3: Modern UI Assets (Vazirmatn, JS, CSS)'    => $testDir . '/test-task-03-assets.php',
    'Task 4: Controller, Security & AJAX'              => $testDir . '/test-task-04-controller.php',
    'Task 5: Homepage Dynamic Reordering & Toggles'    => $testDir . '/test-task-05-homepage-binding.php',
    'Task 6: Global Bindings (Header, Footer, Shop)'   => $testDir . '/test-task-06-global-binding.php',
];

echo "=========================================================\n";
echo "=== RUNNING ALL ADMIN DASHBOARD TESTS (TASKS 1-6)    ===\n";
echo "=========================================================\n\n";

$allPassed = true;
$results = [];

foreach ($tests as $label => $file) {
    echo ">> [RUNNING] {$label}...\n";
    $cmd = 'php ' . escapeshellarg($file);
    $output = [];
    $returnVar = 0;
    exec($cmd, $output, $returnVar);

    $outText = implode("\n", $output);
    if ($returnVar === 0 && str_contains($outText, '[TEST PASSED]')) {
        echo "   -> [PASSED] 100% GREEN\n\n";
        $results[$label] = 'PASSED';
    } else {
        echo "   -> [FAILED] Exit Code: {$returnVar}\n";
        echo "   Output:\n" . $outText . "\n\n";
        $results[$label] = 'FAILED';
        $allPassed = false;
    }
}

echo "=========================================================\n";
echo "=== ADMIN DASHBOARD SUITE SUMMARY                     ===\n";
echo "=========================================================\n";
foreach ($results as $label => $status) {
    echo sprintf("%-52s : [%s]\n", $label, $status);
}
echo "=========================================================\n";

if ($allPassed) {
    echo "\n>>> ALL 6 ADMIN DASHBOARD TASKS PASSED 100% SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo "\n>>> SOME ADMIN DASHBOARD TESTS FAILED! <<<\n";
    exit(1);
}
