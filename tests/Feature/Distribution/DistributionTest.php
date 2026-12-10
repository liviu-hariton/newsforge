<?php

declare(strict_types=1);

use App\Modules\Distribution\Actions\SendIndexNow;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Settings\DistributionSettings;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

it('marks stories up with NewsArticle, the newsroom and breadcrumbs, with real values only', function (): void {
    $author = newAuthor('Ioana Marin');
    $delta = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    $article = publishedArticle(['author_ids' => [$author->id], 'category_id' => $delta->id, 'genre' => 'opinion', 'tags' => ['Mila 23']]);

    $html = (string) $this->get('/'.$article->slug)->getContent();
    preg_match_all('~<script type="application/ld\+json">(.+?)</script>~s', $html, $m);
    $graphs = array_map(static fn (string $json): mixed => json_decode($json, true), $m[1]);
    $types = array_column($graphs, '@type');

    expect($types)->toBe(['OpinionNewsArticle', 'NewsMediaOrganization', 'BreadcrumbList'])
        ->and($graphs[0]['author'][0])->toBe(['@type' => 'Person', 'name' => 'Ioana Marin', 'url' => url('/autor/ioana-marin')])
        ->and($graphs[0]['articleSection'])->toBe('Delta')
        ->and($graphs[0]['keywords'])->toBe('Mila 23')
        ->and($graphs[0])->not->toHaveKey('image')
        ->and($graphs[0])->not->toHaveKey('isAccessibleForFree')
        ->and($graphs[2]['itemListElement'][0]['item'])->toBe(url('/delta'));
});

it('marks a premium story with isAccessibleForFree and the gated part, never cloaking', function (): void {
    $article = publishedArticle(['is_premium' => true]);
    $html = (string) $this->get('/'.$article->slug)->getContent();

    expect($html)->toContain('"isAccessibleForFree":false')->toContain('"cssSelector":".nf-article__body"');
});

it('generates robots.txt with the AI crawler policy and Content-Signal', function (): void {
    $robots = (string) $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

    expect($robots)->toContain("User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=no")
        ->toContain('Disallow: /admin')
        ->toContain("User-agent: GPTBot\nUser-agent: ClaudeBot")
        ->toContain('Sitemap: '.url('sitemap.xml'));
    expect(preg_match('~User-agent: Bytespider\nDisallow: /\n~', $robots))->toBe(1);
});

it('reserves text and data mining in tdmrep.json, a header and a meta tag, unless training is allowed', function (): void {
    publishedArticle(['slug' => 'o-stire']);

    $this->getJson('/.well-known/tdmrep.json')->assertOk()->assertExactJson([['location' => '/', 'tdm-reservation' => 1]]);
    $this->get('/o-stire')->assertHeader('tdm-reservation', '1')->assertSee('<meta name="tdm-reservation" content="1">', false);

    resolve(DistributionSettings::class)->fill(['training_bots' => true])->save();
    $this->getJson('/.well-known/tdmrep.json')->assertExactJson([['location' => '/', 'tdm-reservation' => 0]]);
});

it('lists live stories in the sitemaps and the last 48 hours in the news sitemap', function (): void {
    $old = publishedArticle(['headline' => 'Știre veche', 'slug' => 'stire-veche']);
    $this->travel(3)->days();
    publishedArticle(['headline' => 'Știre de azi', 'slug' => 'stire-de-azi']);

    $this->get('/sitemap.xml')->assertOk()->assertSee(url('sitemaps/articles-ro-1.xml'), false)->assertSee(url('sitemaps/sections-ro-1.xml'), false);
    $this->get('/sitemaps/articles-ro-1.xml')->assertOk()->assertSee(url('/stire-veche'), false)->assertSee(url('/stire-de-azi'), false);
    $this->get('/sitemaps/news.xml')->assertOk()->assertSee('<news:title>Știre de azi</news:title>', false)->assertDontSee(url('/stire-veche'), false);
    $this->get('/sitemaps/articles-ro-9.xml')->assertNotFound();
    expect($old->id)->toBeInt();
});

it('serves RSS for the edition and for sections, with standfirsts only', function (): void {
    $delta = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    publishedArticle(['headline' => 'Știre din Deltă', 'slug' => 'stire-delta', 'category_id' => $delta->id, 'body' => paragraphs('Textul nu apare în flux.')]);

    $this->get('/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->assertSee('<title>Știre din Deltă</title>', false)->assertDontSee('Textul nu apare în flux.');
    $this->get('/delta/feed')->assertOk()->assertSee('<link>'.url('/stire-delta').'</link>', false);
});

it('serves a Markdown version through the access policy, with the HTML page as canonical', function (): void {
    $article = publishedArticle(['slug' => 'versiune-md', 'is_premium' => true, 'body' => paragraphs('Unu.', 'Doi.', 'Trei.', 'Patru ascuns.')]);

    $this->get('/versiune-md.md')->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertHeader('Link', '<'.url('/versiune-md').'>; rel="canonical"')
        ->assertSee('# Apele Dunării au crescut cu 40 cm într-o noapte')
        ->assertSee('Trei.')
        ->assertDontSee('Patru ascuns.');
    $this->get('/versiune-md', ['Accept' => 'text/markdown'])->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
    expect($article->id)->toBeInt();
});

it('queues changed and removed stories for IndexNow and sends them only in production', function (): void {
    $article = publishedArticle(['slug' => 'pentru-indexnow']);
    $this->actingAs(adminUser())->post(route('admin.content.articles.unpublish', $article));

    expect(DB::table('indexnow_pending')->pluck('url')->all())->toBe([url('/pentru-indexnow')]);

    Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
    app()->detectEnvironment(static fn (): string => 'production');
    expect(resolve(SendIndexNow::class)->handle())->toBe(1);
    Http::assertSent(static fn ($request): bool => $request['urlList'] === [url('/pentru-indexnow')]);
    expect(DB::table('indexnow_pending')->count())->toBe(0);

    $key = resolve(DistributionSettings::class)->indexnow_key;
    $this->get('/'.$key.'.txt')->assertOk()->assertSeeText((string) $key);
});

it('describes the newsroom in llms.txt', function (): void {
    resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);

    $this->get('/llms.txt')->assertOk()->assertSee('# Newsforge')->assertSee('- [Delta]('.url('/delta').')', false);
});

it('lets the newsroom allow training crawlers from Settings → SEO and AI', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.seo.edit'))->assertOk()->assertSee('GPTBot');
    $this->actingAs(adminUser())->put(route('admin.settings.seo.update'), ['search_bots' => '1', 'training_bots' => '1', 'indexnow' => '1'])->assertRedirect(route('admin.settings.seo.edit'));

    expect(resolve(DistributionSettings::class)->training_bots)->toBeTrue()->and(resolve(DistributionSettings::class)->preferred_sources)->toBeFalse();
    expect((string) $this->get('/robots.txt')->getContent())->toContain('ai-train=yes');
});

it('keeps the demo install out of every search index', function (): void {
    config(['newsforge.demo.install' => true]);

    $this->get('/robots.txt')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee("User-agent: *\nDisallow: /", false)
        ->assertDontSee('Allow: /', false);
});

it('points each edition’s site search markup at that edition’s search page', function (): void {
    $editions = resolve(EditionSettings::class);
    $editions->default_locale = 'en';
    $editions->locales = ['en', 'ro'];
    $editions->save();

    $schema = resolve(StructuredData::class);
    $template = static fn (string $locale): ?string => collect($schema->home($locale))->firstWhere('@type', 'WebSite')['potentialAction']['target']['urlTemplate'] ?? null;

    expect($template('en'))->toBe(url('/search').'?q={search_term_string}')
        ->and($template('ro'))->toBe(url('/ro/cautare').'?q={search_term_string}');
});
