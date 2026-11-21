<?php
$css = file_get_contents(__DIR__ . '/../assets/css/styles.css');

echo "Length: " . strlen($css) . "\n";
echo "border-slate-300: " . (strpos($css, 'border-slate-300') !== false ? 'FOUND' : 'NOT FOUND') . "\n";

preg_match_all('/\.border-slate-300[^\s{]*/', $css, $m);
print_r($m[0]);

preg_match_all('/\.border-slate-[0-9]+[^\s{]*/', $css, $m2);
print_r(array_unique($m2[0]));

preg_match_all('/border-color:[^;]+/', $css, $m3);
echo "Total border-color rules: " . count($m3[0]) . "\n";

// Also check what border class does
preg_match('/\.border(?!\-)[^\{]*\{[^\}]*\}/', $css, $borderClass);
if (!empty($borderClass)) {
    echo "Class .border: " . $borderClass[0] . "\n";
}
