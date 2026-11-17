<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $contact_id
 * @property string $linkable_type article, category, tag, topic
 * @property int $linkable_id
 * @property CarbonImmutable $created_at
 * @property-read Contact $contact
 */
#[Fillable(['contact_id', 'linkable_type', 'linkable_id', 'created_at'])]
final class ContactLink extends Model
{
    public const array TYPES = ['article', 'category', 'tag', 'topic'];

    public const null UPDATED_AT = null;

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
