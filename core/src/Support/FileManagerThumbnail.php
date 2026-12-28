<?php

namespace EvolutionCMS\Support;

/** Private, disposable previews for Files. The input image is never written to. */
final class FileManagerThumbnail
{
    private const MAX_BYTES = 32 * 1024 * 1024;
    private const MAX_PIXELS = 20000000;
    private const MAX_DIMENSION = 2048;

    public static function supports(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    /** The caller must authorize the source path before calling this method. */
    public static function get(string $source, string $cacheRoot, string $directory, int $width, int $height, int $quality, bool $create): ?string
    {
        if (!self::supports($source) || !function_exists('imagecreatefromstring') || $width <= 0 || $height <= 0
            || !preg_match('/\A\.?[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,63}\z/D', $directory)
            || preg_match('/\A(?:con|prn|aux|nul|(?:com|lpt)[0-9])(?:\.|\z)/i', $directory)
            || !is_file($source) || !is_readable($source)) {
            return null;
        }
        $width = min($width, self::MAX_DIMENSION);
        $height = min($height, self::MAX_DIMENSION);
        $quality = max(0, min(100, $quality));
        $size = @filesize($source);
        if ($size === false || $size <= 0 || $size > self::MAX_BYTES
            || (self::memoryLimitBytes() > 0 && memory_get_usage(true) + $size * 2 + 8 * 1024 * 1024 > self::memoryLimitBytes())) {
            return null;
        }

        // Read the input once, so the key identifies the same bytes that are decoded below.
        $data = @file_get_contents($source, false, null, 0, self::MAX_BYTES + 1);
        if ($data === false || strlen($data) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($data);
        if ($info === false || $info[0] <= 0 || $info[1] <= 0 || $info[0] * $info[1] > self::MAX_PIXELS
            || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            return null;
        }
        $directoryPath = self::cacheDirectory($cacheRoot, $directory, $create);
        if ($directoryPath === null) {
            return null;
        }
        $key = hash('sha256', $source . "\0" . hash('sha256', $data) . "\0" . $width . ':' . $height . ':' . $quality);
        $target = $directoryPath . '/' . $key . '.jpg';
        if (is_link($target)) {
            return null;
        }
        if (is_file($target)) {
            $cached = @file_get_contents($target, false, null, 0, self::MAX_BYTES + 1);
            $cachedInfo = $cached === false ? false : @getimagesizefromstring($cached);
            return $cachedInfo !== false && strlen($cached) <= self::MAX_BYTES && $cachedInfo[2] === IMAGETYPE_JPEG ? $cached : null;
        }
        if (!$create) {
            return null;
        }

        $orientation = $info[2] === IMAGETYPE_JPEG ? self::orientation($data) : 1;
        // The portrait/landscape limit applies to the displayed orientation.
        if ($orientation >= 5 && $orientation <= 8) {
            [$width, $height] = [$height, $width];
        }
        $ratio = min(1, $width / $info[0], $height / $info[1]);
        $w = max(1, (int) floor($info[0] * $ratio));
        $h = max(1, (int) floor($info[1] * $ratio));
        // Leave room for the decoder and avoid exhausting a worker on very large raster images.
        $limit = self::memoryLimitBytes();
        if ($limit > 0 && memory_get_usage(true) + strlen($data) + ($info[0] * $info[1] + $w * $h) * 8 + 8 * 1024 * 1024 > $limit) {
            return null;
        }
        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return null;
        }
        $preview = imagecreatetruecolor($w, $h);
        if ($preview === false) {
            return null;
        }
        // JPEG previews have a neutral background; the original retains its transparency and metadata.
        imagefill($preview, 0, 0, imagecolorallocate($preview, 255, 255, 255));
        if (!imagecopyresampled($preview, $image, 0, 0, 0, 0, $w, $h, $info[0], $info[1])) {
            return null;
        }
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($preview, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($preview, IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($angle !== 0) {
            $preview = imagerotate($preview, $angle, 0);
            if ($preview === false) {
                return null;
            }
        }
        $temp = @tempnam($directoryPath, '.preview-');
        if ($temp === false) {
            return null;
        }
        try {
            // tempnam may fall back to the system temp directory; never publish that path.
            if (realpath(dirname($temp)) !== realpath($directoryPath) || !@imagejpeg($preview, $temp, $quality)) {
                return null;
            }
            $result = @file_get_contents($temp);
            if ($result === false || $result === '' || is_link($target) || !@rename($temp, $target)) {
                return null;
            }
            return $result;
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    private static function cacheDirectory(string $root, string $directory, bool $create): ?string
    {
        // The configured name is a single component of a dedicated, non-public cache namespace.
        // Do not follow links in the generated directory, including at the cache root itself.
        if (is_link($root) || !is_dir($root) || ($root = realpath($root)) === false) {
            return null;
        }
        $current = str_replace('\\', '/', $root);
        foreach (['file-manager-thumbnails', $directory] as $part) {
            $current .= '/' . $part;
            if (is_link($current) || (!is_dir($current) && (!$create || (!@mkdir($current, 0700) && !is_dir($current))))) {
                return null;
            }
            if (is_link($current) || str_replace('\\', '/', (string) realpath($current)) !== $current) {
                return null;
            }
        }
        return $current;
    }

    private static function orientation(string $data): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        // Read metadata from the same bytes as the preview, not a possibly replaced file.
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            return 1;
        }
        try {
            if (fwrite($stream, $data) !== strlen($data)) {
                return 1;
            }
            rewind($stream);
            $exif = @exif_read_data($stream, 'IFD0');
            return (int) ($exif['Orientation'] ?? 1);
        } finally {
            fclose($stream);
        }
    }

    private static function memoryLimitBytes(): int
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '' || $limit === '-1') {
            return -1;
        }
        return (int) $limit * match (strtolower(substr($limit, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };
    }
}
