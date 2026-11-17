<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Notifications\StaffAlert;
use Illuminate\Support\Facades\Notification;

/*
 * Phase 2 gate (PROGRESS.md): a story runs from idea to assignment, review,
 * publish and correction, each step by the person whose job it is, over the
 * same routes the admin uses.
 */
it('runs a story from idea to assignment, review, publish and correction', function (): void {
    Notification::fake();
    $reporter = adminUser(SystemRole::Reporter);
    $editor = adminUser(SystemRole::DeskEditor);
    $copy = adminUser(SystemRole::CopyEditor);
    newAuthor('Maria Ionescu', $reporter->id);
    $desk = Desk::query()->firstOrFail();
    $desk->update(['enforce_signoff' => true]);
    $desk->members()->attach($reporter->id);
    $desk->members()->attach($editor->id, ['is_editor' => true]);
    $stage = static fn (string $kind): int => Stage::query()->where('kind', $kind)->orderBy('position')->firstOrFail()->id;
    $today = now()->toDateString();

    // 1. Idea: the reporter pitches it.
    $this->actingAs($reporter)->post(route('admin.planning.store'), ['title' => 'Digul de la Sulina cedează', 'angle' => 'Ce spun hidrologii despre viitura de joi.', 'format' => 'text', 'day' => $today, 'desk_id' => $desk->id])->assertRedirect();
    $item = PlanningItem::query()->firstOrFail();

    // 2. Assignment: the desk editor gives it back with a deadline; the reporter is told.
    $this->actingAs($editor)->put(route('admin.planning.update', $item), ['title' => $item->title, 'angle' => $item->angle, 'format' => 'text', 'day' => $today, 'desk_id' => $desk->id, 'due_at' => $today.' 17:00', 'assignee_id' => $reporter->id])->assertRedirect();
    Notification::assertSentTo($reporter, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->title === 'Digul de la Sulina cedează');

    // 3. Writing: the reporter starts the story on the planned desk and files the text.
    $this->actingAs($reporter)->post(route('admin.planning.start', $item))->assertRedirect();
    $article = Article::query()->firstOrFail();
    $form = static fn (string $body, string $intent = 'save'): array => ['headline' => 'Digul de la Sulina cedează', 'standfirst' => 'Ce spun hidrologii despre viitura de joi.', 'body' => json_encode(paragraphs($body)), 'genre' => 'news', 'locale' => 'ro', 'author_ids' => $article->authorIds(), 'intent' => $intent];
    $this->actingAs($reporter)->put(route('admin.content.articles.update', $article), $form('Apa a urcat cu 40 de centimetri peste noapte, iar digul de pe malul stâng a cedat pe o lungime de 30 de metri.'))->assertSessionHasNoErrors();
    expect(StoryWorkflow::query()->find($article->id)?->desk_id)->toBe($desk->id);

    // 4. Review: editing, then sign-off; the reporter cannot sign their own story or publish it.
    $this->actingAs($reporter)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => $stage('editing')])->assertSessionHasNoErrors();
    $this->actingAs($reporter)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => $stage('signoff')])->assertSessionHasNoErrors();
    Notification::assertSentTo($editor, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->title === 'Digul de la Sulina cedează');
    $check = Check::query()->where('desk_id', $desk->id)->firstOrFail();
    $this->actingAs($reporter)->post(route('admin.editorial.stories.sign', [$article->id, $check->id]))->assertSessionHasErrors('check');
    $this->actingAs($editor)->put(route('admin.content.articles.update', $article), $form('Apa a urcat cu 40 de centimetri peste noapte, iar digul de pe malul stâng a cedat pe o lungime de 30 de metri.', 'publish'))->assertSessionHasErrors('publish');
    expect($article->refresh()->status)->toBe(ArticleStatus::Draft);

    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, $check->id]))->assertSessionHasNoErrors();
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe($stage('ready'));

    // 5. Publish: the signed story goes out, with its text and byline in the first HTML; the board lets it go.
    $this->actingAs($editor)->put(route('admin.content.articles.update', $article), $form('Apa a urcat cu 40 de centimetri peste noapte, iar digul de pe malul stâng a cedat pe o lungime de 30 de metri.', 'publish'))->assertSessionHasNoErrors();
    $article->refresh();
    expect($article->status)->toBe(ArticleStatus::Published);
    $this->get('/'.$article->slug)->assertOk()->assertSee('Digul de la Sulina cedează')->assertSee('30 de metri')->assertSee('Maria Ionescu');
    $this->actingAs($editor)->get(route('admin.planning.board', ['day' => $today]))->assertDontSee('Digul de la Sulina cedează');

    // 6. Correction: a public note on the story and on the corrections page, and dateModified moves.
    $this->actingAs($copy)->post(route('admin.content.articles.correct', $article), ['kind' => 'correction', 'note' => 'Digul a cedat pe 30 de metri, nu pe 300, cum scria inițial în titlul fotografiei.'])->assertSessionHas('status');
    expect($article->refresh()->content_updated_at)->not->toBeNull();
    $this->get('/'.$article->slug)->assertSee('Corectură')->assertSee('nu pe 300');
    $this->get('/corecturi')->assertSeeInOrder(['Digul de la Sulina cedează', 'nu pe 300']);

    // Every step is on the record.
    expect(Transition::query()->where('article_id', $article->id)->orderBy('id')->pluck('event')->all())->toBe(['moved', 'moved', 'signed', 'moved']);
});
