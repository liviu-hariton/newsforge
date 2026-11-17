<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/** Dates as readers read them, on the newsroom's clock and in their language: "21 noiembrie 2026". */
final class Dates
{
    public static function long(?CarbonImmutable $at, string $locale): string
    {
        if (! $at instanceof CarbonImmutable) {
            return '';
        }

        $local = $at->timezone(config()->string('app.timezone'))->locale($locale);

        return $local instanceof CarbonImmutable ? $local->translatedFormat('j F Y') : $at->format('Y-m-d');
    }
}
