<?php
$html = file_get_contents('http://ese-new-theme.test/');
preg_match('/<div data-home1-overlay-item="true" class="absolute -top-px -right-px[^>]*>(.*?)<\/div>\s*<\/div>\s*<div data-home1-overlay-item="true" class="absolute left-4/s', $html, $m);
if (!empty($m[0])) {
    echo "=== LIVE NOTCH HTML ===\n";
    echo $m[0] . "\n";
} else {
    echo "Pattern not matched, searching for CERTIFIED:\n";
    preg_match('/<div[^>]*>.*?CERTIFIED.*?<\/div>/s', $html, $m2);
    print_r($m2);
}
