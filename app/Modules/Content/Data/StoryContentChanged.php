<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * Something a reader sees changed in an existing story (any status): the
 * text, the lead image, the bylines, the SEO and social texts, the genre
 * fields. Sign-offs belong to what was signed: the workflow withdraws them.
 */
final readonly class StoryContentChanged
{
    public function __construct(public int $articleId, public ?int $userId) {}
}
