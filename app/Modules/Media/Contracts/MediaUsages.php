<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

interface MediaUsages
{
    /** @param class-string<MediaUsage> $usage */
    public function register(string $usage): void;

    /** @return list<array{label: string, url: string|null}> */
    public function usedBy(int $mediaId): array;
}
