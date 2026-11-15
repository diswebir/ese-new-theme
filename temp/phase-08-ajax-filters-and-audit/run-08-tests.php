<?php
/**
 * Comprehensive Test Suite for Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی
 */

echo "======================================================================\n";
echo "=== Running All Tests for Phase 8: AJAX Filters, Forms & Final Audit ==\n";
echo "======================================================================\n\n";

$tasks = [
    'test-task-01.php' => 'Task 8.1 (Native AJAX Live Search & Smart Filters)',
    'test-task-02.php' => 'Task 8.2 (Forms Engine, Resumes Upload & Admin Submissions)',
    'test-task-03.php' => 'Task 8.3 (SEO, Schemas, Hreflang & Global Code Audit)',
];

$allPassed = true;
$testsDir  = __DIR__ . '/tests';

foreach ($tasks as $file => $label) {
    echo ">> Running {$label}...\n";
    $cmd = 'php ' . escapeshellarg($testsDir . '/' . $file) . ' 2>&1';
    $out = shell_exec($cmd);
    echo $out . "\n";
    if (!str_contains($out, '[TEST PASSED]')) {
        $allPassed = false;
        echo "[ERROR] {$label} failed!\n";
        break;
    }
}

if ($allPassed) {
    echo "======================================================================\n";
    echo "=== ALL TESTS PASSED FOR Phase 8: 100% GREEN!                      ===\n";
    echo "======================================================================\n";
    exit(0);
} else {
    echo "======================================================================\n";
    echo "=== SOME TESTS FAILED IN Phase 8!                                  ===\n";
    echo "======================================================================\n";
    exit(1);
}
