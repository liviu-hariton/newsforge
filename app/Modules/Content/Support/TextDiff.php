<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/**
 * What changed between two versions of a text, for the revision history.
 * Paragraphs are compared first, then the words inside paragraphs that
 * changed, so a long story compares quickly and an edit shows as the words
 * that moved, not a whole new paragraph.
 */
final class TextDiff
{
    /** Above this many words in a paragraph pair, it shows as removed and added whole. */
    private const int WORD_LIMIT = 1500;

    /**
     * @return list<list<array{0: 'eq'|'del'|'ins', 1: string}>> one list of pieces per paragraph
     */
    public static function paragraphs(string $old, string $new): array
    {
        $out = [];
        $removed = [];
        $added = [];

        foreach (self::lcs(self::split($old), self::split($new)) as [$op, $text]) {
            if ($op === 'eq') {
                $out = [...$out, ...self::pair($removed, $added), [['eq', $text]]];
                $removed = [];
                $added = [];
            } elseif ($op === 'del') {
                $removed[] = $text;
            } else {
                $added[] = $text;
            }
        }

        return [...$out, ...self::pair($removed, $added)];
    }

    /** Whether two texts differ (ignoring spacing at the ends). */
    public static function changed(?string $old, ?string $new): bool
    {
        return trim((string) $old) !== trim((string) $new);
    }

    /** @return list<array{0: 'eq'|'del'|'ins', 1: string}> */
    public static function words(string $old, string $new): array
    {
        $a = preg_split('/(\s+)/u', $old, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $b = preg_split('/(\s+)/u', $new, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($a) > self::WORD_LIMIT || count($b) > self::WORD_LIMIT) {
            return [['del', $old], ['ins', $new]];
        }

        // Merge neighbouring pieces of the same kind, so a changed phrase reads as one.
        /** @var list<array{0: 'eq'|'del'|'ins', 1: string}> $merged */
        $merged = [];
        $lastOp = null;
        $buffer = '';

        foreach (self::lcs($a, $b) as [$op, $text]) {
            if ($op !== $lastOp && $lastOp !== null) {
                $merged[] = [$lastOp, $buffer];
                $buffer = '';
            }

            $lastOp = $op;
            $buffer .= $text;
        }

        if ($lastOp !== null) {
            $merged[] = [$lastOp, $buffer];
        }

        return $merged;
    }

    /**
     * Removed and added paragraphs side by side are edits: their words are compared.
     *
     * @param  list<string>  $removed
     * @param  list<string>  $added
     * @return list<list<array{0: 'eq'|'del'|'ins', 1: string}>>
     */
    private static function pair(array $removed, array $added): array
    {
        $out = [];
        $count = max(count($removed), count($added));

        for ($i = 0; $i < $count; $i++) {
            $out[] = match (true) {
                isset($removed[$i], $added[$i]) => self::words($removed[$i], $added[$i]),
                isset($removed[$i]) => [['del', $removed[$i]]],
                default => [['ins', $added[$i] ?? '']],
            };
        }

        return $out;
    }

    /** @return list<string> */
    private static function split(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), explode("\n", $text)), static fn (string $p): bool => $p !== ''));
    }

    /**
     * Longest common subsequence of two token lists, as operations in order.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return list<array{0: 'eq'|'del'|'ins', 1: string}>
     */
    private static function lcs(array $a, array $b): array
    {
        $n = count($a);
        $m = count($b);
        $lengths = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lengths[$i][$j] = $a[$i] === $b[$j] ? $lengths[$i + 1][$j + 1] + 1 : max($lengths[$i + 1][$j], $lengths[$i][$j + 1]);
            }
        }

        $ops = [];
        $i = 0;
        $j = 0;

        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $ops[] = ['eq', $a[$i]];
                $i++;
                $j++;
            } elseif ($lengths[$i + 1][$j] >= $lengths[$i][$j + 1]) {
                $ops[] = ['del', $a[$i++]];
            } else {
                $ops[] = ['ins', $b[$j++]];
            }
        }

        while ($i < $n) {
            $ops[] = ['del', $a[$i++]];
        }

        while ($j < $m) {
            $ops[] = ['ins', $b[$j++]];
        }

        return $ops;
    }
}
