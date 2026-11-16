<?php
$c = file_get_contents(__DIR__ . '/../template-parts/header/site-header.php');
$pos = strpos($c, '<div data-search-modal="true"');
echo substr($c, $pos, 1200);
