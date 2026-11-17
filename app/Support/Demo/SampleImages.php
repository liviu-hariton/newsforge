<?php

declare(strict_types=1);

namespace App\Support\Demo;

use Closure;
use GdImage;

/**
 * Invented pictures for the demo newsroom, drawn with GD: the same picture
 * for the same scene and seed, no photo of a real person or place. Each
 * scene is a flat illustration in the newsroom's palette, enough for the
 * fronts, cards and article pages to look like a working site.
 */
final class SampleImages
{
    public const array SCENES = ['delta', 'town', 'harbour', 'field', 'stadium', 'meeting'];

    private const int WIDTH = 1800;

    private const int HEIGHT = 1200;

    /** A landscape picture (3:2), JPEG bytes. */
    public static function scene(string $scene, int $seed): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $rand = self::random($seed);
        $warm = $seed % 3;

        match ($scene) {
            'town' => self::town($image, $rand, $warm),
            'harbour' => self::harbour($image, $rand, $warm),
            'field' => self::field($image, $rand, $warm),
            'stadium' => self::stadium($image, $rand),
            'meeting' => self::meeting($image, $rand),
            default => self::delta($image, $rand, $warm),
        };

        return self::jpeg($image);
    }

    /** A head-and-shoulders silhouette for an author photo (square), JPEG bytes. */
    public static function portrait(int $seed): string
    {
        $image = imagecreatetruecolor(800, 800);
        $backgrounds = [[13, 107, 101], [31, 85, 144], [160, 67, 6], [85, 72, 140], [60, 98, 70]];
        [$r, $g, $b] = $backgrounds[$seed % count($backgrounds)];
        self::gradient($image, [$r, $g, $b], [(int) ($r * 0.6), (int) ($g * 0.6), (int) ($b * 0.6)], 0, 800);
        $skin = [[238, 205, 180], [214, 170, 135], [176, 128, 96], [120, 86, 62]][$seed % 4];
        $cloth = self::color($image, [235, 232, 226][$seed % 3], 236 - ($seed * 17) % 60, 230 - ($seed * 23) % 80);
        imagefilledellipse($image, 400, 900, 640, 520, $cloth);
        imagefilledellipse($image, 400, 360, 300, 360, self::color($image, ...$skin));
        $hair = self::color($image, ...[[40, 30, 25], [90, 60, 35], [150, 120, 80], [70, 70, 75]][($seed + 1) % 4]);
        imagefilledarc($image, 400, 320, 320, 300, 180, 360, $hair, IMG_ARC_PIE);

        return self::jpeg($image);
    }

    /** @param Closure(int, int): int $rand */
    private static function delta(GdImage $image, Closure $rand, int $warm): void
    {
        $horizon = 620 + $rand(-40, 40);
        self::gradient($image, [[24, 92, 112], [196, 120, 70], [70, 110, 160]][$warm], [[150, 200, 205], [250, 205, 140], [190, 215, 230]][$warm], 0, $horizon);
        imagefilledellipse($image, $rand(1100, 1500), $rand(250, 420), 260, 260, self::color($image, 248, 214, 140));
        self::gradient($image, [40, 96, 110], [14, 52, 66], $horizon, self::HEIGHT);

        // Reflections, a far bank, reeds in the foreground.
        for ($i = 0; $i < 40; $i++) {
            $y = $rand($horizon + 20, self::HEIGHT - 40);
            imageline($image, $rand(0, 1700), $y, $rand(0, 1800), $y, self::color($image, 120, 170, 180));
        }

        imagefilledrectangle($image, 0, $horizon - 30, self::WIDTH, $horizon, self::color($image, 46, 82, 60));

        for ($x = 0; $x < self::WIDTH; $x += $rand(6, 14)) {
            $height = $rand(140, 380);
            imagesetthickness($image, $rand(2, 4));
            imageline($image, $x, self::HEIGHT, $x + $rand(-30, 30), self::HEIGHT - $height, self::color($image, 70 + $rand(0, 40), 90 + $rand(0, 30), 40));
        }

        imagesetthickness($image, 1);
        // A wooden house on stilts.
        $x = $rand(300, 900);
        imagefilledrectangle($image, $x, $horizon - 160, $x + 260, $horizon - 40, self::color($image, 120, 80, 52));
        imagefilledpolygon($image, [$x - 20, $horizon - 160, $x + 130, $horizon - 250, $x + 280, $horizon - 160], self::color($image, 90, 50, 40));

        foreach ([20, 120, 220] as $stilt) {
            imagefilledrectangle($image, $x + $stilt, $horizon - 40, $x + $stilt + 14, $horizon + 30, self::color($image, 80, 60, 40));
        }
    }

    /** @param Closure(int, int): int $rand */
    private static function town(GdImage $image, Closure $rand, int $warm): void
    {
        self::gradient($image, [[120, 170, 200], [230, 170, 120], [150, 165, 185]][$warm], [[220, 232, 238], [250, 220, 180], [215, 220, 228]][$warm], 0, 800);
        imagefilledrectangle($image, 0, 800, self::WIDTH, self::HEIGHT, self::color($image, 90, 92, 96));

        for ($x = -40; $x < self::WIDTH;) {
            $width = $rand(160, 300);
            $top = $rand(260, 560);
            $tone = [[232, 220, 200], [210, 180, 150], [190, 200, 210], [236, 200, 160], [200, 150, 130]][$rand(0, 4)];
            imagefilledrectangle($image, $x, $top, $x + $width, 820, self::color($image, ...$tone));
            imagefilledpolygon($image, [$x - 10, $top, $x + (int) ($width / 2), $top - $rand(60, 120), $x + $width + 10, $top], self::color($image, 150, 70, 50));
            $window = self::color($image, 70, 90, 110);

            for ($wy = $top + 40; $wy < 760; $wy += 90) {
                for ($wx = $x + 24; $wx < $x + $width - 40; $wx += 70) {
                    imagefilledrectangle($image, $wx, $wy, $wx + 34, $wy + 50, $window);
                }
            }

            $x += $width + $rand(4, 20);
        }

        imagefilledrectangle($image, 0, 960, self::WIDTH, 980, self::color($image, 230, 230, 225));
    }

    /** @param Closure(int, int): int $rand */
    private static function harbour(GdImage $image, Closure $rand, int $warm): void
    {
        self::gradient($image, [[90, 140, 180], [220, 150, 110], [130, 150, 170]][$warm], [[200, 220, 235], [245, 210, 170], [205, 212, 222]][$warm], 0, 700);
        self::gradient($image, [50, 100, 130], [20, 60, 84], 700, self::HEIGHT);
        imagefilledrectangle($image, 0, 640, self::WIDTH, 700, self::color($image, 120, 120, 118));

        foreach ([200, 700, 1250] as $base) {
            $x = $base + $rand(-60, 60);
            imagefilledpolygon($image, [$x, 760, $x + 380, 760, $x + 330, 860, $x + 50, 860], self::color($image, ...[[200, 60, 50], [240, 240, 235], [40, 80, 140]][$rand(0, 2)]));
            imagefilledrectangle($image, $x + 120, 660, $x + 250, 760, self::color($image, 240, 238, 230));
            imagesetthickness($image, 6);
            imageline($image, $x + 190, 660, $x + 190, 470, self::color($image, 60, 60, 60));
            imagesetthickness($image, 1);
        }

        // Cranes on the quay.
        $crane = self::color($image, 230, 160, 40);
        imagefilledrectangle($image, 1500, 300, 1530, 640, $crane);
        imagefilledrectangle($image, 1300, 300, 1760, 330, $crane);
    }

    /** @param Closure(int, int): int $rand */
    private static function field(GdImage $image, Closure $rand, int $warm): void
    {
        $horizon = 520 + $rand(-30, 30);
        self::gradient($image, [[100, 160, 210], [210, 150, 100], [140, 170, 200]][$warm], [[210, 230, 240], [250, 215, 170], [220, 228, 236]][$warm], 0, $horizon);
        $tones = [[120, 160, 70], [200, 180, 80], [90, 130, 60], [170, 150, 70]];

        for ($band = 0; $band < 6; $band++) {
            $top = $horizon + (int) (($band ** 1.6) * 28);
            $bottom = $horizon + (int) ((($band + 1) ** 1.6) * 28) + 2;
            imagefilledrectangle($image, 0, $top, self::WIDTH, min(self::HEIGHT, $bottom), self::color($image, ...$tones[($band + $rand(0, 3)) % 4]));
        }

        imagefilledrectangle($image, 0, $horizon + 400, self::WIDTH, self::HEIGHT, self::color($image, ...$tones[$rand(0, 3)]));

        for ($row = 0; $row < 18; $row++) {
            imageline($image, 900, $horizon + 380, $row * 110 - 100, self::HEIGHT, self::color($image, 80, 110, 50));
        }
    }

    /** @param Closure(int, int): int $rand */
    private static function stadium(GdImage $image, Closure $rand): void
    {
        self::gradient($image, [30, 40, 70], [80, 100, 140], 0, 400);
        imagefilledrectangle($image, 0, 300, self::WIDTH, 560, self::color($image, 120, 40, 40));

        for ($i = 0; $i < 900; $i++) {
            imagefilledellipse($image, $rand(0, self::WIDTH), $rand(310, 550), 10, 12, self::color($image, ...[[240, 240, 240], [220, 60, 50], [40, 80, 160], [250, 210, 60]][$rand(0, 3)]));
        }

        for ($stripe = 0; $stripe < 10; $stripe++) {
            imagefilledrectangle($image, 0, 560 + $stripe * 64, self::WIDTH, 624 + $stripe * 64, self::color($image, ...($stripe % 2 === 0 ? [50, 140, 70] : [60, 155, 80])));
        }

        $line = self::color($image, 240, 245, 240);
        imagesetthickness($image, 6);
        imageline($image, 0, 700, self::WIDTH, 700, $line);
        imageellipse($image, 900, 940, 520, 240, $line);
        imagesetthickness($image, 1);
    }

    /** @param Closure(int, int): int $rand */
    private static function meeting(GdImage $image, Closure $rand): void
    {
        self::gradient($image, [232, 226, 214], [205, 196, 182], 0, 760);
        imagefilledrectangle($image, 0, 760, self::WIDTH, self::HEIGHT, self::color($image, 120, 84, 60));
        imagefilledrectangle($image, 600, 120, 1200, 420, self::color($image, 30, 70, 110));
        imagefilledrectangle($image, 300, 640, 1500, 720, self::color($image, 150, 100, 66));

        foreach ([380, 620, 860, 1100, 1340] as $x) {
            $x += $rand(-20, 20);
            imagefilledellipse($image, $x, 540, 110, 130, self::color($image, ...[[214, 170, 135], [238, 205, 180], [176, 128, 96]][$rand(0, 2)]));
            imagefilledellipse($image, $x, 700, 220, 220, self::color($image, ...[[50, 60, 80], [90, 40, 40], [40, 80, 70], [70, 70, 75]][$rand(0, 3)]));
        }

        imagefilledrectangle($image, 300, 700, 1500, 760, self::color($image, 150, 100, 66));
    }

    /**
     * @param  array{int, int, int}  $from
     * @param  array{int, int, int}  $to
     */
    private static function gradient(GdImage $image, array $from, array $to, int $top, int $bottom): void
    {
        $height = max(1, $bottom - $top);
        $width = imagesx($image);

        for ($y = $top; $y < $bottom; $y++) {
            $t = ($y - $top) / $height;
            imageline($image, 0, $y, $width, $y, self::color(
                $image,
                (int) ($from[0] + ($to[0] - $from[0]) * $t),
                (int) ($from[1] + ($to[1] - $from[1]) * $t),
                (int) ($from[2] + ($to[2] - $from[2]) * $t),
            ));
        }
    }

    private static function color(GdImage $image, int $red, int $green, int $blue): int
    {
        return (int) imagecolorallocate($image, max(0, min(255, $red)), max(0, min(255, $green)), max(0, min(255, $blue)));
    }

    /** A small linear congruential generator: the same sequence for the same seed. */
    private static function random(int $seed): Closure
    {
        $state = $seed * 7919 + 17;

        return static function (int $min, int $max) use (&$state): int {
            $state = ($state * 1103515245 + 12345) % 2147483648;

            return $min + $state % ($max - $min + 1);
        };
    }

    private static function jpeg(GdImage $image): string
    {
        ob_start();
        imagejpeg($image, null, 84);

        return (string) ob_get_clean();
    }
}
