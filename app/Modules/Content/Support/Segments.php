<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/**
 * A story body's translatable text, as numbered segments: every text run (formatting splits a paragraph into runs)
 * and the captions, quotes' sources and titles of blocks. Translated segments go back in the same places, so the
 * structure, links, images and embeds stay exactly as they were.
 */
final class Segments
{
    /** Block attributes that hold text readers see. */
    public const array ATTRIBUTES = ['text', 'caption', 'cite', 'title'];

    /**
     * @param  array<mixed>|null  $doc
     * @return array<string, string> id => text, in reading order
     */
    public static function extract(?array $doc): array
    {
        $segments = [];
        $counter = 0;
        self::walk(is_array($doc['content'] ?? null) ? $doc['content'] : [], static function (string $text) use (&$segments, &$counter): string {
            if (trim($text) !== '') {
                $segments['b'.++$counter] = $text;
            }

            return $text;
        });

        return $segments;
    }

    /**
     * The body with each segment replaced by its translation; a segment without one keeps its text.
     *
     * @param  array<mixed>|null  $doc
     * @param  array<string, string>  $translated  id => text
     * @return array<mixed>
     */
    public static function apply(?array $doc, array $translated): array
    {
        $counter = 0;
        $content = self::walk(is_array($doc['content'] ?? null) ? $doc['content'] : [], static function (string $text) use ($translated, &$counter): string {
            if (trim($text) === '') {
                return $text;
            }

            $id = 'b'.++$counter;

            if (! isset($translated[$id]) || trim($translated[$id]) === '') {
                return $text;
            }

            // Keep the run's own leading and trailing spaces: they separate it from the next run.
            preg_match('/^\s*/u', $text, $lead);
            preg_match('/\s*$/u', $text, $trail);

            return ($lead[0] ?? '').trim($translated[$id]).($trail[0] ?? '');
        });

        return ['type' => 'doc', 'content' => $content];
    }

    /**
     * @param  array<mixed>  $nodes
     * @param  callable(string): string  $visit
     * @return list<mixed>
     */
    private static function walk(array $nodes, callable $visit): array
    {
        $out = [];

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if (($node['type'] ?? null) === 'text' && is_string($node['text'] ?? null)) {
                $node['text'] = $visit($node['text']);
            } elseif (is_array($node['attrs'] ?? null)) {
                foreach (self::ATTRIBUTES as $attribute) {
                    if (is_string($node['attrs'][$attribute] ?? null)) {
                        $node['attrs'][$attribute] = $visit($node['attrs'][$attribute]);
                    }
                }
            }

            if (is_array($node['content'] ?? null)) {
                $node['content'] = self::walk($node['content'], $visit);
            }

            $out[] = $node;
        }

        return $out;
    }
}
