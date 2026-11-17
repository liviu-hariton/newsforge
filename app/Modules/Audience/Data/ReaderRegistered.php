<?php

declare(strict_types=1);

namespace App\Modules\Audience\Data;

/** A reader opened an account. */
final readonly class ReaderRegistered
{
    public function __construct(public int $readerId) {}
}
