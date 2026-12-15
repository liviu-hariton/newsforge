<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Data;

use Carbon\CarbonImmutable;

final readonly class PodcastPage
{
    /** @param  list<string>  $images */
    public function __construct(public string $url, public ?CarbonImmutable $modifiedAt, public array $images = []) {}
}
