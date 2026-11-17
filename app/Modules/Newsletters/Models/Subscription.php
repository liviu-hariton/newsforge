<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Models;

use App\Modules\Newsletters\Data\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One address on one list, and the consent behind it.
 *
 * @property int $id
 * @property int $list_id
 * @property string $email
 * @property int|null $reader_id
 * @property SubscriptionStatus $status
 * @property string $source form, account, import
 * @property CarbonImmutable $consented_at
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $unsubscribed_at
 * @property CarbonImmutable $created_at
 * @property-read NewsletterList $list
 */
#[Fillable(['list_id', 'email', 'reader_id', 'status', 'source', 'consented_at', 'confirmed_at', 'unsubscribed_at'])]
#[Table(name: 'newsletter_subscriptions')]
final class Subscription extends Model
{
    /** @return BelongsTo<NewsletterList, $this> */
    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id');
    }

    protected function casts(): array
    {
        return ['status' => SubscriptionStatus::class, 'consented_at' => 'immutable_datetime', 'confirmed_at' => 'immutable_datetime', 'unsubscribed_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
