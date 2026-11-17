<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\TermData;

/**
 * Categories, tags and topics for other modules: names and URLs in an
 * edition, the category tree and lookups for forms.
 */
interface Terms
{
    public const string CATEGORY = 'category';

    public const string TAG = 'tag';

    public const string TOPIC = 'topic';

    public function find(string $type, int $id, ?string $locale = null): ?TermData;

    /**
     * @param  list<int>  $ids
     * @return list<TermData> in the order of $ids
     */
    public function many(string $type, array $ids, ?string $locale = null): array;

    /**
     * The category and its ancestors, root first (for breadcrumbs).
     *
     * @return list<TermData>
     */
    public function categoryTrail(int $id, ?string $locale = null): array;

    /**
     * The category and every category below it.
     *
     * @return list<int>
     */
    public function categoryWithDescendants(int $id): array;

    /**
     * Active categories in tree order with their depth, for menus and selects.
     *
     * @return list<array{term: TermData, depth: int}>
     */
    public function categoryTree(?string $locale = null): array;

    /**
     * Tag ids for the names typed in an editor, creating the missing ones.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    public function tagIds(array $names, string $locale): array;

    /**
     * Every category (active), tag or topic (active) of a type with an address, for sitemaps.
     *
     * @return list<TermData>
     */
    public function all(string $type, ?string $locale = null): array;

    /**
     * @return list<TermData> active topics, newest first
     */
    public function topics(?string $locale = null): array;
}
