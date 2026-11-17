<?php

declare(strict_types=1);

namespace App\Modules\Search\Data;

final readonly class SearchResult
{
    /**
     * @param  list<int>  $articleIds  best match first
     * @param  bool  $approximate  nothing matched exactly; these are the closest spellings
     */
    public function __construct(
        public array $articleIds,
        public int $total,
        public bool $approximate = false,
    ) {}
}
