<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Data;

use RuntimeException;

final class SlugTaken extends RuntimeException
{
    public function __construct(public readonly string $path, public readonly bool $reserved = false)
    {
        parent::__construct(sprintf('The path "%s" is %s.', $path, $reserved ? 'reserved' : 'taken'));
    }
}
