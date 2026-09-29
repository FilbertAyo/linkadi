<?php
$path = __DIR__.'/../../public/images/og-image.png';
$font = '/System/Library/Fonts/Supplemental/Arial.ttf';
$text = 'YOU CELEBRATE WE CONNECT';

$img = imagecreatefrompng($path);
imagealphablending($img, true);

$white = imagecolorallocate($img, 255, 255, 255);
imagefilledrectangle($img, 300, 425, 900, 475, $white);

$targetCap = 21;
$size = 10.0;
for ($s = 10.0; $s <= 40.0; $s += 0.25) {
    $box = imagettfbbox($s, 0, $font, 'E');
    if (($box[1] - $box[7]) >= $targetCap) {
        $size = $s;
        break;
    }
}

$box = imagettfbbox($size, 0, $font, $text);
$width = $box[2] - $box[0];
$x = (int) round((imagesx($img) - $width) / 2 - $box[0]);
$baseline = 458;

$grey = imagecolorallocate($img, 82, 82, 82);
imagettftext($img, $size, 0, $x, $baseline, $grey, $font, $text);

imagepng($img, $path, 9);
echo "size={$size} width={$width} x={$x}\n";
