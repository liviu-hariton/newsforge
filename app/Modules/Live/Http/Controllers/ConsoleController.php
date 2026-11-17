<?php

declare(strict_types=1);

namespace App\Modules\Live\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Live\Actions\RunCoverage;
use App\Modules\Live\Actions\SavePost;
use App\Modules\Live\Data\PostFlag;
use App\Modules\Live\Models\Coverage;
use App\Modules\Live\Models\Post;
use App\Modules\Live\Support\LiveRules;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The live console (mockups/AdminEditorial › Live blog console). */
final class ConsoleController
{
    public function show(Request $request, Stories $stories, LiveRules $rules, SlugRegistry $slugs, int $story): View
    {
        $user = $this->user($request);
        $data = $this->story($stories, $story);
        abort_unless($rules->canPost($user, $story), 403);

        return view('live.console', [
            'story' => $data,
            'coverage' => Coverage::query()->find($story),
            'posts' => Post::query()->with('user:id,name')->where('article_id', $story)->latest('published_at')->latest('id')->limit(100)->get(),
            'count' => Post::query()->where('article_id', $story)->count(),
            'flags' => PostFlag::cases(),
            'canRun' => $rules->canRun($user, $story),
            'url' => $slugs->url('article', $story, $data->locale),
        ]);
    }

    public function start(Request $request, RunCoverage $run, LiveRules $rules, int $story): RedirectResponse
    {
        abort_unless($rules->canRun($this->user($request), $story), 403);
        $run->start($story);

        return $this->back($story, __('live.started'));
    }

    public function end(Request $request, RunCoverage $run, LiveRules $rules, int $story): RedirectResponse
    {
        abort_unless($rules->canRun($this->user($request), $story), 403);
        $request->boolean('resume') ? $run->resume($story) : $run->end($story);

        return $this->back($story, $request->boolean('resume') ? __('live.resumed') : __('live.ended'));
    }

    public function summary(Request $request, RunCoverage $run, LiveRules $rules, int $story): RedirectResponse
    {
        abort_unless($rules->canRun($this->user($request), $story), 403);
        $request->validate(['summary' => ['nullable', 'string', 'max:2000'], 'wrapup_url' => ['nullable', 'url:https,http', 'max:500']]);
        $run->summarise($story, $request->string('summary')->value(), $request->string('wrapup_url')->value());

        return $this->back($story, __('live.summary_saved'));
    }

    public function post(Request $request, SavePost $save, LiveRules $rules, int $story): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($rules->canPost($user, $story) && Coverage::query()->whereKey($story)->exists(), 403);
        $save->handle(new Post, $story, $this->validated($request), $user->id);

        return $this->back($story, __('live.posted'));
    }

    public function update(Request $request, SavePost $save, LiveRules $rules, int $story, Post $post): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($post->article_id === $story && $rules->canPost($user, $story), 403);
        $save->handle($post, $story, $this->validated($request), $user->id);

        return $this->back($story, __('live.updated'));
    }

    public function destroy(Request $request, LiveRules $rules, int $story, Post $post): RedirectResponse
    {
        abort_unless($post->article_id === $story && $rules->canRun($this->user($request), $story), 403);
        $post->delete();

        return $this->back($story, __('live.deleted'));
    }

    /** @return array{headline: ?string, body: string, flag: ?string, is_key: bool, is_pinned: bool, byline: ?string} */
    private function validated(Request $request): array
    {
        $request->validate([
            'headline' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'flag' => ['nullable', Rule::enum(PostFlag::class)],
            'byline' => ['nullable', 'string', 'max:160'],
        ]);

        return [
            'headline' => $request->filled('headline') ? $request->string('headline')->value() : null,
            'body' => $request->string('body')->value(),
            'flag' => $request->filled('flag') ? $request->string('flag')->value() : null,
            'is_key' => $request->boolean('is_key'),
            'is_pinned' => $request->boolean('is_pinned'),
            'byline' => $request->filled('byline') ? $request->string('byline')->value() : null,
        ];
    }

    private function story(Stories $stories, int $id): StoryData
    {
        $story = $stories->find($id);
        abort_unless($story instanceof StoryData, 404);

        return $story;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function back(int $story, mixed $message): RedirectResponse
    {
        return to_route('admin.live.console', $story)->with('status', is_string($message) ? $message : '');
    }
}
