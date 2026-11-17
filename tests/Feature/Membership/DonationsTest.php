<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Settings\DonationSettings;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| Donations: once from anyone, monthly with an account and a kept card; not a
| membership (opens nothing, no invoice); the supporters page names only those
| who agreed.
*/
beforeEach(function (): void {
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $settings = resolve(DonationSettings::class);
    $settings->enabled = true;
    $settings->save();
});

function donateOnDemo(TestResponse $toProcessor): TestResponse
{
    $page = test()->get((string) $toProcessor->headers->get('Location'));
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = test()->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    $landing = test()->get((string) $back->headers->get('Location'));

    return test()->get((string) $landing->headers->get('Location'));
}

it('takes a one-off donation from anyone, thanks them, and opens nothing and invoices nothing', function (): void {
    Notification::fake();
    $this->get('/donatii')->assertOk()->assertSee('50 lei')->assertSee('Altă sumă');

    donateOnDemo($this->post('/donatii', ['amount' => 50, 'amount_other' => '75', 'frequency' => 'once', 'name' => 'Ion Pescaru', 'email' => 'ion@example.ro', 'is_public' => '1']))
        ->assertOk()->assertSee('Mulțumim!');

    $donation = Donation::query()->sole();
    expect($donation->status)->toBe('paid')->and($donation->amount)->toBe(7500)->and($donation->public_name)->toBe('Ion Pescaru')
        ->and(Invoice::query()->count())->toBe(0);
    Notification::assertSentOnDemand(MembershipMail::class, static fn (MembershipMail $mail): bool => $mail->kind === 'donated');

    $this->get('/sustinatori')->assertOk()->assertSee('Ion Pescaru')->assertDontSee('75 lei');
});

it('needs an account for a monthly gift, charges it every month on the kept card, and lets the donor stop it', function (): void {
    $this->post('/donatii', ['amount' => 25, 'frequency' => 'monthly'])->assertRedirect('/cont/intrare?next=%2Fdonatii');

    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $this->actingAs($reader, 'reader');
    donateOnDemo($this->post('/donatii', ['amount' => 25, 'frequency' => 'monthly']));

    $donation = Donation::query()->sole();
    expect($donation->status)->toBe('active')->and($donation->card_id)->not->toBeNull()->and($donation->is_public)->toBeFalse()
        ->and(resolve(Memberships::class)->activeFor($reader->id))->toBeNull();

    $this->travelTo($donation->next_charge_at->addMinute());
    $this->artisan('donations:renew');
    expect(Payment::query()->where('outcome', 'paid')->count())->toBe(2)
        ->and($donation->refresh()->next_charge_at->isFuture())->toBeTrue();

    $this->get('/cont/abonament')->assertSee('Donația ta lunară: 25 lei');
    $this->post('/cont/abonament/donation/'.$donation->id.'/cancel')->assertRedirect('/cont/abonament');
    expect($donation->refresh()->status)->toBe('cancelled');
});

it('is off until the newsroom turns it on, and lists donations to members staff', function (): void {
    $settings = resolve(DonationSettings::class);
    $settings->enabled = false;
    $settings->save();
    $this->get('/donatii')->assertNotFound();

    $this->actingAs(adminUser(SystemRole::AudienceManager))->put(route('admin.membership.donations.settings'), ['enabled' => '1', 'amounts' => '10, 20', 'minimum' => 5])->assertSessionHasNoErrors();
    expect(resolve(DonationSettings::class)->suggested())->toBe([10, 20]);
    $this->actingAs(adminUser(SystemRole::Accountant))->get(route('admin.membership.donations.index'))->assertOk();
});

it('never brings a stopped monthly gift back to life, and counts each payment once', function (): void {
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $this->actingAs($reader, 'reader');
    donateOnDemo($this->post('/donatii', ['amount' => 25, 'frequency' => 'monthly']));
    $donation = Donation::query()->sole();
    $payment = Payment::query()->sole();
    $next = $donation->next_charge_at;

    // The same answer again: nothing moves.
    resolve(App\Modules\Membership\Engine\Donations::class)->paid(new App\Modules\Membership\Data\PaymentSettled($payment->id, 'donation', $donation->id, $reader->id, 'demo', $payment->money()));
    expect($donation->refresh()->next_charge_at->equalTo($next))->toBeTrue();

    $this->post('/cont/abonament/donation/'.$donation->id.'/cancel');
    resolve(App\Modules\Membership\Engine\Donations::class)->paid(new App\Modules\Membership\Data\PaymentSettled($payment->id + 1, 'donation', $donation->id, $reader->id, 'demo', $payment->money()));
    expect($donation->refresh()->status)->toBe('cancelled');
});
