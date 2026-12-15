<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use App\Modules\Wire\Contracts\WireReader;
use App\Modules\Wire\Data\WireItemData;
use JsonException;

/**
 * IPTC ninjs: one object, a list of objects, or {"items": [...]}; versions
 * 1.x and 2.x (headline, body_html, versioncreated) and 3.x (headlines,
 * bodies, versionCreated) alike.
 */
final class NinjsReader implements WireReader
{
    public function read(string $body): array
    {
        try {
            $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UnreadableFeed('json');
        }

        if (! is_array($data)) {
            throw new UnreadableFeed('json');
        }

        $objects = array_is_list($data) ? $data : (is_array($data['items'] ?? null) ? $data['items'] : [$data]);
        $items = [];

        foreach (array_slice($objects, 0, Text::MAX_ITEMS) as $object) {
            if (is_array($object) && ($item = $this->item($object)) instanceof WireItemData) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /** @param  array<mixed>  $o */
    private function item(array $o): ?WireItemData
    {
        $guid = Text::line($this->string($o['uri'] ?? null), 500);
        $headline = Text::line($this->first($o['headlines'] ?? null) ?? $this->string($o['headline'] ?? null));

        if ($guid === null || $headline === null) {
            return null;
        }

        $body = $this->first($o['bodies'] ?? null) ?? $this->string($o['body_html'] ?? $o['body_text'] ?? null);
        $summary = $this->first($o['descriptions'] ?? null) ?? $this->string($o['description_text'] ?? $o['description_html'] ?? null);
        $subjects = [];

        $list = $o['subjects'] ?? $o['subject'] ?? null;

        foreach (is_array($list) ? $list : [] as $subject) {
            if (is_array($subject)) {
                $subjects[] = $this->string($subject['uri'] ?? null) ?? '';
                $subjects[] = $this->string($subject['code'] ?? null) ?? '';
            }
        }

        $webUrl = null;

        foreach (['webUrl', 'link'] as $key) {
            $webUrl ??= Text::url($this->string($o[$key] ?? null));
        }

        return new WireItemData(
            guid: $guid,
            headline: $headline,
            summary: Text::line($summary, 1000),
            text: Text::paragraphs($body),
            byline: Text::line($this->string($o['by'] ?? $o['byline'] ?? null), 200),
            url: $webUrl ?? Text::url($guid),
            publishedAt: Text::date($this->string($o['firstCreated'] ?? $o['firstcreated'] ?? $o['versionCreated'] ?? $o['versioncreated'] ?? null)),
            language: ($language = Text::line($this->string($o['language'] ?? null), 10)) === null ? null : substr($language, 0, 2),
            subjects: Text::mediaTopics(array_values(array_map(static fn (string $s): string => preg_match('/^\d{8}$/', $s) === 1 ? 'medtop:'.$s : $s, array_filter($subjects)))),
        );
    }

    /** The value of the first entry of a ninjs 3 array of {value} objects. */
    private function first(mixed $list): ?string
    {
        return is_array($list) && is_array($list[0] ?? null) ? $this->string($list[0]['value'] ?? null) : null;
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
