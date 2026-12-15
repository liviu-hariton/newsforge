<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Http\Controllers;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Models\FediversePost;
use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The edition accounts as other servers read them: the account, its latest posts, its follower count (never the
 * list) and each post. A browser asking for any of them is sent to the page on the site instead.
 */
final readonly class ActorController
{
    public const int OUTBOX_SIZE = 20;

    public function __construct(private Accounts $accounts, private Editions $editions, private Articles $articles) {}

    public function show(Request $request, string $username): JsonResponse|RedirectResponse
    {
        $locale = $this->locale($username);

        if (! $this->wantsActivity($request)) {
            return redirect()->to(url($this->editions->prefix($locale) ?: '/'));
        }

        return $this->activity($this->accounts->actor($locale));
    }

    public function outbox(string $username): JsonResponse
    {
        $locale = $this->locale($username);
        $posts = FediversePost::query()->where('locale', $locale)->whereNull('withdrawn_at');
        $ids = [];

        foreach ((clone $posts)->latest('id')->limit(self::OUTBOX_SIZE)->pluck('article_id') as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        $items = [];

        foreach ($this->articles->many($ids) as $article) {
            $create = $this->accounts->create($article);
            unset($create['@context']);
            $items[] = $create;
        }

        return $this->activity([
            '@context' => 'https://www.w3.org/ns/activitystreams',
            'id' => route('fediverse.outbox', $username),
            'type' => 'OrderedCollection',
            'totalItems' => $posts->count(),
            'orderedItems' => $items,
        ]);
    }

    public function followers(string $username): JsonResponse
    {
        $locale = $this->locale($username);

        return $this->activity([
            '@context' => 'https://www.w3.org/ns/activitystreams',
            'id' => route('fediverse.followers', $username),
            'type' => 'OrderedCollection',
            'totalItems' => FediverseFollower::query()->where('locale', $locale)->count(),
        ]);
    }

    public function note(Request $request, int $article): JsonResponse|RedirectResponse
    {
        abort_unless($this->accounts->enabled(), 404);
        $post = FediversePost::query()->where('article_id', $article)->first();
        $summary = $post !== null && $post->withdrawn_at === null ? $this->articles->find($article) : null;

        if (! $summary instanceof ArticleSummary) {
            abort_if($post === null, 404);

            return $this->activity(['@context' => 'https://www.w3.org/ns/activitystreams', 'id' => $this->accounts->noteId($article), 'type' => 'Tombstone'], 410);
        }

        if (! $this->wantsActivity($request)) {
            return redirect()->to($summary->url);
        }

        return $this->activity(['@context' => 'https://www.w3.org/ns/activitystreams', ...$this->accounts->note($summary)]);
    }

    private function locale(string $username): string
    {
        $locale = $this->accounts->enabled() ? $this->accounts->locale($username) : null;
        abort_if($locale === null, 404);

        return $locale;
    }

    private function wantsActivity(Request $request): bool
    {
        $accept = (string) $request->header('accept');

        return str_contains($accept, 'application/activity+json') || str_contains($accept, 'application/ld+json') || str_contains($accept, 'application/json');
    }

    /** @param array<string, mixed> $document */
    private function activity(array $document, int $status = 200): JsonResponse
    {
        return response()->json($document, $status, ['Content-Type' => 'application/activity+json; charset=utf-8', 'Vary' => 'Accept', 'Cache-Control' => 'public, max-age=300'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
