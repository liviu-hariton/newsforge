<?php

declare(strict_types=1);

namespace App\Modules\Live\Contracts;

use App\Modules\Live\Data\LiveData;
use App\Modules\Live\Data\LivePostData;

/** Live coverage for the article page, the markup and story lists. */
interface LiveCoverage
{
    /** Null when the story has no live coverage. Newest first while live, oldest first after, unless asked. */
    public function for(int $articleId, ?bool $newestFirst = null, int $perPage = 20, ?int $before = null): ?LiveData;

    /**
     * Posts published after the given one (the page's "new updates"), newest first.
     *
     * @return list<LivePostData>
     */
    public function since(int $articleId, int $afterId): array;

    /**
     * @param  list<int>  $articleIds
     * @return list<int> those with coverage running now
     */
    public function liveAmong(array $articleIds): array;
}
