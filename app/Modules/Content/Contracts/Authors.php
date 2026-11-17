<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/** Bylines for other modules (search filters, newsletters). */
interface Authors
{
    /** @return list<array{id: int, name: string}> active authors, by name */
    public function active(): array;

    /**
     * Authors by id, with their page in an edition (for follows).
     *
     * @param  list<int>  $ids
     * @return list<array{id: int, name: string, url: string|null}> by name
     */
    public function many(array $ids, string $locale): array;
}
