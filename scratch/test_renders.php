<?php
$urls = [
    'product' => 'http://ese-new-theme.test/product/luster-forogh/',
    'product_variable' => 'http://ese-new-theme.test/product/arya/',
    'project' => 'http://ese-new-theme.test/projects/cubic-string-light-urban-project/',
];

foreach ($urls as $type => $url) {
    echo "=== Testing {$type} ({$url}) ===\n";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    curl_close($ch);

    echo "HTTP Status: {$httpCode}\n";
    
    // Check for PHP warnings/notices/fatal errors in body
    if (preg_match_all('/(Fatal error|Warning|Notice|Parse error|Deprecated):.*?(on line \d+|in [^\n]+)/i', $body, $matches)) {
        echo "PHP Errors/Warnings found:\n";
        foreach ($matches[0] as $err) {
            echo "  - " . strip_tags($err) . "\n";
        }
    } else {
        echo "No PHP Errors/Warnings detected.\n";
    }

    echo "Body length: " . strlen($body) . " bytes\n\n";
}
