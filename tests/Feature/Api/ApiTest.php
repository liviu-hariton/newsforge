<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Api\Actions\CreateApiKey;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Api\Data\Field;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Page;
use App\Modules\Listings\Models\Listing;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A key acting as $user (the owner by default), with these scopes. */
function apiKey(array $scopes, ?User $user = null, ?CarbonImmutable $expires = null): string
{
    return resolve(CreateApiKey::class)->handle($user ?? adminUser(), 'Aplicația mobilă', $scopes, $expires)['plain'];
}

/** @return array<string, string> */
function bearer(string $key): array
{
    return ['Authorization' => 'Bearer '.$key, 'Accept' => 'application/json'];
}

/** A body of $count paragraphs, numbered. */
function numbered(int $count): array
{
    return paragraphs(...array_map(static fn (int $i): string => 'Paragraful '.$i.'.', range(1, $count)));
}

beforeEach(function (): void {
    Storage::fake('media');
    Storage::fake('media-private');
});

it('answers only to a valid key, while it lasts and while its owner may hold one', function (): void {
    publishedArticle();
    $editor = adminUser(SystemRole::EditorInChief, [Permission::ApiManage]);
    $key = apiKey(['articles:read'], $editor);

    $this->getJson('/api/v1/articles')->assertUnauthorized()->assertJson(['error' => 'invalid_key']);
    $this->getJson('/api/v1/articles', bearer('1|nu-e-o-cheie'))->assertUnauthorized()->assertJson(['error' => 'invalid_key']);
    $this->getJson('/api/v1/articles', bearer($key))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/tags', bearer($key))->assertForbidden()->assertJson(['error' => 'insufficient_scope']);
    $this->getJson('/api/v1/nimic', bearer($key))->assertNotFound()->assertJson(['error' => 'not_found']);

    // A key is never more than its owner: once they lose the right to manage keys, it answers nothing.
    $editor->revokePermissionTo('api.manage');
    $this->getJson('/api/v1/articles', bearer($key))->assertForbidden()->assertJson(['error' => 'key_owner_inactive']);

    $expired = apiKey(['articles:read'], expires: CarbonImmutable::now()->subDay());
    $this->getJson('/api/v1/articles', bearer($expired))->assertUnauthorized()->assertJson(['error' => 'key_expired']);

    // No session ever authenticates the API.
    $this->actingAs(adminUser())->getJson('/api/v1/articles')->assertUnauthorized();
});

it('lists live stories only, filtered, sorted and paged', function (): void {
    $sport = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Sport'], 'position' => 0]);
    $fotbal = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => $sport->id, 'name' => ['ro' => 'Fotbal'], 'position' => 0]);
    $old = publishedArticle(['headline' => 'Gloria Buzău urcă pe primul loc', 'category_id' => $fotbal->id]);
    $old->forceFill(['published_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)])->saveQuietly();
    $new = publishedArticle(['headline' => 'Ploi abundente în Delta Dunării']);
    resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Ciornă']);
    $scheduled = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Programat']);
    $scheduled->forceFill(['status' => ArticleStatus::Scheduled, 'published_at' => now()->addDay()])->saveQuietly();
    $key = apiKey(['articles:read']);

    $this->getJson('/api/v1/articles', bearer($key))->assertOk()
        ->assertJsonPath('meta', ['page' => 1, 'per_page' => 25, 'total' => 2, 'last_page' => 1])
        ->assertJsonPath('data.0.id', $new->id)
        ->assertJsonPath('data.0.url', url('/ploi-abundente-in-delta-dunarii'))
        ->assertJsonPath('data.0.full_text', true)
        ->assertJsonPath('data.1.id', $old->id);

    // A section brings its subsections; a story changed since a time; the oldest first.
    $this->getJson('/api/v1/articles?category='.$sport->id, bearer($key))->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old->id);
    $this->getJson('/api/v1/articles?updated_since='.urlencode(now()->subDay()->toIso8601String()), bearer($key))->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $new->id);
    $this->getJson('/api/v1/articles?sort=published_at&per_page=1', bearer($key))->assertJsonPath('data.0.id', $old->id)
        ->assertJsonPath('meta.last_page', 2)->assertJsonPath('links.prev', null)
        ->assertJsonPath('links.next', fn (string $next): bool => str_contains($next, 'page=2'));

    // What it does not know, it says so.
    $this->getJson('/api/v1/articles?sort=headline', bearer($key))->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->getJson('/api/v1/articles?per_page=500', bearer($key))->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->getJson('/api/v1/articles?q=apa', bearer($key))->assertUnprocessable()->assertJsonValidationErrors('query');

    // A draft or a story still waiting for its time is not there.
    $this->getJson('/api/v1/articles/'.$scheduled->id, bearer($key))->assertNotFound();
    $this->getJson('/api/v1/articles/'.$new->id, bearer($key))->assertOk()->assertJsonPath('data.headline', 'Ploi abundente în Delta Dunării')
        ->assertJsonPath('data.body_html', fn (string $html): bool => str_contains($html, 'Al doilea paragraf.'));
});

it('gives members-only stories as their teaser, unless the key was given the full text', function (): void {
    $story = publishedArticle(['headline' => 'Ancheta: contractele primăriei', 'is_premium' => true, 'body' => numbered(6)]);

    $teaser = $this->getJson('/api/v1/articles/'.$story->id, bearer(apiKey(['articles:read'])))->assertOk()
        ->assertJsonPath('data.full_text', false)->assertJsonPath('data.is_premium', true)->json('data.body_html');
    expect($teaser)->toContain('Paragraful 3.')->not->toContain('Paragraful 4.');

    $this->getJson('/api/v1/articles?per_page=5', bearer(apiKey(['articles:read'])))->assertJsonPath('data.0.full_text', false)
        ->assertJsonPath('data.0.body_html', fn (string $html): bool => ! str_contains($html, 'Paragraful 6.'));

    $this->getJson('/api/v1/articles/'.$story->id, bearer(apiKey(['articles:read', 'articles:full_text'])))->assertOk()
        ->assertJsonPath('data.full_text', true)
        ->assertJsonPath('data.body_html', fn (string $html): bool => str_contains($html, 'Paragraful 6.'));
});

it('writes drafts as the key owner, and leaves published stories to the newsroom', function (): void {
    $reporter = adminUser(SystemRole::Reporter, [Permission::ApiManage]);
    $author = newAuthor('Ana Popescu', $reporter->id);
    $key = apiKey(['articles:read', 'articles:write'], $reporter);

    $this->postJson('/api/v1/articles', ['standfirst' => 'Fără titlu'], bearer($key))->assertUnprocessable()->assertJsonValidationErrors('headline');
    $this->postJson('/api/v1/articles', ['headline' => 'X', 'status' => 'published'], bearer($key))->assertUnprocessable()->assertJsonValidationErrors('body');
    $this->postJson('/api/v1/articles', ['headline' => 'X'], bearer(apiKey(['articles:read'], $reporter)))->assertForbidden()->assertJson(['error' => 'insufficient_scope']);

    $created = $this->postJson('/api/v1/articles', [
        'headline' => 'Podul de la Agigea se închide o lună',
        'standfirst' => 'Lucrările încep luni.',
        'body_html' => '<h2>Ce se schimbă</h2><p>Traficul merge pe <strong>ocolitoare</strong>.</p><script>alert(1)</script>',
        'tags' => ['trafic', 'Agigea'],
    ], bearer($key))->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.url', null)
        ->assertJsonPath('data.author_ids', [$author->id])
        ->assertJsonPath('data.tags', ['trafic', 'Agigea'])
        ->json('data');

    $article = Article::query()->findOrFail($created['id']);
    expect($article->status)->toBe(ArticleStatus::Draft)
        ->and($article->created_by)->toBe($reporter->id)
        ->and(array_column($article->body['content'], 'type'))->toBe(['heading', 'paragraph'])
        ->and($article->body_text)->not->toContain('alert');

    // A change touches only what was sent.
    $this->patchJson('/api/v1/articles/'.$article->id, ['standfirst' => 'Lucrările încep marți.'], bearer($key))->assertOk()
        ->assertJsonPath('data.headline', 'Podul de la Agigea se închide o lună')
        ->assertJsonPath('data.standfirst', 'Lucrările încep marți.')
        ->assertJsonPath('data.tags', ['trafic', 'Agigea']);

    // Someone else's story, or one already out, is not the API's to change.
    $theirs = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'A altcuiva'], adminUser(SystemRole::Reporter)->id);
    $this->patchJson('/api/v1/articles/'.$theirs->id, ['headline' => 'Schimbat'], bearer($key))->assertForbidden()->assertJson(['error' => 'not_permitted']);
    $published = publishedArticle(['headline' => 'Deja publicat']);
    $this->patchJson('/api/v1/articles/'.$published->id, ['headline' => 'Schimbat'], bearer(apiKey(['articles:write'])))->assertConflict()->assertJson(['error' => 'not_a_draft']);
    expect($published->refresh()->headline)->toBe('Deja publicat');

    // Someone without the right to write stories cannot write them through a key either.
    $moderator = adminUser(SystemRole::Moderator, [Permission::ApiManage]);
    $this->postJson('/api/v1/articles', ['headline' => 'Nu'], bearer(apiKey(['articles:write'], $moderator)))->assertForbidden()->assertJson(['error' => 'not_permitted']);
});

it('uploads images for stories and serves only public ones', function (): void {
    $key = apiKey(['media:read', 'media:write']);

    $id = $this->post('/api/v1/media', ['file' => UploadedFile::fake()->image('port.jpg', 900, 600), 'alt' => 'Portul Tulcea', 'credit' => 'Foto: Ana'], bearer($key))
        ->assertCreated()->assertJsonPath('data.alt', 'Portul Tulcea')->assertJsonPath('data.credit', 'Foto: Ana')->json('data.id');
    $this->getJson('/api/v1/media/'.$id, bearer($key))->assertOk()->assertJsonMissingPath('data.file');

    $this->post('/api/v1/media', ['file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], bearer($key))->assertUnprocessable()->assertJsonValidationErrors('file');
    $this->getJson('/api/v1/media', bearer($key))->assertStatus(405)->assertJson(['error' => 'not_allowed']);

    $private = resolve(UploadMedia::class)->handle(UploadedFile::fake()->image('embargo.jpg', 900, 600), private: true);
    $this->getJson('/api/v1/media/'.$private->id, bearer($key))->assertNotFound();
});

it('serves sections, tags, authors, pages and listings as the site shows them', function (): void {
    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Mediu'], 'position' => 0]);
    publishedArticle(['tags' => ['apă']]);
    newAuthor('Ana Popescu');
    Page::query()->create(['title' => ['ro' => 'Despre noi'], 'slug' => ['ro' => 'despre-noi'], 'is_published' => true, 'published_at' => now()]);
    Page::query()->create(['title' => ['ro' => 'Ciornă'], 'slug' => ['ro' => 'ciorna'], 'is_published' => false]);
    Listing::query()->create(['type' => 'event', 'status' => 'published', 'locale' => 'ro', 'title' => 'Concert la Tulcea', 'slug' => 'concert', 'body' => 'Intrarea liberă.', 'contact_name' => 'Ion', 'contact_email' => 'ion@example.ro', 'contact_phone' => '0722000000', 'starts_at' => now()->addWeek(), 'published_at' => now()]);
    Listing::query()->create(['type' => 'event', 'status' => 'pending', 'locale' => 'ro', 'title' => 'În așteptare', 'slug' => 'asteptare', 'body' => 'x', 'contact_name' => 'X', 'contact_email' => 'x@example.ro']);
    $key = apiKey(['categories:read', 'tags:read', 'authors:read', 'pages:read', 'listings:read', 'topics:read']);

    $this->getJson('/api/v1/categories', bearer($key))->assertOk()->assertJsonPath('data.0.id', $section->id)->assertJsonPath('data.0.name', 'Mediu');
    $this->getJson('/api/v1/tags', bearer($key))->assertOk()->assertJsonPath('data.0.name', 'apă');
    $this->getJson('/api/v1/topics', bearer($key))->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/authors', bearer($key))->assertOk()->assertJsonPath('data.0.name', 'Ana Popescu');
    $this->getJson('/api/v1/pages', bearer($key))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Despre noi');

    $listings = $this->getJson('/api/v1/listings?type=event', bearer($key))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Concert la Tulcea');
    expect((string) $listings->getContent())->not->toContain('ion@example.ro')->not->toContain('0722000000');

    // Read-only resources take no writes.
    $this->postJson('/api/v1/tags', ['name' => 'x'], bearer(apiKey(['tags:read'])))->assertStatus(405);
});

it('describes itself: an OpenAPI document and a Postman collection generated from the resources', function (): void {
    $openApi = $this->getJson('/api/v1/openapi.json?lang=en')->assertOk()->json();

    expect($openApi['openapi'])->toBe('3.1.0')
        ->and(array_keys($openApi['paths']))->toContain('/articles', '/articles/{id}', '/media', '/listings')
        ->and($openApi['paths']['/articles']['post']['requestBody']['content'])->toHaveKey('application/json')
        ->and($openApi['paths']['/media']['post']['requestBody']['content'])->toHaveKey('multipart/form-data')
        ->and($openApi['paths']['/articles/{id}'])->toHaveKeys(['get', 'patch'])
        ->and($openApi['paths']['/tags'])->not->toHaveKey('post')
        ->and(array_keys($openApi['webhooks']))->toContain('article.published', 'article.corrected', 'ping')
        ->and($openApi['components']['schemas']['Articles']['properties']['headline']['description'])->toBe('The headline.')
        ->and($openApi['components']['schemas']['Media']['properties'])->not->toHaveKey('file');

    $postman = $this->getJson('/api/v1/postman.json?lang=ro')->assertOk()->json();
    expect($postman['auth']['type'])->toBe('bearer')
        ->and(collect($postman['item'])->pluck('name'))->toContain('Articole');
});

it('has a description for every resource, field and filter, in both languages', function (string $locale): void {
    app()->setLocale($locale);

    foreach (resolve(ApiResources::class)->all() as $resource) {
        $spec = $resource->spec();
        $keys = [$spec->text('title'), $spec->text('description')];

        foreach ($spec->fields as $field) {
            $keys[] = $spec->text('fields.'.$field->name);
        }

        foreach ($spec->filters as $filter) {
            $keys[] = $spec->text('filters.'.$filter->name);
        }

        foreach ($keys as $key) {
            expect(trans()->hasForLocale($key, $locale))->toBeTrue($key.' in '.$locale);
        }
    }
})->with(['en', 'ro']);

it('shows records with exactly the fields their spec lists', function (): void {
    publishedArticle(['tags' => ['apă']]);
    newAuthor('Ana Popescu');
    $key = apiKey(resolve(ApiResources::class)->scopes());

    foreach (resolve(ApiResources::class)->all() as $path => $resource) {
        $spec = $resource->spec();

        if (! in_array('list', $spec->operations, true)) {
            continue;
        }

        $first = $this->getJson('/api/v1/'.$path, bearer($key))->assertOk()->json('data.0');

        if (is_array($first)) {
            $shown = array_values(array_map(static fn (Field $f): string => $f->name, array_filter($spec->fields, static fn (Field $f): bool => ! $f->writeOnly)));
            expect(array_keys($first))->toEqualCanonicalizing($shown, $path);
        }
    }
});

it('limits calls per key', function (): void {
    config(['newsforge.api.per_minute' => 2]);
    $key = apiKey(['tags:read']);

    $this->getJson('/api/v1/tags', bearer($key))->assertOk();
    $this->getJson('/api/v1/tags', bearer($key))->assertOk();
    $this->getJson('/api/v1/tags', bearer($key))->assertTooManyRequests();
});
