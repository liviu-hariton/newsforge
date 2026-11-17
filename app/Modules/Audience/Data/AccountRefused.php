<?php

declare(strict_types=1);

namespace App\Modules\Audience\Data;

use RuntimeException;

/** Why an account action was refused: credentials, banned, email_taken, password, link. */
final class AccountRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
