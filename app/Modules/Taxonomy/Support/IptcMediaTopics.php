<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Support;

use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Data\MediaTopic;

/**
 * The vocabulary shipped in Vocabulary/media-topics.json (built by
 * scripts/iptc/media-topics.mjs from IPTC's file, CC BY 4.0). Read once per
 * process.
 */
final class IptcMediaTopics implements MediaTopics
{
    /** @var array<string, array{code: string, parent: string|null, depth: int, labels: array<string, string>}>|null */
    private ?array $topics = null;

    public function all(?string $locale = null): array
    {
        return array_values(array_map(fn (array $topic): MediaTopic => $this->topic($topic, $locale), $this->topics()));
    }

    public function find(string $code, ?string $locale = null): ?MediaTopic
    {
        $topic = $this->topics()[$code] ?? null;

        return $topic === null ? null : $this->topic($topic, $locale);
    }

    public function many(array $codes, ?string $locale = null): array
    {
        $found = [];

        foreach ($codes as $code) {
            if (! isset($found[$code]) && ($topic = $this->find($code, $locale)) instanceof MediaTopic) {
                $found[$code] = $topic;
            }
        }

        return array_values($found);
    }

    public function parse(?string $input): ?string
    {
        if ($input === null || preg_match('/^\s*(?:medtop:)?(\d{8})\b/i', $input, $match) !== 1) {
            return null;
        }

        return isset($this->topics()[$match[1]]) ? $match[1] : null;
    }

    public function display(?string $code, ?string $locale = null): string
    {
        $topic = $code === null ? null : $this->find($code, $locale);

        return $topic instanceof MediaTopic ? $topic->qcode().' '.$topic->label : '';
    }

    /** @param  array{code: string, parent: string|null, depth: int, labels: array<string, string>}  $topic */
    private function topic(array $topic, ?string $locale): MediaTopic
    {
        $locale ??= app()->getLocale();
        $labels = [];

        for ($node = $topic; $node !== null; $node = $node['parent'] === null ? null : ($this->topics()[$node['parent']] ?? null)) {
            array_unshift($labels, $node['labels'][$locale] ?? $node['labels']['en']);
        }

        return new MediaTopic(
            code: $topic['code'],
            label: $labels[count($labels) - 1],
            depth: $topic['depth'],
            parentCode: $topic['parent'],
            path: implode(' › ', $labels),
        );
    }

    /** @return array<string, array{code: string, parent: string|null, depth: int, labels: array<string, string>}> */
    private function topics(): array
    {
        if ($this->topics === null) {
            /** @var array{topics: list<array{code: string, parent: string|null, depth: int, labels: array<string, string>}>} $file */
            $file = json_decode((string) file_get_contents(__DIR__.'/../Vocabulary/media-topics.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->topics = array_column($file['topics'], null, 'code');
        }

        return $this->topics;
    }
}
