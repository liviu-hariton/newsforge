<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Support;

/** Integer ids from request input or a query, whatever form they came in. */
final class Ids
{
    /**
     * @param  iterable<mixed>|mixed  $values
     * @return list<int> unique, without zero
     */
    public static function of(mixed $values): array
    {
        $ids = [];

        foreach (is_iterable($values) ? $values : [] as $value) {
            if (is_numeric($value) && (int) $value > 0) {
                $ids[(int) $value] = (int) $value;
            }
        }

        return array_values($ids);
    }
}
