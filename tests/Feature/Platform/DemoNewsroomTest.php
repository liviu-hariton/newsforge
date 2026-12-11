<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Trust\Models\Owner;

it('builds the demo newsroom into an empty install, browsable in both editions', function (): void {
    $this->artisan('newsforge:demo')->assertSuccessful();

    expect(Article::query()->where('locale', 'ro')->count())->toBe(16)
        ->and(Article::query()->where('locale', 'en')->count())->toBe(16)
        ->and(Page::query()->whereNotNull('trust_role')->count())->toBe(9)
        ->and(Owner::query()->count())->toBe(3);

    $this->get('/')->assertOk()->assertSee('Gazeta Deltei')->assertSee('La Mila 23');
    $this->get('/en')->assertOk()->assertSee('In Mila 23');
    $this->get('/delta')->assertOk();
    $this->get('/corecturi')->assertOk()->assertSee('Gheorghe Ivanov are 71 de ani');
    $this->get('/cautare?q=pescari')->assertOk()->assertSeeText('Pescarii din Delta cer');
    $this->get('/sitemaps/news.xml')->assertOk()->assertSee('Apele Dunării au crescut');

    // The English edition: every story, at English addresses, with its own corrections and banner.
    $this->get('/en/in-mila-23-people-raise-their-houses-by-a-metre-every-decade')->assertOk()->assertSee('Gheorghe Ivanov is 71');
    $this->get('/en')->assertOk()->assertSee('Yellow flood warning on the Sulina branch')->assertSee('Delta Tulcea win the derby');
    $this->get('/en/corrections')->assertOk()->assertSee('Gheorghe Ivanov is 71, not 73')->assertSee('The chart swapped the amounts');
    $this->get('/en/search?q=fishermen')->assertOk()->assertSeeText('Delta fishermen ask for a shorter fishing ban');
});

it('fills today’s planning board when the newsroom has an owner', function (): void {
    $owner = adminUser();

    $this->artisan('newsforge:demo')->assertSuccessful();

    expect(PlanningItem::query()->count())->toBe(12);

    $this->actingAs($owner)->get(route('admin.planning.board'))->assertOk()
        ->assertSee('Programul de iarnă al navelor de pasageri Tulcea–Sulina')   // an idea
        ->assertSee('Votul pentru licitația podului peste canal')                // assigned
        ->assertSee('Familiile evacuate din Crișan se întorc acasă')             // being edited
        ->assertSee('Votul pe buget, linie cu linie');                           // waiting for sign-off
});

it('refuses to build over an existing newsroom, and resets only the demo install', function (): void {
    publishedArticle();

    $this->artisan('newsforge:demo')->assertFailed();
    $this->artisan('newsforge:demo', ['--reset' => true])->assertFailed();
    expect(Article::query()->count())->toBe(1);
});
