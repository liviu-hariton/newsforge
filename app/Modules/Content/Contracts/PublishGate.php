<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Models\User;

/**
 * Asked before a story is published or scheduled by a person (the editorial
 * workflow answers it). The scheduler releases what was already let through.
 */
interface PublishGate
{
    /** Null when the story may go out; otherwise why not, in the user's words. */
    public function refusal(User $user, int $articleId): ?string;
}
