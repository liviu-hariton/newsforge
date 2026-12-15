<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\UnpublishArticle;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Platform\Models\Integration;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Drivers\BlueskyNetwork;
use App\Modules\Social\Drivers\FacebookPageNetwork;
use App\Modules\Social\Drivers\FakeNetwork;
use App\Modules\Social\Drivers\Fields;
use App\Modules\Social\Drivers\MastodonNetwork;
use App\Modules\Social\Drivers\XNetwork;
use App\Modules\Social\Models\SocialPost;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    FakeNetwork::$posted = [];
    FakeNetwork::$deleted = [];
    FakeNetwork::$refuse = null;
    FakeNetwork::$url = null;
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Social, FakeNetwork::KEY, 'Fake network', FakeNetwork::class, Fields::with([])));
});

function socialAccount(bool $auto, string $editions = ''): void
{
    Integration::query()->create(['family' => DriverFamily::Social, 'driver' => FakeNetwork::KEY, 'is_enabled' => true, 'credentials' => ['auto' => $auto, 'editions' => $editions]]);
}

it('posts a new story once by itself and takes it down when the story is unpublished', function (): void {
    socialAccount(auto: true);
    $story = publishedArticle(['headline' => 'Digul de la Mila 23 a cedat', 'standfirst' => 'Pompierii au evacuat 40 de case.']);

    expect(FakeNetwork::$posted)->toHaveCount(1)
        ->and(FakeNetwork::$posted[0]->text)->toBe('Digul de la Mila 23 a cedat')
        ->and(FakeNetwork::$posted[0]->url)->toBe('https://newsforge.test/'.$story->slug)
        ->and(SocialPost::query()->sole()->status)->toBe(SocialPost::POSTED);

    resolve(UnpublishArticle::class)->handle($story->refresh(), adminUser()->id);

    expect(FakeNetwork::$deleted)->toBe(['fake-1'])
        ->and(SocialPost::query()->sole()->status)->toBe(SocialPost::REMOVED);
});

it('leaves other editions and manual accounts to Post now, which keeps the reason when the network refuses', function (): void {
    socialAccount(auto: false);
    $story = publishedArticle();
    expect(FakeNetwork::$posted)->toBe([]);

    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->get(route('admin.content.articles.edit', $story))->assertOk()->assertSee(__('social.panel.post_now'));

    FakeNetwork::$refuse = 'Rate limited';
    $this->post(route('admin.social.post', $story->id), ['network' => FakeNetwork::KEY, 'social_text' => ''])->assertRedirect();
    expect(SocialPost::query()->sole())->status->toBe(SocialPost::FAILED)->error->toBe('Rate limited');
    $this->get(route('admin.content.articles.edit', $story))->assertSee('Rate limited')->assertSee(__('social.panel.try_again'));

    $this->post(route('admin.social.post', $story->id), ['network' => FakeNetwork::KEY, 'social_text' => 'Ce s-a întâmplat la Mila 23'])->assertRedirect();
    $this->post(route('admin.social.post', $story->id), ['network' => FakeNetwork::KEY, 'social_text' => 'A doua oară'])->assertSessionHas('status', __('social.panel.already'));

    expect(FakeNetwork::$posted)->toHaveCount(1)
        ->and(FakeNetwork::$posted[0]->text)->toBe('Ce s-a întâmplat la Mila 23')
        ->and(SocialPost::query()->sole()->user_id)->toBe($editor->id);

    $this->actingAs(adminUser(SystemRole::Reporter))->post(route('admin.social.post', $story->id), ['network' => FakeNetwork::KEY])->assertForbidden();
});

it('keeps only an https link from the network’s answer', function (): void {
    socialAccount(auto: true);
    FakeNetwork::$url = 'javascript:alert(1)';
    publishedArticle();

    expect(SocialPost::query()->sole())->status->toBe(SocialPost::POSTED)->remote_url->toBeNull();
});

it('only posts automatically for the account’s editions', function (): void {
    enableEditions('ro', 'en');
    socialAccount(auto: true, editions: 'en');

    publishedArticle(['headline' => 'Doar în română']);
    expect(FakeNetwork::$posted)->toBe([]);
});

/** A PublicWeb that lets every address through (the test servers do not resolve) and sends with the HTTP client. */
function openWeb(): PublicWeb
{
    return new class implements PublicWeb
    {
        public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): WebResponse
        {
            $response = Http::withHeaders($headers)->get($url);

            return new WebResponse($url, $response->status(), [], $response->body());
        }

        public function download(string $url, int $maxBytes): ?WebResponse
        {
            return null;
        }

        public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): WebResponse
        {
            $response = Http::withHeaders($headers)->withBody($body, $headers['Content-Type'] ?? 'application/json')->post($url);

            return new WebResponse($url, $response->status(), [], $response->body());
        }

        public function delete(string $url, array $headers = [], int $timeout = 10): WebResponse
        {
            $response = Http::withHeaders($headers)->delete($url);

            return new WebResponse($url, $response->status(), [], $response->body());
        }

        public function allows(string $url): bool
        {
            return true;
        }
    };
}

it('speaks each network’s API', function (): void {
    Http::fake([
        'mastodon.example/api/v1/statuses' => Http::response(['id' => '111', 'url' => 'https://mastodon.example/@news/111']),
        'bsky.social/xrpc/com.atproto.server.createSession' => Http::response(['accessJwt' => 'jwt', 'did' => 'did:plc:abc']),
        'bsky.social/xrpc/com.atproto.repo.createRecord' => Http::response(['uri' => 'at://did:plc:abc/app.bsky.feed.post/3kx', 'cid' => 'c']),
        'graph.facebook.com/*' => Http::response(['id' => '123_456']),
        'api.x.com/2/tweets' => Http::response(['data' => ['id' => '1800']]),
    ]);
    $message = new SocialMessage(str_repeat('Apele Dunării au crescut ', 20), 'https://newsforge.test/apele', 'Apele Dunării au crescut', 'Evacuare la Mila 23.', 'ro');

    $mastodon = new MastodonNetwork(new DriverConfig('test', ['server' => 'https://mastodon.example/', 'access_token' => 't']), openWeb())->post($message);
    $bluesky = new BlueskyNetwork(new DriverConfig('test', ['handle' => '@news.bsky.social', 'app_password' => 'p']), openWeb())->post($message);
    $facebook = new FacebookPageNetwork(new DriverConfig('test', ['page_id' => '123', 'page_token' => 'pt']))->post($message);
    $x = new XNetwork(new DriverConfig('test', ['api_key' => 'k', 'api_secret' => 's', 'access_token' => 't', 'access_secret' => 'ts']))->post($message);

    expect($mastodon->url)->toBe('https://mastodon.example/@news/111')
        ->and($bluesky)->id->toBe('3kx')->url->toBe('https://bsky.app/profile/did:plc:abc/post/3kx')
        ->and($facebook->id)->toBe('123_456')
        ->and($x->url)->toBe('https://x.com/i/status/1800');

    $requests = [];

    foreach (Http::recorded() as [$request]) {
        $requests[parse_url($request->url(), PHP_URL_PATH)] = $request;
    }

    $status = $requests['/api/v1/statuses'];
    expect($status['visibility'])->toBe('public')
        ->and($status['status'])->toEndWith("\n\nhttps://newsforge.test/apele")
        ->and($status->hasHeader('Idempotency-Key'))->toBeTrue();

    expect($requests['/xrpc/com.atproto.server.createSession']['identifier'])->toBe('news.bsky.social');
    $record = $requests['/xrpc/com.atproto.repo.createRecord'];
    expect($record['repo'])->toBe('did:plc:abc')
        ->and(mb_strlen($record['record']['text']))->toBeLessThanOrEqual(BlueskyNetwork::LIMIT)
        ->and($record['record']['text'])->toEndWith('…')
        ->and($record['record']['embed']['external'])->toBe(['uri' => 'https://newsforge.test/apele', 'title' => 'Apele Dunării au crescut', 'description' => 'Evacuare la Mila 23.']);

    expect($requests['/123/feed']['link'])->toBe('https://newsforge.test/apele')
        ->and($requests['/123/feed']->header('Authorization')[0])->toBe('Bearer pt')
        ->and($requests['/123/feed']->url())->not->toContain('pt');

    $tweet = $requests['/2/tweets'];
    expect($tweet->header('Authorization')[0])->toStartWith('OAuth oauth_consumer_key="k"')->toContain('oauth_signature="')
        ->and($tweet['text'])->toEndWith(' https://newsforge.test/apele')
        ->and(mb_strlen($tweet['text']) - mb_strlen('https://newsforge.test/apele') + 23)->toBeLessThanOrEqual(XNetwork::LIMIT);
});
