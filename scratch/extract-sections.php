<?php
$ref = file_get_contents('C:/laragon/www/erfanpro/product/baloti-string.html');
preg_match_all('/<section[^>]*>(.*?)<\/section>/si', $ref, $sections);
$sec2 = $sections[0][1];
$p1 = strpos($sec2, 'lg:col-span-7');
$p2 = strpos($sec2, 'lg:col-span-5');
$col7 = substr($sec2, $p1, $p2 - $p1);

$cleanCol7 = preg_replace('/<svg[^>]*>.*?<\/svg>/si', '<svg></svg>', $col7);
echo substr($cleanCol7, 5000);
