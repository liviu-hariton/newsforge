<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Models\User;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Data\StoryMoved;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Signs one of the desk's checks for a story. The last missing sign-off
 * moves a story waiting for sign-off to the first ready stage.
 */
final readonly class SignCheck
{
    public function __construct(private Workflows $workflows) {}

    public function handle(int $articleId, Check $check, User $user): void
    {
        $state = $this->workflows->state($articleId, $user);
        $refusal = $this->workflows->signRefusal($user, $state, $check);

        if ($refusal !== null) {
            throw ValidationException::withMessages(['check' => $refusal]);
        }

        $ready = null;

        DB::transaction(function () use ($state, $check, $user, $articleId, &$ready): void {
            Signoff::query()->firstOrCreate(['article_id' => $articleId, 'check_id' => $check->id], ['user_id' => $user->id, 'created_at' => now()]);
            Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $state->stage_id, 'to_stage_id' => $state->stage_id, 'event' => 'signed', 'user_id' => $user->id, 'note' => $check->text(), 'created_at' => now()]);

            $state->refresh()->load('desk.checks', 'stage');

            if ($state->stage?->kind === StageKind::Signoff && $this->workflows->allSigned($state)) {
                $ready = $this->workflows->stages($state)->first(static fn (Stage $stage): bool => $stage->kind === StageKind::Ready);

                if ($ready instanceof Stage) {
                    Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $state->stage_id, 'to_stage_id' => $ready->id, 'event' => 'moved', 'user_id' => $user->id, 'note' => null, 'created_at' => now()]);
                    $state->update(['stage_id' => $ready->id]);
                }
            }
        });

        if ($ready instanceof Stage) {
            event(new StoryMoved($articleId, null, $ready->id, StageKind::Ready, $user->id, false));
        }
    }
}
