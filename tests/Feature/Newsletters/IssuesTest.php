<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Newsletters\Actions\StartSending;
use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Esp\FakeEsp;
use App\Modules\Newsletters\Jobs\SendIssue;
use App\Modules\Newsletters\Models\Issue;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\IssueEmails;
use Illuminate\Support\Facades\DB;

/*
| Issues: written in the admin, sent once to each confirmed subscriber, with
| one-click unsubscribe; premium text never in an e-mail; digests by themselves.
*/
function subscriber(NewsletterList $list, string $email, SubscriptionStatus $status = SubscriptionStatus::Confirmed): Subscription
{
    return Subscription::query()->create(['list_id' => $list->id, 'email' => $email, 'status' => $status, 'source' => 'form', 'consented_at' => now(), 'confirmed_at' => now()]);
}

it('writes an issue, tests it, and sends it once to each confirmed subscriber', function (): void {
    $esp = FakeEsp::swap(['nu-merge@example.ro']);
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Delta, în fiecare dimineață', 'kind' => 'manual']);
    subscriber($list, 'ana@example.ro');
    subscriber($list, 'nu-merge@example.ro');
    subscriber($list, 'plecat@example.ro', SubscriptionStatus::Unsubscribed);
    subscriber($list, 'neconfirmat@example.ro', SubscriptionStatus::Pending);
    $free = publishedArticle(['headline' => 'Apele cresc la Sulina', 'standfirst' => 'Cota de atenție, depășită.', 'body' => paragraphs('Textul gratuit al articolului.')]);
    $premium = publishedArticle(['headline' => 'Ancheta digurilor', 'standfirst' => 'Cine a semnat recepția.', 'is_premium' => true, 'body' => paragraphs('Textul secret pentru membri.')]);
    $editor = adminUser(SystemRole::DeskEditor);

    $this->actingAs($editor)->post(route('admin.newsletters.issues.store'), ['list_id' => $list->id, 'subject' => 'Dimineața în Deltă', 'intro' => 'Bună dimineața.', 'article_ids' => [$free->id, $premium->id]])->assertRedirect();
    $issue = Issue::query()->sole();
    $this->actingAs($editor)->get(route('admin.newsletters.issues.preview', $issue))->assertOk()->assertSee('Ancheta digurilor')->assertDontSee('Textul secret');
    $this->actingAs($editor)->post(route('admin.newsletters.issues.test', $issue))->assertSessionHas('status');
    expect($esp->to($editor->email))->toHaveCount(1);

    $this->actingAs($editor)->post(route('admin.newsletters.issues.schedule', $issue), ['when' => 'now'])->assertRedirect();
    $this->artisan('newsletters:send')->assertSuccessful();

    $issue->refresh();
    $mail = $esp->to('ana@example.ro')[0] ?? null;
    expect($issue->status)->toBe('sent')->and($issue->recipients)->toBe(2)->and($issue->delivered)->toBe(1)->and($issue->failed)->toBe(1)
        ->and($esp->to('plecat@example.ro'))->toBe([])->and($esp->to('neconfirmat@example.ro'))->toBe([])
        ->and($mail?->headers['List-Unsubscribe-Post'] ?? null)->toBe('List-Unsubscribe=One-Click')
        ->and($mail?->html)->toContain('Ancheta digurilor')->not->toContain('Textul secret')->not->toContain('Textul gratuit');

    // Running again, or the job again, sends nothing twice.
    $this->artisan('newsletters:send');
    new SendIssue($issue->id)->handle(resolve(EmailServiceProvider::class), resolve(IssueEmails::class));
    expect($esp->to('ana@example.ro'))->toHaveCount(1);
});

it('skips an address that left the list after the issue started', function (): void {
    $esp = FakeEsp::swap();
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Opinii', 'kind' => 'manual']);
    $leaving = subscriber($list, 'pleaca@example.ro');
    $issue = Issue::query()->create(['list_id' => $list->id, 'subject' => 'Opinii', 'intro' => 'Text.', 'article_ids' => [], 'status' => 'scheduled', 'scheduled_at' => now()]);

    resolve(StartSending::class)->handle($issue);
    // The queue is synchronous in tests: deliveries are made and sent at once, so leave before starting another.
    expect($esp->to('pleaca@example.ro'))->toHaveCount(1);

    $second = Issue::query()->create(['list_id' => $list->id, 'subject' => 'Opinii 2', 'intro' => 'Text.', 'article_ids' => [], 'status' => 'scheduled', 'scheduled_at' => now()]);
    DB::table('newsletter_deliveries')->insert(['issue_id' => $second->id, 'subscription_id' => $leaving->id, 'status' => 'queued']);
    $second->update(['status' => 'sending']);
    $leaving->update(['status' => SubscriptionStatus::Unsubscribed]);
    new SendIssue($second->id)->handle(resolve(EmailServiceProvider::class), resolve(IssueEmails::class));

    expect($esp->to('pleaca@example.ro'))->toHaveCount(1)->and(DB::table('newsletter_deliveries')->where('issue_id', $second->id)->value('status'))->toBe('skipped');
});

it('puts a digest together when it is due, once a day, only with new stories', function (): void {
    $esp = FakeEsp::swap();
    $this->travelTo(now()->startOfWeek()->setTime(8, 0));
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Rezumatul zilei', 'kind' => 'digest', 'send_time' => '07:00', 'weekdays' => [1, 2, 3, 4, 5], 'max_stories' => 5]);
    subscriber($list, 'ana@example.ro');
    publishedArticle(['headline' => 'Știrea de azi-noapte', 'published_at' => now()->subHours(3)]);

    $this->artisan('newsletters:send');
    $this->artisan('newsletters:send');

    $digest = Issue::query()->sole();
    expect($digest->is_digest)->toBeTrue()->and($digest->subject)->toBe('Știrea de azi-noapte')->and($esp->to('ana@example.ro'))->toHaveCount(1);

    // Saturday is not one of its days.
    $this->travelTo(now()->startOfWeek()->addDays(5)->setTime(8, 0));
    publishedArticle(['headline' => 'Știrea de sâmbătă', 'published_at' => now()->subHour()]);
    $this->artisan('newsletters:send');
    expect(Issue::query()->count())->toBe(1);
});
