<?php

declare(strict_types=1);

namespace App\Modules\Content\Body;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Turns another system's HTML (an imported story) into a body document. It
 * understands ordinary HTML plus three markers an importer sets once it has
 * stored the media: <img data-nf-media="12">, <div data-nf-gallery="12,13">
 * and <figure data-nf-embed="https://…">. Everything else (scripts, styles,
 * forms, unknown attributes, images not stored) is left out; the result still
 * goes through Document::normalise when saved.
 */
final class HtmlImport
{
    private const array MARK_TAGS = ['strong' => 'bold', 'b' => 'bold', 'em' => 'italic', 'i' => 'italic', 's' => 'strike', 'del' => 'strike', 'strike' => 'strike', 'sup' => 'superscript', 'sub' => 'subscript'];

    private const array SKIP = ['script', 'style', 'noscript', 'template', 'form', 'input', 'button', 'select', 'textarea', 'object', 'embed', 'svg', 'math', 'canvas', 'audio', 'video', 'source', 'track', 'map', 'area', 'head', 'title', 'meta', 'link'];

    private const array CONTAINERS = ['p', 'div', 'section', 'article', 'main', 'header', 'footer', 'aside', 'nav', 'center', 'address', 'details', 'summary', 'dl', 'dt', 'dd', 'body', 'html'];

    /** @return array{type: string, content: list<array<string, mixed>>} */
    public static function document(string $html): array
    {
        $dom = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
        $body = $dom->body;

        if (! $body instanceof Element) {
            return Document::normalise(null);
        }

        $out = [];
        $inline = [];
        self::flow($body, $out, $inline, []);
        self::flush($out, $inline);

        return Document::normalise(['type' => 'doc', 'content' => $out]);
    }

    /**
     * Walks a node's children: text and inline elements gather in $inline,
     * a block element closes the paragraph gathered so far and adds itself.
     *
     * @param  list<array<string, mixed>>  $out
     * @param  list<array<string, mixed>>  $inline
     * @param  list<array<string, mixed>>  $marks
     */
    private static function flow(Node $parent, array &$out, array &$inline, array $marks): void
    {
        foreach ($parent->childNodes as $node) {
            if ($node instanceof Text) {
                $text = (string) preg_replace('/\s+/u', ' ', $node->data);

                if ($text !== '') {
                    $inline[] = array_filter(['type' => 'text', 'text' => $text, 'marks' => $marks]);
                }

                continue;
            }

            if (! $node instanceof Element) {
                continue;
            }

            $tag = strtolower($node->localName);

            if (in_array($tag, self::SKIP, true)) {
                continue;
            }

            if (isset(self::MARK_TAGS[$tag])) {
                self::flow($node, $out, $inline, [...$marks, ['type' => self::MARK_TAGS[$tag]]]);

                continue;
            }

            if ($tag === 'a') {
                $href = trim($node->getAttribute('href') ?? '');
                self::flow($node, $out, $inline, $href !== '' ? [...$marks, ['type' => 'link', 'attrs' => ['href' => $href]]] : $marks);

                continue;
            }

            if ($tag === 'br') {
                $inline[] = ['type' => 'hardBreak'];

                continue;
            }

            $block = self::block($node, $tag);

            if ($block === false) {
                // An inline element without meaning here (span, u, code, abbr…): its text stays.
                self::flow($node, $out, $inline, $marks);

                continue;
            }

            self::flush($out, $inline);

            if ($block === null) {
                // A container: its children are blocks or paragraphs of their own.
                self::flow($node, $out, $inline, []);
                self::flush($out, $inline);

                continue;
            }

            foreach ($block as $one) {
                $out[] = $one;
            }
        }
    }

    /**
     * @return list<array<string, mixed>>|null|false the blocks for the element; null for a container; false for an inline element
     */
    private static function block(Element $node, string $tag): array|null|false
    {
        return match (true) {
            $node->hasAttribute('data-nf-gallery') => self::gallery($node),
            in_array($tag, self::CONTAINERS, true) => null,
            (bool) preg_match('/^h[1-6]$/', $tag) => self::heading($node, (int) substr($tag, 1)),
            $tag === 'ul', $tag === 'ol' => self::listOf($node, $tag),
            $tag === 'blockquote' => self::wrapped('blockquote', $node),
            $tag === 'hr' => [['type' => 'horizontalRule']],
            $tag === 'pre' => self::preformatted($node),
            $tag === 'table' => self::table($node),
            $tag === 'figure' => self::figure($node),
            $tag === 'img' => self::image($node, null),
            $tag === 'iframe' => self::embed(trim($node->getAttribute('src') ?? ''), $node->getAttribute('title')),
            $tag === 'li', $tag === 'tr', $tag === 'td', $tag === 'th', $tag === 'thead', $tag === 'tbody', $tag === 'tfoot', $tag === 'figcaption', $tag === 'caption' => null,
            default => false,
        };
    }

    /** @return list<array<string, mixed>> */
    private static function heading(Element $node, int $level): array
    {
        $content = self::inlineOf($node);

        return $content === [] ? [] : [['type' => 'heading', 'attrs' => ['level' => min(4, max(2, $level))], 'content' => $content]];
    }

    /** @return list<array<string, mixed>> */
    private static function listOf(Element $node, string $tag): array
    {
        $items = [];

        foreach ($node->children as $child) {
            if (strtolower($child->localName) !== 'li') {
                continue;
            }

            $content = self::blocksOf($child);

            if ($content !== []) {
                $items[] = ['type' => 'listItem', 'content' => $content];
            }
        }

        if ($items === []) {
            return [];
        }

        $start = $tag === 'ol' && is_numeric($node->getAttribute('start')) ? (int) $node->getAttribute('start') : 1;

        return [array_filter(['type' => $tag === 'ol' ? 'orderedList' : 'bulletList', 'attrs' => $start !== 1 ? ['start' => $start] : null, 'content' => $items])];
    }

    /** @return list<array<string, mixed>> */
    private static function wrapped(string $type, Element $node): array
    {
        $content = self::blocksOf($node);

        return $content === [] ? [] : [['type' => $type, 'content' => $content]];
    }

    /** @return list<array<string, mixed>> */
    private static function preformatted(Element $node): array
    {
        $lines = preg_split('/\R/u', rtrim((string) $node->textContent)) ?: [];
        $content = [];

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $content[] = ['type' => 'hardBreak'];
            }

            if ($line !== '') {
                $content[] = ['type' => 'text', 'text' => $line];
            }
        }

        return $content === [] ? [] : [['type' => 'paragraph', 'content' => $content]];
    }

    /** @return list<array<string, mixed>> */
    private static function table(Element $node): array
    {
        $rows = [];

        foreach ($node->querySelectorAll('tr') as $tr) {
            $cells = [];

            foreach ($tr->children as $cell) {
                $tag = strtolower($cell->localName);

                if ($tag !== 'td' && $tag !== 'th') {
                    continue;
                }

                $attrs = array_filter([
                    'colspan' => is_numeric($cell->getAttribute('colspan')) && (int) $cell->getAttribute('colspan') > 1 ? (int) $cell->getAttribute('colspan') : null,
                    'rowspan' => is_numeric($cell->getAttribute('rowspan')) && (int) $cell->getAttribute('rowspan') > 1 ? (int) $cell->getAttribute('rowspan') : null,
                ]);
                $content = self::blocksOf($cell);
                $cells[] = array_filter(['type' => $tag === 'th' ? 'tableHeader' : 'tableCell', 'attrs' => $attrs ?: null, 'content' => $content === [] ? [['type' => 'paragraph']] : $content]);
            }

            if ($cells !== []) {
                $rows[] = ['type' => 'tableRow', 'content' => $cells];
            }
        }

        return $rows === [] ? [] : [['type' => 'table', 'content' => $rows]];
    }

    /** @return list<array<string, mixed>>|null */
    private static function figure(Element $node): ?array
    {
        $embed = trim($node->getAttribute('data-nf-embed') ?? '');

        if ($embed !== '') {
            // A service Newsforge does not embed: the figure's link stays, as a paragraph.
            $blocks = self::embed($embed, null);

            return $blocks === [] ? null : $blocks;
        }

        $caption = $node->querySelector('figcaption');
        $captionText = $caption instanceof Element ? self::plain($caption) : null;
        $image = $node->querySelector('img[data-nf-media]');

        if ($image instanceof Element) {
            return self::image($image, $captionText);
        }

        $gallery = $node->querySelector('[data-nf-gallery]');

        if ($gallery instanceof Element) {
            return self::gallery($gallery);
        }

        $frame = $node->querySelector('iframe[src]');

        if ($frame instanceof Element) {
            return self::embed(trim($frame->getAttribute('src') ?? ''), $frame->getAttribute('title'));
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private static function image(Element $node, ?string $caption): array
    {
        $id = $node->getAttribute('data-nf-media');

        if (! is_numeric($id)) {
            return [];
        }

        $caption ??= trim($node->getAttribute('data-caption') ?? '') ?: null;

        return [array_filter(['type' => 'nfImage', 'attrs' => array_filter(['mediaId' => (int) $id, 'caption' => $caption])])];
    }

    /** @return list<array<string, mixed>> */
    private static function gallery(Element $node): array
    {
        $ids = array_values(array_filter(array_map(static fn (string $id): ?int => is_numeric($id) ? (int) $id : null, explode(',', $node->getAttribute('data-nf-gallery') ?? ''))));

        return $ids === [] ? [] : [['type' => 'nfGallery', 'attrs' => ['mediaIds' => $ids]]];
    }

    /** @return list<array<string, mixed>> */
    private static function embed(string $url, ?string $title): array
    {
        $url = self::watchUrl($url);

        return Document::embedProvider($url) === null ? [] : [['type' => 'nfEmbed', 'attrs' => array_filter(['url' => $url, 'title' => $title !== null && trim($title) !== '' ? trim($title) : null])]];
    }

    /** A player address (youtube.com/embed/ID) as the page address the embed block expects. */
    private static function watchUrl(string $url): string
    {
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        if (preg_match('~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([\w-]{6,})~i', $url, $m)) {
            return 'https://www.youtube.com/watch?v='.$m[1];
        }

        if (preg_match('~^https?://player\.vimeo\.com/video/(\d+)~i', $url, $m)) {
            return 'https://vimeo.com/'.$m[1];
        }

        return (string) preg_replace('~^http://~i', 'https://', $url);
    }

    /**
     * The element's children as blocks (list items, quotes, cells).
     *
     * @return list<array<string, mixed>>
     */
    private static function blocksOf(Element $node): array
    {
        $out = [];
        $inline = [];
        self::flow($node, $out, $inline, []);
        self::flush($out, $inline);

        return $out;
    }

    /**
     * The element's text and marks only, its blocks flattened (headings).
     *
     * @return list<array<string, mixed>>
     */
    private static function inlineOf(Element $node): array
    {
        $content = [];

        foreach (self::blocksOf($node) as $block) {
            if (is_array($block['content'] ?? null) && ($block['type'] ?? '') === 'paragraph') {
                if ($content !== []) {
                    $content[] = ['type' => 'text', 'text' => ' '];
                }

                foreach ($block['content'] as $child) {
                    if (is_array($child) && ($child['type'] ?? '') === 'text' && is_string($child['text'] ?? null)) {
                        $content[] = array_filter(['type' => 'text', 'text' => $child['text'], 'marks' => is_array($child['marks'] ?? null) ? $child['marks'] : null]);
                    }
                }
            }
        }

        return self::tidy($content);
    }

    private static function plain(Element $node): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $node->textContent));

        return $text === '' ? null : $text;
    }

    /**
     * Closes the paragraph gathered so far, if it has any text.
     *
     * @param  list<array<string, mixed>>  $out
     * @param  list<array<string, mixed>>  $inline
     */
    private static function flush(array &$out, array &$inline): void
    {
        $content = self::tidy($inline);
        $inline = [];

        foreach ($content as $node) {
            if (($node['type'] ?? '') === 'text') {
                $out[] = ['type' => 'paragraph', 'content' => $content];

                return;
            }
        }
    }

    /**
     * Trims the run's edges (and around line breaks), drops breaks at its
     * ends, and joins neighbouring texts with the same marks.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    private static function tidy(array $nodes): array
    {
        $joined = [];

        foreach ($nodes as $node) {
            $last = array_key_last($joined);

            if ($last !== null && ($node['type'] ?? '') === 'text' && ($joined[$last]['type'] ?? '') === 'text' && ($joined[$last]['marks'] ?? []) === ($node['marks'] ?? [])) {
                $joined[$last]['text'] = (is_string($joined[$last]['text'] ?? null) ? $joined[$last]['text'] : '').(is_string($node['text'] ?? null) ? $node['text'] : '');

                continue;
            }

            $joined[] = $node;
        }

        $count = count($joined);

        foreach ($joined as $index => $node) {
            if (($node['type'] ?? '') !== 'text' || ! is_string($node['text'] ?? null)) {
                continue;
            }

            $text = $node['text'];

            if ($index === 0 || ($joined[$index - 1]['type'] ?? '') === 'hardBreak') {
                $text = ltrim($text);
            }

            if ($index === $count - 1 || ($joined[$index + 1]['type'] ?? '') === 'hardBreak') {
                $text = rtrim($text);
            }

            $joined[$index]['text'] = $text;
        }

        $clean = array_values(array_filter($joined, static fn (array $node): bool => ($node['type'] ?? '') !== 'text' || ($node['text'] ?? '') !== ''));

        while ($clean !== [] && ($clean[0]['type'] ?? '') === 'hardBreak') {
            array_shift($clean);
        }

        while ($clean !== [] && (array_last($clean)['type'] ?? '') === 'hardBreak') {
            array_pop($clean);
        }

        return $clean;
    }
}
