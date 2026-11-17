<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Models\User;
use App\Modules\Editorial\Models\Note;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Validation\ValidationException;

/** Adds an internal note to a story; only those working on it may. */
final readonly class AddNote
{
    public function __construct(private Workflows $workflows) {}

    public function handle(int $articleId, User $user, string $body): Note
    {
        if (! $this->workflows->canWork($user, $this->workflows->state($articleId, $user))) {
            throw ValidationException::withMessages(['body' => __('editorial.refusals.not_yours')]);
        }

        return Note::query()->create(['article_id' => $articleId, 'user_id' => $user->id, 'body' => trim($body)]);
    }
}
