<?php
$html = file_get_contents('http://ese-new-theme.test/');
preg_match('/<section id="home"[^>]*>.*?<\/section>/s', $html, $m);
if (!empty($m[0])) {
    echo "Found #home section. First 1000 chars:\n";
    echo substr($m[0], 0, 1000) . "\n";
} else {
    echo "#home section NOT found on homepage!\n";
}
