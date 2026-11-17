<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Models\User;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Data\StoryMoved;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a story to another stage of its desk's workflow. Sending it back
 * needs a note (the writer must know why) and withdraws the sign-offs, which
 * belong to the version that was signed.
 */
final readonly class MoveStory
{
    public function __construct(private Workflows $workflows) {}

    public function handle(int $articleId, Stage $to, User $user, ?string $note = null, string $event = 'moved'): void
    {
        $state = $this->workflows->state($articleId, $user);
        $refusal = $this->workflows->moveRefusal($user, $state, $to);

        if ($refusal !== null) {
            throw ValidationException::withMessages(['stage' => $refusal]);
        }

        $back = $this->workflows->isBack($state, $to);
        $note = is_string($note) && trim($note) !== '' ? trim($note) : null;

        if ($back && $note === null) {
            throw ValidationException::withMessages(['note' => __('editorial.refusals.note_needed')]);
        }

        $from = $state->stage_id;

        DB::transaction(static function () use ($state, $to, $user, $note, $back, $from, $articleId, $event): void {
            $state->update(['stage_id' => $to->id]);

            if ($back && $to->kind !== StageKind::Ready) {
                Signoff::query()->where('article_id', $articleId)->delete();
            }

            Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $from, 'to_stage_id' => $to->id, 'event' => $event, 'user_id' => $user->id, 'note' => $note, 'created_at' => now()]);
        });

        event(new StoryMoved($articleId, $from, $to->id, $to->kind, $user->id, $back));
    }
}
