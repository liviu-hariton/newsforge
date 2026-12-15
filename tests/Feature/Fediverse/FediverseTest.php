<?php

declare(strict_types=1);

use App\Modules\Content\Actions\UnpublishArticle;
use App\Modules\Fediverse\Actions\SwitchFediverse;
use App\Modules\Fediverse\Models\FediverseActivity;
use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Support\HttpSignature;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use Illuminate\Testing\TestResponse;

/** Another server: it publishes two accounts with their keys, and keeps what is posted to it. */
final class FakeFediverseServer implements PublicWeb
{
    /** @var array<string, array{private: string, public: string}> */
    public array $keys = [];

    /** @var list<array{url: string, body: string, headers: array<string, string>}> */
    public array $posts = [];

    public function key(string $actor): string
    {
        if (! isset($this->keys[$actor])) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            assert($key !== false);
            openssl_pkey_export($key, $private);
            $details = openssl_pkey_get_details($key);
            assert(is_array($details) && is_string($private));
            $this->keys[$actor] = ['private' => $private, 'public' => (string) $details['key']];
        }

        return $this->keys[$actor]['private'];
    }

    public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): WebResponse
    {
        if (! isset($this->keys[$url])) {
            return new WebResponse($url, 404, []);
        }

        return new WebResponse($url, 200, ['content-type' => 'application/activity+json'], (string) json_encode([
            'id' => $url,
            'type' => 'Person',
            'inbox' => $url.'/inbox',
            'endpoints' => ['sharedInbox' => 'https://social.example/inbox'],
            'publicKey' => ['id' => $url.'#main-key', 'owner' => $url, 'publicKeyPem' => $this->keys[$url]['public']],
        ]));
    }

    public function download(string $url, int $maxBytes): ?WebResponse
    {
        return null;
    }

    public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): WebResponse
    {
        $this->posts[] = ['url' => $url, 'body' => $body, 'headers' => $headers];

        return new WebResponse($url, 202, []);
    }

    public function delete(string $url, array $headers = [], int $timeout = 10): ?WebResponse
    {
        return null;
    }

    public function allows(string $url): bool
    {
        return true;
    }
}

/** @param array<string, mixed> $activity */
function postToInbox(array $activity, string $actor, ?string $signWith = null, string $path = '/activitypub/actors/news/inbox'): TestResponse
{
    $server = resolve(PublicWeb::class);
    assert($server instanceof FakeFediverseServer);
    $body = (string) json_encode($activity);
    $headers = HttpSignature::sign('post', 'https://newsforge.test'.$path, $body, $actor.'#main-key', $signWith ?? $server->key($actor));

    return test()->call('POST', 'https://newsforge.test'.$path, [], [], [], [
        'CONTENT_TYPE' => 'application/activity+json',
        'HTTP_DATE' => $headers['Date'],
        'HTTP_DIGEST' => $headers['Digest'],
        'HTTP_SIGNATURE' => $headers['Signature'],
    ], $body);
}

beforeEach(function (): void {
    $this->server = new FakeFediverseServer;
    app()->instance(PublicWeb::class, $this->server);
});

it('answers nothing while switched off, then finds the edition account and shows its key', function (): void {
    $this->get('/.well-known/webfinger?resource=acct:news@newsforge.test')->assertNotFound();
    $this->get('/activitypub/actors/news', ['Accept' => 'application/activity+json'])->assertNotFound();

    resolve(SwitchFediverse::class)->handle(true);

    $this->get('/.well-known/webfinger?resource=acct:news@newsforge.test')->assertOk()
        ->assertHeader('Content-Type', 'application/jrd+json')
        ->assertJsonPath('subject', 'acct:news@newsforge.test')
        ->assertJsonPath('links.0.href', 'https://newsforge.test/activitypub/actors/news');
    $this->get('/.well-known/webfinger?resource=acct:news@elsewhere.example')->assertNotFound();
    $this->get('/.well-known/webfinger?resource=acct:nobody@newsforge.test')->assertNotFound();

    $this->get('/activitypub/actors/news', ['Accept' => 'application/activity+json'])->assertOk()
        ->assertHeader('Content-Type', 'application/activity+json; charset=utf-8')
        ->assertJsonPath('type', 'Organization')
        ->assertJsonPath('inbox', 'https://newsforge.test/activitypub/actors/news/inbox')
        ->assertJsonPath('endpoints.sharedInbox', 'https://newsforge.test/activitypub/inbox')
        ->assertJsonPath('publicKey.id', 'https://newsforge.test/activitypub/actors/news#main-key');
    expect($this->get('/activitypub/actors/news', ['Accept' => 'application/activity+json'])->json('publicKey.publicKeyPem'))->toStartWith('-----BEGIN PUBLIC KEY-----');
    $this->get('/activitypub/actors/news', ['Accept' => 'text/html'])->assertRedirect('https://newsforge.test');
});

it('accepts a signed follow once, refuses a forged one, and forgets an unfollow', function (): void {
    resolve(SwitchFediverse::class)->handle(true);
    $ana = 'https://social.example/users/ana';
    $follow = ['@context' => 'https://www.w3.org/ns/activitystreams', 'id' => $ana.'#follows/1', 'type' => 'Follow', 'actor' => $ana, 'object' => 'https://newsforge.test/activitypub/actors/news'];

    // Signed with somebody else's key: refused, nothing kept.
    $this->server->key($ana);
    postToInbox($follow, $ana, $this->server->key('https://social.example/users/mallory'))->assertStatus(401);
    expect(FediverseActivity::query()->count())->toBe(0);

    postToInbox($follow, $ana)->assertStatus(202);
    postToInbox($follow, $ana)->assertStatus(202);

    expect(FediverseFollower::query()->where('locale', 'ro')->pluck('actor')->all())->toBe([$ana])
        ->and(FediverseActivity::query()->count())->toBe(1)
        ->and($this->server->posts)->toHaveCount(1)
        ->and($this->server->posts[0]['url'])->toBe($ana.'/inbox')
        ->and(json_decode($this->server->posts[0]['body'], true))->toMatchArray(['type' => 'Accept', 'actor' => 'https://newsforge.test/activitypub/actors/news'])
        ->and($this->server->posts[0]['headers']['Signature'])->toContain('keyId="https://newsforge.test/activitypub/actors/news#main-key"');
    $this->get('/activitypub/actors/news/followers', ['Accept' => 'application/activity+json'])->assertJsonPath('totalItems', 1)->assertJsonMissingPath('orderedItems');

    postToInbox(['id' => $ana.'#undo/1', 'type' => 'Undo', 'actor' => $ana, 'object' => $follow], $ana, null, '/activitypub/inbox')->assertStatus(202);
    expect(FediverseFollower::query()->count())->toBe(0);
});

it('posts a new story once per server with its teaser only, and deletes it when unpublished', function (): void {
    resolve(SwitchFediverse::class)->handle(true);
    $before = publishedArticle(['headline' => 'Publicat înainte de urmăritori']);

    foreach (['ana', 'radu'] as $name) {
        $actor = 'https://social.example/users/'.$name;
        postToInbox(['id' => $actor.'#follows/1', 'type' => 'Follow', 'actor' => $actor, 'object' => 'https://newsforge.test/activitypub/actors/news'], $actor)->assertStatus(202);
    }

    $this->server->posts = [];
    $story = publishedArticle(['headline' => 'Ancheta digurilor', 'standfirst' => 'Cine a semnat recepția.', 'is_premium' => true, 'body' => paragraphs('Textul pentru membri.')]);

    expect($this->server->posts)->toHaveCount(1)
        ->and($this->server->posts[0]['url'])->toBe('https://social.example/inbox');
    $create = json_decode($this->server->posts[0]['body'], true);
    expect($create['type'])->toBe('Create')
        ->and($create['object']['content'])->toContain('Ancheta digurilor')->toContain('Cine a semnat recepția.')->not->toContain('Textul pentru membri')
        ->and($create['object']['url'])->toBe('https://newsforge.test/'.$story->slug);

    $this->get('/activitypub/actors/news/outbox', ['Accept' => 'application/activity+json'])->assertJsonPath('totalItems', 2)->assertJsonPath('orderedItems.0.object.id', 'https://newsforge.test/activitypub/notes/'.$story->id);
    $this->get('/activitypub/notes/'.$story->id, ['Accept' => 'application/activity+json'])->assertOk()->assertJsonPath('type', 'Note');
    $this->get('/activitypub/notes/'.$story->id)->assertRedirect('https://newsforge.test/'.$story->slug);

    $this->server->posts = [];
    resolve(UnpublishArticle::class)->handle($story->refresh(), adminUser()->id);

    expect($this->server->posts)->toHaveCount(1)
        ->and(json_decode($this->server->posts[0]['body'], true))->toMatchArray(['type' => 'Delete', 'object' => ['id' => 'https://newsforge.test/activitypub/notes/'.$story->id, 'type' => 'Tombstone']]);
    $this->get('/activitypub/notes/'.$story->id, ['Accept' => 'application/activity+json'])->assertStatus(410);
    $this->get('/activitypub/actors/news/outbox', ['Accept' => 'application/activity+json'])->assertJsonPath('totalItems', 1)->assertJsonPath('orderedItems.0.object.id', 'https://newsforge.test/activitypub/notes/'.$before->id);
});

it('lets settings managers switch it on and see each edition account', function (): void {
    enableEditions('ro', 'en');
    $this->actingAs(adminUser());

    $this->get(route('admin.settings.fediverse.edit'))->assertOk()->assertSee('@news@newsforge.test')->assertSee('@news_en@newsforge.test');
    $this->put(route('admin.settings.fediverse.update'), ['enabled' => '1'])->assertRedirect(route('admin.settings.fediverse.edit'));
    $this->get('/.well-known/webfinger?resource=acct:news_en@newsforge.test')->assertOk()->assertJsonPath('links.0.href', 'https://newsforge.test/activitypub/actors/news_en');
});
