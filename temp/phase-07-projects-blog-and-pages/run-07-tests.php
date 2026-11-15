<?php
/**
 * Comprehensive Test Suite for Phase 7: تبدیل صفحات پروژه‌ها، وبلاگ، برگه‌های عمومی و لندینگ‌ها
 */

echo "======================================================================\n";
echo "=== Running All Tests for Phase 7: Projects, Blog, Pages & Landings ==\n";
echo "======================================================================\n\n";

$tasks = [
    'test-task-01.php' => 'Task 7.1 (Projects CPT, Single & Archives)',
    'test-task-02.php' => 'Task 7.2 (Blog, Single Post, TOC & 404/Search)',
    'test-task-03.php' => 'Task 7.3 (8 Dedicated Page Templates & Landings)',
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
    echo "=== ALL TESTS PASSED FOR Phase 7: 100% GREEN!                      ===\n";
    echo "======================================================================\n";
    exit(0);
} else {
    echo "======================================================================\n";
    echo "=== SOME TESTS FAILED IN Phase 7!                                  ===\n";
    echo "======================================================================\n";
    exit(1);
}
