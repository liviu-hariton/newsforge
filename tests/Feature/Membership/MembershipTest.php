<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Settings\MembershipSettings;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| Membership: a reader joins, pays (demo processor), is welcomed; renewals
| charge the saved card or ask by e-mail, retry, then end; cancelling lasts to
| the end of what was paid.
*/
beforeEach(function (): void {
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $this->plan = Plan::query()->create(['name' => ['ro' => 'Membru lunar', 'en' => 'Monthly member'], 'benefits' => ['ro' => ['Acces la toate anchetele', 'Fără reclame']], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900, 'EUR' => 600], 'is_active' => true]);
    $this->reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga', 'email_verified_at' => now()]);
});

/** Through the demo processor's page: pay or refuse, back to our site. */
function payOnDemo(TestResponse $toProcessor, string $outcome = 'paid'): TestResponse
{
    $page = test()->get((string) $toProcessor->headers->get('Location'))->assertOk();
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = test()->post(html_entity_decode($action[1]), ['outcome' => $outcome]);
    $landing = test()->get((string) $back->headers->get('Location'));

    return test()->get((string) $landing->headers->get('Location'));
}

it('sends a signed-out reader to sign in first, then lets a member join, pay and be welcomed', function (): void {
    Notification::fake();
    $this->get('/abonare')->assertOk()->assertSee('Membru lunar')->assertSee('29 lei')->assertSee('Acces la toate anchetele');
    $this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1'])->assertRedirect('/cont/intrare?next=%2Fabonare');

    $this->actingAs($this->reader, 'reader');
    $this->post('/abonare', ['plan' => $this->plan->id])->assertSessionHasErrors('terms');
    $toProcessor = $this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1', 'auto_renew' => '1']);

    payOnDemo($toProcessor)->assertOk()->assertSee('Bine ai venit printre membri');
    $membership = Membership::query()->sole();
    expect($membership->status)->toBe(MembershipStatus::Active)->and($membership->auto_renew)->toBeTrue()->and($membership->card_id)->not->toBeNull()
        ->and($membership->current_period_end?->isSameDay(now()->addMonth()))->toBeTrue()
        ->and(resolve(Memberships::class)->activeFor($this->reader->id)?->planName)->toBe('Membru lunar');
    Notification::assertSentOnDemand(MembershipMail::class, static fn (MembershipMail $mail): bool => $mail->kind === 'started');

    $this->get('/cont/abonament')->assertOk()->assertSee('Membru lunar')->assertSee('Demo •••• 4242')->assertSee('Anulează abonamentul');
    $this->get('/abonare')->assertSee('Ești deja membru');
});

it('shows a declined payment plainly, with nothing started', function (): void {
    $this->actingAs($this->reader, 'reader');
    payOnDemo($this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1']), 'declined')->assertOk()->assertSee('Plata nu a trecut');

    expect(Membership::query()->sole()->status)->toBe(MembershipStatus::Pending)
        ->and(resolve(Memberships::class)->activeFor($this->reader->id))->toBeNull();
});

it('renews on the saved card at the end of the period', function (): void {
    $this->actingAs($this->reader, 'reader');
    payOnDemo($this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1', 'auto_renew' => '1']));
    $end = Membership::query()->sole()->current_period_end;

    $this->travelTo($end->addMinute());
    $this->artisan('memberships:renew')->assertSuccessful();

    $membership = Membership::query()->sole();
    expect($membership->status)->toBe(MembershipStatus::Active)->and($membership->current_period_end->isSameDay($end->addMonth()))->toBeTrue()
        ->and($membership->events()->pluck('type')->all())->toBe(['started', 'renewed']);
});

it('asks a member without a saved card to pay, retries, then ends the membership', function (): void {
    Notification::fake();
    $this->actingAs($this->reader, 'reader');
    payOnDemo($this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1']));
    $membership = Membership::query()->sole();
    expect($membership->card_id)->toBeNull();

    $this->travelTo($membership->current_period_end->addMinute());
    $this->artisan('memberships:renew');
    $membership->refresh();
    expect($membership->status)->toBe(MembershipStatus::PastDue)->and($membership->failed_attempts)->toBe(1)
        ->and(resolve(Memberships::class)->activeFor($this->reader->id))->not->toBeNull();
    Notification::assertSentOnDemand(MembershipMail::class, static fn (MembershipMail $mail): bool => $mail->kind === 'renewal_failed');

    foreach ([1, 3, 7] as $days) {
        $this->travel($days)->days();
        $this->artisan('memberships:renew');
    }

    expect($membership->refresh()->status)->toBe(MembershipStatus::Cancelled)
        ->and($membership->events()->pluck('type')->last())->toBe('ended_unpaid');
});

it('cancels in two clicks: access lasts to the end of the period, then it ends without charging', function (): void {
    $this->actingAs($this->reader, 'reader');
    payOnDemo($this->post('/abonare', ['plan' => $this->plan->id, 'terms' => '1', 'auto_renew' => '1']));
    $membership = Membership::query()->sole();

    $this->post('/cont/abonament/cancel')->assertRedirect('/cont/abonament');
    expect($membership->refresh()->cancel_at_period_end)->toBeTrue()->and($membership->status)->toBe(MembershipStatus::Active);
    $this->get('/cont/abonament')->assertSee('Reia abonamentul');

    $this->travelTo($membership->current_period_end->addMinute());
    $this->artisan('memberships:renew');
    expect($membership->refresh()->status)->toBe(MembershipStatus::Cancelled)
        ->and(Payment::query()->count())->toBe(1);
});

it('manages plans and sees members in the admin', function (): void {
    $manager = adminUser(SystemRole::AudienceManager);
    $this->actingAs($manager)->post(route('admin.membership.plans.store'), ['name' => ['ro' => 'Membru anual'], 'interval' => 'year', 'interval_count' => 1, 'prices' => ['RON' => '290'], 'is_active' => '1'])->assertSessionHasNoErrors();
    expect(Plan::query()->where('interval', 'year')->sole()->prices)->toBe(['RON' => 29000]);

    $this->actingAs($manager)->put(route('admin.membership.settings'), ['retry_days' => '2, 5', 'after_failures' => 'pause'])->assertSessionHasNoErrors();
    expect(resolve(MembershipSettings::class)->retries())->toBe([2, 5]);

    $this->actingAs(adminUser(SystemRole::Accountant))->get(route('admin.membership.members.index'))->assertOk();
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.membership.members.index'))->assertForbidden();
});
