<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

/**
 * Categories brought from another system (the WordPress importer); tags go
 * through Terms::tagIds. An existing category with the same slug under the
 * same parent is reused, so running an import twice adds nothing.
 */
interface TaxonomyImport
{
    public function category(string $name, ?string $slug, ?int $parentId, ?string $description, string $locale): int;
}
