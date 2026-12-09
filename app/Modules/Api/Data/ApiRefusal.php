<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

use RuntimeException;

/**
 * A write the resource will not do: the caller's creator lacks the
 * permission (403), or the record cannot be changed now (409). The code is
 * the error's machine name; its message is the lang line api.errors.{code}.
 */
final class ApiRefusal extends RuntimeException
{
    public function __construct(public readonly string $error, public readonly int $status = 409)
    {
        parent::__construct($error);
    }

    public static function forbidden(): self
    {
        return new self('not_permitted', 403);
    }
}
