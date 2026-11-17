<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Contracts\Authors;
use App\Modules\Content\Models\Author;

final readonly class EloquentAuthors implements Authors
{
    public function active(): array
    {
        return array_values(Author::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Author $author): array => ['id' => $author->id, 'name' => $author->name])->all());
    }
}
