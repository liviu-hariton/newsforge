<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Data;

use Carbon\CarbonImmutable;

final readonly class StorylinePage
{
    public function __construct(public string $url, public ?CarbonImmutable $modifiedAt) {}
}
