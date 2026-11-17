<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Membership\Data\InvoiceReference;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $payment_id
 * @property int|null $reader_id
 * @property int|null $membership_id
 * @property string $driver
 * @property string $status issuing, issued, failed
 * @property CarbonImmutable|null $claimed_at
 * @property string|null $series
 * @property string|null $number
 * @property CarbonImmutable|null $issued_on
 * @property string|null $external_id
 * @property int $amount
 * @property string $currency
 * @property string|null $pdf_path
 * @property string|null $e_factura_status
 * @property string|null $error
 * @property int $attempts
 * @property CarbonImmutable $created_at
 */
#[Fillable(['payment_id', 'reader_id', 'membership_id', 'driver', 'status', 'series', 'number', 'issued_on', 'external_id', 'amount', 'currency', 'pdf_path', 'e_factura_status', 'error', 'attempts', 'claimed_at'])]
final class Invoice extends Model
{
    public function money(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    public function reference(): InvoiceReference
    {
        return new InvoiceReference((string) $this->series, (string) $this->number, $this->external_id);
    }

    public function label(): string
    {
        return trim($this->series.' '.$this->number);
    }

    protected function casts(): array
    {
        return ['issued_on' => 'immutable_date', 'claimed_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
