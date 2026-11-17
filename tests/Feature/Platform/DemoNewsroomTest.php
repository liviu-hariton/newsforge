<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Trust\Models\Owner;

it('builds the demo newsroom into an empty install, browsable in both editions', function (): void {
    $this->artisan('newsforge:demo')->assertSuccessful();

    expect(Article::query()->where('locale', 'ro')->count())->toBe(16)
        ->and(Article::query()->where('locale', 'en')->count())->toBe(3)
        ->and(Page::query()->whereNotNull('trust_role')->count())->toBe(9)
        ->and(Owner::query()->count())->toBe(3);

    $this->get('/')->assertOk()->assertSee('Gazeta Deltei')->assertSee('La Mila 23');
    $this->get('/en')->assertOk()->assertSee('In Mila 23');
    $this->get('/delta')->assertOk();
    $this->get('/corecturi')->assertOk()->assertSee('Gheorghe Ivanov are 71 de ani');
    $this->get('/cautare?q=pescari')->assertOk()->assertSeeText('Pescarii din Delta cer');
    $this->get('/sitemaps/news.xml')->assertOk()->assertSee('Apele Dunării au crescut');
});

it('refuses to build over an existing newsroom, and resets only the demo install', function (): void {
    publishedArticle();

    $this->artisan('newsforge:demo')->assertFailed();
    $this->artisan('newsforge:demo', ['--reset' => true])->assertFailed();
    expect(Article::query()->count())->toBe(1);
});
