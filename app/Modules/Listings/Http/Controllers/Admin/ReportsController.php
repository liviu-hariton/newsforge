<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Listings\Actions\Moderate;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Notifications\ReportNotice;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/**
 * Listings → Reports: the notices, oldest first. Removing tells the author
 * why (Art. 17); either way the notifier is told the decision (Art. 16(5)).
 */
final class ReportsController
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->value() === 'decided' ? 'decided' : 'open';
        $reports = ListingReport::query()->with('listing')->where('status', $status === 'open' ? '=' : '!=', 'open')
            ->orderBy('created_at', $status === 'open' ? 'asc' : 'desc')->paginate(30)->withQueryString();

        return view('listings.admin.reports', ['reports' => $reports, 'status' => $status, 'categories' => ListingDecision::CATEGORIES, 'open' => ListingReport::query()->where('status', 'open')->count()]);
    }

    public function decide(Request $request, ListingReport $report, Moderate $moderate): RedirectResponse
    {
        abort_unless($report->status === 'open', 409);
        $request->validate([
            'decision' => ['required', Rule::in(['remove', 'keep'])],
            'ground' => ['nullable', 'required_if:decision,remove', Rule::in(['terms', 'illegal'])],
            'category' => ['nullable', 'required_if:decision,remove', Rule::in(ListingDecision::CATEGORIES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $remove = $request->string('decision')->value() === 'remove' && $report->listing !== null && $report->listing->isLive();
        $note = $request->filled('note') ? $request->string('note')->value() : null;

        if ($remove && $report->listing !== null) {
            $moderate->remove($report->listing, $request->string('ground')->value() === 'illegal' ? 'illegal' : 'terms', $request->string('category')->value(), $note, $user->id, 'notice', $report->id);
        }

        // Every other open report on the same listing is answered with the same decision.
        foreach (ListingReport::query()->where('status', 'open')->where(static fn (Builder $q): Builder => $q->whereKey($report->id)->orWhere('listing_id', $report->listing_id))->get() as $open) {
            $open->update(['status' => $remove ? 'actioned' : 'dismissed', 'decision_note' => $note, 'decided_by' => $user->id, 'decided_at' => now(), 'notified_at' => now()]);
            Notification::route('mail', $open->email)->notify(new ReportNotice($remove ? 'actioned' : 'dismissed', $open->id, $open->locale, $note));
        }

        return back()->with('status', __($remove ? 'listings.admin.report_actioned' : 'listings.admin.report_dismissed'));
    }
}
