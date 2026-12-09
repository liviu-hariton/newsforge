<?php

declare(strict_types=1);

namespace App\Modules\Import\Jobs;

use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Support\WordpressImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Works on an import for up to two minutes, then queues itself again, so a
 * large site never holds a worker for long and a cancel takes effect soon.
 */
#[Timeout(self::TIMEOUT)]
#[Tries(1)]
final class RunImport implements ShouldQueue
{
    use Queueable;

    private const int SECONDS = 120;

    private const int TIMEOUT = 900;

    public function __construct(public int $importId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping('import-'.$this->importId)->dontRelease()->expireAfter(self::TIMEOUT)];
    }

    public function handle(WordpressImporter $importer): void
    {
        $until = microtime(true) + self::SECONDS;

        do {
            $run = ImportRun::query()->find($this->importId);
            $more = $run instanceof ImportRun && $importer->step($run);
        } while ($more && microtime(true) < $until);

        if ($more) {
            dispatch(new self($this->importId));
        }
    }

    public function failed(?Throwable $error): void
    {
        $run = ImportRun::query()->find($this->importId);

        if ($run instanceof ImportRun && $run->isActive()) {
            resolve(WordpressImporter::class)->fail($run, 'unexpected');
        }
    }
}
