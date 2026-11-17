<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * Which published articles a front, list or feed wants.
 */
final readonly class ArticleQuery
{
    /**
     * @param  list<int>  $categoryIds  any of these (pass a category with its descendants)
     * @param  list<int>  $excludeIds
     * @param  list<Genre>  $genres
     */
    public function __construct(
        public ?string $locale = null,
        public array $categoryIds = [],
        public ?int $tagId = null,
        public ?int $topicId = null,
        public ?int $authorId = null,
        public array $genres = [],
        public array $excludeIds = [],
        public int $limit = 10,
        public int $offset = 0,
        /** Series read oldest first. */
        public bool $oldestFirst = false,
        public bool $withImageOnly = false,
        /**
         * Any of these (a reader's follows): sections (with their subsections), tags, topics, authors.
         *
         * @var array{category?: list<int>, tag?: list<int>, topic?: list<int>, author?: list<int>}|null
         */
        public ?array $anyOf = null,
    ) {}
}
