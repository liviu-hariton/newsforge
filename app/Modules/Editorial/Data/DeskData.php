<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Data;

final readonly class DeskData
{
    public function __construct(public int $id, public string $name) {}
}
