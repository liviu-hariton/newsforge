<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use Illuminate\Validation\ValidationException;

/**
 * Starts the article's version for another edition: a draft in the same
 * translation group, with the original's texts to translate, its category,
 * image and authors. hreflang links the two once both are published.
 */
final readonly class CreateTranslation
{
    public function __construct(private SaveArticle $save) {}

    public function handle(Article $article, string $locale, ?int $userId = null): Article
    {
        $existing = Article::query()->where('translation_group', $article->translation_group)->where('locale', $locale)->first();

        if ($existing instanceof Article) {
            return $existing;
        }

        if ($locale === $article->locale) {
            throw ValidationException::withMessages(['locale' => __('content.translations.same_edition')]);
        }

        $copy = $this->save->handle(new Article, [
            'locale' => $locale,
            'headline' => $article->headline,
            'subheadline' => $article->subheadline,
            'standfirst' => $article->standfirst,
            'key_points' => $article->key_points ?? [],
            'body' => $article->body,
            'genre' => $article->genre->value,
            'genre_data' => $article->genre_data ?? [],
            'category_id' => $article->category_id,
            'lead_media_id' => $article->lead_media_id,
            'is_premium' => $article->is_premium,
            'author_ids' => $article->authorIds(),
            'topic_ids' => $article->topicIds(),
        ], $userId);

        $copy->forceFill(['translation_group' => $article->translation_group, 'status' => ArticleStatus::Draft])->save();

        return $copy;
    }
}
