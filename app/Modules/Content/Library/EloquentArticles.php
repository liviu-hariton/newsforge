<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentArticles implements Articles
{
    public function __construct(private SlugRegistry $slugs, private Editions $editions, private LiveCoverage $live) {}

    public function query(ArticleQuery $query): array
    {
        return $this->summaries($this->builder($query)
            ->orderBy('published_at', $query->oldestFirst ? 'asc' : 'desc')->orderBy('id', $query->oldestFirst ? 'asc' : 'desc')
            ->offset($query->offset)->limit($query->limit)->get()->all());
    }

    public function count(ArticleQuery $query): int
    {
        return $this->builder($query)->count();
    }

    public function find(int $id): ?ArticleSummary
    {
        return $this->many([$id])[0] ?? null;
    }

    public function search(string $text, ?string $locale = null, int $limit = 20): array
    {
        return $this->summaries(Article::query()->live()->with('authors')
            ->when($locale !== null, static fn (Builder $q): Builder => $q->where('locale', $locale))
            ->when(trim($text) !== '', static fn (Builder $q): Builder => is_numeric(trim($text)) ? $q->whereKey((int) trim($text)) : $q->where('headline', 'ILIKE', '%'.trim($text).'%'))
            ->latest('published_at')->limit($limit)->get()->all());
    }

    public function many(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = Article::query()->live()->with('authors')->whereKey($ids)->get()->keyBy('id');
        $ordered = [];

        foreach ($ids as $id) {
            $article = $found->get($id);

            if ($article instanceof Article) {
                $ordered[] = $article;
            }
        }

        return $this->summaries($ordered);
    }

    public function publishedSince(DateTimeInterface $since, ?string $locale = null, int $limit = 1000): array
    {
        return $this->summaries(Article::query()->live()->with('authors')
            ->when($locale !== null, static fn (Builder $q): Builder => $q->where('locale', $locale))
            ->where(static fn (Builder $q): Builder => $q->where('published_at', '>=', $since)->orWhere('content_updated_at', '>=', $since))
            ->latest('published_at')->limit($limit)->get()->all());
    }

    /** @return Builder<Article> */
    private function builder(ArticleQuery $query): Builder
    {
        return Article::query()->live()->with('authors')
            ->where('locale', $query->locale ?? $this->editions->current())
            ->when($query->categoryIds !== [], static fn (Builder $q): Builder => $q->whereIn('category_id', $query->categoryIds))
            ->when($query->tagId !== null, static fn (Builder $q): Builder => $q->whereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_tag')->whereColumn('article_tag.article_id', 'articles.id')->where('tag_id', $query->tagId)))
            ->when($query->topicId !== null, static fn (Builder $q): Builder => $q->whereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_topic')->whereColumn('article_topic.article_id', 'articles.id')->where('topic_id', $query->topicId)))
            ->when($query->authorId !== null, static fn (Builder $q): Builder => $q->whereHas('authors', static fn (Builder $a): Builder => $a->whereKey($query->authorId)))
            ->when($query->genres !== [], static fn (Builder $q): Builder => $q->whereIn('genre', array_map(static fn (Genre $g): string => $g->value, $query->genres)))
            ->when($query->excludeIds !== [], static fn (Builder $q): Builder => $q->whereNotIn('id', $query->excludeIds))
            ->when($query->withImageOnly, static fn (Builder $q): Builder => $q->whereNotNull('lead_media_id'))
            ->when($query->anyOf !== null, static fn (Builder $q): Builder => $q->where(static function (Builder $q) use ($query): void {
                $any = $query->anyOf ?? [];
                // Nothing followed matches nothing.
                $q->whereRaw('false')
                    ->when(($any['category'] ?? []) !== [], static fn (Builder $q): Builder => $q->orWhereIn('category_id', $any['category'] ?? []))
                    ->when(($any['tag'] ?? []) !== [], static fn (Builder $q): Builder => $q->orWhereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_tag')->whereColumn('article_tag.article_id', 'articles.id')->whereIn('tag_id', $any['tag'] ?? [])))
                    ->when(($any['topic'] ?? []) !== [], static fn (Builder $q): Builder => $q->orWhereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_topic')->whereColumn('article_topic.article_id', 'articles.id')->whereIn('topic_id', $any['topic'] ?? [])))
                    ->when(($any['author'] ?? []) !== [], static fn (Builder $q): Builder => $q->orWhereHas('authors', static fn (Builder $a): Builder => $a->whereKey($any['author'] ?? [])));
            }));
    }

    /**
     * @param  array<int, Article>  $articles
     * @return list<ArticleSummary>
     */
    private function summaries(array $articles): array
    {
        if ($articles === []) {
            return [];
        }

        $ids = array_map(static fn (Article $a): int => $a->id, array_values($articles));
        $tags = [];

        foreach (Article::query()->getConnection()->table('article_tag')->whereIn('article_id', $ids)->orderBy('position')->get(['article_id', 'tag_id']) as $row) {
            if (is_object($row) && is_numeric($row->article_id ?? null) && is_numeric($row->tag_id ?? null)) {
                $tags[(int) $row->article_id][] = (int) $row->tag_id;
            }
        }

        // Every address in one query per edition, instead of one per story and author.
        foreach (collect($articles)->groupBy(static fn (Article $a): string => $a->locale) as $locale => $group) {
            $this->slugs->prime(Article::TYPE, array_values($group->map(static fn (Article $a): int => $a->id)->all()), (string) $locale);
            $this->slugs->prime(Author::TYPE, array_values(array_unique($group->flatMap(static fn (Article $a) => $a->authors->map(static fn (Author $author): int => $author->id))->all())), (string) $locale);
        }

        $live = array_flip($this->live->liveAmong($ids));
        $summaries = [];

        foreach ($articles as $article) {
            $url = $this->slugs->url(Article::TYPE, $article->id, $article->locale);

            if ($url === null || $article->published_at === null) {
                continue;
            }

            $summaries[] = new ArticleSummary(
                id: $article->id,
                locale: $article->locale,
                genre: $article->genre,
                headline: $article->headline,
                standfirst: $article->standfirst,
                url: $url,
                categoryId: $article->category_id,
                leadMediaId: $article->lead_media_id,
                authors: array_values($article->authors->map(fn (Author $author): array => ['id' => $author->id, 'name' => $author->name, 'url' => $this->slugs->url(Author::TYPE, $author->id, $article->locale)])->all()),
                tagIds: $tags[$article->id] ?? [],
                isPremium: $article->is_premium,
                readMinutes: $article->read_minutes,
                publishedAt: $article->published_at,
                modifiedAt: $article->content_updated_at,
                isLive: isset($live[$article->id]),
                mediaTopics: array_values(array_filter($article->media_topics ?? [], is_string(...))),
            );
        }

        return $summaries;
    }
}
