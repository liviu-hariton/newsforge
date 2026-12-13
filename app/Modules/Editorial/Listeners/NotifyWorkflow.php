<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Listeners;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Data\StoryMoved;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use Illuminate\Support\Facades\DB;

/**
 * Tells the right people when a story moves: those who sign off when it
 * waits for them, the writers when it is sent back (with the note), the desk
 * editors when it is ready.
 */
final readonly class NotifyWorkflow
{
    public function __construct(private StaffNotifier $notifier, private Stories $stories) {}

    public function handle(StoryMoved $event): void
    {
        $story = $this->stories->find($event->articleId);
        $state = StoryWorkflow::query()->with('desk.checks')->find($event->articleId);

        if (! $story instanceof StoryData || ! $state instanceof StoryWorkflow) {
            return;
        }

        $editors = array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, DB::table('desk_user')->where('desk_id', $state->desk_id)->where('is_editor', true)->pluck('user_id')->all());
        $writers = array_values(array_filter([$story->createdBy, ...$story->authorUserIds]));

        if ($event->back) {
            $note = Transition::query()->where('article_id', $event->articleId)->where('event', 'moved')->latest('id')->value('note');
            $this->notifier->notify($writers, AlertType::SentBack, $story->headline, is_string($note) ? $note : null, $story->editUrl, $event->userId);

            return;
        }

        if ($event->kind === StageKind::Signoff) {
            // Desk editors for the checks that name no role; the named roles' members for the rest.
            $roles = $state->desk->checks->flatMap(static fn (Check $check): array => $check->role_ids ?? [])->unique()->values()->all();
            $signers = $roles === [] ? [] : array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, DB::table('model_has_roles')->whereIn('role_id', $roles)->where('model_type', User::class)->pluck('model_id')->all());
            $recipients = array_values(array_diff([...$editors, ...$signers], $writers));
            $this->notifier->notify($recipients, AlertType::SignoffRequested, $story->headline, $state->desk->label(...), $story->editUrl, $event->userId);
        } elseif ($event->kind === StageKind::Ready) {
            $this->notifier->notify(array_values($editors), AlertType::Ready, $story->headline, $state->desk->label(...), $story->editUrl, $event->userId);
        }
    }
}
