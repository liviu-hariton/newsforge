<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Support;

use Brick\Money\Money;
use RuntimeException;

/**
 * The amount a gateway that settles only in lei charges. Newsforge prices
 * plans per currency, so a RON-only gateway is offered only for RON prices;
 * anything else is refused, never converted.
 */
final class RonAmount
{
    public static function of(Money $amount, string $gateway): Money
    {
        if ($amount->getCurrency()->getCurrencyCode() !== 'RON') {
            throw new RuntimeException($gateway.' charges only in RON, not '.$amount->getCurrency()->getCurrencyCode().'.');
        }

        return $amount;
    }

    /** "1249.90": two decimals and a point, as the banks sign it. */
    public static function decimal(Money $amount): string
    {
        return number_format($amount->getMinorAmount()->toInt() / 100, 2, '.', '');
    }
}
