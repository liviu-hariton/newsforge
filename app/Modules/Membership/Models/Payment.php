<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentView;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * @property int $id
 * @property string $payable_type membership, donation, listing
 * @property int $payable_id
 * @property int|null $reader_id
 * @property string|null $return_to where the reader's browser goes once the payment is settled (ours)
 * @property bool $save_card the reader agreed to keep the card for renewals
 * @property string $driver
 * @property string $reference
 * @property int $amount minor units
 * @property int|null $fee the processor's fee, minor units of the payment's currency
 * @property string $currency
 * @property PaymentOutcome $outcome
 * @property string|null $provider_reference
 * @property string|null $reason_code
 * @property string|null $reason_message
 * @property CarbonImmutable|null $paid_at
 * @property int $refunded_amount
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['payable_type', 'payable_id', 'reader_id', 'return_to', 'save_card', 'driver', 'reference', 'amount', 'fee', 'currency', 'outcome', 'provider_reference', 'reason_code', 'reason_message', 'paid_at', 'refunded_amount'])]
final class Payment extends Model
{
    /** Added to the id for the numeric reference some banks want (6 to 18 digits, not starting with 0). */
    private const int MERCHANT_BASE = 100_000_000_000_000;

    /**
     * A payment by what a processor knows it as: our reference, the numeric
     * merchant reference, or (the processor having been asked directly) its
     * own reference.
     */
    public static function locate(string $driver, ?string $reference, ?string $providerReference = null): ?self
    {
        $query = self::query()->where('driver', $driver);

        if ($reference !== null && $reference !== '') {
            return ctype_digit($reference) && strlen($reference) === 15
                ? $query->whereKey((int) $reference - self::MERCHANT_BASE)->first()
                : $query->where('reference', $reference)->first();
        }

        return $providerReference !== null && $providerReference !== '' ? $query->where('provider_reference', $providerReference)->first() : null;
    }

    /** The reference as digits only, for banks that take nothing else (15 digits). */
    public function merchantReference(): string
    {
        return (string) (self::MERCHANT_BASE + $this->id);
    }

    /** Whether a processor's reference is this payment's (ours or the numeric one). */
    public function isKnownAs(?string $reference): bool
    {
        return $reference !== null && ($reference === $this->reference || $reference === $this->merchantReference());
    }

    public function money(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    public function toView(): PaymentView
    {
        return new PaymentView($this->reference, $this->driver, $this->money(), $this->outcome, $this->provider_reference, $this->reason_message, $this->paid_at, $this->created_at);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'outcome' => PaymentOutcome::class,
            'save_card' => 'boolean',
            'paid_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
