<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use Carbon\CarbonImmutable;
use RuntimeException;

/** A scriptable invoicing service for tests: records drafts and reversals. Never registered outside tests. */
final class FakeInvoiceDriver implements InvoiceDriver
{
    public const string KEY = 'fake';

    /** @var list<InvoiceDraft> */
    public static array $issued = [];

    /** @var list<InvoiceReference> */
    public static array $reversed = [];

    public static ?string $refuse = null;

    public static function reset(): void
    {
        self::$issued = [];
        self::$reversed = [];
        self::$refuse = null;
    }

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        if (self::$refuse !== null) {
            throw new RuntimeException(self::$refuse);
        }

        self::$issued[] = $draft;

        return new IssuedInvoice('FK', (string) count(self::$issued), $draft->issuedOn, 'fake-'.count(self::$issued), '%PDF-fake-invoice', 'trimisă');
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        self::$reversed[] = $invoice;

        return new IssuedInvoice('FK', 'S'.count(self::$reversed), $on);
    }

    public function pdf(InvoiceReference $invoice): string
    {
        return '%PDF-fake-'.$invoice->number;
    }
}
