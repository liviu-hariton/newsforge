<?php

declare(strict_types=1);

namespace App\Modules\Wire\Console;

use App\Modules\Wire\Actions\PollSource;
use App\Modules\Wire\Models\WireSource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Reads every wire source that is due (each has its own interval). */
#[Description('Read the wire and partner feeds that are due')]
#[Signature('wire:poll')]
final class PollWireCommand extends Command
{
    public function handle(PollSource $poll): int
    {
        $new = 0;

        foreach (WireSource::query()->where('is_active', true)->get() as $source) {
            if ($source->isDue()) {
                $new += $poll->handle($source);
            }
        }

        $this->info($new.' new items');

        return self::SUCCESS;
    }
}
