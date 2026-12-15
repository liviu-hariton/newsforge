<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Http\Controllers;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Podcasts\Actions\SaveEpisode;
use App\Modules\Podcasts\Models\Episode;
use App\Modules\Podcasts\Models\Podcast;
use App\Modules\Podcasts\Support\PodcastFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The public side of podcasts: the shows, a show with its episodes, an
 * episode, the RSS feed, and the audio itself (with byte ranges, which
 * podcast apps need). Episodes before their time do not exist here.
 */
final readonly class PodcastPageController
{
    public const int PER_PAGE = 20;

    public function index(StructuredData $schema): View
    {
        $podcasts = Podcast::query()->live()->whereHas('published')->orderBy('title')->get();

        return view('public.podcasts.index', ['podcasts' => $podcasts, 'jsonLd' => $schema->collection(__('podcasts.public.title'), url('podcast'), null)]);
    }

    public function show(Request $request, StructuredData $schema, string $slug): View|RedirectResponse
    {
        $podcast = $this->podcast($slug);
        $page = max(1, $request->integer('page', 1));
        $total = $podcast->published()->count();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        abort_if($page > $pages, 404);

        $episodes = $podcast->published()->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE)->get()->each(static fn (Episode $e): Episode => $e->setRelation('podcast', $podcast));

        return view('public.podcasts.show', [
            'podcast' => $podcast,
            'episodes' => $episodes,
            'page' => $page,
            'pages' => $pages,
            'jsonLd' => $schema->podcastSeries($podcast->title, $podcast->url(), Str::limit($podcast->description, 300), $podcast->coverUrl(), $podcast->author, $podcast->feedUrl()),
        ]);
    }

    public function episode(StructuredData $schema, Articles $articles, string $slug, string $key): View|RedirectResponse
    {
        $id = (int) $key;
        $podcast = $this->podcast($slug);
        $episode = $podcast->published()->whereKey($id)->first();
        abort_unless($episode instanceof Episode, 404);
        $episode->setRelation('podcast', $podcast);

        if (url()->current() !== $episode->url()) {
            return redirect()->to($episode->url(), 301);
        }

        return view('public.podcasts.episode', [
            'podcast' => $podcast,
            'episode' => $episode,
            'story' => $episode->article_id === null ? null : $articles->find($episode->article_id),
            'jsonLd' => $schema->podcastEpisode($episode->title, $episode->url(), Str::limit($episode->description, 300), $episode->published_at, $episode->duration_seconds, $episode->audioUrl(), $episode->audio_mime, $podcast->title, $podcast->url()),
        ]);
    }

    public function feed(PodcastFeed $feed, string $slug): Response
    {
        return response($feed->xml($this->podcast($slug)), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=300']);
    }

    public function audio(string $slug, int $id): BinaryFileResponse
    {
        $podcast = $this->podcast($slug);
        $episode = $podcast->published()->whereKey($id)->first();
        abort_unless($episode instanceof Episode && Storage::disk(SaveEpisode::DISK)->exists($episode->audio_path), 404);

        return response()->file(Storage::disk(SaveEpisode::DISK)->path($episode->audio_path), [
            'Content-Type' => $episode->audio_mime === 'audio/x-m4a' ? 'audio/mp4' : $episode->audio_mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function podcast(string $slug): Podcast
    {
        $podcast = Podcast::query()->live()->where('slug', $slug)->first();
        abort_unless($podcast instanceof Podcast, 404);

        return $podcast;
    }
}
