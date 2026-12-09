<?php

declare(strict_types=1);

namespace App\Modules\Import\Wordpress;

use Closure;
use Dom\Element;
use Dom\HTMLDocument;

/**
 * Turns a WordPress post's HTML into the plain HTML the story body import
 * reads. A stored post (WXR) gets what WordPress would do on display:
 * paragraphs from blank lines, [caption], [gallery] and [embed] shortcodes
 * as figures, other shortcodes unwrapped. Then, for both sources, images are
 * replaced by library media (or dropped), galleries and embeds are marked,
 * and links to the old site become paths on this one (they redirect).
 */
final class Markup
{
    private const string BLOCKS = '(?:table|thead|tfoot|caption|colgroup|tbody|tr|td|th|div|dl|dd|dt|ul|ol|li|pre|form|blockquote|address|p|h[1-6]|hr|section|article|aside|header|footer|nav|figure|figcaption|details|summary|iframe)';

    /**
     * @param  Closure(string, string|null): ?int  $media  an image's address and attachment id => the stored media id, or null
     * @param  Closure(list<string>): list<int>  $gallery  attachment ids => media ids
     */
    public static function prepare(string $html, bool $rendered, string $site, Closure $media, Closure $gallery): string
    {
        $html = (string) preg_replace('/<!--\s*\/?wp:.*?-->/s', '', $html);
        // What the shortcode pass made, by a key the source cannot guess: the markup carries only the key.
        $refs = [];

        if (! $rendered) {
            $html = self::autop(self::shortcodes($html, $refs));
        }

        if (trim($html) === '') {
            return '';
        }

        $dom = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
        $body = $dom->body;

        if (! $body instanceof Element) {
            return '';
        }

        // Only the importer points a story at library media or an embed. Whatever the source
        // carries in the markers' names goes, whichever way it got there (written by the
        // author, or assembled by the text rewrites above); then the shortcode pass's own
        // galleries and embeds are restored from $refs, each key once.
        foreach ($body->querySelectorAll('*') as $node) {
            $ref = (string) $node->getAttribute('data-nf-ref');

            foreach (iterator_to_array($node->attributes) as $attribute) {
                if (str_starts_with($attribute->name, 'data-nf-') || str_starts_with($attribute->name, 'data-wp-')) {
                    $node->removeAttribute($attribute->name);
                }
            }

            if ($ref === '' || ! isset($refs[$ref])) {
                continue;
            }

            [$kind, $value] = $refs[$ref];
            unset($refs[$ref]);

            if ($kind === 'gallery') {
                $ids = $gallery(array_values(array_filter(explode(',', $value), ctype_digit(...))));
                self::replace($node, $ids === [] ? null : self::galleryElement($dom, $ids));
            } else {
                $node->setAttribute('data-nf-embed', $value);
            }
        }

        foreach ($body->querySelectorAll('img') as $image) {
            $url = $image->getAttribute('data-orig-file') ?: $image->getAttribute('data-src') ?: $image->getAttribute('src') ?: '';
            preg_match('/\bwp-image-(\d+)\b/', $image->getAttribute('class') ?? '', $m);
            $id = $url !== '' && ! str_starts_with($url, 'data:') ? $media(self::absolute($url, $site), $m[1] ?? null) : null;
            $link = $image->parentElement;

            // An image that links to its own file: the link goes, the image stays.
            if ($link instanceof Element && strtolower($link->localName) === 'a' && $link->childElementCount === 1) {
                $link->replaceWith($image);
            }

            if ($id === null) {
                $image->remove();

                continue;
            }

            foreach (iterator_to_array($image->attributes) as $attribute) {
                $image->removeAttribute($attribute->name);
            }

            $image->setAttribute('data-nf-media', (string) $id);
        }

        // Galleries WordPress drew (blocks, rendered [gallery]): their images become one gallery.
        foreach ($body->querySelectorAll('figure.wp-block-gallery, div.gallery, div.tiled-gallery') as $node) {
            $ids = [];

            foreach ($node->querySelectorAll('img[data-nf-media]') as $image) {
                $ids[] = (int) $image->getAttribute('data-nf-media');
            }

            self::replace($node, $ids === [] ? null : self::galleryElement($dom, $ids));
        }

        foreach ($body->querySelectorAll('figure.wp-block-embed') as $node) {
            $frame = $node->querySelector('iframe[src]');
            $url = $frame instanceof Element ? (string) $frame->getAttribute('src') : trim((string) $node->querySelector('.wp-block-embed__wrapper')?->textContent);

            if ($url !== '') {
                $figure = $dom->createElement('figure');
                $figure->setAttribute('data-nf-embed', $url);
                $anchor = $dom->createElement('a');
                $anchor->setAttribute('href', $url);
                $anchor->textContent = $url;
                $figure->append($anchor);
                $node->replaceWith($figure);
            }
        }

        $host = strtolower((string) parse_url($site, PHP_URL_HOST));

        foreach ($body->querySelectorAll('a[href]') as $anchor) {
            $anchor->setAttribute('href', self::link((string) $anchor->getAttribute('href'), $host));
        }

        return $body->innerHTML;
    }

    /** A link to the old site, as a path here: once imported, it redirects to the new address. */
    public static function link(string $href, string $host): string
    {
        $parts = parse_url(trim($href));

        if (! is_array($parts) || ! isset($parts['host']) || $host === '' || ! in_array(strtolower($parts['host']), [$host, 'www.'.$host, (string) preg_replace('/^www\./', '', $host)], true)) {
            return $href;
        }

        $path = $parts['path'] ?? '/';

        // Files (uploads, feeds) stay on the old site.
        if (str_contains($path, '/wp-content/') || str_contains($path, '/wp-admin') || isset($parts['query'])) {
            return $href;
        }

        return ($path === '' ? '/' : $path).(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /** @param  array<string, array{0: 'gallery'|'embed', 1: string}>  $refs */
    private static function shortcodes(string $html, array &$refs): string
    {
        // [caption]<img> Text[/caption] => a figure with its caption.
        $html = (string) preg_replace_callback('~\[caption[^\]]*\](.*?)\[/caption\]~is', static function (array $m): string {
            $inner = trim($m[1]);

            if (! preg_match('~^((?:<a[^>]*>\s*)?<img[^>]*>(?:\s*</a>)?)(.*)$~is', $inner, $parts)) {
                return $inner;
            }

            $caption = trim($parts[2]);

            return "\n\n<figure>".$parts[1].($caption !== '' ? '<figcaption>'.$caption.'</figcaption>' : '')."</figure>\n\n";
        }, $html);

        $html = (string) preg_replace_callback('~\[gallery([^\]]*)\]~i', static function (array $m) use (&$refs): string {
            preg_match('~\bids\s*=\s*["\']?([\d,\s]+)~i', $m[1], $ids);

            return isset($ids[1]) ? "\n\n<div data-nf-ref=\"".self::ref($refs, 'gallery', (string) preg_replace('/\s+/', '', $ids[1]))."\"></div>\n\n" : '';
        }, $html);

        $html = (string) preg_replace_callback('~\[embed[^\]]*\](.*?)\[/embed\]~is', static function (array $m) use (&$refs): string {
            return self::embed($refs, trim($m[1]));
        }, $html);

        // A link alone on its line: WordPress shows the embed (oEmbed).
        $html = (string) preg_replace_callback('~^\s*(https?://[^\s<"]+)\s*$~m', static function (array $m) use (&$refs): string {
            return self::embed($refs, $m[1]);
        }, $html);

        // Media players and plugins' shortcodes: those with a closing tag keep their text, the rest go.
        $html = (string) preg_replace('~\[(video|audio|playlist)\b[^\]]*\](.*?\[/\1\])?~is', '', $html);
        $html = (string) preg_replace('~\[([a-z][a-z0-9_-]*)\b[^\]]*\](.*?)\[/\1\]~s', '$2', $html);

        return (string) preg_replace('~\[[a-z][a-z0-9_-]*\s+[a-z_-]+=[^\]]*\]~', '', $html);
    }

    /** @param  array<string, array{0: 'gallery'|'embed', 1: string}>  $refs */
    private static function embed(array &$refs, string $url): string
    {
        return "\n\n<figure data-nf-ref=\"".self::ref($refs, 'embed', $url).'"><a href="'.e($url).'">'.e($url)."</a></figure>\n\n";
    }

    /**
     * @param  array<string, array{0: 'gallery'|'embed', 1: string}>  $refs
     * @param  'gallery'|'embed'  $kind
     */
    private static function ref(array &$refs, string $kind, string $value): string
    {
        $key = bin2hex(random_bytes(16));
        $refs[$key] = [$kind, $value];

        return $key;
    }

    /** WordPress's paragraphs: text between blank lines, single line breaks kept. */
    private static function autop(string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $html = (string) preg_replace('~(<'.self::BLOCKS.'[\s/>])~i', "\n\n$1", $html);
        $html = (string) preg_replace('~(</'.self::BLOCKS.'>)~i', "$1\n\n", $html);
        $out = [];

        foreach (preg_split('/\n\s*\n/', $html) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            $out[] = preg_match('~^</?'.self::BLOCKS.'[\s/>]~i', $chunk) ? $chunk : '<p>'.str_replace("\n", "<br>\n", $chunk).'</p>';
        }

        return implode("\n", $out);
    }

    /** @param list<int> $ids */
    private static function galleryElement(HTMLDocument $dom, array $ids): Element
    {
        $element = $dom->createElement('div');
        $element->setAttribute('data-nf-gallery', implode(',', $ids));

        return $element;
    }

    private static function replace(Element $node, ?Element $with): void
    {
        $with instanceof Element ? $node->replaceWith($with) : $node->remove();
    }

    private static function absolute(string $url, string $site): string
    {
        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }

        if (str_starts_with($url, '/')) {
            $parts = parse_url($site);

            return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').$url;
        }

        return $url;
    }
}
