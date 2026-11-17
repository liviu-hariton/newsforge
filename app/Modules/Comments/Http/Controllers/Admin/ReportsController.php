<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Comments\Actions\Moderate;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Comments\Notifications\ReportNotice;
use App\Modules\Content\Contracts\Articles;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/**
 * Comments → Reports: the notices, oldest first. Removing tells the author why
 * (Art. 17); either way the notifier is told the decision (Art. 16(5)).
 */
final class ReportsController
{
    public function index(Request $request, Articles $articles): View
    {
        $status = $request->string('status')->value() === 'decided' ? 'decided' : 'open';
        $reports = CommentReport::query()->with('comment')->where('status', $status === 'open' ? '=' : '!=', 'open')
            ->orderBy('created_at', $status === 'open' ? 'asc' : 'desc')->paginate(30)->withQueryString();
        $stories = [];

        foreach ($articles->many(array_values(array_unique(array_filter(array_map(static fn (CommentReport $r): ?int => $r->comment?->article_id, $reports->items()))))) as $story) {
            $stories[$story->id] = $story;
        }

        return view('comments.admin.reports', ['reports' => $reports, 'stories' => $stories, 'status' => $status, 'categories' => CommentDecision::CATEGORIES, 'open' => CommentReport::query()->where('status', 'open')->count()]);
    }

    public function decide(Request $request, CommentReport $report, Moderate $moderate): RedirectResponse
    {
        abort_unless($report->status === 'open', 409);
        $request->validate([
            'decision' => ['required', Rule::in(['remove', 'keep'])],
            'ground' => ['nullable', 'required_if:decision,remove', Rule::in(['terms', 'illegal'])],
            'category' => ['nullable', 'required_if:decision,remove', Rule::in(CommentDecision::CATEGORIES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $remove = $request->string('decision')->value() === 'remove' && $report->comment !== null && $report->comment->status === 'published';
        $note = $request->filled('note') ? $request->string('note')->value() : null;

        if ($remove && $report->comment !== null) {
            $moderate->remove($report->comment, $request->string('ground')->value() === 'illegal' ? 'illegal' : 'terms', $request->string('category')->value(), $note, $user->id, 'notice', $report->id);
        }

        // Every other open report on the same comment is answered with the same decision.
        foreach (CommentReport::query()->where('status', 'open')->where(static fn (Builder $q) => $q->whereKey($report->id)->orWhere('comment_id', $report->comment_id))->get() as $open) {
            $open->update(['status' => $remove ? 'actioned' : 'dismissed', 'decision_note' => $note, 'decided_by' => $user->id, 'decided_at' => now(), 'notified_at' => now()]);
            Notification::route('mail', $open->email)->notify(new ReportNotice($remove ? 'actioned' : 'dismissed', $open->id, $open->locale, $note));
        }

        return back()->with('status', __($remove ? 'comments.admin.report_actioned' : 'comments.admin.report_dismissed'));
    }
}
