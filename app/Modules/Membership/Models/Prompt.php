<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $kind membership, donate, newsletter, register
 * @property string $locale
 * @property string $headline
 * @property string|null $text
 * @property string $button
 * @property int|null $newsletter_list_id
 * @property string $audience everyone, anonymous, readers, non_members
 * @property list<int>|null $category_ids
 * @property int $every_days
 * @property int $priority
 * @property bool $is_active
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int $impressions
 * @property int $clicks
 * @property CarbonImmutable $created_at
 */
#[Fillable(['name', 'kind', 'locale', 'headline', 'text', 'button', 'newsletter_list_id', 'audience', 'category_ids', 'every_days', 'priority', 'is_active', 'starts_at', 'ends_at'])]
final class Prompt extends Model
{
    public const array KINDS = ['membership', 'donate', 'newsletter', 'register'];

    public const array AUDIENCES = ['everyone', 'anonymous', 'readers', 'non_members'];

    protected function casts(): array
    {
        return ['category_ids' => 'array', 'is_active' => 'boolean', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
