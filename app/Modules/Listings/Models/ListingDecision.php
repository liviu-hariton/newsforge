<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A moderation decision on a listing (DSA Art. 17 and 24).
 *
 * @property int $id
 * @property int|null $listing_id
 * @property int|null $reader_id
 * @property string $action approved, rejected, removed, restored, expired
 * @property string|null $ground terms, illegal
 * @property string|null $category
 * @property string|null $explanation
 * @property bool $automated
 * @property string $source own, notice
 * @property int|null $report_id
 * @property int|null $user_id
 * @property CarbonImmutable|null $notified_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['listing_id', 'reader_id', 'action', 'ground', 'category', 'explanation', 'automated', 'source', 'report_id', 'user_id', 'notified_at', 'created_at'])]
final class ListingDecision extends Model
{
    public const null UPDATED_AT = null;

    /** Why a listing can be refused or removed: the listing rules and illegal content. */
    public const array CATEGORIES = ['spam', 'scam', 'prohibited', 'misleading', 'duplicate', 'discriminatory', 'personal_data', 'illegal'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['automated' => 'boolean', 'notified_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
