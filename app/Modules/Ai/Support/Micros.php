<?php

declare(strict_types=1);

namespace App\Modules\Ai\Support;

/**
 * AI costs are counted in millionths of the currency: one call costs a fraction of a cent, which minor units cannot
 * hold. Prices and budgets are typed and shown in the currency itself.
 */
final class Micros
{
    public const int UNIT = 1_000_000;

    /** "0.15" or "0,15" (as typed) to millionths; null when empty or not a number. */
    public static function parse(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $text = str_replace([' ', ','], ['', '.'], trim((string) $value));

        return is_numeric($text) && (float) $text >= 0 ? (int) round((float) $text * self::UNIT) : null;
    }

    /** For a form field: "0.15", with as many decimals as it needs (up to six). */
    public static function input(?int $micros): string
    {
        if ($micros === null) {
            return '';
        }

        $text = rtrim(rtrim(number_format($micros / self::UNIT, 6, '.', ''), '0'), '.');

        return str_contains($text, '.') && strlen(explode('.', $text)[1]) < 2 ? $text.'0' : $text;
    }

    /** "0,0123 USD" in Romanian, "USD 0.0123" in English: two decimals from one unit up, four below. */
    public static function format(?int $micros, string $currency, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $amount = ($micros ?? 0) / self::UNIT;
        $decimals = $amount >= 1 || $amount === 0.0 ? 2 : 4;

        return $locale === 'ro'
            ? number_format($amount, $decimals, ',', '.').' '.$currency
            : $currency.' '.number_format($amount, $decimals, '.', ',');
    }
}
