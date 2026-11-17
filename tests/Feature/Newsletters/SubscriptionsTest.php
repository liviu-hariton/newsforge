<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Esp\FakeEsp;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Links;

/*
| Newsletters: lists per edition, double opt-in, one-click unsubscribe, the
| reader's account page, and subscribers in the admin.
*/
function newsletter(array $data = []): NewsletterList
{
    return NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Delta, în fiecare dimineață', 'cadence' => 'În fiecare dimineață la 7', 'kind' => 'manual', 'is_public' => true, ...$data]);
}

/** The confirmation link in the last e-mail to an address. */
function confirmationLink(FakeEsp $esp, string $email): string
{
    $sent = $esp->to($email);
    expect($sent)->not->toBeEmpty();
    preg_match('#href="([^"]+/newslettere/confirmare[^"]+)"#', end($sent)->html, $match);

    return html_entity_decode($match[1] ?? '');
}

it('subscribes with double opt-in: nothing goes out until the link is opened', function (): void {
    $esp = FakeEsp::swap();
    $list = newsletter();

    $this->get('/newslettere')->assertOk()->assertSee('Delta, în fiecare dimineață')->assertSee('În fiecare dimineață la 7');
    $this->post('/newslettere', ['email' => 'Ana@Example.ro', 'lists' => [$list->id]])->assertSessionHasErrors('consent');
    $this->post('/newslettere', ['email' => 'Ana@Example.ro', 'lists' => [$list->id], 'consent' => '1'])->assertSessionHas('newsletter_status');

    $subscription = Subscription::query()->sole();
    expect($subscription->email)->toBe('ana@example.ro')->and($subscription->status)->toBe(SubscriptionStatus::Pending);

    $this->get(confirmationLink($esp, 'ana@example.ro'))->assertOk()->assertSee('Abonare confirmată');
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Confirmed);

    // A link made up by hand is refused.
    $this->get('/newslettere/confirmare?s='.$subscription->id)->assertForbidden();
});

it('gives the same answer for an address already subscribed, and sends it nothing new', function (): void {
    $esp = FakeEsp::swap();
    $list = newsletter();
    Subscription::query()->create(['list_id' => $list->id, 'email' => 'ana@example.ro', 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now(), 'confirmed_at' => now()]);

    $this->post('/newslettere', ['email' => 'ana@example.ro', 'lists' => [$list->id], 'consent' => '1'])->assertSessionHas('newsletter_status', __('newsletters.public.check_inbox', ['email' => 'ana@example.ro']));
    expect($esp->sent)->toBe([]);
});

it('unsubscribes in one click, from the page or straight from the mail program', function (): void {
    $list = newsletter();
    $subscription = Subscription::query()->create(['list_id' => $list->id, 'email' => 'ana@example.ro', 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now(), 'confirmed_at' => now()]);
    $url = resolve(Links::class)->unsubscribe($subscription->id);

    // Opening the link (or a mail scanner opening it) changes nothing.
    $this->get($url)->assertOk()->assertSee('Dezabonează-mă');
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Confirmed);

    // The mail program's one-click POST: no session, no CSRF token.
    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk()->assertSee('Te-ai dezabonat');
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Unsubscribed);

    $this->get('/newsletters/unsubscribe/'.$subscription->id.'/'.str_repeat('a', 64))->assertNotFound();
});

it('lets a signed-in reader with a confirmed address switch newsletters on and off without an e-mail', function (): void {
    $esp = FakeEsp::swap();
    $list = newsletter();
    $other = newsletter(['name' => 'Opinii, săptămânal']);
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $this->actingAs($reader, 'reader');

    $this->get('/cont/newslettere')->assertOk()->assertSee('Opinii, săptămânal');
    $this->put('/cont/newslettere', ['lists' => [$list->id, $other->id]])->assertRedirect('/cont/newslettere');
    expect(Subscription::query()->where('status', SubscriptionStatus::Confirmed)->count())->toBe(2)->and($esp->sent)->toBe([]);

    $this->put('/cont/newslettere', ['lists' => [$other->id]]);
    expect(Subscription::query()->where('list_id', $list->id)->value('status'))->toBe(SubscriptionStatus::Unsubscribed);

    // Erasing the account takes its subscriptions with it.
    $this->delete('/cont/datele-mele', ['confirm' => '1']);
    expect(Subscription::query()->count())->toBe(0);
});

it('manages lists and subscribers in the admin; invited addresses still confirm', function (): void {
    $esp = FakeEsp::swap();
    $manager = adminUser(SystemRole::AudienceManager);

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.newsletters.lists.index'))->assertForbidden();
    $this->actingAs($manager)->post(route('admin.newsletters.lists.store'), ['locale' => 'ro', 'name' => 'Rezumatul zilei', 'kind' => 'digest', 'send_time' => '07:00', 'weekdays' => [1, 2, 3, 4, 5], 'max_stories' => 6, 'is_public' => '1'])->assertSessionHasNoErrors();
    $list = NewsletterList::query()->sole();
    expect($list->isDigest())->toBeTrue()->and($list->weekdays)->toBe([1, 2, 3, 4, 5]);

    $this->actingAs($manager)->post(route('admin.newsletters.subscribers.invite', $list), ['emails' => "ana@example.ro\nnu-e-adresa"])->assertSessionHas('status');
    expect(Subscription::query()->sole()->status)->toBe(SubscriptionStatus::Pending)->and($esp->to('ana@example.ro'))->toHaveCount(1);

    $this->actingAs($manager)->get(route('admin.newsletters.subscribers.index', $list))->assertOk()->assertSee('ana@example.ro')->assertSee('Invitat de redacție');
    $this->actingAs($manager)->delete(route('admin.newsletters.lists.destroy', $list))->assertRedirect();
    $this->get('/newslettere')->assertDontSee('Rezumatul zilei');
});

it('never shows or changes an address\'s subscriptions from an account that did not prove it', function (): void {
    $list = newsletter();
    Subscription::query()->create(['list_id' => $list->id, 'email' => 'ana@example.ro', 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now(), 'confirmed_at' => now()]);
    $impostor = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Nu Ana', 'password' => 'o-parola-lunga']);
    $this->actingAs($impostor, 'reader');

    $this->get('/cont/newslettere')->assertOk()->assertSee('Confirmă-ți întâi')->assertDontSee('role="switch" name="lists[]"', false);
    $this->put('/cont/newslettere', ['lists' => []])->assertForbidden();
    $this->delete('/cont/datele-mele', ['current_password' => 'o-parola-lunga', 'confirm' => '1']);

    expect(Subscription::query()->sole()->status)->toBe(SubscriptionStatus::Confirmed);
});

it('never ties an address a reader typed for someone else to the reader\'s account', function (): void {
    FakeEsp::swap();
    $list = newsletter();
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga', 'email_verified_at' => now()]);
    $this->actingAs($reader, 'reader');

    $this->post('/newslettere', ['email' => 'radu@example.ro', 'lists' => [$list->id], 'consent' => '1']);
    Subscription::query()->where('email', 'radu@example.ro')->update(['status' => SubscriptionStatus::Confirmed]);
    expect(Subscription::query()->where('email', 'radu@example.ro')->value('reader_id'))->toBeNull();

    $this->delete('/cont/datele-mele', ['current_password' => 'o-parola-lunga', 'confirm' => '1']);
    expect(Subscription::query()->where('email', 'radu@example.ro')->exists())->toBeTrue();
});
