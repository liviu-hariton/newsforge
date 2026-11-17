<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Body\Document;
use App\Modules\Content\Contracts\ArticleDocuments;
use App\Modules\Content\Data\ArticleDocument;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Closure;
use Illuminate\Database\Eloquent\Collection;

final readonly class EloquentArticleDocuments implements ArticleDocuments
{
    public function __construct(private Terms $terms) {}

    public function find(int $id): ?ArticleDocument
    {
        $article = Article::query()->live()->with('authors')->find($id);

        return $article instanceof Article ? $this->document($article) : null;
    }

    public function each(Closure $each, int $size = 200): void
    {
        Article::query()->live()->with('authors')->chunkById($size, function (Collection $articles) use ($each): void {
            $each(array_values($articles->map(fn (Article $article): ArticleDocument => $this->document($article))->all()));
        });
    }

    private function document(Article $article): ArticleDocument
    {
        $categoryIds = $article->category_id === null ? [] : array_map(static fn (TermData $term): int => $term->id, $this->terms->categoryTrail($article->category_id, $article->locale));
        $tags = array_map(static fn (TermData $term): string => $term->name, $this->terms->many(Terms::TAG, $article->tagIds(), $article->locale));

        return new ArticleDocument(
            id: $article->id,
            locale: $article->locale,
            genre: $article->genre->value,
            headline: $article->headline,
            standfirst: (string) $article->standfirst,
            text: Document::text($article->body),
            authors: array_values($article->authors->map(static fn (Author $author): string => $author->name)->all()),
            authorIds: $article->authorIds(),
            categoryIds: array_values($categoryIds),
            tags: array_values($tags),
            isPremium: $article->is_premium,
            publishedAt: $article->published_at ?? now()->toImmutable(),
        );
    }
}
