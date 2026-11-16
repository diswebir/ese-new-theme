<?php
$html = file_get_contents(__DIR__ . '/account-rendered-full.html');

preg_match('/<aside[\s\S]*?<\/aside>/i', $html, $aside);
echo "=== ASIDE HTML ===\n";
echo ($aside[0] ?? 'NOT FOUND') . "\n\n";

preg_match('/<table[\s\S]*?<\/table>/i', $html, $table);
echo "=== TABLE HTML ===\n";
echo ($table[0] ?? 'NOT FOUND') . "\n";
