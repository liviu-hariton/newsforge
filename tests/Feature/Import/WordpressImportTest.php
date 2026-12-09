<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Comments\Models\Comment;
use App\Modules\Content\Body\HtmlImport;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Import\Actions\StartImport;
use App\Modules\Import\Jobs\RunImport;
use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Support\WordpressImporter;
use App\Modules\Import\Wordpress\Markup;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Storage\PublicAddress;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/** A real JPEG, so the library accepts it. */
function wordpressJpeg(): string
{
    $image = imagecreatetruecolor(320, 240);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 120, 110));
    ob_start();
    imagejpeg($image);

    return (string) ob_get_clean();
}

/** Runs an import of the test export to the end, as the queue would. */
function importExport(array $options = []): ImportRun
{
    $file = new UploadedFile(base_path('tests/Fixtures/wordpress/export.xml'), 'export.xml', 'text/xml', null, true);
    $run = resolve(StartImport::class)->handle($file, null, 'ro', $options, null, queue: false);
    $importer = resolve(WordpressImporter::class);

    for ($i = 0; $i < 100 && $importer->step($run); $i++) {
        // step by step
    }

    return $run->refresh();
}

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('media');
    // Every host resolves to a public address; the fakes answer instead of the network.
    app()->instance(PublicAddress::class, new PublicAddress(static fn (): array => ['93.184.216.34']));
    Http::preventStrayRequests();
    // The old site's uploads; anything else a test fakes itself (the first matching fake answers).
    Http::fake(['vechi.example.ro/wp-content/uploads/*' => static fn (): mixed => Http::response(wordpressJpeg(), 200, ['Content-Type' => 'image/jpeg'])]);
});

it('imports a WordPress export: authors, categories, tags, stories with images and comments, pages and redirects', function (): void {
    $run = importExport();

    expect($run->status)->toBe('done')
        ->and($run->file)->toBeNull()
        ->and($run->items()->count())->toBe(0)
        ->and($run->counts)->toMatchArray(['authors' => 2, 'posts' => 3, 'pages' => 1, 'media' => 2, 'comments' => 4])
        ->and(Storage::disk('local')->allFiles('imports'))->toBe([]);

    // Authors, matched on their e-mail address next time.
    expect(Author::query()->pluck('name')->sort()->values()->all())->toBe(['Ana Popescu', 'Mihai Ionescu']);

    // Categories keep their hierarchy and their names.
    $local = Category::query()->whereRaw("slug->>'ro' = 'local'")->firstOrFail();
    expect($local->parent?->getTranslation('name', 'ro'))->toBe('Știri')
        ->and(Category::query()->whereRaw("slug->>'ro' = 'sport-local'")->firstOrFail()->getTranslation('name', 'ro'))->toBe('Sport & timp liber');

    // The story: original date, author, first category, the second as a tag, the excerpt as standfirst.
    $story = Article::query()->where('slug', 'apa-calda-revine')->firstOrFail();
    expect($story->status)->toBe(ArticleStatus::Published)
        ->and($story->published_at?->utc()->toDateTimeString())->toBe('2024-05-03 06:30:00')
        ->and($story->first_published_at?->utc()->toDateTimeString())->toBe('2024-05-03 06:30:00')
        ->and($story->authors->pluck('name')->all())->toBe(['Ana Popescu'])
        ->and($story->category_id)->toBe($local->id)
        ->and($story->standfirst)->toBe('Locuitorii din Neptun au din nou apă caldă după trei zile.')
        ->and($story->lead_media_id)->not->toBeNull()
        ->and(Tag::query()->whereIn('id', $story->tagIds())->get()->map(fn (Tag $t): string => (string) $t->getTranslation('name', 'ro'))->sort()->values()->all())->toBe(['Apă', 'Primărie', 'Sport & timp liber'])
        ->and(Tag::query()->whereRaw("slug->>'ro' = 'nefolosita'")->exists())->toBeFalse();

    // Its body: paragraphs and a line break, the captioned image, the embed, a heading, a list, the gallery.
    $types = array_column($story->body['content'], 'type');
    expect($types)->toBe(['paragraph', 'nfImage', 'paragraph', 'nfEmbed', 'heading', 'bulletList', 'nfGallery', 'paragraph'])
        ->and($story->body['content'][0]['content'][3]['type'])->toBe('hardBreak')
        ->and($story->body['content'][1]['attrs']['caption'])->toBe('Portul la răsărit')
        ->and($story->body['content'][3]['attrs']['url'])->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        ->and($story->body['content'][6]['attrs']['mediaIds'])->toHaveCount(2)
        ->and($story->body_text)->toContain('[foto] Imagine de arhivă.')
        ->and($story->body_text)->not->toContain('contact-form-7')
        ->and($story->body_text)->not->toContain('alert(');

    // A link to the old site points here (it redirects); others stay.
    $links = collect($story->body['content'][2]['content'])->flatMap(fn (array $node): array => $node['marks'] ?? [])->pluck('attrs.href')->filter()->values()->all();
    expect($links)->toBe(['/2024/04/20/avarie-pe-magistrala/', 'https://primaria.example.ro/anunt']);

    // The images: the original file, not the resized copy; alt text and caption from WordPress.
    $port = MediaItem::query()->whereKey($story->body['content'][1]['attrs']['mediaId'])->firstOrFail();
    expect($port->getTranslation('alt', 'ro'))->toBe('Bărci în portul Tulcea')
        ->and($port->getTranslation('caption', 'ro'))->toBe('Portul Tulcea, dimineața');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://vechi.example.ro/wp-content/uploads/2024/05/port.jpg');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'alt.example.com'));
    expect($run->warnings)->toContain(__('import.warnings.foreign_image', ['url' => 'https://alt.example.com/imagine.jpg']));

    // Comments: replies one level deep, the waiting one in moderation, spam and pingbacks left out, no e-mail kept.
    $comments = Comment::query()->where('article_id', $story->id)->oldest()->get();
    expect($comments->pluck('author_name')->all())->toBe(['Ion', 'Maria', 'Ion', 'Anonim'])
        ->and($comments[0]->body)->toBe('În sfârșit! Mulțumim.')
        ->and($comments[1]->parent_id)->toBe($comments[0]->id)
        ->and($comments[2]->parent_id)->toBe($comments[0]->id)
        ->and($comments[3]->status)->toBe('pending')
        ->and($comments[0]->status)->toBe('published')
        ->and($comments[0]->reader_id)->toBeNull()
        ->and(Comment::query()->where('body', 'like', '%ion@example.ro%')->exists())->toBeFalse();

    // The scheduled story waits; the protected one is a draft; the draft was left behind.
    expect(Article::query()->where('slug', 'programul-sarbatorilor')->value('status'))->toBe(ArticleStatus::Scheduled)
        ->and(Article::query()->where('slug', 'doar-abonati')->value('status'))->toBe(ArticleStatus::Draft)
        ->and(Article::query()->where('headline', 'Ciornă nepublicată')->exists())->toBeFalse()
        ->and($run->warnings)->toContain(__('import.warnings.protected', ['title' => 'Doar pentru abonați']));

    // The page, and the old addresses: they answer 301 to the new ones.
    expect(Page::query()->firstOrFail()->getTranslation('title', 'ro'))->toBe('Despre noi');
    $this->get('/despre-noi')->assertOk()->assertSee('Suntem un ziar local din');
    $this->get('/2024/05/03/apa-calda-revine')->assertRedirect('/apa-calda-revine')->assertStatus(301);
    $this->get('/category/stiri/local')->assertRedirect('/stiri/local');
    $this->get('/tag/primarie')->assertStatus(301);
    $this->get('/author/ana')->assertRedirect('/autor/ana');
    $this->get('/apa-calda-revine')->assertOk()->assertSee('Apa caldă revine în cartierul Neptun')->assertSee('Ana Popescu');
});

it('brings only what is new when the same site is imported again', function (): void {
    importExport();
    $again = importExport(['drafts' => true]);

    expect($again->status)->toBe('done')
        ->and($again->counts)->toMatchArray(['authors' => 0, 'categories' => 0, 'posts' => 1, 'pages' => 0, 'media' => 0, 'comments' => 0])
        ->and(Article::query()->count())->toBe(4)
        ->and(Article::query()->where('headline', 'Ciornă nepublicată')->value('status'))->toBe(ArticleStatus::Draft)
        ->and(Author::query()->count())->toBe(2);
});

it('leaves out what was switched off', function (): void {
    $run = importExport(['media' => false, 'comments' => false, 'redirects' => false, 'pages' => false]);

    expect($run->counts)->toMatchArray(['posts' => 3, 'pages' => 0, 'media' => 0, 'comments' => 0, 'redirects' => 0])
        ->and(MediaItem::query()->count())->toBe(0)
        ->and(Comment::query()->count())->toBe(0)
        ->and(Page::query()->count())->toBe(0);
    Http::assertNothingSent();
    $this->get('/2024/05/03/apa-calda-revine')->assertNotFound();
});

it('refuses a file that is not a WordPress export, and one that declares entities', function (string $xml): void {
    $path = tempnam(sys_get_temp_dir(), 'wxr');
    file_put_contents((string) $path, $xml);
    $run = resolve(StartImport::class)->handle(new UploadedFile((string) $path, 'x.xml', 'text/xml', null, true), null, 'ro', [], null, queue: false);

    expect(resolve(WordpressImporter::class)->step($run))->toBeFalse()
        ->and($run->refresh()->status)->toBe('failed')
        ->and($run->error)->toBe('not_wxr')
        ->and($run->file)->toBeNull();
})->with([
    'not WordPress' => ['<?xml version="1.0"?><rss version="2.0"><channel><title>Alt feed</title></channel></rss>'],
    'entities' => ['<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss xmlns:wp="http://wordpress.org/export/1.2/"><channel><title>&x;</title></channel></rss>'],
]);

it('imports a site through its REST API', function (): void {
    $post = [
        'id' => 7, 'date_gmt' => '2024-06-01T08:00:00', 'modified_gmt' => '2024-06-02T08:00:00', 'slug' => 'podul-nou', 'status' => 'publish',
        'link' => 'https://rest.example.ro/podul-nou/', 'title' => ['rendered' => 'Podul nou &#8211; deschis'],
        'content' => ['rendered' => '<p>Podul a fost <em>deschis</em>.</p><figure class="wp-block-image"><img src="https://rest.example.ro/wp-content/uploads/pod.jpg" class="wp-image-40"></figure>', 'protected' => false],
        'excerpt' => ['rendered' => '<p>Podul a fost deschis. [&hellip;]</p>'],
        'author' => 3, 'featured_media' => 40, 'categories' => [5], 'tags' => [9],
        '_embedded' => [
            'author' => [['id' => 3, 'name' => 'Elena Radu', 'slug' => 'elena', 'description' => 'Reporter', 'link' => 'https://rest.example.ro/author/elena/']],
            'wp:featuredmedia' => [['id' => 40, 'source_url' => 'https://rest.example.ro/wp-content/uploads/pod.jpg', 'alt_text' => 'Podul', 'caption' => ['rendered' => ''], 'title' => ['rendered' => 'pod']]],
            'wp:term' => [[['id' => 5, 'taxonomy' => 'category', 'slug' => 'infrastructura', 'name' => 'Infrastructură']], [['id' => 9, 'taxonomy' => 'post_tag', 'slug' => 'poduri', 'name' => 'Poduri', 'link' => 'https://rest.example.ro/tag/poduri/']]],
        ],
    ];
    Http::fake([
        'rest.example.ro/wp-json/' => Http::response(['namespaces' => ['oembed/1.0', 'wp/v2']]),
        'rest.example.ro/wp-json/wp/v2/categories*' => Http::response([['id' => 5, 'slug' => 'infrastructura', 'name' => 'Infrastructură', 'parent' => 0, 'description' => '', 'link' => 'https://rest.example.ro/category/infrastructura/']], 200, ['X-WP-TotalPages' => '1']),
        'rest.example.ro/wp-json/wp/v2/posts*' => Http::response([$post], 200, ['X-WP-TotalPages' => '1']),
        'rest.example.ro/wp-json/wp/v2/pages*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
        'rest.example.ro/wp-json/wp/v2/comments*' => Http::response([['id' => 1, 'parent' => 0, 'author_name' => 'Vasile', 'content' => ['rendered' => '<p>Bravo!</p>'], 'date_gmt' => '2024-06-01T09:00:00', 'type' => 'comment']], 200, ['X-WP-TotalPages' => '1']),
        'rest.example.ro/wp-content/uploads/*' => static fn (): mixed => Http::response(wordpressJpeg(), 200, ['Content-Type' => 'image/jpeg']),
        '*' => Http::response('', 404),
    ]);

    $run = resolve(StartImport::class)->handle(null, 'rest.example.ro/', 'ro', [], null, queue: false);
    $importer = resolve(WordpressImporter::class);

    for ($i = 0; $i < 30 && $importer->step($run); $i++) {
        // step by step
    }

    $story = Article::query()->where('slug', 'podul-nou')->firstOrFail();
    expect($run->refresh()->status)->toBe('done')
        ->and($run->site)->toBe('https://rest.example.ro')
        ->and($story->headline)->toBe('Podul nou – deschis')
        ->and($story->standfirst)->toBeNull()
        ->and($story->authors->pluck('name')->all())->toBe(['Elena Radu'])
        ->and(array_column($story->body['content'], 'type'))->toBe(['paragraph', 'nfImage'])
        ->and($story->body['content'][1]['attrs']['mediaId'])->toBe($story->lead_media_id)
        ->and(Comment::query()->where('article_id', $story->id)->value('body'))->toBe('Bravo!')
        ->and($run->counts)->toMatchArray(['posts' => 1, 'media' => 1, 'comments' => 1, 'authors' => 1, 'categories' => 1]);
    $this->get('/author/elena')->assertRedirect('/autor/elena');
    $this->get('/tag/poduri')->assertStatus(301);
});

it('says so when an address is not a WordPress site', function (): void {
    $run = resolve(StartImport::class)->handle(null, 'https://nu-e-wordpress.example.ro', 'ro', [], null, queue: false);

    expect(resolve(WordpressImporter::class)->step($run))->toBeFalse()
        ->and($run->refresh()->status)->toBe('failed')
        ->and($run->error)->toBe('no_rest');
});

it('never fetches private addresses, even through a redirect', function (): void {
    app()->instance(PublicAddress::class, new PublicAddress(static fn (string $host): array => ['intern.example.ro' => ['10.0.0.5']][$host] ?? ['93.184.216.34']));
    Http::fake([
        'public.example.ro/redirect' => Http::response('', 302, ['Location' => 'http://intern.example.ro/secret']),
        'public.example.ro/ok' => Http::response('salut', 200),
        '*' => Http::response('nu', 200),
    ]);
    $web = resolve(PublicWeb::class);

    expect($web->get('http://127.0.0.1/admin'))->toBeNull()
        ->and($web->get('file:///etc/passwd'))->toBeNull()
        ->and($web->get('https://intern.example.ro/'))->toBeNull()
        ->and($web->get('https://public.example.ro/redirect'))->toBeNull()
        ->and($web->get('https://public.example.ro/ok')?->body)->toBe('salut');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'intern.example.ro'));
});

it('starts, follows and stops an import from the admin, for those allowed to', function (): void {
    Queue::fake();
    $file = UploadedFile::fake()->createWithContent('export.xml', (string) file_get_contents(base_path('tests/Fixtures/wordpress/export.xml')));

    $this->actingAs(adminUser(SystemRole::EditorInChief))->get('/admin/import')->assertForbidden();

    $owner = adminUser();
    $this->actingAs($owner)->get('/admin/import')->assertOk()->assertSee(__('import.admin.start'))->assertSee(__('import.admin.none'));
    $this->post('/admin/import', ['source' => 'rest', 'site' => '', 'locale' => 'ro'])->assertSessionHasErrors('site');
    $this->post('/admin/import', ['source' => 'wxr', 'file' => $file, 'locale' => 'ro', 'media' => '1', 'comments' => '0', 'redirects' => '1', 'pages' => '1'])
        ->assertRedirect();

    $run = ImportRun::query()->latest('id')->firstOrFail();
    expect($run->source)->toBe('wxr')->and($run->user_id)->toBe($owner->id)->and($run->options)->toMatchArray(['media' => true, 'comments' => false, 'drafts' => false]);
    Queue::assertPushed(RunImport::class, fn (RunImport $job): bool => $job->importId === $run->id);

    $this->get('/admin/import/'.$run->id)->assertOk()->assertSee('data-nf-refresh', false)->assertSee(__('import.admin.cancel'));
    $this->get('/admin/import')->assertSee(__('import.admin.running'));
    $this->post('/admin/import', ['source' => 'rest', 'site' => 'https://alt.example.ro', 'locale' => 'ro'])->assertSessionHasErrors('source');

    $this->post('/admin/import/'.$run->id.'/cancel')->assertRedirect('/admin/import/'.$run->id);
    expect($run->refresh()->status)->toBe('cancelled')->and($run->file)->toBeNull();
    $this->get('/admin/import/'.$run->id)->assertOk()->assertDontSee('data-nf-refresh', false);
});

it('runs from the console', function (): void {
    $this->artisan('newsforge:import-wordpress', ['source' => base_path('tests/Fixtures/wordpress/export.xml'), '--no-comments' => true])
        ->assertSuccessful();

    expect(Article::query()->count())->toBe(3)->and(Comment::query()->count())->toBe(0);
    $this->artisan('newsforge:import-wordpress', ['source' => 'nu este o adresa'])->assertFailed();
});

it('turns HTML into body blocks, leaving out what Newsforge does not render', function (): void {
    $doc = HtmlImport::document('<h1>Titlu</h1><p>Un <b>text</b> <a href="javascript:alert(1)">rău</a> și <a href="/bun">bun</a>.</p><img src="x.jpg"><iframe src="https://evil.example.com/x"></iframe><ol start="3"><li>trei</li></ol><table><tr><td>a</td></tr></table>');

    expect(array_column($doc['content'], 'type'))->toBe(['heading', 'paragraph', 'orderedList', 'table'])
        ->and($doc['content'][0]['attrs']['level'])->toBe(2)
        ->and($doc['content'][2]['attrs']['start'])->toBe(3)
        ->and(collect($doc['content'][1]['content'])->flatMap(fn (array $n): array => $n['marks'] ?? [])->pluck('attrs.href')->filter()->values()->all())->toBe(['/bun']);
});

it('never lets imported text point at media the import did not bring', function (): void {
    $secret = MediaItem::query()->value('id') ?? 4242;
    $html = '<p>Text</p><img/data-nf-media="'.$secret.'" src="https://alt.example.com/x.jpg"><div DATA-NF-GALLERY="'.$secret.','.$secret.'"></div><figure data-nf-embed="https://www.youtube.com/watch?v=x"></figure>[gallery ids="1"]<span data-wp-gallery="10">x</span>'
        // Assembled by the text rewrites: a shortcode inside the name, and a marker breaking out of an attribute.
        .'<p><img data-nf[x]-media="'.$secret.'"><img alt="[gallery ids=2]" data-nf-media="'.$secret.'"><b data-nf-ref="0123">r</b></p>';
    $asked = [];
    $prepared = Markup::prepare($html, false, 'https://vechi.example.ro', static fn (): ?int => null, static function (array $ids) use (&$asked): array {
        $asked[] = $ids;

        return [];
    });
    $doc = HtmlImport::document($prepared);

    // The id may survive as visible text; never as a marker on a tag.
    expect($prepared)->not->toMatch('/<[^>]*data-(nf|wp)-/i')
        ->and(array_column($doc['content'], 'type'))->not->toContain('nfImage')
        ->and(array_column($doc['content'], 'type'))->not->toContain('nfGallery')
        ->and($asked)->toBe([['1']]);
});
