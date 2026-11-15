<?php
echo "=====================================================\n";
echo "=== Running All Tests for Phase 1: Core & Assets ====\n";
echo "=====================================================\n\n";

$tests = [
    'temp/phase-01-core-and-assets/tests/test-task-01.php',
    'temp/phase-01-core-and-assets/tests/test-task-02.php',
    'temp/phase-01-core-and-assets/tests/test-task-03.php',
];

$allPassed = true;
foreach ($tests as $t) {
    echo ">>> Running {$t}...\n";
    passthru("php {$t}", $code);
    echo "\n";
    if ($code !== 0) {
        $allPassed = false;
        echo "[ERROR] Test {$t} failed with exit code {$code}!\n";
        exit(1);
    }
}

if ($allPassed) {
    echo "=====================================================\n";
    echo "=== ALL PHASE 1 TESTS PASSED 100% SUCCESSFULLY! =====\n";
    echo "=====================================================\n";
    exit(0);
}
