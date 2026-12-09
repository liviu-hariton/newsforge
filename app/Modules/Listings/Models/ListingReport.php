<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A notice about a listing (DSA Art. 16).
 *
 * @property int $id
 * @property int|null $listing_id
 * @property int|null $reader_id
 * @property string $name
 * @property string $email
 * @property string $category
 * @property string $explanation
 * @property bool $claims_illegal
 * @property string $status open, actioned, dismissed
 * @property string|null $decision_note
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $notified_at
 * @property string $locale
 * @property CarbonImmutable $created_at
 * @property-read Listing|null $listing
 */
#[Fillable(['listing_id', 'reader_id', 'name', 'email', 'category', 'explanation', 'claims_illegal', 'status', 'decision_note', 'decided_by', 'decided_at', 'notified_at', 'locale'])]
final class ListingReport extends Model
{
    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['claims_illegal' => 'boolean', 'decided_at' => 'immutable_datetime', 'notified_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
