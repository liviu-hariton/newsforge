<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Models\ScheduledTask;
use Closure;
use Cron\CronExpression;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The five cron fields (minute, hour, day, month, weekday) and the clock they
 * are read on; for a task defined in the admin, also its name, kind, command,
 * timeout and state.
 */
final class ScheduleRequest extends FormRequest
{
    private const array FIELDS = ['minute', 'hour', 'day', 'month', 'weekday'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $cronField = ['required', 'string', 'max:40', 'regex:/^[0-9*,\/\-]+$/'];
        $rules = array_fill_keys(self::FIELDS, $cronField) + [
            'timezone' => ['nullable', 'timezone'],
            'is_enabled' => ['boolean'],
        ];

        if ($this->isCustom()) {
            $rules += [
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', Rule::in(['artisan', 'shell'])],
                'command' => ['required', 'string', 'max:500'],
                'timeout_seconds' => ['required', 'integer', 'min:10', 'max:3600'],
            ];
        }

        return $rules;
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && ! CronExpression::isValidExpression($this->cron())) {
                    $validator->errors()->add('minute', (string) __('platform.scheduler.bad_cron'));
                }
            },
        ];
    }

    public function cron(): string
    {
        return implode(' ', array_map(fn (string $field): string => trim($this->string($field)->value()), self::FIELDS));
    }

    public function timezone(): ?string
    {
        $timezone = $this->string('timezone')->trim()->value();

        return $timezone === '' ? null : $timezone;
    }

    /**
     * @return array{name: string, type: string, command: string, cron_expression: string, timezone: string|null, timeout_seconds: int, is_enabled: bool}
     */
    public function customTask(): array
    {
        return [
            'name' => $this->string('name')->trim()->value(),
            'type' => $this->string('type')->value(),
            'command' => $this->string('command')->trim()->value(),
            'cron_expression' => $this->cron(),
            'timezone' => $this->timezone(),
            'timeout_seconds' => $this->integer('timeout_seconds'),
            'is_enabled' => $this->boolean('is_enabled'),
        ];
    }

    private function isCustom(): bool
    {
        $task = $this->route('task');

        return $this->routeIs('admin.settings.scheduler.store') || ($task instanceof ScheduledTask && ! $task->isBuiltIn());
    }
}
