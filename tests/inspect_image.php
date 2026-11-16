<?php
$path = 'C:/Users/1273146867/.gemini/antigravity/brain/5d3d43a5-b2da-40cb-ac1b-77204134a39c/.user_uploaded/media_1794824122780_4e236f97.png';
$img = imagecreatefrompng($path);
$w = imagesx($img);
$h = imagesy($img);
echo "Image Size: {$w}x{$h}\n";

// Let's sample pixels down the middle x=200
for ($y = 0; $y < $h; $y += 5) {
    $rgb = imagecolorat($img, (int)($w/2), $y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = ($rgb & 0xFF);
    // Print non-white lines
    printf("Y=%3d: #%02x%02x%02x\n", $y, $r, $g, $b);
}
