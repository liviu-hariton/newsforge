<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\ExchangeRate;
use Brick\Money\Money;
use Carbon\CarbonInterface;

/**
 * Reference rates against RON (PLAN › Multi-currency). Two lookups, kept
 * apart on purpose:
 * - latest(): the newest rate, for showing prices in another currency;
 * - on(): the BNR rate in force on a date, for fiscal documents (Cod fiscal
 *   art. 319: VAT in RON at the rate of the issue date). Weekends and holidays
 *   take the last rate published before them. An old invoice is never
 *   restated at today's rate.
 * Both return null when no rate is known, so a caller never shows a guess.
 */
interface ExchangeRates
{
    public const string BASE = 'RON';

    public function latest(string $currency): ?ExchangeRate;

    public function on(string $currency, CarbonInterface $date): ?ExchangeRate;

    /**
     * The amount in another currency, through RON, rounded half up once to the
     * target's minor unit. With a date, the rates in force that day; without,
     * the newest. Null when a rate is missing.
     */
    public function convert(Money $money, string $to, ?CarbonInterface $on = null): ?Money;
}
