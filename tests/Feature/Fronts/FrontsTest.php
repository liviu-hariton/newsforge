<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Models\Article;
use App\Modules\Fronts\Models\Front;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;

function section(string $name, ?Category $parent = null): Category
{
    return resolve(SaveCategory::class)->handle(new Category, ['parent_id' => $parent?->id, 'name' => ['ro' => $name]]);
}

it('builds a default front page once stories exist, each story once', function (): void {
    $this->get('/')->assertOk()->assertSee('Site-ul se pregătește');

    $local = section('Local');
    collect(range(1, 14))->each(fn (int $i): Article => publishedArticle(['headline' => "Știre locală {$i}", 'slug' => "stire-locala-{$i}", 'category_id' => $local->id]));
    publishedArticle(['headline' => 'O opinie despre diguri', 'slug' => 'opinie-diguri', 'genre' => 'opinion']);

    $html = $this->get('/')->assertOk()->assertDontSee('Site-ul se pregătește')
        ->assertSee('Știre locală 14')->assertSee('O opinie despre diguri')->assertSee('Toate articolele din Local')
        ->getContent();

    expect(substr_count((string) $html, '>Știre locală 1</a>'))->toBeLessThanOrEqual(2);
});

it('puts pinned stories first in an arranged slot and saves the slot settings', function (): void {
    $old = publishedArticle(['headline' => 'Ancheta despre pontoane', 'slug' => 'ancheta-pontoane']);
    $this->travel(1)->hours();
    publishedArticle(['headline' => 'Cea mai nouă știre', 'slug' => 'cea-mai-noua']);

    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.fronts.edit', ['kind' => 'home', 'locale' => 'ro']))->assertOk();
    $front = Front::query()->sole();
    $this->post(route('admin.fronts.slots.store', $front), ['type' => 'lead'])->assertSessionHasNoErrors();
    $slot = $front->slots()->sole();
    $this->put(route('admin.fronts.slots.update', $slot), ['count' => 3, 'pinned' => [$old->id]])->assertSessionHasNoErrors();

    expect($slot->refresh()->pinnedIds())->toBe([$old->id])->and($slot->count())->toBe(3);
    $this->getJson(route('admin.fronts.stories', ['q' => 'pontoane']))->assertOk()->assertJsonPath('0.id', $old->id);

    $this->get('/')->assertSeeInOrder(['Ancheta despre pontoane', 'Cea mai nouă știre']);
});

it('lists a category with its subcategories and real paginated addresses', function (): void {
    $sport = section('Sport');
    $football = section('Fotbal', $sport);
    // The lead row shows ten (four stories and six in its latest rail); the list has the other 25.
    foreach (range(1, 35) as $i) {
        publishedArticle(['headline' => "Meciul {$i}", 'slug' => "meciul-{$i}", 'category_id' => $i % 2 === 0 ? $football->id : $sport->id]);
        $this->travel(1)->minutes();
    }

    $this->get('/sport')->assertOk()->assertSee('<link rel="canonical" href="'.url('/sport').'">', false)->assertSee('Meciul 35')->assertSee('rel="next"', false);
    $this->get('/sport?page=2')->assertOk()->assertSee('<link rel="canonical" href="'.url('/sport?page=2').'">', false);
    $this->get('/sport?page=9')->assertNotFound();
    $this->get('/sport/fotbal')->assertOk()->assertSee('Meciul 34')->assertDontSee('>Meciul 35<', false);
});

it('shows a tag page and a series in order, numbered', function (): void {
    $tag = resolve(SaveTerm::class)->handle(new Tag, ['name' => ['ro' => 'Dunărea']]);
    $series = resolve(SaveTerm::class)->handle(new Topic, ['title' => ['ro' => 'Ultimii pescari'], 'is_series' => true, 'description' => ['ro' => 'O serie în patru părți.']]);
    $first = publishedArticle(['headline' => 'Partea întâi: bărcile', 'slug' => 'barcile', 'tags' => ['Dunărea'], 'topic_ids' => [$series->id]]);
    $this->travel(1)->days();
    publishedArticle(['headline' => 'Partea a doua: cotele', 'slug' => 'cotele', 'topic_ids' => [$series->id]]);

    $this->get('/dunarea')->assertOk()->assertSee('Partea întâi: bărcile')->assertDontSee('Partea a doua: cotele');
    $this->get('/ultimii-pescari')->assertOk()->assertSee('O serie în patru părți.')->assertSeeInOrder(['Partea întâi: bărcile', 'Partea a doua: cotele']);
    expect($first->id)->toBeInt();
});

it('shows the breaking banner until it ends, one at a time', function (): void {
    publishedArticle();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->post(route('admin.fronts.banners.store'), [
        'locale' => 'ro', 'kind' => 'breaking', 'text' => 'Dig fisurat la Mila 23', 'url' => '/dig-fisurat', 'hours' => 2,
    ])->assertSessionHasNoErrors();
    $this->post(route('admin.fronts.banners.store'), ['locale' => 'ro', 'kind' => 'live', 'text' => 'Inundații: urmărește actualizările', 'hours' => 1]);

    $this->get('/')->assertSee('Inundații: urmărește actualizările')->assertDontSee('Dig fisurat la Mila 23')->assertSee('nf-banner--live', false);

    $this->travel(2)->hours();
    $this->get('/')->assertDontSee('Inundații: urmărește actualizările');
});

it('replaces the sections menu with the menu the newsroom built', function (): void {
    publishedArticle();
    section('Economie');

    $this->get('/')->assertSee('href="'.url('/economie').'"', false);

    $this->actingAs(adminUser())->post(route('admin.fronts.menus.store', ['location' => 'main', 'locale' => 'ro']), ['label' => 'Despre noi', 'target' => 'url', 'url' => '/despre'])->assertSessionHasNoErrors();

    $this->get('/')->assertSee('>Despre noi</a>', false)->assertDontSee('href="'.url('/economie').'"', false);

    // The menu's own screen opens, with the item in it.
    $this->get(route('admin.fronts.menus.edit', ['location' => 'main', 'locale' => 'ro']))->assertOk()
        ->assertSee('Despre noi')->assertSee('value="/despre"', false);
});

it('keeps fronts to staff who arrange them', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.fronts.index'))->assertForbidden();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.fronts.index'))->assertOk();
});
