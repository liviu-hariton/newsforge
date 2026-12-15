<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Podcasts\Actions\SavePodcast;
use App\Modules\Podcasts\Models\Podcast;
use App\Modules\Podcasts\Support\Categories;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin → Podcasts (podcasts.manage): the shows, each with its feed. */
final readonly class PodcastController
{
    public function index(Editions $editions): View
    {
        return view('podcasts.index', [
            'podcasts' => Podcast::query()->withCount(['episodes', 'published'])->orderBy('title')->get(),
            'categories' => Categories::ALL,
            'editions' => $editions->enabled(),
            'default' => $editions->default(),
        ]);
    }

    public function store(Request $request, SavePodcast $save, Editions $editions): RedirectResponse
    {
        $podcast = $save->handle(null, $this->validated($request, $editions, null), $this->cover($request), $this->user($request));

        return to_route('admin.podcasts.edit', $podcast)->with('status', __('podcasts.admin.added', ['title' => $podcast->title]));
    }

    public function edit(Podcast $podcast, Editions $editions): View
    {
        return view('podcasts.edit', [
            'podcast' => $podcast,
            'episodes' => $podcast->episodes()->orderByRaw('published_at is null desc')->latest('published_at')->orderByDesc('id')->paginate(30),
            'categories' => Categories::ALL,
            'editions' => $editions->enabled(),
            'default' => $editions->default(),
        ]);
    }

    public function update(Request $request, SavePodcast $save, Editions $editions, Podcast $podcast): RedirectResponse
    {
        $save->handle($podcast, $this->validated($request, $editions, $podcast), $this->cover($request), $this->user($request));

        return to_route('admin.podcasts.edit', $podcast)->with('status', __('podcasts.admin.saved'));
    }

    public function destroy(Request $request, Podcast $podcast): RedirectResponse
    {
        foreach ($podcast->episodes()->get(['id', 'audio_path']) as $episode) {
            Storage::disk('local')->delete($episode->audio_path);
        }

        if ($podcast->cover_path !== null) {
            Storage::disk('public')->delete($podcast->cover_path);
        }

        activity('podcasts')->causedBy($request->user())->withProperties(['title' => $podcast->title])->log('podcast removed');
        $podcast->delete();

        return to_route('admin.podcasts.index')->with('status', __('podcasts.admin.removed', ['title' => $podcast->title]));
    }

    /** @return array{slug: string, title: string, description: string, author: string, owner_email: string|null, language: string, category: string, explicit: bool, type: string, is_active: bool} */
    private function validated(Request $request, Editions $editions, ?Podcast $podcast): array
    {
        $request->merge(['slug' => Str::slug($request->string('slug')->trim()->value() ?: $request->string('title')->value())]);
        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:120', Rule::unique('podcasts', 'slug')->ignore($podcast?->id)],
            'description' => ['required', 'string', 'max:4000'],
            'author' => ['required', 'string', 'max:200'],
            'owner_email' => ['nullable', 'email', 'max:254'],
            'language' => ['required', Rule::in($editions->enabled())],
            'category' => ['required', Rule::in(Categories::ALL)],
            'type' => ['required', Rule::in(['episodic', 'serial'])],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:10240', 'dimensions:min_width=1400,min_height=1400,max_width=3000,max_height=3000,ratio=1'],
        ]);

        return [
            'slug' => $request->string('slug')->value(),
            'title' => $request->string('title')->trim()->value(),
            'description' => $request->string('description')->trim()->value(),
            'author' => $request->string('author')->trim()->value(),
            'owner_email' => $request->filled('owner_email') ? $request->string('owner_email')->trim()->value() : null,
            'language' => $request->string('language')->value(),
            'category' => $request->string('category')->value(),
            'explicit' => $request->boolean('explicit'),
            'type' => $request->string('type')->value(),
            'is_active' => ! $podcast instanceof Podcast || $request->boolean('is_active'),
        ];
    }

    private function cover(Request $request): ?UploadedFile
    {
        $cover = $request->file('cover');

        return $cover instanceof UploadedFile ? $cover : null;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
