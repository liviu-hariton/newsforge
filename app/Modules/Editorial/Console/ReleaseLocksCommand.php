<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Console;

use App\Modules\Editorial\Support\Locks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Release editing locks whose editor stopped sending a heartbeat')]
#[Signature('editorial:release-locks')]
final class ReleaseLocksCommand extends Command
{
    public function handle(Locks $locks): int
    {
        $this->components->info(sprintf('%d stale lock(s) released.', $locks->releaseStale()));

        return self::SUCCESS;
    }
}
