<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Library;

use App\Modules\Analytics\Contracts\MostRead;

/** Until page counts are kept: nothing is "most read", so the slot stays hidden. */
final readonly class NoCounts implements MostRead
{
    public function articleIds(string $locale, string $period = self::DAY, int $limit = 5): array
    {
        return [];
    }
}
