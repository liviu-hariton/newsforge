<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Listings\Models\Listing;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Trust\Models\Owner;
use Illuminate\Support\Facades\Queue;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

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

it('puts English first when the install’s main edition is English, with everything in both languages', function (): void {
    // The photos' sizes are the first test's business: encoding them again takes over a minute.
    Queue::fake([PerformConversionsJob::class]);
    $editions = resolve(EditionSettings::class);
    $editions->default_locale = 'en';
    $editions->locales = ['en'];
    $editions->save();
    app()->forgetScopedInstances();
    app()->forgetInstance(Editions::class);
    $owner = adminUser();

    $this->artisan('newsforge:demo')->assertSuccessful();

    $this->get('/')->assertOk()->assertSee('<html lang="en"', false)->assertSee('In Mila 23')->assertSee('Yellow flood warning on the Sulina branch');
    $this->get('/ro')->assertOk()->assertSee('La Mila 23');
    $this->get('/in-mila-23-people-raise-their-houses-by-a-metre-every-decade')->assertOk()->assertSee('Climate change');
    expect(MediaItem::query()->whereNull('alt->en')->count())->toBe(0)
        ->and(MediaItem::query()->distinct()->pluck('credit')->all())->toBe(['Illustration: Gazeta Deltei (demo)']);
    $this->get('/events')->assertOk()->assertSee('Fish and local produce market')->assertDontSee('Târgul de pește');
    $this->get('/classifieds')->assertOk()->assertSee('House with a pontoon')->assertDontSee('Casă cu ponton');
    $this->get('/jobs')->assertOk()->assertSee('Boat tour guide');
    $this->get('/ro/anunturi')->assertOk()->assertSee('Casă cu ponton')->assertDontSee('House with a pontoon');

    foreach (['event', 'classified', 'job'] as $type) {
        expect(Listing::query()->where('type', $type)->where('locale', 'en')->count())
            ->toBe(Listing::query()->where('type', $type)->where('locale', 'ro')->count())->toBeGreaterThan(0);
    }

    // The newsroom works in English: the board, and the stories started from it.
    expect(PlanningItem::query()->count())->toBe(12)
        ->and(Article::query()->where('headline', 'The budget vote, line by line')->value('locale'))->toBe('en');
    $this->actingAs($owner)->get(route('admin.planning.board'))->assertOk()
        ->assertSee('The winter timetable of the Tulcea–Sulina passenger boats')
        ->assertSee('Families evacuated from Crișan return home')
        ->assertDontSee('Programul de iarnă');
});

it('refuses to build over an existing newsroom, and resets only the demo install', function (): void {
    publishedArticle();

    $this->artisan('newsforge:demo')->assertFailed();
    $this->artisan('newsforge:demo', ['--reset' => true])->assertFailed();
    expect(Article::query()->count())->toBe(1);
});
