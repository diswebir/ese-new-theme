<?php
$html = file_get_contents(__DIR__ . '/my-account-output.html');

preg_match('/<body[^>]*class=["\']([^"\']+)["\']/i', $html, $m);
echo "Body classes:\n" . ($m[1] ?? 'Not found') . "\n\n";

preg_match('/<main[^>]*>([\s\S]*?)<\/main>/i', $html, $main);
if (!empty($main[1])) {
    echo "Main content preview (first 500 chars):\n";
    echo substr(strip_tags($main[1]), 0, 500) . "\n\n";
    echo "Raw Main content (first 1000 chars):\n";
    echo substr($main[1], 0, 1000) . "\n";
} else {
    echo "No <main> tag found in HTML.\n";
    // Check if #primary or .site-main exists
    if (preg_match('/<div[^>]*id=["\']primary["\'][\s\S]*?<\/div>/i', $html, $pri)) {
        echo "Primary div found:\n" . substr($pri[0], 0, 500) . "\n";
    } else {
        echo "Searching for woocommerce in html...\n";
        preg_match_all('/class=["\'][^"\']*woocommerce[^"\']*["\']/i', $html, $matches);
        print_r($matches[0]);
    }
}
