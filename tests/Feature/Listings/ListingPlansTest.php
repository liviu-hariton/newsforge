<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Audience\Models\Reader;
use App\Modules\Listings\Actions\Moderate;
use App\Modules\Listings\Actions\PruneListings;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Notifications\ListingNotice;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\GuestLinks;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Who may post listings, and on what terms: plans the newsroom sets per type
| (free or paid, for everyone, accounts or members), an order for each thing
| paid for, and listings from people without an account, who confirm their
| address first and manage the listing from a private link.
*/
beforeEach(function (): void {
    Storage::fake('private');
    Storage::fake('public');
    Notification::fake();
});

/** @param array<string, string> $who */
function openPosting(array $who, int $trustedAfter = 0): void
{
    $settings = resolve(ListingSettings::class);
    $settings->posting = [...$settings->posting, ...$who];
    $settings->trusted_after = $trustedAfter;
    $settings->save();
}

/** @param array<string, mixed> $values */
function listingPlan(string $type, array $values = []): ListingPlan
{
    return ListingPlan::query()->create(['type' => $type, 'name' => ['ro' => 'Extins', 'en' => 'Extended'], 'price' => 2500, 'days' => $type === 'event' ? null : 60, 'photos' => 10, 'position' => 1, ...$values]);
}

function cardsOn(bool $invoices = false): void
{
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);

    if ($invoices) {
        Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    }
}

function adAuthor(string $email = 'ana@example.ro'): Reader
{
    return Reader::query()->create(['email' => $email, 'name' => 'Ana Vasile', 'password' => 'o-parola-lunga', 'email_verified_at' => now()]);
}

/**
 * @param  array<string, mixed>  $more
 * @return array<string, mixed>
 */
function adInput(array $more = []): array
{
    return ['title' => 'Bicicletă de oraș', 'body' => 'Puțin folosită, cu lumini și portbagaj.', 'offer' => 'sale', 'seller' => 'private', 'price' => '600', 'locality' => 'Tulcea', 'contact_name' => 'Ion Pop', 'contact_email' => 'ion@example.ro', 'rules' => '1', ...$more];
}

/** @param array<string, mixed> $values */
function ownAd(array $values = []): Listing
{
    return Listing::query()->create(['type' => 'classified', 'status' => 'pending', 'locale' => 'ro', 'title' => 'Bicicletă de oraș', 'slug' => 'bicicleta-de-oras', 'body' => 'Puțin folosită, cu lumini.', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Tulcea', 'contact_name' => 'Ion Pop', 'contact_email' => 'ion@example.ro', 'days' => 30, 'photo_limit' => 6, 'submitted_at' => now(), ...$values]);
}

/** @param array<string, mixed> $values */
function guestAd(array $values = []): Listing
{
    return ownAd(['author_email' => 'ion@example.ro', 'confirmed_at' => now(), ...$values]);
}

/** Follows the demo processor's page to a paid card. */
function payListingOnDemo(TestResponse $to): void
{
    $page = test()->get((string) $to->headers->get('Location'))->assertOk();
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = test()->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    test()->get((string) $back->headers->get('Location'));
}

function noticeSent(string $kind, string $email): void
{
    Notification::assertSentOnDemand(ListingNotice::class, static fn (ListingNotice $n, array $c, AnonymousNotifiable $to): bool => $n->kind === $kind && $to->routes['mail'] === $email);
}

it('opens posting without an account only for the types the newsroom chose', function (): void {
    $this->get('/anunturi/adauga')->assertNotFound();
    $this->get('/anunturi')->assertSee('/cont/anunturi/new/classified');

    openPosting(['classified' => 'everyone', 'job' => 'nobody']);
    $this->get('/anunturi')->assertSee(url('/anunturi/adauga'));
    $this->get('/anunturi/adauga')->assertOk()->assertSee('noindex')->assertSee(__('listings.guest.send'));
    $this->get('/evenimente/adauga')->assertNotFound();
    $this->get('/joburi')->assertOk()->assertDontSee(__('listings.public.submit.job'));

    $this->actingAs(adAuthor(), 'reader')->get('/anunturi/adauga')->assertRedirect('/cont/anunturi/new/classified');
    $this->get('/cont/anunturi/new/job')->assertNotFound();
});

it('keeps a listing sent without an account from everyone until its author confirms their address, then moderates it', function (): void {
    openPosting(['classified' => 'everyone']);
    $this->post('/anunturi/adauga', adInput())->assertRedirect('/anunturi/adauga')->assertSessionHas('listing_sent_to', 'ion@example.ro');
    $this->get('/anunturi/adauga')->assertSee('ion@example.ro')->assertSee(__('listings.guest.check_title'));

    $listing = Listing::query()->sole();
    expect($listing->status)->toBe('unconfirmed')->and($listing->isGuest())->toBeTrue();
    $this->get('/anunturi/'.$listing->key())->assertStatus(410);

    // The first e-mail goes to an address nobody has proved: it repeats nothing the sender typed.
    Notification::assertSentOnDemand(ListingNotice::class, static function (ListingNotice $n) use ($listing): bool {
        $mail = $n->toMail(new AnonymousNotifiable);

        return $n->kind === 'confirm' && $mail->actionUrl === resolve(GuestLinks::class)->url($listing) && ! str_contains($mail->subject.implode(' ', [...$mail->introLines, ...$mail->outroLines]), 'Biciclet');
    });
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.listings.index', ['tab' => 'all']))->assertDontSee('Bicicletă de oraș');
    auth()->guard('web')->logout();
    $this->flushSession();

    // Opening the link confirms nothing: mail scanners open links too.
    $manage = resolve(GuestLinks::class)->url($listing);
    $this->get($manage)->assertOk()->assertSee(__('listings.guest.confirm'))->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');
    expect($listing->refresh()->status)->toBe('unconfirmed');
    $this->get('/anunturi/'.$listing->key())->assertOk()->assertSee('Previzualizare');

    $this->post($manage.'/confirm')->assertRedirect($manage)->assertSessionHas('reader_status', __('listings.guest.confirmed'));
    expect($listing->refresh()->status)->toBe('pending')->and($listing->confirmed_at)->not->toBeNull();

    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->get(route('admin.listings.index'))->assertSee('Bicicletă de oraș')->assertSee(__('listings.admin.guest'));
    $this->get(route('admin.listings.edit', $listing))->assertSee(__('listings.admin.no_account'));
    $this->post(route('admin.listings.approve', $listing))->assertRedirect();
    expect($listing->refresh()->status)->toBe('published');
    noticeSent('published', 'ion@example.ro');
});

it('refuses a wrong link, a robot and too many listings from one address', function (): void {
    openPosting(['classified' => 'everyone']);
    $listing = guestAd();
    $other = guestAd(['author_email' => 'alt@example.ro']);
    $links = resolve(GuestLinks::class);
    $this->get(str_replace('/manage/'.$listing->id.'/', '/manage/'.$other->id.'/', $links->url($listing)))->assertNotFound();
    $this->get(route('listings.manage', ['listing' => $listing->id, 'hash' => str_repeat('a', 64)]))->assertNotFound();
    $this->get(route('listings.manage', ['listing' => ownAd()->id, 'hash' => str_repeat('a', 64)]))->assertNotFound();

    $this->post('/anunturi/adauga', adInput(['website' => 'http://spam.test']))->assertSessionHasErrors('title');

    foreach (range(1, 3) as $n) {
        $this->post('/anunturi/adauga', adInput(['contact_email' => 'des@example.ro', 'title' => 'Bicicleta numărul '.$n]))->assertSessionHasNoErrors();
    }

    $this->post('/anunturi/adauga', adInput(['contact_email' => 'DES@example.ro']))->assertSessionHasErrors('contact_email');
});

it('lets the author without an account edit, but never move the listing to another address, and withdraw it', function (): void {
    $listing = guestAd();
    resolve(Moderate::class)->approve($listing, null);
    $manage = resolve(GuestLinks::class)->url($listing);

    $this->get($manage.'/edit')->assertOk()->assertSee('readonly', false);
    $this->put($manage, adInput(['title' => 'Bicicletă de oraș, preț redus', 'contact_email' => 'altcineva@example.ro']))->assertRedirect($manage);
    expect($listing->refresh()->status)->toBe('pending')->and($listing->title)->toBe('Bicicletă de oraș, preț redus')->and($listing->contact_email)->toBe('ion@example.ro');

    $this->post($manage.'/withdraw')->assertRedirect($manage);
    expect($listing->refresh()->status)->toBe('withdrawn');
    $this->get($manage.'/edit')->assertStatus(409);

    $draft = guestAd(['status' => 'unconfirmed', 'confirmed_at' => null]);
    $this->post(resolve(GuestLinks::class)->url($draft).'/withdraw')->assertRedirect('/anunturi');
    expect(Listing::query()->whereKey($draft->id)->exists())->toBeFalse();
});

it('sends new links to an address without telling whether it has listings', function (): void {
    openPosting(['classified' => 'everyone']);
    guestAd();
    guestAd(['status' => 'unconfirmed', 'confirmed_at' => null]);

    $this->post(route('listings.links'), ['link_email' => 'nimeni@example.ro'])->assertSessionHas('listing_status', __('listings.guest.links_sent'));
    Notification::assertNothingSent();
    $this->post(route('listings.links'), ['link_email' => 'Ion@example.ro'])->assertSessionHas('listing_status', __('listings.guest.links_sent'));
    noticeSent('link', 'ion@example.ro');
    Notification::assertSentOnDemandTimes(ListingNotice::class, 1);

    // Asked again at once: the same answer, no second e-mail.
    $this->post(route('listings.links'), ['link_email' => 'ion@example.ro'])->assertSessionHas('listing_status', __('listings.guest.links_sent'));
    Notification::assertSentOnDemandTimes(ListingNotice::class, 1);
});

it('sells a plan to someone without an account: approved, paid, invoiced to them, with the plan\'s terms', function (): void {
    openPosting(['classified' => 'everyone']);
    cardsOn(invoices: true);
    $plan = listingPlan('classified', ['featured_days' => 7]);

    $this->get('/anunturi/adauga')->assertSee('Extins')->assertSee('25 lei')->assertSee('Publicat 60 de zile');
    $this->post('/anunturi/adauga', adInput(['plan' => $plan->id]))->assertSessionHasErrors('start_now');
    $this->post('/anunturi/adauga', adInput(['plan' => $plan->id, 'start_now' => '1']))->assertSessionHasNoErrors();
    $listing = Listing::query()->sole();
    $manage = resolve(GuestLinks::class)->url($listing);
    $this->post($manage.'/confirm');
    // A later change of the plan changes nothing for a listing already sent.
    $plan->update(['price' => 9900, 'days' => 5]);

    $this->post($manage.'/pay')->assertStatus(409);
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.listings.edit', $listing))->assertSee(__('listings.admin.approve_pay'));
    $this->post(route('admin.listings.approve', $listing));
    auth()->guard('web')->logout();
    expect($listing->refresh()->status)->toBe('awaiting_payment');

    $this->get($manage)->assertSee('Plătește 25 lei');
    payListingOnDemo($this->post($manage.'/pay'));
    $order = ListingOrder::query()->sole();
    expect($listing->refresh()->status)->toBe('published')->and($listing->isFeatured())->toBeTrue()
        ->and($listing->expires_at?->isAfter(now()->addDays(59)))->toBeTrue()
        ->and($order->paid_at)->not->toBeNull();

    $invoice = Invoice::query()->sole();
    expect($invoice->reader_id)->toBeNull()->and($invoice->status)->toBe('issued');
    $this->get($manage)->assertSee($invoice->label());
    $this->get($manage.'/invoice/'.$invoice->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(resolve(GuestLinks::class)->url(guestAd(['author_email' => 'alt@example.ro'])).'/invoice/'.$invoice->id)->assertNotFound();
});

it('hides plans with a price while no card processor is on, and warns the newsroom', function (): void {
    $plan = listingPlan('classified');
    $reader = adAuthor();
    $this->actingAs($reader, 'reader')->get('/cont/anunturi/new/classified')->assertOk()->assertDontSee('Extins');
    $this->post('/cont/anunturi/new/classified', adInput(['plan' => $plan->id, 'start_now' => '1']))->assertSessionHasErrors('plan');

    $chief = adminUser(SystemRole::EditorInChief);
    $this->actingAs($chief)->get(route('admin.listings.plans.index'))->assertOk()->assertSee(__('listings.plans.no_processor'));
    cardsOn();
    $this->get(route('admin.listings.plans.index'))->assertDontSee(__('listings.plans.no_processor'));
});

it('offers accounts and members their own plans and prices', function (): void {
    openPosting(['classified' => 'everyone']);
    cardsOn();
    listingPlan('classified', ['name' => ['ro' => 'Extins'], 'member_price' => 0]);
    listingPlan('classified', ['name' => ['ro' => 'Cu cont'], 'price' => 0, 'audience' => 'accounts']);
    $club = listingPlan('classified', ['name' => ['ro' => 'Clubul membrilor'], 'price' => 0, 'audience' => 'members']);

    $this->get('/anunturi/adauga')->assertSee('Extins')->assertDontSee('Clubul membrilor')->assertDontSee('<span class="nf-plan__name">Cu cont', false)->assertSee(__('listings.guest.account_more'));
    $this->post('/anunturi/adauga', adInput(['plan' => $club->id]))->assertSessionHasErrors('plan');

    $reader = adAuthor();
    $this->actingAs($reader, 'reader')->get('/cont/anunturi/new/classified')->assertSee('Cu cont')->assertDontSee('Clubul membrilor')->assertSee('25 lei');

    $membership = Plan::query()->create(['name' => ['ro' => 'Susținător'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2000], 'is_active' => true]);
    Membership::query()->create(['reader_id' => $reader->id, 'plan_id' => $membership->id, 'status' => MembershipStatus::Active, 'currency' => 'RON', 'amount' => 2000, 'interval' => 'month', 'interval_count' => 1, 'locale' => 'ro', 'started_at' => now(), 'current_period_end' => now()->addMonth()]);
    $this->get('/cont/anunturi/new/classified')->assertSee('Clubul membrilor')->assertSee('pentru membri, în loc de 25 lei');
    $extended = ListingPlan::query()->where('member_price', 0)->sole();
    $this->post('/cont/anunturi/new/classified', adInput(['plan' => $extended->id]))->assertSessionHasNoErrors();
    expect(Listing::query()->sole()->days)->toBe(60)->and(ListingOrder::query()->count())->toBe(0);
});

it('holds each person to a plan\'s limit, counting only confirmed listings', function (): void {
    openPosting(['classified' => 'everyone']);
    $free = ListingPlan::query()->where('type', 'classified')->sole();
    $free->update(['max_active' => 1]);
    $this->post('/anunturi/adauga', adInput())->assertSessionHasNoErrors();
    $this->post('/anunturi/adauga', adInput(['title' => 'Trotinetă electrică']))->assertSessionHasNoErrors();
    [$first, $second] = Listing::query()->orderBy('id')->get()->all();
    $links = resolve(GuestLinks::class);

    $this->post($links->url($first).'/confirm')->assertSessionHasNoErrors();
    $this->post($links->url($second).'/confirm')->assertSessionHasErrors('listing');
    expect($second->refresh()->status)->toBe('unconfirmed');
    $this->post($links->url($first).'/withdraw');
    $this->post($links->url($second).'/confirm')->assertSessionHasNoErrors();
    expect($second->refresh()->status)->toBe('pending');

    // The same address with an account: the listing sent without one counts too.
    $this->actingAs(adAuthor('ion@example.ro'), 'reader')->get('/cont/anunturi/new/classified')->assertSee(__('listings.plan.full'));
    $this->post('/cont/anunturi/new/classified', adInput(['plan' => $free->id]))->assertSessionHasErrors('plan');
});

it('keeps a live ad up while its paid renewal waits, and adds the new period to the days it has left', function (): void {
    cardsOn();
    $plan = ListingPlan::query()->where('type', 'classified')->sole();
    $plan->update(['price' => 2500]);
    $reader = adAuthor();
    $ad = ownAd(['reader_id' => $reader->id, 'plan_id' => $plan->id]);
    resolve(Publication::class)->publish($ad);
    $until = $ad->refresh()->expires_at;
    $this->travel(28)->days();

    $this->actingAs($reader, 'reader')->get('/cont/anunturi/'.$ad->id.'/renew')->assertOk()->assertSee(__('listings.renew.submit'));
    $to = $this->post('/cont/anunturi/'.$ad->id.'/renew', ['plan' => $plan->id, 'start_now' => '1']);
    expect($ad->refresh()->status)->toBe('published')->and($ad->expires_at?->equalTo($until))->toBeTrue();
    $this->get('/cont/anunturi')->assertSee(__('listings.account.notes.renewal_waits'))->assertSee('Plătește reînnoirea, 25 lei');

    payListingOnDemo($to);
    expect($ad->refresh()->status)->toBe('published')->and($ad->renewals)->toBe(1)->and($ad->expires_at?->equalTo($until->addDays(30)))->toBeTrue();

    // The processor reports the same payment twice: one period.
    $order = ListingOrder::query()->sole();
    event(new PaymentSettled((int) $order->payment_reference, ListingOrder::PAYABLE, $order->id, $reader->id, 'demo', $order->money()));
    expect($ad->refresh()->renewals)->toBe(1);
});

it('does not put a removed listing back up when a late payment arrives, but writes the payment down', function (): void {
    $ad = guestAd(['status' => 'published', 'published_at' => now(), 'expires_at' => now()->addDays(2)]);
    $order = $ad->orders()->create(['plan_name' => 'Extins', 'renewal' => true, 'amount' => 2500, 'currency' => 'RON', 'days' => 60, 'photos' => 6]);
    resolve(Moderate::class)->remove($ad, 'terms', 'scam', null, null);
    expect($order->refresh()->cancelled_at)->not->toBeNull();

    event(new PaymentSettled(77, ListingOrder::PAYABLE, $order->id, null, 'demo', $order->money()));
    expect($ad->refresh()->status)->toBe('removed')->and($order->refresh()->paid_at)->not->toBeNull();
});

it('does not renew a job past its application deadline', function (): void {
    $reader = adAuthor();
    $job = ownAd(['type' => 'job', 'status' => 'expired', 'reader_id' => $reader->id, 'employer' => 'Fabrica', 'employment' => 'full_time', 'deadline' => now()->subDays(2), 'expires_at' => now()->subDay()]);
    $this->actingAs($reader, 'reader')->get('/cont/anunturi/'.$job->id.'/renew')->assertStatus(409);
    $job->update(['deadline' => now()->addWeek()]);
    $this->get('/cont/anunturi/'.$job->id.'/renew')->assertOk();
});

it('lets trusted accounts skip the moderator, never people without one', function (): void {
    openPosting(['classified' => 'everyone'], trustedAfter: 2);
    $reader = adAuthor();
    $moderator = adminUser(SystemRole::Moderator);

    foreach ([1, 2] as $ignored) {
        resolve(Moderate::class)->approve(ownAd(['reader_id' => $reader->id]), $moderator->id);
    }

    $this->actingAs($reader, 'reader')->post('/cont/anunturi/new/classified', adInput(['title' => 'Trotinetă electrică']))->assertSessionHas('reader_status', __('listings.account.published_now'));
    $listing = Listing::query()->where('title', 'Trotinetă electrică')->sole();
    expect($listing->status)->toBe('published')->and(ListingDecision::query()->where('listing_id', $listing->id)->sole()->automated)->toBeTrue();

    resolve(Moderate::class)->remove($listing, 'terms', 'spam', null, $moderator->id);
    $this->post('/cont/anunturi/new/classified', adInput(['title' => 'Cort de camping']))->assertSessionHas('reader_status', __('listings.account.sent'));
    expect(Listing::query()->where('title', 'Cort de camping')->sole()->status)->toBe('pending');
});

it('moves earlier listings into the account of the reader who confirms the same address', function (): void {
    $listing = guestAd();
    $manage = resolve(GuestLinks::class)->url($listing);
    $stranger = Reader::query()->create(['email' => 'ion@example.ro', 'name' => 'Ion', 'password' => 'o-parola-lunga', 'email_verified_at' => null]);

    $this->actingAs($stranger, 'reader')->get('/cont/anunturi')->assertDontSee('Bicicletă de oraș');
    expect($listing->refresh()->reader_id)->toBeNull();
    $stranger->forceFill(['email_verified_at' => now()])->save();
    $this->flushSession();
    $this->actingAs($stranger->refresh(), 'reader')->get('/cont/anunturi')->assertSee('Bicicletă de oraș');
    expect($listing->refresh()->reader_id)->toBe($stranger->id);
    $this->get($manage)->assertRedirect('/cont/anunturi');
});

it('counts a refusal of a listing sent without an account once its author signs in, so an edit cannot skip the moderator', function (): void {
    openPosting(['classified' => 'everyone'], trustedAfter: 1);
    $reader = adAuthor('ion@example.ro');
    $moderator = adminUser(SystemRole::Moderator);
    resolve(Moderate::class)->approve(ownAd(['reader_id' => $reader->id]), $moderator->id);
    $refused = guestAd(['title' => 'Medicamente fără rețetă']);
    resolve(Moderate::class)->reject($refused, 'illegal', 'prohibited', null, $moderator->id);

    // Straight to the form, without opening the list first.
    $this->actingAs($reader, 'reader')->put('/cont/anunturi/'.$refused->id, adInput(['title' => 'Medicamente fără rețetă']))->assertSessionHas('reader_status', __('listings.account.edited'));
    expect($refused->refresh()->status)->toBe('pending')->and($refused->reader_id)->toBe($reader->id);
    $this->post('/cont/anunturi/new/classified', adInput(['title' => 'Trotinetă electrică']))->assertSessionHas('reader_status', __('listings.account.sent'));

    // Even after a year, that listing itself goes to a person.
    $this->travel(400)->days();
    $this->put('/cont/anunturi/'.$refused->id, adInput(['title' => 'Medicamente fără rețetă']));
    expect($refused->refresh()->status)->toBe('pending');
});

it('gives no new period for an edit made as the time runs out, only for a renewal or a moderator putting it back', function (): void {
    openPosting([], trustedAfter: 1);
    $reader = adAuthor();
    $moderator = adminUser(SystemRole::Moderator);
    $ad = ownAd(['reader_id' => $reader->id]);
    resolve(Moderate::class)->approve($ad, $moderator->id);
    // Over, but the hourly task has not taken it down yet.
    $this->travelTo($ad->refresh()->expires_at?->addMinutes(5));

    $this->actingAs($reader, 'reader')->put('/cont/anunturi/'.$ad->id, adInput())->assertSessionHas('reader_status', __('listings.account.edited_ended'));
    expect($ad->refresh()->status)->toBe('expired')->and($ad->expires_at?->isPast())->toBeTrue();
    noticeSent('ended', 'ana@example.ro');

    $ad->update(['status' => 'pending']);
    $this->actingAs($moderator)->post(route('admin.listings.approve', $ad))->assertSessionHas('status', __('listings.admin.approved_ended'));
    expect($ad->refresh()->status)->toBe('expired');

    $ad->update(['status' => 'removed']);
    $this->post(route('admin.listings.restore', $ad));
    expect($ad->refresh()->status)->toBe('published')->and($ad->expires_at?->isFuture())->toBeTrue();
});

it('deletes what nobody confirmed, and the details of people without an account once their listing is long over', function (): void {
    $draft = guestAd(['status' => 'unconfirmed', 'confirmed_at' => null]);
    $fresh = guestAd();
    $old = guestAd(['status' => 'expired']);
    $event = guestAd(['type' => 'event', 'status' => 'expired', 'starts_at' => now()->subYear(), 'contact_phone' => '0722000000']);
    $mine = ownAd(['status' => 'expired', 'reader_id' => adAuthor()->id]);
    $waiting = $fresh->orders()->create(['plan_name' => 'Extins', 'renewal' => true, 'amount' => 2500, 'currency' => 'RON', 'days' => 60, 'photos' => 6]);

    $this->travel(181)->days();
    $this->artisan('listings:sweep')->assertSuccessful();
    expect(Listing::query()->pluck('id')->all())->toEqualCanonicalizing([$fresh->id, $event->id, $mine->id])
        ->and($event->refresh()->contact_email)->toBe('')->and($event->author_email)->toBeNull()->and($event->contact_phone)->toBeNull()
        ->and($waiting->refresh()->cancelled_at)->not->toBeNull()
        ->and($draft->exists)->toBeTrue()->and($old->exists)->toBeTrue()
        ->and(PruneListings::UNCONFIRMED_HOURS)->toBe(48);
});

it('erases listings sent from a deleted reader\'s confirmed address', function (): void {
    guestAd();
    event(new ReaderDeleted(999, 'ion@example.ro'));
    expect(Listing::query()->count())->toBe(1);
    event(new ReaderDeleted(999, 'Ion@example.ro', true));
    expect(Listing::query()->count())->toBe(0);
});

it('works without reader accounts: everything stays behind the private link', function (): void {
    config()->set('newsforge.readers.accounts', false);
    $listing = guestAd();
    $this->get(resolve(GuestLinks::class)->url($listing))->assertOk();
});

it('lets managers set the plans, and nobody else', function (): void {
    $chief = adminUser(SystemRole::EditorInChief);
    $this->actingAs($chief)->get(route('admin.listings.plans.create', ['type' => 'classified']))->assertOk();
    $input = ['type' => 'classified', 'name' => ['ro' => 'Premium'], 'description' => ['ro' => 'Pentru firme.'], 'price' => '49.99', 'member_price' => '20', 'days' => 45, 'photos' => 8, 'featured_days' => 14, 'audience' => 'accounts', 'max_active' => '2', 'is_active' => '1', 'is_featured' => '1', 'position' => 3];
    $this->post(route('admin.listings.plans.store'), [...$input, 'member_price' => '60'])->assertSessionHasErrors('member_price');
    $this->post(route('admin.listings.plans.store'), $input)->assertRedirect(route('admin.listings.plans.index'));
    $plan = ListingPlan::query()->where('price', 4999)->sole();
    expect($plan->member_price)->toBe(2000)->and($plan->max_active)->toBe(2)->and($plan->audience)->toBe('accounts');

    $this->get(route('admin.listings.plans.edit', $plan))->assertOk()->assertSee('Premium');
    $this->put(route('admin.listings.plans.update', $plan), [...$input, 'member_price' => '', 'max_active' => ''])->assertRedirect();
    expect($plan->refresh()->member_price)->toBeNull()->and($plan->max_active)->toBeNull();
    $ad = ownAd(['plan_id' => $plan->id]);
    $this->delete(route('admin.listings.plans.destroy', $plan))->assertRedirect();
    expect($ad->refresh()->plan_id)->toBeNull();

    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.listings.plans.index'))->assertForbidden();
});

it('turns the fees of earlier versions into plans, and what was paid or is still due into orders', function (): void {
    $tables = require base_path('app/Modules/Listings/Database/Migrations/2026_12_23_100000_create_listing_plans_and_orders.php');
    $settings = require base_path('app/Modules/Listings/Database/Settings/2026_12_23_100100_listing_plans_replace_fees.php');
    $settings->down();
    $tables->down();
    $set = static fn (string $name, mixed $value): int => DB::table('settings')->where('group', 'listings')->where('name', $name)->update(['payload' => json_encode($value)]);
    $set('fees', ['event' => 0, 'classified' => 2000, 'job' => 5000]);
    $set('featured_fees', ['event' => 0, 'classified' => 0, 'job' => 3000]);
    $set('reader_types', ['classified', 'job']);
    $set('durations', ['classified' => 21, 'job' => 45]);
    $row = static fn (array $more): int => DB::table('listings')->insertGetId(['type' => 'classified', 'locale' => 'ro', 'title' => 'Bicicletă', 'slug' => 'bicicleta', 'body' => 'x', 'contact_name' => 'Ion', 'contact_email' => 'ion@example.ro', 'created_at' => now(), 'updated_at' => now(), ...$more]);
    $paid = $row(['status' => 'published', 'fee' => 2000, 'paid_at' => now()->subDay(), 'published_at' => now()->subDay(), 'billing' => json_encode(['company' => 'Fabrica SRL'])]);
    $waiting = $row(['status' => 'awaiting_payment', 'fee' => 2000]);
    $renewing = $row(['status' => 'awaiting_payment', 'fee' => 2000, 'renewals' => 1, 'published_at' => now()->subMonth(), 'expires_at' => now()->addDays(2)]);

    $tables->up();
    $settings->up();
    app()->forgetInstance(ListingSettings::class);

    expect(ListingPlan::query()->orderBy('type')->orderBy('position')->get()->map(static fn (ListingPlan $p): array => [$p->type, $p->nameIn('ro'), $p->price, $p->days, $p->photos, $p->featured_days])->all())->toBe([
        ['classified', 'Standard', 2000, 21, 6, 0],
        ['event', 'Gratuit', 0, null, 1, 0],
        ['job', 'Standard', 5000, 45, 1, 0],
        ['job', 'Promovat', 8000, 45, 1, 7],
    ])->and(resolve(ListingSettings::class)->posting)->toBe(['event' => 'nobody', 'classified' => 'accounts', 'job' => 'accounts']);
    $order = ListingOrder::behind(ListingOrder::LEGACY_PAYABLE, $paid);
    expect($order?->paid_at)->not->toBeNull()->and($order?->billing)->toBe(['company' => 'Fabrica SRL'])
        ->and(Listing::query()->findOrFail($waiting)->toPay()?->amount)->toBe(2000)
        // A renewal waiting for payment had taken a live listing down: it is back for the days it had left.
        ->and(Listing::query()->findOrFail($renewing)->status)->toBe('published')
        ->and(Listing::query()->findOrFail($renewing)->toPay()?->renewal)->toBeTrue();

    // A payment started before the update still settles.
    event(new PaymentSettled(5, ListingOrder::LEGACY_PAYABLE, $waiting, null, 'demo', Listing::query()->findOrFail($waiting)->orders->firstOrFail()->money()));
    expect(Listing::query()->findOrFail($waiting)->status)->toBe('published');
});
