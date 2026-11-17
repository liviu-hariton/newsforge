<?php

declare(strict_types=1);

namespace App\Modules\Membership\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * What membership invoices say. The VAT rate is the newsroom's to set (its
 * accountant knows which rate its publication's subscriptions take); the
 * invoicing service then decides how it appears.
 */
final class InvoiceSettings extends Settings
{
    /** The VAT rate on memberships, in percent ("21", "11", "0"). */
    public string $vat_percent = '21';

    /** The invoice line; :plan is the plan's name. Always in Romanian for Romanian invoices. */
    public string $line = 'Abonament :plan';

    public static function group(): string
    {
        return 'invoicing';
    }
}
