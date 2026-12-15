<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Engagement\Models\ReaderQuestion;
use App\Modules\Engagement\Notifications\QuestionAnswered;
use App\Modules\Engagement\Settings\QuestionSettings;
use App\Modules\Planning\Models\PlanningItem;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;

it('takes questions from the page and from the end of stories, and ignores bots', function (): void {
    $this->withoutMiddleware(ThrottleRequests::class);
    $story = publishedArticle(['headline' => 'Bugetul pe 2027']);
    $this->get(route('questions'))->assertOk()->assertSee(__('engagement.questions.public.title'));
    $this->get(url('bugetul-pe-2027'))->assertOk()->assertSee('id="ask"', false);

    $this->post(route('questions.store'), ['question' => 'Cât costă reabilitarea digurilor din Tulcea?', 'name' => 'Ion', 'email' => 'ion@example.test', 'notify' => '1'])->assertRedirect();
    $this->post(route('questions.store'), ['question' => 'Când se votează bugetul local?', 'article_id' => $story->id])->assertRedirect();
    $this->post(route('questions.store'), ['question' => 'Buy cheap pills here now', 'website' => 'http://spam.example'])->assertRedirect();
    $this->post(route('questions.store'), ['question' => 'scurt'])->assertSessionHasErrors('question', null, 'question');
    $this->post(route('questions.store'), ['question' => 'O întrebare destul de lungă?', 'notify' => '1'])->assertSessionHasErrors('email', null, 'question');

    expect(ReaderQuestion::query()->count())->toBe(2)
        ->and(ReaderQuestion::query()->where('name', 'Ion')->value('email'))->toBe('ion@example.test')
        ->and(ReaderQuestion::query()->whereNotNull('article_id')->value('article_id'))->toBe($story->id);

    // Without "tell me", no address is kept.
    $this->post(route('questions.store'), ['question' => 'Fără notificare, dar cu adresă?', 'email' => 'x@example.test'])->assertRedirect();
    expect(ReaderQuestion::query()->latest('id')->value('email'))->toBeNull();

    $settings = resolve(QuestionSettings::class);
    $settings->enabled = false;
    $settings->save();
    $this->get(route('questions'))->assertNotFound();
    $this->get(url('bugetul-pe-2027'))->assertDontSee('id="ask"', false);
});

it('lets the desk plan a question, answer it once by e-mail and then forget the address', function (): void {
    Notification::fake();
    $question = ReaderQuestion::query()->create(['question' => 'Cât costă digurile?', 'name' => 'Ion', 'email' => 'ion@example.test', 'locale' => 'ro']);
    $editor = adminUser(SystemRole::DeskEditor);

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.questions.index'))->assertForbidden();
    $this->actingAs($editor)->get(route('admin.questions.index'))->assertOk()->assertSee('Cât costă digurile?');

    $this->actingAs($editor)->post(route('admin.questions.plan', $question))->assertRedirect();
    $item = PlanningItem::query()->sole();
    expect($item->title)->toBe('Cât costă digurile?')->and($item->source)->toBe('reader')->and($question->fresh()?->status)->toBe('planned');

    $this->actingAs($editor)->post(route('admin.questions.answer', $question), ['article_id' => 999999])->assertSessionHasErrors('article_id', null, 'answer'.$question->id);
    $story = publishedArticle(['headline' => 'Cât costă digurile din Tulcea']);
    $this->actingAs($editor)->post(route('admin.questions.answer', $question), ['article_id' => $story->id])->assertRedirect();

    Notification::assertSentOnDemand(QuestionAnswered::class, fn (QuestionAnswered $n, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'ion@example.test' && $n->headline === 'Cât costă digurile din Tulcea' && ! str_contains($n->toMail($notifiable)->render()->toHtml(), 'Cât costă digurile?'));
    expect($question->fresh()?->status)->toBe('answered')->and($question->fresh()?->email)->toBeNull()->and($question->fresh()?->answer_article_id)->toBe($story->id);
    $this->actingAs($editor)->post(route('admin.questions.answer', $question), ['article_id' => $story->id])->assertStatus(409);
});

it('erases old addresses and set-aside questions', function (): void {
    $old = ReaderQuestion::query()->create(['question' => 'Veche?', 'email' => 'a@example.test', 'locale' => 'ro', 'created_at' => now()->subDays(200)]);
    $gone = ReaderQuestion::query()->create(['question' => 'Deoparte?', 'locale' => 'ro', 'status' => 'dismissed', 'created_at' => now()->subDays(200)]);
    $fresh = ReaderQuestion::query()->create(['question' => 'Nouă?', 'email' => 'b@example.test', 'locale' => 'ro']);

    $this->artisan('questions:prune')->assertSuccessful();
    expect($old->fresh()?->email)->toBeNull()->and($gone->fresh())->toBeNull()->and($fresh->fresh()?->email)->toBe('b@example.test');
});
