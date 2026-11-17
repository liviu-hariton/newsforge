<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * An invoicing service (PLAN › Payments, couriers & invoicing): SmartBill,
 * Oblio, FGO, or a native e-Factura driver. It numbers the invoice in the
 * shop's series, sends it to e-Factura when it does that, and gives its PDF.
 * Built with the shop's account (DriverConfig); calls go through
 * IntegrationLog with secrets redacted.
 *
 * @throws RuntimeException with the service's own words when it refuses
 */
interface InvoiceDriver
{
    public function issue(InvoiceDraft $draft): IssuedInvoice;

    /**
     * A credit note (storno) reversing the invoice in full. `$original` is
     * the invoice's draft, rebuilt from the order's frozen totals, for the
     * services that want the lines again (negated).
     */
    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice;

    public function pdf(InvoiceReference $invoice): string;
}
