<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Support;

/**
 * What a photo says about itself, to help verify it: the camera, when it
 * was taken, whether it carries a location. Read from EXIF on JPEGs; the
 * coordinates themselves are not copied out of the private original.
 *
 * @phpstan-type Facts array<string, string|bool>
 */
final class FileFacts
{
    /** @return array<string, string|bool> */
    public static function read(string $path, string $mime): array
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return [];
        }

        $exif = @exif_read_data($path);

        if (! is_array($exif)) {
            return [];
        }

        $facts = [];
        $camera = trim(self::string($exif['Make'] ?? null).' '.self::string($exif['Model'] ?? null));

        if ($camera !== '') {
            $facts['camera'] = mb_substr($camera, 0, 80);
        }

        $taken = self::string($exif['DateTimeOriginal'] ?? $exif['DateTime'] ?? null);

        if ($taken !== '') {
            $facts['taken'] = mb_substr($taken, 0, 25);
        }

        $software = self::string($exif['Software'] ?? null);

        if ($software !== '') {
            $facts['software'] = mb_substr($software, 0, 80);
        }

        $facts['location'] = isset($exif['GPSLatitude'], $exif['GPSLongitude']);

        return $facts;
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? trim((string) preg_replace('/[^\P{C}]+/u', '', $value)) : '';
    }
}
