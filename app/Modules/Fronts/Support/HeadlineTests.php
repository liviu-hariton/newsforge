<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Fronts\Data\Section;
use App\Modules\Fronts\Models\HeadlineTest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Headline tests on the fronts (PLAN › Headline tests): a story under test
 * shows headline A or B at random on each front it appears on, and its link
 * says which (?ht={test}-{a|b}), so the story page counts the click. The
 * story page itself always shows the story's own headline. No cookie: each
 * page view draws again. Crawlers are neither counted nor shown B.
 */
final class HeadlineTests
{
    public const string PARAMETER = 'ht';

    /**
     * @param  list<Section>  $sections
     * @return list<Section>
     */
    public function apply(array $sections, Request $request): array
    {
        if (self::isCrawler($request)) {
            return $sections;
        }

        $ids = [];

        foreach ($sections as $section) {
            foreach ([...$section->stories, ...$section->rail] as $story) {
                $ids[] = $story->id;
            }
        }

        $tests = $ids === [] ? collect() : HeadlineTest::query()->whereIn('article_id', array_unique($ids))->whereNull('ended_at')->get()->keyBy('article_id');

        if ($tests->isEmpty()) {
            return $sections;
        }

        $views = [];
        $swap = function (ArticleSummary $story) use ($tests, &$views): ArticleSummary {
            $test = $tests->get($story->id);

            if (! $test instanceof HeadlineTest) {
                return $story;
            }

            $variant = random_int(0, 1) === 0 ? 'a' : 'b';
            $views[$test->id][$variant] = ($views[$test->id][$variant] ?? 0) + 1;
            $separator = str_contains($story->url, '?') ? '&' : '?';

            return $story->withHeadline($variant === 'a' ? $test->headline_a : $test->headline_b, $story->url.$separator.self::PARAMETER.'='.$test->id.'-'.$variant);
        };

        $result = array_map(static fn (Section $section): Section => $section->mapStories($swap), $sections);

        foreach ($views as $id => $counts) {
            // Both counters in one statement; the amounts are bound, never written into the SQL.
            DB::update('update headline_tests set views_a = views_a + ?, views_b = views_b + ? where id = ?', [$counts['a'] ?? 0, $counts['b'] ?? 0, $id]);
        }

        return $result;
    }

    /** A click from a front: the story page was opened from a tested headline. */
    public function click(Request $request): void
    {
        $value = $request->query(self::PARAMETER);

        if (! is_string($value) || preg_match('/^(\d{1,18})-([ab])$/', $value, $match) !== 1 || self::isCrawler($request)) {
            return;
        }

        HeadlineTest::query()->whereKey((int) $match[1])->whereNull('ended_at')->increment('clicks_'.$match[2]);
    }

    public static function isCrawler(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|fetch|monitor|headless|lighthouse/i', $agent) === 1;
    }
}
