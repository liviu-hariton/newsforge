<?php

declare(strict_types=1);

namespace App\Modules\Comments\Data;

use RuntimeException;

/** Why a comment was not taken: blocked, banned_words, closed, members_only, too_long, empty, not_editable. */
final class CommentRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
