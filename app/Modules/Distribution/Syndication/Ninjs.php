<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Syndication;

use App\Modules\Media\Data\MediaData;
use App\Modules\Taxonomy\Data\MediaTopic;

/**
 * A story as an IPTC ninjs 3.2 object (https://iptc.org/standards/ninjs/).
 * Only real values: a missing one is left out.
 */
final class Ninjs
{
    public const string VERSION = '3.2';

    /** @return array<string, mixed> */
    public static function item(SyndicatedStory $item): array
    {
        $story = $item->story;
        $image = $item->image;

        return self::filter([
            'uri' => $story->url,
            'standard' => ['name' => 'ninjs', 'version' => self::VERSION, 'schema' => 'http://www.iptc.org/std/ninjs/ninjs-schema_'.self::VERSION.'.json#'],
            'type' => 'text',
            'profile' => $image instanceof MediaData ? 'text-photo' : 'text-only',
            'language' => $story->locale,
            'firstCreated' => $story->publishedAt->utc()->toIso8601ZuluString(),
            'versionCreated' => ($story->modifiedAt ?? $story->publishedAt)->utc()->toIso8601ZuluString(),
            'pubStatus' => 'usable',
            'copyrightHolder' => $item->copyrightHolder,
            'headlines' => [['value' => $story->headline]],
            'descriptions' => $story->standfirst === null ? null : [['role' => 'summary', 'value' => $story->standfirst]],
            'bodies' => [self::filter([
                'role' => $item->text->full ? 'main' : 'teaser',
                'contentType' => 'text/html',
                'value' => $item->text->html,
                'wordCount' => $item->text->wordCount > 0 ? $item->text->wordCount : null,
            ])],
            'by' => $story->authors === [] ? null : implode(', ', array_map(static fn (array $author): string => $author['name'], $story->authors)),
            'genres' => [['name' => $story->genre->label(), 'uri' => 'http://cv.iptc.org/newscodes/genre/'.substr($story->genre->iptc(), 6)]],
            'subjects' => [
                ...array_map(static fn (MediaTopic $topic): array => ['name' => $topic->label, 'uri' => $topic->uri(), 'rel' => 'about'], $item->subjects),
                ...array_map(static fn (string $tag): array => ['name' => $tag, 'rel' => 'keyword'], $item->tags),
            ] ?: null,
            'associations' => $image instanceof MediaData ? [self::filter([
                'name' => 'featureimage',
                'uri' => $story->url.'#image-'.$image->id,
                'type' => 'picture',
                'descriptions' => array_values(array_filter([
                    $image->caption === null ? null : ['role' => 'caption', 'value' => $image->caption],
                    $image->alt === null ? null : ['role' => 'alt', 'value' => $image->alt],
                ])) ?: null,
                'by' => $image->credit,
                'copyrightNotice' => $image->copyright,
                // AI Act Art. 50: a generated image says so.
                'digitalSourceType' => $image->isAiGenerated ? 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia' : null,
                'renditions' => array_values(array_map(static fn (string $ratio, string $url): array => ['name' => $ratio, 'href' => $url, 'contentType' => 'image/webp'], array_keys($image->fallbacks), $image->fallbacks)),
            ])] : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function filter(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }
}
