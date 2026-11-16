<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Database\Factories;

use App\Modules\Taxonomy\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * Builds the record only; claim its address with the Save action (tests use it).
 *
 * @extends Factory<Topic>
 */
final class TopicFactory extends Factory
{
    #[Override]
    protected $model = Topic::class;

    /** @return array<model-property<Topic>, mixed> */
    #[Override]
    public function definition(): array
    {
        $name = Str::ucfirst(fake()->unique()->word().' '.fake()->word());

        return ['title' => ['ro' => $name], 'slug' => ['ro' => Str::slug($name)], 'is_series' => false, 'is_active' => true];
    }
}
