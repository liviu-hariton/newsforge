<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Contracts\Invoices;
use App\Modules\Membership\Data\InvoiceFile;
use App\Modules\Membership\Data\InvoiceView;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Payment;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

final readonly class DatabaseInvoices implements Invoices
{
    public function __construct(private Drivers $drivers) {}

    public function issuedFor(string $payableType, array $payableIds): array
    {
        return array_values($this->issued($payableType, $payableIds)->latest('id')->get()
            ->map(static fn (Invoice $invoice): InvoiceView => new InvoiceView($invoice->id, $invoice->label(), $invoice->money(), $invoice->issued_on))->all());
    }

    public function file(int $invoiceId, string $payableType, array $payableIds): ?InvoiceFile
    {
        $invoice = $this->issued($payableType, $payableIds)->whereKey($invoiceId)->first();

        return $invoice instanceof Invoice ? $this->pdf($invoice) : null;
    }

    /** The PDF the invoicing service made, kept once fetched. */
    public function pdf(Invoice $invoice): InvoiceFile
    {
        if ($invoice->pdf_path === null || ! Storage::disk('private')->exists($invoice->pdf_path)) {
            $pdf = $this->drivers->make(DriverFamily::Invoice, $invoice->driver, InvoiceDriver::class)->pdf($invoice->reference());
            $invoice->update(['pdf_path' => 'invoices/'.$invoice->id.'.pdf']);
            Storage::disk('private')->put((string) $invoice->pdf_path, $pdf);
        }

        return new InvoiceFile($invoice->label(), (string) Storage::disk('private')->get((string) $invoice->pdf_path));
    }

    /**
     * @param  list<int>  $payableIds
     * @return Builder<Invoice>
     */
    private function issued(string $payableType, array $payableIds): Builder
    {
        return Invoice::query()->where('status', 'issued')->whereIn('payment_id', Payment::query()->select('id')->where('payable_type', $payableType)->whereIn('payable_id', $payableIds));
    }
}
