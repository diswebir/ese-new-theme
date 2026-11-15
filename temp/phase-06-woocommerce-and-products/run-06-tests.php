<?php
/**
 * Comprehensive Test Suite for Phase 6: تبدیل قالب‌های ووکامرس، محصولات تکی و آرشیو فروشگاه
 */

echo "======================================================================\n";
echo "=== Running All Tests for Phase 6: WooCommerce & Product Templates ===\n";
echo "======================================================================\n\n";

$tasks = [
    'test-task-01.php' => 'Task 6.1 (Single Product & Meta)',
    'test-task-02.php' => 'Task 6.2 (Shop & Category Archives)',
    'test-task-03.php' => 'Task 6.3 (Cart, Checkout & My Account)',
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
    echo "=== ALL TESTS PASSED FOR Phase 6: 100% GREEN!                      ===\n";
    echo "======================================================================\n";
    exit(0);
} else {
    echo "======================================================================\n";
    echo "=== SOME TESTS FAILED IN Phase 6!                                  ===\n";
    echo "======================================================================\n";
    exit(1);
}
