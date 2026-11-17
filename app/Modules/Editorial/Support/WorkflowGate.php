<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\PublishGate;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Transition;

/**
 * On a desk that enforces sign-off, only a ready story may be published or
 * scheduled. Someone with the override may publish anyway; the history
 * records that they did.
 */
final readonly class WorkflowGate implements PublishGate
{
    public function __construct(private Workflows $workflows) {}

    public function refusal(User $user, int $articleId): ?string
    {
        $state = $this->workflows->state($articleId, $user);

        // Ready and every check signed: a stage alone is not proof (a desk change, an edit after sign-off).
        if (! $state->desk->enforce_signoff || ($state->stage?->kind === StageKind::Ready && $this->workflows->allSigned($state))) {
            return null;
        }

        if ($user->can(Permission::EditorialOverride->value)) {
            Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $state->stage_id, 'to_stage_id' => $state->stage_id, 'event' => 'override', 'user_id' => $user->id, 'note' => null, 'created_at' => now()]);

            return null;
        }

        $text = __('editorial.refusals.not_ready', ['desk' => $state->desk->label()]);

        return is_string($text) ? $text : 'not ready';
    }
}
