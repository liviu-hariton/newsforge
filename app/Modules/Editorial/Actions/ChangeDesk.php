<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Models\User;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hands a story to another desk. It keeps its kind of stage (a story in
 * editing stays in editing) and loses its sign-offs: the new desk signs its
 * own checks.
 */
final readonly class ChangeDesk
{
    public function __construct(private Workflows $workflows) {}

    public function handle(int $articleId, Desk $desk, User $user): void
    {
        $state = $this->workflows->state($articleId, $user);

        if (! $desk->is_active || ! $this->workflows->canWork($user, $state)) {
            throw ValidationException::withMessages(['desk' => __('editorial.refusals.not_yours')]);
        }

        if ($desk->id === $state->desk_id) {
            return;
        }

        $stages = $desk->workflow()->firstOrFail()->stages()->get();
        $kind = $state->stage?->kind;
        $stage = $stages->first(static fn (Stage $s): bool => $s->kind === $kind) ?? $stages->first();

        DB::transaction(static function () use ($state, $desk, $stage, $user, $articleId): void {
            $from = $state->stage_id;
            $state->update(['desk_id' => $desk->id, 'stage_id' => $stage?->id]);
            Signoff::query()->where('article_id', $articleId)->delete();
            Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $from, 'to_stage_id' => $stage?->id, 'event' => 'desk', 'user_id' => $user->id, 'note' => $desk->label(), 'created_at' => now()]);
        });
    }
}
