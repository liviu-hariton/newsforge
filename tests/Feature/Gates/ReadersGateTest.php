<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Comments\Notifications\ReportNotice;
use App\Modules\Comments\Notifications\StatementOfReasons;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
 * Phase 3 gate (PROGRESS.md): a reader registers, subscribes, pays, comments
 * and reports a comment, over the same pages and forms readers use; the
 * newsroom invoices the payment and decides the report.
 */
it('takes a reader from registering to paying, commenting and reporting a comment', function (): void {
    Notification::fake();
    Storage::fake('private');
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    Integration::query()->create(['family' => DriverFamily::Invoice, 'driver' => 'pdf', 'is_enabled' => true, 'is_default' => true, 'credentials' => ['seller_name' => 'Gazeta Deltei SRL', 'seller_address' => 'Tulcea', 'series' => 'GD', 'language' => 'ro']]);
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    $settings = resolve(CommentSettings::class);
    $settings->premoderation = 'none';
    $settings->save();
    $story = publishedArticle(['headline' => 'Ce s-a votat la consiliul județean', 'is_premium' => true, 'body' => paragraphs('Ședința a început la ora 10.', 'Au fost 31 de consilieri prezenți.', 'Primul punct a fost raportul prefectului.', 'Apoi s-a discutat despre școli.', 'Bugetul pentru diguri a crescut cu 40 la sută, după trei ore de dezbatere.', 'Opoziția a votat împotrivă.')]);

    // A neighbour's comment, already there.
    $radu = Reader::query()->create(['email' => 'radu@example.ro', 'name' => 'Radu Ionescu', 'email_verified_at' => now()]);
    $offending = Comment::query()->create(['article_id' => $story->id, 'reader_id' => $radu->id, 'author_name' => 'Radu Ionescu', 'body' => 'Consilierul X locuiește pe strada Morii 3, duceți-vă peste el.', 'status' => 'published', 'published_at' => now()]);

    // 1. A visitor meets the paywall: the premium text is not in the page.
    $this->get('/'.$story->slug)->assertOk()->assertDontSee('Bugetul pentru diguri a crescut');

    // 2. They register.
    $this->post('/cont/inregistrare', ['name' => 'Ana Vasile', 'email' => 'ana@example.ro', 'password' => 'o-parola-lunga', 'terms' => '1'])->assertRedirect('/cont');
    $ana = Reader::query()->where('email', 'ana@example.ro')->sole();
    $ana->forceFill(['email_verified_at' => now()])->save();

    // 3. They subscribe and pay on the (demo) card page.
    $to = $this->post('/abonare', ['plan' => $plan->id, 'terms' => '1']);
    $page = $this->get((string) $to->headers->get('Location'));
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $back = $this->post(html_entity_decode($action[1]), ['outcome' => 'paid']);
    $this->get((string) $back->headers->get('Location'));

    $membership = Membership::query()->where('reader_id', $ana->id)->sole();
    expect($membership->status->value)->toBe('active');
    $invoice = Invoice::query()->where('reader_id', $ana->id)->sole();
    expect($invoice->label())->toBe('GD 000001');
    $this->get('/cont/abonament/invoice/'.$invoice->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');

    // 4. Now a member, they read the whole story and comment, with the member badge.
    $this->get('/'.$story->slug)->assertSee('Bugetul pentru diguri a crescut');
    $this->post('/comments/'.$story->id, ['body' => 'Bine că s-au găsit bani pentru diguri.'])->assertSessionHas('comment_status', __('comments.published'));
    $this->get('/'.$story->slug)->assertSee('Bine că s-au găsit bani pentru diguri.')->assertSee('Membru');

    // 5. They report the neighbour's comment; signed in, nothing more to fill in.
    $this->get('/comments/report/'.$offending->id)->assertOk()->assertDontSee('report-email');
    $this->post('/comments/report/'.$offending->id, ['category' => 'personal_data', 'explanation' => 'Dă adresa unui om și îndeamnă la violență.', 'good_faith' => '1'])->assertRedirect();
    $report = CommentReport::query()->sole();
    expect($report->reader_id)->toBe($ana->id)->and($report->email)->toBe('ana@example.ro');
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n): bool => $n->kind === 'received');

    // 6. The moderator removes it: the author gets the reasons, the reader the decision.
    $moderator = adminUser(SystemRole::Moderator);
    $this->actingAs($moderator)->post(route('admin.comments.reports.decide', $report), ['decision' => 'remove', 'ground' => 'illegal', 'category' => 'personal_data', 'note' => 'Date personale și îndemn la violență.'])->assertRedirect();

    expect($offending->refresh()->status)->toBe('removed');
    Notification::assertSentOnDemand(StatementOfReasons::class);
    Notification::assertSentOnDemand(ReportNotice::class, static fn (ReportNotice $n): bool => $n->kind === 'actioned');
    $this->flushSession();
    $this->get('/'.$story->slug)->assertDontSee('strada Morii')->assertSee('Bine că s-au găsit bani pentru diguri.');
});
