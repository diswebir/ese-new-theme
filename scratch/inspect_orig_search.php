<?php
$output = shell_exec('git show 1f0fa79fae21d213fcc7250c6263e2e51d29435f:template-parts/header/site-header.php');
$pos = strpos($output, 'data-search-modal');
if ($pos !== false) {
    echo substr($output, $pos, 2500);
}
