<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use Carbon\CarbonImmutable;

/**
 * A live story as the search index needs it. The text is the full body, so
 * premium stories are found by what they say; search results show only the
 * headline and standfirst (the text never leaves through a snippet).
 */
final readonly class ArticleDocument
{
    /**
     * @param  list<string>  $authors
     * @param  list<int>  $authorIds
     * @param  list<int>  $categoryIds  the category and its ancestors
     * @param  list<string>  $tags
     */
    public function __construct(
        public int $id,
        public string $locale,
        public string $genre,
        public string $headline,
        public string $standfirst,
        public string $text,
        public array $authors,
        public array $authorIds,
        public array $categoryIds,
        public array $tags,
        public bool $isPremium,
        public CarbonImmutable $publishedAt,
    ) {}

    /** Changes whenever anything the index holds changes (reconciliation). */
    public function checksum(): string
    {
        return hash('xxh128', json_encode([$this->locale, $this->genre, $this->headline, $this->standfirst, $this->text, $this->authors, $this->authorIds, $this->categoryIds, $this->tags, $this->isPremium, $this->publishedAt->getTimestamp()], JSON_THROW_ON_ERROR));
    }
}
