<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Data\ArticleText;

/**
 * A live story's text for a partner feed (PLAN › Syndication out), decided by
 * the access policy like the API: the full text only for a partner allowed
 * it, otherwise a members-only story stops at its teaser.
 */
interface ArticleTexts
{
    /** Null when the story is not live. */
    public function forPartner(int $id, bool $fullText): ?ArticleText;
}
