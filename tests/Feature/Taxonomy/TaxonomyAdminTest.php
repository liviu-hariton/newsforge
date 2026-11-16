<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;

function newCategory(string $name, ?Category $parent = null, int $position = 0): Category
{
    return resolve(SaveCategory::class)->handle(new Category, ['parent_id' => $parent?->id, 'name' => ['ro' => $name], 'position' => $position]);
}

it('shows the tree with each category\'s address, parents before children', function (): void {
    $sport = newCategory('Sport');
    newCategory('Fotbal', $sport, 2);
    newCategory('Handbal', $sport, 1);
    newCategory('Local');

    $this->actingAs(adminUser())->get(route('admin.taxonomy.categories.index'))
        ->assertOk()
        ->assertSeeInOrder(['Local', 'Sport', 'Handbal', '/sport/handbal', 'Fotbal', '/sport/fotbal']);
});

it('creates nested addresses and moves the whole subtree, leaving 301s behind', function (): void {
    $sport = newCategory('Sport');
    $local = newCategory('Local');

    $this->actingAs(adminUser())->post(route('admin.taxonomy.categories.store'), ['name' => ['ro' => 'Fotbal'], 'parent_id' => $sport->id, 'is_active' => '1'])
        ->assertRedirect(route('admin.taxonomy.categories.index'));
    $football = Category::query()->where('parent_id', $sport->id)->sole();
    $youth = newCategory('Juniori', $football);
    $slugs = resolve(SlugRegistry::class);

    expect($football->path)->toBe($sport->id.'.'.$football->id)
        ->and($slugs->currentPath('category', $youth->id, 'ro'))->toBe('sport/fotbal/juniori');

    $this->put(route('admin.taxonomy.categories.update', $football), ['name' => ['ro' => 'Fotbal'], 'slug' => ['ro' => 'fotbal-local'], 'parent_id' => $local->id, 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect($youth->refresh()->path)->toBe($local->id.'.'.$football->id.'.'.$youth->id)
        ->and($slugs->currentPath('category', $youth->id, 'ro'))->toBe('local/fotbal-local/juniori')
        ->and($slugs->resolve('ro', 'sport/fotbal/juniori')?->currentPath)->toBe('local/fotbal-local/juniori');
});

it('refuses an address another page holds or a reserved one', function (): void {
    newCategory('Sport');
    resolve(SaveTerm::class)->handle(new Tag, ['name' => ['ro' => 'Alegeri']]);

    $this->actingAs(adminUser())->post(route('admin.taxonomy.categories.store'), ['name' => ['ro' => 'Altceva'], 'slug' => ['ro' => 'alegeri']])
        ->assertSessionHasErrors(['slug.ro' => 'Adresa /alegeri e deja folosită sau e rezervată. Alege alta.']);
    $this->post(route('admin.taxonomy.tags.store'), ['name' => ['ro' => 'Admin'], 'slug' => ['ro' => 'admin']])
        ->assertSessionHasErrors('slug.ro');
    // A generated address takes the first free variant instead.
    $this->post(route('admin.taxonomy.tags.store'), ['name' => ['ro' => 'Sport']])->assertSessionHasNoErrors();

    expect(Tag::query()->get()->map(fn (Tag $t): string => $t->slug)->sort()->values()->all())->toBe(['alegeri', 'sport-2']);
});

it('keeps a category with subcategories, and deletes tags and topics with their addresses', function (): void {
    $sport = newCategory('Sport');
    newCategory('Fotbal', $sport);
    $tag = resolve(SaveTerm::class)->handle(new Tag, ['name' => ['ro' => 'Inundații']]);
    $topic = resolve(SaveTerm::class)->handle(new Topic, ['title' => ['ro' => 'Alegeri 2028'], 'is_series' => true]);

    $this->actingAs(adminUser())->delete(route('admin.taxonomy.categories.destroy', $sport))
        ->assertSessionHasErrors(['term' => 'Categoria „Sport” are subcategorii. Mută-le sau șterge-le întâi.']);
    $this->delete(route('admin.taxonomy.tags.destroy', $tag))->assertSessionHas('status');
    $this->delete(route('admin.taxonomy.topics.destroy', $topic))->assertSessionHas('status');

    $this->get('/inundatii')->assertStatus(410);
    $this->get('/alegeri-2028')->assertStatus(410);
});

it('edits every edition at once and gives each its own address', function (): void {
    enableEditions('ro', 'en');

    $this->actingAs(adminUser())->get(route('admin.taxonomy.categories.create'))
        ->assertOk()->assertSee('Nume (RO)')->assertSee('Nume (EN)');
    $this->post(route('admin.taxonomy.categories.store'), ['name' => ['ro' => 'Economie', 'en' => 'Business'], 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    $category = Category::query()->sole();
    $terms = resolve(Terms::class);

    expect($terms->find('category', $category->id, 'en')?->url)->toBe(url('/en/business'))
        ->and($terms->find('category', $category->id, 'ro')?->name)->toBe('Economie');
});

it('lets only staff who manage the taxonomy in', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.taxonomy.tags.index'))->assertForbidden();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.taxonomy.tags.index'))->assertOk()->assertSee('Încă nu ai etichete');
});

it('finds tags typed in the editor or creates them', function (): void {
    $existing = resolve(SaveTerm::class)->handle(new Tag, ['name' => ['ro' => 'Dunărea']]);

    $ids = resolve(Terms::class)->tagIds(['dunărea', 'Port Tulcea', ' ', 'Port Tulcea'], 'ro');

    expect($ids[0])->toBe($existing->id)->and($ids)->toHaveCount(2)
        ->and(resolve(SlugRegistry::class)->currentPath('tag', $ids[1], 'ro'))->toBe('port-tulcea');
});
