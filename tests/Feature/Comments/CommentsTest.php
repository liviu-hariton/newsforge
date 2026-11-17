<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Comments\Http\Controllers\Admin\TransparencyController;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Comments\Notifications\ReportNotice;
use App\Modules\Comments\Notifications\StatementOfReasons;
use App\Modules\Comments\Settings\CommentSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/*
| Comments (PLAN › Community and DSA): moderation rules, the reader's own
| comments, the newsroom's replies; notice and action for everyone (Art. 16),
| statements of reasons (Art. 17), the transparency report (Art. 24).
*/
function commentRules(array $values): void
{
    $settings = resolve(CommentSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
}

function commenter(string $email = 'ana@example.ro', string $name = 'Ana Vasile'): Reader
{
    return Reader::query()->create(['email' => $email, 'name' => $name, 'email_verified_at' => now()]);
}

beforeEach(function (): void {
    $this->story = publishedArticle(['headline' => 'Digurile de la Sulina']);
});

it('holds a new reader\'s first comments for a moderator, then publishes the next ones', function (): void {
    commentRules(['premoderation' => 'new_readers', 'new_reader_comments' => 1]);
    $reader = commenter();
    $this->get('/'.$this->story->slug)->assertSee('Intră în cont ca să comentezi');

    $this->actingAs($reader, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Pilonii din 1998 i-am pus cu tatăl meu.'])->assertSessionHas('comment_status', __('comments.held'));
    $first = Comment::query()->sole();
    expect($first->status)->toBe('pending')->and($first->held_for)->toBe('new_reader');
    $this->get('/'.$this->story->slug)->assertDontSee('Pilonii din 1998')->assertSee('Comentariul tău așteaptă un moderator');

    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->post(route('admin.comments.approve', $first))->assertRedirect();
    $this->actingAs($reader, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Și apa a urcat iar azi.']);

    expect(Comment::query()->where('status', 'published')->count())->toBe(2);
    $this->get('/'.$this->story->slug)->assertSee('Pilonii din 1998')->assertSee('Și apa a urcat iar azi.')->assertSee('>2 comentarii<', false);
});

it('refuses banned words with the reason, and holds suspect words', function (): void {
    commentRules(['premoderation' => 'none', 'banned_words' => "prost\nidiot", 'suspect_words' => 'primar*']);
    $reader = commenter();
    $this->actingAs($reader, 'reader');

    $this->post('/comments/'.$this->story->id, ['body' => 'Ești un Idiot.'])->assertSessionHasErrors(['body' => __('comments.refused.banned_words')], null, 'comments');
    $this->post('/comments/'.$this->story->id, ['body' => 'Primarul a promis diguri.'])->assertSessionHas('comment_status', __('comments.held'));
    $this->post('/comments/'.$this->story->id, ['body' => 'Proștii e un cuvânt care nu se potrivește întreg.'])->assertSessionHas('comment_status', __('comments.published'));

    expect(Comment::query()->pluck('held_for', 'status')->all())->toBe(['pending' => 'suspect_words', 'published' => null])
        ->and(CommentDecision::query()->where('action', 'refused')->where('automated', true)->count())->toBe(1);
});

it('lets the author edit within the window, and delete leaving a note where others replied', function (): void {
    commentRules(['premoderation' => 'none', 'edit_minutes' => 15]);
    $ana = commenter();
    $radu = commenter('radu@example.ro', 'Radu Ionescu');
    $this->actingAs($ana, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Prima versiune.']);
    $comment = Comment::query()->sole();

    $this->put('/comments/edit/'.$comment->id, ['body' => 'A doua versiune.'])->assertRedirect();
    expect($comment->refresh()->body)->toBe('A doua versiune.')->and($comment->edited_at)->not->toBeNull();

    $this->flushSession();
    $this->actingAs($radu, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Răspunsul meu.', 'parent_id' => $comment->id]);
    $this->put('/comments/edit/'.$comment->id, ['body' => 'Nu e al meu.'])->assertForbidden();

    $this->travel(20)->minutes();
    $this->flushSession();
    $this->actingAs($ana, 'reader')->put('/comments/edit/'.$comment->id, ['body' => 'Prea târziu.'])->assertForbidden();
    $this->delete('/comments/edit/'.$comment->id)->assertRedirect();

    $this->get('/'.$this->story->slug)->assertDontSee('A doua versiune.')->assertSee('Comentariu șters de autorul lui.')->assertSee('Răspunsul meu.');
});

it('shows the newsroom\'s reply with its badge, featured comments first, and reactions', function (): void {
    commentRules(['premoderation' => 'none']);
    $ana = commenter();
    $radu = commenter('radu@example.ro', 'Radu Ionescu');
    $this->actingAs($ana, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Primul comentariu.']);
    $this->flushSession();
    $this->actingAs($radu, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Al doilea comentariu.']);
    [$first, $second] = Comment::query()->orderBy('id')->get()->all();

    $this->post('/comments/react/'.$first->id, ['kind' => 'useful'])->assertRedirect();
    expect(DB::table('comment_reactions')->count())->toBe(1);

    $editor = adminUser(SystemRole::EditorInChief);
    $this->actingAs($editor)->post(route('admin.comments.feature', $second));
    $this->actingAs($editor)->post(route('admin.comments.reply', $second), ['body' => 'Mulțumim, vă scriem.']);

    $this->flushSession();
    $this->get('/'.$this->story->slug)->assertSeeInOrder(['Ales de redacție', 'Al doilea comentariu.', 'Redacție', 'Mulțumim, vă scriem.', 'Primul comentariu.', 'Util · 1']);
});

it('takes reports from anyone, tells the author why it was removed and the notifier what was decided, and counts it', function (): void {
    Notification::fake();
    commentRules(['premoderation' => 'none']);
    $ana = commenter();
    $this->actingAs($ana, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Vecinul meu, Ion Popa, din strada Morii nr. 3, fură motorină.']);
    $comment = Comment::query()->sole();

    $this->flushSession();
    $this->get('/comments/report/'.$comment->id)->assertOk()->assertSee('Raportează un comentariu');
    $this->post('/comments/report/'.$comment->id, ['category' => 'personal_data', 'explanation' => 'Dă numele și adresa unui om.', 'name' => 'Maria', 'email' => 'maria@example.ro'])->assertSessionHasErrors('good_faith');
    $this->post('/comments/report/'.$comment->id, ['category' => 'personal_data', 'explanation' => 'Dă numele și adresa unui om.', 'name' => 'Maria', 'email' => 'maria@example.ro', 'good_faith' => '1'])->assertRedirect();

    $report = CommentReport::query()->sole();
    expect(DB::table('comment_reports')->value('email'))->not->toContain('maria@example.ro');
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n): bool => $n->kind === 'received');

    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->get(route('admin.comments.reports'))->assertOk()->assertSee('Dă numele și adresa unui om.');
    $this->actingAs($moderator)->post(route('admin.comments.reports.decide', $report), ['decision' => 'remove', 'ground' => 'terms', 'category' => 'personal_data', 'note' => 'Date personale ale unui terț.'])->assertRedirect();

    expect($comment->refresh()->status)->toBe('removed')->and($report->refresh()->status)->toBe('actioned');
    Notification::assertSentOnDemand(StatementOfReasons::class, static fn (StatementOfReasons $n): bool => $n->category === 'personal_data' && $n->explanation === 'Date personale ale unui terț.');
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n): bool => $n->kind === 'actioned');

    $this->actingAs($moderator)->get(route('admin.comments.transparency'))->assertOk()->assertSee('Raportări primite');
    $figures = TransparencyController::figures(now()->startOfYear()->toImmutable(), now()->endOfYear()->toImmutable());
    expect($figures['notices'])->toBe(1)->and($figures['removals_after_notice'])->toBe(1)->and($figures['statements_of_reasons'])->toBe(1);

    $this->flushSession();
    $this->actingAs($ana, 'reader')->get('/cont/comentarii')->assertOk()->assertSee('Eliminat: Date personale ale cuiva');
});

it('refuses comments on a closed story and from non-members when only members comment', function (): void {
    commentRules(['premoderation' => 'none']);
    $reader = commenter();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->post(route('admin.comments.thread'), ['article' => $this->story->id, 'closed' => '1']);
    $this->flushSession();
    $this->actingAs($reader, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Încă ceva.'])->assertSessionHasErrors(['body' => __('comments.refused.closed')], null, 'comments');
    $this->get('/'.$this->story->slug)->assertSee('Comentariile la acest articol sunt închise.');

    $other = publishedArticle(['headline' => 'Alt articol']);
    commentRules(['who' => 'members']);
    $this->post('/comments/'.$other->id, ['body' => 'Doar membrii?'])->assertSessionHasErrors(['body' => __('comments.refused.members_only')], null, 'comments');
    expect(Comment::query()->count())->toBe(0);
});

it('takes a reader\'s words with their erased account', function (): void {
    commentRules(['premoderation' => 'none']);
    $reader = commenter();
    $this->actingAs($reader, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Un comentariu al meu.']);
    $this->delete('/cont/datele-mele', ['confirm' => '1']);

    expect(Comment::query()->sole()->body)->toBe('')->and(Comment::query()->sole()->reader_id)->toBeNull();
});

it('sends an approved comment back to moderation when its author edits it under pre-moderation', function (): void {
    commentRules(['premoderation' => 'all', 'edit_minutes' => 15]);
    $reader = commenter();
    $this->actingAs($reader, 'reader')->post('/comments/'.$this->story->id, ['body' => 'Text cuminte.']);
    $comment = Comment::query()->sole();
    $this->actingAs(adminUser(SystemRole::Moderator))->post(route('admin.comments.approve', $comment));
    expect($comment->refresh()->status)->toBe('published');

    $this->flushSession();
    $this->actingAs($reader, 'reader')->put('/comments/edit/'.$comment->id, ['body' => 'Altceva, nemoderat.'])->assertRedirect();

    expect($comment->refresh()->status)->toBe('pending')->and($comment->held_for)->toBe('premoderation')
        ->and(CommentDecision::query()->where('comment_id', $comment->id)->where('action', 'held')->count())->toBe(2);
    $this->get('/'.$this->story->slug)->assertDontSee('Altceva, nemoderat.');
});
