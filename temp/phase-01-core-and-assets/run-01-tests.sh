#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 1: زیرساخت هسته قالب، Autoloader و انتقال بی‌نقص Assets استاتیک ==="
php temp/phase-01-core-and-assets/tests/test-task-01.php || exit 1
php temp/phase-01-core-and-assets/tests/test-task-02.php || exit 1
php temp/phase-01-core-and-assets/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-01-core-and-assets ==="
