<?php

declare(strict_types=1);

namespace App\Modules\Import\Wordpress;

use Closure;
use DOMElement;
use DOMNode;
use RuntimeException;
use XMLReader;

/**
 * Reads a WordPress export (WXR) file, streaming, item by item, and hands
 * each author, term, attachment, post and page to $sink in the shape the
 * importer stores (see Payload). A file with a DOCTYPE or entity declaration
 * is refused (WXR has none), the network is never used while parsing, and
 * commenters' e-mail and IP addresses are not read.
 */
final class WxrReader
{
    private const string CONTENT = 'http://purl.org/rss/1.0/modules/content/';

    private const string DC = 'http://purl.org/dc/elements/1.1/';

    private string $wp = 'http://wordpress.org/export/1.2/';

    private string $excerpt = 'http://wordpress.org/export/1.2/excerpt/';

    /**
     * @param  Closure(string, string, array<string, mixed>): void  $sink  kind, source id, payload
     * @return string the site's address
     *
     * @throws RuntimeException when the file is not a WordPress export
     */
    public function read(string $path, Closure $sink): string
    {
        $head = (string) @file_get_contents($path, false, null, 0, 65536);

        if (! str_contains($head, '<rss') || preg_match('/<!DOCTYPE|<!ENTITY/i', $head)) {
            throw new RuntimeException('not_wxr');
        }

        $reader = new XMLReader;

        if (! @$reader->open($path, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('not_wxr');
        }

        $site = '';
        $wxr = false;

        try {
            while (@$reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT) {
                    continue;
                }

                if ($reader->localName === 'rss') {
                    foreach (['wp', 'excerpt'] as $prefix) {
                        $uri = $reader->lookupNamespace($prefix);

                        if (is_string($uri) && $uri !== '') {
                            $prefix === 'wp' ? $this->wp = $uri : $this->excerpt = $uri;
                            $wxr = $wxr || $prefix === 'wp';
                        }
                    }

                    continue;
                }

                $name = $reader->namespaceURI === $this->wp ? 'wp:'.$reader->localName : $reader->localName;

                if (! in_array($name, ['wp:base_site_url', 'wp:base_blog_url', 'wp:author', 'wp:category', 'wp:tag', 'item'], true)) {
                    continue;
                }

                $node = @$reader->expand();

                if (! $node instanceof DOMElement) {
                    continue;
                }

                match ($name) {
                    'wp:base_blog_url' => $site = trim($node->textContent) ?: $site,
                    'wp:base_site_url' => $site = $site !== '' ? $site : trim($node->textContent),
                    'wp:author' => $this->author($node, $sink),
                    'wp:category' => $this->category($node, $sink),
                    'wp:tag' => $this->tag($node, $sink),
                    default => $this->item($node, $sink),
                };

                $reader->next();
            }
        } finally {
            $reader->close();
        }

        if (! $wxr) {
            throw new RuntimeException('not_wxr');
        }

        return rtrim($site, '/');
    }

    /** @param Closure(string, string, array<string, mixed>): void $sink */
    private function author(DOMElement $node, Closure $sink): void
    {
        $login = $this->wp($node, 'author_login');

        if ($login === '') {
            return;
        }

        $name = $this->wp($node, 'author_display_name') ?: trim($this->wp($node, 'author_first_name').' '.$this->wp($node, 'author_last_name')) ?: $login;
        $sink('author', $login, Payload::author($login, $name, $this->wp($node, 'author_email') ?: null, null, 'author/'.$login));
    }

    /** @param Closure(string, string, array<string, mixed>): void $sink */
    private function category(DOMElement $node, Closure $sink): void
    {
        $slug = $this->wp($node, 'category_nicename');

        if ($slug !== '') {
            $sink('category', $slug, Payload::category($slug, $this->wp($node, 'cat_name') ?: $slug, $this->wp($node, 'category_parent') ?: null, $this->wp($node, 'category_description') ?: null, null));
        }
    }

    /** @param Closure(string, string, array<string, mixed>): void $sink */
    private function tag(DOMElement $node, Closure $sink): void
    {
        $slug = $this->wp($node, 'tag_slug');

        if ($slug !== '') {
            $sink('tag', $slug, Payload::tag($slug, $this->wp($node, 'tag_name') ?: $slug, 'tag/'.$slug));
        }
    }

    /** @param Closure(string, string, array<string, mixed>): void $sink */
    private function item(DOMElement $node, Closure $sink): void
    {
        $type = $this->wp($node, 'post_type');
        $id = $this->wp($node, 'post_id');

        if ($id === '') {
            return;
        }

        $meta = [];

        foreach ($this->children($node, $this->wp, 'postmeta') as $row) {
            $meta[$this->wp($row, 'meta_key')] = $this->wp($row, 'meta_value');
        }

        if ($type === 'attachment') {
            $url = $this->wp($node, 'attachment_url');

            if ($url !== '') {
                $sink('attachment', $id, Payload::attachment($url, $this->own($node, 'title'), $meta['_wp_attachment_image_alt'] ?? null, $this->ns($node, $this->excerpt, 'encoded') ?: null));
            }

            return;
        }

        if ($type !== 'post' && $type !== 'page') {
            return;
        }

        $categories = [];
        $tags = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'category' && $child->namespaceURI === null) {
                $domain = $child->getAttribute('domain');

                if ($domain === 'category') {
                    $categories[] = $child->getAttribute('nicename');
                } elseif ($domain === 'post_tag') {
                    $tags[] = trim($child->textContent);
                }
            }
        }

        $comments = [];

        foreach ($this->children($node, $this->wp, 'comment') as $comment) {
            $kind = $this->wp($comment, 'comment_type');
            $approved = $this->wp($comment, 'comment_approved');

            // Pingbacks, trackbacks, spam and the bin stay behind.
            if (($kind !== '' && $kind !== 'comment') || ! in_array($approved, ['1', '0'], true)) {
                continue;
            }

            $comments[] = Payload::comment(
                $this->wp($comment, 'comment_id'),
                $this->wp($comment, 'comment_parent'),
                $this->wp($comment, 'comment_author'),
                $this->wp($comment, 'comment_content'),
                Payload::date($this->wp($comment, 'comment_date_gmt'), $this->wp($comment, 'comment_date')),
                $approved === '1',
            );
        }

        $sink($type, $id, Payload::post(
            type: $type,
            title: $this->own($node, 'title'),
            slug: $this->wp($node, 'post_name'),
            link: $this->own($node, 'link'),
            html: $this->ns($node, self::CONTENT, 'encoded'),
            excerpt: $this->ns($node, $this->excerpt, 'encoded'),
            status: $this->wp($node, 'status'),
            date: Payload::date($this->wp($node, 'post_date_gmt'), $this->wp($node, 'post_date')),
            modified: Payload::date($this->wp($node, 'post_modified_gmt'), $this->wp($node, 'post_modified')),
            author: $this->ns($node, self::DC, 'creator'),
            categories: array_values(array_filter($categories)),
            tags: array_values(array_filter($tags)),
            thumbnail: ($meta['_thumbnail_id'] ?? '') !== '' ? $meta['_thumbnail_id'] : null,
            protected: $this->wp($node, 'post_password') !== '',
            comments: $comments,
            rendered: false,
        ));
    }

    private function wp(DOMNode $node, string $name): string
    {
        return $this->ns($node, $this->wp, $name);
    }

    /** An element's own (un-namespaced) child, such as <title> or <link>. */
    private function own(DOMNode $node, string $name): string
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name && $child->namespaceURI === null) {
                return trim($child->textContent);
            }
        }

        return '';
    }

    private function ns(DOMNode $node, string $uri, string $name): string
    {
        foreach ($this->children($node, $uri, $name) as $child) {
            return trim($child->textContent);
        }

        return '';
    }

    /** @return list<DOMElement> */
    private function children(DOMNode $node, string $uri, string $name): array
    {
        $found = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $name && $child->namespaceURI === $uri) {
                $found[] = $child;
            }
        }

        return $found;
    }
}
