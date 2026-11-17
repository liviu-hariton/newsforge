<?php

declare(strict_types=1);

namespace App\Modules\Content\Body;

use App\Support\Romanian;

/**
 * The article body: a TipTap document limited to the blocks and marks
 * Newsforge renders. Anything else is dropped on save, so stored bodies are
 * always safe to render. Texts get comma-below ș ț; links keep only web,
 * mail and relative addresses; embeds only HTTPS addresses of known services.
 */
final class Document
{
    /** Blocks allowed at the top level, and inside lists, quotes and fact boxes. */
    public const array BLOCKS = ['paragraph', 'heading', 'bulletList', 'orderedList', 'listItem', 'blockquote', 'table', 'tableRow', 'tableHeader', 'tableCell', 'horizontalRule', 'hardBreak', 'text', 'nfImage', 'nfGallery', 'nfEmbed', 'nfPullquote', 'nfFactbox', 'nfPoll'];

    public const array MARKS = ['bold', 'italic', 'strike', 'link', 'superscript', 'subscript'];

    /** Services whose embeds load after the reader clicks (no third-party script before). */
    public const array EMBED_HOSTS = [
        'youtube' => ['youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com'],
        'vimeo' => ['vimeo.com', 'player.vimeo.com'],
        'x' => ['x.com', 'twitter.com'],
        'facebook' => ['www.facebook.com', 'facebook.com'],
        'instagram' => ['www.instagram.com', 'instagram.com'],
        'tiktok' => ['www.tiktok.com', 'tiktok.com'],
        'spotify' => ['open.spotify.com'],
        'soundcloud' => ['soundcloud.com'],
        'datawrapper' => ['datawrapper.dwcdn.net', 'www.datawrapper.de'],
        'flourish' => ['public.flourish.studio', 'flo.uri.sh'],
        'openstreetmap' => ['www.openstreetmap.org', 'openstreetmap.org'],
        'google-maps' => ['www.google.com', 'maps.google.com'],
    ];

    /**
     * @param  array<mixed>|null  $doc
     * @return array{type: string, content: list<array<string, mixed>>}
     */
    public static function normalise(?array $doc): array
    {
        $content = is_array($doc['content'] ?? null) ? $doc['content'] : [];

        return ['type' => 'doc', 'content' => self::nodes($content)];
    }

    /** @param array<mixed>|null $doc */
    public static function text(?array $doc): string
    {
        $parts = [];
        $walk = static function (array $nodes) use (&$walk, &$parts): void {
            foreach ($nodes as $node) {
                if (! is_array($node)) {
                    continue;
                }

                if (is_string($node['text'] ?? null)) {
                    $parts[] = $node['text'];
                }

                $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

                foreach (['text', 'caption', 'cite', 'title'] as $attribute) {
                    if (($node['type'] ?? '') !== 'text' && is_string($attrs[$attribute] ?? null)) {
                        $parts[] = ' '.$attrs[$attribute].' ';
                    }
                }

                if (is_array($node['content'] ?? null)) {
                    $walk($node['content']);
                    $parts[] = "\n";
                }
            }
        };
        $walk(is_array($doc['content'] ?? null) ? $doc['content'] : []);

        return trim((string) preg_replace('/[ \t]+/', ' ', implode('', $parts)));
    }

    public static function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /** Reading time at 220 words a minute, at least one minute. */
    public static function readMinutes(int $words): int
    {
        return max(1, (int) ceil($words / 220));
    }

    /**
     * Media ids used by images and galleries.
     *
     * @param  array<mixed>|null  $doc
     * @return list<int>
     */
    public static function mediaIds(?array $doc): array
    {
        $ids = [];
        $walk = static function (array $nodes) use (&$walk, &$ids): void {
            foreach ($nodes as $node) {
                if (! is_array($node)) {
                    continue;
                }

                $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

                if (($node['type'] ?? null) === 'nfImage' && is_int($attrs['mediaId'] ?? null)) {
                    $ids[] = $attrs['mediaId'];
                }

                if (($node['type'] ?? null) === 'nfGallery' && is_array($attrs['mediaIds'] ?? null)) {
                    foreach ($attrs['mediaIds'] as $id) {
                        if (is_int($id)) {
                            $ids[] = $id;
                        }
                    }
                }

                if (is_array($node['content'] ?? null)) {
                    $walk($node['content']);
                }
            }
        };
        $walk(is_array($doc['content'] ?? null) ? $doc['content'] : []);

        return array_values(array_unique($ids));
    }

    /** The service an embed address belongs to, or null when it is not allowed. */
    public static function embedProvider(string $url): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! is_string($parts['host'] ?? null)) {
            return null;
        }

        foreach (self::EMBED_HOSTS as $provider => $hosts) {
            if (in_array(strtolower($parts['host']), $hosts, true)) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $nodes
     * @return list<array<string, mixed>>
     */
    private static function nodes(array $nodes): array
    {
        $clean = [];

        foreach ($nodes as $node) {
            if (! is_array($node) || ! in_array($node['type'] ?? null, self::BLOCKS, true)) {
                continue;
            }

            $node = self::node($node);

            if ($node !== null) {
                $clean[] = $node;
            }
        }

        return $clean;
    }

    /**
     * @param  array<mixed>  $node
     * @return array<string, mixed>|null
     */
    private static function node(array $node): ?array
    {
        $type = is_string($node['type']) ? $node['type'] : '';
        $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];
        $out = ['type' => $type];

        if ($type === 'text') {
            $text = is_string($node['text'] ?? null) ? Romanian::commas($node['text']) : '';

            if ($text === '') {
                return null;
            }

            $out['text'] = $text;
            $marks = self::marks(is_array($node['marks'] ?? null) ? $node['marks'] : []);

            if ($marks !== []) {
                $out['marks'] = $marks;
            }

            return $out;
        }

        $clean = self::attributes($type, $attrs);

        if ($clean === null) {
            return null;
        }

        if ($clean !== []) {
            $out['attrs'] = $clean;
        }

        if (is_array($node['content'] ?? null)) {
            $out['content'] = self::nodes($node['content']);
        }

        return $out;
    }

    /**
     * @param  array<mixed>  $attrs
     * @return array<string, mixed>|null null drops the node
     */
    private static function attributes(string $type, array $attrs): ?array
    {
        $string = static fn (string $key, int $max = 2000): ?string => is_string($attrs[$key] ?? null) && trim($attrs[$key]) !== '' ? mb_substr(Romanian::commas(trim($attrs[$key])), 0, $max) : null;

        return match ($type) {
            'heading' => ['level' => min(4, max(2, is_numeric($attrs['level'] ?? null) ? (int) $attrs['level'] : 2))],
            'orderedList' => is_numeric($attrs['start'] ?? null) && (int) $attrs['start'] !== 1 ? ['start' => (int) $attrs['start']] : [],
            'tableCell', 'tableHeader' => array_filter(['colspan' => is_numeric($attrs['colspan'] ?? null) && (int) $attrs['colspan'] > 1 ? (int) $attrs['colspan'] : null, 'rowspan' => is_numeric($attrs['rowspan'] ?? null) && (int) $attrs['rowspan'] > 1 ? (int) $attrs['rowspan'] : null]),
            'nfImage' => is_numeric($attrs['mediaId'] ?? null) ? array_filter(['mediaId' => (int) $attrs['mediaId'], 'caption' => $string('caption'), 'ratio' => in_array($attrs['ratio'] ?? null, ['wide', 'card', 'square', 'portrait', 'original'], true) ? $attrs['ratio'] : null]) : null,
            'nfGallery' => self::gallery($attrs),
            'nfEmbed' => self::embed($string('url', 500), $string('title', 300)),
            'nfPullquote' => $string('text') === null ? null : array_filter(['text' => $string('text'), 'cite' => $string('cite', 200)]),
            'nfFactbox' => array_filter(['title' => $string('title', 200)]),
            'nfPoll' => is_numeric($attrs['pollId'] ?? null) && (int) $attrs['pollId'] > 0 ? ['pollId' => (int) $attrs['pollId']] : null,
            default => [],
        };
    }

    /**
     * @param  array<mixed>  $attrs
     * @return array<string, mixed>|null
     */
    private static function gallery(array $attrs): ?array
    {
        $ids = array_values(array_filter(array_map(static fn (mixed $id): ?int => is_numeric($id) ? (int) $id : null, is_array($attrs['mediaIds'] ?? null) ? $attrs['mediaIds'] : [])));

        return $ids === [] ? null : ['mediaIds' => array_slice($ids, 0, 60)];
    }

    /** @return array<string, mixed>|null */
    private static function embed(?string $url, ?string $title): ?array
    {
        $provider = $url === null ? null : self::embedProvider($url);

        return $provider === null ? null : array_filter(['url' => $url, 'provider' => $provider, 'title' => $title]);
    }

    /**
     * @param  array<mixed>  $marks
     * @return list<array<string, mixed>>
     */
    private static function marks(array $marks): array
    {
        $clean = [];

        foreach ($marks as $mark) {
            if (! is_array($mark) || ! in_array($mark['type'] ?? null, self::MARKS, true)) {
                continue;
            }

            if ($mark['type'] === 'link') {
                $href = is_array($mark['attrs'] ?? null) && is_string($mark['attrs']['href'] ?? null) ? trim($mark['attrs']['href']) : '';

                if (! preg_match('~^(https?://|mailto:|/(?!/)|#)~i', $href)) {
                    continue;
                }

                $clean[] = ['type' => 'link', 'attrs' => ['href' => $href]];

                continue;
            }

            $clean[] = ['type' => is_string($mark['type']) ? $mark['type'] : ''];
        }

        return $clean;
    }
}
