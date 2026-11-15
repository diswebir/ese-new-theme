<?php
/**
 * Master End-to-End Test Suite Runner for Erfan Sanat Theme.
 * Executes all 24 tasks across all 8 phases sequentially.
 */

echo "========================================================================================\n";
echo "=== ERFAN SANAT THEME (ese-new-theme) - MASTER END-TO-END TEST SUITE                 ===\n";
echo "========================================================================================\n\n";

$phases = [
    'Phase 1: Core Theme Architecture & De-bloat' => __DIR__ . '/phase-01-core-and-assets/run-01-tests.php',
    'Phase 2: Custom Admin Dashboard & Customizer'  => __DIR__ . '/phase-02-custom-admin-dashboard/run-02-tests.php',
    'Phase 3: CPTs, Taxonomies & Legacy Meta'       => __DIR__ . '/phase-03-cpt-and-legacy-meta/run-03-tests.php',
    'Phase 4: Header, Footer & Responsive Nav'      => __DIR__ . '/phase-04-header-footer-navigation/run-04-tests.php',
    'Phase 5: Homepage 15 Sections & Query Engine'  => __DIR__ . '/phase-05-homepage-and-sections/run-05-tests.php',
    'Phase 6: WooCommerce Single, Archives & Cart'  => __DIR__ . '/phase-06-woocommerce-and-products/run-06-tests.php',
    'Phase 7: Projects, Blog, Pages & Landings'     => __DIR__ . '/phase-07-projects-blog-and-pages/run-07-tests.php',
    'Phase 8: AJAX Filters, Forms Engine & SEO'     => __DIR__ . '/phase-08-ajax-filters-and-audit/run-08-tests.php',
];

$results = [];
$masterPassed = true;

foreach ($phases as $phaseTitle => $runnerPath) {
    echo "========================================================================================\n";
    echo ">>> EXECUTING: {$phaseTitle}\n";
    echo "========================================================================================\n";

    if (!file_exists($runnerPath)) {
        echo "[ERROR] Runner file not found: {$runnerPath}\n\n";
        $results[$phaseTitle] = 'FILE NOT FOUND';
        $masterPassed = false;
        continue;
    }

    $cmd = 'php ' . escapeshellarg($runnerPath) . ' 2>&1';
    $outputLines = [];
    $exitCode = 0;
    exec($cmd, $outputLines, $exitCode);
    $output = implode("\n", $outputLines);
    echo $output . "\n\n";

    if ($exitCode === 0 && (str_contains($output, 'PASSED') || str_contains($output, '100%'))) {
        $results[$phaseTitle] = 'PASSED [100%]';
    } else {
        $results[$phaseTitle] = 'FAILED (exit ' . $exitCode . ')';
        $masterPassed = false;
    }
}

echo "========================================================================================\n";
echo "=== FINAL MASTER TEST SUMMARY                                                        ===\n";
echo "========================================================================================\n";

foreach ($results as $phase => $status) {
    $pad = str_pad($phase, 60, '.');
    echo "{$pad} [ {$status} ]\n";
}

echo "========================================================================================\n";

if ($masterPassed) {
    echo ">>> CONGRATULATIONS! ALL 8 PHASES AND 24 TASKS ARE 100% PASSING! MASTER BUILD IS GREEN! <<<\n";
    echo "========================================================================================\n";
    exit(0);
} else {
    echo ">>> FAILED! ONE OR MORE PHASES FAILED THE VERIFICATION SUITE. <<<\n";
    echo "========================================================================================\n";
    exit(1);
}
