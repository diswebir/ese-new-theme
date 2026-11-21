<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';
$sections = \ErfanSanat\Theme\Admin\SectionManager::getActiveSections('home');
echo "Active Home Sections (" . count($sections) . "):\n";
$n = 1;
foreach ($sections as $key => $s) {
    echo ($n++) . ". Key: $key | File: " . ($s['template'] ?? '') . " | Title: " . ($s['title'] ?? '') . "\n";
}
