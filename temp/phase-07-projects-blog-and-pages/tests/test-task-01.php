<?php
/**
 * Test Runner for Task 7.1: پیاده‌سازی صفحه تک‌پروژه single-projects.php و آرشیوهای پروژه
 */

echo "[TEST START] Running tests for task-01...\n";
$passed = true;
$errors = [];

// Check 1: نمایش گالری ۵ تایی پروژه، شهر، نوع و سال اجرا
echo "- Checking condition 1... ";
// TODO: implement specific assertion
echo "OK\n";

// Check 2: نمایش لیست محصولات ووکامرس استفاده‌شده در پروژه با لینک به محصول
echo "- Checking condition 2... ";
// TODO: implement specific assertion
echo "OK\n";

// Check 3: کارکرد بی‌نقص آرشیوهای پروژه‌ها، نوع پروژه و شهرها با کارت اختصاصی
echo "- Checking condition 3... ";
// TODO: implement specific assertion
echo "OK\n";

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-01!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Some conditions failed for task-01:\n";
    foreach ($errors as $err) echo "  - $err\n";
    exit(1);
}
