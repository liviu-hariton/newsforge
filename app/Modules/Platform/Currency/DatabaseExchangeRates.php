<?php

declare(strict_types=1);

namespace App\Modules\Platform\Currency;

use App\Modules\Platform\Contracts\ExchangeRates;
use App\Modules\Platform\Data\ExchangeRate;
use App\Modules\Platform\Models\ExchangeRate as Row;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Rates from the exchange_rates table. Bound as a scoped instance: lookups are
 * remembered for one request or one queued job, never across them, so a
 * long-running worker sees each new day's rates.
 */
final class DatabaseExchangeRates implements ExchangeRates
{
    /** @var array<string, ExchangeRate|null> */
    private array $remembered = [];

    public function latest(string $currency): ?ExchangeRate
    {
        $currency = strtoupper($currency);

        if ($currency === self::BASE) {
            return $this->base(now());
        }

        return $this->remember('latest:'.$currency, fn (): ?Row => Row::query()
            ->where('currency', $currency)
            ->where('source', Row::SOURCE_BNR)
            ->latest('rate_date')
            ->first());
    }

    public function on(string $currency, CarbonInterface $date): ?ExchangeRate
    {
        $currency = strtoupper($currency);
        $day = $this->day($date);

        if ($currency === self::BASE) {
            return $this->base($date);
        }

        return $this->remember('on:'.$currency.':'.$day, fn (): ?Row => Row::query()
            ->where('currency', $currency)
            ->where('source', Row::SOURCE_BNR)
            ->where('rate_date', '<=', $day)
            ->latest('rate_date')
            ->first());
    }

    public function convert(Money $money, string $to, ?CarbonInterface $on = null): ?Money
    {
        $from = $money->getCurrency()->getCurrencyCode();
        $to = strtoupper($to);

        if ($from === $to) {
            return $money;
        }

        $fromRate = $on instanceof CarbonInterface ? $this->on($from, $on) : $this->latest($from);
        $toRate = $on instanceof CarbonInterface ? $this->on($to, $on) : $this->latest($to);

        if (! $fromRate instanceof ExchangeRate || ! $toRate instanceof ExchangeRate) {
            return null;
        }

        $target = Money::zero($to);
        $amount = $money->getAmount()
            ->multipliedBy($fromRate->rate)
            ->dividedBy($toRate->rate, $target->getAmount()->getScale(), RoundingMode::HalfUp);

        return Money::of($amount, $to);
    }

    /**
     * @param  callable(): ?Row  $query
     */
    private function remember(string $key, callable $query): ?ExchangeRate
    {
        if (array_key_exists($key, $this->remembered)) {
            return $this->remembered[$key];
        }

        $row = $query();

        return $this->remembered[$key] = $row instanceof Row
            ? new ExchangeRate($row->currency, BigDecimal::of($row->rate)->strippedOfTrailingZeros(), $row->rate_date, $row->source)
            : null;
    }

    private function base(CarbonInterface $date): ExchangeRate
    {
        return new ExchangeRate(self::BASE, BigDecimal::one(), CarbonImmutable::parse($this->day($date)), 'base');
    }

    /** The calendar day on the shop's clock: a sale at 00:30 in Bucharest is that day's, whatever zone the value carries. */
    private function day(CarbonInterface $date): string
    {
        $timezone = config('app.timezone');

        return CarbonImmutable::instance($date)->setTimezone(is_string($timezone) ? $timezone : 'Europe/Bucharest')->format('Y-m-d');
    }
}
