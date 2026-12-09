<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Webhooks\SendWebhook;
use App\Modules\Api\Webhooks\Signature;
use App\Modules\Content\Actions\AddArticleUpdate;
use App\Modules\Content\Actions\UnpublishArticle;
use App\Modules\Content\Data\UpdateKind;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Storage\PublicAddress;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

function endpoint(array $data = []): WebhookEndpoint
{
    return WebhookEndpoint::query()->create($data + [
        'url' => 'https://parteneri.example.ro/newsforge',
        'events' => ['article.published', 'article.corrected', 'article.unpublished'],
        'secret' => 'whsec_test-secret',
        'is_active' => true,
    ]);
}

beforeEach(function (): void {
    // Every host is public here, except the one a test makes private; the fakes answer instead of the network.
    app()->instance(PublicAddress::class, new PublicAddress(static fn (string $host): array => $host === 'intern.example.ro' ? ['10.0.0.8'] : ['93.184.216.34']));
    Http::preventStrayRequests();
});

it('tells the endpoints that listen, once the story is out, with ids and public facts only', function (): void {
    Queue::fake();
    $listening = endpoint();
    endpoint(['url' => 'https://altul.example.ro/hook', 'events' => ['article.unpublished']]);
    endpoint(['url' => 'https://oprit.example.ro/hook', 'is_active' => false]);

    $story = publishedArticle(['headline' => 'Ancheta: contractele primăriei', 'is_premium' => true]);

    $delivery = WebhookDelivery::query()->sole();
    expect($delivery->webhook_endpoint_id)->toBe($listening->id)
        ->and($delivery->event)->toBe('article.published')
        ->and($delivery->payload['data'])->toMatchArray(['id' => $story->id, 'locale' => 'ro', 'headline' => 'Ancheta: contractele primăriei', 'url' => url('/ancheta-contractele-primariei')])
        ->and(json_encode($delivery->payload))->not->toContain('Primul paragraf');
    Queue::assertPushed(SendWebhook::class, 1);

    // A correction, then the story taken down: the second endpoint hears only that.
    resolve(AddArticleUpdate::class)->handle($story, UpdateKind::Correction, 'Suma corectă este 2 milioane.');
    resolve(UnpublishArticle::class)->handle($story);

    expect(WebhookDelivery::query()->orderBy('id')->pluck('event')->all())->toBe(['article.published', 'article.corrected', 'article.unpublished', 'article.unpublished'])
        ->and(WebhookDelivery::query()->where('event', 'article.unpublished')->first()?->payload['data'])->toMatchArray(['id' => $story->id, 'url' => null, 'headline' => null]);
});

it('signs each delivery, so the receiver can tell it is genuine', function (): void {
    Http::fake(['parteneri.example.ro/*' => Http::response('ok', 200)]);
    $hook = endpoint();

    publishedArticle();

    $delivery = WebhookDelivery::query()->sole();
    expect($delivery->status)->toBe('delivered')->and($delivery->attempts)->toBe(1)->and($delivery->response_status)->toBe(200)
        ->and($hook->refresh()->last_success_at)->not->toBeNull();

    Http::assertSent(function (Request $request) use ($delivery): bool {
        $signature = $request->header('Newsforge-Signature')[0] ?? '';

        return $request->url() === 'https://parteneri.example.ro/newsforge'
            && $request->header('Newsforge-Event')[0] === 'article.published'
            && $request->header('Newsforge-Delivery')[0] === $delivery->uuid
            && Signature::verify('whsec_test-secret', $signature, $request->body(), now()->getTimestamp())
            && ! Signature::verify('whsec_alt-secret', $signature, $request->body(), now()->getTimestamp())
            && ! Signature::verify('whsec_test-secret', $signature, $request->body().' ', now()->getTimestamp())
            && ! Signature::verify('whsec_test-secret', $signature, $request->body(), now()->addMinutes(10)->getTimestamp());
    });
});

it('tries again when the receiver fails, and switches a failing endpoint off', function (): void {
    Http::fake(['parteneri.example.ro/*' => Http::response('nu', 500)]);
    Queue::fake();
    $hook = endpoint(['failures' => WebhookEndpoint::MAX_FAILURES - 1]);

    publishedArticle();
    $delivery = WebhookDelivery::query()->sole();

    new SendWebhook($delivery->id)->handle(resolve(PublicWeb::class));
    expect($delivery->refresh()->status)->toBe('pending')->and($delivery->attempts)->toBe(1)->and($delivery->error)->toBe('http_status')
        ->and($delivery->next_attempt_at?->greaterThan(now()))->toBeTrue();
    Queue::assertPushed(SendWebhook::class, static fn (SendWebhook $job): bool => $job->delay === 60);

    // The last attempt fails too: the delivery has failed, and with it one too many in a row.
    $delivery->update(['attempts' => count(SendWebhook::RETRIES)]);
    new SendWebhook($delivery->id)->handle(resolve(PublicWeb::class));
    expect($delivery->refresh()->status)->toBe('failed')
        ->and($hook->refresh()->is_active)->toBeFalse()
        ->and($hook->disabled_at)->not->toBeNull();
});

it('never posts to a private address, even if one slipped in', function (): void {
    Http::fake();
    endpoint(['url' => 'https://intern.example.ro/hook']);

    publishedArticle();

    expect(WebhookDelivery::query()->sole()->error)->toBe('unreachable');
    Http::assertNothingSent();
});

it('lets those allowed make keys and webhooks, shows a secret once, and revokes', function (): void {
    Queue::fake();
    $this->actingAs(adminUser(SystemRole::EditorInChief))->get('/admin/api')->assertForbidden();

    $owner = adminUser();
    $this->actingAs($owner)->get('/admin/api')->assertOk()->assertSee(__('api.admin.keys.none'))->assertSee(__('api.admin.webhooks.none'));
    $this->get('/admin/api/keys/create')->assertOk()->assertSee('articles:full_text', false);

    $this->post('/admin/api/keys', ['name' => 'Aplicația mobilă', 'expires' => '90', 'scopes' => ['articles:read', 'nimic:write']])->assertSessionHasErrors('scopes.1');
    $this->post('/admin/api/keys', ['name' => 'Aplicația mobilă', 'expires' => '90', 'scopes' => ['articles:read', 'tags:read']])->assertRedirect('/admin/api');
    $token = PersonalAccessToken::query()->sole();
    expect($token->abilities)->toBe(['articles:read', 'tags:read'])->and($token->tokenable_id)->toBe($owner->id)
        ->and($token->expires_at?->isSameDay(now()->addDays(90)))->toBeTrue();
    $plain = session('api_key')['plain'];
    expect($plain)->toStartWith($token->id.'|nfk_');
    $this->get('/admin/api')->assertSee('Aplicația mobilă');
    $this->getJson('/api/v1/tags', ['Authorization' => 'Bearer '.$plain])->assertOk();

    $this->delete('/admin/api/keys/'.$token->id)->assertRedirect('/admin/api');
    expect(PersonalAccessToken::query()->count())->toBe(0);
    $this->getJson('/api/v1/tags', ['Authorization' => 'Bearer '.$plain])->assertUnauthorized();

    // Webhooks: public https addresses only.
    $this->post('/admin/api/webhooks', ['url' => 'http://parteneri.example.ro/hook', 'events' => ['article.published'], 'is_active' => '1'])->assertSessionHasErrors('url');
    $this->post('/admin/api/webhooks', ['url' => 'https://intern.example.ro/hook', 'events' => ['article.published'], 'is_active' => '1'])->assertSessionHasErrors(['url' => __('api.admin.webhooks.not_public')]);
    $this->post('/admin/api/webhooks', ['url' => 'https://parteneri.example.ro/hook', 'events' => ['article.published', 'ping'], 'is_active' => '1'])->assertSessionHasErrors('events.1');

    $response = $this->post('/admin/api/webhooks', ['url' => 'https://parteneri.example.ro/hook', 'description' => 'Partener', 'events' => ['article.published'], 'is_active' => '1']);
    $hook = WebhookEndpoint::query()->sole();
    $response->assertRedirect('/admin/api/webhooks/'.$hook->id);
    expect(session('webhook_secret'))->toStartWith('whsec_')->toBe($hook->secret)
        ->and($hook->getRawOriginal('secret'))->not->toContain('whsec_');
    $this->get('/admin/api/webhooks/'.$hook->id)->assertOk()->assertSee($hook->secret);
    $this->get('/admin/api/webhooks/'.$hook->id)->assertOk()->assertDontSee($hook->secret);

    // A test, and a new secret.
    $this->post('/admin/api/webhooks/'.$hook->id.'/ping')->assertRedirect();
    expect(WebhookDelivery::query()->sole()->event)->toBe('ping');
    Queue::assertPushed(SendWebhook::class);
    $old = $hook->secret;
    $this->post('/admin/api/webhooks/'.$hook->id.'/secret')->assertRedirect();
    expect($hook->refresh()->secret)->not->toBe($old);

    // A failed delivery is sent again from its page.
    WebhookDelivery::query()->sole()->update(['status' => 'failed', 'attempts' => 6, 'error' => 'unreachable']);
    $this->get('/admin/api/webhooks/'.$hook->id)->assertSee(__('api.admin.webhooks.retry'));
    $this->post('/admin/api/webhooks/'.$hook->id.'/deliveries/'.WebhookDelivery::query()->sole()->id.'/retry')->assertRedirect();
    expect(WebhookDelivery::query()->sole()->status)->toBe('pending');

    $this->delete('/admin/api/webhooks/'.$hook->id)->assertRedirect('/admin/api');
    expect(WebhookEndpoint::query()->count())->toBe(0)->and(WebhookDelivery::query()->count())->toBe(0);
});

it('clears deliveries older than thirty days', function (): void {
    $hook = endpoint();
    $old = WebhookDelivery::query()->create(['webhook_endpoint_id' => $hook->id, 'uuid' => (string) Str::uuid(), 'event' => 'ping', 'payload' => [], 'status' => 'delivered']);
    $old->forceFill(['created_at' => now()->subDays(31)])->saveQuietly();
    WebhookDelivery::query()->create(['webhook_endpoint_id' => $hook->id, 'uuid' => (string) Str::uuid(), 'event' => 'ping', 'payload' => [], 'status' => 'delivered']);

    $this->artisan('api:prune-deliveries')->assertSuccessful();

    expect(WebhookDelivery::query()->count())->toBe(1);
});
