<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Data;

use App\Modules\Content\Data\ArticleSummary;

/** A resolved front section, ready for its template. */
final readonly class Section
{
    /**
     * @param  list<ArticleSummary>  $stories
     * @param  list<ArticleSummary>  $rail  the lead row's latest headlines
     */
    public function __construct(
        public SlotType $type,
        public ?string $title,
        public array $stories,
        public ?string $linkUrl = null,
        public ?string $linkLabel = null,
        public array $rail = [],
        public bool $isSeries = false,
    ) {}

    /**
     * The section with each story (and rail headline) passed through $map.
     *
     * @param  callable(ArticleSummary): ArticleSummary  $map
     */
    public function mapStories(callable $map): self
    {
        return clone ($this, ['stories' => array_values(array_map($map, $this->stories)), 'rail' => array_values(array_map($map, $this->rail))]);
    }
}
