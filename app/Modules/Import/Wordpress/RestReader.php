<?php

declare(strict_types=1);

namespace App\Modules\Import\Wordpress;

use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use Closure;
use RuntimeException;

/**
 * Reads a WordPress site through its public REST API, one page of results
 * per step: categories, then posts, then pages (with their author, featured
 * image and terms embedded). Only what the site shows anyone is read:
 * published posts and pages, approved comments. Every request goes through
 * PublicWeb, so a site address cannot point at the server's own network.
 */
final readonly class RestReader
{
    private const int JSON_BYTES = 20_000_000;

    private const array ENDPOINTS = [
        'categories' => ['/wp/v2/categories', 'per_page=100&_fields=id,slug,name,parent,description,link'],
        'posts' => ['/wp/v2/posts', 'per_page=25&_embed=author,wp:featuredmedia,wp:term'],
        'pages' => ['/wp/v2/pages', 'per_page=25&_embed=author,wp:featuredmedia'],
    ];

    public function __construct(private PublicWeb $web) {}

    /** The site's address as given, without a trailing slash, path kept (a site in a folder). */
    public static function site(string $url): string
    {
        $url = trim($url);

        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }

        return rtrim((string) preg_replace('~[?#].*$~', '', $url), '/');
    }

    /**
     * Reads the next page. A null cursor starts: it finds the API first.
     *
     * @param  array<string, mixed>|null  $cursor
     * @param  Closure(string, string, array<string, mixed>): void  $sink
     * @return array<string, mixed>|null the next cursor, or null when everything was read
     *
     * @throws RuntimeException when the site has no reachable API, or a page of posts cannot be read
     */
    public function step(string $site, ?array $cursor, Closure $sink): ?array
    {
        if ($cursor === null) {
            return ['api' => $this->discover($site), 'endpoint' => 'categories', 'page' => 1];
        }

        $api = is_string($cursor['api'] ?? null) ? $cursor['api'] : 'pretty';
        $endpoint = is_string($cursor['endpoint'] ?? null) && isset(self::ENDPOINTS[$cursor['endpoint']]) ? $cursor['endpoint'] : 'categories';
        $page = is_int($cursor['page'] ?? null) ? $cursor['page'] : 1;
        [$route, $query] = self::ENDPOINTS[$endpoint];
        $response = $this->web->get($this->url($site, $api, $route, $query.'&page='.$page), self::JSON_BYTES, ['Accept' => 'application/json']);
        $rows = $response?->json();

        if (! $response instanceof WebResponse || ! $response->ok() || ! is_array($rows) || ! array_is_list($rows)) {
            // A site may hide its category list; posts and pages it cannot hide and still be read.
            if ($endpoint !== 'categories') {
                throw new RuntimeException('rest_failed');
            }

            $rows = [];
        }

        foreach ($rows as $row) {
            if (is_array($row)) {
                $endpoint === 'categories' ? $this->category($row, $sink) : $this->post($row, $endpoint === 'pages' ? 'page' : 'post', $sink);
            }
        }

        $pages = (int) ($response?->header('X-WP-TotalPages') ?? 1);

        if ($page < $pages && $rows !== []) {
            return [...$cursor, 'page' => $page + 1];
        }

        $order = array_keys(self::ENDPOINTS);
        $next = $order[array_search($endpoint, $order, true) + 1] ?? null;

        return $next === null ? null : [...$cursor, 'endpoint' => $next, 'page' => 1];
    }

    /**
     * An attachment the posts did not embed (an image in a post's text).
     *
     * @param  array<string, mixed>  $cursor
     * @return array<string, mixed>|null
     */
    public function attachment(string $site, array $cursor, string $id): ?array
    {
        if (! ctype_digit($id)) {
            return null;
        }

        $row = $this->web->get($this->url($site, $this->api($cursor), '/wp/v2/media/'.$id, '_fields=id,source_url,alt_text,caption,title'), self::JSON_BYTES)?->json();

        return is_array($row) && is_string($row['source_url'] ?? null) ? $this->media($row) : null;
    }

    /**
     * A post's approved comments.
     *
     * @param  array<string, mixed>  $cursor
     * @return list<array<string, mixed>>
     */
    public function comments(string $site, array $cursor, string $postId): array
    {
        $comments = [];

        for ($page = 1; $page <= 50; $page++) {
            $response = $this->web->get($this->url($site, $this->api($cursor), '/wp/v2/comments', 'post='.rawurlencode($postId).'&per_page=100&orderby=id&order=asc&page='.$page), self::JSON_BYTES);
            $rows = $response?->json();

            if (! $response instanceof WebResponse || ! $response->ok() || ! is_array($rows) || ! array_is_list($rows)) {
                break;
            }

            foreach ($rows as $row) {
                if (! is_array($row) || ! in_array($row['type'] ?? 'comment', ['comment', ''], true)) {
                    continue;
                }

                $comments[] = Payload::comment(
                    (string) self::scalar($row['id'] ?? ''),
                    (string) self::scalar($row['parent'] ?? ''),
                    (string) self::scalar($row['author_name'] ?? ''),
                    $this->rendered($row['content'] ?? null),
                    Payload::date((string) self::scalar($row['date_gmt'] ?? '')),
                    true,
                );
            }

            if ($page >= (int) ($response->header('X-WP-TotalPages') ?? 1)) {
                break;
            }
        }

        return $comments;
    }

    private function discover(string $site): string
    {
        foreach (['pretty', 'query'] as $api) {
            $root = $this->web->get($this->url($site, $api, '/', ''), self::JSON_BYTES, ['Accept' => 'application/json'])?->json();

            if (is_array($root) && is_array($root['namespaces'] ?? null) && in_array('wp/v2', $root['namespaces'], true)) {
                return $api;
            }
        }

        throw new RuntimeException('no_rest');
    }

    /**
     * @param  array<mixed>  $row
     * @param  Closure(string, string, array<string, mixed>): void  $sink
     */
    private function category(array $row, Closure $sink): void
    {
        $id = (string) self::scalar($row['id'] ?? '');

        if ($id === '' || ! is_string($row['slug'] ?? null)) {
            return;
        }

        $parent = (string) self::scalar($row['parent'] ?? '');
        $sink('category', $id, Payload::category($row['slug'], (string) self::scalar($row['name'] ?? $row['slug']), $parent !== '' && $parent !== '0' ? $parent : null, is_string($row['description'] ?? null) ? $row['description'] : null, $this->path($row['link'] ?? null)));
    }

    /**
     * @param  array<mixed>  $row
     * @param  Closure(string, string, array<string, mixed>): void  $sink
     */
    private function post(array $row, string $type, Closure $sink): void
    {
        $id = (string) self::scalar($row['id'] ?? '');

        if ($id === '') {
            return;
        }

        $embedded = is_array($row['_embedded'] ?? null) ? $row['_embedded'] : [];
        $author = $this->first($embedded, 'author');

        if (is_array($author) && isset($author['id'], $author['name']) && is_scalar($author['id']) && is_string($author['name'])) {
            $sink('author', (string) $author['id'], Payload::author((string) self::scalar($author['slug'] ?? $author['id']), $author['name'], null, is_string($author['description'] ?? null) ? $author['description'] : null, $this->path($author['link'] ?? null)));
        }

        $media = $this->first($embedded, 'wp:featuredmedia');
        $thumbnail = null;

        if (is_array($media) && isset($media['id']) && is_scalar($media['id']) && is_string($media['source_url'] ?? null)) {
            $thumbnail = (string) $media['id'];
            $sink('attachment', $thumbnail, $this->media($media));
        }

        $tags = [];

        foreach (is_array($embedded['wp:term'] ?? null) ? $embedded['wp:term'] : [] as $group) {
            foreach (is_array($group) ? $group : [] as $term) {
                if (is_array($term) && ($term['taxonomy'] ?? null) === 'post_tag' && is_string($term['slug'] ?? null) && is_string($term['name'] ?? null)) {
                    $tags[] = $term['name'];
                    $sink('tag', $term['slug'], Payload::tag($term['slug'], $term['name'], $this->path($term['link'] ?? null)));
                }
            }
        }

        $categories = array_values(array_map(static fn (mixed $c): string => (string) self::scalar($c), is_array($row['categories'] ?? null) ? $row['categories'] : []));

        $sink($type, $id, Payload::post(
            type: $type,
            title: $this->rendered($row['title'] ?? null),
            slug: is_string($row['slug'] ?? null) ? $row['slug'] : '',
            link: is_string($row['link'] ?? null) ? $row['link'] : '',
            html: $this->rendered($row['content'] ?? null),
            excerpt: $this->rendered($row['excerpt'] ?? null),
            status: is_string($row['status'] ?? null) ? $row['status'] : 'publish',
            date: Payload::date((string) self::scalar($row['date_gmt'] ?? '')),
            modified: Payload::date((string) self::scalar($row['modified_gmt'] ?? '')),
            author: (string) self::scalar($row['author'] ?? ''),
            categories: $categories,
            tags: $tags,
            thumbnail: $thumbnail,
            protected: is_array($row['content'] ?? null) && ($row['content']['protected'] ?? false) === true,
            comments: null,
            rendered: true,
        ));
    }

    /**
     * @param  array<mixed>  $row
     * @return array<string, mixed>
     */
    private function media(array $row): array
    {
        return Payload::attachment((string) self::scalar($row['source_url'] ?? ''), $this->rendered($row['title'] ?? null) ?: null, is_string($row['alt_text'] ?? null) ? $row['alt_text'] : null, $this->rendered($row['caption'] ?? null) ?: null);
    }

    /**
     * The first embedded record of a kind (_embedded.author[0]).
     *
     * @param  array<mixed>  $embedded
     * @return array<mixed>|null
     */
    private function first(array $embedded, string $kind): ?array
    {
        $list = $embedded[$kind] ?? null;

        return is_array($list) && is_array($list[0] ?? null) ? $list[0] : null;
    }

    private function rendered(mixed $field): string
    {
        $value = is_array($field) ? ($field['rendered'] ?? '') : $field;

        return is_string($value) ? $value : '';
    }

    private static function scalar(mixed $value): string|int|float|bool
    {
        return is_scalar($value) ? $value : '';
    }

    /** A link's path, without slashes: the old address to redirect. */
    private function path(mixed $link): ?string
    {
        $path = is_string($link) ? parse_url($link, PHP_URL_PATH) : null;

        return is_string($path) && trim($path, '/') !== '' ? trim($path, '/') : null;
    }

    /** @param array<string, mixed> $cursor */
    private function api(array $cursor): string
    {
        return is_string($cursor['api'] ?? null) ? $cursor['api'] : 'pretty';
    }

    private function url(string $site, string $api, string $route, string $query): string
    {
        return $api === 'query'
            ? $site.'/?rest_route='.$route.($query !== '' ? '&'.$query : '')
            : $site.'/wp-json'.$route.($query !== '' ? '?'.$query : '');
    }
}
