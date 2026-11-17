<?php

declare(strict_types=1);

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchSort;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Facades\DB;

it('finds published stories by their words, with diacritics folded and Romanian stems', function (): void {
    publishedArticle(['headline' => 'Pontoanele din Deltă', 'slug' => 'pontoanele', 'body' => paragraphs('Satul trăiește pe apă.')]);
    publishedArticle(['headline' => 'Bugetul județului', 'slug' => 'bugetul', 'body' => paragraphs('Consilierii au votat.')]);

    $this->get('/cautare?q=pontoane')->assertOk()->assertSee('<mark>Pontoanele</mark> din Deltă', false)->assertDontSee('Bugetul județului');
    $this->get('/cautare?q=traieste')->assertOk()->assertSeeText('Pontoanele din Deltă');
    $this->get('/cautare?q=judetului')->assertOk()->assertSee('Bugetul');
});

it('keeps premium text out of results while still finding the story by it', function (): void {
    publishedArticle(['headline' => 'Cine deține pontoanele', 'slug' => 'cine-detine', 'standfirst' => 'O anchetă de șase luni.', 'is_premium' => true, 'body' => paragraphs('Primul paragraf.', 'Al doilea.', 'Al treilea.', 'Actele secrete ale firmei Delta Invest.')]);

    $this->get('/cautare?q=Delta+Invest')->assertOk()
        ->assertSee('Cine deține pontoanele')
        ->assertSee('O anchetă de șase luni.')
        ->assertDontSee('Actele secrete');
});

it('never indexes stories that are not live, and drops them when taken down', function (): void {
    $live = publishedArticle(['headline' => 'Știre publicată', 'slug' => 'publicata']);
    $this->actingAs(adminUser())->post(route('admin.content.articles.unpublish', $live));

    expect(DB::table('article_search')->where('article_id', $live->id)->exists())->toBeFalse();
    $this->get('/cautare?q=publicata')->assertOk()->assertSee('Niciun rezultat');
});

it('filters by section and its subsections, and sorts by date', function (): void {
    $delta = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    $tulcea = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => $delta->id, 'name' => ['ro' => 'Tulcea']]);
    $old = publishedArticle(['headline' => 'Apele cresc la Tulcea', 'slug' => 'apele-tulcea', 'category_id' => $tulcea->id]);
    $this->travel(1)->days();
    $new = publishedArticle(['headline' => 'Apele cresc la București', 'slug' => 'apele-bucuresti']);

    $search = resolve(ArticleSearch::class);
    expect($search->search(new SearchQuery('apele', 'ro', categoryId: $delta->id))->articleIds)->toBe([$old->id])
        ->and($search->search(new SearchQuery('apele', 'ro', sort: SearchSort::Newest))->articleIds)->toBe([$new->id, $old->id]);
});

it('offers close spellings when nothing matches exactly', function (): void {
    publishedArticle(['headline' => 'Festivalul de la Sulina', 'slug' => 'festivalul-sulina']);

    $result = resolve(ArticleSearch::class)->search(new SearchQuery('Sullina', 'ro'));

    expect($result->approximate)->toBeTrue()->and($result->total)->toBe(1);
});

it('finds and repairs stale index entries in the nightly reconciliation', function (): void {
    $article = publishedArticle(['headline' => 'Titlu inițial', 'slug' => 'titlu']);
    DB::table('article_search')->where('article_id', $article->id)->update(['checksum' => 'stale']);

    expect(resolve(ArticleSearch::class)->drift())->toBe([$article->id]);

    $this->artisan('search:reconcile')->assertSuccessful();
    expect(resolve(ArticleSearch::class)->drift())->toBe([]);
});

it('serves the search page with noindex and links it from the masthead', function (): void {
    publishedArticle(['slug' => 'o-stire']);

    $this->get('/cautare')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    $this->get('/o-stire')->assertSee('href="'.url('/cautare').'"', false);
    $this->get('/cautare?genre=nope')->assertRedirect();
});
