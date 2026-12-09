<?php

declare(strict_types=1);

namespace App\Modules\Comments\Contracts;

use Carbon\CarbonImmutable;

/**
 * Comments brought from another system (the WordPress importer). They keep
 * the commenter's name and the date, as plain text; no e-mail or IP address
 * is kept, and none is tied to a reader account. Replies deeper than one
 * level hang under the first comment of their thread, as Newsforge shows them.
 */
interface CommentImport
{
    /** @return int the comment's id */
    public function comment(int $articleId, ?int $parentId, string $authorName, string $body, CarbonImmutable $at, bool $approved): int;
}
