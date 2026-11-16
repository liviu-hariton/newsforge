<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Database\Factories;

use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * Builds the record only; claim its address with the Save action (tests use it).
 *
 * @extends Factory<Category>
 */
final class CategoryFactory extends Factory
{
    #[Override]
    protected $model = Category::class;

    /** @return array<model-property<Category>, mixed> */
    #[Override]
    public function definition(): array
    {
        $name = Str::ucfirst(fake()->unique()->word().' '.fake()->word());

        return ['name' => ['ro' => $name], 'slug' => ['ro' => Str::slug($name)], 'position' => 0, 'is_active' => true];
    }
}
