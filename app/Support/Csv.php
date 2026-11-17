<?php

declare(strict_types=1);

namespace App\Support;

/**
 * CSV rows that spreadsheets open as text, never as formulas: a cell that
 * starts with = + - @ or a tab or carriage return gets a leading apostrophe
 * (OWASP, CSV injection). Plain numbers, negative ones too, stay numbers.
 */
final class Csv
{
    /**
     * @param  resource  $handle  an open stream
     * @param  array<array-key, mixed>  $cells
     */
    public static function row(mixed $handle, array $cells): void
    {
        if (! is_resource($handle)) {
            return;
        }

        fputcsv($handle, array_map(self::cell(...), array_values($cells)), escape: '\\');
    }

    public static function cell(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        if ($text === '' || is_numeric($text)) {
            return $text;
        }

        return in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }
}
