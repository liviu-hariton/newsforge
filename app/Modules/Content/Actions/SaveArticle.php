<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Body\Document;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Data\StoryContentChanged;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Support\Romanian;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Saves an article's texts and choices and keeps a revision. A published
 * article's new address is claimed at once (the old one redirects); a change
 * after publication that readers should know about is a typed update
 * (AddArticleUpdate), not this.
 */
final readonly class SaveArticle
{
    public function __construct(
        private ConnectionInterface $db,
        private RecordRevision $revisions,
        private SlugRegistry $slugs,
        private Terms $terms,
    ) {}

    /**
     * @param  array{headline: string, subheadline?: string|null, standfirst?: string|null, key_points?: list<string>, body?: array<mixed>|null, slug?: string|null, genre?: string, genre_data?: array<string, mixed>, category_id?: int|null, lead_media_id?: int|null, tags?: list<string>, topic_ids?: list<int>, author_ids?: list<int>, seo_title?: string|null, seo_description?: string|null, social_title?: string|null, social_description?: string|null, media_topics?: list<string>, is_premium?: bool, locale?: string}  $data
     */
    public function handle(Article $article, array $data, ?int $userId = null): Article
    {
        return $this->db->transaction(function () use ($article, $data, $userId): Article {
            $creating = ! $article->exists;
            // Everything a reader sees, as the revision history records it (body normalised: key order is not a change).
            $before = $creating ? null : $this->visible($article);
            $body = Document::normalise($data['body'] ?? $article->body);
            $text = Document::text($body);
            $words = Document::wordCount($text);
            $genre = Genre::tryFrom($data['genre'] ?? '') ?? ($creating ? Genre::News : $article->genre);

            $article->fill([
                'headline' => Romanian::commas(trim($data['headline'])),
                'subheadline' => Romanian::commasOrNull($data['subheadline'] ?? null),
                'standfirst' => Romanian::commasOrNull($data['standfirst'] ?? null),
                // Kept as they are when the caller does not send them (imports, translations, planning).
                'key_points' => array_key_exists('key_points', $data) ? (array_map(Romanian::commas(...), $data['key_points']) ?: null) : $article->key_points,
                'body' => $body,
                'body_text' => $text,
                'word_count' => $words,
                'read_minutes' => Document::readMinutes($words + Document::wordCount((string) ($data['standfirst'] ?? ''))),
                'genre' => $genre,
                'genre_data' => array_intersect_key($data['genre_data'] ?? [], array_flip($genre->fields())) ?: null,
                'category_id' => $data['category_id'] ?? null,
                'lead_media_id' => $data['lead_media_id'] ?? null,
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'social_title' => $data['social_title'] ?? null,
                'social_description' => $data['social_description'] ?? null,
                'is_premium' => $data['is_premium'] ?? false,
                'media_topics' => array_key_exists('media_topics', $data) ? ($data['media_topics'] ?: null) : $article->media_topics,
                'is_embargo' => $data['is_embargo'] ?? $article->is_embargo ?? false,
                'unpublish_at' => array_key_exists('unpublish_at', $data) ? (is_string($data['unpublish_at']) && $data['unpublish_at'] !== '' ? CarbonImmutable::parse($data['unpublish_at'], config()->string('app.timezone')) : null) : $article->unpublish_at,
                'updated_by' => $userId,
            ]);

            if ($creating) {
                $article->locale = $data['locale'] ?? config()->string('app.locale');
                $article->translation_group = (string) Str::uuid();
                $article->status = ArticleStatus::Draft;
                $article->created_by = $userId;
            }

            $slug = Str::slug(Romanian::commas((string) ($data['slug'] ?? ''))) ?: ($creating || $article->slug === '' ? Str::slug($article->headline) : $article->slug);
            $article->slug = mb_substr($slug, 0, 160) ?: 'articol';
            $article->save();

            $authors = [];

            foreach (array_values(array_unique($data['author_ids'] ?? [])) as $position => $authorId) {
                $authors[$authorId] = ['position' => $position];
            }

            $article->authors()->sync($authors);
            $article->syncTags($this->terms->tagIds($data['tags'] ?? [], $article->locale));
            $article->syncTopics($data['topic_ids'] ?? []);

            if ($article->isPublished()) {
                $this->slugs->claim(Article::TYPE, $article->id, $article->locale, $article->slug);
            }

            $this->revisions->handle($article, $userId);
            $contentChanged = $before !== null && $before !== $this->visible($article->refresh());

            if ($article->isPublished() && ! $creating) {
                event(new ArticleEdited($article->id, $article->locale));
            }

            if ($contentChanged) {
                event(new StoryContentChanged($article->id, $userId));
            }

            return $article;
        });
    }

    /** @return array<string, mixed> */
    private function visible(Article $article): array
    {
        $snapshot = RecordRevision::snapshot($article);
        $snapshot['body'] = Document::normalise($article->body);

        return $snapshot;
    }
}
