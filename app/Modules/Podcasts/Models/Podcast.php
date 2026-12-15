<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description plain text, paragraphs separated by a blank line
 * @property string $author
 * @property string|null $owner_email for Apple and Spotify; in the feed, not on the page
 * @property string $language
 * @property string $category Apple category, "News" or "News > Politics"
 * @property bool $explicit
 * @property string $type episodic|serial
 * @property string|null $cover_path on the public disk
 * @property bool $is_active
 * @property CarbonImmutable $updated_at
 */
#[Unguarded]
final class Podcast extends Model
{
    /** The Podcasting 2.0 namespace for podcast:guid (podcastindex.org). */
    private const string GUID_NAMESPACE = 'ead4c236-bf58-58c6-a2c6-a6b28d128cb6';

    /** @return HasMany<Episode, $this> */
    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class);
    }

    /** @return HasMany<Episode, $this> episodes whose time has come, newest first */
    public function published(): HasMany
    {
        return $this->episodes()->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->orderByDesc('id');
    }

    public function url(): string
    {
        return url('podcast/'.$this->slug);
    }

    public function feedUrl(): string
    {
        return url('podcast/'.$this->slug.'/feed.xml');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path === null ? null : Storage::disk('public')->url($this->cover_path);
    }

    /** podcast:guid: a UUIDv5 of the feed address without its scheme, as the Podcast Index defines it. */
    public function guid(): string
    {
        return Uuid::uuid5(self::GUID_NAMESPACE, rtrim((string) preg_replace('~^[a-z]+://~i', '', $this->feedUrl()), '/'))->toString();
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\n\s*\n/', $this->description) ?: []), static fn (string $p): bool => $p !== ''));
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return [
            'explicit' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
