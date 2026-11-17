<?php

declare(strict_types=1);

namespace App\Modules\Content\Body;

use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\MediaData;

/**
 * The body as Markdown, for the ".md" versions AI assistants read (PLAN ›
 * SEO & AI discoverability). Same facts as the HTML, without the layout; a
 * limit gives only the teaser.
 */
final readonly class Markdown
{
    public function __construct(private MediaLibrary $media) {}

    /** @param array<mixed>|null $doc */
    public function text(?array $doc, string $locale, ?int $limit = null): string
    {
        $blocks = Document::normalise($doc)['content'];

        if ($limit !== null) {
            $blocks = array_slice($blocks, 0, $limit);
        }

        $media = $this->media->many(Document::mediaIds(['content' => $blocks]), $locale);
        $out = [];

        foreach ($blocks as $block) {
            $out[] = $this->block($block, $media);
        }

        return trim(implode("\n\n", array_filter($out, static fn (string $s): bool => $s !== '')))."\n";
    }

    /**
     * @param  array<mixed>  $block
     * @param  array<int, MediaData>  $media
     */
    private function block(array $block, array $media, string $indent = ''): string
    {
        $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
        $children = is_array($block['content'] ?? null) ? $block['content'] : [];

        return match ($block['type'] ?? '') {
            'paragraph' => $indent.$this->inline($children),
            'heading' => str_repeat('#', is_int($attrs['level'] ?? null) ? $attrs['level'] : 2).' '.$this->inline($children),
            'blockquote', 'nfFactbox' => implode("\n", array_map(static fn (string $line): string => '> '.$line, explode("\n", trim((is_string($attrs['title'] ?? null) ? '**'.$attrs['title']."**\n\n" : '').implode("\n\n", array_map(fn (mixed $c): string => is_array($c) ? $this->block($c, $media) : '', $children)))))),
            'bulletList', 'orderedList' => implode("\n", array_map(fn (mixed $item, int $i): string => is_array($item) ? $indent.(($block['type'] ?? '') === 'orderedList' ? ($i + 1).'. ' : '- ').ltrim($this->block(['type' => 'paragraph', 'content' => $this->flatten($item)], $media)) : '', $children, array_keys($children))),
            'horizontalRule' => '---',
            'nfPullquote' => '> '.(is_string($attrs['text'] ?? null) ? $attrs['text'] : '').(is_string($attrs['cite'] ?? null) ? "\n> — ".$attrs['cite'] : ''),
            'nfImage' => $this->image($media[is_int($attrs['mediaId'] ?? null) ? $attrs['mediaId'] : 0] ?? null, is_string($attrs['caption'] ?? null) ? $attrs['caption'] : null),
            'nfGallery' => implode("\n", array_map(fn (mixed $id): string => $this->image($media[is_int($id) ? $id : 0] ?? null, null), is_array($attrs['mediaIds'] ?? null) ? $attrs['mediaIds'] : [])),
            'nfEmbed' => is_string($attrs['url'] ?? null) ? '['.(is_string($attrs['title'] ?? null) ? $attrs['title'] : $attrs['url']).']('.$attrs['url'].')' : '',
            'table' => $this->table($children),
            default => '',
        };
    }

    /**
     * A list item's paragraphs as one inline run.
     *
     * @param  array<mixed>  $item
     * @return list<array<mixed>>
     */
    private function flatten(array $item): array
    {
        $runs = [];

        foreach (is_array($item['content'] ?? null) ? $item['content'] : [] as $child) {
            if (is_array($child) && is_array($child['content'] ?? null)) {
                foreach ($child['content'] as $run) {
                    if (is_array($run)) {
                        $runs[] = $run;
                    }
                }
            }
        }

        return $runs;
    }

    /** @param array<mixed> $runs */
    private function inline(array $runs): string
    {
        $text = '';

        foreach ($runs as $run) {
            if (! is_array($run)) {
                continue;
            }

            if (($run['type'] ?? '') === 'hardBreak') {
                $text .= "  \n";

                continue;
            }

            $piece = is_string($run['text'] ?? null) ? $run['text'] : '';

            foreach (is_array($run['marks'] ?? null) ? $run['marks'] : [] as $mark) {
                $type = is_array($mark) ? ($mark['type'] ?? '') : '';
                $href = is_array($mark) && is_array($mark['attrs'] ?? null) && is_string($mark['attrs']['href'] ?? null) ? $mark['attrs']['href'] : null;
                $piece = match ($type) {
                    'bold' => '**'.$piece.'**',
                    'italic' => '*'.$piece.'*',
                    'strike' => '~~'.$piece.'~~',
                    'link' => $href === null ? $piece : '['.$piece.']('.$href.')',
                    default => $piece,
                };
            }

            $text .= $piece;
        }

        return $text;
    }

    private function image(?MediaData $media, ?string $caption): string
    {
        $url = $media?->fallbacks['wide'] ?? null;

        if (! $media instanceof MediaData || $url === null) {
            return '';
        }

        $alt = $media->alt ?? '';
        $note = trim(($caption ?? $media->caption ?? '').($media->credit ? ' ('.$media->credit.')' : ''));

        return '!['.$alt.']('.$url.')'.($note !== '' ? "\n*".$note.'*' : '');
    }

    /** @param array<mixed> $rows */
    private function table(array $rows): string
    {
        $lines = [];

        foreach ($rows as $index => $row) {
            $cells = [];

            foreach (is_array($row) && is_array($row['content'] ?? null) ? $row['content'] : [] as $cell) {
                $cells[] = is_array($cell) ? str_replace('|', '\|', $this->inline($this->flatten($cell))) : '';
            }

            $lines[] = '| '.implode(' | ', $cells).' |';

            if ($index === 0) {
                $lines[] = '|'.str_repeat(' --- |', max(1, count($cells)));
            }
        }

        return implode("\n", $lines);
    }
}
