<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Modules\Content\Models\Article;

/** What "Listen to this story" reads: the headline, the standfirst and the text, in passages a provider accepts. */
final class Narration
{
    /** Stories longer than this (about 5,000 words) are not narrated: the cost grows with every character. */
    public const int MAX_CHARS = 30_000;

    public static function text(Article $article): string
    {
        $parts = [trim($article->headline), trim((string) $article->standfirst), trim((string) $article->body_text)];

        return implode("\n\n", array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    public static function hash(Article $article): string
    {
        return hash('sha256', self::text($article));
    }

    /**
     * The text in passages of at most $max characters, split between paragraphs, else between sentences, else words.
     *
     * @return list<string>
     */
    public static function passages(string $text, int $max): array
    {
        $max = max(1, $max);

        $passages = [];
        $current = '';

        foreach (self::pieces($text, $max) as $piece) {
            if ($current !== '' && mb_strlen($current) + 1 + mb_strlen($piece) > $max) {
                $passages[] = $current;
                $current = '';
            }

            $current = $current === '' ? $piece : $current."\n".$piece;
        }

        if ($current !== '') {
            $passages[] = $current;
        }

        return $passages;
    }

    /**
     * @param  int<1, max>  $max
     * @return list<string> paragraphs, with any longer than $max cut between sentences or words
     */
    private static function pieces(string $text, int $max): array
    {
        $pieces = [];

        foreach (preg_split('/\n+/u', $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) <= $max) {
                $pieces[] = $paragraph;

                continue;
            }

            $chunk = '';

            foreach (preg_split('/(?<=[.!?…])\s+|\s+(?=\S{'.$max.',})/u', $paragraph) ?: [] as $sentence) {
                foreach (mb_strlen($sentence) > $max ? mb_str_split($sentence, $max) : [$sentence] as $part) {
                    if ($chunk !== '' && mb_strlen($chunk) + 1 + mb_strlen($part) > $max) {
                        $pieces[] = $chunk;
                        $chunk = '';
                    }

                    $chunk = $chunk === '' ? $part : $chunk.' '.$part;
                }
            }

            if ($chunk !== '') {
                $pieces[] = $chunk;
            }
        }

        return $pieces;
    }
}
