#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی ==="
php temp/phase-08-ajax-filters-and-audit/tests/test-task-01.php || exit 1
php temp/phase-08-ajax-filters-and-audit/tests/test-task-02.php || exit 1
php temp/phase-08-ajax-filters-and-audit/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-08-ajax-filters-and-audit ==="
