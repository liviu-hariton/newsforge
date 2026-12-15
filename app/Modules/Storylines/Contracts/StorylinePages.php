<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Contracts;

use App\Modules\Storylines\Data\StorylinePage;

/** The public storyline pages, for the sitemaps. */
interface StorylinePages
{
    /** @return list<StorylinePage> storylines in that language with at least one live story */
    public function published(string $locale): array;
}
