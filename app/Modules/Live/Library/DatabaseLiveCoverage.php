<?php

declare(strict_types=1);

namespace App\Modules\Live\Library;

use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Live\Data\LiveData;
use App\Modules\Live\Data\LivePostData;
use App\Modules\Live\Models\Coverage;
use App\Modules\Live\Models\Post;
use Illuminate\Database\Eloquent\Builder;

final readonly class DatabaseLiveCoverage implements LiveCoverage
{
    public function for(int $articleId, ?bool $newestFirst = null, int $perPage = 20, ?int $before = null): ?LiveData
    {
        $coverage = Coverage::query()->find($articleId);

        if (! $coverage instanceof Coverage) {
            return null;
        }

        $newestFirst ??= $coverage->ended_at === null;
        $query = Post::query()->with('user:id,name')->where('article_id', $articleId)->where('is_pinned', false);
        $page = (clone $query)
            ->when($before !== null, static fn (Builder $q): Builder => $newestFirst ? $q->where('id', '<', $before) : $q->where('id', '>', $before))
            ->orderBy('published_at', $newestFirst ? 'desc' : 'asc')->orderBy('id', $newestFirst ? 'desc' : 'asc')
            ->limit($perPage + 1)->get();
        $posts = array_map($this->data(...), array_values($page->take($perPage)->all()));
        $all = Post::query()->where('article_id', $articleId);
        $pinned = Post::query()->with('user:id,name')->where('article_id', $articleId)->where('is_pinned', true)->latest('published_at')->first();
        $last = $posts === [] ? null : $posts[count($posts) - 1]->id;

        return new LiveData(
            isLive: $coverage->isLive(),
            startedAt: $coverage->started_at,
            endedAt: $coverage->ended_at,
            summary: array_values(array_filter(array_map(trim(...), explode("\n", (string) $coverage->summary)), static fn (string $line): bool => $line !== '')),
            wrapupUrl: $coverage->wrapup_url,
            count: (clone $all)->count(),
            updatedAt: Post::query()->where('article_id', $articleId)->latest('published_at')->first()?->published_at,
            pinned: $pinned instanceof Post ? $this->data($pinned) : null,
            keyMoments: array_map($this->data(...), array_values(Post::query()->with('user:id,name')->where('article_id', $articleId)->where('is_key', true)->latest('published_at')->limit(8)->get()->all())),
            posts: $posts,
            newestFirst: $newestFirst,
            older: $page->count() > $perPage && $last !== null ? (clone $query)->where('id', $newestFirst ? '<' : '>', $last)->count() : 0,
        );
    }

    public function since(int $articleId, int $afterId): array
    {
        return array_map($this->data(...), array_values(Post::query()->with('user:id,name')->where('article_id', $articleId)->where('id', '>', $afterId)->where('is_pinned', false)->latest('published_at')->limit(50)->get()->all()));
    }

    public function liveAmong(array $articleIds): array
    {
        if ($articleIds === []) {
            return [];
        }

        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, Coverage::query()->whereIn('article_id', $articleIds)->whereNotNull('started_at')->whereNull('ended_at')->pluck('article_id')->all()));
    }

    private function data(Post $post): LivePostData
    {
        return new LivePostData(
            id: $post->id,
            headline: $post->headline,
            body: $post->body,
            flag: $post->flag,
            isKey: $post->is_key,
            isPinned: $post->is_pinned,
            author: $post->byline ?? ($post->user !== null ? $post->user->name : ''),
            publishedAt: $post->published_at,
            editedAt: $post->edited_at,
        );
    }
}
