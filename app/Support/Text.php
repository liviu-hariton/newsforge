<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Translations as strings, for code that needs a string type: __() may
 * return an array when a key names a group, which is always a mistake here,
 * so the key itself comes back and the gap shows on the page.
 */
final class Text
{
    /** @param array<string, string|int> $replace */
    public static function t(string $key, array $replace = []): string
    {
        $text = __($key, array_map(strval(...), $replace));

        return is_string($text) ? $text : $key;
    }

    /** @param array<string, string|int> $replace */
    public static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice($key, $count, ['count' => (string) $count, ...array_map(strval(...), $replace)]);
    }
}
