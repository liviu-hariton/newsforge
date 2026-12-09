<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers\Admin;

use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Listings\Contracts\Listings;
use App\Support\Csv;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The yearly transparency report (DSA Art. 15 and 24), from the moderation
 * logs of comments and listings: notices and what came of them, decisions on the newsroom's own
 * initiative, automated holds and refusals, statements of reasons sent.
 */
final class TransparencyController
{
    public function show(Request $request): View|StreamedResponse
    {
        $year = max(2020, min((int) now()->format('Y'), $request->integer('year', (int) now()->format('Y'))));
        $from = CarbonImmutable::parse($year.'-01-01 00:00:00', config()->string('app.timezone'));
        $to = $from->addYear();
        // One report for the whole service: comments and listings (events, classifieds, jobs).
        $report = [...self::figures($from, $to), ...resolve(Listings::class)->moderationFigures($from, $to)];

        if ($request->string('format')->value() === 'csv') {
            return response()->streamDownload(static function () use ($report, $year): void {
                $out = fopen('php://output', 'wb');

                if ($out === false) {
                    return;
                }

                Csv::row($out, ['year', 'measure', 'key', 'value']);

                foreach ($report as $measure => $values) {
                    foreach (is_array($values) ? $values : ['' => $values] as $key => $value) {
                        Csv::row($out, [$year, $measure, (string) $key, is_scalar($value) ? (string) $value : '']);
                    }
                }

                fclose($out);
            }, 'transparency-'.$year.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('comments.admin.transparency', ['year' => $year, 'report' => $report]);
    }

    /** @return array<string, int|float|array<string, int>|null> */
    public static function figures(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $reports = CommentReport::query()->whereBetween('created_at', [$from, $to]);
        $decisions = CommentDecision::query()->whereBetween('created_at', [$from, $to]);
        $hours = (clone $reports)->whereNotNull('decided_at')->get(['created_at', 'decided_at'])
            ->map(static fn (CommentReport $r): float => $r->created_at->diffInMinutes($r->decided_at) / 60)->sort()->values();
        /** @param 'category'|'status'|'ground' $column */
        $count = static function (Builder $query, string $column): array {
            $counts = [];

            foreach ($query->toBase()->select([$column.' as k'])->selectRaw('count(*) as n')->groupBy($column)->get() as $row) {
                if (is_object($row) && is_scalar($row->k ?? null) && is_numeric($row->n ?? null)) {
                    $counts[(string) $row->k] = (int) $row->n;
                }
            }

            return $counts;
        };

        return [
            'comments_published' => Comment::query()->whereBetween('published_at', [$from, $to])->count(),
            'notices' => (clone $reports)->count(),
            'notices_by_category' => $count(clone $reports, 'category'),
            'notices_by_outcome' => $count(clone $reports, 'status'),
            'notices_claiming_illegal' => (clone $reports)->where('claims_illegal', true)->count(),
            'median_hours_to_decision' => $hours->isEmpty() ? null : round((float) $hours[intdiv($hours->count(), 2)], 1),
            'removals_after_notice' => (clone $decisions)->where('action', 'removed')->where('source', 'notice')->count(),
            'removals_own_initiative' => (clone $decisions)->where('action', 'removed')->where('source', 'own')->count(),
            'removals_by_ground' => $count((clone $decisions)->where('action', 'removed'), 'ground'),
            'removals_by_category' => $count((clone $decisions)->where('action', 'removed'), 'category'),
            'automated_refusals' => (clone $decisions)->where('action', 'refused')->where('automated', true)->count(),
            'automated_holds' => $count((clone $decisions)->where('action', 'held')->where('automated', true), 'category'),
            'restored' => (clone $decisions)->where('action', 'restored')->count(),
            'statements_of_reasons' => (clone $decisions)->where('action', 'removed')->whereNotNull('notified_at')->count(),
        ];
    }
}
