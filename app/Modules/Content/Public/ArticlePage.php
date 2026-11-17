<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The article page. Text, authors, dates and corrections are in the first
 * HTML; readers without access to a premium story get only its teaser.
 */
final readonly class ArticlePage implements SlugHandler
{
    public function __construct(
        private Renderer $renderer,
        private AccessPolicy $access,
        private MediaLibrary $media,
        private Terms $terms,
        private SlugRegistry $slugs,
        private Articles $articles,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $article = Article::query()->with(['authors', 'updates'])->find($match->id);

        abort_if(! $article instanceof Article || $article->status === ArticleStatus::Unpublished, 410);
        abort_unless($article->isPublished() && $article->published_at !== null && ! $article->published_at->isFuture(), 404);

        $locale = $article->locale;
        $decision = $this->access->decide($request, new ArticleAccess($article->id, $article->is_premium, $article->category_id, $article->genre->value, $locale));
        $photos = $this->media->many(array_values(array_filter([$article->lead_media_id, ...$article->authors->map(static fn (Author $a): ?int => $a->photo_media_id)->all()])), $locale);
        $categoryIds = $article->category_id === null ? [] : [$article->category_id];

        return response()->view('public.article', [
            'article' => $article,
            'locale' => $locale,
            'decision' => $decision,
            'body' => $this->renderer->html($article->body, $locale, $decision->full ? null : $decision->teaserBlocks),
            'lead' => $article->lead_media_id === null ? null : ($photos[$article->lead_media_id] ?? null),
            'trail' => $article->category_id === null ? [] : $this->terms->categoryTrail($article->category_id, $locale),
            'tags' => $this->terms->many(Terms::TAG, $article->tagIds(), $locale),
            'topics' => $this->terms->many(Terms::TOPIC, $article->topicIds(), $locale),
            'authors' => $article->authors->map(fn (Author $author): array => [
                'author' => $author,
                'url' => $this->slugs->url(Author::TYPE, $author->id, $locale),
                'photo' => $author->photo_media_id === null ? null : ($photos[$author->photo_media_id] ?? null),
            ])->all(),
            'translations' => $this->translations($article),
            'related' => $categoryIds === [] ? [] : $this->articles->query(new ArticleQuery(locale: $locale, categoryIds: $categoryIds, excludeIds: [$article->id], limit: 3)),
            'canonical' => $this->slugs->url(Article::TYPE, $article->id, $locale),
        ]);
    }

    /** @return array<string, string> locale => URL of every published edition of the story */
    private function translations(Article $article): array
    {
        $urls = [];

        foreach (Article::query()->live()->where('translation_group', $article->translation_group)->get(['id', 'locale']) as $edition) {
            $url = $this->slugs->url(Article::TYPE, $edition->id, $edition->locale);

            if ($url !== null) {
                $urls[$edition->locale] = $url;
            }
        }

        return $urls;
    }
}
