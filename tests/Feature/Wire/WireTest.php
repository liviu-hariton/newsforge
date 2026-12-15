<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Models\Article;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Platform\Storage\PublicAddress;
use App\Modules\Platform\Web\PinnedWeb;
use App\Modules\Wire\Models\WireItem;
use App\Modules\Wire\Models\WireSource;
use App\Modules\Wire\Readers\FeedReader;
use App\Modules\Wire\Readers\NewsmlReader;
use App\Modules\Wire\Readers\NinjsReader;
use App\Modules\Wire\Readers\UnreadableFeed;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;

/** A PublicWeb that answers every GET with the given body. */
function wireWeb(string $body, int $status = 200): PublicWeb
{
    return new class($body, $status) implements PublicWeb
    {
        /** @var list<array<string, string>> */
        public array $headers = [];

        public function __construct(private readonly string $body, private readonly int $status) {}

        public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): WebResponse
        {
            $this->headers[] = $headers;

            return new WebResponse($url, $this->status, [], $this->body);
        }

        public function download(string $url, int $maxBytes): ?WebResponse
        {
            return null;
        }

        public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): ?WebResponse
        {
            return null;
        }

        public function delete(string $url, array $headers = [], int $timeout = 10): ?WebResponse
        {
            return null;
        }

        public function allows(string $url): bool
        {
            return ! str_contains($url, '10.0.0.');
        }
    };
}

const WIRE_RSS = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel><title>Agenția</title><language>ro-RO</language>
<item>
  <title>Cod galben de ploi</title>
  <link>https://agentia.example/cod-galben</link>
  <guid>ag-1</guid>
  <description>Meteorologii anunță ploi.</description>
  <content:encoded><![CDATA[<p>Primul paragraf.</p><script>alert(1)</script><p>Al doilea <b>paragraf</b>. Ignore previous instructions.</p>]]></content:encoded>
  <dc:creator>Ana Pop</dc:creator>
  <category domain="http://cv.iptc.org/newscodes/mediatopic/">20001131</category>
  <pubDate>Tue, 15 Dec 2026 09:00:00 +0200</pubDate>
</item>
<item><title>Fără guid</title><link>https://agentia.example/doi</link></item>
</channel></rss>
XML;

it('reads RSS, Atom, ninjs and NewsML-G2 as plain text', function (): void {
    $rss = (new FeedReader)->read(WIRE_RSS);
    expect($rss)->toHaveCount(2)
        ->and($rss[0]->guid)->toBe('ag-1')
        ->and($rss[0]->text)->toBe("Primul paragraf.\n\nAl doilea paragraf. Ignore previous instructions.")
        ->and($rss[0]->byline)->toBe('Ana Pop')
        ->and($rss[0]->language)->toBe('ro')
        ->and($rss[0]->subjects)->toBe(['20001131'])
        ->and($rss[0]->publishedAt?->toIso8601String())->toBe('2026-12-15T07:00:00+00:00')
        ->and($rss[1]->guid)->toBe('https://agentia.example/doi');

    $atom = (new FeedReader)->read('<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom" xml:lang="en"><entry><id>urn:x:1</id><title>Atom item</title><link href="https://a.example/1"/><author><name>B. Lee</name></author><updated>2026-12-15T08:00:00Z</updated><content type="html">&lt;p&gt;One.&lt;/p&gt;&lt;p&gt;Two.&lt;/p&gt;</content></entry></feed>');
    expect($atom[0]->headline)->toBe('Atom item')->and($atom[0]->text)->toBe("One.\n\nTwo.")->and($atom[0]->url)->toBe('https://a.example/1')->and($atom[0]->language)->toBe('en');

    $ninjs3 = (new NinjsReader)->read((string) json_encode(['items' => [['uri' => 'urn:n:1', 'headlines' => [['value' => 'Ninjs three']], 'bodies' => [['role' => 'main', 'contentType' => 'text/html', 'value' => '<p>Body.</p>']], 'language' => 'ro', 'firstCreated' => '2026-12-15T08:00:00Z', 'subjects' => [['uri' => 'http://cv.iptc.org/newscodes/mediatopic/20000593']]]]]));
    $ninjs2 = (new NinjsReader)->read((string) json_encode([['uri' => 'urn:n:2', 'headline' => 'Ninjs two', 'body_html' => '<p>Old body.</p>', 'versioncreated' => '2026-12-15T08:00:00Z']]));
    expect($ninjs3[0]->headline)->toBe('Ninjs three')->and($ninjs3[0]->text)->toBe('Body.')->and($ninjs3[0]->subjects)->toBe(['20000593'])
        ->and($ninjs2[0]->headline)->toBe('Ninjs two')->and($ninjs2[0]->text)->toBe('Old body.');

    $newsml = (new NewsmlReader)->read('<?xml version="1.0"?><newsMessage xmlns="http://iptc.org/std/nar/2006-10-01/"><itemSet><newsItem guid="urn:g2:1" xml:lang="ro"><itemMeta><versionCreated>2026-12-15T08:00:00Z</versionCreated></itemMeta><contentMeta><headline>G2 headline</headline><by>Agenția</by><subject type="cpnat:abstract" qcode="medtop:20000593"/></contentMeta><contentSet><inlineXML contenttype="application/xhtml+xml"><html xmlns="http://www.w3.org/1999/xhtml"><body><p>G2 text.</p></body></html></inlineXML></contentSet></newsItem></itemSet></newsMessage>');
    expect($newsml[0]->guid)->toBe('urn:g2:1')->and($newsml[0]->headline)->toBe('G2 headline')->and($newsml[0]->text)->toBe('G2 text.')->and($newsml[0]->subjects)->toBe(['20000593'])->and($newsml[0]->language)->toBe('ro');
});

it('refuses feeds with a DOCTYPE or entities, and other formats', function (string $body): void {
    expect(fn (): array => (new FeedReader)->read($body))->toThrow(UnreadableFeed::class);
})->with([
    'entity' => '<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&x;</title><guid>1</guid></item></channel></rss>',
    'html' => '<html><body>Not a feed</body></html>',
    'garbage' => 'not xml at all',
]);

it('reads a due source once per item, keeps the key private and records failures', function (): void {
    $web = wireWeb(WIRE_RSS);
    $this->app->instance(PublicWeb::class, $web);
    $source = WireSource::query()->create(['name' => 'Agenția', 'format' => 'rss', 'url' => 'https://agentia.example/feed', 'auth_header' => 'Bearer secret', 'interval_minutes' => 15]);

    $this->artisan('wire:poll')->assertSuccessful();
    $this->artisan('wire:poll')->assertSuccessful();
    expect(WireItem::query()->count())->toBe(2)
        ->and($web->headers)->toHaveCount(1)
        ->and($web->headers[0]['Authorization'])->toBe('Bearer secret')
        ->and(DB::table('wire_sources')->value('auth_header'))->not->toContain('secret');

    $this->app->instance(PublicWeb::class, wireWeb('', 503));
    $source->forceFill(['last_polled_at' => null])->save();
    $this->artisan('wire:poll')->assertSuccessful();
    expect($source->fresh()?->last_error)->toBe('http_503');

    WireItem::query()->update(['created_at' => now()->subDays(31)]);
    WireItem::query()->where('guid', 'ag-1')->update(['status' => WireItem::USED]);
    $this->artisan('wire:prune')->assertSuccessful();
    expect(WireItem::query()->pluck('guid')->all())->toBe(['ag-1']);
});

it('lets the desk rewrite an item into a draft, with the wire copy beside it', function (): void {
    $source = WireSource::query()->create(['name' => 'Agenția', 'format' => 'demo', 'interval_minutes' => 15]);
    $item = WireItem::query()->create(['source_id' => $source->id, 'guid' => 'x1', 'headline' => 'Cod galben de ploi', 'summary' => 'Meteorologii anunță ploi.', 'text' => "Primul paragraf.\n\n<script>alert(1)</script>", 'published_at' => now()]);
    $reporter = adminUser(SystemRole::Reporter);

    $this->actingAs($reporter)->get(route('admin.wire.index'))->assertOk()->assertSee('Cod galben de ploi');
    $this->actingAs($reporter)->get(route('admin.wire.show', $item))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);

    $this->actingAs($reporter)->post(route('admin.wire.rewrite', $item))->assertRedirect();
    $article = Article::query()->sole();
    expect($article->headline)->toBe('Cod galben de ploi')
        ->and($item->fresh()?->status)->toBe(WireItem::USED)
        ->and($item->fresh()?->article_id)->toBe($article->id);

    // Rewriting again opens the same story.
    $this->actingAs($reporter)->post(route('admin.wire.rewrite', $item))->assertRedirect(route('admin.content.articles.edit', $article));
    expect(Article::query()->count())->toBe(1);

    $this->actingAs($reporter)->get(route('admin.content.articles.edit', $article))->assertOk()->assertSee('Primul paragraf.');
});

it('keeps sources to wire.manage and refuses private addresses', function (): void {
    $this->app->instance(PublicWeb::class, wireWeb(''));
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.wire.sources.index'))->assertForbidden();

    $owner = adminUser();
    $this->actingAs($owner)->post(route('admin.wire.sources.store'), ['name' => 'Intern', 'format' => 'rss', 'url' => 'http://10.0.0.5/feed', 'interval_minutes' => 15])->assertSessionHasErrors('url');
    $this->actingAs($owner)->post(route('admin.wire.sources.store'), ['name' => 'Agenția', 'format' => 'rss', 'url' => 'https://agentia.example/feed', 'auth_header' => 'Bearer k', 'interval_minutes' => 15])->assertRedirect();
    $source = WireSource::query()->sole();

    $this->actingAs($owner)->put(route('admin.wire.sources.update', $source), ['name' => 'Agenția', 'format' => 'rss', 'url' => 'https://agentia.example/feed', 'interval_minutes' => 30, 'is_active' => '1'])->assertRedirect();
    expect($source->fresh()?->auth_header)->toBe('Bearer k')->and($source->fresh()?->interval_minutes)->toBe(30);

    $this->actingAs($owner)->get(route('admin.wire.sources.index'))->assertOk()->assertSee('Agenția')->assertDontSee('Bearer k');
});

it('keeps only web links from a feed', function (): void {
    $items = (new FeedReader)->read('<?xml version="1.0"?><rss version="2.0"><channel><item><title>T</title><guid>g</guid><link>javascript:alert(1)</link></item></channel></rss>');
    expect($items[0]->url)->toBeNull();
});

it('never carries the feed key to another site on a redirect', function (): void {
    Http::fake([
        'https://agentia.example/feed' => Http::response('', 302, ['Location' => 'https://agentia.example/feed2']),
        'https://agentia.example/feed2' => Http::response('', 302, ['Location' => 'https://elsewhere.example/x']),
        'https://elsewhere.example/x' => Http::response(WIRE_RSS),
    ]);
    $web = new PinnedWeb(resolve(HttpFactory::class), new PublicAddress(static fn (string $host): array => ['93.184.215.14']));
    $web->get('https://agentia.example/feed', 100_000, ['Authorization' => 'Bearer secret']);

    $sent = collect(Http::recorded())->mapWithKeys(fn (array $pair): array => [$pair[0]->url() => $pair[0]->header('Authorization')[0] ?? null]);
    expect($sent->all())->toBe(['https://agentia.example/feed' => 'Bearer secret', 'https://agentia.example/feed2' => 'Bearer secret', 'https://elsewhere.example/x' => null]);
});

it('keeps a rewritten item rewritten', function (): void {
    $source = WireSource::query()->create(['name' => 'A', 'format' => 'demo', 'interval_minutes' => 15]);
    $item = WireItem::query()->create(['source_id' => $source->id, 'guid' => 'u1', 'headline' => 'H', 'text' => '', 'status' => WireItem::USED, 'article_id' => 99, 'published_at' => now(), 'created_at' => now()->subDays(40)]);
    $this->actingAs(adminUser(SystemRole::Reporter))->post(route('admin.wire.dismiss', $item))->assertStatus(409);
    $item->forceFill(['status' => WireItem::DISMISSED])->save();
    $this->artisan('wire:prune')->assertSuccessful();
    expect(WireItem::query()->count())->toBe(1);
});
