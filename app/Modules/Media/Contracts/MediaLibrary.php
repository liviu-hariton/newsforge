<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

use App\Modules\Media\Data\MediaData;

/**
 * Images for other modules: stories, authors, pages and fronts keep a media
 * id and ask here for URLs, alt text and credits.
 */
interface MediaLibrary
{
    public function find(int $id, ?string $locale = null): ?MediaData;

    /**
     * @param  list<int>  $ids
     * @return array<int, MediaData> keyed by id
     */
    public function many(array $ids, ?string $locale = null): array;

    /** Moves a private (embargoed) image to the public disk; idempotent. */
    public function publish(int $id): void;

    /**
     * Ids among the given that are still private, for embargo checks.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function privateAmong(array $ids): array;
}
