<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $number
 * @property int|null $reader_id
 * @property string $name
 * @property string $email
 * @property int $amount
 * @property string $currency
 * @property string $frequency once, monthly
 * @property string $status pending, paid, active, cancelled, failed
 * @property bool $is_public
 * @property string|null $public_name
 * @property string $locale
 * @property int|null $card_id
 * @property CarbonImmutable|null $next_charge_at
 * @property CarbonImmutable|null $last_paid_at
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $last_payment_id
 * @property int|null $prompt_id the prompt the reader followed here
 * @property CarbonImmutable $created_at
 */
#[Fillable(['number', 'reader_id', 'name', 'email', 'amount', 'currency', 'frequency', 'status', 'is_public', 'public_name', 'locale', 'card_id', 'next_charge_at', 'last_paid_at', 'cancelled_at', 'prompt_id', 'last_payment_id'])]
final class Donation extends Model
{
    public const string PAYABLE = 'donation';

    public function money(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    public function isMonthly(): bool
    {
        return $this->frequency === 'monthly';
    }

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'next_charge_at' => 'immutable_datetime', 'last_paid_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
