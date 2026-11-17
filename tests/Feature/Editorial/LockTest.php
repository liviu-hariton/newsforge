<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Models\Lock;
use App\Modules\Editorial\Models\Transition;

function sharedDraft(): array
{
    $first = adminUser(SystemRole::DeskEditor);
    $second = adminUser(SystemRole::DeskEditor);
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Bugetul pe 2027', 'body' => paragraphs('Text.')], $first->id);

    return [$article, $first, $second];
}

function saveAs($test, $user, Article $article)
{
    return $test->actingAs($user)->put(route('admin.content.articles.update', $article), ['headline' => 'Bugetul pe 2027, votat', 'body' => json_encode(paragraphs('Text.')), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'save']);
}

it('gives the editing lock to the first editor and shows them to the others', function (): void {
    [$article, $first, $second] = sharedDraft();

    $this->actingAs($first)->postJson(route('admin.editorial.stories.lock.beat', $article->id), ['editing' => true])
        ->assertOk()->assertJsonPath('lock.id', $first->id);
    $this->actingAs($second)->postJson(route('admin.editorial.stories.lock.beat', $article->id), ['editing' => true])
        ->assertOk()->assertJsonPath('lock.id', $first->id)->assertJsonPath('viewers.0.id', $first->id);
});

it('refuses to save over someone else\'s lock until they are taken over, and records the take-over', function (): void {
    [$article, $first, $second] = sharedDraft();
    $this->actingAs($first)->postJson(route('admin.editorial.stories.lock.beat', $article->id), ['editing' => true]);

    saveAs($this, $second, $article)->assertSessionHasErrors('lock');
    expect($article->refresh()->headline)->toBe('Bugetul pe 2027');

    $this->actingAs($second)->postJson(route('admin.editorial.stories.lock.take-over', $article->id))->assertOk()->assertJsonPath('lock.id', $second->id);
    saveAs($this, $second, $article)->assertSessionHasNoErrors();

    expect($article->refresh()->headline)->toBe('Bugetul pe 2027, votat')
        ->and(Transition::query()->where('article_id', $article->id)->where('event', 'takeover')->value('note'))->toBe($first->name);
    saveAs($this, $first, $article)->assertSessionHasErrors('lock');
});

it('frees a lock whose editor stopped sending a heartbeat', function (): void {
    [$article, $first, $second] = sharedDraft();
    $this->actingAs($first)->postJson(route('admin.editorial.stories.lock.beat', $article->id), ['editing' => true]);

    $this->travel(3)->minutes();

    saveAs($this, $second, $article)->assertSessionHasNoErrors();
    $this->artisan('editorial:release-locks')->assertSuccessful();
    expect(Lock::query()->count())->toBe(0);
});

it('keeps people who cannot work on the story out of its presence', function (): void {
    [$article] = sharedDraft();

    $this->actingAs(adminUser(SystemRole::Reporter))->postJson(route('admin.editorial.stories.lock.beat', $article->id), ['editing' => true])->assertForbidden();
});
