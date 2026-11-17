<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers\Oblio;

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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Oblio (lifted from ELVPro and adapted): OAuth2 client credentials (the
 * account e-mail and API secret) for a bearer token, cached; documents under
 * the company CIF. Business errors come back in-band (`status`,
 * `statusMessage`). A credit note is a new invoice with the original lines
 * negated. A discount is a value discount on the product before it. The PDF
 * comes from the document's public link. VAT names must match the account.
 */
final readonly class OblioDriver implements ChecksConnection, InvoiceDriver
{
    public const string KEY = 'oblio';

    private const string BASE_URL = 'https://www.oblio.eu';

    private const int TIMEOUT = 20;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
        private ExchangeRates $rates,
    ) {}

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        $payload = $this->payload($draft, $draft->issuedOn);
        $data = $this->send('issue', $draft->reference, fn (PendingRequest $http): Response => $http->post('/api/docs/invoice', $payload), $payload);

        return $this->issued($data, $draft->issuedOn);
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        $payload = [...$this->payload($original, $on, negate: true), 'internalNote' => 'Storno '.$invoice->series.' '.$invoice->number, 'mentions' => 'Stornează factura '.$invoice->series.' '.$invoice->number];
        unset($payload['collect']);
        $data = $this->send('reverse', $invoice->series.' '.$invoice->number, fn (PendingRequest $http): Response => $http->post('/api/docs/invoice', $payload), $payload);

        return $this->issued($data, $on);
    }

    /** From the public link Oblio gave when the document was issued (kept as its external id). */
    public function pdf(InvoiceReference $invoice): string
    {
        if ($invoice->externalId === null || ! str_starts_with($invoice->externalId, 'https://')) {
            throw new RuntimeException('Oblio: no PDF link was kept for '.$invoice->series.' '.$invoice->number.'.');
        }

        $response = Http::timeout(self::TIMEOUT)->get($invoice->externalId);

        if (! $response->successful()) {
            throw new RuntimeException('Oblio: the PDF could not be fetched (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    public function checkConnection(): CheckReport
    {
        try {
            $series = $this->send('series', null, fn (PendingRequest $http): Response => $http->get('/api/nomenclature/series', ['cif' => $this->config->string('cif')]));
        } catch (RuntimeException $failed) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, $failed->getMessage())], 'membership.invoicing.oblio.steps');
        }

        $names = array_values(array_filter(array_map(static fn (mixed $row): ?string => is_array($row) && is_string($row['name'] ?? null) ? $row['name'] : null, $series)));

        return new CheckReport([
            new CheckStep('credentials', CheckStep::PASSED),
            new CheckStep('series', in_array($this->config->string('series'), $names, true) ? CheckStep::PASSED : CheckStep::WARNING, implode(', ', $names)),
        ], 'membership.invoicing.oblio.steps');
    }

    /**
     * The create-invoice body; negated for a credit note.
     *
     * @return array<string, mixed>
     */
    public function payload(InvoiceDraft $draft, CarbonImmutable $on, bool $negate = false): array
    {
        $buyer = $draft->buyer;
        $rate = $draft->currency !== 'RON' ? $this->rates->on($draft->currency, $draft->issuedOn) : null;

        return array_filter([
            'cif' => $this->config->string('cif'),
            'client' => array_filter([
                'name' => $buyer->company ?? $buyer->name,
                'cif' => $buyer->taxId,
                'rc' => $buyer->registration,
                'vatPayer' => $buyer->taxId !== null && str_starts_with(strtoupper($buyer->taxId), 'RO'),
                'contact' => $buyer->company !== null ? $buyer->name : null,
                'address' => $buyer->street,
                'state' => $buyer->county,
                'city' => $buyer->locality,
                'country' => 'România',
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'save' => false,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            'issueDate' => $on->toDateString(),
            'seriesName' => $this->config->string('series'),
            'language' => 'RO',
            'currency' => $draft->currency,
            'exchangeRate' => $rate instanceof ExchangeRate ? (float) (string) $rate->rate->toScale(4) : null,
            'mentions' => $draft->mention,
            'products' => array_map(fn (InvoiceLine $line): array => $this->product($line, $draft->currency, $negate), $draft->lines),
            'collect' => $draft->paid ? ['type' => $draft->paymentKind === 'card' ? 'Card' : 'Ordin de plata', 'documentNumber' => $draft->reference] : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /** @return array<string, mixed> */
    private function product(InvoiceLine $line, string $currency, bool $negate): array
    {
        if ($line->kind === InvoiceLine::DISCOUNT && ! $negate) {
            // A value discount on the product right before it.
            return ['name' => $line->name, 'discount' => abs((float) (string) $line->total()->getAmount()), 'discountType' => 'valoric', 'discountAllAbove' => 0];
        }

        $quantity = $line->kind === InvoiceLine::DISCOUNT ? 1 : $line->quantity;
        $price = (float) (string) ($line->kind === InvoiceLine::DISCOUNT ? $line->total()->abs() : $line->unitGross)->getAmount();

        return [
            'name' => $line->name,
            'code' => $line->code ?? '',
            'measuringUnit' => $line->kind === InvoiceLine::SHIPPING ? 'serv' : $this->config->string('unit', 'buc'),
            'currency' => $currency,
            // A credit note: the same lines with the quantity negated (a discount comes back as a positive line).
            'quantity' => $negate ? ($line->kind === InvoiceLine::DISCOUNT ? $quantity : -$quantity) : $quantity,
            'price' => $price,
            'vatIncluded' => true,
            'vatName' => $this->vatName($line),
            'vatPercentage' => (float) (string) $line->vatPercent,
            'productType' => $line->kind === InvoiceLine::SHIPPING ? 'Serviciu' : 'Marfa',
        ];
    }

    private function vatName(InvoiceLine $line): string
    {
        return match (true) {
            $line->kind === InvoiceLine::DEPOSIT || $line->vatPercent->isZero() => $this->config->string('tax_zero', 'SDD'),
            $line->vatPercent->isLessThan(BigDecimal::of(15)) => $this->config->string('tax_reduced', 'Redusa'),
            default => $this->config->string('tax_standard', 'Normala'),
        };
    }

    /** @param array<array-key, mixed> $data */
    private function issued(array $data, CarbonImmutable $on): IssuedInvoice
    {
        $number = $data['number'] ?? null;

        if (! is_scalar($number) || (string) $number === '') {
            throw new RuntimeException('Oblio: no document number came back.');
        }

        $link = $data['link'] ?? null;

        return new IssuedInvoice(is_string($data['seriesName'] ?? null) && $data['seriesName'] !== '' ? $data['seriesName'] : $this->config->string('series'), (string) $number, $on, is_string($link) && $link !== '' ? $link : null);
    }

    /**
     * One call, logged, refused on a bad status or an in-band error; returns `data`.
     *
     * @param  callable(PendingRequest): Response  $call
     * @param  array<array-key, mixed>|null  $payload
     * @return array<array-key, mixed>
     */
    private function send(string $operation, ?string $reference, callable $call, ?array $payload = null): array
    {
        $began = hrtime(true);
        $response = $call(Http::baseUrl(self::BASE_URL)->withHeaders(['Authorization' => $this->authorization()])->timeout(self::TIMEOUT)->acceptJson());
        $json = is_array($response->json()) ? $response->json() : [];
        $this->log->record(DriverFamily::Invoice, self::KEY, $operation, $reference, $payload, $json, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));
        $status = is_numeric($json['status'] ?? null) ? (int) $json['status'] : $response->status();

        if (! $response->successful() || $status >= 400) {
            $message = is_string($json['statusMessage'] ?? null) && trim($json['statusMessage']) !== '' ? trim($json['statusMessage']) : 'HTTP '.$response->status();

            throw new RuntimeException('Oblio: '.$message);
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /** The cached "Bearer …" header from the client-credentials exchange. */
    private function authorization(): string
    {
        $header = Cache::remember('oblio:'.hash('sha256', $this->config->string('email').'|'.$this->config->string('cif')), 3000, function (): string {
            $response = Http::baseUrl(self::BASE_URL)->timeout(self::TIMEOUT)->acceptJson()
                ->post('/api/authorize/token', ['client_id' => $this->config->string('email'), 'client_secret' => $this->config->string('secret'), 'grant_type' => 'client_credentials']);
            $token = $response->json('access_token');
            $type = $response->json('token_type');
            $this->log->record(DriverFamily::Invoice, self::KEY, 'authorize', null, null, null, $response->status());

            if (! $response->successful() || ! is_string($token) || $token === '') {
                $message = $response->json('statusMessage');

                throw new RuntimeException('Oblio: '.(is_string($message) && $message !== '' ? $message : __('membership.invoicing.oblio.auth_failed')));
            }

            return (is_string($type) && $type !== '' ? $type : 'Bearer').' '.$token;
        });

        return is_string($header) ? $header : '';
    }
}
