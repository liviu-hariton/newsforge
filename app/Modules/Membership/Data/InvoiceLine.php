<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Math\BigDecimal;
use Brick\Money\Money;

/**
 * One invoice line, VAT included, as the buyer paid it. A discount is a
 * negative line right after the product it came off, at its VAT rate (one
 * that names no product comes after them all); the SGR deposit is a line
 * outside VAT; gifts are lines at 0.
 */
final readonly class InvoiceLine
{
    public const string PRODUCT = 'product';

    public const string GIFT = 'gift';

    public const string SHIPPING = 'shipping';

    public const string DISCOUNT = 'discount';

    public const string DEPOSIT = 'deposit';

    public function __construct(
        public string $name,
        public int $quantity,
        public Money $unitGross,
        public BigDecimal $vatPercent,
        public string $kind = self::PRODUCT,
        public ?string $code = null,
    ) {}

    public function total(): Money
    {
        return $this->unitGross->multipliedBy($this->quantity);
    }
}
