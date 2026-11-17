<?php

declare(strict_types=1);

use App\Modules\Content\Contracts\ArticleDocuments;
use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchResult;
use App\Modules\Search\Data\SearchSort;
use App\Modules\Search\Engines\CircuitBreaker;
use App\Modules\Search\Engines\FailoverArticleSearch;
use App\Modules\Search\Engines\PostgresArticleSearch;
use App\Modules\Search\Engines\SearchEngines;
use App\Modules\Search\Engines\SearchEngineUnavailable;
use App\Modules\Search\Engines\TypesenseArticleSearch;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Jobs\RebuildSearch;
use App\Modules\Search\Settings\SearchSettings;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Psr\Http\Message\RequestInterface;
use Tests\Fixtures\FakeTypesense;

function typesense(FakeTypesense $server): TypesenseArticleSearch
{
    return new TypesenseArticleSearch(new TypesenseConnection(['http://typesense.test:8108'], 'test-key', 'news')->client($server->client()), 'news', resolve(ArticleDocuments::class));
}

function engine(Closure $search): ArticleSearch
{
    return new class($search) implements ArticleSearch
    {
        public int $indexed = 0;

        public function __construct(private readonly Closure $search) {}

        public function search(SearchQuery $query): SearchResult
        {
            return ($this->search)($query);
        }

        public function index(int $articleId): void
        {
            $this->indexed++;
        }

        public function rebuild(): int
        {
            return 0;
        }

        public function drift(): array
        {
            return [];
        }
    };
}

it('searches the edition in Typesense with the filters and the sort asked for', function (): void {
    $server = new FakeTypesense(['POST /multi_search' => new Response(200, [], json_encode(['results' => [['found' => 12, 'hits' => [['document' => ['id' => '3']], ['document' => ['id' => '4']]]]]], JSON_THROW_ON_ERROR))]);

    $result = typesense($server)->search(new SearchQuery('pontoane', 'ro', categoryId: 5, authorId: 9, genre: 'opinion', sort: SearchSort::Newest, page: 2, perPage: 2));
    $search = $server->searches()[0];

    expect($result->articleIds)->toBe([3, 4])
        ->and($result->total)->toBe(12)
        ->and($search)->toMatchArray(['collection' => 'news', 'q' => 'pontoane', 'sort_by' => 'published_at:desc', 'offset' => 2, 'limit' => 2])
        ->and($search['filter_by'])->toBe('locale:=`ro` && category_ids:=5 && author_ids:=9 && genre:=`opinion`');
});

it('indexes a live story and deletes a story that is no longer live', function (): void {
    $article = publishedArticle(['headline' => 'Pontoanele din Deltă', 'tags' => ['Mila 23']]);
    $server = new FakeTypesense([
        'GET /aliases/news' => static fn (): Response => new Response(200, [], '{"name":"news","collection_name":"news_1"}'),
        'POST /collections/news/documents/' => static fn (): Response => new Response(201, [], '{}'),
        'DELETE /collections/news/documents/*' => static fn (): Response => new Response(200, [], '{}'),
    ]);

    typesense($server)->index($article->id);
    $document = json_decode((string) collect($server->requests)->firstWhere('path', '/collections/news/documents/')['body'], true);

    expect($document)->toMatchArray(['id' => (string) $article->id, 'headline' => 'Pontoanele din Deltă', 'locale' => 'ro', 'is_premium' => false])
        ->and($document['people'])->toContain('Mila 23');

    typesense($server)->index(999999);
    expect(collect($server->requests)->pluck('method')->all())->toContain('DELETE');
});

it('rebuilds into a new collection and swaps the alias, removing the old one', function (): void {
    publishedArticle(['slug' => 'unu']);
    publishedArticle(['slug' => 'doi']);
    $server = new FakeTypesense([
        'POST /collections/*/documents/import' => static fn (RequestInterface $request): Response => new Response(200, [], implode("\n", array_fill(0, count(array_filter(explode("\n", (string) $request->getBody()))), '{"success":true}'))),
        'POST /collections' => new Response(201, [], '{}'),
        'PUT /aliases/news' => new Response(200, [], '{}'),
        'GET /collections' => new Response(200, [], json_encode([['name' => 'news_20261101120000_ab12'], ['name' => 'news_ro_20261101120000_cd34'], ['name' => 'other_index']], JSON_THROW_ON_ERROR)),
        'DELETE /collections/*' => new Response(200, [], '{}'),
    ]);

    expect(typesense($server)->rebuild())->toBe(2);

    $paths = array_map(static fn (array $request): string => $request['method'].' '.$request['path'], $server->requests);
    expect($paths)->toContain('PUT /aliases/news', 'DELETE /collections/news_20261101120000_ab12')
        ->not->toContain('DELETE /collections/news_ro_20261101120000_cd34')
        ->not->toContain('DELETE /collections/other_index');
});

it('answers from PostgreSQL while the engine is down, and stops asking it after three failures', function (): void {
    Cache::flush();
    $article = publishedArticle(['headline' => 'Zacuscă de vinete', 'slug' => 'zacusca']);
    $calls = 0;
    $down = engine(static function () use (&$calls): never {
        $calls++;

        throw new RuntimeException('Connection refused');
    });
    $search = new FailoverArticleSearch($down, resolve(PostgresArticleSearch::class), new CircuitBreaker(Cache::store(), 'search-test'));

    foreach (range(1, 5) as $ignored) {
        expect($search->search(new SearchQuery('zacusca', 'ro'))->articleIds)->toBe([$article->id]);
    }

    expect($calls)->toBe(3);
    expect(fn () => $search->index($article->id))->toThrow(SearchEngineUnavailable::class);
});

it('searches with Typesense only once its index is built for the connection', function (): void {
    $settings = resolve(SearchSettings::class);
    $settings->fill(['driver' => 'typesense', 'nodes' => ['https://search-1.example.ro'], 'api_key' => 'test-key'])->save();

    expect(resolve(SearchEngines::class)->current())->toBeInstanceOf(PostgresArticleSearch::class);

    $settings->built_for = TypesenseConnection::fromSettings($settings)?->fingerprint();
    $settings->save();

    expect(resolve(SearchEngines::class)->current())->toBeInstanceOf(FailoverArticleSearch::class);
});

it('saves PostgreSQL from Settings → Search, and refuses Typesense when its test fails', function (): void {
    Queue::fake();
    $admin = adminUser();

    $this->actingAs($admin)->get(route('admin.settings.search.index'))->assertOk()->assertSee('Typesense');
    $this->actingAs($admin)->post(route('admin.settings.search.update'), ['driver' => 'postgres'])->assertRedirect(route('admin.settings.search.index'));

    $this->actingAs($admin)->post(route('admin.settings.search.update'), ['driver' => 'typesense', 'nodes' => 'http://127.0.0.1:1', 'api_key' => 'k', 'collection' => 'news', 'timeout' => '0.5'])
        ->assertSessionHasErrors('search');

    expect(resolve(SearchSettings::class)->driver)->toBe('postgres');
    Queue::assertNotPushed(RebuildSearch::class);
});

it('refuses link-local node addresses, where cloud metadata services live', function (): void {
    expect(TypesenseConnection::node('http://169.254.169.254:8108'))->toBeNull()
        ->and(TypesenseConnection::node('http://[fe80::1]:8108'))->toBeNull()
        ->and(TypesenseConnection::node('http://127.0.0.1:8108'))->not->toBeNull();
});
