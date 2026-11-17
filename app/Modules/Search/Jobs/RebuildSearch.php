<?php

declare(strict_types=1);

namespace App\Modules\Search\Jobs;

use App\Modules\Search\Actions\RebuildSearchIndex;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;

/** Rebuilds the search index after Settings → Search changes, or from its button. One at a time. */
#[Timeout(3600)]
#[Tries(1)]
#[UniqueFor(3600)]
final class RebuildSearch implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(RebuildSearchIndex $rebuild): void
    {
        $rebuild->handle();
    }
}
