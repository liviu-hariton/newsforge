<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Contracts;

use App\Modules\Storylines\Data\StorylineBox;

/** The storyline a story belongs to, for the box on the story page. */
interface Storylines
{
    /** The most recently updated storyline with this story in it and at least one other live story; null otherwise. */
    public function forArticle(int $articleId, int $limit = 3): ?StorylineBox;
}
