<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Data;

/** Where a story stands in its desk's workflow, for boards and lists. */
final readonly class StageData
{
    public function __construct(public int $deskId, public string $label, public StageKind $kind) {}
}
