<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\PublishDueArticles;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Facades\Event;

/*
| PLAN › Editorial workflow (Phase 1 part): drafts, publishing, scheduling,
| taking down, typed updates after publication, revisions and editions.
*/

it('writes a draft with tags and the writer as author, then publishes it at its address', function (): void {
    Event::fake([ArticlePublished::class]);
    $editor = adminUser(SystemRole::DeskEditor);
    $author = newAuthor('Ioana Marin', $editor->id);
    $local = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Local']]);

    $this->actingAs($editor)->post(route('admin.content.articles.store'), [
        'headline' => 'Digul de la Mila 23 a cedat pe şase metri',
        'standfirst' => 'Locuitorii din zona joasă sunt evacuaţi.',
        'body' => json_encode(paragraphs('ISU a raportat o fisură de şase metri.')),
        'genre' => 'news',
        'category_id' => $local->id,
        'tags' => 'Mila 23, ISU Delta, Mila 23',
        'intent' => 'save',
    ])->assertSessionHasNoErrors();

    $article = Article::query()->sole();

    expect($article->status)->toBe(ArticleStatus::Draft)
        ->and($article->headline)->toBe('Digul de la Mila 23 a cedat pe șase metri')
        ->and($article->standfirst)->toBe('Locuitorii din zona joasă sunt evacuați.')
        ->and($article->body_text)->toBe('ISU a raportat o fisură de șase metri.')
        ->and($article->slug)->toBe('digul-de-la-mila-23-a-cedat-pe-sase-metri')
        ->and($article->authors->pluck('id')->all())->toBe([$author->id])
        ->and($article->tagIds())->toHaveCount(2)
        ->and($article->revisions()->count())->toBe(1);

    $this->get('/digul-de-la-mila-23-a-cedat-pe-sase-metri')->assertNotFound();

    $this->put(route('admin.content.articles.update', $article), [
        'headline' => $article->headline, 'genre' => 'news', 'category_id' => $local->id, 'author_ids' => [$author->id], 'body' => json_encode($article->body), 'intent' => 'publish',
    ])->assertSessionHas('status', 'Articolul a fost publicat.');

    expect($article->refresh()->status)->toBe(ArticleStatus::Published)->and($article->first_published_at)->not->toBeNull();
    Event::assertDispatched(ArticlePublished::class);

    $this->get('/digul-de-la-mila-23-a-cedat-pe-sase-metri')->assertOk()->assertSee('Digul de la Mila 23 a cedat pe șase metri')->assertSee('Ioana Marin');
});

it('schedules a story and publishes it when its time comes', function (): void {
    $this->travelTo(now()->setTime(10, 0));
    $article = Article::factory()->create(['slug' => 'buget-2027']);

    $this->actingAs(adminUser())->put(route('admin.content.articles.update', $article), [
        'headline' => $article->headline, 'genre' => 'news', 'body' => json_encode($article->body), 'intent' => 'schedule', 'publish_at' => now()->addHour()->format('Y-m-d H:i'),
    ])->assertSessionHasNoErrors();

    expect($article->refresh()->status)->toBe(ArticleStatus::Scheduled);
    $this->get('/buget-2027')->assertNotFound();

    $this->travel(61)->minutes();
    expect(resolve(PublishDueArticles::class)->handle())->toBe(1);

    $this->get('/buget-2027')->assertOk();
});

it('keeps the old address as a redirect when the slug changes, and answers 410 once taken down', function (): void {
    Event::fake([ArticleUnpublished::class]);
    $article = publishedArticle(['slug' => 'prima-varianta']);

    $this->actingAs(adminUser())->put(route('admin.content.articles.update', $article), [
        'headline' => $article->headline, 'genre' => 'news', 'slug' => 'varianta-corecta', 'body' => json_encode($article->body),
    ])->assertSessionHasNoErrors();

    $this->get('/prima-varianta')->assertRedirect('/varianta-corecta')->assertStatus(301);

    $this->post(route('admin.content.articles.unpublish', $article))->assertSessionHas('status');
    Event::assertDispatched(ArticleUnpublished::class);

    $this->get('/varianta-corecta')->assertStatus(410);
    $this->get('/prima-varianta')->assertStatus(410);
});

it('publishes a correction as a public note and moves dateModified', function (): void {
    Event::fake([ArticleCorrected::class]);
    $article = publishedArticle();

    $this->actingAs(adminUser(SystemRole::CopyEditor))->post(route('admin.content.articles.correct', $article), [
        'kind' => 'correction', 'note' => 'O versiune anterioară indica greșit vârsta primarului.',
    ])->assertSessionHas('status');

    expect($article->refresh()->content_updated_at)->not->toBeNull();
    Event::assertDispatched(ArticleCorrected::class);

    $this->get('/'.$article->slug)->assertSee('Corectură')->assertSee('O versiune anterioară indica greșit vârsta primarului.');
});

it('restores an earlier version and keeps the history', function (): void {
    $article = publishedArticle(['headline' => 'Titlul inițial']);
    $first = $article->revisions()->get()->last();

    $this->actingAs(adminUser())->put(route('admin.content.articles.update', $article), ['headline' => 'Titlu schimbat', 'genre' => 'news', 'body' => json_encode($article->body)]);
    expect($article->refresh()->headline)->toBe('Titlu schimbat');

    $this->post(route('admin.content.articles.restore', [$article, $first]))->assertSessionHas('status');

    expect($article->refresh()->headline)->toBe('Titlul inițial')
        ->and($article->revisions()->count())->toBeGreaterThanOrEqual(3);
});

it('starts the other edition in the same translation group and links them with hreflang', function (): void {
    enableEditions('ro', 'en');
    $article = publishedArticle(['headline' => 'Inundații în Deltă', 'slug' => 'inundatii-in-delta']);

    $this->actingAs(adminUser())->post(route('admin.content.articles.translate', $article), ['locale' => 'en'])->assertRedirect();
    $english = Article::query()->where('locale', 'en')->sole();
    expect($english->translation_group)->toBe($article->translation_group)->and($english->status)->toBe(ArticleStatus::Draft);

    $this->put(route('admin.content.articles.update', $english), ['headline' => 'Floods in the Delta', 'slug' => 'floods-in-the-delta', 'genre' => 'news', 'body' => json_encode(paragraphs('English text.')), 'intent' => 'publish'])->assertSessionHasNoErrors();

    $this->get('/en/floods-in-the-delta')->assertOk()->assertSee('<html lang="en"', false)
        ->assertSee('hreflang="ro" href="'.url('/inundatii-in-delta').'"', false)
        ->assertSee('hreflang="en" href="'.url('/en/floods-in-the-delta').'"', false);
});

it('lets writers edit their own drafts but publish only with the right permission', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    newAuthor('Radu Pavel', $reporter->id);
    $theirs = Article::factory()->create();

    $this->actingAs($reporter)->post(route('admin.content.articles.store'), ['headline' => 'Ciorna mea', 'genre' => 'news', 'intent' => 'save'])->assertSessionHasNoErrors();
    $mine = Article::query()->where('headline', 'Ciorna mea')->sole();

    $this->put(route('admin.content.articles.update', $mine), ['headline' => 'Ciorna mea', 'genre' => 'news', 'intent' => 'publish'])->assertForbidden();
    $this->get(route('admin.content.articles.edit', $theirs))->assertForbidden();
    $this->get(route('admin.content.articles.index'))->assertOk()->assertSee('Ciorna mea')->assertDontSee($theirs->headline);

    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.content.articles.index'))->assertForbidden();
});

it('refuses an address another page already uses', function (): void {
    publishedArticle(['slug' => 'ocupat']);

    $this->actingAs(adminUser())->post(route('admin.content.articles.store'), ['headline' => 'Altceva', 'slug' => 'ocupat', 'genre' => 'news'])
        ->assertSessionHasErrors(['slug' => 'Adresa /ocupat e deja folosită sau e rezervată. Alege alta.']);
});

it('stops writers from editing a story once it is scheduled or published, and from translating stories they cannot edit', function (): void {
    enableEditions('ro', 'en');
    $reporter = adminUser(SystemRole::Reporter);
    newAuthor('Radu Pavel', $reporter->id);
    $this->actingAs($reporter)->post(route('admin.content.articles.store'), ['headline' => 'Ciorna mea', 'genre' => 'news'])->assertSessionHasNoErrors();
    $mine = Article::query()->sole();
    $someoneElses = Article::factory()->create();

    $this->post(route('admin.content.articles.translate', $someoneElses), ['locale' => 'en'])->assertForbidden();
    $this->post(route('admin.content.articles.translate', $mine), ['locale' => 'en'])->assertRedirect();

    $mine->forceFill(['status' => ArticleStatus::Scheduled, 'published_at' => now()->addDay()])->save();
    $this->put(route('admin.content.articles.update', $mine), ['headline' => 'Schimbat după programare', 'genre' => 'news'])->assertForbidden();
    expect($mine->refresh()->headline)->toBe('Ciorna mea');
});
