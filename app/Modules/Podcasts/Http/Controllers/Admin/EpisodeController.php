<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Podcasts\Actions\SaveEpisode;
use App\Modules\Podcasts\Models\Episode;
use App\Modules\Podcasts\Models\Podcast;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A show's episodes: upload, change, publish, remove. */
final readonly class EpisodeController
{
    /** Below the 64 MB the web server takes per request. */
    public const int MAX_KB = 61_440;

    public function store(Request $request, SaveEpisode $save, Stories $stories, Podcast $podcast): RedirectResponse
    {
        $episode = $save->handle($podcast, null, $this->validated($request, $stories, true), $this->upload($request), $this->user($request));

        return to_route('admin.podcasts.edit', $podcast)->with('status', __($episode->published_at === null ? 'podcasts.episode.saved_draft' : 'podcasts.episode.added', ['title' => $episode->title]));
    }

    public function edit(Podcast $podcast, Episode $episode): View
    {
        abort_unless($episode->podcast_id === $podcast->id, 404);

        return view('podcasts.episode', ['podcast' => $podcast, 'episode' => $episode]);
    }

    /** The audio for the newsroom, drafts included. */
    public function audio(Podcast $podcast, Episode $episode): BinaryFileResponse
    {
        abort_unless($episode->podcast_id === $podcast->id && Storage::disk(SaveEpisode::DISK)->exists($episode->audio_path), 404);

        return response()->file(Storage::disk(SaveEpisode::DISK)->path($episode->audio_path), ['Content-Type' => $episode->audio_mime, 'Cache-Control' => 'private, no-store']);
    }

    public function update(Request $request, SaveEpisode $save, Stories $stories, Podcast $podcast, Episode $episode): RedirectResponse
    {
        abort_unless($episode->podcast_id === $podcast->id, 404);
        $save->handle($podcast, $episode, $this->validated($request, $stories, false), $this->upload($request), $this->user($request));

        return to_route('admin.podcasts.edit', $podcast)->with('status', __('podcasts.episode.saved', ['title' => $episode->title]));
    }

    public function destroy(Request $request, Podcast $podcast, Episode $episode): RedirectResponse
    {
        abort_unless($episode->podcast_id === $podcast->id, 404);
        Storage::disk(SaveEpisode::DISK)->delete($episode->audio_path);
        activity('podcasts')->causedBy($request->user())->withProperties(['podcast' => $podcast->title, 'title' => $episode->title])->log('episode removed');
        $episode->delete();

        return to_route('admin.podcasts.edit', $podcast)->with('status', __('podcasts.episode.removed', ['title' => $episode->title]));
    }

    /** "1:02:03", "62:03" or "3723" to seconds. */
    public static function seconds(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        $seconds = 0;

        foreach (explode(':', $value) as $part) {
            $seconds = $seconds * 60 + (int) $part;
        }

        return $seconds > 0 ? $seconds : null;
    }

    /** @return array{title: string, description: string, duration_seconds: int|null, season: int|null, number: int|null, episode_type: string, explicit: bool, article_id: int|null, published_at: CarbonImmutable|null} */
    private function validated(Request $request, Stories $stories, bool $new): array
    {
        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'audio' => [$new ? 'required' : 'nullable', 'file', 'mimetypes:'.implode(',', array_keys(Episode::AUDIO)), 'max:'.self::MAX_KB],
            'duration' => ['nullable', 'string', 'regex:/^(\d{1,2}:)?\d{1,3}:\d{2}$|^\d{1,6}$/'],
            'season' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'number' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'episode_type' => ['required', Rule::in(['full', 'trailer', 'bonus'])],
            'article_id' => ['nullable', 'integer', 'min:1'],
            'published_at' => ['nullable', 'date'],
        ]);

        $articleId = $request->filled('article_id') ? $request->integer('article_id') : null;
        validator([], [])->after(static function (Validator $validator) use ($articleId, $stories): void {
            if ($articleId !== null && ! $stories->find($articleId) instanceof StoryData) {
                $validator->errors()->add('article_id', __('podcasts.episode.no_story'));
            }
        })->validate();

        $tz = config()->string('app.timezone');

        return [
            'title' => $request->string('title')->trim()->value(),
            'description' => $request->string('description')->trim()->value(),
            'duration_seconds' => self::seconds($request->string('duration')->trim()->value()),
            'season' => $request->filled('season') ? $request->integer('season') : null,
            'number' => $request->filled('number') ? $request->integer('number') : null,
            'episode_type' => $request->string('episode_type')->value(),
            'explicit' => $request->boolean('explicit'),
            'article_id' => $articleId,
            'published_at' => $request->filled('published_at') ? CarbonImmutable::parse($request->string('published_at')->value(), $tz)->utc() : null,
        ];
    }

    private function upload(Request $request): ?UploadedFile
    {
        $audio = $request->file('audio');

        return $audio instanceof UploadedFile ? $audio : null;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
