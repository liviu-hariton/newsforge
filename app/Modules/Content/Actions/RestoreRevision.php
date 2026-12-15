<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleRevision;
use App\Modules\Content\Support\KeyPointList;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;

/**
 * Brings back an earlier version's texts and choices as a new save; the
 * history keeps everything in between.
 */
final readonly class RestoreRevision
{
    public function __construct(private SaveArticle $save, private Terms $terms) {}

    public function handle(Article $article, ArticleRevision $revision, ?int $userId = null): Article
    {
        $s = $revision->snapshot;
        $string = static fn (string $key): ?string => is_string($s[$key] ?? null) ? $s[$key] : null;
        $ints = static fn (string $key): array => array_values(array_filter(array_map(static fn (mixed $v): ?int => is_numeric($v) ? (int) $v : null, is_array($s[$key] ?? null) ? $s[$key] : [])));
        $tags = array_values(array_map(static fn (TermData $term): string => $term->name, $this->terms->many('tag', $ints('tag_ids'), $article->locale)));
        $genreData = [];

        foreach (is_array($s['genre_data'] ?? null) ? $s['genre_data'] : [] as $key => $value) {
            $genreData[(string) $key] = $value;
        }

        $body = is_array($s['body'] ?? null) ? $s['body'] : null;

        return $this->save->handle($article, [
            'headline' => $string('headline') ?? $article->headline,
            'subheadline' => $string('subheadline'),
            'standfirst' => $string('standfirst'),
            'key_points' => KeyPointList::parse(is_array($s['key_points'] ?? null) ? implode("\n", array_filter($s['key_points'], is_string(...))) : ''),
            'body' => $body,
            'slug' => $string('slug'),
            'genre' => $string('genre') ?? $article->genre->value,
            'genre_data' => $genreData,
            'category_id' => is_numeric($s['category_id'] ?? null) ? (int) $s['category_id'] : null,
            'lead_media_id' => is_numeric($s['lead_media_id'] ?? null) ? (int) $s['lead_media_id'] : null,
            'seo_title' => $string('seo_title'),
            'seo_description' => $string('seo_description'),
            'social_title' => $string('social_title'),
            'social_description' => $string('social_description'),
            'is_premium' => (bool) ($s['is_premium'] ?? false),
            'author_ids' => $ints('author_ids'),
            'tags' => $tags,
            'topic_ids' => $ints('topic_ids'),
        ], $userId);
    }
}
