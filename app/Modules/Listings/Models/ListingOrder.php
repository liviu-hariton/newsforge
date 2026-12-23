<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use App\Modules\Listings\Data\PlanTerms;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * What an author pays for: posting a listing on a plan, or another period
 * for one that was up. It keeps the plan's price and terms from the day it
 * was chosen. Free plans have no order.
 *
 * @property int $id
 * @property int $listing_id
 * @property int|null $plan_id
 * @property string $plan_name
 * @property bool $renewal
 * @property int $amount minor units
 * @property string $currency
 * @property int|null $days
 * @property int $photos
 * @property int $featured_days
 * @property array<string, string>|null $billing the company the invoice is made out to
 * @property CarbonImmutable|null $start_consent_at the author asked for the paid period to start before the withdrawal period ends
 * @property CarbonImmutable|null $paid_at
 * @property string|null $payment_reference
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable $created_at
 * @property-read Listing $listing
 */
#[Fillable(['listing_id', 'plan_id', 'plan_name', 'renewal', 'amount', 'currency', 'days', 'photos', 'featured_days', 'billing', 'start_consent_at', 'paid_at', 'payment_reference', 'cancelled_at'])]
final class ListingOrder extends Model
{
    /** What the payments module tells when an order is paid (PaymentSettled). */
    public const string PAYABLE = 'listing_order';

    /** Before orders, the listing itself was paid for: payments and invoices from then still carry this. */
    public const string LEGACY_PAYABLE = 'listing';

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** The order behind a payment, by what the payment says it is for. */
    public static function behind(string $payableType, int $payableId): ?self
    {
        return match ($payableType) {
            self::PAYABLE => self::query()->with('listing')->find($payableId),
            self::LEGACY_PAYABLE => self::query()->with('listing')->where('listing_id', $payableId)->oldest('id')->first(),
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return $this->paid_at === null && $this->cancelled_at === null;
    }

    public function money(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    /** "L-12-34": the listing and the order, for the payment page and the invoice. */
    public function number(): string
    {
        return 'L-'.$this->listing_id.'-'.$this->id;
    }

    public function terms(): PlanTerms
    {
        return new PlanTerms($this->plan_id, $this->days, max(1, $this->photos), $this->featured_days);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('paid_at')->whereNull('cancelled_at');
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'renewal' => 'boolean',
            'amount' => 'integer',
            'days' => 'integer',
            'photos' => 'integer',
            'featured_days' => 'integer',
            'billing' => 'array',
            'start_consent_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
