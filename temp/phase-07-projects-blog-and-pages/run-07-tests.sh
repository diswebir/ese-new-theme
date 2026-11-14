#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 7: تبدیل صفحات پروژه‌ها، وبلاگ، برگه‌های عمومی و لندینگ‌ها ==="
php temp/phase-07-projects-blog-and-pages/tests/test-task-01.php || exit 1
php temp/phase-07-projects-blog-and-pages/tests/test-task-02.php || exit 1
php temp/phase-07-projects-blog-and-pages/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-07-projects-blog-and-pages ==="
