<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Data;

use App\Modules\Content\Data\ArticleSummary;

/** What a story shows about the storyline it belongs to: its title and address, and the latest other stories in it. */
final readonly class StorylineBox
{
    /** @param  list<ArticleSummary>  $latest  newest first, without the story being read */
    public function __construct(
        public string $title,
        public string $url,
        public bool $active,
        public int $total,
        public array $latest,
    ) {}
}
