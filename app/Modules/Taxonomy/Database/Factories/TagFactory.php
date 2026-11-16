<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Database\Factories;

use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * Builds the record only; claim its address with the Save action (tests use it).
 *
 * @extends Factory<Tag>
 */
final class TagFactory extends Factory
{
    #[Override]
    protected $model = Tag::class;

    /** @return array<model-property<Tag>, mixed> */
    #[Override]
    public function definition(): array
    {
        $name = Str::ucfirst(fake()->unique()->word().' '.fake()->word());

        return ['name' => ['ro' => $name], 'slug' => ['ro' => Str::slug($name)]];
    }
}
