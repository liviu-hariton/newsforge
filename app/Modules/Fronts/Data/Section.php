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
}
