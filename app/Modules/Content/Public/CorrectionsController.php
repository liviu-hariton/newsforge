<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleUpdate;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The corrections page (PLAN › Corrections page): every correction,
 * clarification and update of a live story in the edition, newest first,
 * with its public note and a link to the story. Indexable, like every trust
 * page; each page of the list is its own canonical.
 */
final class CorrectionsController
{
    public const int PER_PAGE = 30;

    public function __invoke(Request $request, Editions $editions, Pages $pages, SlugRegistry $slugs, ?string $edition = null): Response
    {
        $locale = $editions->default();

        if ($edition !== null) {
            abort_unless($editions->isEnabled($edition) && $edition !== $locale, 404);
            $locale = $edition;
        }

        app()->setLocale($locale);

        $updates = ArticleUpdate::query()
            ->with('article:id,headline,locale')
            ->whereHas('article', static fn (Builder $query): Builder => $query->live()->where('locale', $locale))
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        abort_if($updates->currentPage() > 1 && $updates->isEmpty(), 404);

        $links = [];

        foreach ($updates as $update) {
            $article = $update->article;

            if ($article instanceof Article) {
                $links[$update->id] = $slugs->url(Article::TYPE, $article->id, $locale);
            }
        }

        $base = $pages->correctionsUrl($locale);
        $trust = $pages->trustLinks($locale);

        return response()->view('public.corrections', [
            'locale' => $locale,
            'updates' => $updates,
            'links' => $links,
            'policy' => $trust['corrections_policy'] ?? null,
            'contact' => $trust['contact'] ?? ($trust['feedback_policy'] ?? null),
            'canonical' => $updates->currentPage() === 1 ? $base : $base.'?page='.$updates->currentPage(),
            'base' => $base,
            'alternates' => array_combine($editions->enabled(), array_map($pages->correctionsUrl(...), $editions->enabled())),
        ]);
    }
}
