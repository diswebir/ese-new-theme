#!/usr/bin/env bash
set -e
echo "=== Running All Tests for Phase 6: تبدیل قالب‌های ووکامرس، محصولات تکی و آرشیو فروشگاه ==="
php temp/phase-06-woocommerce-and-products/tests/test-task-01.php || exit 1
php temp/phase-06-woocommerce-and-products/tests/test-task-02.php || exit 1
php temp/phase-06-woocommerce-and-products/tests/test-task-03.php || exit 1
echo "=== ALL TESTS PASSED FOR phase-06-woocommerce-and-products ==="
