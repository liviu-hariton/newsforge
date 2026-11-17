<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers\SmartBill;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceLine;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\ExchangeRates;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\ExchangeRate;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SmartBill Cloud (lifted from ELVPro and adapted): HTTP Basic with the
 * account e-mail and API token. SmartBill numbers the invoice in the shop's
 * series and, when the account has e-Factura on, sends it to ANAF itself.
 * Business errors come back in-band (200 with `errorText`). A discount is
 * an `isDiscount` line applying to the product right before it. Tax names
 * must match the account's VAT list.
 */
final readonly class SmartBillDriver implements ChecksConnection, InvoiceDriver
{
    public const string KEY = 'smartbill';

    private const string BASE_URL = 'https://ws.smartbill.ro/SBORO/api';

    private const int TIMEOUT = 20;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
        private ExchangeRates $rates,
    ) {}

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        $payload = $this->payload($draft);
        $json = $this->send('issue', $draft->reference, fn (PendingRequest $http): Response => $http->post('/invoice', $payload), $payload);
        $number = $json['number'] ?? null;

        if (! is_scalar($number) || (string) $number === '') {
            throw new RuntimeException('SmartBill: no invoice number came back.');
        }

        return new IssuedInvoice(is_string($json['series'] ?? null) && $json['series'] !== '' ? $json['series'] : $this->config->string('series'), (string) $number, $draft->issuedOn, is_scalar($json['documentId'] ?? null) ? (string) $json['documentId'] : null);
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        $payload = ['companyVatCode' => $this->config->string('vat_code'), 'seriesName' => $invoice->series, 'number' => $invoice->number, 'issueDate' => $on->toDateString()];
        $json = $this->send('reverse', $invoice->series.' '.$invoice->number, fn (PendingRequest $http): Response => $http->post('/invoice/reverse', $payload), $payload);
        $number = $json['number'] ?? null;

        if (! is_scalar($number) || (string) $number === '') {
            throw new RuntimeException('SmartBill: no credit note number came back.');
        }

        return new IssuedInvoice(is_string($json['series'] ?? null) && $json['series'] !== '' ? $json['series'] : $invoice->series, (string) $number, $on, is_scalar($json['documentId'] ?? null) ? (string) $json['documentId'] : null);
    }

    public function pdf(InvoiceReference $invoice): string
    {
        // Spelled `seriesname`, all lower case: SmartBill refuses `seriesName` here.
        $response = $this->http()->accept('application/octet-stream')->get('/invoice/pdf', ['cif' => $this->config->string('vat_code'), 'seriesname' => $invoice->series, 'number' => $invoice->number]);
        $this->log->record(DriverFamily::Invoice, self::KEY, 'pdf', $invoice->series.' '.$invoice->number, null, null, $response->status());

        if (! $response->successful()) {
            throw new RuntimeException('SmartBill: the PDF could not be fetched (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    public function checkConnection(): CheckReport
    {
        try {
            $json = $this->send('series', null, fn (PendingRequest $http): Response => $http->get('/series', ['cif' => $this->config->string('vat_code'), 'type' => 'f']));
        } catch (RuntimeException $failed) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, $failed->getMessage())], 'membership.invoicing.smartbill.steps');
        }

        $series = array_values(array_filter(array_map(static fn (mixed $row): ?string => is_array($row) && is_string($row['name'] ?? null) ? $row['name'] : null, is_array($json['list'] ?? null) ? $json['list'] : [])));

        return new CheckReport([
            new CheckStep('credentials', CheckStep::PASSED),
            new CheckStep('series', in_array($this->config->string('series'), $series, true) ? CheckStep::PASSED : CheckStep::WARNING, implode(', ', $series)),
        ], 'membership.invoicing.smartbill.steps');
    }

    /**
     * The create-invoice body.
     *
     * @return array<string, mixed>
     */
    public function payload(InvoiceDraft $draft): array
    {
        $buyer = $draft->buyer;
        $rate = $draft->currency !== 'RON' ? $this->rates->on($draft->currency, $draft->issuedOn) : null;

        return array_filter([
            'companyVatCode' => $this->config->string('vat_code'),
            'client' => array_filter([
                'name' => $buyer->company ?? $buyer->name,
                'vatCode' => $buyer->taxId,
                'regCom' => $buyer->registration,
                'isTaxPayer' => $buyer->taxId !== null && str_starts_with(strtoupper($buyer->taxId), 'RO'),
                'contact' => $buyer->company !== null ? $buyer->name : null,
                'address' => $buyer->street,
                'city' => $buyer->locality,
                'county' => $buyer->county,
                'country' => 'Romania',
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'saveToDb' => false,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            'issueDate' => $draft->issuedOn->toDateString(),
            'seriesName' => $this->config->string('series'),
            'isDraft' => false,
            'currency' => $draft->currency,
            // A foreign-currency invoice states the BNR rate of its issue date (VAT shown in RON).
            'exchangeRate' => $rate instanceof ExchangeRate ? (float) (string) $rate->rate->toScale(4) : null,
            'language' => 'RO',
            'useStock' => false,
            'mentions' => $draft->mention,
            'products' => array_map(fn (InvoiceLine $line): array => $this->product($line, $draft->currency), $draft->lines),
            'payment' => $draft->paid ? ['value' => (float) (string) $draft->total->getAmount(), 'type' => $draft->paymentKind === 'card' ? 'Card' : 'Ordin plata', 'isCash' => false] : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /** @return array<string, mixed> */
    private function product(InvoiceLine $line, string $currency): array
    {
        $tax = ['isTaxIncluded' => true, 'taxName' => $this->taxName($line), 'taxPercentage' => (float) (string) $line->vatPercent];

        if ($line->kind === InvoiceLine::DISCOUNT) {
            return ['name' => $line->name, 'isDiscount' => true, 'numberOfItems' => 1, 'measuringUnitName' => 'buc', 'currency' => $currency, ...$tax, 'discountType' => 1, 'discountValue' => (float) (string) $line->total()->getAmount()];
        }

        return array_filter([
            'name' => $line->name,
            'code' => $line->code,
            'isDiscount' => false,
            'measuringUnitName' => $line->kind === InvoiceLine::SHIPPING ? 'serv' : $this->config->string('unit', 'buc'),
            'currency' => $currency,
            'quantity' => $line->quantity,
            'price' => (float) (string) $line->unitGross->getAmount(),
            ...$tax,
            'isService' => $line->kind === InvoiceLine::SHIPPING,
            'saveToDb' => false,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /** The account's tax name for a line's rate (Normală, Redusă, a zero-rate name for the SGR deposit). */
    private function taxName(InvoiceLine $line): string
    {
        $percent = $line->vatPercent;

        return match (true) {
            $line->kind === InvoiceLine::DEPOSIT || $percent->isZero() => $this->config->string('tax_zero', 'SDD'),
            $percent->isLessThan(BigDecimal::of(15)) => $this->config->string('tax_reduced', 'Redusa'),
            default => $this->config->string('tax_standard', 'Normala'),
        };
    }

    /**
     * One call, logged, refused on a bad status or an in-band `errorText`.
     *
     * @param  callable(PendingRequest): Response  $call
     * @param  array<array-key, mixed>|null  $payload
     * @return array<array-key, mixed>
     */
    private function send(string $operation, ?string $reference, callable $call, ?array $payload = null): array
    {
        $began = hrtime(true);
        $response = $call($this->http());
        $json = is_array($response->json()) ? $response->json() : [];
        $this->log->record(DriverFamily::Invoice, self::KEY, $operation, $reference, $payload, $json, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));
        $error = is_string($json['errorText'] ?? null) ? trim($json['errorText']) : '';

        if (! $response->successful() || $error !== '') {
            throw new RuntimeException('SmartBill: '.($error !== '' ? $error : 'HTTP '.$response->status()));
        }

        return $json;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)->withBasicAuth($this->config->string('username'), $this->config->string('token'))->timeout(self::TIMEOUT)->acceptJson();
    }
}
