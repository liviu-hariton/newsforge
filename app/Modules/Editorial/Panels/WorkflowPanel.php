<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Panels;

use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Note;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Contracts\View\View;

/** The workflow in the story editor (mockups/ScreenEditor): stages, desk, sign-offs, notes. */
final readonly class WorkflowPanel implements EditorPanel
{
    public function __construct(private Workflows $workflows, private Stories $stories) {}

    public function header(int $articleId, User $user): View
    {
        return view('editorial.presence', [
            'articleId' => $articleId,
            'me' => $user->id,
            'canEdit' => $this->stories->canEdit($user, $articleId),
            'realtime' => config('broadcasting.default') === 'reverb',
        ]);
    }

    public function panel(int $articleId, User $user): ?View
    {
        $story = $this->stories->find($articleId);

        if (! $story instanceof StoryData) {
            return null;
        }

        $state = $this->workflows->state($articleId, $user);
        $signoffs = $this->workflows->signoffs($articleId);

        return view('editorial.panel', [
            'story' => $story,
            'state' => $state,
            'stages' => $this->workflows->stages($state),
            'moves' => collect($this->workflows->moves($user, $state))->keyBy('id'),
            'checks' => $state->desk->checks->map(fn (Check $check): array => [
                'check' => $check,
                'signoff' => $signoffs->get($check->id),
                'canSign' => $this->workflows->signRefusal($user, $state, $check) === null,
                'canWithdraw' => ($signoffs->get($check->id)?->user_id === $user->id) || $user->can('editorial.override'),
            ])->all(),
            'signed' => $signoffs->count(),
            'desks' => Desk::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get(),
            'canWork' => $this->workflows->canWork($user, $state),
            'live' => in_array($story->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true),
            'notes' => Note::query()->with('user:id,name')->where('article_id', $articleId)->whereNull('resolved_at')->latest()->limit(20)->get(),
            'history' => Transition::query()->with(['user:id,name', 'to'])->where('article_id', $articleId)->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function forms(int $articleId, User $user): View
    {
        return view('editorial.panel-forms', ['articleId' => $articleId]);
    }
}
