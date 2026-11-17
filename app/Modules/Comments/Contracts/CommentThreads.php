<?php

declare(strict_types=1);

namespace App\Modules\Comments\Contracts;

use App\Modules\Comments\Data\Thread;

/** A story's comments as the page shows them, and how many there are. */
interface CommentThreads
{
    /** @param 'recommended'|'newest' $sort */
    public function thread(int $articleId, ?int $readerId, string $sort = 'recommended'): Thread;

    public function count(int $articleId): int;
}
