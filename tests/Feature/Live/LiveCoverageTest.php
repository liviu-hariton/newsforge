<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Live\Models\Post;

function liveStory(): array
{
    $editor = adminUser(SystemRole::DeskEditor);
    $article = publishedArticle(['headline' => 'Inundații în Delta Dunării', 'slug' => 'inundatii-live']);

    test()->actingAs($editor)->post(route('admin.live.start', $article->id))->assertRedirect();

    return [$article, $editor];
}

function postLive($test, $user, int $id, array $data): void
{
    $test->actingAs($user)->post(route('admin.live.posts.store', $id), $data + ['body' => 'Text.'])->assertSessionHasNoErrors();
}

it('runs live coverage: posts, pinned post, key moments and summary on the page, newest first', function (): void {
    [$article, $editor] = liveStory();
    postLive($this, $editor, $article->id, ['headline' => 'Dig fisurat la Mila 23', 'body' => 'Fisura are 6 metri.', 'is_key' => '1']);
    $this->travel(5)->minutes();
    postLive($this, $editor, $article->id, ['body' => 'Numere utile: ISU Delta.', 'is_pinned' => '1']);
    $this->travel(5)->minutes();
    postLive($this, $editor, $article->id, ['headline' => 'Prefectul anunță evacuarea', 'body' => 'Până la ora 16.', 'flag' => 'important']);
    $this->actingAs($editor)->post(route('admin.live.summary', $article->id), ['summary' => "412 locuitori evacuați.\nVârful viiturii, marți."]);
    auth()->logout();

    $this->get('/inundatii-live')->assertOk()
        ->assertSee('nf-label--live', false)
        ->assertSee('Ce știm până acum')->assertSee('412 locuitori evacuați.')
        ->assertSee('Fixat de redacție')
        ->assertSeeInOrder(['Momente cheie', 'Dig fisurat', 'Prefectul anunță evacuarea', 'Fisura are 6 metri.'])
        ->assertSee('"@type":"LiveBlogPosting"', false)
        ->assertSee('"liveBlogUpdate"', false);
});

it('gives open pages the posts published since their last one', function (): void {
    [$article, $editor] = liveStory();
    postLive($this, $editor, $article->id, ['body' => 'Prima postare.']);
    $first = Post::query()->firstOrFail();
    postLive($this, $editor, $article->id, ['body' => 'A doua postare.']);
    auth()->logout();

    $this->getJson(route('live.updates', ['story' => $article->id, 'after' => $first->id]))->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('last', Post::query()->latest('id')->value('id'))
        ->assertSee('A doua postare.');
});

it('keeps a premium live story\'s posts from readers without access', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $article = publishedArticle(['slug' => 'live-premium', 'is_premium' => true]);
    $this->actingAs($editor)->post(route('admin.live.start', $article->id));
    postLive($this, $editor, $article->id, ['body' => 'Doar pentru abonați.']);
    auth()->logout();

    $this->get('/live-premium')->assertOk()->assertDontSee('Doar pentru abonați.');
    $this->getJson(route('live.updates', ['story' => $article->id, 'after' => 0]))->assertForbidden();
});

it('shows an ended coverage oldest first with a link to the wrap-up', function (): void {
    [$article, $editor] = liveStory();
    postLive($this, $editor, $article->id, ['body' => 'Mai veche.']);
    $this->travel(1)->minutes();
    postLive($this, $editor, $article->id, ['body' => 'Mai nouă.']);
    $this->actingAs($editor)->post(route('admin.live.summary', $article->id), ['wrapup_url' => 'https://gazeta.test/sinteza']);
    $this->actingAs($editor)->post(route('admin.live.end', $article->id));
    auth()->logout();

    $this->get('/inundatii-live')->assertSee('Încheiat')->assertSee('https://gazeta.test/sinteza')->assertSeeInOrder(['Mai veche.', 'Mai nouă.'])->assertDontSee('data-nf-live-pill', false);
});

it('lets reporters on the story post, and nobody else', function (): void {
    [$article] = liveStory();

    $this->actingAs(adminUser(SystemRole::Reporter))->post(route('admin.live.posts.store', $article->id), ['body' => 'Nu e povestea mea.'])->assertForbidden();
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.live.console', $article->id))->assertForbidden();
});

it('keeps posting when the realtime server cannot be reached', function (): void {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.host' => '127.0.0.1', 'broadcasting.connections.reverb.options.port' => 1, 'broadcasting.connections.reverb.options.scheme' => 'http']);
    [$article, $editor] = liveStory();

    postLive($this, $editor, $article->id, ['body' => 'Postare fără Reverb.']);

    expect(Post::query()->where('body', 'Postare fără Reverb.')->exists())->toBeTrue();
});
