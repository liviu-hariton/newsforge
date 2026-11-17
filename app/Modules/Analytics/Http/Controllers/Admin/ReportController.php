<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers\Admin;

use App\Modules\Analytics\Support\DatabaseCounts;
use App\Modules\Analytics\Support\Reports;
use App\Modules\Platform\Contracts\Editions;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Analytics → Reports: views by day, story, section and author for a period; each table as CSV. */
final readonly class ReportController
{
    public function __invoke(Request $request, Reports $reports, Editions $editions): View|StreamedResponse
    {
        $today = DatabaseCounts::today();
        $days = in_array($request->integer('days', 7), [1, 7, 30, 90], true) ? $request->integer('days', 7) : 7;
        $from = $request->filled('from') ? $this->date($request->string('from')->value()) ?? $today->subDays($days - 1) : $today->subDays($days - 1);
        $to = $request->filled('to') ? $this->date($request->string('to')->value()) ?? $today : $today;

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $from = $from->max($to->subDays(365));
        $locale = in_array($request->string('edition')->value(), $editions->enabled(), true) ? $request->string('edition')->value() : null;
        $report = $reports->between($from, $to, $locale);
        $table = $request->string('table')->value();

        if ($request->string('format')->value() === 'csv' && in_array($table, ['days', 'stories', 'sections', 'authors'], true)) {
            $rows = $report[$table];

            return response()->streamDownload(static function () use ($rows): void {
                $out = fopen('php://output', 'wb');

                if ($out === false) {
                    return;
                }

                fputcsv($out, array_keys($rows[0] ?? ['empty' => '']), escape: '\\');

                foreach ($rows as $row) {
                    fputcsv($out, array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', array_values($row)), escape: '\\');
                }

                fclose($out);
            }, 'views-'.$table.'-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('analytics.admin.reports', ['report' => $report, 'from' => $from, 'to' => $to, 'days' => $days, 'editions' => $editions->enabled(), 'edition' => $locale, 'custom' => $request->filled('from') || $request->filled('to')]);
    }

    private function date(string $value): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::parse($value, config()->string('app.timezone'))->startOfDay() : null;
    }
}
