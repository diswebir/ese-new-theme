<?php
$css = file_get_contents(__DIR__ . '/../assets/css/styles.css');
preg_match('/\.border-slate-300\{[^\}]*\}/', $css, $m);
print_r($m);
