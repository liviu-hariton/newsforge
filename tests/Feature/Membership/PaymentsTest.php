<?php

declare(strict_types=1);

use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Models\Payment;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Brick\Money\Money;
use Illuminate\Support\Facades\Event;

/*
| Payments for anything payable: the demo processor's whole round trip, and
| PaymentSettled fired once for the module that asked.
*/
function demoOrder(): PaymentOrder
{
    return new PaymentOrder('donation', 7, Money::ofMinor(5000, 'RON'), 'Donație', 'ana@example.ro', 'Ana', 'ro', url('/donatii/multumim'));
}

it('runs a payment through the demo processor and tells the payable once', function (): void {
    Event::fake([PaymentSettled::class]);
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $payments = resolve(Payments::class);
    expect($payments->available())->toBeTrue()->and($payments->recurringAvailable())->toBeTrue();

    $start = $payments->start(demoOrder());
    $payment = Payment::query()->sole();
    $page = $this->get((string) $start->redirectUrl)->assertOk()->assertSee('50 lei');
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);

    $back = $this->post(html_entity_decode($action[1]), ['outcome' => 'paid'])->assertRedirect();
    $this->get((string) $back->headers->get('Location'))->assertRedirect(url('/donatii/multumim').'?payment='.$payment->reference);
    $this->get('/payments/return/'.$payment->reference);

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid);
    Event::assertDispatchedTimes(PaymentSettled::class, 1);
    Event::assertDispatched(PaymentSettled::class, static fn (PaymentSettled $e): bool => $e->payableType === 'donation' && $e->payableId === 7 && $e->amount->isEqualTo(Money::ofMinor(5000, 'RON')));
});

it('closes the demo page once the demo processor is switched off', function (): void {
    $integration = Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $start = resolve(Payments::class)->start(demoOrder());
    $integration->update(['is_enabled' => false]);

    $this->get((string) $start->redirectUrl)->assertNotFound();
});

it('refuses RON-only banks for other currencies instead of converting', function (): void {
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'euplatesc', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['merchant_id' => 'm', 'key' => '00ff']]);

    expect(static fn () => resolve(Payments::class)->start(new PaymentOrder('donation', 1, Money::of(5, 'EUR'), 'Donație', 'a@b.ro', 'A', 'ro', url('/'))))->toThrow(RuntimeException::class);
});
