<?php
$html = file_get_contents(__DIR__ . '/my-account-repaired.html');

preg_match('/<main[^>]*>([\s\S]*?)<\/main>/i', $html, $main);
if (!empty($main[1])) {
    echo "Main content (first 1000 chars):\n";
    echo substr(strip_tags($main[1]), 0, 1000) . "\n\n";
    echo "Raw Main preview:\n";
    echo substr($main[1], 0, 1500) . "\n";
} else {
    echo "No main tag.\n";
}
