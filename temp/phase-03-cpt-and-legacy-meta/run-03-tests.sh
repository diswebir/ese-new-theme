#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده ==="
php temp/phase-03-cpt-and-legacy-meta/tests/test-task-01.php || exit 1
php temp/phase-03-cpt-and-legacy-meta/tests/test-task-02.php || exit 1
php temp/phase-03-cpt-and-legacy-meta/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-03-cpt-and-legacy-meta ==="
