<?php
declare(strict_types=1);
/**
 * Pure helpers (no database) so they can be unit tested from the command line.
 */

const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

/** Returns a cleaned display name or null if it is not acceptable. */
function clean_name(string $raw): ?string
{
    $name = trim((string) preg_replace('/\s+/u', ' ', $raw));
    $len = mb_strlen($name);
    if ($len < 1 || $len > 60) {
        return null;
    }
    if (preg_match('/[\x00-\x1F<>]/u', $name)) {
        return null;
    }
    return $name;
}

/**
 * Checks a file on disk is a real, reasonably sized JPEG/PNG/WebP.
 * We trust the file's bytes (finfo + getimagesize), never the browser's
 * Content-Type or the file extension.
 *
 * @return array{ok:bool,error:?string,mime:?string,width:int,height:int}
 */
function check_image_file(string $path, int $maxBytes, int $maxPixels = 40000000): array
{
    $fail = fn(string $m) => ['ok' => false, 'error' => $m, 'mime' => null, 'width' => 0, 'height' => 0];

    $size = @filesize($path);
    if ($size === false || $size === 0) {
        return $fail('The file is empty.');
    }
    if ($size > $maxBytes) {
        return $fail('The file is larger than ' . round($maxBytes / 1048576, 1) . ' MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($path);
    if (!in_array($mime, ALLOWED_MIME, true)) {
        return $fail('Only JPEG, PNG or WebP photos are accepted.');
    }
    $info = @getimagesize($path);
    if ($info === false) {
        return $fail('The file is not a readable image.');
    }
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > $maxPixels) {
        return $fail('The image dimensions are too large.');
    }
    return ['ok' => true, 'error' => null, 'mime' => $mime, 'width' => $w, 'height' => $h];
}

/**
 * Re-encodes the upload as a clean JPEG (max 1920px on the long side).
 * Re-encoding drops EXIF data (GPS location, camera, etc.) and destroys
 * anything hidden inside the file that is not pixels.
 *
 * @return array{width:int,height:int,bytes:int}|null
 */
function process_image(string $src, string $mime, string $dest, int $maxSide = 1920): ?array
{
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($src),
        'image/png'  => @imagecreatefrompng($src),
        'image/webp' => @imagecreatefromwebp($src),
        default      => false,
    };
    if (!$img) {
        return null;
    }

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $rot = match ($exif['Orientation'] ?? 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };
        if ($rot !== 0) {
            $rotated = imagerotate($img, $rot, 0);
            if ($rotated) {
                $img = $rotated;
            }
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1.0, $maxSide / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    // White canvas so transparent PNGs do not turn black in JPEG.
    $canvas = imagecreatetruecolor($nw, $nh);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
    imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

    if (!imagejpeg($canvas, $dest, 85)) {
        return null;
    }
    return ['width' => $nw, 'height' => $nh, 'bytes' => (int) filesize($dest)];
}
