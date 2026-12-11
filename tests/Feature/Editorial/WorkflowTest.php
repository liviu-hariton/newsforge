<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Signoff;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Editorial\Models\Workflow;
use App\Modules\Editorial\Support\Workflows;

beforeEach(function (): void {
    Desk::query()->update(['enforce_signoff' => true]);
});

function draftBy(User $user): Article
{
    $author = newAuthor('Ioana Marin', $user->id);

    return resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Apele cresc la Sulina', 'body' => paragraphs('Text.'), 'author_ids' => [$author->id]], $user->id);
}

function stage(string $kind): Stage
{
    return Stage::query()->where('kind', $kind)->orderBy('position')->firstOrFail();
}

function deskEditor(): User
{
    $editor = adminUser(SystemRole::DeskEditor);
    Desk::query()->firstOrFail()->members()->attach($editor->id, ['is_editor' => true]);

    return $editor;
}

it('puts a new story on the first stage of the writer\'s desk and shows the workflow in the editor', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $article = draftBy($reporter);

    $this->actingAs($reporter)->get(route('admin.content.articles.edit', $article))->assertOk()
        ->assertSee('Flux')->assertSee('Redactare')->assertSee('Mută la Editare');
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('writing')->id);
});

it('runs a story from writing to sign-off, refuses publishing until it is signed, then publishes', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $editor = deskEditor();
    $article = draftBy($reporter);

    $this->actingAs($reporter)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => stage('editing')->id])->assertSessionHasNoErrors();
    $this->actingAs($reporter)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => stage('signoff')->id])->assertSessionHasNoErrors();

    // The reporter cannot sign off their own story.
    $check = Check::query()->firstOrFail();
    $this->actingAs($reporter)->post(route('admin.editorial.stories.sign', [$article->id, $check->id]))->assertSessionHasErrors('check');

    // Publishing before the sign-off saves but does not publish.
    $this->actingAs($editor)->put(route('admin.content.articles.update', $article), ['headline' => 'Apele cresc la Sulina', 'body' => json_encode(paragraphs('Text.')), 'genre' => 'news', 'locale' => 'ro', 'author_ids' => $article->authorIds(), 'intent' => 'publish'])
        ->assertSessionHasErrors('publish');
    expect($article->refresh()->status)->toBe(ArticleStatus::Draft);

    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, $check->id]))->assertSessionHasNoErrors();
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('ready')->id);

    $this->actingAs($editor)->put(route('admin.content.articles.update', $article), ['headline' => 'Apele cresc la Sulina', 'body' => json_encode(paragraphs('Text.')), 'genre' => 'news', 'locale' => 'ro', 'author_ids' => $article->authorIds(), 'intent' => 'publish'])
        ->assertSessionHasNoErrors();
    expect($article->refresh()->status)->toBe(ArticleStatus::Published)
        ->and(Transition::query()->where('article_id', $article->id)->pluck('event')->all())->toBe(['moved', 'moved', 'signed', 'moved']);
});

it('needs a note to send a story back, and the sign-offs go with it', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $editor = deskEditor();
    $article = draftBy($reporter);
    resolve(Workflows::class)->state($article->id, $reporter);
    StoryWorkflow::query()->whereKey($article->id)->update(['stage_id' => stage('signoff')->id]);
    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, Check::query()->firstOrFail()->id]));

    $this->actingAs($editor)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => stage('writing')->id])->assertSessionHasErrors('note');
    $this->actingAs($editor)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => stage('writing')->id, 'note' => 'Lipsește a doua sursă pentru cifra de 40 cm.'])->assertSessionHasNoErrors();

    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('writing')->id)
        ->and(Signoff::query()->where('article_id', $article->id)->count())->toBe(0);
    $this->actingAs($reporter)->get(route('admin.content.articles.edit', $article))->assertSee('Lipsește a doua sursă');
});

it('lets the editor-in-chief publish without the sign-offs, and records it', function (): void {
    $chief = adminUser(SystemRole::EditorInChief);
    $article = draftBy(adminUser(SystemRole::Reporter));

    $this->actingAs($chief)->put(route('admin.content.articles.update', $article), ['headline' => 'Apele cresc la Sulina', 'body' => json_encode(paragraphs('Text.')), 'genre' => 'news', 'locale' => 'ro', 'author_ids' => $article->authorIds(), 'intent' => 'publish'])
        ->assertSessionHasNoErrors();

    expect($article->refresh()->status)->toBe(ArticleStatus::Published)
        ->and(Transition::query()->where('article_id', $article->id)->where('event', 'override')->exists())->toBeTrue();
});

it('keeps internal notes on the story for those working on it', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $article = draftBy($reporter);

    $this->actingAs($reporter)->post(route('admin.editorial.stories.notes.store', $article->id), ['body' => 'Am sunat la ISU, revin la 16.'])->assertSessionHasNoErrors();
    $this->actingAs(adminUser(SystemRole::Reporter))->post(route('admin.editorial.stories.notes.store', $article->id), ['body' => 'Nu e povestea mea.'])->assertSessionHasErrors('body');

    $this->actingAs($reporter)->get(route('admin.content.articles.edit', $article))->assertSee('Am sunat la ISU');
    $this->get('/'.$article->slug)->assertDontSee('Am sunat la ISU');
});

it('configures desks with members and sign-offs, and workflows that must end ready', function (): void {
    $chief = adminUser(SystemRole::EditorInChief);
    $workflow = Workflow::query()->firstOrFail();

    $this->actingAs($chief)->post(route('admin.editorial.desks.store'), [
        'name' => ['ro' => 'Sport'],
        'workflow_id' => $workflow->id,
        'enforce_signoff' => '1',
        'is_active' => '1',
        'members' => [['user_id' => $chief->id, 'is_editor' => '1']],
        'checks' => [['label' => ['ro' => 'Verificat scorul'], 'role_ids' => []]],
    ])->assertSessionHasNoErrors();

    $desk = Desk::query()->where('name->ro', 'Sport')->firstOrFail();
    expect($desk->checks()->count())->toBe(1)->and($desk->members()->wherePivot('is_editor', true)->count())->toBe(1);

    $this->actingAs($chief)->put(route('admin.editorial.workflows.update', $workflow), [
        'name' => ['ro' => 'Flux standard'],
        'stages' => [['name' => ['ro' => 'Depus'], 'kind' => 'writing'], ['name' => ['ro' => 'Editare'], 'kind' => 'editing']],
    ])->assertSessionHasErrors('stages');

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.editorial.desks.index'))->assertForbidden();
});

it('withdraws the sign-offs when the text changes after them', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $editor = deskEditor();
    $article = draftBy($reporter);
    resolve(Workflows::class)->state($article->id, $reporter);
    StoryWorkflow::query()->whereKey($article->id)->update(['stage_id' => stage('signoff')->id]);
    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, Check::query()->firstOrFail()->id]));
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('ready')->id);

    resolve(SaveArticle::class)->handle($article->refresh(), ['headline' => 'Apele cresc la Sulina și la Crișan', 'body' => paragraphs('Text schimbat.'), 'author_ids' => $article->authorIds()], $reporter->id);

    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('signoff')->id)
        ->and(Signoff::query()->where('article_id', $article->id)->count())->toBe(0);
});

it('refuses a desk change that would skip the sign-offs, and keeps a ready story waiting for the new desk', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $article = draftBy($reporter);
    resolve(Workflows::class)->state($article->id, $reporter);
    $workflow = Workflow::query()->firstOrFail();
    $loose = Desk::query()->create(['name' => ['ro' => 'Fără aprobări'], 'workflow_id' => $workflow->id, 'enforce_signoff' => false]);
    $loose->members()->attach($reporter->id);

    $this->actingAs($reporter)->post(route('admin.editorial.stories.desk', $article->id), ['desk_id' => $loose->id])->assertSessionHasErrors('desk');

    $strict = Desk::query()->create(['name' => ['ro' => 'Investigații'], 'workflow_id' => $workflow->id, 'enforce_signoff' => true]);
    $strict->checks()->create(['label' => ['ro' => 'Verificare juridică']]);
    $strict->members()->attach($reporter->id);
    StoryWorkflow::query()->whereKey($article->id)->update(['stage_id' => stage('ready')->id]);

    $this->actingAs($reporter)->post(route('admin.editorial.stories.desk', $article->id), ['desk_id' => $strict->id])->assertSessionHasNoErrors();
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe(stage('signoff')->id);
});

it('withdraws the sign-offs when the lead image or the search title changes too', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $editor = deskEditor();
    $article = draftBy($reporter);
    resolve(Workflows::class)->state($article->id, $reporter);
    StoryWorkflow::query()->whereKey($article->id)->update(['stage_id' => stage('signoff')->id]);
    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, Check::query()->firstOrFail()->id]));

    resolve(SaveArticle::class)->handle($article->refresh(), ['headline' => $article->headline, 'body' => $article->body, 'author_ids' => $article->authorIds(), 'seo_title' => 'Titlu nou pentru căutare'], $reporter->id);

    expect(Signoff::query()->where('article_id', $article->id)->count())->toBe(0);
});

it('keeps the sign-offs when a save changes nothing a reader sees', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $editor = deskEditor();
    $article = draftBy($reporter);
    resolve(Workflows::class)->state($article->id, $reporter);
    StoryWorkflow::query()->whereKey($article->id)->update(['stage_id' => stage('signoff')->id]);
    $this->actingAs($editor)->post(route('admin.editorial.stories.sign', [$article->id, Check::query()->firstOrFail()->id]));

    resolve(SaveArticle::class)->handle($article->refresh(), ['headline' => $article->headline, 'body' => $article->body, 'author_ids' => $article->authorIds()], $reporter->id);

    expect(Signoff::query()->where('article_id', $article->id)->count())->toBe(1);
});

it('renames the standard workflow’s Filed stage to Writing, and leaves a stage the newsroom renamed alone', function (): void {
    $default = Stage::query()->where('kind', 'writing')->firstOrFail();
    $default->forceFill(['name' => ['ro' => 'Depus', 'en' => 'Filed']])->save();
    $custom = Stage::query()->create(['workflow_id' => $default->workflow_id, 'name' => ['ro' => 'Depus la secție', 'en' => 'Filed'], 'kind' => 'writing', 'position' => 9]);

    $migration = require base_path('app/Modules/Editorial/Database/Migrations/2026_12_11_120000_rename_default_writing_stage.php');
    $migration->up();

    expect($default->refresh()->getTranslations('name'))->toEqual(['ro' => 'Redactare', 'en' => 'Writing'])
        ->and($custom->refresh()->getTranslation('name', 'ro'))->toBe('Depus la secție');
});
