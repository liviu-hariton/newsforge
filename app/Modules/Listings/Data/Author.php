<?php

declare(strict_types=1);

namespace App\Modules\Listings\Data;

/** Who posts a listing: a reader with an account, or someone known only by their e-mail address. */
final readonly class Author
{
    public function __construct(
        public ?int $readerId,
        public string $email,
        public string $name,
        public bool $member = false,
    ) {}
}
