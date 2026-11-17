<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Romanian is written with comma-below ș ț (U+0218–U+021B). Text pasted from
 * old systems often carries the cedilla forms ş ţ; they are converted on save
 * in headlines, bodies, slugs, alt texts and IPTC fields (_docs/design ›
 * Romanian).
 */
final class Romanian
{
    private const array CEDILLA = ['ş' => 'ș', 'Ş' => 'Ș', 'ţ' => 'ț', 'Ţ' => 'Ț'];

    public static function commas(string $text): string
    {
        return strtr($text, self::CEDILLA);
    }

    public static function commasOrNull(?string $text): ?string
    {
        return $text === null ? null : self::commas($text);
    }
}
