<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\Storage\QueueMediaMoves;
use App\Modules\Platform\Actions\Storage\SaveStorageSettings;
use App\Modules\Platform\Actions\Storage\TestStorageConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Http\Requests\StorageRequest;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\MediaPlacement;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\StorageCheckFailed;
use App\Modules\Platform\Storage\StorageDriver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Settings → Storage: where uploaded files live, the connection test and moving files. */
final class StorageController
{
    public function index(Request $request, StorageSettings $settings): View
    {
        $driver = StorageDriver::tryFrom($settings->driver) ?? StorageDriver::Local;
        $report = $request->session()->get('storage_report');

        return view('platform.settings.storage', [
            'settings' => $settings,
            'driver' => $driver,
            'drivers' => StorageDriver::cases(),
            'hasKeys' => $settings->key !== null && $settings->secret !== null,
            'counts' => Media::query()->toBase()->selectRaw('disk, count(*) as files')->groupBy('disk')->pluck('files', 'disk')->map(static fn (mixed $files): int => is_numeric($files) ? (int) $files : 0)->all(),
            'pending' => MediaPlacement::misplaced($driver)->count(),
            'report' => is_array($report) ? CheckReport::fromArray($report) : null,
        ]);
    }

    public function update(StorageRequest $request, SaveStorageSettings $save, StorageSettings $settings): RedirectResponse
    {
        try {
            $report = $save->handle($request->driver(), $request->connection($settings));
        } catch (StorageCheckFailed $failed) {
            return back()->withInput($request->except(['access_key', 'secret_key']))
                ->with('storage_report', $failed->report->toArray())
                ->withErrors(['storage' => __('platform.storage.not_saved')]);
        }

        $redirect = to_route('admin.settings.storage.index')->with('status', __('platform.storage.saved'));

        return $report instanceof CheckReport ? $redirect->with('storage_report', $report->toArray()) : $redirect;
    }

    public function test(StorageRequest $request, TestStorageConnection $test, StorageSettings $settings): RedirectResponse
    {
        $connection = $request->connection($settings);
        abort_unless($connection instanceof S3Connection, 422);

        return back()->withInput($request->except(['access_key', 'secret_key']))
            ->with('storage_report', $test->handle($connection)->toArray());
    }

    public function move(QueueMediaMoves $queue, StorageSettings $settings): RedirectResponse
    {
        $driver = StorageDriver::tryFrom($settings->driver) ?? StorageDriver::Local;
        $queued = $queue->handle($driver);

        return to_route('admin.settings.storage.index')->with('status', trans_choice('platform.storage.move_queued', $queued));
    }
}
