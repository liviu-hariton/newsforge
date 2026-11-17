<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Actions;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Newsletters\Models\Issue;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Taxonomy\Contracts\Terms;
use Carbon\CarbonImmutable;

/**
 * A digest's issue for today, when it is due: the stories published since
 * the last one, from the list's sections. No new stories, no issue.
 */
final readonly class BuildDigest
{
    public function __construct(private Articles $articles, private Terms $terms) {}

    public function handle(NewsletterList $list, CarbonImmutable $now): ?Issue
    {
        $local = $now->timezone(config()->string('app.timezone'));

        if (! $list->isDigest() || $list->archived_at !== null || $list->send_time === null || ! in_array($local->isoWeekday(), $list->weekdays ?? [], true) || $local->format('H:i') < $list->send_time) {
            return null;
        }

        $last = Issue::query()->where('list_id', $list->id)->where('is_digest', true)->latest('id')->first();

        // One digest a day.
        if ($last instanceof Issue && $last->created_at->timezone($local->timezone)->isSameDay($local)) {
            return null;
        }

        $since = $last instanceof Issue ? $last->created_at : $now->subDay();
        $categories = [];

        foreach ($list->category_ids ?? [] as $id) {
            $categories = [...$categories, ...$this->terms->categoryWithDescendants($id)];
        }

        $stories = array_values(array_filter(
            $this->articles->query(new ArticleQuery(locale: $list->locale, categoryIds: array_values(array_unique($categories)), limit: $list->max_stories * 3)),
            static fn (ArticleSummary $story): bool => $story->publishedAt->greaterThan($since),
        ));
        $stories = array_slice($stories, 0, $list->max_stories);

        if ($stories === []) {
            return null;
        }

        return Issue::query()->create([
            'list_id' => $list->id,
            'subject' => $stories[0]->headline,
            'preheader' => trans_choice('newsletters.mail.digest_preheader', count($stories), ['count' => count($stories)], $list->locale),
            'article_ids' => array_map(static fn (ArticleSummary $story): int => $story->id, $stories),
            'status' => 'scheduled',
            'is_digest' => true,
            'scheduled_at' => $now,
        ]);
    }
}
