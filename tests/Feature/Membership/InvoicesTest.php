<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Membership\Jobs\IssueInvoice;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/*
| Membership invoices through the newsroom's invoicing service (SyncSHOP's
| SmartBill, Oblio and FGO drivers): one per payment, a company when the reader
| asked for one, the reader's own PDF, and the service's refusal shown and
| retried.
*/
beforeEach(function (): void {
    Storage::fake('private');
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $this->plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    $this->reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana Vasile', 'password' => 'o-parola-lunga', 'email_verified_at' => now()]);
});

/** Joins and pays on the demo processor. */
function joinAndPay(array $billing = []): void
{
    test()->actingAs(test()->reader, 'reader');
    $to = test()->post('/abonare', ['plan' => test()->plan->id, 'terms' => '1', 'billing' => $billing]);
    $page = test()->get((string) $to->headers->get('Location'));
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = test()->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    test()->get((string) $back->headers->get('Location'));
}

it('invoices a membership payment through SmartBill, once, and lets the reader download it', function (): void {
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'smartbill', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['username' => 'contabil@redactie.test', 'token' => 'sb-token', 'vat_code' => 'RO14399840', 'series' => 'GD']]);
    Http::fake([
        '*/invoice/pdf*' => Http::response('%PDF-smartbill', 200, ['Content-Type' => 'application/octet-stream']),
        '*/invoice' => Http::response(['errorText' => '', 'number' => '0043', 'series' => 'GD']),
    ]);

    joinAndPay();

    $invoice = Invoice::query()->sole();
    expect($invoice->status)->toBe('issued')->and($invoice->label())->toBe('GD 0043')->and($invoice->money()->getMinorAmount()->toInt())->toBe(2900);
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/invoice') && $request['client']['name'] === 'Ana Vasile' && $request['mentions'] === 'Abonament '.Membership::query()->sole()->number && $request['products'][0]['name'] === 'Abonament Lunar');

    $this->get('/cont/abonament')->assertSee('GD 0043');
    $this->get('/cont/abonament/invoice/'.$invoice->id)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertContent('%PDF-smartbill');

    // Someone else's invoice is not theirs to download.
    $other = Reader::query()->create(['email' => 'radu@example.ro', 'name' => 'Radu']);
    $this->flushSession();
    $this->actingAs($other, 'reader')->get('/cont/abonament/invoice/'.$invoice->id)->assertNotFound();
});

it('makes the invoice out to the company the reader gave, through Oblio', function (): void {
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'oblio', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['email' => 'contabil@redactie.test', 'secret' => 'ob-secret', 'cif' => 'RO14399840', 'series' => 'OB']]);
    Http::fake([
        'www.oblio.eu/api/authorize/token' => Http::response(['access_token' => 'ob-token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
        'www.oblio.eu/api/docs/invoice' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => ['seriesName' => 'OB', 'number' => '0007', 'link' => 'https://www.oblio.eu/docs/preview/invoice/abc']]),
    ]);

    joinAndPay(['company' => 'Delta Media SRL', 'tax_id' => 'RO123456', 'locality' => 'Tulcea', 'county' => 'Tulcea']);

    expect(Invoice::query()->sole()->label())->toBe('OB 0007');
    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://www.oblio.eu/api/docs/invoice' && $request['client']['name'] === 'Delta Media SRL' && $request['client']['cif'] === 'RO123456');
});

it('keeps what the service refused, and issues the invoice when tried again', function (): void {
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'smartbill', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['username' => 'contabil@redactie.test', 'token' => 'sb-token', 'vat_code' => 'RO14399840', 'series' => 'GD']]);
    Http::fake(['*/invoice' => Http::sequence()->push(['errorText' => 'Seria GD nu exista.', 'number' => ''])->push(['errorText' => '', 'number' => '0001', 'series' => 'GD'])]);

    // The queue is synchronous in tests: the refusal surfaces, the payment and the membership stand.
    try {
        joinAndPay();
    } catch (RuntimeException) {
    }

    $invoice = Invoice::query()->sole();
    expect($invoice->status)->toBe('failed')->and($invoice->error)->toContain('Seria GD nu exista')
        ->and(Membership::query()->sole()->status->value)->toBe('active');

    $this->actingAs(adminUser(SystemRole::AudienceManager))->post(route('admin.membership.invoices.retry', $invoice))->assertRedirect();
    expect($invoice->refresh()->status)->toBe('issued')->and($invoice->label())->toBe('GD 0001');
});

it('issues nothing while no invoicing service is switched on', function (): void {
    joinAndPay();

    expect(Invoice::query()->count())->toBe(0)->and(Membership::query()->sole()->status->value)->toBe('active');
});

it('never issues two invoices for one payment while a run holds it', function (): void {
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'smartbill', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['username' => 'c@r.test', 'token' => 't', 'vat_code' => 'RO1', 'series' => 'GD']]);
    Http::fake(['*/invoice' => Http::sequence()->push(['errorText' => 'Indisponibil', 'number' => ''])->push(['errorText' => '', 'number' => '0001', 'series' => 'GD'])]);

    try {
        joinAndPay();
    } catch (RuntimeException) {
    }

    $invoice = Invoice::query()->sole();
    // Another run is issuing it right now.
    $invoice->update(['status' => 'issuing', 'claimed_at' => now()]);
    dispatch_sync(new IssueInvoice($invoice->payment_id));

    expect($invoice->refresh()->status)->toBe('issuing');
    Http::assertSentCount(1);
});
