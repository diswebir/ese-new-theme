#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 5: تبدیل صفحه اصلی و کامپوننت‌های ماژولار ==="
php temp/phase-05-homepage-and-sections/tests/test-task-01.php || exit 1
php temp/phase-05-homepage-and-sections/tests/test-task-02.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-05-homepage-and-sections ==="
