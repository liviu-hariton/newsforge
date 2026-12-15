<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Models\User;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Database\Factories\ArticleFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A story in one language edition. Categories, tags and topics belong to
 * Taxonomy and images to Media: the article keeps their ids only.
 *
 * @property int $id
 * @property string $locale
 * @property string $translation_group
 * @property Genre $genre
 * @property ArticleStatus $status
 * @property string $headline
 * @property string|null $subheadline
 * @property string|null $standfirst
 * @property list<string>|null $key_points shown in a box at the top of the story
 * @property array<string, mixed>|null $body TipTap document
 * @property string|null $body_text
 * @property string $slug
 * @property int|null $category_id
 * @property int|null $lead_media_id
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $social_title
 * @property string|null $social_description
 * @property bool $is_premium
 * @property bool $is_embargo held until its publishing time, images private
 * @property CarbonImmutable|null $unpublish_at taken down by the scheduler at this time
 * @property array<string, mixed>|null $genre_data
 * @property list<string>|null $media_topics IPTC Media Topic codes of the story's own
 * @property int $word_count
 * @property int $read_minutes
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $first_published_at
 * @property CarbonImmutable|null $content_updated_at dateModified: moves with typed updates only
 * @property CarbonImmutable|null $unpublished_at
 * @property CarbonImmutable|null $legal_hold_at taken down for a legal reason: locked until lifted
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read User|null $creator
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['locale', 'translation_group', 'genre', 'status', 'headline', 'subheadline', 'standfirst', 'key_points', 'body', 'body_text', 'slug', 'category_id', 'lead_media_id', 'seo_title', 'seo_description', 'social_title', 'social_description', 'is_premium', 'is_embargo', 'unpublish_at', 'genre_data', 'media_topics', 'word_count', 'read_minutes', 'published_at', 'first_published_at', 'content_updated_at', 'unpublished_at', 'created_by', 'updated_by'])]
#[UseFactory(ArticleFactory::class)]
final class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    public const string TYPE = 'article';

    /** @return BelongsToMany<Author, $this> */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)->withPivot('position')->orderByPivot('position');
    }

    /** @return HasMany<ArticleRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->latest('id');
    }

    /** @return HasMany<ArticleUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(ArticleUpdate::class)->latest('published_at');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return list<int> in byline order */
    public function authorIds(): array
    {
        return array_values($this->authors()->get()->map(static fn (Author $author): int => $author->id)->all());
    }

    /** @return list<int> */
    public function tagIds(): array
    {
        return $this->pivotIds('article_tag', 'tag_id', 'position');
    }

    /** @return list<int> */
    public function topicIds(): array
    {
        return $this->pivotIds('article_topic', 'topic_id');
    }

    /** @param list<int> $ids */
    public function syncTags(array $ids): void
    {
        $this->syncPivot('article_tag', 'tag_id', $ids, ordered: true);
    }

    /** @param list<int> $ids */
    public function syncTopics(array $ids): void
    {
        $this->syncPivot('article_topic', 'topic_id', $ids);
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::Published;
    }

    /**
     * Published and visible to readers now.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function live(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)->where('published_at', '<=', now());
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'genre' => Genre::class,
            'status' => ArticleStatus::class,
            'body' => 'array',
            'genre_data' => 'array',
            'key_points' => 'array',
            'media_topics' => 'array',
            'is_premium' => 'boolean',
            'is_embargo' => 'boolean',
            'unpublish_at' => 'immutable_datetime',
            'word_count' => 'integer',
            'read_minutes' => 'integer',
            'published_at' => 'immutable_datetime',
            'first_published_at' => 'immutable_datetime',
            'content_updated_at' => 'immutable_datetime',
            'unpublished_at' => 'immutable_datetime',
            'legal_hold_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return list<int> */
    private function pivotIds(string $table, string $column, ?string $order = null): array
    {
        $query = $this->getConnection()->table($table)->where('article_id', $this->id);

        if ($order !== null) {
            $query->orderBy($order);
        }

        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $query->pluck($column)->all()));
    }

    /** @param list<int> $ids */
    private function syncPivot(string $table, string $column, array $ids, bool $ordered = false): void
    {
        $db = $this->getConnection();
        $db->table($table)->where('article_id', $this->id)->delete();
        $rows = [];

        foreach (array_values(array_unique($ids)) as $position => $id) {
            $rows[] = ['article_id' => $this->id, $column => $id] + ($ordered ? ['position' => $position] : []);
        }

        if ($rows !== []) {
            $db->table($table)->insert($rows);
        }
    }
}
