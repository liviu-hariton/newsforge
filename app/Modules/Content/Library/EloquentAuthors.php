<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Contracts\Authors;
use App\Modules\Content\Models\Author;
use App\Modules\Taxonomy\Contracts\SlugRegistry;

final readonly class EloquentAuthors implements Authors
{
    public function __construct(private SlugRegistry $slugs) {}

    public function active(): array
    {
        return array_values(Author::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Author $author): array => ['id' => $author->id, 'name' => $author->name])->all());
    }

    public function many(array $ids, string $locale): array
    {
        if ($ids === []) {
            return [];
        }

        $this->slugs->prime(Author::TYPE, $ids, $locale);

        return array_values(Author::query()->whereKey($ids)->orderBy('name')->get(['id', 'name'])
            ->map(fn (Author $author): array => ['id' => $author->id, 'name' => $author->name, 'url' => $this->slugs->url(Author::TYPE, $author->id, $locale)])->all());
    }
}
