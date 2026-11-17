<?php

declare(strict_types=1);

namespace App\Modules\Live\Actions;

use App\Modules\Live\Models\Coverage;

/** Starts, updates and ends a story's live coverage. */
final readonly class RunCoverage
{
    public function start(int $articleId): Coverage
    {
        $coverage = Coverage::query()->firstOrNew(['article_id' => $articleId]);
        $coverage->started_at ??= now()->toImmutable();
        $coverage->ended_at = null;
        $coverage->save();

        return $coverage;
    }

    public function summarise(int $articleId, ?string $summary, ?string $wrapupUrl): void
    {
        Coverage::query()->whereKey($articleId)->update([
            'summary' => $summary !== null && trim($summary) !== '' ? trim($summary) : null,
            'wrapup_url' => $wrapupUrl !== null && trim($wrapupUrl) !== '' ? trim($wrapupUrl) : null,
        ]);
    }

    public function end(int $articleId): void
    {
        Coverage::query()->whereKey($articleId)->whereNull('ended_at')->update(['ended_at' => now()]);
    }

    public function resume(int $articleId): void
    {
        Coverage::query()->whereKey($articleId)->update(['ended_at' => null]);
    }
}
