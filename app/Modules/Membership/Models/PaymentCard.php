<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Membership\Data\CardToken;
use App\Modules\Membership\Data\SavedCard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * @property int $id
 * @property int $reader_id
 * @property string $driver
 * @property string $token encrypted
 * @property string|null $provider_customer encrypted
 * @property string|null $brand
 * @property string|null $last4
 * @property int|null $exp_month
 * @property int|null $exp_year
 * @property int|null $payment_id the payment that saved it
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['reader_id', 'driver', 'token', 'provider_customer', 'brand', 'last4', 'exp_month', 'exp_year', 'payment_id'])]
final class PaymentCard extends Model
{
    public function toToken(): CardToken
    {
        return new CardToken($this->token, $this->provider_customer, $this->brand, $this->last4, $this->exp_month, $this->exp_year);
    }

    public function toView(): SavedCard
    {
        return new SavedCard($this->id, $this->driver, $this->brand, $this->last4, $this->exp_month, $this->exp_year);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['token' => 'encrypted', 'provider_customer' => 'encrypted', 'exp_month' => 'integer', 'exp_year' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
