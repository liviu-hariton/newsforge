<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Jobs\RunScheduledTask;
use App\Modules\Platform\Models\ScheduledTask;
use App\Modules\Platform\Models\ScheduledTaskRun;
use App\Modules\Platform\Scheduler\Heartbeat;
use App\Modules\Platform\Scheduler\OutputRedactor;
use App\Modules\Platform\Scheduler\ScheduledRuns;
use App\Modules\Platform\Settings\InstallSettings;
use App\Modules\Platform\Settings\SchedulerSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

/**
 * @return array<string, Event>
 */
function scheduledEvents(): array
{
    $schedule = new Schedule;
    resolve(ScheduledRuns::class)->register($schedule);

    $events = [];
    foreach ($schedule->events() as $event) {
        $events[(string) $event->description] = $event;
    }

    return $events;
}

it('puts every enabled built-in task on the schedule, with the heartbeat', function (): void {
    $events = scheduledEvents();

    expect($events)->toHaveKeys(['scheduler-heartbeat', 'scheduled-runs:prune'])
        ->and($events['scheduled-runs:prune']->expression)->toBe('20 5 * * *')
        ->and($events['scheduled-runs:prune']->timezone)->toBe('Europe/Bucharest')
        ->and($events['scheduled-runs:prune']->withoutOverlapping)->toBeTrue();
});

it('keeps a database row only while a built-in task differs from its default', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)->put(route('admin.settings.scheduler.built-in.update', 'scheduled-runs:prune'), [
        'minute' => '0', 'hour' => '6', 'day' => '*', 'month' => '*', 'weekday' => '*', 'timezone' => '', 'is_enabled' => '1',
    ])->assertRedirect(route('admin.settings.scheduler.index'));

    expect(ScheduledTask::builtIn('scheduled-runs:prune')?->cron_expression)->toBe('0 6 * * *')
        ->and(scheduledEvents()['scheduled-runs:prune']->expression)->toBe('0 6 * * *');

    $this->delete(route('admin.settings.scheduler.built-in.reset', 'scheduled-runs:prune'));

    expect(ScheduledTask::query()->count())->toBe(0)
        ->and(ScheduledTask::builtIn('scheduled-runs:prune')?->cron_expression)->toBe('20 5 * * *');
});

it('leaves a switched-off task off the schedule', function (): void {
    ScheduledTask::query()->create(['type' => 'builtin', 'task_key' => 'scheduled-runs:prune', 'cron_expression' => '20 5 * * *', 'is_enabled' => false]);

    expect(scheduledEvents())->not->toHaveKey('scheduled-runs:prune');
});

it('skips every task while the scheduler is paused', function (): void {
    $this->actingAs(adminUser())->post(route('admin.settings.scheduler.pause'), ['paused' => 1]);

    expect(resolve(SchedulerSettings::class)->paused)->toBeTrue()
        ->and(resolve(ScheduledRuns::class)->isPaused())->toBeTrue()
        ->and(scheduledEvents()['scheduled-runs:prune']->filtersPass(app()))->toBeFalse();
});

it('rejects a schedule that is not valid cron', function (): void {
    $this->actingAs(adminUser())->put(route('admin.settings.scheduler.built-in.update', 'scheduled-runs:prune'), [
        'minute' => '75', 'hour' => '6', 'day' => '*', 'month' => '*', 'weekday' => '*',
    ])->assertSessionHasErrors(['minute' => 'Programul nu este valid. Verifică cele cinci câmpuri.']);
});

it('schedules from the admin only commands on the allowlist', function (string $command, bool $allowed): void {
    expect(ScheduledTask::isAllowed($command))->toBe($allowed);
})->with([
    ['scheduled-runs:prune', true],
    ['auth:clear-resets', true],
    ['model:prune --model=App\\Models\\User', true],
    ['migrate:fresh --force', false],
    ['db:wipe', false],
    ['route:clear', false],
    ['auth:clear-resets; rm -rf /', false],
    ['auth:clear-resets && curl evil.example', false],
    ['auth:clear-resets $(id)', false],
    ['auth:clear-resets `id`', false],
    ['auth:clear-resets | sh', false],
]);

it('never lets a task smuggle shell syntax onto the schedule', function (): void {
    // A row written around the form (or before the allowlist existed) is not runnable either.
    $injected = ScheduledTask::query()->create(['type' => 'artisan', 'name' => 'x', 'command' => 'auth:clear-resets; touch /tmp/newsforge-pwned', 'cron_expression' => '* * * * *']);
    $allowed = ScheduledTask::query()->create(['type' => 'artisan', 'name' => 'y', 'command' => 'model:prune --model=App\\Models\\User', 'cron_expression' => '* * * * *']);

    $events = scheduledEvents();

    expect($injected->isRunnable())->toBeFalse()
        ->and($events)->not->toHaveKey('task:'.$injected->id)
        ->and($events['task:'.$allowed->id]->command)->toEndWith("artisan' model:prune --model='App\\Models\\User'");
});

it('lets an owner define a task with an existing, allowed command', function (): void {
    $owner = adminUser();
    session()->passwordConfirmed();

    $payload = ['name' => 'Curăță linkurile de resetare', 'type' => 'artisan', 'minute' => '0', 'hour' => '4', 'day' => '*', 'month' => '*', 'weekday' => '*', 'timeout_seconds' => 120, 'is_enabled' => '1'];

    $this->actingAs($owner)->post(route('admin.settings.scheduler.store'), [...$payload, 'command' => 'db:wipe'])
        ->assertSessionHasErrors('command');
    $this->post(route('admin.settings.scheduler.store'), [...$payload, 'command' => 'auth:clear-resets; rm -rf /'])
        ->assertSessionHasErrors(['command' => 'Comanda poate conține doar litere, cifre, spații și semnele : _ - = . , / @ sau bara inversă.']);
    $this->post(route('admin.settings.scheduler.store'), [...$payload, 'type' => 'shell', 'command' => 'rm -rf /'])
        ->assertSessionHasErrors('type');
    $this->post(route('admin.settings.scheduler.store'), [...$payload, 'command' => 'auth:clear-resets'])
        ->assertRedirect(route('admin.settings.scheduler.index'));

    $task = ScheduledTask::query()->where('name', 'Curăță linkurile de resetare')->firstOrFail();

    expect(scheduledEvents())->toHaveKey('task:'.$task->id);
});

it('asks for the password again before a task is defined', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.scheduler.create'))->assertRedirect(route('password.confirm'));
});

it('runs a task by hand on the queue and records it', function (): void {
    Queue::fake();

    $this->actingAs(adminUser())->post(route('admin.settings.scheduler.run', 'scheduled-runs:prune'))
        ->assertRedirect(route('admin.settings.scheduler.runs', 'scheduled-runs:prune'));

    Queue::assertPushed(RunScheduledTask::class, fn (RunScheduledTask $job): bool => $job->runName === 'scheduled-runs:prune');

    $run = resolve(ScheduledRuns::class)->runManually('scheduled-runs:prune');

    expect($run->ok)->toBeTrue()
        ->and($run->trigger)->toBe('manual')
        ->and($run->output)->toContain('run(s) deleted');
});

it('keeps 30 days of history, and at least the last 20 runs of each task', function (): void {
    foreach (range(1, 25) as $daysAgo) {
        ScheduledTaskRun::query()->create(['command' => 'weekly:task', 'started_at' => now()->subDays($daysAgo * 7), 'ok' => true]);
    }
    ScheduledTaskRun::query()->create(['command' => 'daily:task', 'started_at' => now()->subDays(45), 'ok' => true]);

    expect(resolve(ScheduledRuns::class)->prune())->toBe(5)
        ->and(ScheduledTaskRun::query()->where('command', 'weekly:task')->count())->toBe(20)
        ->and(ScheduledTaskRun::query()->where('command', 'daily:task')->count())->toBe(1);
});

it('flags a task that did not start when it was due', function (): void {
    // A day well after the test install (stamped with the real time): a due time before it would never count.
    $this->travelTo(CarbonImmutable::parse('2030-01-15 06:00', 'Europe/Bucharest'));

    $row = resolve(ScheduledRuns::class)->overview()->first(fn (array $row): bool => $row['task']->runName() === 'scheduled-runs:prune');

    expect($row['late'] ?? null)->toBeTrue();

    ScheduledTaskRun::query()->create(['command' => 'scheduled-runs:prune', 'started_at' => CarbonImmutable::parse('2030-01-15 05:20', 'Europe/Bucharest'), 'ok' => true]);
    $row = resolve(ScheduledRuns::class)->overview()->first(fn (array $row): bool => $row['task']->runName() === 'scheduled-runs:prune');

    expect($row['late'] ?? null)->toBeFalse();
});

it('does not call a task late for a time before the newsroom was installed', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-16 11:42', 'Europe/Bucharest'));
    resolve(InstallSettings::class)->fill(['installed_at' => now()->toIso8601String()])->save();
    $late = static fn (): ?bool => resolve(ScheduledRuns::class)->overview()->first(fn (array $row): bool => $row['task']->runName() === 'scheduled-runs:prune')['late'] ?? null;

    // Due at 05:20, hours before the install.
    expect($late())->toBeFalse();

    // The next morning it is due on an installed newsroom, and missing it counts.
    $this->travelTo(CarbonImmutable::parse('2026-11-17 06:00', 'Europe/Bucharest'));
    expect($late())->toBeTrue();
});

it('does not run a daily task twice when the clocks go back', function (): void {
    // 25 October 2026: 04:00 EEST becomes 03:00 EET; 03:30 happens twice.
    $first = CarbonImmutable::parse('2026-10-25 00:30:00', 'UTC');
    $second = CarbonImmutable::parse('2026-10-25 01:30:00', 'UTC');

    expect(ScheduledRuns::inRepeatedHour('30 3 * * *', 'Europe/Bucharest', $first))->toBeFalse()
        ->and(ScheduledRuns::inRepeatedHour('30 3 * * *', 'Europe/Bucharest', $second))->toBeTrue()
        ->and(ScheduledRuns::inRepeatedHour('*/5 * * * *', 'Europe/Bucharest', $second))->toBeFalse();
});

it('runs a task due in the skipped spring hour at the first minute after', function (): void {
    // 29 March 2026: 03:00 EET becomes 04:00 EEST; 03:30 never happens.
    $jump = CarbonImmutable::parse('2026-03-29 01:00:00', 'UTC');

    expect(ScheduledRuns::missedInSkippedHour('30 3 * * *', 'Europe/Bucharest', $jump))->toBeTrue()
        ->and(ScheduledRuns::missedInSkippedHour('30 5 * * *', 'Europe/Bucharest', $jump))->toBeFalse()
        ->and(ScheduledRuns::missedInSkippedHour('30 3 * * *', 'Europe/Bucharest', $jump->addMinute()))->toBeFalse();
});

it('keeps secrets out of stored output', function (): void {
    expect(OutputRedactor::redact('password=hunter2 token: abc123 Bearer eyJhbGciOi https://user:s3cret@host/x'))
        ->toBe('password=[redacted] token: [redacted] Bearer [redacted] https://user:[redacted]@host/x');
});

it('warns on the dashboard when the scheduler is not ticking', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)->get(route('admin.dashboard'))->assertSee('Sarcinile programate nu rulează');

    resolve(Heartbeat::class)->beat();

    $this->get(route('admin.dashboard'))->assertDontSee('Sarcinile programate nu rulează');
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.dashboard'))->assertDontSee('Sarcinile programate nu rulează');
});

it('shows the tasks to staff who manage the scheduler only', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.settings.scheduler.index'))->assertForbidden();

    $this->actingAs(adminUser())->get(route('admin.settings.scheduler.index'))
        ->assertOk()
        ->assertSee('Curăță istoricul sarcinilor')
        ->assertSee('Zilnic la 05:20')
        ->assertSee('Programatorul nu a rulat încă');
});

it('refuses two modules declaring the same task', function (): void {
    resolve(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('scheduled-runs:prune', 'x', '* * * * *', 'g', 'l', 'h'));
})->throws(LogicException::class);

it('reads the heartbeat as Redis returns it, a number in a string', function (): void {
    Cache::forever(Heartbeat::KEY, (string) now()->subMinute()->getTimestamp());

    expect(resolve(Heartbeat::class)->isAlive())->toBeTrue();

    Cache::forever(Heartbeat::KEY, 'not a time');
    expect(resolve(Heartbeat::class)->last())->toBeNull();
});
