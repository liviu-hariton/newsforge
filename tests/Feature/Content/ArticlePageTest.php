<?php

declare(strict_types=1);

use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Body\Document;
use App\Modules\Content\Models\Page;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;

it('renders the story, its byline, dates and breadcrumbs in the first HTML', function (): void {
    $author = newAuthor('Ioana Marin');
    $delta = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    $article = publishedArticle(['author_ids' => [$author->id], 'category_id' => $delta->id, 'genre' => 'analysis']);

    $this->get('/'.$article->slug)
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/'.$article->slug).'">', false)
        ->assertSee('Apele Dunării au crescut cu 40 cm într-o noapte')
        ->assertSee('nf-label--analysis', false)->assertSee('Analiză')
        ->assertSee('href="'.url('/autor/ioana-marin').'" rel="author"', false)
        ->assertSee('href="'.url('/delta').'"', false)
        ->assertSee('<time datetime="'.$article->published_at?->toIso8601String().'"', false)
        ->assertSee('Al doilea paragraf.');

    $this->get('/autor/ioana-marin')->assertOk()->assertSee('Articole de Ioana Marin')->assertSee($article->headline);
});

it('sends readers without access only the teaser of a premium story', function (): void {
    $article = publishedArticle([
        'is_premium' => true,
        'body' => paragraphs('Unu.', 'Doi.', 'Trei.', 'Patru, doar pentru abonați.', 'Cinci, doar pentru abonați.'),
    ]);

    $this->get('/'.$article->slug)->assertOk()
        ->assertSee('Trei.')
        ->assertDontSee('Patru, doar pentru abonați.')
        ->assertDontSee('Cinci, doar pentru abonați.')
        ->assertSee('Povestea aceasta e posibilă datorită membrilor');
});

it('keeps unsafe content out of stored bodies', function (): void {
    $doc = Document::normalise(['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'link', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]],
            ['type' => 'text', 'text' => ' ok', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://isu.ro']], ['type' => 'textStyle', 'attrs' => ['color' => 'red']]]],
        ]],
        ['type' => 'script', 'content' => [['type' => 'text', 'text' => 'x']]],
        ['type' => 'nfEmbed', 'attrs' => ['url' => 'https://evil.example/x']],
        ['type' => 'nfEmbed', 'attrs' => ['url' => 'https://www.youtube.com/watch?v=abc']],
        ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => [['type' => 'text', 'text' => 'Ţara']]],
    ]]);

    expect($doc['content'])->toHaveCount(3)
        ->and($doc['content'][0]['content'][0])->toBe(['type' => 'text', 'text' => 'link'])
        ->and($doc['content'][0]['content'][1]['marks'])->toBe([['type' => 'link', 'attrs' => ['href' => 'https://isu.ro']]])
        ->and($doc['content'][1]['attrs'])->toBe(['url' => 'https://www.youtube.com/watch?v=abc', 'provider' => 'youtube'])
        ->and($doc['content'][2])->toBe(['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Țara']]]);
});

it('shows embeds as click-to-load placeholders that load nothing from the other service', function (): void {
    $article = publishedArticle(['body' => ['type' => 'doc', 'content' => [['type' => 'nfEmbed', 'attrs' => ['url' => 'https://www.youtube.com/watch?v=abc123']]]]]);

    $this->get('/'.$article->slug)->assertOk()
        ->assertSee('data-nf-embed="https://www.youtube.com/watch?v=abc123"', false)
        ->assertSee('Apasă ca să încarci conținutul de pe YouTube.')
        ->assertDontSee('<iframe', false);
});

it('publishes standing pages and links trust pages from the footer', function (): void {
    resolve(SavePage::class)->handle(new Page, ['title' => ['ro' => 'Politica de corecturi'], 'body' => ['ro' => paragraphs('Corectăm repede și transparent.')], 'trust_role' => 'corrections_policy', 'is_published' => true]);
    $article = publishedArticle();

    $this->get('/politica-de-corecturi')->assertOk()->assertSee('Corectăm repede și transparent.');
    $this->get('/'.$article->slug)->assertSee('href="'.url('/politica-de-corecturi').'"', false)->assertSee('Transparență');
});

it('sets an author without a photo across the column and lists their links plainly', function (): void {
    $author = newAuthor('Ioana Marin');
    $author->forceFill(['profiles' => ['https://github.com/ioana']])->save();

    $this->get('/autor/ioana-marin')->assertOk()
        ->assertDontSee('nf-author--photo', false)
        ->assertSee('<li><a href="https://github.com/ioana" rel="me noopener">github.com</a></li>', false)
        ->assertDontSee('· <a href="https://github.com/ioana"', false);
});
