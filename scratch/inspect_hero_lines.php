<?php
$lines = file('template-parts/home/section-hero.php');
echo "Line 1-15:\n";
for ($i = 0; $i < 15; $i++) {
    if (isset($lines[$i])) {
        echo ($i + 1) . ": " . substr($lines[$i], 0, 100) . "\n";
    }
}

echo "\nLine 170-220:\n";
for ($i = 170; $i < 220; $i++) {
    if (isset($lines[$i])) {
        echo ($i + 1) . ": " . substr($lines[$i], 0, 100) . "\n";
    }
}
