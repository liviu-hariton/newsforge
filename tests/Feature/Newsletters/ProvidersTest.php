<?php

declare(strict_types=1);

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Esp\BrevoEsp;
use App\Modules\Newsletters\Esp\MailgunEsp;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/*
| E-mail providers: the newsroom's default sends; Brevo and Mailgun report
| hard bounces and complaints, which stop the address on every list.
*/
function switchOn(string $driver, array $credentials): void
{
    Integration::query()->create(['family' => DriverFamily::Mail, 'driver' => $driver, 'is_enabled' => true, 'is_default' => true, 'credentials' => $credentials]);
}

it('sends through Mailgun when it is the default, with the one-click headers', function (): void {
    Http::fake(['api.eu.mailgun.net/*' => Http::response(['id' => '<abc@mg>'])]);
    switchOn('mailgun', ['domain' => 'mg.gazeta.ro', 'api_key' => 'key-1', 'sender_email' => 'newsletter@gazeta.ro', 'eu' => true]);

    $esp = resolve(EmailServiceProvider::class);
    $result = $esp->send([new OutgoingEmail('ana@example.ro', 'Subiect', '<p>Salut</p>', 'Salut', 'Gazeta', ['List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'], 'issue-1-sub-2')])[0];

    expect($esp)->toBeInstanceOf(MailgunEsp::class)->and($result->sent)->toBeTrue()->and($result->providerId)->toBe('<abc@mg>');
    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://api.eu.mailgun.net/v3/mg.gazeta.ro/messages'
        && $request['h:List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click' && $request['from'] === 'Gazeta <newsletter@gazeta.ro>');
});

it('stops an address on every list after a signed Mailgun complaint, and ignores unsigned ones', function (): void {
    switchOn('mailgun', ['domain' => 'mg.gazeta.ro', 'api_key' => 'key-1', 'sender_email' => 'n@gazeta.ro', 'webhook_signing_key' => 'semnatura']);
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Delta', 'kind' => 'manual']);
    $other = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Opinii', 'kind' => 'manual']);
    foreach ([$list, $other] as $l) {
        Subscription::query()->create(['list_id' => $l->id, 'email' => 'ana@example.ro', 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now()]);
    }

    $event = ['event-data' => ['event' => 'complained', 'recipient' => 'Ana@Example.ro']];
    $this->postJson('/webhooks/mail/mailgun', [...$event, 'signature' => ['timestamp' => (string) time(), 'token' => 't', 'signature' => 'fals']])->assertOk();
    expect(Subscription::query()->where('status', SubscriptionStatus::Bounced)->count())->toBe(0);

    $timestamp = (string) time();
    $signed = ['timestamp' => $timestamp, 'token' => 'tok', 'signature' => hash_hmac('sha256', $timestamp.'tok', 'semnatura')];
    $this->postJson('/webhooks/mail/mailgun', [...$event, 'signature' => $signed])->assertOk();
    expect(Subscription::query()->where('status', SubscriptionStatus::Bounced)->count())->toBe(2);

    // The same signature again, now naming someone else, is refused.
    Subscription::query()->create(['list_id' => $list->id, 'email' => 'radu@example.ro', 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now()]);
    $this->postJson('/webhooks/mail/mailgun', ['event-data' => ['event' => 'complained', 'recipient' => 'radu@example.ro'], 'signature' => $signed])->assertOk();
    expect(Subscription::query()->where('email', 'radu@example.ro')->value('status'))->toBe(SubscriptionStatus::Confirmed);
});

it('takes Brevo hard bounces with the secret in the address, and lets soft bounces be', function (): void {
    switchOn('brevo', ['api_key' => 'xkeysib', 'sender_email' => 'n@gazeta.ro', 'webhook_token' => 'un-cod-lung']);
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Delta', 'kind' => 'manual']);
    foreach (['ana@example.ro', 'radu@example.ro'] as $email) {
        Subscription::query()->create(['list_id' => $list->id, 'email' => $email, 'status' => SubscriptionStatus::Confirmed, 'source' => 'form', 'consented_at' => now()]);
    }

    $this->postJson('/webhooks/mail/brevo?token=gresit', ['event' => 'hard_bounce', 'email' => 'ana@example.ro'])->assertOk();
    $this->postJson('/webhooks/mail/brevo?token=un-cod-lung', ['event' => 'soft_bounce', 'email' => 'radu@example.ro'])->assertOk();
    expect(Subscription::query()->where('status', SubscriptionStatus::Bounced)->count())->toBe(0);

    $this->postJson('/webhooks/mail/brevo?token=un-cod-lung', ['event' => 'hard_bounce', 'email' => 'ana@example.ro'])->assertOk();
    expect(DB::table('webhook_calls')->pluck('query')->implode(' '))->not->toContain('un-cod-lung');
    expect(Subscription::query()->where('email', 'ana@example.ro')->value('status'))->toBe(SubscriptionStatus::Bounced)
        ->and(resolve(EmailServiceProvider::class))->toBeInstanceOf(BrevoEsp::class);
});
