<?php

declare(strict_types=1);

namespace App\Modules\Platform\Scheduler;

use App\Modules\Platform\Models\ScheduledTask;
use App\Modules\Platform\Models\ScheduledTaskRun;
use App\Modules\Platform\Settings\InstallSettings;
use App\Modules\Platform\Settings\SchedulerSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Cron\CronExpression;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Process\Factory as Process;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use RuntimeException;
use Throwable;

/**
 * The schedule and its log (after Harmoniq). routes/console.php calls
 * register(): every enabled task (built-in ones as the admin left them, and
 * those defined in the admin) goes onto Laravel's scheduler, so a change made
 * on the web takes effect within a minute. Every run is recorded; a failure
 * is reported once to the error log.
 */
final readonly class ScheduledRuns
{
    /** Runs older than this are deleted… */
    public const int KEEP_DAYS = 30;

    /** …except each task's latest ones, so a weekly task still shows a history. */
    public const int KEEP_AT_LEAST = 20;

    /** How long after its due time a task may start before it is flagged late. */
    public const int LATE_AFTER_MINUTES = 15;

    public function __construct(
        private SchedulerSettings $settings,
        private InstallSettings $install,
        private Heartbeat $heartbeat,
        private ConnectionInterface $db,
        private Artisan $artisan,
        private Process $process,
    ) {}

    public function register(Schedule $schedule): void
    {
        // Proves that `schedule:run` is ticking (Heartbeat); not a task, so it is not recorded.
        $schedule->call(fn () => $this->heartbeat->beat())->everyMinute()->name('scheduler-heartbeat');

        try {
            $tasks = ScheduledTask::everything();
        } catch (Throwable) {
            // No database or table yet (composer install, the first migrate).
            return;
        }

        foreach ($tasks as $task) {
            if (! $task->is_enabled || ! $task->isRunnable() || ! CronExpression::isValidExpression($task->cron_expression)) {
                continue;
            }

            $timezone = $task->effectiveTimezone();
            $this->schedule($schedule, $task)->cron($task->cron_expression)
                ->skip(static fn (): bool => self::inRepeatedHour($task->cron_expression, $timezone));

            // The hour that never happens in spring: what was due in it runs at the first minute after.
            if (self::missedInSkippedHour($task->cron_expression, $timezone)) {
                $this->schedule($schedule, $task)->everyMinute();
            }
        }
    }

    public function isPaused(): bool
    {
        // The settings store may not exist yet (before the first migrate).
        return rescue(fn (): bool => $this->settings->paused, false, report: false);
    }

    /**
     * Every task with its last run and whether it is late: its previous due time
     * passed (plus a grace period) with no run since, while switched on and unchanged.
     * A due time before the newsroom was installed never counts: nothing could run then.
     *
     * @return Collection<int, array{task: ScheduledTask, last: ScheduledTaskRun|null, late: bool}>
     */
    public function overview(): Collection
    {
        $tasks = ScheduledTask::everything();
        $last = $this->lastRuns(array_values($tasks->map(static fn (ScheduledTask $task): string => $task->runName())->all()));
        $paused = $this->isPaused();
        $installedAt = is_string($this->install->installed_at) ? CarbonImmutable::parse($this->install->installed_at) : null;

        return $tasks->map(static function (ScheduledTask $task) use ($last, $paused, $installedAt): array {
            $run = $last->get($task->runName());
            $due = $task->previousDueAt();
            $late = ! $paused && $task->is_enabled && $task->isRunnable() && $due instanceof CarbonImmutable
                && $due->lt(now()->subMinutes(self::LATE_AFTER_MINUTES))
                && (! $installedAt instanceof CarbonImmutable || $due->gt($installedAt))
                && (! $task->updated_at instanceof CarbonImmutable || $task->updated_at->lt($due))
                && (! $run instanceof ScheduledTaskRun || $run->started_at->lt($due));

            return ['task' => $task, 'last' => $run, 'late' => $late];
        })->values();
    }

    /**
     * @param  list<string>  $names
     * @return Collection<string, ScheduledTaskRun>
     */
    public function lastRuns(array $names): Collection
    {
        return ScheduledTaskRun::query()
            ->whereIn('id', ScheduledTaskRun::query()->selectRaw('max(id)')->whereIn('command', $names)->groupBy('command'))
            ->get()
            ->keyBy(static fn (ScheduledTaskRun $run): string => $run->command);
    }

    /** "Run now": the task runs and its run is recorded like a scheduled one (trigger: manual). */
    public function runManually(string $name): ScheduledTaskRun
    {
        $run = ScheduledTaskRun::query()->create(['command' => $name, 'started_at' => now(), 'trigger' => 'manual']);

        try {
            $task = ScheduledTask::fromRunName($name);

            if (! $task instanceof ScheduledTask || ! $task->isRunnable()) {
                $this->finish($run, false, (string) __('platform.scheduler.not_runnable'));
            } elseif ($task->type === 'shell') {
                $result = $this->process->newPendingProcess()->path(base_path())->timeout($task->timeout_seconds)->run((string) $task->command);
                $this->finish($run, $result->successful(), trim($result->output()."\n".$result->errorOutput()));
            } else {
                $code = $this->artisan->call($task->commandLine());
                $this->finish($run, $code === 0, $this->artisan->output());
            }
        } catch (Throwable $throwable) {
            $this->finish($run, false, $throwable->getMessage());
        }

        return $run->refresh();
    }

    /** Deletes runs older than KEEP_DAYS, keeping each task's latest KEEP_AT_LEAST whatever their age. */
    public function prune(): int
    {
        return $this->db->delete(
            'DELETE FROM scheduled_task_runs WHERE id IN (
                SELECT id FROM (
                    SELECT id, started_at, row_number() OVER (PARTITION BY command ORDER BY started_at DESC, id DESC) AS position
                    FROM scheduled_task_runs
                ) ranked
                WHERE position > ? AND started_at < ?)',
            [self::KEEP_AT_LEAST, now()->subDays(self::KEEP_DAYS)],
        );
    }

    /**
     * The second pass of the hour that repeats when the clocks go back
     * (Europe/Bucharest: 03:00–03:59 on the last Sunday of October), for a task
     * set to particular hours: it already ran an hour ago, so it is not run
     * again. A task every few minutes, or every hour, keeps running.
     */
    public static function inRepeatedHour(string $cron, string $timezone, ?CarbonInterface $now = null): bool
    {
        if (new CronExpression($cron)->getExpression((string) CronExpression::HOUR) === '*') {
            return false;
        }

        $now = CarbonImmutable::createFromTimestamp(($now ?? now())->getTimestamp(), $timezone);
        $hourAgo = CarbonImmutable::createFromTimestamp($now->getTimestamp() - 3600, $timezone);

        return $hourAgo->format('Y-m-d H:i') === $now->format('Y-m-d H:i');
    }

    /**
     * The first minute after the clocks went forward (Europe/Bucharest: 03:00
     * becomes 04:00 on the last Sunday of March), for a task set to particular
     * hours that was due in the skipped hour. register() then adds it once more.
     */
    public static function missedInSkippedHour(string $cron, string $timezone, ?CarbonInterface $now = null): bool
    {
        $expression = new CronExpression($cron);

        if ($expression->getExpression((string) CronExpression::HOUR) === '*') {
            return false;
        }

        $now = CarbonImmutable::createFromTimestamp(($now ?? now())->getTimestamp(), $timezone);
        $minuteAgo = CarbonImmutable::createFromTimestamp($now->getTimestamp() - 60, $timezone);

        if ($now->getOffset() <= $minuteAgo->getOffset() || $expression->isDue($now, $timezone)) {
            return false;
        }

        // The wall-clock minutes that never came, read as plain clock times.
        $utc = new DateTimeZone('UTC');
        $minute = new DateTimeImmutable($minuteAgo->format('Y-m-d H:i'), $utc)->modify('+1 minute');
        $end = new DateTimeImmutable($now->format('Y-m-d H:i'), $utc);

        for (; $minute < $end; $minute = $minute->modify('+1 minute')) {
            if ($expression->isDue($minute, 'UTC')) {
                return true;
            }
        }

        return false;
    }

    /**
     * When a run the cron library dates at $due really happens around the clock
     * changes: in the repeated hour it ran in the first pass; one moved past a
     * skipped hour ran at the first minute after the jump.
     */
    public static function dueAt(string $cron, string $timezone, CarbonImmutable $due): CarbonImmutable
    {
        if (self::inRepeatedHour($cron, $timezone, $due)) {
            return CarbonImmutable::createFromTimestamp($due->getTimestamp() - 3600, $timezone);
        }

        $transitions = new DateTimeZone($timezone)->getTransitions($due->getTimestamp() - 3600, $due->getTimestamp());

        foreach (array_slice($transitions === false ? [] : $transitions, 1) as $transition) {
            $jump = CarbonImmutable::createFromTimestamp($transition['ts'], $timezone);

            if (self::missedInSkippedHour($cron, $timezone, $jump)) {
                return $jump;
            }
        }

        return $due;
    }

    /** The task on the scheduler, named after it, locked against overlapping, its runs recorded. */
    private function schedule(Schedule $schedule, ScheduledTask $task): Event
    {
        if ($task->type === 'shell') {
            $event = $schedule->exec((string) $task->command);
        } else {
            // Name and arguments go separately: Laravel escapes each argument, so a
            // command line can never smuggle in shell syntax.
            [$name, $arguments] = ScheduledTask::parseArtisan($task->commandLine()) ?? throw new RuntimeException('Unschedulable command: '.$task->runName());
            $event = $schedule->command($name, $arguments);
        }

        $event->timezone($task->effectiveTimezone())->description($task->runName());

        // Built-in tasks keep Laravel's lock (a day); a task defined in the admin frees it after its own timeout.
        $task->isBuiltIn() ? $event->withoutOverlapping() : $event->withoutOverlapping((int) ceil($task->timeout_seconds / 60) + 5);

        return $this->track($event, $task->runName());
    }

    private function track(Event $event, string $name): Event
    {
        $run = null;

        return $event
            // The lockdown switch: skipped runs are not failures, they did not happen.
            ->skip(fn (): bool => $this->isPaused())
            ->before(static function () use ($name, &$run): void {
                try {
                    $run = ScheduledTaskRun::query()->create(['command' => $name, 'started_at' => now()]);
                } catch (Throwable) {
                    $run = null;
                }
            })
            ->onSuccessWithOutput(function (Stringable $output) use (&$run): void {
                $this->finish($run, true, (string) $output);
            })
            ->onFailureWithOutput(function (Stringable $output) use ($name, &$run): void {
                $this->finish($run, false, (string) $output);
                report(new RuntimeException('Scheduled task failed: '.$name));
            });
    }

    private function finish(?ScheduledTaskRun $run, bool $ok, string $output): void
    {
        if (! $run instanceof ScheduledTaskRun) {
            return;
        }

        try {
            $output = mb_substr(OutputRedactor::redact(trim($output)), -4000);
            $run->update([
                'finished_at' => now(),
                'ok' => $ok,
                'duration_ms' => (int) $run->started_at->diffInMilliseconds(now()),
                'output' => $output === '' ? null : $output,
            ]);
        } catch (Throwable) {
            // The run itself matters more than its log line.
        }
    }
}
