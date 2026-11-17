<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * The headline, standfirst or body of an existing story changed (any status).
 * Sign-offs belong to the text that was signed: the workflow withdraws them.
 */
final readonly class StoryTextChanged
{
    public function __construct(public int $articleId, public ?int $userId) {}
}
