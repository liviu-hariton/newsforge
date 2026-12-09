<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

final readonly class ImportedAuthor
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $email = null,
        public ?string $bio = null,
        public ?string $locale = null,
    ) {}
}
