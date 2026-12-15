<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleRevision;

/**
 * Keeps a version of the article as it is now. Identical consecutive
 * versions are not stored twice.
 */
final readonly class RecordRevision
{
    public function handle(Article $article, ?int $userId, ?string $summary = null): ArticleRevision
    {
        $snapshot = self::snapshot($article);
        $last = $article->revisions()->first();

        if ($last instanceof ArticleRevision && $last->snapshot === $snapshot && $summary === null) {
            return $last;
        }

        return ArticleRevision::query()->create([
            'article_id' => $article->id,
            'user_id' => $userId,
            'snapshot' => $snapshot,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function snapshot(Article $article): array
    {
        return [
            'headline' => $article->headline,
            'subheadline' => $article->subheadline,
            'standfirst' => $article->standfirst,
            'key_points' => $article->key_points,
            'body' => $article->body,
            'slug' => $article->slug,
            'genre' => $article->genre->value,
            'genre_data' => $article->genre_data,
            'category_id' => $article->category_id,
            'lead_media_id' => $article->lead_media_id,
            'seo_title' => $article->seo_title,
            'seo_description' => $article->seo_description,
            'social_title' => $article->social_title,
            'social_description' => $article->social_description,
            'is_premium' => $article->is_premium,
            'author_ids' => $article->authorIds(),
            'tag_ids' => $article->tagIds(),
            'topic_ids' => $article->topicIds(),
        ];
    }
}
