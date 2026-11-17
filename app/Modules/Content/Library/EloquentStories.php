<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Models\User;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Support\ArticleRules;

final readonly class EloquentStories implements Stories
{
    public function __construct(private SaveArticle $save) {}

    public function find(int $id): ?StoryData
    {
        $article = Article::query()->with('authors:id,user_id')->find($id);

        return $article instanceof Article ? $this->data($article) : null;
    }

    public function many(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $stories = [];

        foreach (Article::query()->with('authors:id,user_id')->whereKey($ids)->get() as $article) {
            $stories[$article->id] = $this->data($article);
        }

        return $stories;
    }

    public function unpublished(int $limit = 200): array
    {
        return array_values(Article::query()->with('authors:id,user_id')
            ->whereIn('status', [ArticleStatus::Draft, ArticleStatus::Scheduled])
            ->latest('updated_at')->limit($limit)->get()
            ->map(fn (Article $article): StoryData => $this->data($article))->all());
    }

    public function start(string $headline, ?string $standfirst, string $locale, int $createdBy, ?int $writerUserId): int
    {
        $author = $writerUserId === null ? null : Author::query()->where('user_id', $writerUserId)->value('id');
        $article = $this->save->handle(new Article, [
            'headline' => $headline,
            'standfirst' => $standfirst,
            'body' => null,
            'locale' => $locale,
            'author_ids' => is_numeric($author) ? [(int) $author] : [],
        ], $createdBy);

        return $article->id;
    }

    public function canEdit(User $user, int $id): bool
    {
        $article = Article::query()->with('authors:id,user_id')->find($id);

        return $article instanceof Article && ArticleRules::canEdit($user, $article);
    }

    private function data(Article $article): StoryData
    {
        return new StoryData(
            id: $article->id,
            locale: $article->locale,
            headline: $article->headline,
            status: $article->status,
            categoryId: $article->category_id,
            createdBy: $article->created_by,
            authorUserIds: array_values(array_filter($article->authors->map(static fn (Author $author): ?int => $author->user_id)->all())),
            wordCount: $article->word_count,
            publishedAt: $article->published_at,
            updatedAt: $article->updated_at ?? now()->toImmutable(),
            editUrl: route('admin.content.articles.edit', $article),
            isEmbargo: $article->is_embargo,
            tagIds: $article->tagIds(),
            topicIds: $article->topicIds(),
        );
    }
}
