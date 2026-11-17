<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $question
 * @property string $locale
 * @property bool $multiple
 * @property int|null $max_choices
 * @property string $results after_vote, at_close
 * @property CarbonImmutable|null $closes_at
 * @property CarbonImmutable|null $closed_at
 * @property int|null $user_id
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, PollOption> $options
 */
#[Fillable(['question', 'locale', 'multiple', 'max_choices', 'results', 'closes_at', 'closed_at', 'user_id'])]
final class Poll extends Model
{
    /** @return HasMany<PollOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null && ($this->closes_at === null || $this->closes_at->isFuture());
    }

    protected function casts(): array
    {
        return ['multiple' => 'boolean', 'closes_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
