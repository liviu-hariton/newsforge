<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use InvalidArgumentException;

/**
 * An amount split into net, VAT and gross at one rate, exact to the minor
 * unit: net + vat = gross always holds. VAT is worked out once per line
 * (PLAN › Compliance), rounded half up, away from zero for negative amounts,
 * so a credit note mirrors its invoice to the ban.
 */
final readonly class VatBreakdown
{
    private function __construct(
        public BigDecimal $percent,
        public Money $net,
        public Money $vat,
        public Money $gross,
    ) {}

    /** A VAT-inclusive amount (retail prices): VAT = gross × p / (100 + p). */
    public static function fromGross(Money $gross, BigDecimal|string $percent): self
    {
        $percent = self::percent($percent);
        $vat = Money::of(
            $gross->getAmount()->multipliedBy($percent)->dividedBy($percent->plus(100), $gross->getAmount()->getScale(), RoundingMode::HalfUp),
            $gross->getCurrency(),
        );

        return new self($percent, $gross->minus($vat), $vat, $gross);
    }

    /** A net amount (B2B prices): VAT = net × p / 100. */
    public static function fromNet(Money $net, BigDecimal|string $percent): self
    {
        $percent = self::percent($percent);
        $vat = Money::of(
            $net->getAmount()->multipliedBy($percent)->dividedBy(100, $net->getAmount()->getScale(), RoundingMode::HalfUp),
            $net->getCurrency(),
        );

        return new self($percent, $net, $vat, $net->plus($vat));
    }

    /** Nothing yet, at a rate: the start of a per-rate total. */
    public static function zero(string $currency, BigDecimal|string $percent): self
    {
        $zero = Money::zero($currency);

        return new self(self::percent($percent), $zero, $zero, $zero);
    }

    /** Two lines at the same rate added up, for the per-rate summary of an invoice. */
    public function plus(self $other): self
    {
        if (! $this->percent->isEqualTo($other->percent)) {
            throw new InvalidArgumentException(sprintf('Cannot add VAT at %s%% to VAT at %s%%.', $other->percent, $this->percent));
        }

        return new self($this->percent, $this->net->plus($other->net), $this->vat->plus($other->vat), $this->gross->plus($other->gross));
    }

    private static function percent(BigDecimal|string $percent): BigDecimal
    {
        $percent = BigDecimal::of($percent);

        if ($percent->isNegative() || $percent->isGreaterThanOrEqualTo(100)) {
            throw new InvalidArgumentException(sprintf('A VAT rate must be from 0 to under 100 %%, not %s.', $percent));
        }

        return $percent;
    }
}
