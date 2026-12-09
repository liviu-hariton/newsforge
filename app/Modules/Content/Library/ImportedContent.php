<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\SaveAuthor;
use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Body\HtmlImport;
use App\Modules\Content\Contracts\ContentImport;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\ImportedArticle;
use App\Modules\Content\Data\ImportedAuthor;
use App\Modules\Content\Data\ImportedPage;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Support\Romanian;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final readonly class ImportedContent implements ContentImport
{
    public function __construct(
        private SaveArticle $saveArticle,
        private PublishArticle $publishArticle,
        private SaveAuthor $saveAuthor,
        private SavePage $savePage,
        private SlugRegistry $slugs,
    ) {}

    public function author(ImportedAuthor $author): int
    {
        $email = $author->email !== null && filter_var($author->email, FILTER_VALIDATE_EMAIL) ? mb_strtolower($author->email) : null;
        $slug = Str::slug($author->slug ?? '') ?: Str::slug($author->name);
        $existing = Author::query()
            ->when($email !== null, static fn (Builder $q): Builder => $q->whereRaw('lower(email) = ?', [$email]), static fn (Builder $q): Builder => $q->where('slug', $slug))
            ->first();

        if ($existing instanceof Author) {
            return $existing->id;
        }

        $locale = $author->locale ?? config()->string('app.locale');

        return $this->saveAuthor->handle(new Author, [
            'name' => mb_substr(trim($author->name), 0, 120) ?: 'Autor',
            'slug' => $slug,
            'email' => $email,
            'bio' => $author->bio !== null && trim($author->bio) !== '' ? [$locale => mb_substr(trim(strip_tags($author->bio)), 0, 2000)] : [],
        ])->id;
    }

    public function article(ImportedArticle $article): int
    {
        $slug = $this->freeSlug($article->locale, Str::slug(Romanian::commas($article->slug ?? '')) ?: Str::slug($article->headline), Article::TYPE);
        $saved = $this->saveArticle->handle(new Article, [
            'headline' => mb_substr(trim($article->headline), 0, 300) ?: '—',
            'standfirst' => $article->standfirst !== null && trim($article->standfirst) !== '' ? mb_substr(trim($article->standfirst), 0, 600) : null,
            'body' => HtmlImport::document($article->html),
            'slug' => $slug,
            'category_id' => $article->categoryId,
            'lead_media_id' => $article->leadMediaId,
            'tags' => $article->tags,
            'author_ids' => $article->authorIds,
            'locale' => $article->locale,
        ], $article->createdBy);

        $when = $article->publishedAt;

        if ($article->status === 'scheduled' && $when instanceof CarbonImmutable && $when->isFuture()) {
            $this->publishArticle->handle($saved, $when, $article->createdBy);
        } elseif ($article->status === 'published' || $article->status === 'scheduled') {
            $this->publishArticle->handle($saved, null, $article->createdBy);
            // The story keeps the date it ran on; "now" was only the moment it arrived here.
            $saved->forceFill([
                'status' => ArticleStatus::Published,
                'published_at' => $when ?? $saved->published_at,
                'first_published_at' => $when ?? $saved->first_published_at,
                'created_at' => $when ?? $saved->created_at,
                'updated_at' => $article->modifiedAt ?? $when ?? $saved->updated_at,
            ])->saveQuietly();
        } elseif ($when instanceof CarbonImmutable) {
            $saved->forceFill(['created_at' => $when])->saveQuietly();
        }

        return $saved->id;
    }

    public function page(ImportedPage $page): int
    {
        $slug = $this->freeSlug($page->locale, Str::slug($page->slug ?? '') ?: Str::slug($page->title), Page::TYPE);
        $saved = $this->savePage->handle(new Page, [
            'title' => [$page->locale => mb_substr(trim($page->title), 0, 200) ?: '—'],
            'slug' => [$page->locale => $slug],
            'body' => [$page->locale => HtmlImport::document($page->html)],
            'is_published' => $page->published,
        ], $page->createdBy);

        if ($page->published && $page->publishedAt instanceof CarbonImmutable) {
            $saved->forceFill(['published_at' => $page->publishedAt, 'created_at' => $page->publishedAt])->saveQuietly();
        }

        return $saved->id;
    }

    public function path(string $type, int $id, string $locale): ?string
    {
        return $this->slugs->currentPath($type, $id, $locale);
    }

    /** The slug, or the slug with the first free number: another record's address is never taken. */
    private function freeSlug(string $locale, string $slug, string $type): string
    {
        $base = mb_substr($slug !== '' ? $slug : ($type === Page::TYPE ? 'pagina' : 'articol'), 0, 150);
        $candidate = $base;
        $n = 2;

        while (! $this->slugs->isAvailable($locale, $candidate, $type) || ($type === Article::TYPE && Article::query()->where('locale', $locale)->where('slug', $candidate)->exists())) {
            $candidate = $base.'-'.$n++;
        }

        return $candidate;
    }
}
