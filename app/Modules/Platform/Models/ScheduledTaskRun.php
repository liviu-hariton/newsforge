<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * One run of a scheduled task, recorded under the task's run name.
 *
 * @property int $id
 * @property string $command
 * @property string $trigger schedule|manual
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property bool|null $ok null while running
 * @property int|null $duration_ms
 * @property string|null $output
 */
#[Fillable(['command', 'trigger', 'started_at', 'finished_at', 'ok', 'duration_ms', 'output'])]
#[WithoutTimestamps]
final class ScheduledTaskRun extends Model
{
    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'ok' => 'boolean',
            'duration_ms' => 'integer',
        ];
    }
}
