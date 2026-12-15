<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\LegalTakedown;

it('takes a story down for a legal reason, keeps what readers saw and locks the story', function (): void {
    $story = publishedArticle(['headline' => 'Ancheta digurilor', 'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.')]);
    $chief = adminUser(SystemRole::EditorInChief);

    $this->actingAs($chief)->get(route('admin.content.articles.edit', $story))->assertSee('id="takedown-form"', false);
    $this->actingAs($chief)->post(route('admin.content.articles.takedown', $story), [
        'reason' => 'court_order', 'reference' => 'Dosar 1234/2/2026', 'note' => 'Hotărârea Tribunalului București din 14 decembrie.', 'public_notice' => '1',
    ])->assertRedirect();

    $takedown = LegalTakedown::query()->sole();
    $story = Article::query()->findOrFail($story->id);
    expect($story->status)->toBe(ArticleStatus::Unpublished)->and($story->legal_hold_at)->not->toBeNull()
        ->and($takedown->snapshot['headline'])->toBe('Ancheta digurilor')
        ->and($takedown->url)->toEndWith('/ancheta-digurilor');

    // The address says it was removed for legal reasons, and nothing about the story.
    $this->get('/ancheta-digurilor')->assertStatus(410)->assertSee('Acest articol a fost retras')->assertDontSee('Ancheta digurilor');

    // Locked: no edits, no publishing, no corrections, even for the editor-in-chief.
    $this->actingAs($chief)->put(route('admin.content.articles.update', $story), ['headline' => 'Alt titlu', 'body' => json_encode($story->body), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'publish'])->assertForbidden();
    $this->actingAs($chief)->post(route('admin.content.articles.correct', $story), ['kind' => 'correction', 'note' => 'O corectură care nu ar trebui să treacă.'])->assertForbidden();
    $this->actingAs($chief)->get(route('admin.content.articles.edit', $story))->assertSee('Retras din motive legale');

    // The archive shows the original.
    $this->actingAs($chief)->get(route('admin.content.legal.index'))->assertOk()->assertSee('Ancheta digurilor')->assertSee('Dosar 1234/2/2026');
    $this->actingAs($chief)->get(route('admin.content.legal.show', $takedown))->assertOk()->assertSee('Al doilea paragraf.');
});

it('answers a plain 410 without the notice, and lifts the takedown so the story can be edited again', function (): void {
    $story = publishedArticle(['headline' => 'Ancheta digurilor']);
    $chief = adminUser(SystemRole::EditorInChief);
    $this->actingAs($chief)->post(route('admin.content.articles.takedown', $story), ['reason' => 'privacy', 'note' => 'Cerere de ștergere a datelor personale.', 'public_notice' => '0']);
    $takedown = LegalTakedown::query()->sole();

    $this->get('/ancheta-digurilor')->assertStatus(410)->assertDontSee('Acest articol a fost retras');

    $this->actingAs($chief)->post(route('admin.content.legal.lift', $takedown), ['lift_note' => 'Acordul cu reclamantul, semnat azi.'])->assertRedirect();
    expect($takedown->refresh()->lifted_at)->not->toBeNull()
        ->and(Article::query()->findOrFail($story->id)->legal_hold_at)->toBeNull()
        ->and(LegalTakedown::query()->count())->toBe(1);
    $this->actingAs($chief)->put(route('admin.content.articles.update', $story), ['headline' => 'Ancheta digurilor', 'body' => json_encode($story->body), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'save'])->assertSessionHasNoErrors();
});

it('is only for those who keep the legal archive, and needs a reason and a note', function (): void {
    $story = publishedArticle();
    $desk = adminUser(SystemRole::DeskEditor);

    $this->actingAs($desk)->post(route('admin.content.articles.takedown', $story), ['reason' => 'court_order', 'note' => 'Hotărâre judecătorească.'])->assertForbidden();
    $this->actingAs($desk)->get(route('admin.content.legal.index'))->assertForbidden();
    $this->actingAs($desk)->get(route('admin.content.articles.edit', $story))->assertDontSee('id="takedown-form"', false);

    $this->actingAs(adminUser(null, [Permission::LegalManage, Permission::ContentCreate]))->post(route('admin.content.articles.takedown', $story), ['reason' => 'nimic', 'note' => 'scurt'])
        ->assertSessionHasErrorsIn('takedown', ['reason', 'note']);
    expect(LegalTakedown::query()->count())->toBe(0);
});
