<?php

/**
 * Build clean Sehat favicon PNG/ICO assets (transparent corners, crisp cross).
 */

$outDir = dirname(__DIR__).DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'img';
$publicDir = dirname(__DIR__).DIRECTORY_SEPARATOR.'public';

if (! extension_loaded('gd')) {
    fwrite(STDERR, "GD extension required.\n");
    exit(1);
}

function sehat_hex(string $hex): array
{
    $hex = ltrim($hex, '#');

    return [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2)),
    ];
}

function sehat_draw_favicon(int $size, bool $opaque = false): GdImage
{
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);
    imagealphablending($img, false);

    [$or, $og, $ob] = sehat_hex('F97316');
    [$or2, $og2, $ob2] = sehat_hex('EA580C');

    if ($opaque) {
        // Apple touch icons should be fully opaque (no transparent corners).
        $bg = imagecolorallocate($img, $or, $og, $ob);
        imagefilledrectangle($img, 0, 0, $size, $size, $bg);
    } else {
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, $size, $size, $transparent);
    }

    imagealphablending($img, true);

    $orange = imagecolorallocate($img, $or, $og, $ob);
    $orangeDark = imagecolorallocate($img, $or2, $og2, $ob2);
    $white = imagecolorallocate($img, 255, 255, 255);

    // Soft fill using dark orange under lighter orange for slight depth.
    $radius = (int) max(2, round($size * 0.22));
    sehat_rounded_rect($img, 0, 0, $size - 1, $size - 1, $radius, $orangeDark);
    $inset = max(1, (int) round($size * 0.04));
    sehat_rounded_rect($img, $inset, $inset, $size - 1 - $inset, $size - 1 - $inset, max(1, $radius - $inset), $orange);

    // Medical cross — thicker arms so it stays readable at 16px.
    $arm = max(2, (int) round($size * 0.14));
    $reach = (int) round($size * 0.22);
    $cx = (int) floor(($size - 1) / 2);
    $cy = (int) floor(($size - 1) / 2);

    // Vertical bar
    imagefilledrectangle($img, $cx - intdiv($arm, 2), $cy - $reach, $cx - intdiv($arm, 2) + $arm - 1, $cy + $reach, $white);
    // Horizontal bar
    imagefilledrectangle($img, $cx - $reach, $cy - intdiv($arm, 2), $cx + $reach, $cy - intdiv($arm, 2) + $arm - 1, $white);

    return $img;
}

function sehat_rounded_rect(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
{
    $radius = max(0, min($radius, intdiv($x2 - $x1, 2), intdiv($y2 - $y1, 2)));

    imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
    imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);

    imagefilledellipse($img, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
    imagefilledellipse($img, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
    imagefilledellipse($img, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    imagefilledellipse($img, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
}

function sehat_write_png(GdImage $img, string $path): void
{
    imagesavealpha($img, true);
    if (! imagepng($img, $path, 9)) {
        throw new RuntimeException('Failed writing '.$path);
    }
    imagedestroy($img);
    echo 'Wrote '.$path.PHP_EOL;
}

/**
 * Minimal ICO writer embedding one or more 32-bit PNG payloads (Vista+ style).
 *
 * @param  array<int, string>  $pngPaths
 */
function sehat_write_ico(array $pngPaths, string $icoPath): void
{
    $images = [];
    foreach ($pngPaths as $pngPath) {
        $data = file_get_contents($pngPath);
        if ($data === false) {
            throw new RuntimeException('Cannot read '.$pngPath);
        }
        $info = getimagesizefromstring($data);
        if (! $info) {
            throw new RuntimeException('Invalid PNG '.$pngPath);
        }
        $images[] = [
            'width' => $info[0] >= 256 ? 0 : $info[0],
            'height' => $info[1] >= 256 ? 0 : $info[1],
            'data' => $data,
        ];
    }

    $count = count($images);
    $offset = 6 + (16 * $count);
    $dir = '';
    $payload = '';

    foreach ($images as $image) {
        $size = strlen($image['data']);
        $dir .= pack('CCCCvvVV',
            $image['width'],
            $image['height'],
            0,
            0,
            1,
            32,
            $size,
            $offset
        );
        $payload .= $image['data'];
        $offset += $size;
    }

    $ico = pack('vvv', 0, 1, $count).$dir.$payload;
    if (file_put_contents($icoPath, $ico) === false) {
        throw new RuntimeException('Failed writing '.$icoPath);
    }
    echo 'Wrote '.$icoPath.PHP_EOL;
}

$targets = [
    ['size' => 16, 'path' => $outDir.DIRECTORY_SEPARATOR.'favicon-16.png', 'opaque' => false],
    ['size' => 32, 'path' => $outDir.DIRECTORY_SEPARATOR.'favicon-32.png', 'opaque' => false],
    ['size' => 64, 'path' => $outDir.DIRECTORY_SEPARATOR.'favicon-64.png', 'opaque' => false],
    ['size' => 180, 'path' => $outDir.DIRECTORY_SEPARATOR.'apple-touch-icon.png', 'opaque' => true],
];

foreach ($targets as $target) {
    sehat_write_png(sehat_draw_favicon($target['size'], $target['opaque']), $target['path']);
}

$icoSources = [
    $outDir.DIRECTORY_SEPARATOR.'favicon-16.png',
    $outDir.DIRECTORY_SEPARATOR.'favicon-32.png',
    $outDir.DIRECTORY_SEPARATOR.'favicon-64.png',
];

sehat_write_ico($icoSources, $outDir.DIRECTORY_SEPARATOR.'favicon.ico');
sehat_write_ico($icoSources, $publicDir.DIRECTORY_SEPARATOR.'favicon.ico');

echo "Done.\n";
