<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Website\Content\SiteCopy;
use App\Website\Content\WebsiteBuilder;
use App\Website\Http\WebsiteHome;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    config(['newsforge.website.enabled' => true]);
    Storage::fake('public');
    // The provider swaps the home front at boot when the website is on; the flag is set after boot here.
    resolve(SlugHandlers::class)->register(SlugHandlers::HOME, WebsiteHome::class);
});

it('builds newsforge.eu into an empty install, in English and Romanian', function (): void {
    $this->artisan('website:build')->assertSuccessful();
    app()->forgetScopedInstances();
    app()->forgetInstance(Editions::class);

    $stories = count(SiteCopy::stories());
    expect(Article::query()->where('locale', 'en')->count())->toBe($stories)
        ->and(Article::query()->where('locale', 'ro')->count())->toBe($stories)
        ->and(Page::query()->count())->toBe(count(SiteCopy::pages()))
        ->and(resolve(NewsroomSettings::class)->logo_dark_path)->toBe('newsroom/logo-dark.svg');

    $this->get('/')->assertOk()
        ->assertSee('newsroom/logo-dark.svg')
        ->assertSee('href="/docs"', false)
        ->assertSee('newsforge.eu now runs on Newsforge')
        ->assertSee('Open-source news publishing for one newsroom per install.')
        ->assertSee('<link rel="alternate" hreflang="ro" href="'.url('/ro').'">', false)
        ->assertSee('Try it on Gazeta Deltei')
        ->assertSee('href="https://demo.newsforge.eu"', false)
        ->assertSee('href="https://demo.newsforge.eu/admin/login"', false)
        ->assertSee(config('newsforge.demo.accounts.owner.email'))
        ->assertSee(config('newsforge.demo.accounts.reader.email'))
        ->assertSee(config('newsforge.demo.accounts.owner.password'));
    $this->get('/ro')->assertOk()->assertSee('Încearcă-l pe Gazeta Deltei')->assertSee('newsforge.eu rulează acum pe Newsforge')->assertSee('href="/ro/functionalitati"', false)
        ->assertSee('Software open-source de publicare știri, o redacție la fiecare instalare.')
        ->assertDontSee('Open-source news publishing for one newsroom per install.');
    $this->get('/features')->assertOk()->assertSee('Planning');
    $this->get('/ro/functionalitati')->assertOk()->assertSee('Planificarea');
    $this->get('/security')->assertOk()->assertSee('security@newsforge.eu');
    $this->get('/about')->assertOk()->assertSee('Liviu Hariton')->assertSee(config('newsforge.website.repository'));
    $this->get('/ro/contact')->assertOk()->assertSee('/ro/securitate', false);
});

it('builds only on the website, and only into an empty install', function (): void {
    config(['newsforge.website.enabled' => false]);
    $this->artisan('website:build')->assertFailed();

    config(['newsforge.website.enabled' => true]);
    publishedArticle();
    $this->artisan('website:build')->assertFailed();
    expect(Article::query()->count())->toBe(1);
});

it('turns the copy shorthand into an editor document with links', function (): void {
    $document = resolve(WebsiteBuilder::class)->document(['h:Title', 'ul:One|[Two](/docs/admin/stories)', 'See [GitHub]({repo}): yes']);

    expect($document['content'][0])->toMatchArray(['type' => 'heading'])
        ->and($document['content'][1]['content'][1]['content'][0]['content'][0])->toBe(['type' => 'text', 'text' => 'Two', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/docs/admin/stories']]]])
        ->and($document['content'][2]['content'][1]['marks'][0]['attrs']['href'])->toBe(config('newsforge.website.repository'))
        ->and($document['content'][2]['content'][2]['text'])->toBe(': yes');
});

it('opens the site with its own front page, in each edition', function (): void {
    $this->artisan('website:build')->assertSuccessful();
    app()->forgetScopedInstances();
    app()->forgetInstance(Editions::class);

    $this->get('/')->assertOk()
        ->assertSee('<h1 class="nf-home-hero__title" id="home-title">', false)
        ->assertSeeInOrder(['Plan', 'Edit', 'Publish', 'Fund'])
        ->assertSee('href="/docs/installation"', false)
        ->assertSee(config('newsforge.website.repository'))
        ->assertSee('The planning board of Gazeta Deltei, the demo newsroom. Its stories and people are invented.')
        ->assertSee('href="/features"', false)
        // The drawings speak the edition's language.
        ->assertSee('The Danube rose by 40 cm overnight')->assertSee('Become a member')->assertDontSee('Apele Dunării');
    $this->get('/ro')->assertOk()
        ->assertSee('Apele Dunării au crescut cu 40 cm într-o noapte')->assertDontSee('The Danube rose')
        ->assertSeeInOrder(['Planifici', 'Editezi', 'Publici', 'Câștigi'])
        ->assertSee('href="/ro/instalare"', false);
});

it('offers "Buy me a beer" in the website’s footer, and nowhere else', function (): void {
    $story = publishedArticle();

    $this->get('/'.$story->slug)->assertOk()->assertSee('Cumpără-mi o bere')
        ->assertSee('href="https://www.buymeacoffee.com/liviuhariton" rel="noopener"', false);

    config(['newsforge.website.enabled' => false]);
    $this->get('/'.$story->slug)->assertOk()->assertDontSee('buymeacoffee.com');
});
