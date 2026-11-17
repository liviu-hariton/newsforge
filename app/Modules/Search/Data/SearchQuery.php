<?php

declare(strict_types=1);

namespace App\Modules\Search\Data;

use Carbon\CarbonImmutable;

/** A reader's archive search (PLAN › Search: section, author, date, genre). */
final readonly class SearchQuery
{
    public function __construct(
        public string $text,
        public string $locale,
        /** The section and everything under it. */
        public ?int $categoryId = null,
        public ?int $authorId = null,
        public ?string $genre = null,
        public ?CarbonImmutable $since = null,
        public SearchSort $sort = SearchSort::Relevance,
        public int $page = 1,
        public int $perPage = 20,
    ) {}
}
