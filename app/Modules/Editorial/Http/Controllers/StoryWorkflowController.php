<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Actions\AddNote;
use App\Modules\Editorial\Actions\ChangeDesk;
use App\Modules\Editorial\Actions\MoveStory;
use App\Modules\Editorial\Actions\SignCheck;
use App\Modules\Editorial\Actions\WithdrawSignoff;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Note;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The workflow buttons of the story editor. Every action checks the workflow's rules itself. */
final class StoryWorkflowController
{
    public function move(Request $request, MoveStory $move, int $story): RedirectResponse
    {
        $request->validate(['stage_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:2000']]);
        $move->handle($this->story($story), Stage::query()->findOrFail($request->integer('stage_id')), $this->user($request), $request->string('note')->value());

        return $this->back($story, __('editorial.moved'));
    }

    public function sign(Request $request, SignCheck $sign, int $story, Check $check): RedirectResponse
    {
        $sign->handle($this->story($story), $check, $this->user($request));

        return $this->back($story, __('editorial.signed'));
    }

    public function withdraw(Request $request, WithdrawSignoff $withdraw, int $story, Check $check): RedirectResponse
    {
        $withdraw->handle($this->story($story), $check, $this->user($request));

        return $this->back($story, __('editorial.withdrawn'));
    }

    public function desk(Request $request, ChangeDesk $change, int $story): RedirectResponse
    {
        $request->validate(['desk_id' => ['required', 'integer']]);
        $change->handle($this->story($story), Desk::query()->findOrFail($request->integer('desk_id')), $this->user($request));

        return $this->back($story, __('editorial.desk_changed'));
    }

    public function note(Request $request, AddNote $add, int $story): RedirectResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $add->handle($this->story($story), $this->user($request), $request->string('body')->value());

        return $this->back($story, __('editorial.note_added'));
    }

    public function resolve(Request $request, Workflows $workflows, int $story, Note $note): RedirectResponse
    {
        abort_unless($note->article_id === $this->story($story) && $workflows->canWork($this->user($request), $workflows->state($story)), 403);
        $note->update(['resolved_at' => now()]);

        return $this->back($story, __('editorial.note_resolved'));
    }

    private function story(int $id): int
    {
        abort_unless(resolve(Stories::class)->find($id) instanceof StoryData, 404);

        return $id;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function back(int $story, mixed $message): RedirectResponse
    {
        return to_route('admin.content.articles.edit', $story)->with('status', is_string($message) ? $message : '');
    }
}
