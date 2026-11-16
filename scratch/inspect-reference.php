<?php
$html = file_get_contents('C:/laragon/www/erfanpro/product/baloti-string.html');

echo "File size: " . strlen($html) . " bytes\n";

// Find main sections
preg_match_all('/<section[^>]*id="([^"]*)"[^>]*>/i', $html, $matches);
echo "Section IDs:\n";
print_r($matches[1]);

// Find all H1, H2, H3 tags
preg_match_all('/<(h[1-3])[^>]*>(.*?)<\/\1>/si', $html, $hMatches);
echo "\nHeadings:\n";
foreach ($hMatches[1] as $idx => $tag) {
    echo "  <$tag>: " . trim(strip_tags($hMatches[2][$idx])) . "\n";
}
