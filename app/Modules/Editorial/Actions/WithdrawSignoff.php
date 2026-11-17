<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Withdraws a sign-off (the signer's own, or anyone's with the override). A ready story goes back to sign-off. */
final readonly class WithdrawSignoff
{
    public function __construct(private Workflows $workflows) {}

    public function handle(int $articleId, Check $check, User $user): void
    {
        $state = $this->workflows->state($articleId, $user);
        $signoff = Signoff::query()->where('article_id', $articleId)->where('check_id', $check->id)->first();

        if (! $signoff instanceof Signoff) {
            return;
        }

        if ($signoff->user_id !== $user->id && ! $user->can(Permission::EditorialOverride->value)) {
            throw ValidationException::withMessages(['check' => __('editorial.refusals.not_your_signoff')]);
        }

        DB::transaction(function () use ($state, $signoff, $check, $user, $articleId): void {
            $from = $state->stage_id;
            $signoff->delete();
            $back = $state->stage?->kind === StageKind::Ready ? $this->workflows->stages($state)->first(static fn (Stage $stage): bool => $stage->kind === StageKind::Signoff) : null;

            if ($back instanceof Stage) {
                $state->update(['stage_id' => $back->id]);
            }

            Transition::query()->create(['article_id' => $articleId, 'from_stage_id' => $from, 'to_stage_id' => $back->id ?? $state->stage_id, 'event' => 'unsigned', 'user_id' => $user->id, 'note' => $check->text(), 'created_at' => now()]);
        });
    }
}
