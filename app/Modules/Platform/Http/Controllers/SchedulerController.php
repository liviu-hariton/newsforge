<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Actions\Scheduler\DeleteCustomTask;
use App\Modules\Platform\Actions\Scheduler\ResetBuiltInTask;
use App\Modules\Platform\Actions\Scheduler\RunTaskNow;
use App\Modules\Platform\Actions\Scheduler\SaveCustomTask;
use App\Modules\Platform\Actions\Scheduler\SetSchedulerPaused;
use App\Modules\Platform\Actions\Scheduler\UpdateBuiltInTask;
use App\Modules\Platform\Http\Requests\ScheduleRequest;
use App\Modules\Platform\Models\ScheduledTask;
use App\Modules\Platform\Models\ScheduledTaskRun;
use App\Modules\Platform\Scheduler\Heartbeat;
use App\Modules\Platform\Scheduler\ScheduledRuns;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Settings → Scheduled tasks: every task with its last run, late ones flagged,
 * a run history per task. Built-in tasks can be rescheduled, switched off and
 * reset; tasks can be defined here (Artisan, or shell when allowed).
 */
final class SchedulerController
{
    public function index(ScheduledRuns $runs, Heartbeat $heartbeat): View
    {
        $rows = $runs->overview();

        return view('platform.scheduler.index', [
            'groups' => $rows->groupBy(static fn (array $row): string => $row['task']->groupLabel()),
            'paused' => $runs->isPaused(),
            'heartbeat' => $heartbeat->last(),
            'alive' => $heartbeat->isAlive(),
            'late' => $rows->where('late', true)->count(),
        ]);
    }

    public function runs(Request $request, string $name): View
    {
        $task = ScheduledTask::fromRunName($name) ?? abort(404);

        return view('platform.scheduler.runs', [
            'task' => $task,
            'runs' => $task->runs()->paginate($request->integer('per_page', 25))->withQueryString(),
            'summary' => ScheduledTaskRun::query()->where('command', $task->runName())
                ->selectRaw('count(*) AS total, count(*) FILTER (WHERE ok) AS succeeded, count(*) FILTER (WHERE ok = false) AS failed, avg(duration_ms) AS average_ms')
                ->toBase()->first(),
        ]);
    }

    public function editBuiltIn(string $key): View
    {
        $task = ScheduledTask::builtIn($key) ?? abort(404);

        return view('platform.scheduler.built-in', ['task' => $task, 'recent' => $task->runs()->limit(5)->get()]);
    }

    public function updateBuiltIn(ScheduleRequest $request, UpdateBuiltInTask $update, string $key): RedirectResponse
    {
        $task = ScheduledTask::builtIn($key) ?? abort(404);
        $update->handle($this->actor($request), $task, $request->cron(), $request->timezone(), $request->boolean('is_enabled'));

        return to_route('admin.settings.scheduler.index')->with('status', __('platform.scheduler.saved', ['task' => $task->label()]));
    }

    public function resetBuiltIn(Request $request, ResetBuiltInTask $reset, string $key): RedirectResponse
    {
        $task = ScheduledTask::builtIn($key) ?? abort(404);
        $reset->handle($this->actor($request), $task);

        return to_route('admin.settings.scheduler.index')->with('status', __('platform.scheduler.reset_done', ['task' => $task->label()]));
    }

    public function run(Request $request, RunTaskNow $run, string $name): RedirectResponse
    {
        $task = ScheduledTask::fromRunName($name) ?? abort(404);
        $run->handle($this->actor($request), $task);

        return to_route('admin.settings.scheduler.runs', $task->runName())->with('status', __('platform.scheduler.run_queued', ['task' => $task->label()]));
    }

    public function pause(Request $request, SetSchedulerPaused $pause): RedirectResponse
    {
        $paused = $request->boolean('paused');
        $pause->handle($this->actor($request), $paused);

        return to_route('admin.settings.scheduler.index')->with('status', __($paused ? 'platform.scheduler.paused_done' : 'platform.scheduler.resumed_done'));
    }

    public function create(): View
    {
        return view('platform.scheduler.form', [
            'task' => new ScheduledTask(['type' => 'artisan', 'cron_expression' => '0 3 * * *', 'timeout_seconds' => 300, 'is_enabled' => true]),
            'shellAllowed' => ScheduledTask::shellAllowed(),
        ]);
    }

    public function store(ScheduleRequest $request, SaveCustomTask $save): RedirectResponse
    {
        $task = $save->handle($this->actor($request), null, $request->customTask());

        return to_route('admin.settings.scheduler.index')->with('status', __('platform.scheduler.saved', ['task' => $task->label()]));
    }

    public function edit(ScheduledTask $task): View
    {
        abort_if($task->isBuiltIn(), 404);

        return view('platform.scheduler.form', ['task' => $task, 'shellAllowed' => ScheduledTask::shellAllowed()]);
    }

    public function update(ScheduleRequest $request, SaveCustomTask $save, ScheduledTask $task): RedirectResponse
    {
        abort_if($task->isBuiltIn(), 404);
        $save->handle($this->actor($request), $task, $request->customTask());

        return to_route('admin.settings.scheduler.index')->with('status', __('platform.scheduler.saved', ['task' => $task->label()]));
    }

    public function destroy(Request $request, DeleteCustomTask $delete, ScheduledTask $task): RedirectResponse
    {
        abort_if($task->isBuiltIn(), 404);
        $label = $task->label();
        $delete->handle($this->actor($request), $task);

        return to_route('admin.settings.scheduler.index')->with('status', __('platform.scheduler.deleted', ['task' => $label]));
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
