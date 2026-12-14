<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

/**
 * How sure a headline test is: a two-proportion z-test on the click rates.
 * Below MIN_VIEWS per headline it says nothing.
 */
final class HeadlineStats
{
    public const int MIN_VIEWS = 100;

    /** The confidence (0 to 1) that the two click rates really differ; null while there are too few views. */
    public static function confidence(int $viewsA, int $clicksA, int $viewsB, int $clicksB): ?float
    {
        if ($viewsA < self::MIN_VIEWS || $viewsB < self::MIN_VIEWS) {
            return null;
        }

        $pooled = ($clicksA + $clicksB) / ($viewsA + $viewsB);
        $error = sqrt($pooled * (1 - $pooled) * (1 / $viewsA + 1 / $viewsB));

        if ($error <= 0.0) {
            return 0.0;
        }

        $z = abs($clicksA / $viewsA - $clicksB / $viewsB) / $error;

        return 1 - 2 * (1 - self::normal($z));
    }

    /** The standard normal distribution function (Abramowitz and Stegun 26.2.17, error under 7.5e-8). */
    private static function normal(float $z): float
    {
        $t = 1 / (1 + 0.2316419 * $z);
        $density = exp(-$z * $z / 2) / sqrt(2 * M_PI);
        $tail = $density * $t * (0.319381530 + $t * (-0.356563782 + $t * (1.781477937 + $t * (-1.821255978 + $t * 1.330274429))));

        return 1 - $tail;
    }
}
