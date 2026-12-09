<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Website\Content\SiteCopy;
use App\Website\Content\WebsiteBuilder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    config(['newsforge.website.enabled' => true]);
    Storage::fake('public');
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
        ->assertSee('Newsforge, explained: a newsroom system you run yourself')
        ->assertSee('newsroom/logo-dark.svg')
        ->assertSee('href="/docs"', false);
    $this->get('/ro')->assertOk()->assertSee('Newsforge, pe scurt');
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
