<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Jobs;

use App\Modules\Fediverse\Actions\ApplyActivity;
use App\Modules\Fediverse\Models\FediverseActivity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

#[Tries(3)]
final class ProcessActivity implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $activityId) {}

    public function handle(ApplyActivity $apply): void
    {
        $activity = FediverseActivity::query()->find($this->activityId);

        if ($activity !== null) {
            $apply->handle($activity);
        }
    }
}
