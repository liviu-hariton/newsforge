<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use Carbon\CarbonImmutable;

/**
 * A published article as fronts, lists, feeds and search see it. It carries
 * no body text: the full text goes through the access policy.
 */
final readonly class ArticleSummary
{
    /**
     * @param  list<array{id: int, name: string, url: string|null}>  $authors
     * @param  list<int>  $tagIds
     * @param  list<string>  $mediaTopics
     */
    public function __construct(
        public int $id,
        public string $locale,
        public Genre $genre,
        public string $headline,
        public ?string $standfirst,
        public string $url,
        public ?int $categoryId,
        public ?int $leadMediaId,
        public array $authors,
        public array $tagIds,
        public bool $isPremium,
        public int $readMinutes,
        public CarbonImmutable $publishedAt,
        public ?CarbonImmutable $modifiedAt,
        /** Live coverage running now: cards show the Live label. */
        public bool $isLive = false,
        /** The story's own IPTC Media Topic codes (its section's are added by whoever needs them). */
        public array $mediaTopics = [],
    ) {}

    /** The same story under another headline and link (a front's headline test). */
    public function withHeadline(string $headline, string $url): self
    {
        return clone ($this, ['headline' => $headline, 'url' => $url]);
    }
}
