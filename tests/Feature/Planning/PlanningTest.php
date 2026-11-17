<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Planning\Data\ItemAssigned;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use Illuminate\Support\Facades\Event;

it('takes a pitch, assigns it, starts the story on the planned desk and follows it across the board', function (): void {
    Event::fake([ItemAssigned::class]);
    $reporter = adminUser(SystemRole::Reporter);
    $editor = adminUser(SystemRole::DeskEditor);
    newAuthor('Maria Ionescu', $reporter->id);
    $desk = Desk::query()->firstOrFail();
    $desk->members()->attach($reporter->id);
    $today = now()->toDateString();

    $this->actingAs($reporter)->post(route('admin.planning.store'), ['title' => 'Centrele de cazare: cine are nevoie de ce', 'angle' => 'Lista nevoilor de la ISU.', 'format' => 'text', 'day' => $today, 'desk_id' => $desk->id])->assertRedirect();
    $item = PlanningItem::query()->firstOrFail();
    expect($item->status)->toBe(ItemStatus::Idea)->and($item->pitched_by)->toBe($reporter->id);

    $this->actingAs($editor)->get(route('admin.planning.board', ['day' => $today]))->assertOk()->assertSeeInOrder(['Idei', 'Centrele de cazare']);

    $this->actingAs($editor)->put(route('admin.planning.update', $item), ['title' => $item->title, 'angle' => $item->angle, 'format' => 'text', 'day' => $today, 'desk_id' => $desk->id, 'due_at' => $today.' 16:00', 'length' => '800 w', 'assignee_id' => $reporter->id, 'needs_photo' => '1'])->assertRedirect();
    expect($item->refresh()->status)->toBe(ItemStatus::Assigned);
    Event::assertDispatched(ItemAssigned::class, static fn (ItemAssigned $e): bool => $e->userId === $reporter->id && $e->role === 'story');

    $this->actingAs($editor)->get(route('admin.planning.board', ['day' => $today]))->assertSee('Termen 16:00')->assertSee('Fotografie: lipsește fotograful');

    $response = $this->actingAs($reporter)->post(route('admin.planning.start', $item));
    $article = Article::query()->firstOrFail();
    $response->assertRedirect(route('admin.content.articles.edit', $article));

    expect($article->headline)->toBe('Centrele de cazare: cine are nevoie de ce')
        ->and($article->standfirst)->toBe('Lista nevoilor de la ISU.')
        ->and($article->authors()->value('name'))->toBe('Maria Ionescu')
        ->and(StoryWorkflow::query()->find($article->id)?->desk_id)->toBe($desk->id)
        ->and($item->refresh()->article_id)->toBe($article->id);

    $this->actingAs($editor)->get(route('admin.planning.board', ['day' => $today]))->assertSeeInOrder(['În lucru', 'Centrele de cazare', 'Depuse']);
    $this->actingAs($reporter)->get(route('admin.content.articles.edit', $article))->assertSee('Planificare')->assertSee('800 w');

    $article->forceFill(['status' => ArticleStatus::Published, 'published_at' => now()])->save();
    $this->actingAs($editor)->get(route('admin.planning.board', ['day' => $today]))->assertDontSee('Centrele de cazare');
});

it('lets only planners hand out assignments, and pitchers edit their idea while it is one', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $other = adminUser(SystemRole::Reporter);

    $this->actingAs($reporter)->post(route('admin.planning.store'), ['title' => 'Turismul de iarnă', 'format' => 'text', 'assignee_id' => $other->id]);
    $item = PlanningItem::query()->firstOrFail();

    expect($item->assignee_id)->toBeNull();
    $this->actingAs($other)->get(route('admin.planning.edit', $item))->assertForbidden();
    $this->actingAs($reporter)->get(route('admin.planning.edit', $item))->assertOk();
    $this->actingAs($other)->post(route('admin.planning.start', $item))->assertForbidden();
});

it('spikes an idea off the board', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->post(route('admin.planning.store'), ['title' => 'Subiect abandonat', 'format' => 'text']);
    $item = PlanningItem::query()->firstOrFail();

    $this->actingAs($editor)->post(route('admin.planning.spike', $item))->assertRedirect();

    expect($item->refresh()->status)->toBe(ItemStatus::Spiked);
    $this->actingAs($editor)->get(route('admin.planning.board'))->assertDontSee('Subiect abandonat');
});

it('keeps planning away from staff without it', function (): void {
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.planning.board'))->assertForbidden();
});

it('keeps a started story off a desk with weaker sign-off than its writer\'s', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $strict = Desk::query()->firstOrFail();
    $strict->update(['enforce_signoff' => true]);
    $strict->members()->attach($reporter->id);
    $lax = Desk::query()->create(['name' => ['ro' => 'Fără aprobări'], 'workflow_id' => $strict->workflow_id, 'enforce_signoff' => false]);

    // The reporter cannot pitch for a desk they are not on.
    $this->actingAs($reporter)->post(route('admin.planning.store'), ['title' => 'Subiect', 'format' => 'text', 'desk_id' => $lax->id])->assertSessionHasErrors('desk_id');

    $item = PlanningItem::query()->create(['title' => 'Subiect', 'format' => 'text', 'status' => ItemStatus::Assigned, 'assignee_id' => $reporter->id, 'desk_id' => $lax->id]);
    $this->actingAs($reporter)->post(route('admin.planning.start', $item));

    expect(StoryWorkflow::query()->find($item->refresh()->article_id)?->desk_id)->toBe($strict->id);
});
