<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\Issue;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Support\Ids;
use App\Modules\Newsletters\Support\IssueEmails;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Newsletters → Issues: write one (subject, intro, the stories), see it as
 * readers will, send it to yourself, then send it now or at a time.
 */
final class IssueController
{
    public function index(): View
    {
        return view('newsletters.admin.issues.index', [
            'issues' => Issue::query()->with('list')->latest('id')->paginate(30),
            'lists' => NewsletterList::query()->whereNull('archived_at')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request, Articles $articles): View
    {
        $list = NewsletterList::query()->whereNull('archived_at')->findOrFail($request->integer('list'));

        return $this->form(new Issue(['list_id' => $list->id, 'article_ids' => []]), $list, $articles);
    }

    public function store(Request $request): RedirectResponse
    {
        $list = NewsletterList::query()->whereNull('archived_at')->findOrFail($request->integer('list_id'));
        $issue = Issue::query()->create([...$this->validated($request), 'list_id' => $list->id, 'status' => 'draft', 'created_by' => $this->user($request)->id]);

        return to_route('admin.newsletters.issues.edit', $issue)->with('status', __('newsletters.admin.issue_saved'));
    }

    public function edit(Issue $issue, Articles $articles): View
    {
        return $this->form($issue, $issue->list, $articles);
    }

    public function update(Request $request, Issue $issue): RedirectResponse
    {
        abort_unless(in_array($issue->status, ['draft', 'scheduled'], true), 409);
        $issue->update($this->validated($request));

        return to_route('admin.newsletters.issues.edit', $issue)->with('status', __('newsletters.admin.issue_saved'));
    }

    /** The issue as a subscriber will see it (without their unsubscribe link). */
    public function preview(Issue $issue, IssueEmails $emails): Response
    {
        return response($emails->for($issue, 'preview@example.invalid', null)->html)->header('Content-Security-Policy', "default-src 'none'; img-src https: data:; style-src 'unsafe-inline'")->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test(Request $request, Issue $issue, IssueEmails $emails, EmailServiceProvider $esp): RedirectResponse
    {
        $user = $this->user($request);
        $result = $esp->send([$emails->for($issue, $user->email, null)])[0] ?? null;

        return back()->with('status', $result?->sent === true ? __('newsletters.admin.test_sent', ['email' => $user->email]) : __('newsletters.admin.test_failed', ['error' => $result->error ?? '']));
    }

    /** Now, or at a time; nothing is sent until the scheduler's next minute. */
    public function schedule(Request $request, Issue $issue): RedirectResponse
    {
        abort_unless(in_array($issue->status, ['draft', 'scheduled'], true), 409);
        $request->validate(['when' => ['required', Rule::in(['now', 'later'])], 'scheduled_at' => ['nullable', 'required_if:when,later', 'date', 'after:now']]);
        abort_if($issue->article_ids === [] && ($issue->intro ?? '') === '', 422, (string) __('newsletters.admin.empty_issue'));
        $at = $request->string('when')->value() === 'now' ? CarbonImmutable::now() : CarbonImmutable::parse($request->string('scheduled_at')->value(), config()->string('app.timezone'));
        $issue->update(['status' => 'scheduled', 'scheduled_at' => $at]);
        activity('newsletters')->causedBy($this->user($request))->performedOn($issue)->log('scheduled an issue');

        return to_route('admin.newsletters.issues.edit', $issue)->with('status', __('newsletters.admin.scheduled', ['count' => $issue->list->subscriptions()->where('status', SubscriptionStatus::Confirmed)->count()]));
    }

    public function unschedule(Issue $issue): RedirectResponse
    {
        abort_unless($issue->status === 'scheduled', 409);
        $issue->update(['status' => 'draft', 'scheduled_at' => null]);

        return back()->with('status', __('newsletters.admin.unscheduled'));
    }

    public function destroy(Issue $issue): RedirectResponse
    {
        abort_unless($issue->status === 'draft', 409);
        $issue->delete();

        return to_route('admin.newsletters.issues.index')->with('status', __('newsletters.admin.issue_deleted'));
    }

    private function form(Issue $issue, NewsletterList $list, Articles $articles): View
    {
        $recent = $articles->query(new ArticleQuery(locale: $list->locale, limit: 60));
        $chosen = $articles->many(Ids::of($issue->article_ids));

        return view('newsletters.admin.issues.form', [
            'issue' => $issue,
            'list' => $list,
            // The chosen stories first, in their order, then the latest others.
            'stories' => [...$chosen, ...array_filter($recent, static fn (ArticleSummary $story): bool => ! in_array($story->id, $issue->article_ids, true))],
            'subscribers' => $list->subscriptions()->where('status', SubscriptionStatus::Confirmed)->count(),
        ]);
    }

    /** @return array{subject: string, preheader: ?string, intro: ?string, article_ids: list<int>} */
    private function validated(Request $request): array
    {
        $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'preheader' => ['nullable', 'string', 'max:200'],
            'intro' => ['nullable', 'string', 'max:5000'],
            'article_ids' => ['array', 'max:30'],
            'article_ids.*' => ['integer'],
        ]);

        return [
            'subject' => $request->string('subject')->trim()->value(),
            'preheader' => $request->filled('preheader') ? $request->string('preheader')->trim()->value() : null,
            'intro' => $request->filled('intro') ? $request->string('intro')->trim()->value() : null,
            'article_ids' => Ids::of($request->input('article_ids', [])),
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
