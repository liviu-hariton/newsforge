<?php

declare(strict_types=1);

use App\Modules\Content\Actions\AddArticleUpdate;
use App\Modules\Content\Actions\UnpublishArticle;
use App\Modules\Content\Data\UpdateKind;

it('lists every correction of a live story, newest first, linked to the story', function (): void {
    $admin = adminUser();
    $first = publishedArticle(['headline' => 'Bugetul rectificat', 'slug' => 'bugetul']);
    $second = publishedArticle(['headline' => 'La Mila 23', 'slug' => 'mila-23']);
    resolve(AddArticleUpdate::class)->handle($first, UpdateKind::Correction, 'Graficul inversa sumele pentru drumuri.', $admin->id);
    $this->travel(1)->hours();
    resolve(AddArticleUpdate::class)->handle($second, UpdateKind::Clarification, 'Vârsta lui Gheorghe Ivanov: 71 de ani, nu 73.', $admin->id);

    $this->get('/corecturi')->assertOk()
        ->assertSeeInOrder(['La Mila 23', 'Vârsta lui Gheorghe Ivanov', 'Bugetul rectificat', 'Graficul inversa'])
        ->assertSee('href="'.url('/mila-23').'"', false)
        ->assertSee('<link rel="canonical" href="'.url('/corecturi').'">', false);
    $this->get('/mila-23')->assertSee('href="'.url('/corecturi').'"', false);
});

it('leaves out stories that were taken down', function (): void {
    $admin = adminUser();
    $article = publishedArticle(['headline' => 'Retrasă', 'slug' => 'retrasa']);
    resolve(AddArticleUpdate::class)->handle($article, UpdateKind::Correction, 'O corectură care nu mai apare.', $admin->id);
    resolve(UnpublishArticle::class)->handle($article->refresh(), $admin->id);

    $this->get('/corecturi')->assertOk()->assertDontSee('O corectură care nu mai apare.')->assertSee('Încă nu a fost nevoie');
});

it('keeps the corrections addresses out of the slug registry', function (): void {
    expect(config('newsforge.reserved_paths'))->toContain('corecturi', 'corrections');
});
