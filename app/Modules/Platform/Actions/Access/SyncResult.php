<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

final readonly class SyncResult
{
    public function __construct(
        public int $added,
        public int $removed,
        public int $rolesCreated,
    ) {}
}
