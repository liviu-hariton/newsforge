<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Contracts;

use Illuminate\Http\Request;

/** Counts a story's page view: no cookie, address or browser kept; robots and prefetches skipped. */
interface PageCounts
{
    public function hit(Request $request, int $articleId, string $locale): void;
}
