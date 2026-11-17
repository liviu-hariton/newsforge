<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Controllers;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Search\Actions\SaveSearchSettings;
use App\Modules\Search\Actions\TestSearchConnection;
use App\Modules\Search\Data\SearchDriver;
use App\Modules\Search\Engines\SearchCheckFailed;
use App\Modules\Search\Engines\SearchEngines;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Http\Requests\SearchSettingsRequest;
use App\Modules\Search\Jobs\RebuildSearch;
use App\Modules\Search\Settings\SearchSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Settings → Search: the engine, the Typesense connection test and rebuilding the index. */
final class SearchSettingsController
{
    public function index(Request $request, SearchSettings $settings, SearchEngines $engines): View
    {
        $driver = SearchDriver::tryFrom($settings->driver) ?? SearchDriver::Postgres;
        $connection = TypesenseConnection::fromSettings($settings);
        $report = $request->session()->get('search_report');

        return view('search.settings', [
            'settings' => $settings,
            'driver' => $driver,
            'drivers' => SearchDriver::cases(),
            'hasKey' => ! in_array($settings->api_key, [null, ''], true),
            'state' => match (true) {
                ! $connection instanceof TypesenseConnection => 'postgres',
                $settings->built_for !== $connection->fingerprint() => 'building',
                $engines->breaker()->isOpen() => 'down',
                default => 'live',
            },
            'indexed' => DB::table('article_search')->count(),
            'waiting' => DB::table('search_outbox')->count(),
            'report' => is_array($report) ? CheckReport::fromArray($report) : null,
        ]);
    }

    public function update(SearchSettingsRequest $request, SaveSearchSettings $save, SearchSettings $settings): RedirectResponse
    {
        try {
            $report = $save->handle($request->driver(), $request->connection($settings));
        } catch (SearchCheckFailed $failed) {
            return back()->withInput($request->except('api_key'))
                ->with('search_report', $failed->report->toArray())
                ->withErrors(['search' => __('search.settings.not_saved')]);
        }

        $redirect = to_route('admin.settings.search.index')->with('status', __('search.settings.saved'));

        return $report instanceof CheckReport ? $redirect->with('search_report', $report->toArray()) : $redirect;
    }

    public function test(SearchSettingsRequest $request, TestSearchConnection $test, SearchSettings $settings): RedirectResponse
    {
        $connection = $request->connection($settings);
        abort_unless($connection instanceof TypesenseConnection, 422);

        return back()->withInput($request->except('api_key'))
            ->with('search_report', $test->handle($connection)->toArray());
    }

    public function rebuild(): RedirectResponse
    {
        dispatch(new RebuildSearch);

        return to_route('admin.settings.search.index')->with('status', __('search.settings.rebuild_queued'));
    }
}
