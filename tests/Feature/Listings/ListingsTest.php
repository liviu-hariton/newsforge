<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingCategory;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Notifications\ListingMessage;
use App\Modules\Listings\Notifications\ListingNotice;
use App\Modules\Listings\Notifications\ReportNotice;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Support\Demo\GazetaDelteiListings;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
| Listings (PLAN › Listings): events, classifieds and jobs sent by readers,
| approved before they go up (and paid for after approval when their plan
| costs something), expired by the scheduler, reported by anyone (DSA Art. 16) with
| statements of reasons (Art. 17), and marked up for search (Event, JobPosting).
*/
beforeEach(function (): void {
    Storage::fake('private');
    Storage::fake('public');
    Notification::fake();
});

function listingSettings(array $values): void
{
    $settings = resolve(ListingSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
}

function poster(string $email = 'ana@example.ro', bool $verified = true): Reader
{
    return Reader::query()->create(['email' => $email, 'name' => 'Ana Vasile', 'password' => 'o-parola-lunga', 'email_verified_at' => $verified ? now() : null]);
}

/** @param array<string, mixed> $values */
function liveListing(string $type, array $values = []): Listing
{
    $listing = Listing::query()->create([
        'type' => $type,
        'status' => 'pending',
        'locale' => 'ro',
        'title' => match ($type) {
            'event' => 'Concert caritabil la Tulcea',
            'classified' => 'Barcă de pescuit 4,5 m',
            default => 'Operator linie de producție',
        },
        'slug' => match ($type) {
            'event' => 'concert-caritabil-la-tulcea',
            'classified' => 'barca-de-pescuit-4-5-m',
            default => 'operator-linie-de-productie',
        },
        'body' => 'O descriere suficient de lungă pentru anunț.',
        'contact_name' => 'Redacția',
        'contact_email' => 'anunturi@redactie.test',
        'locality' => 'Tulcea',
        'country' => 'RO',
        'submitted_at' => now(),
        ...match ($type) {
            'event' => ['venue' => 'Casa de Cultură', 'starts_at' => CarbonImmutable::now()->addDays(3)->setTime(19, 0), 'ends_at' => CarbonImmutable::now()->addDays(3)->setTime(21, 0), 'price' => 0],
            'classified' => ['offer' => 'sale', 'seller' => 'private', 'price' => 1450000, 'currency' => 'RON'],
            default => ['employer' => 'Fabrica de conserve Babadag', 'employment' => 'full_time', 'price' => 380000, 'price_max' => 450000, 'price_unit' => 'month', 'currency' => 'RON'],
        },
        ...$values,
    ]);
    resolve(Publication::class)->publish($listing);

    return $listing->refresh();
}

it('takes a reader\'s ad, keeps it off the site until a moderator approves it, then publishes it and tells the reader', function (): void {
    $reader = poster();
    $category = ListingCategory::query()->create(['type' => 'classified', 'name' => ['ro' => 'Bărci'], 'slug' => 'barci']);
    $this->get('/cont/anunturi/new/classified')->assertRedirect();

    $this->actingAs($reader, 'reader')->get('/cont/anunturi/new/classified')->assertOk()->assertSee('Trimite spre aprobare');
    $this->post('/cont/anunturi/new/classified', [
        'title' => 'Barcă de pescuit 4,5 m cu motor',
        'body' => 'Barcă din fibră, motor revizuit anul acesta, cu remorcă.',
        'category_id' => $category->id,
        'offer' => 'sale',
        'seller' => 'private',
        'price' => '14500',
        'locality' => 'Sulina',
        'contact_name' => 'Ana Vasile',
        'contact_email' => 'ana@example.ro',
        'rules' => '1',
    ])->assertRedirect('/cont/anunturi')->assertSessionHas('reader_status', __('listings.account.sent'));

    $listing = Listing::query()->sole();
    expect($listing->status)->toBe('pending')->and($listing->price)->toBe(1450000)->and($listing->reader_id)->toBe($reader->id);

    $this->get('/cont/anunturi')->assertOk()->assertSee('Barcă de pescuit 4,5 m cu motor')->assertSee('Așteaptă aprobarea');
    $this->get('/anunturi/'.$listing->key())->assertOk()->assertSee('Previzualizare')->assertHeader('Cache-Control', 'no-store, private');
    $this->flushSession();
    auth('reader')->logout();
    $this->get('/anunturi')->assertDontSee('Barcă de pescuit');
    $this->get('/anunturi/'.$listing->key())->assertStatus(410);

    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->get(route('admin.listings.index'))->assertOk()->assertSee('Barcă de pescuit 4,5 m cu motor');
    $this->actingAs($moderator)->get(route('admin.listings.edit', $listing))->assertOk()->assertSee('Aprobă și publică');
    $this->actingAs($moderator)->post(route('admin.listings.approve', $listing))->assertRedirect();

    expect($listing->refresh()->status)->toBe('published')->and($listing->expires_at?->isAfter(now()->addDays(29)))->toBeTrue()
        ->and(ListingDecision::query()->where('action', 'approved')->count())->toBe(1);
    Notification::assertSentOnDemand(ListingNotice::class, static fn (ListingNotice $n, array $channels, AnonymousNotifiable $to): bool => $n->kind === 'published' && $to->routes['mail'] === 'ana@example.ro');

    $this->get('/anunturi')->assertOk()->assertSee('Barcă de pescuit 4,5 m cu motor')->assertSee('14.500 lei');
    $this->get('/anunturi?category=barci')->assertSee('Barcă de pescuit')->assertSee('<meta name="robots" content="noindex, follow">', false);
    $this->get('/anunturi/'.$listing->id.'-alt-titlu')->assertRedirect('/anunturi/'.$listing->key())->assertStatus(301);
});

it('refuses ads from unconfirmed accounts', function (): void {
    $this->actingAs(poster(verified: false), 'reader')->get('/cont/anunturi/new/job')->assertSee(__('listings.form.verify_first'));
    $this->post('/cont/anunturi/new/job', ['title' => 'Ceva'])->assertForbidden();
    expect(Listing::query()->count())->toBe(0);
});

it('approves a paid job first, then publishes it once paid, and invoices the payment', function (): void {
    ListingPlan::query()->where('type', 'job')->sole()->update(['name' => ['ro' => 'Standard', 'en' => 'Standard'], 'price' => 5000]);
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $reader = poster();

    $this->actingAs($reader, 'reader')->get('/cont/anunturi/new/job')->assertSee('50 lei')->assertSee(__('listings.form.start_now'));
    $this->post('/cont/anunturi/new/job', [
        'title' => 'Operator linie de producție',
        'body' => 'Fabrica angajează pentru sezonul de toamnă, fără experiență.',
        'employer' => 'Fabrica de conserve Babadag',
        'employment' => 'full_time',
        'locality' => 'Babadag',
        'price' => '3800',
        'price_max' => '4500',
        'price_unit' => 'month',
        'contact_name' => 'Ana Vasile',
        'contact_email' => 'hr@fabrica.test',
        'rules' => '1',
        'start_now' => '1',
        'billing' => ['company' => 'Fabrica SRL', 'tax_id' => 'RO123'],
    ])->assertSessionHas('reader_status');
    $listing = Listing::query()->sole();
    $order = ListingOrder::query()->sole();
    expect($order->amount)->toBe(5000)->and($order->listing_id)->toBe($listing->id)->and($order->start_consent_at)->not->toBeNull();

    $this->actingAs(adminUser(SystemRole::Moderator))->post(route('admin.listings.approve', $listing));
    expect($listing->refresh()->status)->toBe('awaiting_payment');
    Notification::assertSentOnDemand(ListingNotice::class, static fn (ListingNotice $n): bool => $n->kind === 'approved_pay');

    $this->actingAs($reader, 'reader')->get('/cont/anunturi')->assertSee('Plătește 50 lei');
    $to = $this->post('/cont/anunturi/'.$listing->id.'/pay');
    $page = $this->get((string) $to->headers->get('Location'))->assertOk();
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = $this->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    $this->get((string) $back->headers->get('Location'));

    expect($listing->refresh()->status)->toBe('published')->and($order->refresh()->paid_at)->not->toBeNull()
        ->and(Invoice::query()->count())->toBe(1)->and(Invoice::query()->sole()->reader_id)->toBe($reader->id);

    $this->flushSession();
    auth('reader')->logout();
    $this->get('/joburi/'.$listing->key())->assertOk()
        ->assertSee('"@type":"JobPosting"', false)
        ->assertSee('"hiringOrganization"', false)
        ->assertSee('3.800 lei – 4.500 lei / lună');
});

it('tells the author why a listing was refused, and shows it in their account', function (): void {
    $reader = poster();
    $listing = Listing::query()->create(['type' => 'classified', 'status' => 'pending', 'locale' => 'ro', 'title' => 'Telefon nou sigilat', 'slug' => 'telefon', 'body' => 'Plata doar în avans prin transfer.', 'reader_id' => $reader->id, 'contact_name' => 'X', 'contact_email' => 'x@example.ro', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Tulcea', 'submitted_at' => now()]);

    $this->actingAs(adminUser(SystemRole::Moderator))->post(route('admin.listings.reject', $listing), ['ground' => 'terms', 'category' => 'scam', 'note' => 'Cere plata în avans.'])->assertRedirect();

    $decision = ListingDecision::query()->sole();
    expect($listing->refresh()->status)->toBe('rejected')->and($decision->category)->toBe('scam')->and($decision->notified_at)->not->toBeNull();
    Notification::assertSentOnDemand(ListingNotice::class, static function (ListingNotice $n) use ($decision): bool {
        $mail = $n->toMail(new AnonymousNotifiable);

        return $n->kind === 'rejected' && $n->reference === $decision->id && in_array('Motivul: încalcă regulile anunțurilor (Înșelătorie).', $mail->introLines, true);
    });

    $this->actingAs($reader, 'reader')->get('/cont/anunturi')->assertSee('Neaprobat: Înșelătorie')->assertSee('decizia nr. '.$decision->id);
});

it('takes reports from anyone, removes with reasons and tells the notifier, and counts it in the transparency report', function (): void {
    $listing = liveListing('classified', ['reader_id' => poster()->id]);

    $this->get('/anunturi/'.$listing->key())->assertSee('Raportează anunțul');
    $this->get(route('listings.report', $listing->id))->assertOk()->assertSee('Raportează un anunț');
    $this->post(route('listings.report.store', $listing->id), ['category' => 'scam', 'explanation' => 'Cere bani în avans pe un link.', 'name' => 'Radu', 'email' => 'radu@example.ro', 'good_faith' => '1'])
        ->assertRedirect('/anunturi/'.$listing->key());
    $report = ListingReport::query()->sole();
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n, array $c, AnonymousNotifiable $to): bool => $n->kind === 'received' && $to->routes['mail'] === 'radu@example.ro');

    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->get(route('admin.listings.reports'))->assertOk()->assertSee('Cere bani în avans');
    $this->actingAs($moderator)->post(route('admin.listings.reports.decide', $report), ['decision' => 'remove', 'ground' => 'terms', 'category' => 'scam', 'note' => 'Plată în avans.'])->assertRedirect();

    expect($listing->refresh()->status)->toBe('removed')->and($report->refresh()->status)->toBe('actioned')
        ->and(ListingDecision::query()->sole()->source)->toBe('notice');
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n): bool => $n->kind === 'actioned');
    Notification::assertSentOnDemand(ListingNotice::class, static fn (ListingNotice $n): bool => $n->kind === 'removed');

    auth()->guard('web')->logout();
    $this->get('/anunturi/'.$listing->key())->assertStatus(410);
    $this->actingAs(adminUser(SystemRole::EditorInChief))->get(route('admin.comments.transparency'))->assertOk()
        ->assertSee('Rapoarte primite despre anunțuri')->assertSee('Anunțuri eliminate după rapoarte');
});

it('lists events by date with Event markup, a calendar file and a month view, and keeps an ended event readable but out of the index', function (): void {
    $event = liveListing('event', ['recurrence' => 'weekly', 'recurrence_until' => CarbonImmutable::now()->addWeeks(4)->toDateString(), 'ticket_url' => 'https://bilete.test/concert']);

    $this->get('/evenimente')->assertOk()->assertSee('Concert caritabil la Tulcea')->assertSee('<link rel="canonical" href="'.url('/evenimente').'">', false);
    $this->get('/evenimente?month='.CarbonImmutable::now()->addDays(3)->format('Y-m'))->assertOk()->assertSee('nf-calendar', false)->assertSee('Concert caritabil la Tulcea');

    // The contact form carries the session's CSRF token: never for a shared cache.
    $page = $this->get('/evenimente/'.$event->key())->assertOk()->assertHeader('Cache-Control', 'no-cache, private')
        ->assertSee('"@type":"Event"', false)->assertSee('"eventAttendanceMode"', false)
        ->assertSee('În fiecare săptămână')->assertSee('Adaugă în calendar');
    expect((string) $page->getContent())->not->toContain('noindex');

    $ics = $this->get('/evenimente/'.$event->key().'.ics')->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    expect((string) $ics->getContent())->toContain('BEGIN:VEVENT')->toContain('RRULE:FREQ=WEEKLY')->toContain('SUMMARY:Concert caritabil la Tulcea');

    $this->travel(40)->days();
    resolve(Publication::class)->sweep();
    expect($event->refresh()->status)->toBe('expired');
    $this->get('/evenimente')->assertDontSee('Concert caritabil la Tulcea');
    $this->get('/evenimente/'.$event->key())->assertOk()->assertSee('Acest eveniment s-a încheiat.')->assertSee('noindex', false);
});

it('reminds before an ad expires, expires it, and renews it for another period', function (): void {
    ListingPlan::query()->where('type', 'classified')->update(['days' => 10]);
    listingSettings(['durations' => ['classified' => 10, 'job' => 30], 'remind_days' => 3]);
    $reader = poster();
    $ad = liveListing('classified', ['reader_id' => $reader->id]);

    $this->travel(8)->days();
    resolve(Publication::class)->sweep();
    Notification::assertSentOnDemand(ListingNotice::class, static fn (ListingNotice $n): bool => $n->kind === 'expiring');
    expect($ad->refresh()->reminded_at)->not->toBeNull();

    $this->travel(3)->days();
    resolve(Publication::class)->sweep();
    expect($ad->refresh()->status)->toBe('expired');
    $this->get('/anunturi/'.$ad->key())->assertStatus(410);

    $this->actingAs($reader, 'reader')->post('/cont/anunturi/'.$ad->id.'/renew')->assertSessionHas('reader_status', __('listings.account.renewed'));
    expect($ad->refresh()->status)->toBe('published')->and($ad->renewals)->toBe(1)->and($ad->expires_at?->isAfter(now()->addDays(9)))->toBeTrue();
});

it('relays a message to the seller and a job application with the CV, keeping no copy', function (): void {
    $ad = liveListing('classified', ['contact_email' => 'vanzator@example.ro']);
    $job = liveListing('job', ['contact_email' => 'hr@fabrica.test']);

    $this->post('/anunturi/'.$ad->key().'/contact', ['name' => 'Radu', 'email' => 'radu@example.ro', 'message' => 'Mai este disponibilă barca?', 'consent' => '1'])
        ->assertRedirect('/anunturi/'.$ad->key().'#contact')->assertSessionHas('listing_status', __('listings.contact.sent'));
    Notification::assertSentOnDemand(ListingMessage::class, static function (ListingMessage $n, array $c, AnonymousNotifiable $to): bool {
        $mail = $n->toMail($to);

        return $to->routes['mail'] === 'vanzator@example.ro' && $mail->replyTo === [['radu@example.ro', 'Radu']];
    });

    // A PDF sent under another name still arrives as a PDF: the extension comes from the content.
    $cv = UploadedFile::fake()->create('cv.html', 200, 'application/pdf');
    $this->post('/joburi/'.$job->key().'/contact', ['name' => 'Radu', 'email' => 'radu@example.ro', 'message' => 'Aș dori să aplic pentru post.', 'consent' => '1', 'cv' => $cv])
        ->assertSessionHas('listing_status', __('listings.contact.applied'));
    Notification::assertSentOnDemand(ListingMessage::class, static fn (ListingMessage $n): bool => $n->kind === 'application' && $n->attachment !== null && $n->attachment['name'] === 'CV-radu.pdf');

    $this->post('/anunturi/'.$ad->key().'/contact', ['name' => 'Bot', 'email' => 'bot@example.ro', 'message' => 'Cumpără acum ieftin.', 'consent' => '1', 'website' => 'http://spam.test']);
    Notification::assertSentOnDemandTimes(ListingMessage::class, 2);
});

it('sends an edited listing back to moderation and lets the author withdraw it', function (): void {
    $reader = poster();
    $ad = liveListing('classified', ['reader_id' => $reader->id]);

    $this->actingAs($reader, 'reader')->get('/cont/anunturi/'.$ad->id.'/edit')->assertOk()->assertSee('Barcă de pescuit 4,5 m');
    $this->put('/cont/anunturi/'.$ad->id, ['title' => 'Barcă de pescuit, preț redus', 'body' => 'O descriere suficient de lungă pentru anunț.', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Tulcea', 'contact_name' => 'Ana', 'contact_email' => 'ana@example.ro', 'rules' => '1'])
        ->assertSessionHas('reader_status', __('listings.account.edited'));
    expect($ad->refresh()->status)->toBe('pending')->and($ad->title)->toBe('Barcă de pescuit, preț redus');

    $this->post('/cont/anunturi/'.$ad->id.'/withdraw')->assertRedirect();
    expect($ad->refresh()->status)->toBe('withdrawn');
    $this->put('/cont/anunturi/'.$ad->id, ['title' => 'Altceva'])->assertStatus(409);
    $this->flushSession();
    $this->actingAs(poster('alt@example.ro'), 'reader')->get('/cont/anunturi/'.$ad->id.'/edit')->assertNotFound();
});

it('lets the newsroom publish directly, manage categories and the settings', function (): void {
    $chief = adminUser(SystemRole::EditorInChief);
    $this->actingAs($chief)->get(route('admin.listings.create', 'event'))->assertOk()->assertSee('Eveniment nou');
    $this->post(route('admin.listings.store', 'event'), [
        'title' => 'Ședință publică despre diguri',
        'body' => 'Primăria prezintă planul pentru diguri și răspunde la întrebări.',
        'locale' => 'ro',
        'starts_at' => CarbonImmutable::now()->addDays(5)->format('Y-m-d\TH:i'),
        'venue' => 'Căminul cultural',
        'locality' => 'Crișan',
        'free' => '1',
        'contact_name' => 'Redacția',
        'contact_email' => 'redactia@example.ro',
    ])->assertRedirect();
    $event = Listing::query()->sole();
    expect($event->status)->toBe('published')->and($event->price)->toBe(0)->and($event->orders)->toBeEmpty();
    Notification::assertNothingSent();

    $this->get(route('admin.listings.categories'))->assertOk();
    $this->post(route('admin.listings.categories.store'), ['type' => 'job', 'name' => ['ro' => 'Turism']])->assertRedirect();
    expect(ListingCategory::query()->sole()->slug)->toBe('turism');

    $this->get(route('admin.listings.settings'))->assertOk()->assertSee('Cine poate publica');
    $this->put(route('admin.listings.settings.update'), ['types' => ['event', 'job'], 'posting' => ['event' => 'nobody', 'classified' => 'accounts', 'job' => 'everyone'], 'trusted_after' => 5, 'durations' => ['classified' => 30, 'job' => 45], 'max_photos' => 4, 'remind_days' => 3])->assertRedirect();
    $settings = resolve(ListingSettings::class);
    expect($settings->posting('job'))->toBe('everyone')->and($settings->posting('classified'))->toBe('nobody')->and($settings->trusted_after)->toBe(5)->and($settings->durations['job'])->toBe(45)->and($settings->shows('classified'))->toBeFalse();
    $this->get('/anunturi')->assertNotFound();

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.listings.index'))->assertForbidden();
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.listings.settings'))->assertForbidden();
});

it('puts live listings in the sitemap and links an event to the coverage planned for it', function (): void {
    $event = liveListing('event');
    $gone = liveListing('classified');
    $gone->update(['status' => 'removed']);

    $this->get('/sitemap.xml')->assertSee('listings-ro-1.xml');
    $this->get('/sitemaps/listings-ro-1.xml')->assertOk()->assertSee(url('/evenimente/'.$event->key()))->assertDontSee($gone->key());

    $story = publishedArticle(['headline' => 'Ce s-a cântat la concertul caritabil']);
    PlanningItem::query()->create(['title' => 'Concertul', 'format' => 'text', 'status' => ItemStatus::Assigned, 'article_id' => $story->id, 'event_id' => $event->id]);
    $this->get('/evenimente/'.$event->key())->assertSee('Din reportajele noastre')->assertSee('Ce s-a cântat la concertul caritabil');

    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->get(route('admin.planning.create'))->assertOk()->assertSee('Concert caritabil la Tulcea');
});

it('builds the demo listings, each in both editions', function (): void {
    expect(resolve(GazetaDelteiListings::class)->build())->toBe(32)
        ->and(Listing::query()->where('status', 'published')->where('locale', 'ro')->count())->toBe(16)
        ->and(Listing::query()->where('status', 'published')->where('locale', 'en')->count())->toBe(16);
    $this->get('/evenimente')->assertOk()->assertSee('Concert caritabil pentru familiile din Crișan');
    $this->get('/joburi')->assertOk()->assertSee('Operator linie de producție (80 de posturi)');
});
