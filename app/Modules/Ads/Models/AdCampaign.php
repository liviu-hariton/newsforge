<?php

declare(strict_types=1);

namespace App\Modules\Ads\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $kind direct, house
 * @property string $advertiser
 * @property string|null $paid_by
 * @property string $headline
 * @property string|null $text
 * @property string $link_url
 * @property int|null $media_id
 * @property list<string> $slots
 * @property list<int>|null $category_ids
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $is_active
 * @property int $weight
 * @property int $impressions
 * @property int $clicks
 * @property CarbonImmutable $created_at
 */
#[Fillable(['name', 'kind', 'advertiser', 'paid_by', 'headline', 'text', 'link_url', 'media_id', 'slots', 'category_ids', 'starts_at', 'ends_at', 'is_active', 'weight'])]
final class AdCampaign extends Model
{
    public function isRunning(): bool
    {
        return $this->is_active && ($this->starts_at === null || $this->starts_at->isPast()) && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    /**
     * Switched on and within its dates.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function running(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(static fn (Builder $q): Builder => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(static fn (Builder $q): Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    protected function casts(): array
    {
        return ['slots' => 'array', 'category_ids' => 'array', 'is_active' => 'boolean', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
