<?php

declare(strict_types=1);

$base = dirname(__DIR__) . '/public';
$imgDir = $base . '/assets/img';
if (!is_dir($imgDir)) {
    mkdir($imgDir, 0777, true);
}

$size = 64;
$im = imagecreatetruecolor($size, $size);
imagesavealpha($im, true);
$transparent = imagecolorallocatealpha($im, 0, 0, 0, 127);
imagefill($im, 0, 0, $transparent);

$white = imagecolorallocate($im, 255, 255, 255);
$radius = 14;

for ($y = 0; $y < $size; $y++) {
    for ($x = 0; $x < $size; $x++) {
        $in = true;
        if ($x < $radius && $y < $radius) {
            $in = (($x - $radius) ** 2 + ($y - $radius) ** 2) <= $radius ** 2;
        } elseif ($x >= $size - $radius && $y < $radius) {
            $cx = $size - $radius - 1;
            $in = (($x - $cx) ** 2 + ($y - $radius) ** 2) <= $radius ** 2;
        } elseif ($x < $radius && $y >= $size - $radius) {
            $cy = $size - $radius - 1;
            $in = (($x - $radius) ** 2 + ($y - $cy) ** 2) <= $radius ** 2;
        } elseif ($x >= $size - $radius && $y >= $size - $radius) {
            $cx = $size - $radius - 1;
            $cy = $size - $radius - 1;
            $in = (($x - $cx) ** 2 + ($y - $cy) ** 2) <= $radius ** 2;
        }

        if ($in) {
            $t = $y / ($size - 1);
            $r = (int) (249 + (234 - 249) * $t);
            $g = (int) (115 + (88 - 115) * $t);
            $b = (int) (22 + (12 - 22) * $t);
            imagesetpixel($im, $x, $y, imagecolorallocate($im, $r, $g, $b));
        }
    }
}

$cx = $size / 2;
$cy = $size / 2;
$armW = 10;
$armH = 28;
imagefilledrectangle($im, (int) ($cx - $armW / 2), (int) ($cy - $armH / 2), (int) ($cx + $armW / 2 - 1), (int) ($cy + $armH / 2 - 1), $white);
imagefilledrectangle($im, (int) ($cx - $armH / 2), (int) ($cy - $armW / 2), (int) ($cx + $armH / 2 - 1), (int) ($cy + $armW / 2 - 1), $white);

imagepng($im, $imgDir . '/favicon-64.png');

$im32 = imagescale($im, 32, 32, IMG_BICUBIC);
imagepng($im32, $imgDir . '/favicon-32.png');

$im16 = imagescale($im, 16, 16, IMG_BICUBIC);
imagepng($im16, $imgDir . '/favicon-16.png');

$im180 = imagescale($im, 180, 180, IMG_BICUBIC);
imagepng($im180, $imgDir . '/apple-touch-icon.png');

imagedestroy($im);
imagedestroy($im32);
imagedestroy($im16);
imagedestroy($im180);

function pngToIco(array $pngPaths, string $icoPath): void
{
    $images = [];
    foreach ($pngPaths as $p) {
        $img = imagecreatefrompng($p);
        imagesavealpha($img, true);
        $w = imagesx($img);
        $h = imagesy($img);
        $bmp = '';
        for ($y = $h - 1; $y >= 0; $y--) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $colors = imagecolorsforindex($img, $rgba);
                $alpha = 255 - (int) round(($colors['alpha'] ?? 0) * 255 / 127);
                $bmp .= chr($colors['blue']) . chr($colors['green']) . chr($colors['red']) . chr($alpha);
            }
        }
        $andMask = str_repeat("\x00", (int) (ceil($w / 32) * 4) * $h);
        $headerSize = 40;
        $xorSize = $w * $h * 4;
        $dib = pack('V3v2V2V2V2', $headerSize, $w, $h * 2, 1, 32, 0, $xorSize, 0, 0, 0, 0) . $bmp . $andMask;
        $images[] = ['w' => $w, 'h' => $h, 'data' => $dib];
        imagedestroy($img);
    }

    $count = count($images);
    $offset = 6 + (16 * $count);
    $ico = pack('vvv', 0, 1, $count);
    foreach ($images as $image) {
        $wByte = $image['w'] >= 256 ? 0 : $image['w'];
        $hByte = $image['h'] >= 256 ? 0 : $image['h'];
        $size = strlen($image['data']);
        $ico .= pack('CCCCvvVV', $wByte, $hByte, 0, 0, 1, 32, $size, $offset);
        $offset += $size;
    }
    foreach ($images as $image) {
        $ico .= $image['data'];
    }
    file_put_contents($icoPath, $ico);
}

pngToIco([
    $imgDir . '/favicon-16.png',
    $imgDir . '/favicon-32.png',
], $base . '/favicon.ico');

copy($base . '/favicon.ico', $imgDir . '/favicon.ico');

echo "Favicons generated\n";
echo 'ICO bytes: ' . filesize($base . '/favicon.ico') . PHP_EOL;
