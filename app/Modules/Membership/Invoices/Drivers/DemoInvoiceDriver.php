<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceLine;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DemoPdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * An invoicing service that issues nothing real: series DEMO, its own
 * numbering, a PDF of the lines, and no e-Factura. For the demo shop.
 */
final readonly class DemoInvoiceDriver implements ChecksConnection, InvoiceDriver
{
    public const string KEY = 'demo';

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        $number = $this->next();
        $lines = ['Factura DEMO '.$number, 'Document demonstrativ Newsforge - fara valoare fiscala', $draft->mention.' - '.$draft->issuedOn->format('d.m.Y'), 'Client: '.($draft->buyer->company ?? $draft->buyer->name).($draft->buyer->taxId !== null ? ' ('.$draft->buyer->taxId.')' : '')];

        foreach ($draft->lines as $line) {
            $lines[] = sprintf('%d x %s: %s %s (TVA %s%%)', $line->quantity, $line->name, $line->total()->getAmount(), $draft->currency, $line->kind === InvoiceLine::DEPOSIT ? '-' : rtrim(rtrim((string) $line->vatPercent, '0'), '.'));
        }

        $lines[] = 'Total: '.$draft->total->getAmount().' '.$draft->currency.' - '.$draft->paymentMethod;

        return new IssuedInvoice('DEMO', $number, $draft->issuedOn, 'demo-'.$number, DemoPdf::make($lines));
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        $number = $this->next();

        return new IssuedInvoice('DEMO', $number, $on, 'demo-'.$number, DemoPdf::make(['Factura storno DEMO '.$number, 'Storneaza factura '.$invoice->series.' '.$invoice->number, 'Document demonstrativ Newsforge - fara valoare fiscala']));
    }

    public function pdf(InvoiceReference $invoice): string
    {
        return DemoPdf::make(['Factura '.$invoice->series.' '.$invoice->number, 'Document demonstrativ Newsforge']);
    }

    public function checkConnection(): CheckReport
    {
        return new CheckReport([new CheckStep('credentials', CheckStep::PASSED)], 'membership.invoicing.demo_steps');
    }

    private function next(): string
    {
        Cache::add('demo-invoice-number', 0, now()->addYear());

        return str_pad((string) Cache::increment('demo-invoice-number'), 5, '0', STR_PAD_LEFT);
    }
}
