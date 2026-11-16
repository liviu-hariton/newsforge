<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Scheduler\ScheduledRuns;
use Carbon\CarbonImmutable;
use Cron\CronExpression;
use DateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;
use Throwable;

/**
 * One task on the schedule:
 * - builtin: declared in the ScheduledTaskRegistry by its module. A row exists
 *   only while an admin changed its schedule, time zone or switched it off;
 *   otherwise builtIn() returns an unsaved default. Runs go under its key.
 * - artisan / shell: defined in the admin. Runs go under "task:{id}".
 *
 * @property int $id
 * @property string $type builtin|artisan|shell
 * @property string|null $task_key
 * @property string|null $name
 * @property string|null $command
 * @property string $cron_expression
 * @property string|null $timezone
 * @property int $timeout_seconds
 * @property bool $is_enabled
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'task_key', 'name', 'command', 'cron_expression', 'timezone', 'timeout_seconds', 'is_enabled', 'created_by', 'updated_by'])]
final class ScheduledTask extends Model
{
    /**
     * One argument of an Artisan task: a name, an option (--days=30) or a value.
     * Letters, digits and : _ - = . , / @ \ only, so nothing reaches a shell.
     */
    private const string ARGUMENT = '/^[A-Za-z0-9:_\-=.,\/@\\\\]+$/';

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['timeout_seconds' => 300, 'is_enabled' => true];

    /**
     * An Artisan command line split into its name and parameters for
     * Schedule::command(), or null when any part falls outside the allowed
     * characters. "--key=value" becomes ['--key' => 'value'] because Laravel
     * escapes values but leaves anything starting with "--" as it is.
     *
     * @return array{0: string, 1: array<int|string, string>}|null
     */
    public static function parseArtisan(string $command): ?array
    {
        $tokens = preg_split('/\s+/', trim($command), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($tokens === [] || array_any($tokens, static fn (string $token): bool => preg_match(self::ARGUMENT, $token) !== 1)) {
            return null;
        }

        $name = array_shift($tokens);
        $parameters = [];

        foreach ($tokens as $token) {
            if (preg_match('/^(--[A-Za-z0-9][A-Za-z0-9_\-]*)=(.*)$/', $token, $option) === 1) {
                $parameters[$option[1]] = $option[2];
            } elseif (str_starts_with($token, '-') && preg_match('/^--?[A-Za-z0-9][A-Za-z0-9_\-]*$/', $token) !== 1) {
                return null;
            } else {
                $parameters[] = $token;
            }
        }

        return [$name, $parameters];
    }

    /** The command's name (its first word). */
    public static function artisanName(string $command): string
    {
        $name = strtok(trim($command), " \t");

        return is_string($name) ? $name : '';
    }

    /**
     * Commands a task defined in the admin may run: those the built-in tasks
     * use, and newsforge.scheduler.allowed_commands. Everything else is refused.
     *
     * @return list<string>
     */
    public static function allowedCommands(): array
    {
        $configured = config('newsforge.scheduler.allowed_commands');
        $builtIn = array_map(
            static fn (ScheduledTaskDefinition $task): string => self::artisanName($task->command),
            array_values(resolve(ScheduledTaskRegistry::class)->all()),
        );

        return array_values(array_unique([...$builtIn, ...array_filter(is_array($configured) ? $configured : [], is_string(...))]));
    }

    /** Whether an Artisan command line may be scheduled from the admin. */
    public static function isAllowed(string $command): bool
    {
        $parsed = self::parseArtisan($command);

        return $parsed !== null && in_array($parsed[0], self::allowedCommands(), true);
    }

    public static function shellAllowed(): bool
    {
        return (bool) config('newsforge.scheduler.allow_shell');
    }

    /**
     * A built-in task as it stands: its saved changes, or the registry's default
     * (unsaved). Null for a key no module declares.
     *
     * @param  Collection<string, self>|null  $rows  saved built-in rows keyed by task key, when already read
     */
    public static function builtIn(string $key, ?Collection $rows = null): ?self
    {
        $definition = resolve(ScheduledTaskRegistry::class)->get($key);

        if (! $definition instanceof ScheduledTaskDefinition) {
            return null;
        }

        $row = $rows instanceof Collection ? $rows->get($key) : self::query()->where('task_key', $key)->first();

        return $row ?? new self(['type' => 'builtin', 'task_key' => $key, 'cron_expression' => $definition->cron, 'is_enabled' => true]);
    }

    /**
     * Every task: the built-in ones in registration order, then those defined in the admin by name.
     *
     * @return Collection<int, self>
     */
    public static function everything(): Collection
    {
        $rows = self::query()->get();
        $overrides = $rows->where('type', 'builtin')->keyBy(static fn (self $task): string => (string) $task->task_key);

        return collect(array_keys(resolve(ScheduledTaskRegistry::class)->all()))
            ->map(static fn (string $key): ?self => self::builtIn($key, $overrides))
            ->filter()
            ->concat($rows->where('type', '!=', 'builtin')->sortBy(static fn (self $task): string => mb_strtolower((string) $task->name)))
            ->values();
    }

    /** A task by the name its runs go under. */
    public static function fromRunName(string $name): ?self
    {
        if (preg_match('/^task:(\d+)$/', $name, $matches) === 1) {
            return self::query()->where('type', '!=', 'builtin')->find((int) $matches[1]);
        }

        return self::builtIn($name);
    }

    public function isBuiltIn(): bool
    {
        return $this->type === 'builtin';
    }

    public function runName(): string
    {
        return $this->isBuiltIn() ? (string) $this->task_key : 'task:'.$this->id;
    }

    public function definition(): ?ScheduledTaskDefinition
    {
        return $this->isBuiltIn() ? resolve(ScheduledTaskRegistry::class)->get((string) $this->task_key) : null;
    }

    /** The Artisan command line (without "php artisan"), or the shell command. */
    public function commandLine(): string
    {
        return $this->definition()->command ?? (string) $this->command;
    }

    public function label(): string
    {
        $definition = $this->definition();

        return $definition instanceof ScheduledTaskDefinition ? $this->text($definition->label) : (string) $this->name;
    }

    public function help(): ?string
    {
        $definition = $this->definition();

        return $definition instanceof ScheduledTaskDefinition ? $this->text($definition->help) : null;
    }

    /** Translated name of the area it belongs to; tasks defined in the admin sit together. */
    public function groupLabel(): string
    {
        $definition = $this->definition();

        return $this->text($definition instanceof ScheduledTaskDefinition ? $definition->group : 'platform.scheduler.custom_group');
    }

    public function matchesDefault(): bool
    {
        return $this->cron_expression === $this->definition()?->cron && blank($this->timezone) && $this->is_enabled;
    }

    /** A built-in task whose schedule, time zone or state differs from its default. */
    public function isCustomised(): bool
    {
        return $this->isBuiltIn() && $this->exists && ! $this->matchesDefault();
    }

    /** Whether the scheduler may run it on this server. */
    public function isRunnable(): bool
    {
        return match ($this->type) {
            'shell' => self::shellAllowed(),
            'artisan' => self::isAllowed((string) $this->command),
            default => $this->definition() instanceof ScheduledTaskDefinition,
        };
    }

    public function effectiveTimezone(): string
    {
        $default = config('app.timezone');

        return filled($this->timezone) ? (string) $this->timezone : (is_string($default) ? $default : 'UTC');
    }

    /**
     * @return array{minute: string, hour: string, day: string, month: string, weekday: string}
     */
    public function cronFields(): array
    {
        $parts = array_slice(array_pad(preg_split('/\s+/', trim($this->cron_expression)) ?: [], 5, '*'), 0, 5);

        return ['minute' => $parts[0], 'hour' => $parts[1], 'day' => $parts[2], 'month' => $parts[3], 'weekday' => $parts[4]];
    }

    /** The next time it is due, on its own clock. Null when switched off. */
    public function nextRunAt(): ?CarbonImmutable
    {
        return $this->is_enabled ? ($this->nextRuns(1)[0] ?? null) : null;
    }

    /**
     * @return list<CarbonImmutable>
     */
    public function nextRuns(int $count = 5): array
    {
        try {
            $timezone = $this->effectiveTimezone();
            $dates = new CronExpression($this->cron_expression)->getMultipleRunDates($count, now(), false, false, $timezone);

            return array_values(array_map(static fn (DateTime $at): CarbonImmutable => CarbonImmutable::instance($at)->setTimezone($timezone), $dates));
        } catch (Throwable) {
            return [];
        }
    }

    /** The last time it was due before now, on its own clock. */
    public function previousDueAt(): ?CarbonImmutable
    {
        try {
            $due = CarbonImmutable::instance(new CronExpression($this->cron_expression)->getPreviousRunDate(now(), 0, true, $this->effectiveTimezone()));

            return ScheduledRuns::dueAt($this->cron_expression, $this->effectiveTimezone(), $due);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Its runs, newest first (matched by name: a built-in task without changes has no row).
     *
     * @return Builder<ScheduledTaskRun>
     */
    public function runs(): Builder
    {
        return ScheduledTaskRun::query()->where('command', $this->runName())->latest('id');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'timeout_seconds' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    private function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : $key;
    }
}
