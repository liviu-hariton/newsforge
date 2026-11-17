<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Platform\Data\AlertType;
use App\Modules\Platform\Notifications\StaffAlert;
use Illuminate\Support\Facades\Notification;

it('tells the reporter about an assignment, by e-mail too unless they switched it off', function (): void {
    Notification::fake();
    $planner = adminUser(SystemRole::DeskEditor);
    $reporter = adminUser(SystemRole::Reporter);

    $this->actingAs($planner)->post(route('admin.planning.store'), ['title' => 'Centrele de cazare', 'format' => 'text', 'assignee_id' => $reporter->id, 'due_at' => now()->addHours(3)->format('Y-m-d H:i')]);

    Notification::assertSentTo($reporter, StaffAlert::class, static fn (StaffAlert $alert, array $channels): bool => $alert->title === 'Centrele de cazare' && in_array('mail', $channels, true));
    Notification::assertNotSentTo($planner, StaffAlert::class);
});

it('asks the desk editors to sign off and tells the writer when a story is sent back', function (): void {
    Notification::fake();
    $reporter = adminUser(SystemRole::Reporter);
    $editor = adminUser(SystemRole::DeskEditor);
    $desk = Desk::query()->firstOrFail();
    $desk->members()->attach($editor->id, ['is_editor' => true]);
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Bugetul pe 2027', 'body' => paragraphs('Text.')], $reporter->id);
    $signoff = Stage::query()->where('kind', 'signoff')->firstOrFail();
    $writing = Stage::query()->where('kind', 'writing')->firstOrFail();

    $this->actingAs($reporter)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => $signoff->id])->assertSessionHasNoErrors();
    Notification::assertSentTo($editor, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->title === 'Bugetul pe 2027');

    $this->actingAs($editor)->post(route('admin.editorial.stories.move', $article->id), ['stage_id' => $writing->id, 'note' => 'Lipsește sursa pentru cifra din titlu.']);
    Notification::assertSentTo($reporter, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->body === 'Lipsește sursa pentru cifra din titlu.');
    expect(StoryWorkflow::query()->find($article->id)?->stage_id)->toBe($writing->id);
});

it('shows alerts in the bell, opens them and keeps each person\'s choices', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $reporter = adminUser(SystemRole::Reporter);
    $this->actingAs($editor)->post(route('admin.planning.store'), ['title' => 'Harta zonelor inundate', 'format' => 'graphic', 'assignee_id' => $reporter->id]);

    $this->actingAs($reporter)->get(route('admin.dashboard'))->assertSee('Harta zonelor inundate');
    $notification = $reporter->notifications()->firstOrFail();
    $this->actingAs($reporter)->get(route('admin.notifications.open', $notification->id))->assertRedirect();
    expect($notification->refresh()->read_at)->not->toBeNull();

    $this->actingAs($reporter)->put(route('admin.notifications.save'), ['browser' => ['assigned' => '1']])->assertRedirect();
    expect($reporter->refresh()->wantsAlert(AlertType::Assigned, 'mail'))->toBeFalse();
    $this->actingAs($editor)->get(route('admin.notifications.open', $notification->id))->assertNotFound();
});

it('keeps staff text as text in alert e-mails: no links or markup from a note', function (): void {
    $alert = new StaffAlert(AlertType::SentBack, 'Titlu', 'Vezi [aici](https://phishing.example) <img src=x>', url('/admin'), null);

    $html = (string) $alert->toMail(adminUser())->render();

    expect($html)->not->toContain('href="https://phishing.example"')->not->toContain('<img src=x>')->toContain('aici');
});
