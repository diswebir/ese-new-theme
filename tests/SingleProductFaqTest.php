<?php
/**
 * Test: Single Product FAQ Accordion Verification.
 *
 * Verifies that:
 * 1. FAQ container matches max-w-6xl (aligned with other single-product sections).
 * 2. Conflicting inline <script> is removed.
 * 3. Required data attributes (data-faq-list, data-faq-toggle, data-faq-body, data-faq-icon) and ARIA attributes exist.
 * 4. FAQ answers strip raw HTML tags so &lt;p&gt; is not rendered.
 * 5. main.js contains the single-instance accordion handler.
 */

$templatePath = __DIR__ . '/../template-parts/product/faq.php';
$mainJsPath   = __DIR__ . '/../assets/js/main.js';

$templateContent = file_get_contents($templatePath);
$mainJsContent   = file_get_contents($mainJsPath);

$passed = 0;
$failed = 0;

function assertCondition($desc, $cond) {
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] $desc\n";
        $passed++;
    } else {
        echo "  [FAIL] $desc\n";
        $failed++;
    }
}

echo "Running Single Product FAQ Verification Tests...\n\n";

// 1. Sizing: 1300px container width
assertCondition(
    "FAQ section uses 1300px container for harmonious full-width alignment",
    (strpos($templateContent, 'max-w-[1300px]') !== false || strpos($templateContent, 'max-w-7xl') !== false) && strpos($templateContent, 'max-w-4xl') === false
);

// 2. No inline script conflict
assertCondition(
    "Conflicting inline <script> tag is removed from template part",
    strpos($templateContent, '<script>') === false && strpos($templateContent, '</script>') === false
);

// 3. Data attributes
assertCondition(
    "Container has data-faq-list=\"true\"",
    strpos($templateContent, 'data-faq-list="true"') !== false
);

assertCondition(
    "Toggle buttons have data-faq-toggle attribute",
    strpos($templateContent, 'data-faq-toggle=') !== false
);

assertCondition(
    "FAQ bodies have data-faq-body attribute",
    strpos($templateContent, 'data-faq-body=') !== false
);

assertCondition(
    "FAQ icons have data-faq-icon attribute",
    strpos($templateContent, 'data-faq-icon=') !== false
);

// 4. Accessibility
assertCondition(
    "Toggle buttons have aria-expanded attribute",
    strpos($templateContent, 'aria-expanded=') !== false
);

assertCondition(
    "Toggle buttons have aria-controls attribute",
    strpos($templateContent, 'aria-controls=') !== false
);

// 5. Raw tag stripping
assertCondition(
    "Answer uses wp_strip_all_tags to eliminate raw <p> entities",
    strpos($templateContent, 'wp_strip_all_tags') !== false
);

// 6. main.js accordion handler
assertCondition(
    "main.js contains data-faq-list accordion handler",
    strpos($mainJsContent, 'data-faq-list="true"') !== false &&
    strpos($mainJsContent, 'data-faq-toggle') !== false &&
    strpos($mainJsContent, 'data-faq-body') !== false &&
    strpos($mainJsContent, 'data-faq-icon') !== false
);

assertCondition(
    "main.js updates aria-expanded attribute",
    strpos($mainJsContent, 'aria-expanded') !== false
);

echo "\n-------------------------------------------------------------\n";
echo "Total Passed: $passed, Failed: $failed\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
