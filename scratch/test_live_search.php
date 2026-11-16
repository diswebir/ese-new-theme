<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

// Simulate AJAX call to SearchHandler
$handler = new \ErfanSanat\Theme\Ajax\SearchHandler();

// Capture output
ob_start();
$_REQUEST['term'] = 'نور'; // "light" in Persian - should match products and projects
try {
    $handler->handleLiveSearch();
} catch (\WP_Die_Exception $e) {
    // handle wp_die
}
$output = ob_get_clean();

echo "AJAX Search response for 'نور':\n";
$json = json_decode($output, true);
if ($json && $json['success']) {
    echo "Success! Total results: " . $json['data']['count'] . "\n";
    echo "Products found: " . count($json['data']['products']) . "\n";
    foreach ($json['data']['products'] as $prod) {
        echo " - Product: " . $prod['title'] . " (" . $prod['price'] . ")\n";
    }
    echo "Projects found: " . count($json['data']['projects']) . "\n";
    foreach ($json['data']['projects'] as $prj) {
        echo " - Project: " . $prj['title'] . " (" . $prj['extra'] . ")\n";
    }
} else {
    echo "Response: $output\n";
}

// Test short query (< 3 chars)
ob_start();
$_REQUEST['term'] = 'نو'; // 2 chars - must return count 0
try {
    $handler->handleLiveSearch();
} catch (\WP_Die_Exception $e) {
}
$output2 = ob_get_clean();
$json2 = json_decode($output2, true);
echo "\nTesting 2-character query ('نو'): count = " . ($json2['data']['count'] ?? -1) . " (Expected: 0)\n";
