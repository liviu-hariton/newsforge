<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

interface TermUsages
{
    /** @param class-string<TermUsage> $usage */
    public function register(string $usage): void;

    /**
     * Summed over every registered usage.
     *
     * @param  list<int>  $ids
     * @return array<int, int> id => count
     */
    public function counts(string $type, array $ids): array;
}
