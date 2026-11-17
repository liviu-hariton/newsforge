<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers\Pdf;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceLine;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use App\Modules\Membership\Data\VatBreakdown;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Support\MoneyFormat;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Newsforge's own invoices, for newsrooms without an invoicing service
 * (outside Romania): numbered without gaps in the newsroom's series, the
 * seller's details from this integration's settings, a PDF drawn with
 * dompdf. Each invoice is frozen when issued, so its PDF never changes.
 * No e-invoicing network: where the law asks for one, use a service.
 */
final readonly class PdfInvoiceDriver implements ChecksConnection, InvoiceDriver
{
    public const string KEY = 'pdf';

    public function __construct(private DriverConfig $config) {}

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        return $this->record('invoice', $draft, $draft->issuedOn, null, 1);
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        return $this->record('credit', $original, $on, $invoice->series.'-'.$invoice->number, -1);
    }

    public function pdf(InvoiceReference $invoice): string
    {
        $data = DB::table('generated_invoices')->where('series', $invoice->series)->where('number', $invoice->number)->value('data');
        $decoded = is_string($data) ? json_decode($data, true) : null;

        if (! is_array($decoded)) {
            throw new RuntimeException('No invoice '.$invoice->series.' '.$invoice->number.'.');
        }

        /** @var array<string, mixed> $decoded */
        return self::render($decoded);
    }

    public function checkConnection(): CheckReport
    {
        $complete = $this->config->string('seller_name') !== '' && $this->config->string('seller_address') !== '' && $this->series() !== '';

        return new CheckReport([
            new CheckStep('seller', $complete ? CheckStep::PASSED : CheckStep::FAILED),
            new CheckStep('pdf', class_exists(Dompdf::class) ? CheckStep::PASSED : CheckStep::FAILED),
        ], 'membership.invoicing.pdf.steps');
    }

    /** @param array<string, mixed> $data what the invoice says, frozen */
    public static function render(array $data): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot(resource_path());
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('membership.invoices.pdf', ['invoice' => $data])->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }

    /** @param 1|-1 $sign a credit note mirrors the invoice */
    private function record(string $kind, InvoiceDraft $draft, CarbonImmutable $on, ?string $reverses, int $sign): IssuedInvoice
    {
        $series = $this->series();

        if ($series === '' || $this->config->string('seller_name') === '') {
            throw new RuntimeException('The PDF invoices need the seller\'s name, address and an invoice series.');
        }

        $language = in_array($this->config->string('language'), ['ro', 'en'], true) ? $this->config->string('language') : 'en';
        $data = $this->snapshot($kind, $draft, $on, $reverses, $sign, $language);

        $number = DB::transaction(static function () use ($series, $kind, $on, &$data): string {
            DB::table('invoice_sequences')->insertOrIgnore(['series' => $series, 'last_number' => 0]);
            // The row lock makes the numbering gapless and unique under concurrent issues.
            $last = DB::table('invoice_sequences')->where('series', $series)->lockForUpdate()->value('last_number');
            $next = (is_numeric($last) ? (int) $last : 0) + 1;
            DB::table('invoice_sequences')->where('series', $series)->update(['last_number' => $next]);
            $number = str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $data['series'] = $series;
            $data['number'] = $number;
            DB::table('generated_invoices')->insert(['series' => $series, 'number' => $number, 'kind' => $kind, 'issued_on' => $on->toDateString(), 'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);

            return $number;
        });

        return new IssuedInvoice($series, $number, $on, self::KEY.'-'.$series.'-'.$number, self::render($data));
    }

    /**
     * @param  1|-1  $sign
     * @return array<string, mixed>
     */
    private function snapshot(string $kind, InvoiceDraft $draft, CarbonImmutable $on, ?string $reverses, int $sign, string $language): array
    {
        $money = static fn (Money $m): string => MoneyFormat::format($m, $language, exact: true);
        $lines = [];
        /** @var array<string, VatBreakdown> $rates */
        $rates = [];

        foreach ($draft->lines as $line) {
            $gross = $sign === 1 ? $line->total() : $line->total()->negated();
            $vat = VatBreakdown::fromGross($gross, $line->kind === InvoiceLine::DEPOSIT ? '0' : $line->vatPercent);
            $key = (string) $vat->percent;
            $rates[$key] = isset($rates[$key]) ? $rates[$key]->plus($vat) : $vat;
            $lines[] = ['name' => $line->name, 'quantity' => $line->quantity * $sign, 'unit' => $money($line->unitGross), 'vat' => $key.'%', 'net' => $money($vat->net), 'total' => $money($vat->gross)];
        }

        $total = $sign === 1 ? $draft->total : $draft->total->negated();
        $vatTotal = array_reduce($rates, static fn (Money $carry, VatBreakdown $b): Money => $carry->plus($b->vat), Money::zero($draft->currency));

        return [
            'kind' => $kind,
            'language' => $language,
            'issued_on' => $on->toDateString(),
            'reverses' => $reverses,
            'reference' => $draft->reference,
            'seller' => [
                'name' => $this->config->string('seller_name'),
                'address' => $this->config->string('seller_address'),
                'tax_id' => $this->config->string('seller_tax_id'),
                'registration' => $this->config->string('seller_registration'),
                'email' => $this->config->string('seller_email'),
            ],
            'buyer' => [
                'name' => $draft->buyer->company ?? $draft->buyer->name,
                'tax_id' => $draft->buyer->taxId,
                'registration' => $draft->buyer->registration,
                'address' => implode(', ', array_filter([$draft->buyer->street, $draft->buyer->postalCode, $draft->buyer->locality, $draft->buyer->county, $draft->buyer->country], static fn (?string $part): bool => ! in_array($part, [null, '', '-'], true))),
                'email' => $draft->buyer->email,
            ],
            'lines' => $lines,
            'rates' => array_values(array_map(static fn (VatBreakdown $b): array => ['percent' => $b->percent.'%', 'net' => $money($b->net), 'vat' => $money($b->vat)], $rates)),
            'net' => $money($total->minus($vatTotal)),
            'vat' => $money($vatTotal),
            'total' => $money($total),
            'paid' => $draft->paid,
            'payment' => $draft->paymentKind,
            'notes' => $this->config->string('notes'),
        ];
    }

    private function series(): string
    {
        return mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9-]/', '', $this->config->string('series')) ?? '', 0, 20));
    }
}
