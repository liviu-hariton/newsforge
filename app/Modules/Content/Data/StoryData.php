<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use Carbon\CarbonImmutable;

/**
 * A story in any status, as the newsroom tools see it (workflow, planning,
 * notifications): no body text.
 */
final readonly class StoryData
{
    /**
     * @param  list<int>  $authorUserIds  staff accounts behind the bylines
     */
    public function __construct(
        public int $id,
        public string $locale,
        public string $headline,
        public ArticleStatus $status,
        public ?int $categoryId,
        public ?int $createdBy,
        public array $authorUserIds,
        public int $wordCount,
        public ?CarbonImmutable $publishedAt,
        public CarbonImmutable $updatedAt,
        public string $editUrl,
        public bool $isEmbargo = false,
        /** @var list<int> */
        public array $tagIds = [],
        /** @var list<int> */
        public array $topicIds = [],
    ) {}
}
