<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Actions;

use Illuminate\Support\Facades\DB;

/** Notes addresses for the next IndexNow run (the outbox; duplicates collapse). */
final readonly class QueueIndexNow
{
    /** @param list<string> $urls */
    public function handle(array $urls): void
    {
        $now = now();
        $rows = array_map(static fn (string $url): array => ['url' => $url, 'created_at' => $now], array_values(array_unique(array_filter($urls))));

        if ($rows !== []) {
            DB::table('indexnow_pending')->insertOrIgnore($rows);
        }
    }
}
