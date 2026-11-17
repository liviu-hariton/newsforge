<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Listeners;

use App\Modules\Content\Data\StoryContentChanged;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Models\Transition;

/**
 * Sign-offs belong to the text that was signed. When the text changes, they
 * are withdrawn and a ready story goes back to sign-off; the history says why.
 */
final readonly class WithdrawSignoffsOnEdit
{
    public function handle(StoryContentChanged $event): void
    {
        if (! Signoff::query()->where('article_id', $event->articleId)->exists()) {
            return;
        }

        $state = StoryWorkflow::query()->with(['stage', 'desk.workflow.stages'])->find($event->articleId);
        Signoff::query()->where('article_id', $event->articleId)->delete();

        if (! $state instanceof StoryWorkflow) {
            return;
        }

        $from = $state->stage_id;
        $back = $state->stage?->kind === StageKind::Ready ? $state->desk->workflow->stages->first(static fn (Stage $stage): bool => $stage->kind === StageKind::Signoff) : null;

        if ($back instanceof Stage) {
            $state->update(['stage_id' => $back->id]);
        }

        $note = __('editorial.edited_after_signoff');
        Transition::query()->create(['article_id' => $event->articleId, 'from_stage_id' => $from, 'to_stage_id' => $back->id ?? $from, 'event' => 'unsigned', 'user_id' => $event->userId, 'note' => is_string($note) ? $note : null, 'created_at' => now()]);
    }
}
