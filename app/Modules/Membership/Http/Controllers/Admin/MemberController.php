<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Engine\Lifecycle;
use App\Modules\Membership\Jobs\IssueInvoice;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Membership → Members: who is a member, since when, what they pay, and what happened. */
final class MemberController
{
    public function index(Request $request, ReaderAccounts $readers): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(MembershipStatus::class)]]);
        $status = $request->string('status')->value();
        $memberships = Membership::query()->with('plan')->where('status', '!=', MembershipStatus::Pending)
            ->when($status !== '', static fn (Builder $q): Builder => $q->where('status', $status))
            ->latest('started_at')->paginate(30)->withQueryString();

        return view('membership.admin.members.index', [
            'memberships' => $memberships,
            'status' => $status,
            'emails' => collect($memberships->items())->mapWithKeys(static fn (Membership $m): array => [$m->reader_id => $readers->find($m->reader_id)->email ?? '—'])->all(),
            'totals' => Membership::query()->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue])->selectRaw('currency, count(*) as members, sum(amount) as amount')->groupBy('currency')->get(),
        ]);
    }

    public function show(Membership $membership, ReaderAccounts $readers): View
    {
        return view('membership.admin.members.show', [
            'membership' => $membership->load('plan'),
            'reader' => $readers->find($membership->reader_id),
            'events' => $membership->events()->latest('id')->limit(50)->get(),
            'invoices' => Invoice::query()->where('membership_id', $membership->id)->latest('id')->get(),
        ]);
    }

    /** An invoice the service refused: tried again now (the service's answer is shown). */
    public function retryInvoice(Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === 'failed', 409);
        dispatch_sync(new IssueInvoice($invoice->payment_id));

        return back()->with('status', __('membership.admin.invoice_retried'));
    }

    /** Ends it now (a refund, a request by phone): recorded with who did it. */
    public function cancel(Request $request, Membership $membership, Lifecycle $lifecycle): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($membership->status === MembershipStatus::Cancelled, 409);
        $lifecycle->finish($membership, 'cancelled_by_staff', null, $user->id);

        return back()->with('status', __('membership.admin.member_cancelled'));
    }
}
