<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/** A story's key points as typed in the editor: one per line, blank lines dropped, at most five of 300 characters. */
final class KeyPointList
{
    public const int MAX = 5;

    /** @return list<string> */
    public static function parse(string $text): array
    {
        $points = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\s*(?:[-•*]|\d+[.)])\s*/u', '', $line));

            if ($line !== '') {
                $points[] = mb_substr($line, 0, 300);
            }
        }

        return array_slice($points, 0, self::MAX);
    }
}
