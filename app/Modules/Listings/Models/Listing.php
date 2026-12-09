<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An event, a classified or a job (PLAN › Listings). Photos are its own
 * media: originals stay private (they keep EXIF and GPS), only the sizes,
 * re-encoded without metadata, are public.
 *
 * @property int $id
 * @property string $type event, classified, job
 * @property string $status pending, awaiting_payment, published, rejected, expired, removed, withdrawn
 * @property string $locale
 * @property int|null $category_id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property int|null $reader_id
 * @property int|null $user_id
 * @property string $contact_name
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property string|null $venue
 * @property string|null $street
 * @property string|null $locality
 * @property string|null $region
 * @property string|null $country
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $online
 * @property string|null $online_url
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $all_day
 * @property string|null $recurrence weekly, monthly
 * @property CarbonImmutable|null $recurrence_until
 * @property string|null $organiser
 * @property string|null $organiser_url
 * @property string|null $ticket_url
 * @property int|null $price
 * @property int|null $price_max
 * @property string|null $currency
 * @property string|null $price_unit hour, month, year
 * @property bool $negotiable
 * @property string|null $offer sale, wanted, rent, service, free
 * @property string|null $seller private, business
 * @property string|null $employer
 * @property string|null $employer_url
 * @property string|null $employment
 * @property string|null $apply_url
 * @property CarbonImmutable|null $deadline
 * @property int $fee
 * @property int $featured_days
 * @property CarbonImmutable|null $featured_until
 * @property CarbonImmutable|null $paid_at
 * @property string|null $payment_reference
 * @property array<string, string>|null $billing
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $reminded_at
 * @property int $renewals
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read ListingCategory|null $category
 * @property-read Collection<int, ListingDecision> $decisions
 */
#[Fillable([
    'type', 'status', 'locale', 'category_id', 'title', 'slug', 'body', 'reader_id', 'user_id',
    'contact_name', 'contact_email', 'contact_phone',
    'venue', 'street', 'locality', 'region', 'country', 'latitude', 'longitude', 'online', 'online_url',
    'starts_at', 'ends_at', 'all_day', 'recurrence', 'recurrence_until', 'organiser', 'organiser_url', 'ticket_url',
    'price', 'price_max', 'currency', 'price_unit', 'negotiable', 'offer', 'seller',
    'employer', 'employer_url', 'employment', 'apply_url', 'deadline',
    'fee', 'featured_days', 'featured_until', 'paid_at', 'payment_reference', 'billing',
    'submitted_at', 'published_at', 'expires_at', 'reminded_at', 'renewals',
])]
final class Listing extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const array TYPES = ['event', 'classified', 'job'];

    public const array STATUSES = ['pending', 'awaiting_payment', 'published', 'rejected', 'expired', 'removed', 'withdrawn'];

    public const array OFFERS = ['sale', 'wanted', 'rent', 'service', 'free'];

    public const array SELLERS = ['private', 'business'];

    public const array EMPLOYMENT = ['full_time', 'part_time', 'contract', 'temporary', 'internship', 'volunteer'];

    public const array SALARY_UNITS = ['hour', 'month', 'year'];

    public const array RECURRENCES = ['weekly', 'monthly'];

    /** What the payments module tells when a listing is paid (PaymentSettled). */
    public const string PAYABLE = 'listing';

    public const string PHOTOS = 'photos';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTOS)->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->performOnCollections(self::PHOTOS)->nonQueued()->format('webp')->quality(70)->fit(Fit::Crop, 240, 240);
        $this->addMediaConversion('card')->performOnCollections(self::PHOTOS)->format('webp')->quality(72)->fit(Fit::Crop, 640, 480);
        $this->addMediaConversion('large')->performOnCollections(self::PHOTOS)->format('webp')->quality(75)->fit(Fit::Max, 1280, 1280);
    }

    /** @return BelongsTo<ListingCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ListingCategory::class);
    }

    /** @return HasMany<ListingDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(ListingDecision::class)->latest('id');
    }

    public function isLive(): bool
    {
        return $this->status === 'published';
    }

    public function isFeatured(): bool
    {
        return $this->featured_until !== null && $this->featured_until->isFuture();
    }

    /** What is still to pay before it goes up: the fee and, when asked for, the featured placement. */
    public function due(): Money
    {
        return Money::ofMinor($this->fee, $this->currency ?? config()->string('newsforge.currency'));
    }

    public function money(?int $minor): ?Money
    {
        return $minor === null ? null : Money::ofMinor($minor, $this->currency ?? config()->string('newsforge.currency'));
    }

    /** The path under the type's section: "12-concert-caritabil". */
    public function key(): string
    {
        return $this->id.'-'.$this->slug;
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('status', 'published');
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'online' => 'boolean',
            'all_day' => 'boolean',
            'negotiable' => 'boolean',
            'price' => 'integer',
            'price_max' => 'integer',
            'fee' => 'integer',
            'featured_days' => 'integer',
            'renewals' => 'integer',
            'billing' => 'array',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'recurrence_until' => 'immutable_date',
            'deadline' => 'immutable_date',
            'featured_until' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
