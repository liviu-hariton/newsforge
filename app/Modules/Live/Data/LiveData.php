<?php

declare(strict_types=1);

namespace App\Modules\Live\Data;

use Carbon\CarbonImmutable;

/** A story's live coverage as the public page and the markup need it. */
final readonly class LiveData
{
    /**
     * @param  list<string>  $summary
     * @param  list<LivePostData>  $keyMoments  newest first
     * @param  list<LivePostData>  $posts  the first page, in the reading order
     */
    public function __construct(
        public bool $isLive,
        public ?CarbonImmutable $startedAt,
        public ?CarbonImmutable $endedAt,
        public array $summary,
        public ?string $wrapupUrl,
        public int $count,
        public ?CarbonImmutable $updatedAt,
        public ?LivePostData $pinned,
        public array $keyMoments,
        public array $posts,
        public bool $newestFirst,
        public int $older,
    ) {}
}
