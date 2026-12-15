<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Library;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Storylines\Contracts\StorylinePages;
use App\Modules\Storylines\Contracts\Storylines;
use App\Modules\Storylines\Data\StorylineBox;
use App\Modules\Storylines\Data\StorylinePage;
use App\Modules\Storylines\Models\Storyline;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseStorylines implements StorylinePages, Storylines
{
    public function __construct(private Articles $articles) {}

    public function forArticle(int $articleId, int $limit = 3): ?StorylineBox
    {
        $ids = DB::table('storyline_articles')->where('article_id', $articleId)->pluck('storyline_id')->all();

        foreach (Storyline::query()->whereIn('id', $ids)->latest('updated_at')->get() as $storyline) {
            $stories = $this->live($storyline);
            $others = array_values(array_filter($stories, static fn (ArticleSummary $s): bool => $s->id !== $articleId));

            if ($others !== []) {
                return new StorylineBox($storyline->title, $storyline->url(), $storyline->status === 'active', count($stories), array_slice($others, 0, $limit));
            }
        }

        return null;
    }

    public function published(string $locale): array
    {
        $pages = [];

        foreach (Storyline::query()->where('locale', $locale)->orderBy('id')->get() as $storyline) {
            $stories = $this->live($storyline);

            if ($stories !== []) {
                $latest = $stories[0]->modifiedAt ?? $stories[0]->publishedAt;
                $pages[] = new StorylinePage($storyline->url(), $latest->greaterThan($storyline->updated_at) ? $latest : $storyline->updated_at);
            }
        }

        return $pages;
    }

    /** @return list<ArticleSummary> the live stories in a storyline, newest first */
    public function live(Storyline $storyline): array
    {
        $stories = $this->articles->many($storyline->articleIds());
        usort($stories, static fn (ArticleSummary $a, ArticleSummary $b): int => $b->publishedAt <=> $a->publishedAt);

        return $stories;
    }
}
