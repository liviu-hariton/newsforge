<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Distribution\Models\SyndicationPartner;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;

/** A partner and its plain key. */
function partner(array $attributes = []): array
{
    $key = SyndicationPartner::newKey();
    $partner = SyndicationPartner::query()->create($attributes + ['name' => 'Agenția Parteneră', 'key_hash' => SyndicationPartner::hash($key), 'key_hint' => substr($key, 0, 10)]);

    return [$partner, $key];
}

it('gives a partner its stories as ninjs 3.2, members-only ones stopping at the paywall', function (): void {
    publishedArticle(['headline' => 'Apele cresc la Sulina', 'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.'), 'media_topics' => ['20001131']]);
    publishedArticle(['headline' => 'Ancheta digurilor', 'is_premium' => true, 'body' => paragraphs('Unu.', 'Doi.', 'Trei.', 'Paragraful ascuns de paywall.')]);
    [$partner, $key] = partner();

    $items = $this->withToken($key)->getJson('/syndication/ninjs')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->json();

    expect($items)->toHaveCount(2);
    $free = collect($items)->firstWhere('headlines.0.value', 'Apele cresc la Sulina');
    $premium = collect($items)->firstWhere('headlines.0.value', 'Ancheta digurilor');
    expect($free['standard']['version'])->toBe('3.2')
        ->and($free['type'])->toBe('text')
        ->and($free['bodies'][0]['role'])->toBe('main')
        ->and($free['bodies'][0]['value'])->toContain('Al doilea paragraf.')
        ->and($free['subjects'][0]['uri'])->toBe('http://cv.iptc.org/newscodes/mediatopic/20001131')
        ->and($free['genres'][0]['uri'])->toBe('http://cv.iptc.org/newscodes/genre/Current')
        ->and($premium['bodies'][0]['role'])->toBe('teaser')
        ->and($premium['bodies'][0]['value'])->not->toContain('Paragraful ascuns de paywall.');
    expect($partner->refresh()->requests)->toBe(1)->and($partner->last_used_at)->not->toBeNull();

    // Allowed in full: the whole members-only text.
    $partner->update(['full_text' => true]);
    $this->withToken($key)->getJson('/syndication/ninjs')->assertSee('Paragraful ascuns de paywall.');
});

it('gives full-text RSS with ?key=, and refuses missing, wrong or switched-off keys', function (): void {
    publishedArticle(['headline' => 'Apele cresc la Sulina']);
    [$partner, $key] = partner();

    $this->get('/syndication/rss?key='.$key)->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertSee('<content:encoded><![CDATA[', false)->assertSee('Al doilea paragraf.', false);

    $this->getJson('/syndication/ninjs')->assertUnauthorized();
    $this->getJson('/syndication/ninjs?key=nfs_wrong')->assertUnauthorized();
    $partner->update(['is_active' => false]);
    $this->getJson('/syndication/ninjs?key='.$key)->assertUnauthorized();
});

it('keeps a partner to its sections and to what changed since a time', function (): void {
    $politics = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Politică']]);
    publishedArticle(['headline' => 'Turul doi la Constanța', 'category_id' => $politics->id]);
    publishedArticle(['headline' => 'Apele cresc la Sulina']);
    [, $key] = partner(['category_ids' => [$politics->id]]);

    $items = $this->withToken($key)->getJson('/syndication/ninjs')->json();
    expect(array_column(array_column(array_column($items, 'headlines'), 0), 'value'))->toBe(['Turul doi la Constanța']);

    expect($this->withToken($key)->getJson('/syndication/ninjs?since='.urlencode(now()->addHour()->toIso8601String()))->json())->toBe([]);
    $this->withToken($key)->getJson('/syndication/ninjs?locale=xx')->assertNotFound();

    // Its only section deleted: nothing, not every section.
    [, $orphan] = partner(['name' => 'Fără secții', 'category_ids' => [999999]]);
    expect($this->withToken($orphan)->getJson('/syndication/ninjs')->json())->toBe([]);
});

it('lets those who manage syndication add a partner, see the key once and replace it', function (): void {
    $admin = adminUser(null, [Permission::SyndicationManage]);
    $this->actingAs(adminUser(null, [Permission::ContentCreate]))->get(route('admin.syndication.index'))->assertForbidden();

    $this->actingAs($admin)->post(route('admin.syndication.store'), ['name' => 'Agenția Parteneră', 'full_text' => '1'])->assertRedirect(route('admin.syndication.index'));
    $partner = SyndicationPartner::query()->sole();
    $key = session('syndication_key')['plain'];
    expect($partner->full_text)->toBeTrue()->and($partner->key_hash)->toBe(SyndicationPartner::hash($key))->and($partner->key_hash)->not->toContain($key);

    $this->actingAs($admin)->get(route('admin.syndication.index'))->assertOk()->assertSee('Agenția Parteneră')->assertSee($partner->key_hint);
    $this->actingAs($admin)->post(route('admin.syndication.key', $partner));
    $this->getJson('/syndication/ninjs?key='.$key)->assertUnauthorized();
    $this->actingAs($admin)->delete(route('admin.syndication.destroy', $partner))->assertRedirect();
    expect(SyndicationPartner::query()->count())->toBe(0);
});
