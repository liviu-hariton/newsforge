<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

use App\Modules\Analytics\Contracts\MostRead;
use App\Modules\Analytics\Contracts\PageCounts;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The newsroom's own counters (PLAN › Most read): a view adds one to the
 * story's row for the day; every five minutes the most read lists are worked
 * out per edition and period and kept, so fronts never add them up.
 */
final readonly class DatabaseCounts implements MostRead, PageCounts
{
    /** Robots, link previews, monitors and scripts: not readers. */
    private const string ROBOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|monitor|uptime|curl|wget|python|java\/|go-http|headless|lighthouse|pingdom|feed|fetch/i';

    private const int KEEP = 50;

    public function hit(Request $request, int $articleId, string $locale): void
    {
        if (! $this->countable($request)) {
            return;
        }

        DB::statement('insert into page_views (article_id, day, locale, views) values (?, ?, ?, 1) on conflict (article_id, day) do update set views = page_views.views + 1', [$articleId, self::today()->toDateString(), $locale]);
    }

    public function articleIds(string $locale, string $period = self::DAY, int $limit = 5): array
    {
        $ids = Cache::get($this->key($locale, $period));

        if (! is_array($ids)) {
            $ids = $this->roll($locale, $period);
        }

        return array_slice(array_values(array_filter($ids, is_int(...))), 0, $limit);
    }

    /**
     * Works out and keeps one most read list.
     *
     * @return list<int>
     */
    public function roll(string $locale, string $period): array
    {
        $ids = DB::table('page_views')->where('locale', $locale)->where('day', '>=', self::since($period)->toDateString())
            ->groupBy('article_id')->orderByRaw('sum(views) desc')->orderBy('article_id', 'desc')->limit(self::KEEP)
            ->pluck('article_id')->all();
        $ids = array_values(array_filter(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids), static fn (int $id): bool => $id > 0));
        Cache::put($this->key($locale, $period), $ids, now()->addMinutes(15));

        return $ids;
    }

    /** The first day a period counts: today and yesterday, the last 7 days, the last 30. */
    public static function since(string $period): CarbonImmutable
    {
        return self::today()->subDays(match ($period) {
            self::WEEK => 6,
            self::MONTH => 29,
            default => 1,
        });
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config()->string('app.timezone'))->startOfDay();
    }

    private function countable(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $request->isMethod('GET') && $agent !== '' && preg_match(self::ROBOTS, $agent) !== 1
            && ! in_array(strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose'))), ['prefetch', 'prerender'], true)
            && $request->header('X-Moz') !== 'prefetch';
    }

    private function key(string $locale, string $period): string
    {
        return 'analytics:most-read:'.$locale.':'.$period;
    }
}
