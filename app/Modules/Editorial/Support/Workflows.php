<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;

/**
 * The rules of the desks' workflows: where a story stands, who may move it
 * where, who may sign which check. A story gets its place the first time
 * the workflow looks at it: the writer's desk (or the first desk), first stage.
 */
final readonly class Workflows
{
    public function __construct(private Stories $stories) {}

    public function state(int $articleId, ?User $user = null): StoryWorkflow
    {
        $state = StoryWorkflow::query()->with(['desk.workflow.stages', 'desk.checks', 'stage'])->find($articleId);

        if ($state instanceof StoryWorkflow) {
            return $state;
        }

        // The story's writer decides its first desk, not whoever opens it first.
        $creator = $this->stories->find($articleId)?->createdBy;
        $desk = $this->defaultDesk($creator !== null ? User::query()->find($creator) : $user);
        $first = $desk->workflow->stages->first();
        StoryWorkflow::query()->create(['article_id' => $articleId, 'desk_id' => $desk->id, 'stage_id' => $first?->id]);

        return StoryWorkflow::query()->with(['desk.workflow.stages', 'desk.checks', 'stage'])->findOrFail($articleId);
    }

    /** The first active desk the user belongs to, or the newsroom's first desk. */
    public function defaultDesk(?User $user): Desk
    {
        $desks = Desk::query()->with('workflow.stages')->where('is_active', true)->orderBy('position')->orderBy('id');
        $mine = $user instanceof User ? (clone $desks)->whereHas('members', static fn (Builder $q) => $q->whereKey($user->id))->first() : null;

        return $mine ?? $desks->firstOrFail();
    }

    /** @return Collection<int, Stage> the desk's stages in order */
    public function stages(StoryWorkflow $state): Collection
    {
        return $state->desk->workflow->stages;
    }

    /** @return Collection<int, Signoff> keyed by check id */
    public function signoffs(int $articleId): Collection
    {
        return Signoff::query()->with('user:id,name')->where('article_id', $articleId)->get()->keyBy('check_id');
    }

    public function allSigned(StoryWorkflow $state): bool
    {
        $signed = $this->signoffs($state->article_id);

        return $state->desk->checks->every(static fn (Check $check): bool => $signed->has($check->id));
    }

    public function isMember(User $user, Desk $desk): bool
    {
        return $desk->members()->whereKey($user->id)->exists();
    }

    public function isDeskEditor(User $user, Desk $desk): bool
    {
        return $desk->members()->whereKey($user->id)->wherePivot('is_editor', true)->exists();
    }

    /** Whoever may edit the story, a desk editor or someone who may override works on it. */
    public function canWork(User $user, StoryWorkflow $state): bool
    {
        return $this->stories->canEdit($user, $state->article_id) || $this->isDeskEditor($user, $state->desk) || $user->can(Permission::EditorialOverride->value);
    }

    /**
     * Null when the user may move the story to that stage, otherwise why not.
     */
    public function moveRefusal(User $user, StoryWorkflow $state, Stage $to): ?string
    {
        if ($to->workflow_id !== $state->desk->workflow_id || $to->id === $state->stage_id) {
            return $this->say('editorial.refusals.not_here');
        }

        if (! $this->canWork($user, $state)) {
            return $this->say('editorial.refusals.not_yours');
        }

        $roles = array_map(intval(...), $to->entry_role_ids ?? []);

        if ($roles !== [] && ! $user->roles()->whereKey($roles)->exists() && ! $user->can(Permission::EditorialOverride->value)) {
            return $this->say('editorial.refusals.role', ['stage' => $to->label()]);
        }

        if ($to->kind === StageKind::Ready && ! $this->allSigned($state)) {
            return $this->say('editorial.refusals.unsigned');
        }

        if ($to->kind === StageKind::Ready && $state->desk->checks->isEmpty() && ! $this->isDeskEditor($user, $state->desk) && ! $user->can(Permission::ContentPublish->value)) {
            return $this->say('editorial.refusals.editor_only');
        }

        return null;
    }

    /**
     * Null when the user may sign the check: one of its roles, or a desk
     * editor when it names none. Nobody signs off their own story.
     */
    public function signRefusal(User $user, StoryWorkflow $state, Check $check): ?string
    {
        if ($check->desk_id !== $state->desk_id) {
            return $this->say('editorial.refusals.not_here');
        }

        $override = $user->can(Permission::EditorialOverride->value);
        $story = $this->stories->find($state->article_id);

        if ($story instanceof StoryData && ! $override && ($story->createdBy === $user->id || in_array($user->id, $story->authorUserIds, true))) {
            return $this->say('editorial.refusals.own_story');
        }

        $roles = array_map(intval(...), $check->role_ids ?? []);
        $allowed = $roles === [] ? $this->isDeskEditor($user, $state->desk) : $user->roles()->whereKey($roles)->exists();

        return $allowed || $override ? null : $this->say('editorial.refusals.cannot_sign');
    }

    /** @return list<Stage> the stages the user may move the story to now */
    public function moves(User $user, StoryWorkflow $state): array
    {
        return array_values($this->stages($state)->filter(fn (Stage $stage): bool => $this->moveRefusal($user, $state, $stage) === null)->all());
    }

    public function isBack(StoryWorkflow $state, Stage $to): bool
    {
        return $to->position < ($state->stage->position ?? 0);
    }

    /** @param array<string, string> $replace */
    private function say(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }
}
