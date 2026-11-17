<?php

declare(strict_types=1);

namespace App\Modules\Search\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Marks the searched words in a headline or standfirst. Words are compared
 * without diacritics and by their start, so "pontoane" also marks
 * "pontoanele", as the stemmer found them.
 */
final class Highlighter
{
    public static function mark(string $text, string $query): HtmlString
    {
        $stems = [];

        foreach (preg_split('/[^\p{L}\p{N}]+/u', $query) ?: [] as $word) {
            $folded = self::fold($word);

            if (mb_strlen($folded) >= 3) {
                $stems[] = mb_substr($folded, 0, max(3, mb_strlen($folded) - 2));
            }
        }

        if ($stems === []) {
            return new HtmlString(e($text));
        }

        $out = '';

        foreach (preg_split('/([\p{L}\p{N}]+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $index => $piece) {
            $match = $index % 2 === 1 && array_any($stems, static fn (string $stem): bool => str_starts_with(self::fold($piece), $stem));
            $out .= $match ? '<mark>'.e($piece).'</mark>' : e($piece);
        }

        return new HtmlString($out);
    }

    private static function fold(string $word): string
    {
        return mb_strtolower(Str::ascii($word));
    }
}
