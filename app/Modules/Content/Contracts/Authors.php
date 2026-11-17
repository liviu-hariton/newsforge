<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/** Bylines for other modules (search filters, newsletters). */
interface Authors
{
    /** @return list<array{id: int, name: string}> active authors, by name */
    public function active(): array;
}
