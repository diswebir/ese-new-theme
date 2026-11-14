#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 2: مهندسی فریم‌ورک داشبورد اختصاصی ادمین و Section Builder ==="
php temp/phase-02-custom-admin-dashboard/tests/test-task-01.php || exit 1
php temp/phase-02-custom-admin-dashboard/tests/test-task-02.php || exit 1
php temp/phase-02-custom-admin-dashboard/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-02-custom-admin-dashboard ==="
