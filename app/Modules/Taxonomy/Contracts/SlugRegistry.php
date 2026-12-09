<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\SlugTaken;

/**
 * Every public path goes through here (CLAUDE.md › Architecture). Modules
 * claim paths for their records; old paths stay behind as 301s.
 */
interface SlugRegistry
{
    /**
     * Makes $path the current address of the record in that edition. Its
     * previous path stays and redirects here. An old, redirecting path of
     * another record may be taken over; a current one may not.
     *
     * $underReserved lets a module claim below a reserved prefix it owns,
     * e.g. author pages at "autor/{slug}".
     *
     * @throws SlugTaken when the path is reserved or another record holds it
     */
    public function claim(string $type, int $id, string $locale, string $path, bool $underReserved = false): void;

    /**
     * Records an old address of the record (an imported site's permalink): it
     * redirects (301) to the record's current path. Nothing is taken from
     * another record, and a reserved single segment is refused.
     *
     * @return bool whether the path now redirects to the record
     */
    public function redirect(string $type, int $id, string $locale, string $path): bool;

    /** Whether the record could claim $path (reserved paths and other owners' current paths are not). */
    public function isAvailable(string $locale, string $path, ?string $type = null, ?int $id = null): bool;

    public function resolve(string $locale, string $path): ?SlugMatch;

    /** The record's current path in that edition, without slashes, or null. */
    public function currentPath(string $type, int $id, string $locale): ?string;

    /** The absolute URL of the record in that edition (with the edition prefix), or null. */
    public function url(string $type, int $id, string $locale): ?string;

    /**
     * Loads the current paths of many records in one query, so the url() calls
     * that follow (a list, a front) need no query each.
     *
     * @param  list<int>  $ids
     */
    public function prime(string $type, array $ids, string $locale): void;

    /** The record's most recent address in that edition, current or retired (for IndexNow after a take-down). */
    public function lastUrl(string $type, int $id, string $locale): ?string;

    /**
     * @return array<string, string> locale => absolute URL, for hreflang
     */
    public function urls(string $type, int $id): array;

    /** Drops the record's current paths; old addresses then answer 410 Gone. */
    public function retire(string $type, int $id): void;

    /** Normalises a path: lowercase, no leading, trailing or doubled slashes. */
    public function normalise(string $path): string;
}
