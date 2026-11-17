<?php

declare(strict_types=1);

namespace App\Modules\Membership\Invoices\Drivers\Fgo;

use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Data\InvoiceDraft;
use App\Modules\Membership\Data\InvoiceLine;
use App\Modules\Membership\Data\InvoiceReference;
use App\Modules\Membership\Data\IssuedInvoice;
use App\Modules\Membership\Data\VatBreakdown;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * FGO (lifted from ELVPro and adapted): every request is signed in its body
 * with an uppercase SHA-1 over the CIF, the private key and the operation's
 * data (the client's name to issue, the invoice number to act on one).
 * Business errors come back in-band (`Success`). FGO adds VAT on top of a
 * net unit price, so each line goes net. A credit note is FGO's own
 * stornare. Test mode uses FGO's UAT environment.
 */
final readonly class FgoDriver implements ChecksConnection, InvoiceDriver
{
    public const string KEY = 'fgo';

    private const string HOST_LIVE = 'https://api.fgo.ro/v1';

    private const string HOST_UAT = 'https://api-testuat.fgo.ro/v1';

    private const int TIMEOUT = 20;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function issue(InvoiceDraft $draft): IssuedInvoice
    {
        $client = $draft->buyer->company ?? $draft->buyer->name;
        $payload = $this->payload($draft);
        $body = $this->send('issue', $draft->reference, '/factura/emitere', $payload, $this->hash($client));

        return $this->issued($body, $this->config->string('series'), $draft->issuedOn);
    }

    public function reverse(InvoiceReference $invoice, InvoiceDraft $original, CarbonImmutable $on): IssuedInvoice
    {
        $payload = ['Serie' => $invoice->series, 'Numar' => $invoice->number, 'SerieStorno' => $invoice->series, 'DataEmitere' => $on->toDateString()];
        $body = $this->send('reverse', $invoice->series.' '.$invoice->number, '/factura/stornare', $payload, $this->hash($invoice->number));

        return $this->issued($body, $invoice->series, $on);
    }

    /** From the PDF link FGO gave when the document was issued (kept as its external id). */
    public function pdf(InvoiceReference $invoice): string
    {
        if ($invoice->externalId === null || ! str_starts_with($invoice->externalId, 'https://')) {
            throw new RuntimeException('FGO: no PDF link was kept for '.$invoice->series.' '.$invoice->number.'.');
        }

        $response = Http::timeout(self::TIMEOUT)->get($invoice->externalId);

        if (! $response->successful()) {
            throw new RuntimeException('FGO: the PDF could not be fetched (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    /**
     * FGO has no clean "who am I" call: an unknown signature is refused with
     * HTTP 409, an accepted one reaches the business layer (which may still
     * refuse for other reasons). So 409 fails, anything else passes.
     */
    public function checkConnection(): CheckReport
    {
        try {
            $response = Http::timeout(self::TIMEOUT)->asJson()->acceptJson()->post($this->host().'/articol/gestiune', $this->signed([], $this->hash('')));
        } catch (Throwable) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, 'FGO could not be reached.')], 'membership.invoicing.fgo.steps');
        }

        $this->log->record(DriverFamily::Invoice, self::KEY, 'check', null, null, null, $response->status());
        $ok = $response->status() !== 409 && ! $response->notFound();

        return new CheckReport([new CheckStep('credentials', $ok ? CheckStep::PASSED : CheckStep::FAILED, $ok ? null : 'HTTP '.$response->status())], 'membership.invoicing.fgo.steps');
    }

    /**
     * The /factura/emitere body (the signature envelope is added on sending).
     *
     * @return array<string, mixed>
     */
    public function payload(InvoiceDraft $draft): array
    {
        $buyer = $draft->buyer;
        $index = 0;

        return [
            'Serie' => $this->config->string('series'),
            'Valuta' => $draft->currency,
            'TipFactura' => 'Factura',
            'DataEmitere' => $draft->issuedOn->toDateString(),
            'Text' => $draft->mention,
            'Client' => array_filter([
                'Denumire' => $buyer->company ?? $buyer->name,
                // PJ: company, PF: person; FGO refuses the document without it.
                'Tip' => $buyer->isCompany() ? 'PJ' : 'PF',
                'CodUnic' => $buyer->taxId,
                'NrRegCom' => $buyer->registration,
                'Email' => $buyer->email,
                'Telefon' => $buyer->phone,
                'Adresa' => $buyer->street,
                'Localitate' => $buyer->locality,
                'Judet' => $buyer->county,
                'Tara' => 'RO',
                'PlatitorTVA' => $buyer->taxId !== null && str_starts_with(strtoupper($buyer->taxId), 'RO'),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            'Continut' => array_map(function (InvoiceLine $line) use (&$index): array {
                $index++;
                $quantity = $line->kind === InvoiceLine::DISCOUNT ? 1 : $line->quantity;
                $net = VatBreakdown::fromGross($line->total(), $line->vatPercent)->net;

                return [
                    'NrCrt' => $index,
                    'Denumire' => $line->name,
                    'CodArticol' => $line->code ?? '',
                    'UM' => $line->kind === InvoiceLine::SHIPPING ? 'serv' : 'buc',
                    'NrProduse' => $quantity,
                    'PretUnitar' => (float) (string) $net->getAmount()->dividedBy($quantity, 2, RoundingMode::HalfUp),
                    'CotaTVA' => (float) (string) $line->vatPercent,
                ];
            }, $draft->lines),
        ];
    }

    /** @param array<array-key, mixed> $body */
    private function issued(array $body, string $series, CarbonImmutable $on): IssuedInvoice
    {
        $document = is_array($body['Factura'] ?? null) ? $body['Factura'] : $body;
        $number = $document['NumarStorno'] ?? $document['Numar'] ?? null;

        if (! is_scalar($number) || (string) $number === '') {
            throw new RuntimeException('FGO: no invoice number came back.');
        }

        $serie = $document['SerieStorno'] ?? $document['Serie'] ?? null;
        $link = $document['Link'] ?? $document['LinkPDF'] ?? null;

        return new IssuedInvoice(is_string($serie) && $serie !== '' ? $serie : $series, (string) $number, $on, is_string($link) && $link !== '' ? $link : null);
    }

    /**
     * One signed call, logged without the signature, refused on a bad status
     * or `Success: false`.
     *
     * @param  array<string, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function send(string $operation, ?string $reference, string $path, array $payload, string $hash): array
    {
        $began = hrtime(true);
        $response = Http::timeout(self::TIMEOUT)->asJson()->acceptJson()->post($this->host().$path, $this->signed($payload, $hash));
        $json = is_array($response->json()) ? $response->json() : [];
        $this->log->record(DriverFamily::Invoice, self::KEY, $operation, $reference, $payload, $json, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));
        $failed = array_key_exists('Success', $json) && ! filter_var($json['Success'], FILTER_VALIDATE_BOOLEAN);

        if (! $response->successful() || $failed) {
            throw new RuntimeException('FGO: '.$this->message($json, $response));
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function signed(array $payload, string $hash): array
    {
        return [...$payload, 'CodUnic' => $this->config->string('cif'), 'Hash' => $hash, 'PlatformaUrl' => config()->string('app.url')];
    }

    /** FGO's signature: uppercase SHA-1 of the CIF, the private key and the operation's data. */
    private function hash(string $data): string
    {
        // SHA-1 because FGO's protocol says so; it signs, it protects nothing at rest.
        return strtoupper(hash('sha1', $this->config->string('cif').$this->config->string('private_key').$data));
    }

    private function host(): string
    {
        return $this->config->sandbox ? self::HOST_UAT : self::HOST_LIVE;
    }

    /** @param array<array-key, mixed> $json */
    private function message(array $json, Response $response): string
    {
        foreach (['Mesaj', 'Message', 'Error', 'ErrorMessage', 'Eroare'] as $key) {
            if (is_string($json[$key] ?? null) && trim($json[$key]) !== '') {
                return trim($json[$key]);
            }
        }

        return 'HTTP '.$response->status();
    }
}
