<?php

declare(strict_types=1);

namespace App\Modules\Membership\Jobs;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\Invoiceables;
use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceLine;
use App\Modules\Membership\Data\InvoiceParty;
use App\Modules\Membership\Data\InvoiceSubject;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Settings\InvoiceSettings;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Issues the invoice for a membership payment (or anything another module
 * registered in Invoiceables, such as a paid listing) through the newsroom's
 * invoicing service: once per payment (a unique row claims it), retried on
 * failure, the service's refusal kept for the admin. No invoicing service
 * switched on: nothing to do.
 */
#[Backoff([60, 300, 1800, 7200])]
#[Tries(5)]
final class IssueInvoice implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly int $paymentId) {}

    public function handle(Drivers $drivers, ReaderAccounts $readers, InvoiceSettings $settings, Invoiceables $invoiceables): void
    {
        $definition = $drivers->default(DriverFamily::Invoice);
        $payment = Payment::query()->find($this->paymentId);

        if (! $definition instanceof DriverDefinition || ! $payment instanceof Payment) {
            return;
        }

        $membership = $payment->payable_type === 'membership' ? Membership::query()->with('plan')->find($payment->payable_id) : null;
        $subject = $payment->payable_type === 'membership' ? null : $invoiceables->describe($payment->payable_type, $payment->payable_id);

        if (! $membership instanceof Membership && ! $subject instanceof InvoiceSubject) {
            return;
        }

        Invoice::query()->insertOrIgnore(['payment_id' => $payment->id, 'reader_id' => $payment->reader_id, 'membership_id' => $membership?->id, 'driver' => $definition->key, 'status' => 'failed', 'amount' => $payment->amount, 'currency' => $payment->currency, 'created_at' => now(), 'updated_at' => now()]);

        // One run at a time: the claim is a single conditional update, so a queued retry and the admin's
        // "Try again" can never both reach the service. A claim older than 15 minutes was abandoned.
        $claimed = Invoice::query()->where('payment_id', $payment->id)
            ->where(static fn (Builder $q): Builder => $q->where('status', 'failed')->orWhere(static fn (Builder $q): Builder => $q->where('status', 'issuing')->where('claimed_at', '<', now()->subMinutes(15))))
            ->update(['status' => 'issuing', 'claimed_at' => now()]);
        $invoice = Invoice::query()->where('payment_id', $payment->id)->first();

        if ($claimed === 0 || ! $invoice instanceof Invoice) {
            return;
        }

        $reader = $payment->reader_id !== null ? $readers->find($payment->reader_id) : null;
        $draft = new InvoiceDraft(
            reference: $membership instanceof Membership ? (string) $membership->number : (string) $subject?->reference,
            mention: $membership instanceof Membership ? 'Abonament '.$membership->number : (string) $subject?->mention,
            issuedOn: CarbonImmutable::today(config()->string('app.timezone')),
            currency: $payment->currency,
            buyer: $membership instanceof Membership ? $this->buyer($membership, $reader) : ($subject->buyer ?? $this->person($reader)),
            lines: [new InvoiceLine($membership instanceof Membership ? str_replace(':plan', $membership->plan->nameIn('ro'), $settings->line) : (string) $subject?->line, 1, $payment->money(), BigDecimal::of(is_numeric($settings->vat_percent) ? $settings->vat_percent : '0'), InvoiceLine::PRODUCT)],
            total: $payment->money(),
            paymentMethod: 'Card',
            paid: true,
            paymentKind: 'card',
        );

        try {
            $issued = $drivers->make(DriverFamily::Invoice, $invoice->driver, InvoiceDriver::class)->issue($draft);
        } catch (Throwable $failed) {
            $invoice->update(['status' => 'failed', 'claimed_at' => null, 'error' => mb_substr($failed->getMessage(), 0, 1000), 'attempts' => $invoice->attempts + 1]);

            throw $failed;
        }

        $path = null;

        if ($issued->pdf !== null && $issued->pdf !== '') {
            $path = 'invoices/'.$invoice->id.'.pdf';
            Storage::disk('private')->put($path, $issued->pdf);
        }

        $invoice->update([
            'status' => 'issued',
            'claimed_at' => null,
            'series' => $issued->series,
            'number' => $issued->number,
            'issued_on' => $issued->issuedOn,
            'external_id' => $issued->externalId,
            'pdf_path' => $path,
            'e_factura_status' => $issued->eFacturaStatus,
            'error' => null,
            'attempts' => $invoice->attempts + 1,
        ]);
    }

    /** The reader by name, when nothing else says who pays. */
    private function person(?ReaderView $reader): InvoiceParty
    {
        return new InvoiceParty(name: $reader->name ?? 'Cititor', company: null, taxId: null, registration: null, street: '-', locality: '-', county: '-', postalCode: null, email: $reader?->email);
    }

    /** A company when the reader gave one when joining, else the reader by name. */
    private function buyer(Membership $membership, ?ReaderView $reader): InvoiceParty
    {
        $billing = is_array($membership->billing) ? $membership->billing : [];
        $text = static fn (string $key): ?string => is_string($billing[$key] ?? null) && trim($billing[$key]) !== '' ? trim($billing[$key]) : null;

        return new InvoiceParty(
            name: $text('company') ?? ($reader->name ?? 'Cititor'),
            company: $text('company'),
            taxId: $text('tax_id'),
            registration: $text('registration'),
            street: $text('street') ?? '-',
            locality: $text('locality') ?? '-',
            county: $text('county') ?? '-',
            postalCode: null,
            country: $text('country') ?? 'RO',
            email: $reader?->email,
        );
    }
}
