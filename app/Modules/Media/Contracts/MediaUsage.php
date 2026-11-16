<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

/**
 * Where a module uses images. Content registers one, so the library can show
 * where an image appears and refuse to delete one that is still used.
 */
interface MediaUsage
{
    /**
     * @return list<array{label: string, url: string|null}>
     */
    public function usedBy(int $mediaId): array;
}
