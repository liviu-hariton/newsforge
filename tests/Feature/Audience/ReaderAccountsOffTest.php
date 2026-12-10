<?php

declare(strict_types=1);

use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Settings\ReaderSettings;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Models\PaymentCard;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Settings\DonationSettings;
use App\Modules\Membership\Settings\PaywallSettings;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| A newsroom without reader accounts (Settings → Readers): no sign-in and no
| account pages, features that need an account step aside, and donations
| still work, monthly ones managed from the link in their e-mails.
*/
function readerAccounts(bool $on): void
{
    $settings = resolve(ReaderSettings::class);
    $settings->accounts = $on;
    $settings->save();
}

function giveOnDemoProcessor(TestResponse $toProcessor): TestResponse
{
    $page = test()->get((string) $toProcessor->headers->get('Location'));
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = test()->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    $landing = test()->get((string) $back->headers->get('Location'));

    return test()->get((string) $landing->headers->get('Location'));
}

it('drops the sign-in link and every account page, and treats a signed-in reader as a visitor', function (): void {
    $story = publishedArticle();
    $this->get('/'.$story->slug)->assertOk()->assertSee('Intră în cont');

    readerAccounts(false);
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);

    $this->get('/'.$story->slug)->assertOk()->assertDontSee('Intră în cont')->assertDontSee('nf-action__button', false)->assertDontSee('id="comments"', false);

    foreach (['/cont/intrare', '/account/sign-in', '/cont/inregistrare', '/abonare', '/cont/abonament', '/cont/comentarii', '/cont/newsletter'] as $path) {
        $this->get($path)->assertNotFound();
    }

    $this->actingAs($reader, 'reader')->get('/cont')->assertNotFound();
    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertOk()->assertDontSee('Ana');
    expect(Reader::query()->count())->toBe(1);

    // On again: the same reader is signed in, with everything they kept.
    readerAccounts(true);
    $this->actingAs($reader, 'reader')->get('/cont')->assertOk();
});

it('applies no meter and no registration wall, and keeps members-only stories locked', function (): void {
    $settings = resolve(PaywallSettings::class);
    $settings->meter_limit = 1;
    $settings->registration_after = 1;
    $settings->save();
    readerAccounts(false);
    $body = ['body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.', 'Al treilea paragraf.', 'Paragraful ascuns de paywall.')];

    foreach (['Unu', 'Doi', 'Trei'] as $headline) {
        $this->get('/'.publishedArticle(['headline' => $headline, ...$body])->slug)->assertSee('Paragraful ascuns de paywall.');
    }

    $this->get('/'.publishedArticle(['headline' => 'Ancheta', 'is_premium' => true, ...$body])->slug)
        ->assertDontSee('Paragraful ascuns de paywall.')->assertDontSee('Ești deja membru');
});

it('takes a monthly gift without an account and lets the donor stop it from the link in the e-mail', function (): void {
    Notification::fake();
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $donations = resolve(DonationSettings::class);
    $donations->enabled = true;
    $donations->save();
    readerAccounts(false);

    $this->get('/donatii')->assertOk()->assertSee('din linkul din e-mailul ei')->assertSee('Donezi lunar?');
    giveOnDemoProcessor($this->post('/donatii', ['amount' => 25, 'frequency' => 'monthly', 'name' => 'Ion Pescaru', 'email' => 'Ion@Example.ro']));

    $donation = Donation::query()->sole();
    expect($donation->status)->toBe('active')->and($donation->reader_id)->toBeNull()->and($donation->card_id)->not->toBeNull()
        ->and(PaymentCard::query()->sole()->reader_id)->toBeNull();

    $link = null;
    Notification::assertSentOnDemand(MembershipMail::class, static function (MembershipMail $mail) use (&$link): bool {
        $link = $mail->url;

        return $mail->kind === 'donated_monthly';
    });

    // Charged again next month on the kept card, which only this gift's payments can use.
    $this->travelTo($donation->next_charge_at->addMinute());
    $this->artisan('donations:renew');
    expect(Payment::query()->where('outcome', 'paid')->count())->toBe(2);

    $this->get((string) $link)->assertOk()->assertSee('25 lei pe lună')->assertSee('Oprește donația')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get(preg_replace('#/[a-f0-9]{64}$#', '/'.str_repeat('a', 64), (string) $link))->assertNotFound();

    // A lost e-mail: a new link, and the same answer for an address that gives nothing.
    $this->from('/donatii')->post('/donations/link', ['link_email' => 'ion@example.ro'])->assertRedirect('/donatii')->assertSessionHas('donation_status');
    $this->from('/donatii')->post('/donations/link', ['link_email' => 'nimeni@example.ro'])->assertRedirect('/donatii')->assertSessionHas('donation_status');
    Notification::assertSentOnDemandTimes(MembershipMail::class, 2); // the thanks, and one new link

    $this->post((string) $link)->assertRedirect((string) $link);
    expect($donation->refresh()->status)->toBe('cancelled')->and(PaymentCard::query()->count())->toBe(0);
    $this->get((string) $link)->assertOk()->assertSee('Donează din nou')->assertDontSee('Oprește donația');
});

it('still sends a signed-out monthly donor to sign in while accounts are on', function (): void {
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $donations = resolve(DonationSettings::class);
    $donations->enabled = true;
    $donations->save();

    $this->post('/donatii', ['amount' => 25, 'frequency' => 'monthly', 'name' => 'Ion', 'email' => 'ion@example.ro'])->assertRedirect('/cont/intrare?next=%2Fdonatii');
    $this->get('/donatii')->assertDontSee('Donezi lunar?');
});

it('switches accounts in Settings → Readers, but not off while a membership runs', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.readers.edit'))->assertOk()->assertSee('Cititorii își pot face cont');

    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    $membership = Membership::query()->create(['plan_id' => $plan->id, 'reader_id' => $reader->id, 'status' => MembershipStatus::Active, 'currency' => 'RON', 'amount' => 2900, 'interval' => 'month', 'interval_count' => 1, 'started_at' => now(), 'current_period_end' => now()->addMonth()]);

    $this->actingAs(adminUser())->put(route('admin.settings.readers.update'), ['accounts' => '0'])->assertSessionHasErrors('accounts');
    expect(resolve(ReaderSettings::class)->accounts)->toBeTrue();

    $membership->update(['status' => MembershipStatus::Cancelled]);
    $this->actingAs(adminUser())->put(route('admin.settings.readers.update'), ['accounts' => '0'])->assertRedirect(route('admin.settings.readers.edit'))->assertSessionHasNoErrors();
    expect(resolve(ReaderSettings::class)->accounts)->toBeFalse();

    $this->actingAs(adminUser())->get(route('admin.membership.paywall'))->assertOk()->assertSee('Conturile de cititor sunt oprite');
});
