<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

/** One page of a list: its records (as the API shows them) and how many match in all. */
final readonly class ApiPage
{
    /** @param  list<array<string, mixed>>  $items */
    public function __construct(public array $items, public int $total) {}
}
