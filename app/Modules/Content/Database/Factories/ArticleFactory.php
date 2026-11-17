<?php

declare(strict_types=1);

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * A draft. Publish it with PublishArticle, which claims its address.
 *
 * @extends Factory<Article>
 */
final class ArticleFactory extends Factory
{
    #[Override]
    protected $model = Article::class;

    /** @return array<model-property<Article>, mixed> */
    #[Override]
    public function definition(): array
    {
        $headline = Str::ucfirst(fake()->unique()->sentence(6));

        return [
            'locale' => 'ro',
            'translation_group' => (string) Str::uuid(),
            'genre' => Genre::News,
            'status' => ArticleStatus::Draft,
            'headline' => rtrim($headline, '.'),
            'standfirst' => fake()->sentence(14),
            'body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => fake()->paragraph()]]]]],
            'body_text' => '',
            'slug' => Str::slug($headline),
        ];
    }
}
