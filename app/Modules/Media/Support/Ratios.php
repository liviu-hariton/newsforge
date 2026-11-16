<?php

declare(strict_types=1);

namespace App\Modules\Media\Support;

/**
 * The crops every image gets (_docs/design › Images): 16:9 for lead and hero,
 * 3:2 for cards, 1:1 for avatars, 4:5 for portrait galleries. Each in a few
 * widths, as AVIF and WebP. A width wider than the original is skipped.
 */
final class Ratios
{
    public const array RATIOS = [
        'wide' => [16, 9, [640, 1024, 1600]],
        'card' => [3, 2, [480, 800]],
        'square' => [1, 1, [160, 400]],
        'portrait' => [4, 5, [640, 1080]],
    ];

    public const array FORMATS = ['avif', 'webp'];

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::RATIOS);
    }

    public static function exists(string $ratio): bool
    {
        return isset(self::RATIOS[$ratio]);
    }

    /** Height for a width in a ratio. */
    public static function height(string $ratio, int $width): int
    {
        [$w, $h] = self::RATIOS[$ratio] ?? [16, 9];

        return (int) round($width * $h / $w);
    }

    /**
     * The widths made for an image of the given original width.
     *
     * @return list<int>
     */
    public static function widths(string $ratio, ?int $originalWidth): array
    {
        $widths = self::RATIOS[$ratio][2] ?? [];
        $fitting = array_values(array_filter($widths, static fn (int $w): bool => $originalWidth === null || $w <= $originalWidth));

        return $fitting === [] ? [$widths[0] ?? 160] : $fitting;
    }

    public static function conversion(string $ratio, int $width, string $format): string
    {
        return $ratio.'-'.$width.'-'.$format;
    }
}
