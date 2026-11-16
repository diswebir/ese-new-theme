<?php
$html = file_get_contents(__DIR__ . '/account-rendered-full.html');

preg_match('/<aside class="space-y-4[\s\S]*?<\/aside>/i', $html, $aside);
echo "=== ACCOUNT SIDEBAR ASIDE ===\n";
echo ($aside[0] ?? 'NOT FOUND') . "\n\n";

preg_match('/<tbody[\s\S]*?<\/tbody>/i', $html, $tbody);
echo "=== TABLE TBODY ===\n";
echo ($tbody[0] ?? 'NOT FOUND') . "\n";
