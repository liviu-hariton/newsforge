<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $locale
 * @property string $name
 * @property string|null $description
 * @property string|null $cadence
 * @property string $kind manual, digest
 * @property list<int>|null $category_ids
 * @property string|null $send_time
 * @property list<int>|null $weekdays
 * @property int $max_stories
 * @property bool $is_public
 * @property int $position
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['locale', 'name', 'description', 'cadence', 'kind', 'category_ids', 'send_time', 'weekdays', 'max_stories', 'is_public', 'position', 'archived_at'])]
#[Table(name: 'newsletter_lists')]
final class NewsletterList extends Model
{
    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'list_id');
    }

    /** @return HasMany<Issue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class, 'list_id');
    }

    public function isDigest(): bool
    {
        return $this->kind === 'digest';
    }

    protected function casts(): array
    {
        return ['category_ids' => 'array', 'weekdays' => 'array', 'is_public' => 'boolean', 'archived_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
