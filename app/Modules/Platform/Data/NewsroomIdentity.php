<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

final readonly class NewsroomIdentity
{
    /**
     * @param  list<string>  $profiles
     */
    public function __construct(
        public string $name,
        public ?string $tagline,
        public ?string $legalName,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public ?int $foundingYear,
        public ?string $logoUrl,
        public ?string $logoDarkUrl,
        public array $profiles,
        public bool $showPoweredBy,
    ) {}
}
