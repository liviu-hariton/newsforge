<?php

declare(strict_types=1);

namespace App\Modules\Import\Wordpress;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The shape both readers (WXR and the REST API) give each item, as stored in
 * import_items. Dates are ISO 8601 in UTC; a missing date is null.
 */
final class Payload
{
    /** @return array<string, mixed> */
    public static function author(string $login, string $name, ?string $email, ?string $bio, ?string $link): array
    {
        return ['login' => $login, 'name' => $name, 'email' => $email, 'bio' => $bio, 'link' => $link];
    }

    /** @return array<string, mixed> */
    public static function category(string $slug, string $name, ?string $parent, ?string $description, ?string $link): array
    {
        return ['slug' => $slug, 'name' => self::text($name), 'parent' => $parent, 'description' => $description, 'link' => $link];
    }

    /** @return array<string, mixed> */
    public static function tag(string $slug, string $name, ?string $link): array
    {
        return ['slug' => $slug, 'name' => self::text($name), 'link' => $link];
    }

    /** @return array<string, mixed> */
    public static function attachment(string $url, ?string $title, ?string $alt, ?string $caption): array
    {
        return ['url' => $url, 'title' => $title !== null ? self::text($title) : null, 'alt' => $alt, 'caption' => $caption !== null ? self::text(strip_tags($caption)) : null];
    }

    /** @return array<string, mixed> */
    public static function comment(string $id, string $parent, string $author, string $body, ?string $date, bool $approved): array
    {
        return ['id' => $id, 'parent' => $parent !== '' && $parent !== '0' ? $parent : null, 'author' => self::text($author), 'body' => $body, 'date' => $date, 'approved' => $approved];
    }

    /**
     * @param  list<string>  $categories  the categories' source ids
     * @param  list<string>  $tags  tag names
     * @param  list<array<string, mixed>>|null  $comments  null when they are fetched later (REST)
     * @param  bool  $rendered  whether the HTML is WordPress's rendered output (REST) or the stored post (WXR: shortcodes, no paragraphs)
     * @return array<string, mixed>
     */
    public static function post(string $type, string $title, string $slug, string $link, string $html, string $excerpt, string $status, ?string $date, ?string $modified, string $author, array $categories, array $tags, ?string $thumbnail, bool $protected, ?array $comments, bool $rendered): array
    {
        return [
            'type' => $type,
            'title' => self::text($title),
            'slug' => $slug,
            'link' => $link,
            'html' => $html,
            'excerpt' => self::text(strip_tags($excerpt)),
            'status' => $status,
            'date' => $date,
            'modified' => $modified,
            'author' => $author,
            'categories' => $categories,
            'tags' => array_map(self::text(...), $tags),
            'thumbnail' => $thumbnail,
            'protected' => $protected,
            'comments' => $comments,
            'rendered' => $rendered,
        ];
    }

    /** A WordPress date in UTC (the _gmt field), or the local one when that is empty, as ISO 8601. */
    public static function date(string $gmt, string $local = ''): ?string
    {
        foreach ([[$gmt, 'UTC'], [$local, config()->string('app.timezone')]] as [$value, $zone]) {
            if ($value === '' || str_starts_with($value, '0000-00-00')) {
                continue;
            }

            try {
                return CarbonImmutable::parse($value, $zone)->utc()->toIso8601String();
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /** Text as WordPress stores titles: entities decoded, spaces tidied. */
    public static function text(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
