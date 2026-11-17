<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** The newsroom's reports from the page counts: by day, story, section and author. */
final readonly class Reports
{
    /** At most this many stories are looked up for the section and author totals. */
    private const int STORIES = 5000;

    public function __construct(private Articles $articles, private Terms $terms) {}

    /**
     * @return array{
     *     total: int,
     *     days: list<array{day: string, views: int}>,
     *     stories: list<array{id: int, headline: string, url: string|null, section: string|null, authors: string, published: string|null, views: int}>,
     *     sections: list<array{name: string, stories: int, views: int}>,
     *     authors: list<array{name: string, stories: int, views: int}>
     * }
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, ?string $locale = null): array
    {
        $base = DB::table('page_views')->whereBetween('day', [$from->toDateString(), $to->toDateString()]);

        if ($locale !== null) {
            $base->where('locale', $locale);
        }
        $perDay = [];

        foreach ((clone $base)->selectRaw('day, sum(views) as views')->groupBy('day')->get() as $row) {
            if (is_object($row) && is_scalar($row->day ?? null) && is_numeric($row->views ?? null)) {
                $perDay[substr((string) $row->day, 0, 10)] = (int) $row->views;
            }
        }

        $days = [];

        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $days[] = ['day' => $day->toDateString(), 'views' => $perDay[$day->toDateString()] ?? 0];
        }

        /** @var array<int, int> $views */
        $views = [];

        foreach ((clone $base)->selectRaw('article_id, sum(views) as views')->groupBy('article_id')->orderByRaw('sum(views) desc')->limit(self::STORIES)->get() as $row) {
            if (is_object($row) && is_numeric($row->article_id ?? null) && is_numeric($row->views ?? null)) {
                $views[(int) $row->article_id] = (int) $row->views;
            }
        }

        $summaries = [];

        foreach ($this->articles->many(array_keys($views)) as $summary) {
            $summaries[$summary->id] = $summary;
        }

        $sectionIds = array_values(array_unique(array_filter(array_map(static fn (ArticleSummary $s): ?int => $s->categoryId, $summaries))));
        $sectionNames = [];

        foreach ($this->terms->many(Terms::CATEGORY, $sectionIds, $locale) as $term) {
            if ($term instanceof TermData) {
                $sectionNames[$term->id] = $term->name;
            }
        }

        $stories = [];
        $sections = [];
        $authors = [];
        $none = (string) __('analytics.no_section');

        foreach ($views as $id => $count) {
            $summary = $summaries[$id] ?? null;
            $section = $summary?->categoryId !== null ? ($sectionNames[$summary->categoryId] ?? $none) : $none;
            $names = $summary === null ? [] : array_map(static fn (array $a): string => $a['name'], $summary->authors);

            if (count($stories) < 100) {
                $stories[] = ['id' => $id, 'headline' => $summary->headline ?? (string) __('analytics.gone'), 'url' => $summary?->url, 'section' => $summary !== null ? $section : null, 'authors' => implode(', ', $names), 'published' => $summary?->publishedAt->toDateString(), 'views' => $count];
            }

            $sections[$section] ??= ['name' => $section, 'stories' => 0, 'views' => 0];
            $sections[$section]['stories']++;
            $sections[$section]['views'] = (int) ($sections[$section]['views'] + $count);

            // A story by two authors counts for each.
            foreach ($names as $name) {
                $authors[$name] ??= ['name' => $name, 'stories' => 0, 'views' => 0];
                $authors[$name]['stories']++;
                $authors[$name]['views'] = (int) ($authors[$name]['views'] + $count);
            }
        }

        $byViews = static fn (array $a, array $b): int => $b['views'] <=> $a['views'];
        usort($sections, $byViews);
        usort($authors, $byViews);

        return ['total' => array_sum($perDay), 'days' => $days, 'stories' => $stories, 'sections' => $sections, 'authors' => $authors];
    }
}
