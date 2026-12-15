<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use Illuminate\Support\Str;

/** Cleaning an answer for the editor, and the plain proposals the demo provider answers with. */
final class Proposals
{
    /** Plain text: tags stripped, white space collapsed, trimmed. */
    public static function clean(mixed $value): string
    {
        return is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', strip_tags($value))) : '';
    }

    /** Plain text with its spacing kept (a quoted passage): tags stripped, line breaks made spaces, trimmed. */
    public static function exact(mixed $value): string
    {
        return is_string($value) ? trim(str_replace(["\r", "\n"], ' ', strip_tags($value))) : '';
    }

    /**
     * Strings only, cleaned, cut to $max characters on a word, no repeats, at most $count.
     *
     * @return list<string>
     */
    public static function strings(mixed $values, int $max, int $count): array
    {
        $clean = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $text = self::clean($value);

            if ($text !== '' && ! in_array($text, $clean, true)) {
                $clean[] = mb_strlen($text) > $max ? Str::limit($text, $max - 1, '…', preserveWords: true) : $text;
            }
        }

        return array_slice($clean, 0, $count);
    }

    /** @return list<string> the first sentences of a text, each cut to $max characters */
    public static function sentences(string $text, int $count, int $max): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', self::clean($text)) ?: [];

        return self::strings(array_slice($sentences, 0, $count), $max, $count);
    }

    public static function firstSentence(string $text, int $max): string
    {
        return self::sentences($text, 1, $max)[0] ?? '';
    }

    /**
     * The known tags a text mentions, longest first (the demo's tag proposals).
     *
     * @param  list<string>  $known
     * @return list<string>
     */
    public static function knownIn(array $known, string $text, int $count): array
    {
        $text = mb_strtolower($text);
        $found = array_values(array_filter($known, static fn (string $tag): bool => mb_strlen($tag) > 2 && str_contains($text, mb_strtolower($tag))));
        usort($found, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return array_slice($found, 0, $count);
    }

    /**
     * Double spaces in a text (the demo's copy-edit findings).
     *
     * @return list<array{quote: string, suggestion: string, reason: string}>
     */
    public static function doubleSpaces(string $text): array
    {
        preg_match_all('/\S+ {2,}\S+/u', $text, $matches);
        $issues = [];

        foreach (array_slice(array_unique($matches[0]), 0, 5) as $quote) {
            $issues[] = ['quote' => $quote, 'suggestion' => (string) preg_replace('/ {2,}/', ' ', $quote), 'reason' => (string) __('content.aids.double_space')];
        }

        return $issues;
    }
}
