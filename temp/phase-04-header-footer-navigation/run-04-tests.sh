#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 4: تبدیل هدر، مگامنو، منوی موبایل و فوتر استاتیک ==="
php temp/phase-04-header-footer-navigation/tests/test-task-01.php || exit 1
php temp/phase-04-header-footer-navigation/tests/test-task-02.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-04-header-footer-navigation ==="
