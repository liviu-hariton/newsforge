<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

/**
 * How many records of a module use a term. Content registers one so a
 * category that still has stories cannot be deleted, and lists show counts.
 */
interface TermUsage
{
    /**
     * @param  list<int>  $ids
     * @return array<int, int> id => count
     */
    public function counts(string $type, array $ids): array;
}
