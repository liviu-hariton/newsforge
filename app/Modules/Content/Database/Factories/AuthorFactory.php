<?php

declare(strict_types=1);

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/** @extends Factory<Author> */
final class AuthorFactory extends Factory
{
    #[Override]
    protected $model = Author::class;

    /** @return array<model-property<Author>, mixed> */
    #[Override]
    public function definition(): array
    {
        $name = fake()->unique()->name();

        return ['name' => $name, 'slug' => Str::slug($name), 'is_active' => true];
    }
}
