<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Contracts;

/**
 * The most read stories in a period, from the newsroom's own counters (PLAN ›
 * Public site › Most read). Ids of live articles, most read first.
 */
interface MostRead
{
    public const string DAY = 'day';

    public const string WEEK = 'week';

    public const string MONTH = 'month';

    /** @return list<int> */
    public function articleIds(string $locale, string $period = self::DAY, int $limit = 5): array;
}
