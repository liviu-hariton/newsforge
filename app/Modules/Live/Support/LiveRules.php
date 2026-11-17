<?php

declare(strict_types=1);

namespace App\Modules\Live\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Contracts\Desks;

/**
 * Who may post in a story's live coverage: whoever holds live.post and works
 * on the story (wrote it, may edit any story, or belongs to its desk).
 * Reporters in the field post without editing the story itself.
 */
final readonly class LiveRules
{
    public function __construct(private Stories $stories, private Desks $desks) {}

    public function canPost(User $user, int $articleId): bool
    {
        if (! $user->can(Permission::LivePost->value)) {
            return false;
        }

        $story = $this->stories->find($articleId);

        if (! $story instanceof StoryData) {
            return false;
        }

        if ($user->can(Permission::ContentEditAny->value) || $story->createdBy === $user->id || in_array($user->id, $story->authorUserIds, true)) {
            return true;
        }

        $desk = $this->desks->stages([$articleId])[$articleId]->deskId ?? null;

        return $desk !== null && in_array($desk, $this->desks->of($user->id), true);
    }

    /** Starting, ending and summarising coverage: those who may edit any story. */
    public function canRun(User $user, int $articleId): bool
    {
        return $this->canPost($user, $articleId) && ($user->can(Permission::ContentEditAny->value) || $this->stories->canEdit($user, $articleId));
    }
}
