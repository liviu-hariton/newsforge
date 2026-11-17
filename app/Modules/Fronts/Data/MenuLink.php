<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Data;

final readonly class MenuLink
{
    public function __construct(public string $label, public string $url) {}
}
